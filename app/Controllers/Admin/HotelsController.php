<?php
/*
 * admin_hotels.php - Quản lý khách sạn & phòng (admin).
 * Điều hướng trong cùng một file:
 *   (mặc định)                      : danh sách khách sạn + tìm kiếm/lọc/phân trang
 *   ?action=add                     : form thêm khách sạn
 *   ?action=edit&id=N               : form sửa khách sạn
 *   ?hotel_id=N                     : chi tiết khách sạn + danh sách phòng
 *   ?hotel_id=N&room=add            : form thêm phòng
 *   ?hotel_id=N&room=RoomID         : form sửa phòng
 * Ghi dữ liệu: POST + CSRF + prepared statements (do = hotel_save | hotel_delete | room_save | room_delete).
 */
include APP_PATH . '/bootstrap.php';
if (session_status() === PHP_SESSION_NONE) { require_once APP_PATH . '/Core/session_boot.php'; }
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit;
}

$SELF = 'admin_hotels.php';
$REGIONS = ['Bắc', 'Trung', 'Nam'];
$HOTEL_STATUS = ['Active' => ['success', 'Hoạt động', 'bi-check-circle'], 'Inactive' => ['muted', 'Ngừng hoạt động', 'bi-pause-circle']];
$ROOM_STATUS = ['Available' => ['success', 'Hoạt động', 'bi-check-circle'], 'Maintenance' => ['warning', 'Bảo trì', 'bi-tools'], 'Closed' => ['muted', 'Đã đóng', 'bi-slash-circle']];
$PER_PAGE = 10;

/* ───────── Hàm tiện ích ───────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; }
function safe_url($u): string { return anh_hien_thi($u); }   // link http(s) hoặc đường dẫn ảnh nội bộ image/...

function q_exec(mysqli $c, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $st = mysqli_prepare($c, $sql);
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    return $st;
}
function q_all(mysqli $c, string $sql, string $types = '', array $params = []): array
{
    $st = q_exec($c, $sql, $types, $params);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}
function q_row(mysqli $c, string $sql, string $types = '', array $params = []): ?array
{
    $rows = q_all($c, $sql, $types, $params);
    return $rows[0] ?? null;
}
function q_val(mysqli $c, string $sql, string $types = '', array $params = [])
{
    $r = q_row($c, $sql, $types, $params);
    return $r ? array_values($r)[0] : null;
}
function like_escape(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

/** Chuyển chữ tiếng Việt có dấu về ASCII (dùng để sinh mã khách sạn). */
function vn_ascii(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    $groups = ['a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ', 'o' => 'òóọỏõôồốộổỗơờớợởỡ', 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ'];
    $map = [];
    foreach ($groups as $to => $chars) { foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $ch) { $map[$ch] = $to; } }
    return strtr($s, $map);
}

/** Sinh HotelCode dạng HT-XX-NN (XX = chữ cái đầu của thành phố, NN = số thứ tự kế tiếp). */
function gen_hotel_code(mysqli $c, string $city): string
{
    $words = preg_split('/[^a-z]+/', vn_ascii($city), -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) >= 2) { $xx = $words[0][0] . $words[1][0]; }
    elseif (count($words) === 1) { $xx = substr($words[0], 0, 2); }
    else { $xx = 'xx'; }
    $xx = strtoupper(str_pad($xx, 2, 'x'));
    $max = 0;
    foreach (q_all($c, "SELECT ma_so FROM khach_san WHERE ma_so LIKE 'HT-%'") as $r) {
        if (preg_match('/^HT-[A-Z]{2}-(\d+)$/', $r['ma_so'], $m)) { $max = max($max, (int)$m[1]); }
    }
    for ($n = $max + 1; $n < $max + 200; $n++) {
        $code = sprintf('HT-%s-%02d', $xx, $n);
        if (!q_val($c, 'SELECT 1 FROM khach_san WHERE ma_so = ?', 's', [$code])) { return $code; }
    }
    return sprintf('HT-%s-%s', $xx, strtoupper(bin2hex(random_bytes(3))));
}

