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

// Danh mục
$cats = [];
$cat_ids = [];
try {
    $rc = mysqli_query($conn, "SELECT ma_danh_muc, ten_danh_muc FROM danh_muc ORDER BY ten_danh_muc");
    while ($c = mysqli_fetch_assoc($rc)) { $cats[] = $c; $cat_ids[] = (int)$c['ma_danh_muc']; }
} catch (mysqli_sql_exception $e) {
    error_log('admin_add_tour cats: ' . $e->getMessage());
}

// Giá trị mặc định của form
$f = [
    'tour_name' => '', 'category_id' => '', 'price' => '', 'max_people' => '10', 'duration' => '',
    'region' => '', 'departure_schedule' => '', 'departure_location' => '', 'destination' => '',
    'image_url' => '', 'description' => '',
];
$f += tour_form_mo_rong_doc(null);   // trường mở rộng Giai đoạn 5
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: admin_add_tour.php');
        exit();
    }

    foreach ($f as $k => $_) { $f[$k] = trim((string)($_POST[$k] ?? '')); }
    $f['description'] = trim(str_replace("\r\n", "\n", (string)($_POST['description'] ?? '')));

    // --- Validate phía server ---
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

    if (mb_strlen($f['duration']) > 50) { $errors['duration'] = 'Thời lượng tối đa 50 ký tự.'; }

    if (!in_array($f['region'], ['Bắc', 'Trung', 'Nam'], true)) { $errors['region'] = 'Vui lòng chọn vùng miền (Bắc, Trung hoặc Nam).'; }

    if ($f['departure_schedule'] !== '') {
        $d = DateTime::createFromFormat('!d/m/Y', $f['departure_schedule']);
        if (!$d || $d->format('d/m/Y') !== $f['departure_schedule']) { $errors['departure_schedule'] = 'Ngày khởi hành phải đúng định dạng dd/mm/yyyy (ví dụ 18/08/2026).'; }
        elseif ($d < new DateTime('today')) { $errors['departure_schedule'] = 'Ngày khởi hành không được ở quá khứ.'; }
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
            $stmt = mysqli_prepare($conn, "INSERT INTO tours (ten_tour, ma_danh_muc, gia, so_cho_toi_da, thoi_luong, anh_dai_dien, mo_ta, lich_khoi_hanh_cu, noi_khoi_hanh, diem_den, mien, ma_diem_den, ma_diem_khoi_hanh, so_ngay, so_dem, phuong_tien, gia_goc, phan_tram_giam, noi_bat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sidisssssssiiiisdis", $f['tour_name'], $cat_id, $price, $max_people, $f['duration'], $f['image_url'], $f['description'], $f['departure_schedule'], $f['departure_location'], $f['destination'], $f['region'], $mv['ma_diem_den'], $mv['ma_diem_khoi_hanh'], $mv['so_ngay'], $mv['so_dem'], $mv['phuong_tien'], $mv['gia_goc'], $mv['phan_tram_giam'], $mv['noi_bat']);
            mysqli_stmt_execute($stmt);
            $ok = mysqli_stmt_affected_rows($stmt) > 0;
            mysqli_stmt_close($stmt);
            if ($ok) {
                ghi_nhat_ky('them_tour', 'tour', (int)mysqli_insert_id($conn), null, ['ten_tour' => $f['tour_name'], 'gia' => $price, 'so_cho_toi_da' => $max_people, 'mien' => $f['region']]);
                flash_set('success', 'Đã thêm tour "' . $f['tour_name'] . '" (tối đa ' . $max_people . ' khách).');
                header('Location: admin_list_tours.php');
                exit();
            }
            $errors['_form'] = 'Không thể lưu tour. Vui lòng thử lại.';
        } catch (mysqli_sql_exception $e) {
            error_log('admin_add_tour insert: ' . $e->getMessage());
            $errors['_form'] = 'Không thể lưu tour do lỗi hệ thống. Vui lòng thử lại sau.';
        }
    }
}

function adm_inv(array $errors, string $k): string { return isset($errors[$k]) ? ' is-invalid' : ''; }
function adm_err(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="adm-field-error">' . htmlspecialchars($errors[$k]) . '</div>' : ''; }

// Giao diện: Views/admin/add_tour.php
require VIEW_PATH . '/admin/add_tour.php';
