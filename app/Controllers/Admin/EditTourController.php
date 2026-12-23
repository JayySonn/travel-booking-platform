<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Chưa đăng nhập quản trị -> về trang đăng nhập admin
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}
include APP_PATH . '/bootstrap.php';

// 1. Lấy tour cần sửa (ID luôn lấy từ URL, kể cả khi lưu)
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: admin_list_tours.php');
    exit();
}

$tour = null;
try {
    $stmt = mysqli_prepare($conn, "SELECT * FROM tours WHERE ma_tour = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $tour = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log('admin_edit_tour load: ' . $e->getMessage());
}
if (!$tour) {
    flash_set('warning', 'Không tìm thấy tour cần sửa (có thể đã bị xóa).');
    header('Location: admin_list_tours.php');
    exit();
}

// Danh mục
$cats = [];
$cat_ids = [];
try {
    $rc = mysqli_query($conn, "SELECT ma_danh_muc, ten_danh_muc FROM danh_muc ORDER BY ten_danh_muc");
    while ($c = mysqli_fetch_assoc($rc)) { $cats[] = $c; $cat_ids[] = (int)$c['ma_danh_muc']; }
} catch (mysqli_sql_exception $e) {
    error_log('admin_edit_tour cats: ' . $e->getMessage());
}

// Giá trị hiển thị ban đầu = dữ liệu hiện có
$f = [
    'tour_name' => (string)$tour['ten_tour'],
    'category_id' => (string)($tour['ma_danh_muc'] ?? ''),
    'price' => is_numeric($tour['gia']) ? number_format((float)$tour['gia'], 0, '', '.') : '',
    'max_people' => (string)($tour['so_cho_toi_da'] ?? '10'),
    'duration' => (string)($tour['thoi_luong'] ?? ''),
    'region' => (string)($tour['mien'] ?? ''),
    'departure_schedule' => (string)($tour['lich_khoi_hanh_cu'] ?? ''),
    'departure_location' => (string)($tour['noi_khoi_hanh'] ?? ''),
    'destination' => (string)($tour['diem_den'] ?? ''),
    'image_url' => (string)($tour['anh_dai_dien'] ?? ''),
    'description' => (string)($tour['mo_ta'] ?? ''),
];
$f += tour_form_mo_rong_doc($tour);   // trường mở rộng Giai đoạn 5
$errors = [];

// 2. Xử lý lưu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: admin_edit_tour.php?id=' . $id);
        exit();
    }

    foreach ($f as $k => $_) { $f[$k] = trim((string)($_POST[$k] ?? '')); }
    $f['description'] = trim(str_replace("\r\n", "\n", (string)($_POST['description'] ?? '')));

    if ($f['tour_name'] === '') { $errors['tour_name'] = 'Vui lòng nhập tên tour.'; }
    elseif (mb_strlen($f['tour_name']) < 5) { $errors['tour_name'] = 'Tên tour tối thiểu 5 ký tự.'; }
    elseif (mb_strlen($f['tour_name']) > 250) { $errors['tour_name'] = 'Tên tour tối đa 250 ký tự.'; }

    $cat_id = (int)$f['category_id'];
    if ($cat_id <= 0 || !in_array($cat_id, $cat_ids, true)) { $errors['category_id'] = 'Vui lòng chọn danh mục hợp lệ.'; }

    $price_digits = preg_replace('/[^\d]/', '', $f['price']);
    $price = ($price_digits !== '') ? (float)$price_digits : 0;
    if ($price <= 0) { $errors['price'] = 'Giá tour phải là số nguyên dương.'; }
    elseif ($price > VRules::PRICE_MAX) { $errors['price'] = 'Giá tour tối đa ' . number_format(VRules::PRICE_MAX, 0, ',', '.') . ' đ.'; }

    $max_people = filter_var($f['max_people'], FILTER_VALIDATE_INT);
    if ($max_people === false || $max_people <= 0) { $errors['max_people'] = 'Số khách tối đa phải là số nguyên lớn hơn 0.'; }
    elseif ($max_people > 1000) { $errors['max_people'] = 'Số khách tối đa không quá 1000.'; }
    else {
        // Không cho giảm sức chứa xuống thấp hơn số khách đã đặt (các đơn chưa hủy)
        $stb = mysqli_prepare($conn, "SELECT COALESCE(SUM(so_nguoi), 0) FROM don_dat_tour WHERE ma_tour = ? AND trang_thai <> 'Đã hủy'");
        mysqli_stmt_bind_param($stb, 'i', $id);
        mysqli_stmt_execute($stb);
        mysqli_stmt_bind_result($stb, $already_booked);
        mysqli_stmt_fetch($stb);
        mysqli_stmt_close($stb);
        if ($max_people < (int)$already_booked) { $errors['max_people'] = 'Đã có ' . (int)$already_booked . ' khách đặt tour này, số khách tối đa không được nhỏ hơn con số đó.'; }
    }

    if (mb_strlen($f['duration']) > 50) { $errors['duration'] = 'Thời lượng tối đa 50 ký tự.'; }

    if (!in_array($f['region'], ['Bắc', 'Trung', 'Nam'], true)) { $errors['region'] = 'Vui lòng chọn vùng miền (Bắc, Trung hoặc Nam).'; }

    if ($f['departure_schedule'] !== '') {
        $d = DateTime::createFromFormat('!d/m/Y', $f['departure_schedule']);
        if (!$d || $d->format('d/m/Y') !== $f['departure_schedule']) { $errors['departure_schedule'] = 'Ngày khởi hành phải đúng định dạng dd/mm/yyyy (ví dụ 18/08/2026).'; }
    }
    if (mb_strlen($f['departure_location']) > 255) { $errors['departure_location'] = 'Nơi xuất phát tối đa 255 ký tự.'; }
    if (mb_strlen($f['destination']) > 100) { $errors['destination'] = 'Điểm đến tối đa 100 ký tự.'; }

    if ($f['image_url'] !== '' && !anh_url_hop_le($f['image_url'])) { $errors['image_url'] = 'Link ảnh phải là địa chỉ http:// hoặc https:// hợp lệ (tối đa 500 ký tự), hoặc đường dẫn ảnh trong thư mục image/.'; }

    // Giai đoạn 5: trường mở rộng (điểm đến/khởi hành chuẩn hóa, số ngày đêm, phương tiện, giá gốc, nhãn nổi bật)
    $mr = tour_form_mo_rong_kiem_tra(pdo(), $f, (float)$price, (string)$f['region']);
    $errors += $mr['errors'];
    $mv = $mr['v'];
    if ($mv['ten_diem_den'] !== '') { $f['destination'] = $mv['ten_diem_den']; }          // đồng bộ cột chữ cũ để các trang cũ vẫn đúng
    if ($mv['ten_xp'] !== '') { $f['departure_location'] = $mv['ten_xp']; }
    if ($mv['ma_diem_den'] === null && !isset($errors['ma_diem_den'])) { $errors['ma_diem_den'] = 'Vui lòng chọn điểm đến.'; }
    if ($mv['ma_diem_khoi_hanh'] === null && !isset($errors['ma_diem_khoi_hanh'])) { $errors['ma_diem_khoi_hanh'] = 'Vui lòng chọn điểm khởi hành.'; }
    if ($mv['so_ngay'] === null && !isset($errors['so_ngay'])) { $errors['so_ngay'] = 'Vui lòng nhập số ngày.'; }
    if ($mv['so_ngay'] !== null) { $f['duration'] = $mv['so_ngay'] . ' ngày' . ($mv['so_dem'] !== null ? ' ' . $mv['so_dem'] . ' đêm' : ''); }
    if (!$errors) {
        $f['image_url'] = anh_noi_bo_hoa($f['image_url'], 'tour');   // dán link ngoài thì tự tải ảnh về thư mục image/
        try {
            $stmt = mysqli_prepare($conn, "UPDATE tours SET ten_tour = ?, ma_danh_muc = ?, gia = ?, so_cho_toi_da = ?, thoi_luong = ?, anh_dai_dien = ?, mo_ta = ?, lich_khoi_hanh_cu = ?, noi_khoi_hanh = ?, diem_den = ?, mien = ?, ma_diem_den = ?, ma_diem_khoi_hanh = ?, so_ngay = ?, so_dem = ?, phuong_tien = ?, gia_goc = ?, phan_tram_giam = ?, noi_bat = ? WHERE ma_tour = ?");
            mysqli_stmt_bind_param($stmt, "sidisssssssiiiisdisi", $f['tour_name'], $cat_id, $price, $max_people, $f['duration'], $f['image_url'], $f['description'], $f['departure_schedule'], $f['departure_location'], $f['destination'], $f['region'], $mv['ma_diem_den'], $mv['ma_diem_khoi_hanh'], $mv['so_ngay'], $mv['so_dem'], $mv['phuong_tien'], $mv['gia_goc'], $mv['phan_tram_giam'], $mv['noi_bat'], $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            ghi_nhat_ky('sua_tour', 'tour', $id, ['ten_tour' => $tour['ten_tour'], 'gia' => $tour['gia'], 'so_cho_toi_da' => $tour['so_cho_toi_da'], 'mien' => $tour['mien']], ['ten_tour' => $f['tour_name'], 'gia' => $price, 'so_cho_toi_da' => $max_people, 'mien' => $f['region']]);
            flash_set('success', 'Đã cập nhật tour "' . $f['tour_name'] . '".');
            header('Location: admin_list_tours.php');
            exit();
        } catch (mysqli_sql_exception $e) {
            error_log('admin_edit_tour update: ' . $e->getMessage());
            $errors['_form'] = 'Không thể lưu thay đổi do lỗi hệ thống. Vui lòng thử lại sau.';
        }
    }
}

function adm_inv(array $errors, string $k): string { return isset($errors[$k]) ? ' is-invalid' : ''; }
function adm_err(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="adm-field-error">' . htmlspecialchars($errors[$k]) . '</div>' : ''; }

// Giao diện: Views/admin/edit_tour.php
require VIEW_PATH . '/admin/edit_tour.php';
