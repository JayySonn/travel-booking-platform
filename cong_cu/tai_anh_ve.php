<?php
/**
 * cong_cu/tai_anh_ve.php — Tải mọi ảnh đang dùng LINK NGOÀI về thư mục image/ để website không phụ thuộc link của bên khác.
 * Chỉ chạy bằng dòng lệnh (CLI), không chạy qua web. Chạy lại nhiều lần an toàn: ảnh đã tải thì bỏ qua.
 *
 *   php cong_cu/tai_anh_ve.php kiem_tra   Chỉ liệt kê và thử tải (kiểm tra link còn sống), KHÔNG ghi gì.
 *   php cong_cu/tai_anh_ve.php tai        Tải ảnh về image/<nhóm>/ và ghi bản đồ image/_ban_do_anh.json (chưa sửa CSDL / mã).
 *   php cong_cu/tai_anh_ve.php ap_dung    Thay link bằng đường dẫn nội bộ trong CSDL và trong mã nguồn (theo bản đồ đã tải).
 *   php cong_cu/tai_anh_ve.php tat_ca     Tải rồi áp dụng.
 *
 * Nơi tìm link ảnh: các cột ảnh trong CSDL (xem COT_ANH) và các link ảnh viết cứng trong mã (xem MIEN_ANH_TRONG_MA).
 * Ảnh không tải được (link chết) được giữ nguyên link cũ và liệt kê trong bản đồ (mục "loi") để bạn thay tay.
 * Không đụng tới: ảnh tạo động (mã QR VietQR, ảnh bìa video YouTube), thư viện CDN (Bootstrap, icon, font).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
set_time_limit(0);
date_default_timezone_set('Asia/Ho_Chi_Minh');
$GOC = str_replace('\\', '/', dirname(__DIR__));
chdir($GOC);
require_once $GOC . '/app/paths.php';
require_once APP_PATH . '/bootstrap.php';

/** [bảng, cột chứa link ảnh, thư mục con trong image/]. Khóa chính được tự dò từ information_schema. */
const COT_ANH = [
    ['tours', 'anh_dai_dien', 'tour'],
    ['anh_tour', 'duong_dan_anh', 'tour'],
    ['diem_den', 'anh_dai_dien', 'diem-den'],
    ['tin_tuc', 'anh_dai_dien', 'tin-tuc'],
    ['banner', 'anh', 'banner'],
    ['khach_san', 'anh_dai_dien', 'khach-san'],
    ['phong_khach_san', 'anh_dai_dien', 'phong'],
    ['chang_bay_noi_bat', 'anh', 'chang-bay'],
];
/** Tên miền ảnh viết cứng trong mã nguồn cần tải về (giữ cả chuỗi query để mỗi kích thước là một ảnh). */
const MIEN_ANH_TRONG_MA = ['images.unsplash.com', 'cdn-icons-png.flaticon.com'];
/** Ảnh dự phòng động (chữ trên nền xám) thay bằng một ảnh nội bộ duy nhất. */
const MIEN_ANH_DU_PHONG = 'placehold.co';
const ANH_DU_PHONG_NOI_BO = 'image/khong-co-anh.svg';
const THU_MUC_GOC_ANH = 'image';
const TOI_DA_BYTE = 15 * 1024 * 1024;
const BAN_DO = 'image/_ban_do_anh.json';

$lenh = $argv[1] ?? 'giup';
if (!in_array($lenh, ['kiem_tra', 'tai', 'ap_dung', 'tat_ca'], true)) { echo "Cách dùng: php cong_cu/tai_anh_ve.php kiem_tra | tai | ap_dung | tat_ca\n"; exit(1); }
function nhat_ky(string $s): void { echo $s . "\n"; }