/** "1.450.000" / "1450000" -> float; null nếu không hợp lệ. */
function parse_vnd(string $s): ?float
{
    $s = trim(str_replace([' ', "\u{00A0}"], '', $s));
    if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $s)) { $s = preg_replace('/[.,]/', '', $s); }
    if (!preg_match('/^\d{1,12}$/', $s)) { return null; }
    return (float)$s;
}

/** Chuẩn hóa tiện nghi: tách theo dấu phẩy/xuống dòng, bỏ trùng, nối lại bằng ", ". */
function norm_amenities(string $s): array
{
    $out = [];
    foreach (preg_split('/[,\r\n]+/u', $s) as $p) {
        $p = trim(preg_replace('/\s+/u', ' ', $p));
        if ($p === '') { continue; }
        $out[mb_strtolower($p, 'UTF-8')] = $p;
    }
    return array_values($out);
}

/** Giữ lại các tham số lọc hợp lệ của trang danh sách. */
function list_params(array $src): array
{
    $p = [];
    foreach (['q', 'region', 'star', 'status'] as $k) {
        if (isset($src[$k]) && is_string($src[$k]) && trim($src[$k]) !== '') { $p[$k] = trim($src[$k]); }
    }
    return $p;
}
function list_url(string $self, array $params, int $page = 1): string
{
    if ($page > 1) { $params['page'] = $page; }
    return $self . ($params ? '?' . http_build_query($params) : '');
}

/* ───────── Xác thực dữ liệu ───────── */
function validate_hotel(mysqli $c, array $in, int $id, array $REGIONS): array
{
    $v = [
        'ma_so' => trim((string)($in['ma_so'] ?? '')),
        'ten_khach_san' => trim((string)($in['ten_khach_san'] ?? '')),
        'dia_chi' => trim((string)($in['dia_chi'] ?? '')),
        'thanh_pho' => trim((string)($in['thanh_pho'] ?? '')),
        'mien' => (string)($in['mien'] ?? ''),
        'so_sao' => (string)($in['so_sao'] ?? ''),
        'mo_ta' => trim((string)($in['mo_ta'] ?? '')),
        'so_dien_thoai_lien_he' => trim((string)($in['so_dien_thoai_lien_he'] ?? '')),
        'email_lien_he' => trim((string)($in['email_lien_he'] ?? '')),
        'anh_dai_dien' => trim((string)($in['anh_dai_dien'] ?? '')),
        'trang_thai' => (string)($in['trang_thai'] ?? 'Active'),
    ];
    $e = [];
    if ($v['ten_khach_san'] === '') { $e['ten_khach_san'] = 'Vui lòng nhập tên khách sạn.'; }
    elseif (mb_strlen($v['ten_khach_san']) > 255) { $e['ten_khach_san'] = 'Tên khách sạn tối đa 255 ký tự.'; }
    if ($v['thanh_pho'] === '') { $e['thanh_pho'] = 'Vui lòng nhập thành phố/tỉnh.'; }
    elseif (mb_strlen($v['thanh_pho']) > 100) { $e['thanh_pho'] = 'Thành phố tối đa 100 ký tự.'; }
    if ($v['dia_chi'] === '') { $e['dia_chi'] = 'Vui lòng nhập địa chỉ.'; }
    elseif (mb_strlen($v['dia_chi']) > 255) { $e['dia_chi'] = 'Địa chỉ tối đa 255 ký tự.'; }
    if (!in_array($v['mien'], $REGIONS, true)) { $e['mien'] = 'Vui lòng chọn miền.'; }
    if (!preg_match('/^[1-5]$/', $v['so_sao'])) { $e['so_sao'] = 'Hạng sao phải từ 1 đến 5.'; }
    if (!in_array($v['trang_thai'], ['Active', 'Inactive'], true)) { $e['trang_thai'] = 'Trạng thái không hợp lệ.'; }
    if (mb_strlen($v['mo_ta']) > 5000) { $e['mo_ta'] = 'Mô tả tối đa 5000 ký tự.'; }
    if ($v['so_dien_thoai_lien_he'] !== '' && !preg_match('/^[0-9+\-\s().]{8,20}$/', $v['so_dien_thoai_lien_he'])) { $e['so_dien_thoai_lien_he'] = 'Số điện thoại không hợp lệ (8–20 ký tự số, + - ( ) .).'; }
    if ($v['email_lien_he'] !== '') {
        if (mb_strlen($v['email_lien_he']) > 100 || !filter_var($v['email_lien_he'], FILTER_VALIDATE_EMAIL)) { $e['email_lien_he'] = 'Email không hợp lệ.'; }
    }
    if ($v['anh_dai_dien'] !== '') {
        if (!anh_url_hop_le($v['anh_dai_dien'])) {
            $e['anh_dai_dien'] = 'Link ảnh phải bắt đầu bằng http:// hoặc https:// (tối đa 500 ký tự), hoặc là đường dẫn ảnh trong thư mục image/.';
        }
    }
    if ($v['ma_so'] !== '') {
        if (!preg_match('/^[A-Za-z0-9_-]{3,50}$/', $v['ma_so'])) { $e['ma_so'] = 'Mã gồm chữ, số, dấu - hoặc _ (3–50 ký tự).'; }
        elseif (q_val($c, 'SELECT 1 FROM khach_san WHERE ma_so = ? AND ma_khach_san <> ?', 'si', [$v['ma_so'], $id])) { $e['ma_so'] = 'Mã khách sạn này đã tồn tại.'; }
    }
    return [$v, $e];
}

