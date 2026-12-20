<?php
/**
 * app/Services/TourSearchService.php — TẦNG NGHIỆP VỤ — chuẩn hóa bộ lọc / tìm kiếm tour.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */


/**
 * Giá hiển thị tính ở server.
 *  - Có giờ chót: giá = giá giờ chót, giá gạch ngang = giá bán thường.
 *  - Không: nếu tour có gia_goc > giá bán thì gạch giá gốc; % giảm tính lại từ hai giá (tối đa 90%).
 *  - "Giá từ": mức thấp nhất giữa giá tour và giá riêng của các ngày khởi hành.
 * @return array{gia:int,gia_goc:?int,giam:int,gia_tu:int}
 */
function tour_gia_hien_thi(array $t): array
{
$ban = (int)round((float)($t['gia'] ?? 0));
$goc = null; $gia = $ban;
$fl = $t['_flash'] ?? null;
if ($fl && (float)$fl['gia_khuyen_mai'] > 0 && (float)$fl['gia_khuyen_mai'] < $ban) {
        $gia = (int)round((float)$fl['gia_khuyen_mai']);
        $goc = $ban;
} elseif (!empty($t['gia_goc']) && (float)$t['gia_goc'] > $ban) {
        $goc = (int)round((float)$t['gia_goc']);
}
    $giam = ($goc && $goc > 0) ? (int)min(90, max(0, round((1 - $gia / $goc) * 100))) : 0;
$gia_tu = $gia;
foreach (($t['_dep'] ?? []) as $d) {
    if ($d['gia_nguoi_lon'] !== null && (int)$d['gia_nguoi_lon'] > 0) { $gia_tu = min($gia_tu, (int)$d['gia_nguoi_lon']); }
}
return ['gia' => $gia, 'gia_goc' => $goc, 'giam' => $giam, 'gia_tu' => $gia_tu];
}

/** Các mức giá nhanh (chip) dùng chung cho hộp tìm kiếm và trang kết quả. Giá trị dạng "tối_thiểu-tối_đa" (0 = không giới hạn). */
function tim_kiem_muc_gia(): array
{
    return ['0-2000000' => 'Dưới 2 triệu', '2000000-4000000' => '2 – 4 triệu', '4000000-6000000' => '4 – 6 triệu', '6000000-0' => 'Trên 6 triệu'];
}

/** Tách chuỗi giá "min-max" thành [min,max] số nguyên không âm (sai định dạng => [0,0]). */
function tim_kiem_tach_gia(string $s): array
{
if (!preg_match('/^(\d{1,9})-(\d{1,9})$/', $s, $m)) { return [0, 0]; }
    return [(int)$m[1], (int)$m[2]];
}

/* ═══════════════ BỘ LỌC / TÌM KIẾM TOUR (dùng chung list_tours.php + ajax_filter_tours.php) ═══════════════ */

/** Các lựa chọn bộ lọc cố định (khóa => nhãn). */
function tour_loc_tuy_chon(): array
{
    return [
    'ngay' => ['1' => '1 ngày', '2-3' => '2 – 3 ngày', '4-5' => '4 – 5 ngày', '6+' => '6 ngày trở lên'],
        'sort' => ['moi' => 'Mới nhất', 'khoi_hanh' => 'Khởi hành gần nhất', 'gia_tang' => 'Giá thấp đến cao', 'gia_giam' => 'Giá cao đến thấp', 'danh_gia' => 'Đánh giá cao'],
        'dg' => ['0' => 'Tất cả', '4' => 'Từ 4 sao', '3' => 'Từ 3 sao'],
    ];
}