/* ───────── 1. Gom danh sách URL cần tải ───────── */
$muc_tieu = [];   // url => nhóm (thư mục con)
$noi_dung_dung = [];   // url => danh sách nơi dùng (để báo cáo)
$pdo = pdo();
foreach (COT_ANH as [$bang, $cot, $nhom]) {
    try {
        $rows = $pdo->query("SELECT `$cot` FROM `$bang` WHERE `$cot` LIKE 'http%'")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) { nhat_ky("  Bỏ qua $bang.$cot: " . $e->getMessage()); continue; }
    foreach ($rows as $u) {
        $u = trim((string)$u);
        if (!preg_match('~^https?://~i', $u)) { continue; }
        $muc_tieu[$u] = $muc_tieu[$u] ?? $nhom;
        $noi_dung_dung[$u][] = "$bang.$cot";
    }
}
$tep_ma = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($GOC, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    if (preg_match('~/(vendor|\.git|_luu_tru|node_modules|image|uploads|cong_cu|database|docs)/~', $p) || !preg_match('~\.(php|css|js|html?)$~i', $p)) { continue; }
    $s = file_get_contents($p);
    $mien = implode('|', array_map(fn($m) => preg_quote($m, '~'), MIEN_ANH_TRONG_MA));
    if (preg_match_all('~https?://(?:' . $mien . ')/[^\s"\'<>)\]\\\\,;`]+~i', $s, $m)) {
        foreach (array_unique($m[0]) as $u) {
            $nhom = stripos($u, 'flaticon') !== false ? 'giao-dien' : 'giao-dien';
            $muc_tieu[$u] = $muc_tieu[$u] ?? $nhom;
            $noi_dung_dung[$u][] = substr($p, strlen($GOC) + 1);
            $tep_ma[$p] = true;
        }
    }
}
nhat_ky('Tìm thấy ' . count($muc_tieu) . ' link ảnh khác nhau (' . count(array_filter($muc_tieu, fn($n) => $n !== 'giao-dien')) . ' trong CSDL, ' . count(array_filter($muc_tieu, fn($n) => $n === 'giao-dien')) . ' viết cứng trong mã).');