function validate_room(mysqli $c, array $in, int $hotel_id, int $room_id): array
{
    $v = [
        'ten_loai_phong' => trim((string)($in['ten_loai_phong'] ?? '')),
        'ma_loai_phong' => trim((string)($in['ma_loai_phong'] ?? '')),
        'suc_chua_nguoi_lon' => trim((string)($in['suc_chua_nguoi_lon'] ?? '')),
        'suc_chua_tre_em' => trim((string)($in['suc_chua_tre_em'] ?? '')),
        'gia_moi_dem' => trim((string)($in['gia_moi_dem'] ?? '')),
        'tien_nghi' => (string)($in['tien_nghi'] ?? ''),
        'mo_ta' => trim((string)($in['mo_ta'] ?? '')),
        'anh_dai_dien' => trim((string)($in['anh_dai_dien'] ?? '')),
        'trang_thai' => (string)($in['trang_thai'] ?? 'Available'),
    ];
    $e = [];
    if ($v['ten_loai_phong'] === '') { $e['ten_loai_phong'] = 'Vui lòng nhập tên loại phòng.'; }
    elseif (mb_strlen($v['ten_loai_phong']) > 150) { $e['ten_loai_phong'] = 'Tên loại phòng tối đa 150 ký tự.'; }
    if ($v['ma_loai_phong'] === '') { $e['ma_loai_phong'] = 'Vui lòng nhập mã loại phòng.'; }
    elseif (!preg_match('/^[A-Za-z0-9_-]{2,50}$/', $v['ma_loai_phong'])) { $e['ma_loai_phong'] = 'Mã gồm chữ, số, dấu - hoặc _ (2–50 ký tự).'; }
    elseif (q_val($c, 'SELECT 1 FROM phong_khach_san WHERE ma_khach_san = ? AND ma_loai_phong = ? AND ma_phong_khach_san <> ?', 'isi', [$hotel_id, $v['ma_loai_phong'], $room_id])) { $e['ma_loai_phong'] = 'Mã loại phòng đã tồn tại trong khách sạn này.'; }
    if (!preg_match('/^\d{1,2}$/', $v['suc_chua_nguoi_lon']) || (int)$v['suc_chua_nguoi_lon'] < 1 || (int)$v['suc_chua_nguoi_lon'] > 20) { $e['suc_chua_nguoi_lon'] = 'Người lớn từ 1 đến 20.'; }
    if (!preg_match('/^\d{1,2}$/', $v['suc_chua_tre_em']) || (int)$v['suc_chua_tre_em'] > 20) { $e['suc_chua_tre_em'] = 'Trẻ em từ 0 đến 20.'; }
    $price = parse_vnd($v['gia_moi_dem']);
    if ($price === null || $price <= 0) { $e['gia_moi_dem'] = 'Giá/đêm phải là số lớn hơn 0 (ví dụ 1450000).'; }
    elseif ($price > 1000000000) { $e['gia_moi_dem'] = 'Giá/đêm quá lớn (tối đa 1.000.000.000 ₫).'; }
    $am = norm_amenities($v['tien_nghi']);
    if (count($am) > 40) { $e['tien_nghi'] = 'Tối đa 40 tiện nghi.'; }
    else {
        foreach ($am as $a) { if (mb_strlen($a) > 80) { $e['tien_nghi'] = 'Mỗi tiện nghi tối đa 80 ký tự.'; break; } }
    }
    if (mb_strlen($v['mo_ta']) > 3000) { $e['mo_ta'] = 'Mô tả tối đa 3000 ký tự.'; }
    if ($v['anh_dai_dien'] !== '') {
        if (!anh_url_hop_le($v['anh_dai_dien'])) {
            $e['anh_dai_dien'] = 'Link ảnh phải bắt đầu bằng http:// hoặc https:// (tối đa 500 ký tự), hoặc là đường dẫn ảnh trong thư mục image/.';
        }
    }
    if (!in_array($v['trang_thai'], ['Available', 'Maintenance', 'Closed'], true)) { $e['trang_thai'] = 'Trạng thái không hợp lệ.'; }
    $v['_price'] = $price;
    $v['_amenities'] = implode(', ', $am);
    return [$v, $e];
}

