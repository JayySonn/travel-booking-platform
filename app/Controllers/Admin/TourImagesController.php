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

$tour_id = (int)($_GET['tour_id'] ?? 0);
if ($tour_id <= 0) {
    header('Location: admin_list_tours.php');
    exit();
}

// Chặn thao tác trên tour không tồn tại
$tour = null;
try {
    $stmt = mysqli_prepare($conn, "SELECT ma_tour, ten_tour FROM tours WHERE ma_tour = ?");
    mysqli_stmt_bind_param($stmt, "i", $tour_id);
    mysqli_stmt_execute($stmt);
    $tour = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log('admin_tour_images load tour: ' . $e->getMessage());
}
if (!$tour) {
    flash_set('warning', 'Không tìm thấy tour để quản lý ảnh (có thể đã bị xóa).');
    header('Location: admin_list_tours.php');
    exit();
}

$self = 'admin_tour_images.php?tour_id=' . $tour_id;
$add_error = '';
$add_value = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $self);
        exit();
    }
    $action = $_POST['action'] ?? '';

    // --- Thêm ảnh phụ ---
    if ($action === 'add') {
        $add_value = trim((string)($_POST['image_url'] ?? ''));
        $scheme = strtolower((string)parse_url($add_value, PHP_URL_SCHEME));
        if ($add_value === '') {
            $add_error = 'Vui lòng nhập đường dẫn ảnh.';
        } elseif (mb_strlen($add_value) > 500) {
            $add_error = 'Đường dẫn ảnh tối đa 500 ký tự.';
        } elseif (!anh_url_hop_le($add_value)) {
            $add_error = 'Đường dẫn ảnh phải là địa chỉ http:// hoặc https:// hợp lệ, hoặc đường dẫn ảnh trong thư mục image/.';
        } else {
            $add_value = anh_noi_bo_hoa($add_value, 'tour');   // dán link ngoài thì tự tải ảnh về thư mục image/
            try {
                $stmt = mysqli_prepare($conn, "SELECT ma_anh_tour FROM anh_tour WHERE ma_tour = ? AND duong_dan_anh = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "is", $tour_id, $add_value);
                mysqli_stmt_execute($stmt);
                $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if ($dup) {
                    $add_error = 'Ảnh này đã có trong thư viện của tour.';
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO anh_tour (ma_tour, duong_dan_anh) VALUES (?, ?)");
                    mysqli_stmt_bind_param($stmt, "is", $tour_id, $add_value);
                    mysqli_stmt_execute($stmt);
                    $ok = mysqli_stmt_affected_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);
                    if ($ok) {
                        flash_set('success', 'Đã thêm ảnh vào thư viện.');
                        header('Location: ' . $self);
                        exit();
                    }
                    $add_error = 'Không thể thêm ảnh. Vui lòng thử lại.';
                }
            } catch (mysqli_sql_exception $e) {
                error_log('admin_tour_images add: ' . $e->getMessage());
                $add_error = 'Không thể thêm ảnh do lỗi hệ thống. Vui lòng thử lại sau.';
            }
        }
    }

    // --- Xóa ảnh phụ (chỉ ảnh thuộc đúng tour này) ---
    elseif ($action === 'delete') {
        $img_id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = mysqli_prepare($conn, "DELETE FROM anh_tour WHERE ma_anh_tour = ? AND ma_tour = ?");
            mysqli_stmt_bind_param($stmt, "ii", $img_id, $tour_id);
            mysqli_stmt_execute($stmt);
            $deleted = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($deleted > 0) { flash_set('success', 'Đã xóa ảnh khỏi thư viện.'); }
            else { flash_set('warning', 'Không tìm thấy ảnh cần xóa (có thể đã bị xóa trước đó).'); }
        } catch (mysqli_sql_exception $e) {
            error_log('admin_tour_images delete: ' . $e->getMessage());
            flash_set('danger', 'Không thể xóa ảnh do lỗi hệ thống. Vui lòng thử lại sau.');
        }
        header('Location: ' . $self);
        exit();
    }
}

// Danh sách ảnh phụ của tour
$images = [];
try {
    $stmt = mysqli_prepare($conn, "SELECT ma_anh_tour, duong_dan_anh FROM anh_tour WHERE ma_tour = ? ORDER BY ma_anh_tour ASC");
    mysqli_stmt_bind_param($stmt, "i", $tour_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) { $images[] = $r; }
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log('admin_tour_images list: ' . $e->getMessage());
}

// Giao diện: Views/admin/tour_images.php
require VIEW_PATH . '/admin/tour_images.php';