/** Chuẩn hóa mọi tham số lọc (KHÔNG tin dữ liệu từ URL): sai định dạng thì bỏ qua, không báo lỗi SQL. */
function tour_loc_chuan_hoa(array $in): array
{
$tc = tour_loc_tuy_chon();
$f = ['q' => '', 'diem_den' => 0, 'xp' => 0, 'thang' => '', 'mien' => '', 'nhom' => '', 'loai' => '', 'khuyen_mai' => 0,
          'gia_tu' => 0, 'gia_den' => 0, 'ngay' => [], 'dg' => 0, 'sort' => 'moi', 'page' => 1];
    $s = fn(string $k): string => (isset($in[$k]) && is_string($in[$k])) ? $in[$k] : '';   // chỉ nhận chuỗi (mảng/đối tượng => rỗng)
$q = trim($s('q'));
    $f['q'] = mb_substr($q, 0, 60, 'UTF-8');
$f['diem_den'] = max(0, min(1000000, (int)($in['diem_den'] ?? 0)));
    $f['xp'] = max(0, min(1000000, (int)($in['xp'] ?? 0)));
if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $s('thang'))) { $f['thang'] = (string)$in['thang']; }
    $mien = $s('mien');
    $mien = ['Bac' => 'Bắc', 'bac' => 'Bắc', 'Trung' => 'Trung', 'trung' => 'Trung', 'Nam' => 'Nam', 'nam' => 'Nam', 'Bắc' => 'Bắc'][$mien] ?? '';
    $f['mien'] = $mien;
    if (preg_match('/^[a-z0-9-]{1,40}$/', $s('nhom'))) { $f['nhom'] = (string)$in['nhom']; }
    if ($s('loai') === 'trong-ngay') { $f['loai'] = 'trong-ngay'; }
$f['khuyen_mai'] = !empty($in['khuyen_mai']) ? 1 : 0;
    // Giá: chip "min-max" hoặc hai ô số gia_tu / gia_den (ô số được ưu tiên)
    [$a, $b] = tim_kiem_tach_gia($s('gia'));
    $to_int = fn($v) => (is_scalar($v) && preg_match('/^\d{1,9}$/', preg_replace('/[\s.,]/', '', (string)$v) ?? '')) ? (int)preg_replace('/[\s.,]/', '', (string)$v) : 0;
$gt = $to_int($in['gia_tu'] ?? 0); $gd = $to_int($in['gia_den'] ?? 0);
$f['gia_tu'] = $gt > 0 ? $gt : $a;
$f['gia_den'] = $gd > 0 ? $gd : $b;
if ($f['gia_den'] > 0 && $f['gia_tu'] > $f['gia_den']) { [$f['gia_tu'], $f['gia_den']] = [$f['gia_den'], $f['gia_tu']]; }
    foreach ((array)($in['ngay'] ?? []) as $v) { if (is_string($v) && isset($tc['ngay'][$v])) { $f['ngay'][$v] = $v; } }
    // Chỉ cho chọn MỘT khoảng ngày: đủ cả 4 mức (= không lọc gì) thì bỏ lọc; URL cũ có 2-3 mức thì lấy mức đầu tiên
    $f['ngay'] = count($f['ngay']) >= count($tc['ngay']) ? [] : array_slice(array_values($f['ngay']), 0, 1);
$dg = (int)($in['dg'] ?? 0);
    $f['dg'] = in_array($dg, [3, 4], true) ? $dg : 0;
$sort = $s('sort') !== '' ? $s('sort') : 'moi';
    $f['sort'] = isset($tc['sort'][$sort]) ? $sort : 'moi';
    $f['page'] = max(1, min(1000, (int)($in['page'] ?? 1)));
return $f;
}

/** Chuỗi query (đã mã hóa URL) cho bộ lọc; bỏ các giá trị mặc định. $ghi_de thay/bỏ từng tham số (null = bỏ). */
function tour_loc_qs(array $f, array $ghi_de = []): string
{
    $m = $ghi_de + $f;
    $q = [];
    foreach (['q', 'thang', 'mien', 'nhom', 'loai'] as $k) { if (($m[$k] ?? '') !== '' && $m[$k] !== null) { $q[$k] = $m[$k]; } }
    foreach (['diem_den', 'xp', 'gia_tu', 'gia_den', 'dg'] as $k) { if ((int)($m[$k] ?? 0) > 0) { $q[$k] = (int)$m[$k]; } }
    if (!empty($m['khuyen_mai'])) { $q['khuyen_mai'] = 1; }
if (!empty($m['ngay'])) { $q['ngay'] = array_values($m['ngay']); }
    if (($m['sort'] ?? 'moi') !== 'moi') { $q['sort'] = $m['sort']; }
    if ((int)($m['page'] ?? 1) > 1) { $q['page'] = (int)$m['page']; }
    return http_build_query($q);
}