/* ───────── Xác định màn hình (GET) ───────── */
$view = 'list';
$view_hotel = null;
$view_room = null;
$view_id = 0;
$room_id = 0;
if (isset($_GET['hotel_id'])) {
    $view_id = (int)$_GET['hotel_id'];
    $view = 'detail';
    if (isset($_GET['room'])) {
        $view = 'room_form';
        $room_id = ($_GET['room'] === 'add') ? 0 : (int)$_GET['room'];
    }
} elseif (($_GET['action'] ?? '') === 'add') {
    $view = 'hotel_form';
} elseif (($_GET['action'] ?? '') === 'edit') {
    $view = 'hotel_form';
    $view_id = (int)($_GET['id'] ?? 0);
}

$form_errors = [];
$form_old = null;

/* ───────── Xử lý POST (trước khi xuất HTML) ───────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['do'] ?? '');
    $back = [];
    if (!empty($_POST['back']) && is_string($_POST['back'])) { parse_str($_POST['back'], $b); $back = list_params(is_array($b) ? $b : []); }
    $back_page = isset($_POST['back_page']) ? max(1, (int)$_POST['back_page']) : 1;

    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $SELF);
        exit;
    }

    try {
        if ($do === 'hotel_delete') {
            $id = (int)($_POST['id'] ?? 0);
            $from_detail = (($_POST['from'] ?? '') === 'detail');
            $hotel = q_row($conn, 'SELECT ma_khach_san, ten_khach_san, trang_thai FROM khach_san WHERE ma_khach_san = ?', 'i', [$id]);
            $dest = list_url($SELF, $back, $back_page);
            if (!$hotel) {
                flash_set('danger', 'Không tìm thấy khách sạn cần xóa.');
                header('Location: ' . $dest); exit;
            }
            $bk = (int)q_val($conn, 'SELECT COUNT(*) FROM don_dat_phong WHERE ma_khach_san = ?', 'i', [$id]);
            $soft = $bk > 0;
            if (!$soft) {
                try {
                    mysqli_begin_transaction($conn);
                    q_exec($conn, 'DELETE FROM phong_khach_san WHERE ma_khach_san = ?', 'i', [$id]);
                    $st = q_exec($conn, 'DELETE FROM khach_san WHERE ma_khach_san = ?', 'i', [$id]);
                    $aff = mysqli_stmt_affected_rows($st);
                    mysqli_commit($conn);
                    if ($aff > 0) {
                        flash_set('success', 'Đã xóa khách sạn “' . $hotel['ten_khach_san'] . '” và các phòng thuộc khách sạn.');
                    } else {
                        flash_set('danger', 'Không xóa được khách sạn. Vui lòng thử lại.');
                    }
                    header('Location: ' . $dest); exit;
                } catch (mysqli_sql_exception $e) {
                    mysqli_rollback($conn);
                    if ((int)$e->getCode() !== 1451) { throw $e; }
                    $bk = (int)q_val($conn, 'SELECT COUNT(*) FROM don_dat_phong WHERE ma_khach_san = ?', 'i', [$id]);
                    $soft = true;
                }
            }
            if ($soft) {
                if ($hotel['trang_thai'] === 'Inactive') {
                    flash_set('info', 'Không thể xóa hẳn “' . $hotel['ten_khach_san'] . '” vì đã có ' . $bk . ' yêu cầu đặt phòng. Khách sạn này đã ở trạng thái Ngừng hoạt động.');
                } else {
                    q_exec($conn, "UPDATE khach_san SET trang_thai = 'Inactive' WHERE ma_khach_san = ?", 'i', [$id]);
                    flash_set('warning', 'Không thể xóa hẳn “' . $hotel['ten_khach_san'] . '” vì đã có ' . $bk . ' yêu cầu đặt phòng tham chiếu. Đã chuyển sang trạng thái Ngừng hoạt động.');
                }
                header('Location: ' . ($from_detail ? $SELF . '?hotel_id=' . $id : $dest)); exit;
            }
        } elseif ($do === 'room_delete') {
            $rid = (int)($_POST['room_id'] ?? 0);
            $hid = (int)($_POST['hotel_id'] ?? 0);
            $dest = $SELF . '?hotel_id=' . $hid;
            $room = q_row($conn, 'SELECT ma_phong_khach_san, ten_loai_phong, trang_thai FROM phong_khach_san WHERE ma_phong_khach_san = ? AND ma_khach_san = ?', 'ii', [$rid, $hid]);
            if (!$room) {
                flash_set('danger', 'Không tìm thấy phòng cần xóa.');
                header('Location: ' . $dest); exit;
            }
            $bk = (int)q_val($conn, 'SELECT COUNT(*) FROM don_dat_phong WHERE ma_phong_khach_san = ?', 'i', [$rid]);
            $soft = $bk > 0;
            if (!$soft) {
                try {
                    $st = q_exec($conn, 'DELETE FROM phong_khach_san WHERE ma_phong_khach_san = ? AND ma_khach_san = ?', 'ii', [$rid, $hid]);
                    if (mysqli_stmt_affected_rows($st) > 0) { flash_set('success', 'Đã xóa phòng “' . $room['ten_loai_phong'] . '”.'); }
                    else { flash_set('danger', 'Không xóa được phòng. Vui lòng thử lại.'); }
                    header('Location: ' . $dest); exit;
                } catch (mysqli_sql_exception $e) {
                    if ((int)$e->getCode() !== 1451) { throw $e; }
                    $bk = (int)q_val($conn, 'SELECT COUNT(*) FROM don_dat_phong WHERE ma_phong_khach_san = ?', 'i', [$rid]);
                    $soft = true;
                }
            }
            if ($soft) {
                if ($room['trang_thai'] === 'Closed') {
                    flash_set('info', 'Không thể xóa hẳn phòng “' . $room['ten_loai_phong'] . '” vì đã có ' . $bk . ' yêu cầu đặt phòng. Phòng này đã ở trạng thái Đã đóng.');
                } else {
                    q_exec($conn, "UPDATE phong_khach_san SET trang_thai = 'Closed' WHERE ma_phong_khach_san = ? AND ma_khach_san = ?", 'ii', [$rid, $hid]);
                    flash_set('warning', 'Không thể xóa hẳn phòng “' . $room['ten_loai_phong'] . '” vì đã có ' . $bk . ' yêu cầu đặt phòng tham chiếu. Đã chuyển sang trạng thái Đã đóng.');
                }
                header('Location: ' . $dest); exit;
            }
        } elseif ($do === 'hotel_save') {
            $id = (int)($_POST['id'] ?? 0);
            $existing = null;
            if ($id > 0) {
                $existing = q_row($conn, 'SELECT * FROM khach_san WHERE ma_khach_san = ?', 'i', [$id]);
                if (!$existing) { flash_set('danger', 'Không tìm thấy khách sạn cần sửa.'); header('Location: ' . $SELF); exit; }
            }
            [$v, $form_errors] = validate_hotel($conn, $_POST, $id, $REGIONS);
            $form_old = $v;
            if (!$form_errors) {
                $auto = ($v['ma_so'] === '');
                $desc = $v['mo_ta'] !== '' ? $v['mo_ta'] : null;
                $phone = $v['so_dien_thoai_lien_he'] !== '' ? $v['so_dien_thoai_lien_he'] : null;
                $mail = $v['email_lien_he'] !== '' ? $v['email_lien_he'] : null;
                $img = $v['anh_dai_dien'] !== '' ? anh_noi_bo_hoa($v['anh_dai_dien'], 'khach-san') : null;
                $star = (int)$v['so_sao'];
                if ($existing) {
                    $code = $auto ? $existing['ma_so'] : $v['ma_so'];
                    q_exec($conn, 'UPDATE khach_san SET ma_so=?, ten_khach_san=?, dia_chi=?, thanh_pho=?, mien=?, so_sao=?, mo_ta=?, so_dien_thoai_lien_he=?, email_lien_he=?, anh_dai_dien=?, trang_thai=? WHERE ma_khach_san=?',
                        'sssssisssssi', [$code, $v['ten_khach_san'], $v['dia_chi'], $v['thanh_pho'], $v['mien'], $star, $desc, $phone, $mail, $img, $v['trang_thai'], $id]);
                    flash_set('success', 'Đã cập nhật khách sạn “' . $v['ten_khach_san'] . '”.');
                    header('Location: ' . $SELF . '?hotel_id=' . $id); exit;
                }
                $new_id = 0;
                for ($try = 0; $try < 4 && !$new_id && !$form_errors; $try++) {
                    $code = $auto ? gen_hotel_code($conn, $v['thanh_pho']) : $v['ma_so'];
                    try {
                        $st = q_exec($conn, 'INSERT INTO khach_san (ma_so, ten_khach_san, dia_chi, thanh_pho, mien, so_sao, mo_ta, so_dien_thoai_lien_he, email_lien_he, anh_dai_dien, trang_thai) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                            'sssssisssss', [$code, $v['ten_khach_san'], $v['dia_chi'], $v['thanh_pho'], $v['mien'], $star, $desc, $phone, $mail, $img, $v['trang_thai']]);
                        $new_id = (int)$st->insert_id;
                    } catch (mysqli_sql_exception $e) {
                        if ((int)$e->getCode() !== 1062) { throw $e; }
                        if (!$auto) { $form_errors['ma_so'] = 'Mã khách sạn này đã tồn tại.'; }
                    }
                }
                if ($new_id) {
                    flash_set('success', 'Đã thêm khách sạn “' . $v['ten_khach_san'] . '” (mã ' . $code . '). Hãy thêm loại phòng cho khách sạn.');
                    header('Location: ' . $SELF . '?hotel_id=' . $new_id); exit;
                }
                if (!$form_errors) { flash_set('danger', 'Không tạo được mã khách sạn duy nhất. Vui lòng nhập mã thủ công.'); }
            }
        } elseif ($do === 'room_save') {
            $hid = (int)($_POST['hotel_id'] ?? 0);
            $rid = (int)($_POST['room_id'] ?? 0);
            $hotel = q_row($conn, 'SELECT ma_khach_san, ten_khach_san FROM khach_san WHERE ma_khach_san = ?', 'i', [$hid]);
            if (!$hotel) { flash_set('danger', 'Không tìm thấy khách sạn.'); header('Location: ' . $SELF); exit; }
            if ($rid > 0 && !q_val($conn, 'SELECT 1 FROM phong_khach_san WHERE ma_phong_khach_san = ? AND ma_khach_san = ?', 'ii', [$rid, $hid])) {
                flash_set('danger', 'Không tìm thấy phòng cần sửa.'); header('Location: ' . $SELF . '?hotel_id=' . $hid); exit;
            }
            [$v, $form_errors] = validate_room($conn, $_POST, $hid, $rid);
            $form_old = $v;
            if (!$form_errors) {
                $am = $v['_amenities'] !== '' ? $v['_amenities'] : null;
                $desc = $v['mo_ta'] !== '' ? $v['mo_ta'] : null;
                $img = $v['anh_dai_dien'] !== '' ? anh_noi_bo_hoa($v['anh_dai_dien'], 'phong') : null;
                $adults = (int)$v['suc_chua_nguoi_lon'];
                $child = (int)$v['suc_chua_tre_em'];
                $price = (string)$v['_price'];
                if ($rid > 0) {
                    q_exec($conn, 'UPDATE phong_khach_san SET ma_loai_phong=?, ten_loai_phong=?, suc_chua_nguoi_lon=?, suc_chua_tre_em=?, gia_moi_dem=?, tien_nghi=?, mo_ta=?, anh_dai_dien=?, trang_thai=? WHERE ma_phong_khach_san=? AND ma_khach_san=?',
                        'ssiisssssii', [$v['ma_loai_phong'], $v['ten_loai_phong'], $adults, $child, $price, $am, $desc, $img, $v['trang_thai'], $rid, $hid]);
                    flash_set('success', 'Đã cập nhật phòng “' . $v['ten_loai_phong'] . '”.');
                } else {
                    q_exec($conn, 'INSERT INTO phong_khach_san (ma_khach_san, ma_loai_phong, ten_loai_phong, suc_chua_nguoi_lon, suc_chua_tre_em, gia_moi_dem, tien_nghi, mo_ta, anh_dai_dien, trang_thai) VALUES (?,?,?,?,?,?,?,?,?,?)',
                        'issiisssss', [$hid, $v['ma_loai_phong'], $v['ten_loai_phong'], $adults, $child, $price, $am, $desc, $img, $v['trang_thai']]);
                    flash_set('success', 'Đã thêm phòng “' . $v['ten_loai_phong'] . '”.');
                }
                header('Location: ' . $SELF . '?hotel_id=' . $hid); exit;
            }
        } else {
            flash_set('danger', 'Thao tác không hợp lệ.');
            header('Location: ' . $SELF); exit;
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_hotels.php: ' . $e->getMessage());
        flash_set('danger', 'Không thể lưu dữ liệu do lỗi hệ thống. Vui lòng thử lại sau.');
        $dest_err = $SELF;
        if (!empty($_POST['hotel_id'])) { $dest_err .= '?hotel_id=' . (int)$_POST['hotel_id']; }
        header('Location: ' . $dest_err); exit;
    }
}

/* ───────── Nạp dữ liệu hiển thị ───────── */
$list_rows = [];
$total = 0;
$total_pages = 1;
$page = 1;
$params = [];
$rooms = [];
$booking_count = 0;
$stats_total = 0;
$stats_active = 0;
$stats_rooms = 0;

