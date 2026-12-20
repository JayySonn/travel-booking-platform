<?php
/**
 * app/Repositories/TourRepository.php — TẦNG DỮ LIỆU — truy vấn tour (danh sách, bộ lọc, banner theo điểm đến).
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */


/** Chạy truy vấn mysqli có tham số, trả về mảng dòng (không ném lỗi: lỗi => mảng rỗng + ghi log). */
function tour_q(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
try {
    $st = mysqli_prepare($conn, $sql);
    if (!$st) { error_log('[tour_card] ' . mysqli_error($conn)); return []; }
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
} catch (Throwable $e) {
    error_log('[tour_card] ' . $e->getMessage());
        return [];
}
}

/**
 * Nạp danh sách tour kèm dữ liệu hiển thị. $where dùng bí danh `t` (tours); tham số truyền qua $types/$params.
 */
function tour_lay(mysqli $conn, string $where = '1=1', string $types = '', array $params = [], string $order = 't.ma_tour DESC', int $limit = 8, int $offset = 0): array
{
$sql = "SELECT t.* FROM tours t WHERE $where ORDER BY $order LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset);
return tour_nap_them($conn, tour_q($conn, $sql, $types, $params));
}

/** Gắn thêm: điểm đến, điểm khởi hành, lịch khởi hành sắp tới, giờ chót, đánh giá, giá hiển thị. */
function tour_nap_them(mysqli $conn, array $tours): array
{
if (!$tours) { return []; }
$ids = array_map(fn($t) => (int)$t['ma_tour'], $tours);
$in = implode(',', $ids);   // chỉ chứa số nguyên đã ép kiểu

// Điểm khởi hành / điểm đến
    $xp = []; foreach (tour_q($conn, 'SELECT ma_diem_khoi_hanh, ten_diem FROM diem_khoi_hanh') as $r) { $xp[(int)$r['ma_diem_khoi_hanh']] = $r['ten_diem']; }
    $dd = []; foreach (tour_q($conn, 'SELECT ma_diem_den, ten_diem_den FROM diem_den') as $r) { $dd[(int)$r['ma_diem_den']] = $r['ten_diem_den']; }

    // Lịch khởi hành chính thức, còn hiệu lực, từ hôm nay
$dep = [];
    foreach (tour_q($conn, "SELECT ma_tour, ngay_khoi_hanh, (so_cho - da_dat) AS con_lai, gia_nguoi_lon, gia_tre_em FROM lich_khoi_hanh
                            WHERE ma_tour IN ($in) AND do_quan_tri = 1 AND trang_thai = 'hoat_dong' AND ngay_khoi_hanh >= CURDATE()
                            ORDER BY ma_tour, ngay_khoi_hanh ASC") as $r) {
        $dep[(int)$r['ma_tour']][] = $r;
    }

    // Tour giờ chót đang diễn ra (lấy mức giá thấp nhất còn suất)
$fl = [];
    foreach (tour_q($conn, "SELECT ma_tour, gia_khuyen_mai, ngay_ket_thuc, (so_suat - da_ban) AS con_suat FROM tour_gio_chot
                            WHERE ma_tour IN ($in) AND trang_thai = 'Active' AND ngay_bat_dau <= NOW() AND ngay_ket_thuc > NOW() AND da_ban < so_suat
                            ORDER BY gia_khuyen_mai ASC, ma_gio_chot ASC") as $r) {
        $k = (int)$r['ma_tour'];
        if (!isset($fl[$k])) { $fl[$k] = $r; }
}

// Đánh giá đã duyệt
$dg = [];
foreach (tour_q($conn, "SELECT ma_tour, AVG(so_sao) AS tb, COUNT(*) AS sl FROM danh_gia WHERE trang_thai = 1 AND ma_tour IN ($in) GROUP BY ma_tour") as $r) {
        $dg[(int)$r['ma_tour']] = $r;
    }

    foreach ($tours as &$t) {
        $id = (int)$t['ma_tour'];
        $t['_xp'] = $xp[(int)($t['ma_diem_khoi_hanh'] ?? 0)] ?? (string)($t['noi_khoi_hanh'] ?? '');
        $t['_dd'] = $dd[(int)($t['ma_diem_den'] ?? 0)] ?? (string)($t['diem_den'] ?? '');
    $t['_dep'] = $dep[$id] ?? [];
        $t['_gan_nhat'] = $t['_dep'][0]['ngay_khoi_hanh'] ?? null;
        $t['_con_lai'] = isset($t['_dep'][0]) ? max(0, (int)$t['_dep'][0]['con_lai']) : null;
    $t['_flash'] = $fl[$id] ?? null;
        $t['_tb'] = isset($dg[$id]) ? round((float)$dg[$id]['tb'], 1) : null;
    $t['_sl'] = isset($dg[$id]) ? (int)$dg[$id]['sl'] : 0;
    $t['_gia'] = tour_gia_hien_thi($t);
}
unset($t);
return $tours;
}

/**
 * Ảnh banner cho các trang tour: ưu tiên ảnh đúng điểm đến đang lọc, rồi ảnh một điểm đến cùng miền, cuối cùng một điểm đến bất kỳ có ảnh.
 * @param array $f bộ lọc đã chuẩn hóa (tour_loc_chuan_hoa) hoặc [] khi không có
 */
function banner_tour_url(mysqli $conn, array $f = []): string
{
    $cac = [];
    if (!empty($f['diem_den'])) { $cac[] = ['ma_diem_den = ?', 'i', [(int)$f['diem_den']], '']; }
if (!empty($f['mien'])) { $cac[] = ['mien = ?', 's', [(string)$f['mien']], 'RAND()']; }
$cac[] = ['1 = 1', '', [], 'RAND()'];
foreach ($cac as [$dk, $kieu, $tham_so, $thu_tu]) {
    $r = tour_q($conn, "SELECT anh_dai_dien FROM diem_den WHERE trang_thai = 1 AND anh_dai_dien IS NOT NULL AND anh_dai_dien <> '' AND $dk" . ($thu_tu !== '' ? " ORDER BY $thu_tu" : '') . ' LIMIT 1', $kieu, $tham_so);
        if ($r) { return (string)$r[0]['anh_dai_dien']; }
}
return '';
}

/**
 * Truy vấn tour theo bộ lọc đã chuẩn hóa. Toàn bộ giá trị đi qua tham số (prepared statement).
 * @return array{tours:array,tong:int,trang:int,tong_trang:int,per:int}
 */
function tour_loc(mysqli $conn, array $f, int $per = 9): array
{
    $w = ['1=1']; $types = ''; $p = [];
    $them = function (string $cond, string $t = '', array $vals = []) use (&$w, &$types, &$p) { $w[] = $cond; $types .= $t; array_push($p, ...$vals); };
$dang_giam = "(t.gia_goc IS NOT NULL AND t.gia_goc > t.gia)";
$co_flash = "EXISTS (SELECT 1 FROM tour_gio_chot f WHERE f.ma_tour = t.ma_tour AND f.trang_thai = 'Active' AND f.ngay_bat_dau <= NOW() AND f.ngay_ket_thuc > NOW() AND f.da_ban < f.so_suat)";
    $lich = "l.do_quan_tri = 1 AND l.trang_thai = 'hoat_dong' AND l.ngay_khoi_hanh >= CURDATE()";

    if ($f['q'] !== '') {
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $them('(t.ten_tour LIKE ? OR t.diem_den LIKE ? OR EXISTS (SELECT 1 FROM diem_den d WHERE d.ma_diem_den = t.ma_diem_den AND d.ten_diem_den LIKE ?))', 'sss', [$like, $like, $like]);
    }
    if ($f['diem_den'] > 0) { $them('t.ma_diem_den = ?', 'i', [$f['diem_den']]); }
    if ($f['xp'] > 0) { $them('t.ma_diem_khoi_hanh = ?', 'i', [$f['xp']]); }
    if ($f['mien'] !== '') { $them('t.mien = ?', 's', [$f['mien']]); }
if ($f['thang'] !== '') {
    $dau = $f['thang'] . '-01';
        $them("EXISTS (SELECT 1 FROM lich_khoi_hanh l WHERE l.ma_tour = t.ma_tour AND $lich AND l.da_dat < l.so_cho AND l.ngay_khoi_hanh >= ? AND l.ngay_khoi_hanh < DATE_ADD(?, INTERVAL 1 MONTH))", 'ss', [$dau, $dau]);
    }
    if ($f['nhom'] === 'gia-tot') {
        // Nhóm "Tour giá tốt" tính tự động: giá thấp hoặc đang giảm giá (ngưỡng đổi được ở cai_dat.gia_tot_toi_da), cộng thêm tour admin gắn nhãn tay
        $nguong = max(100000, (int)(cai_dat_lay('gia_tot_toi_da') ?: 2000000));
        $them("(t.gia <= ? OR $dang_giam OR $co_flash OR EXISTS (SELECT 1 FROM tour_nhom g JOIN nhom_tour n ON n.ma_nhom_tour = g.ma_nhom_tour WHERE g.ma_tour = t.ma_tour AND n.ma_ngan = 'gia-tot' AND n.trang_thai = 1))", 'i', [$nguong]);
    } elseif ($f['nhom'] !== '') {
        $them('EXISTS (SELECT 1 FROM tour_nhom g JOIN nhom_tour n ON n.ma_nhom_tour = g.ma_nhom_tour WHERE g.ma_tour = t.ma_tour AND n.ma_ngan = ? AND n.trang_thai = 1)', 's', [$f['nhom']]);
    }
    if ($f['loai'] === 'trong-ngay') { $them('t.so_ngay = 1'); }
    if ($f['khuyen_mai']) { $them("($dang_giam OR $co_flash)"); }
    if ($f['gia_tu'] > 0) { $them('t.gia >= ?', 'i', [$f['gia_tu']]); }
    if ($f['gia_den'] > 0) { $them('t.gia <= ?', 'i', [$f['gia_den']]); }
    if ($f['ngay']) {
        $or = [];
    foreach ($f['ngay'] as $k) { $or[] = ['1' => 't.so_ngay = 1', '2-3' => 't.so_ngay BETWEEN 2 AND 3', '4-5' => 't.so_ngay BETWEEN 4 AND 5', '6+' => 't.so_ngay >= 6'][$k]; }
    $them('(' . implode(' OR ', $or) . ')');
    }
    if ($f['dg'] > 0) { $them('(SELECT AVG(r.so_sao) FROM danh_gia r WHERE r.ma_tour = t.ma_tour AND r.trang_thai = 1) >= ?', 'i', [$f['dg']]); }

$where = implode(' AND ', $w);
    $gan_nhat = "(SELECT MIN(l.ngay_khoi_hanh) FROM lich_khoi_hanh l WHERE l.ma_tour = t.ma_tour AND $lich)";
    $order = [
    'moi' => 't.ma_tour DESC',
        'khoi_hanh' => "$gan_nhat IS NULL, $gan_nhat ASC, t.ma_tour DESC",
        'gia_tang' => 't.gia ASC, t.ma_tour DESC',
    'gia_giam' => 't.gia DESC, t.ma_tour DESC',
    'danh_gia' => '(SELECT AVG(r.so_sao) FROM danh_gia r WHERE r.ma_tour = t.ma_tour AND r.trang_thai = 1) IS NULL, (SELECT AVG(r.so_sao) FROM danh_gia r WHERE r.ma_tour = t.ma_tour AND r.trang_thai = 1) DESC, t.ma_tour DESC',
    ][$f['sort']];

    $r = tour_q($conn, "SELECT COUNT(*) AS n FROM tours t WHERE $where", $types, $p);
    $tong = (int)($r[0]['n'] ?? 0);
    $tong_trang = max(1, (int)ceil($tong / $per));
    $trang = min($f['page'], $tong_trang);
    $tours = $tong > 0 ? tour_lay($conn, $where, $types, $p, $order, $per, ($trang - 1) * $per) : [];

$uid = (int)($_SESSION['ma_nguoi_dung'] ?? 0);
if ($uid > 0 && $tours && function_exists('yeu_thich_ids')) {
    $yt = array_flip(yeu_thich_ids($uid));
    foreach ($tours as &$t) { $t['_da_yeu_thich'] = isset($yt[(int)$t['ma_tour']]); }
    unset($t);
}
return ['tours' => $tours, 'tong' => $tong, 'trang' => $trang, 'tong_trang' => $tong_trang, 'per' => $per];
}

/** Nhãn mô tả các bộ lọc đang bật (để hiện chip "x" bỏ từng bộ lọc). @return array<int,array{nhan:string,qs:string}> */
function tour_loc_nhan(mysqli $conn, array $f): array
{
$tc = tour_loc_tuy_chon();
$ds = [];
    $them = function (string $nhan, array $bo) use (&$ds, $f) { $ds[] = ['nhan' => $nhan, 'qs' => tour_loc_qs($f, $bo + ['page' => 1])]; };
if ($f['q'] !== '') { $them('"' . $f['q'] . '"', ['q' => '']); }
if ($f['diem_den'] > 0) { $r = tour_q($conn, 'SELECT ten_diem_den FROM diem_den WHERE ma_diem_den = ?', 'i', [$f['diem_den']]); if ($r) { $them('Điểm đến: ' . $r[0]['ten_diem_den'], ['diem_den' => 0]); } }
    if ($f['xp'] > 0) { $r = tour_q($conn, 'SELECT ten_diem FROM diem_khoi_hanh WHERE ma_diem_khoi_hanh = ?', 'i', [$f['xp']]); if ($r) { $them('Từ ' . $r[0]['ten_diem'], ['xp' => 0]); } }
    if ($f['mien'] !== '') { $them('Miền ' . $f['mien'], ['mien' => '']); }
if ($f['thang'] !== '') { [$y, $m] = explode('-', $f['thang']); $them('Khởi hành tháng ' . (int)$m . '/' . $y, ['thang' => '']); }
    if ($f['nhom'] !== '') { $r = tour_q($conn, 'SELECT ten_nhom FROM nhom_tour WHERE ma_ngan = ?', 's', [$f['nhom']]); if ($r) { $them($r[0]['ten_nhom'], ['nhom' => '']); } }
    if ($f['loai'] === 'trong-ngay') { $them('Tour trong ngày', ['loai' => '']); }
if ($f['khuyen_mai']) { $them('Đang khuyến mãi', ['khuyen_mai' => 0]); }
if ($f['gia_tu'] > 0 || $f['gia_den'] > 0) {
        $nh = $f['gia_tu'] > 0 && $f['gia_den'] > 0 ? tc_tien($f['gia_tu']) . ' – ' . tc_tien($f['gia_den']) : ($f['gia_tu'] > 0 ? 'Từ ' . tc_tien($f['gia_tu']) : 'Đến ' . tc_tien($f['gia_den']));
        $them($nh, ['gia_tu' => 0, 'gia_den' => 0]);
}
    foreach ($f['ngay'] as $k) { $them($tc['ngay'][$k], ['ngay' => array_values(array_diff($f['ngay'], [$k]))]); }
    if ($f['dg'] > 0) { $them('Từ ' . $f['dg'] . ' sao', ['dg' => 0]); }
return $ds;
}

/** Thông tin tour dùng khi đặt (giá, sức chứa, lịch cũ, % giá trẻ em / em bé). @return array|false */
function tour_dat_lay(PDO $pdo, int $ma_tour)
{
    $st = $pdo->prepare("SELECT ma_tour, gia, ten_tour, so_cho_toi_da, lich_khoi_hanh_cu, phan_tram_gia_tre_em, phan_tram_gia_em_be FROM tours WHERE ma_tour = ? LIMIT 1");
    $st->execute([$ma_tour]);
    return $st->fetch();
}

/** Chi tiết tour + tên danh mục (trang chi tiết tour). @return array|null */
function tour_chi_tiet_theo_id(mysqli $conn, int $id): ?array
{
        $sql = "SELECT tours.*, danh_muc.ten_danh_muc FROM tours 
            LEFT JOIN danh_muc ON tours.ma_danh_muc = danh_muc.ma_danh_muc WHERE ma_tour = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $tour = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $tour ?: null;
}

/** Chương trình Tour Giờ Chót đang áp dụng của tour (giá ưu đãi thấp nhất còn suất). @return array|null */
function gio_chot_dang_ap_dung(mysqli $conn, int $id): ?array
{
    $fs_sql = "SELECT gia_khuyen_mai, ngay_ket_thuc, so_suat, da_ban FROM tour_gio_chot WHERE ma_tour = ? AND ngay_ket_thuc > NOW() AND ngay_bat_dau <= NOW() AND da_ban < so_suat AND trang_thai = 'Active' ORDER BY gia_khuyen_mai ASC, ma_gio_chot ASC LIMIT 1";
    $fs_stmt = mysqli_prepare($conn, $fs_sql);
    mysqli_stmt_bind_param($fs_stmt, "i", $id);
    mysqli_stmt_execute($fs_stmt);
    $fs_res = mysqli_stmt_get_result($fs_stmt);
    if ($fs_res && mysqli_num_rows($fs_res) > 0) {
        return mysqli_fetch_assoc($fs_res) ?: null;
    }
    return null;
}