/* ───────── 2. Tải ───────── */
$ban_do = is_file(BAN_DO) ? (json_decode((string)file_get_contents(BAN_DO), true) ?: []) : [];
$ban_do += ['anh' => [], 'loi' => []];
if (in_array($lenh, ['kiem_tra', 'tai', 'tat_ca'], true)) {
    $ok = 0; $bo_qua = 0; $hong = 0; $i = 0;
    foreach ($muc_tieu as $url => $nhom) {
        $i++;
        $da_co = $ban_do['anh'][$url]['tep'] ?? null;
        if ($da_co && is_file($da_co)) { $bo_qua++; continue; }
        $kq = anh_tai_mot($url);
        if (!$kq['ok']) {
            $hong++;
            $ban_do['loi'][$url] = ['ly_do' => $kq['loi'], 'dung_o' => array_values(array_unique($noi_dung_dung[$url] ?? []))];
            nhat_ky(sprintf('  [%d/%d] LỖI %-60s %s', $i, count($muc_tieu), mb_substr($url, 0, 60), $kq['loi']));
            continue;
        }
        $ok++;
        if ($lenh === 'kiem_tra') { nhat_ky(sprintf('  [%d/%d] ok  %-60s %s %d KB', $i, count($muc_tieu), mb_substr($url, 0, 60), $kq['mime'], strlen($kq['du_lieu']) / 1024)); continue; }
        $thu_muc = THU_MUC_GOC_ANH . '/' . $nhom;
        if (!is_dir($thu_muc)) { mkdir($thu_muc, 0777, true); }
        $tep = anh_ten_tep($url, $nhom) . '.' . $kq['ext'];
        file_put_contents($tep, $kq['du_lieu']);
        $ban_do['anh'][$url] = ['tep' => $tep, 'mime' => $kq['mime'], 'byte' => strlen($kq['du_lieu']), 'tai_luc' => date('Y-m-d H:i:s')];
        unset($ban_do['loi'][$url]);
        nhat_ky(sprintf('  [%d/%d] đã tải %s (%d KB)', $i, count($muc_tieu), $tep, strlen($kq['du_lieu']) / 1024));
    }
    nhat_ky("Kết quả tải: $ok tải mới/còn sống, $bo_qua đã có từ trước, $hong lỗi.");
    if ($lenh !== 'kiem_tra') {
        if (!is_dir(THU_MUC_GOC_ANH)) { mkdir(THU_MUC_GOC_ANH, 0777, true); }
        file_put_contents(BAN_DO, json_encode($ban_do, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}

/* ───────── 3. Áp dụng vào CSDL và mã nguồn ───────── */
if (in_array($lenh, ['ap_dung', 'tat_ca'], true)) {
    $ban_do = json_decode((string)file_get_contents(BAN_DO), true) ?: ['anh' => [], 'loi' => []];
    $map = [];
    foreach ($ban_do['anh'] as $url => $i) { if (is_file($i['tep'])) { $map[$url] = $i['tep']; } }
    $map_db = $map + array_fill_keys(array_keys($ban_do['loi']), ANH_DU_PHONG_NOI_BO);   // link chết trong CSDL -> ảnh 'Chưa có ảnh' (tránh ảnh vỡ)
    // CSDL
    $tong_db = 0;
    foreach (COT_ANH as [$bang, $cot, $nhom]) {
        $pk = $pdo->query("SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$bang' AND CONSTRAINT_NAME = 'PRIMARY' ORDER BY ORDINAL_POSITION LIMIT 1")->fetchColumn();
        if (!$pk) { nhat_ky("  Bỏ qua $bang: không có khóa chính"); continue; }
        $up = $pdo->prepare("UPDATE `$bang` SET `$cot` = ? WHERE `$pk` = ? AND `$cot` = ?");
        $n = 0;
        foreach ($pdo->query("SELECT `$pk` AS id, `$cot` AS v FROM `$bang` WHERE `$cot` LIKE 'http%'")->fetchAll() as $r) {
            $u = trim((string)$r['v']);
            if (isset($map_db[$u])) { $up->execute([$map_db[$u], $r['id'], $r['v']]); $n += $up->rowCount(); if (!isset($map[$u])) { nhat_ky("    Link chết đã thay bằng ảnh Chưa có ảnh: $bang (khóa $r[id]) <= $u"); } }
        }
        $tong_db += $n;
        nhat_ky("  CSDL $bang.$cot: đã đổi $n dòng sang đường dẫn nội bộ");
    }
    // Mã nguồn
    $tong_ma = 0; $tep_da_sua = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($GOC, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $p = str_replace('\\', '/', $f->getPathname());
        if (preg_match('~/(vendor|\.git|_luu_tru|node_modules|image|uploads|cong_cu|database|docs)/~', $p) || !preg_match('~\.(php|css|js|html?)$~i', $p)) { continue; }
        $s = file_get_contents($p); $goc_s = $s; $dem = 0;
        $tien_to = (strpos($p, '/assets/css/') !== false) ? '../../' : ((strpos($p, '/assets/js/') !== false) ? '' : '');
        foreach ($map as $url => $tep) {
            if (strpos($s, $url) === false) { continue; }
            if (!in_array(parse_url($url, PHP_URL_HOST), MIEN_ANH_TRONG_MA, true)) { continue; }   // chỉ thay link viết cứng, không đụng chuỗi trong CSDL
            $dem += substr_count($s, $url);
            $s = str_replace($url, $tien_to . $tep, $s);
        }
        // Ảnh dự phòng placehold.co → ảnh nội bộ
        $s = preg_replace_callback('~https://' . preg_quote(MIEN_ANH_DU_PHONG, '~') . '/[^\s"\'<>)]*~i', function ($m) use (&$dem, $tien_to) { $dem++; return $tien_to . ANH_DU_PHONG_NOI_BO; }, $s);
        if ($s !== $goc_s) { file_put_contents($p, $s); $tong_ma += $dem; $tep_da_sua++; nhat_ky('  Mã ' . substr($p, strlen($GOC) + 1) . ": thay $dem link"); }
    }
    nhat_ky("Đã áp dụng: $tong_db dòng CSDL, $tong_ma link trong $tep_da_sua tệp mã. Link không tải được (" . count($ban_do['loi']) . ") được giữ nguyên.");
}