if ($view === 'list') {
    $params = list_params($_GET);
    $where = [];
    $types = '';
    $args = [];
    if (isset($params['q'])) {
        $where[] = '(h.ten_khach_san LIKE ? OR h.ma_so LIKE ? OR h.thanh_pho LIKE ? OR h.dia_chi LIKE ?)';
        $like = like_escape($params['q']);
        $types .= 'ssss'; array_push($args, $like, $like, $like, $like);
    }
    if (isset($params['region'])) {
        if (in_array($params['region'], $REGIONS, true)) { $where[] = 'h.mien = ?'; $types .= 's'; $args[] = $params['region']; } else { unset($params['region']); }
    }
    if (isset($params['star'])) {
        if (preg_match('/^[1-5]$/', $params['star'])) { $where[] = 'h.so_sao = ?'; $types .= 'i'; $args[] = (int)$params['star']; } else { unset($params['star']); }
    }
    if (isset($params['status'])) {
        if (isset($HOTEL_STATUS[$params['status']])) { $where[] = 'h.trang_thai = ?'; $types .= 's'; $args[] = $params['status']; } else { unset($params['status']); }
    }
    $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int)q_val($conn, 'SELECT COUNT(*) FROM khach_san h' . $wsql, $types, $args);
    $total_pages = max(1, (int)ceil($total / $PER_PAGE));
    $page = min(max(1, (int)($_GET['page'] ?? 1)), $total_pages);
    $offset = ($page - 1) * $PER_PAGE;
    $list_rows = q_all($conn,
        "SELECT h.*, COALESCE(r.cnt, 0) AS room_cnt, r.min_price
         FROM khach_san h
         LEFT JOIN (SELECT ma_khach_san, COUNT(*) AS cnt, MIN(CASE WHEN trang_thai = 'Available' THEN gia_moi_dem END) AS min_price FROM phong_khach_san GROUP BY ma_khach_san) r ON r.ma_khach_san = h.ma_khach_san
         $wsql ORDER BY h.ma_khach_san DESC LIMIT ? OFFSET ?",
        $types . 'ii', array_merge($args, [$PER_PAGE, $offset]));
    $stats_total = (int)q_val($conn, 'SELECT COUNT(*) FROM khach_san');
    $stats_active = (int)q_val($conn, "SELECT COUNT(*) FROM khach_san WHERE trang_thai = 'Active'");
    $stats_rooms = (int)q_val($conn, 'SELECT COUNT(*) FROM phong_khach_san');
} else {
    if ($view_id > 0) { $view_hotel = q_row($conn, 'SELECT * FROM khach_san WHERE ma_khach_san = ?', 'i', [$view_id]); }
    if (!$view_hotel && !($view === 'hotel_form' && ($_GET['action'] ?? '') === 'add')) {
        flash_set('danger', 'Không tìm thấy khách sạn được yêu cầu.');
        header('Location: ' . $SELF); exit;
    }
    if ($view === 'room_form' && $room_id > 0) {
        $view_room = q_row($conn, 'SELECT * FROM phong_khach_san WHERE ma_phong_khach_san = ? AND ma_khach_san = ?', 'ii', [$room_id, $view_id]);
        if (!$view_room) {
            flash_set('danger', 'Không tìm thấy phòng được yêu cầu.');
            header('Location: ' . $SELF . '?hotel_id=' . $view_id); exit;
        }
    }
    if ($view === 'detail') {
        $rooms = q_all($conn, 'SELECT r.*, (SELECT COUNT(*) FROM don_dat_phong b WHERE b.ma_phong_khach_san = r.ma_phong_khach_san) AS bk_cnt FROM phong_khach_san r WHERE r.ma_khach_san = ? ORDER BY r.gia_moi_dem ASC, r.ma_phong_khach_san ASC', 'i', [$view_id]);
        $booking_count = (int)q_val($conn, 'SELECT COUNT(*) FROM don_dat_phong WHERE ma_khach_san = ?', 'i', [$view_id]);
    }
}

/* ───────── Tiêu đề trang & breadcrumb ───────── */
$adm_title = 'Khách sạn & phòng';
$adm_crumbs = [];
if ($view === 'detail') { $adm_title = 'Chi tiết khách sạn'; $adm_crumbs = ['Khách sạn & phòng' => $SELF]; }
elseif ($view === 'hotel_form') { $adm_title = $view_hotel ? 'Sửa khách sạn' : 'Thêm khách sạn'; $adm_crumbs = ['Khách sạn & phòng' => $SELF]; }
elseif ($view === 'room_form') {
    $adm_title = $view_room ? 'Sửa phòng' : 'Thêm phòng';
    $adm_crumbs = ['Khách sạn & phòng' => $SELF, (string)$view_hotel['ten_khach_san'] => $SELF . '?hotel_id=' . $view_id];
}
$csrf = csrf_token();

// Giao diện: Views/admin/hotels.php
require VIEW_PATH . '/admin/hotels.php';
