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

// --- XỬ LÝ XÓA TOUR (POST + CSRF + prepared statements) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $back = 'admin_list_tours.php';
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $back);
        exit();
    }

    $id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = mysqli_prepare($conn, "SELECT ten_tour FROM tours WHERE ma_tour = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $tour_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($id <= 0 || !$tour_row) {
            flash_set('warning', 'Không tìm thấy tour cần xóa (có thể đã bị xóa trước đó).');
        } else {
            // Đếm các bản ghi phụ thuộc
            $counts = [];
            // Tên bảng THẬT (đã đổi sang tiếng Việt); khóa là tên dùng trong thông báo bên dưới
            foreach (['bookings' => 'don_dat_tour', 'reviews' => 'danh_gia', 'tour_images' => 'anh_tour', 'flash_sales' => 'tour_gio_chot'] as $key => $tbl) {
                $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM `$tbl` WHERE ma_tour = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $r = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
                $counts[$key] = (int)$r[0];
                mysqli_stmt_close($stmt);
            }

            if ($counts['bookings'] > 0) {
                flash_set('danger', 'Không thể xóa tour "' . $tour_row['ten_tour'] . '" vì đã có ' . $counts['bookings'] . ' đơn đặt tour. Hãy xử lý các đơn đặt tour này trước.');
            } elseif ($counts['reviews'] > 0) {
                flash_set('danger', 'Không thể xóa tour "' . $tour_row['ten_tour'] . '" vì đang có ' . $counts['reviews'] . ' bình luận/đánh giá của khách. Hãy xóa các bình luận này ở mục Bình luận trước.');
            } else {
                $stmt = mysqli_prepare($conn, "DELETE FROM tours WHERE ma_tour = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $deleted = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);
                if ($deleted > 0) {
                    $extra = [];
                    if ($counts['tour_images'] > 0) { $extra[] = $counts['tour_images'] . ' ảnh phụ'; }
                    if ($counts['flash_sales'] > 0) { $extra[] = $counts['flash_sales'] . ' tour giờ chót'; }
                    ghi_nhat_ky('xoa_tour', 'tour', $id, ['ten_tour' => $tour_row['ten_tour']]);
                    flash_set('success', 'Đã xóa tour "' . $tour_row['ten_tour'] . '"' . ($extra ? ' cùng ' . implode(' và ', $extra) . ' liên quan.' : '.'));
                } else {
                    flash_set('warning', 'Không có tour nào được xóa.');
                }
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_list_tours delete: ' . $e->getMessage());
        flash_set('danger', 'Không thể xóa tour do ràng buộc dữ liệu liên quan. Vui lòng kiểm tra lại các đơn đặt hoặc bình luận của tour.');
    }

    // Giữ bộ lọc/trang hiện tại khi quay lại
    $keep = [];
    foreach (['search', 'region', 'category', 'page'] as $k) {
        if (isset($_POST['ret_' . $k]) && $_POST['ret_' . $k] !== '') { $keep[$k] = (string)$_POST['ret_' . $k]; }
    }
    header('Location: ' . $back . ($keep ? '?' . http_build_query($keep) : ''));
    exit();
}

// --- BỘ LỌC & PHÂN TRANG ---
$search = trim((string)($_GET['search'] ?? ''));
if (mb_strlen($search) > 100) { $search = mb_substr($search, 0, 100); }
$filter_region = in_array($_GET['region'] ?? '', ['Bắc', 'Trung', 'Nam'], true) ? $_GET['region'] : '';
$filter_cat = (int)($_GET['category'] ?? 0);
if ($filter_cat < 0) { $filter_cat = 0; }

$where = ['1=1'];
$types = '';
$bind = [];
if ($search !== '') {
    $where[] = 't.ten_tour LIKE ?';
    $types .= 's';
    $bind[] = '%' . addcslashes($search, '%_\\') . '%';
}
if ($filter_region !== '') {
    $where[] = 't.mien = ?';
    $types .= 's';
    $bind[] = $filter_region;
}
if ($filter_cat > 0) {
    $where[] = 't.ma_danh_muc = ?';
    $types .= 'i';
    $bind[] = $filter_cat;
}
$where_sql = implode(' AND ', $where);

$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$total_records = 0;
$rows = [];
$db_error = false;
try {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM tours t WHERE $where_sql");
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$bind); }
    mysqli_stmt_execute($stmt);
    $total_records = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
    mysqli_stmt_close($stmt);

    $total_pages = max(1, (int)ceil($total_records / $limit));
    if ($page > $total_pages) { $page = $total_pages; }
    $offset = ($page - 1) * $limit;

    $sql = "SELECT t.*, c.ten_danh_muc,
                   (SELECT COUNT(*) FROM don_dat_tour b WHERE b.ma_tour = t.ma_tour) AS BookingCount,
                   (SELECT COUNT(*) FROM lich_khoi_hanh l WHERE l.ma_tour = t.ma_tour AND l.do_quan_tri = 1 AND l.trang_thai = 'hoat_dong' AND l.ngay_khoi_hanh >= CURDATE()) AS LichChinhCount,
                   (SELECT MIN(l.ngay_khoi_hanh) FROM lich_khoi_hanh l WHERE l.ma_tour = t.ma_tour AND l.do_quan_tri = 1 AND l.trang_thai = 'hoat_dong' AND l.ngay_khoi_hanh >= CURDATE()) AS LichGanNhat
            FROM tours t
            LEFT JOIN danh_muc c ON c.ma_danh_muc = t.ma_danh_muc
            WHERE $where_sql
            ORDER BY t.ma_tour DESC
            LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types . 'ii', ...array_merge($bind, [$limit, $offset]));
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) { $rows[] = $r; }
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log('admin_list_tours list: ' . $e->getMessage());
    $db_error = true;
    $total_pages = 1;
    $offset = 0;
}

// Danh sách danh mục cho bộ lọc
$cats = [];
try {
    $rc = mysqli_query($conn, "SELECT ma_danh_muc, ten_danh_muc FROM danh_muc ORDER BY ten_danh_muc");
    while ($c = mysqli_fetch_assoc($rc)) { $cats[] = $c; }
} catch (mysqli_sql_exception $e) {
    error_log('admin_list_tours cats: ' . $e->getMessage());
}

$params_keep = ['search' => $search, 'region' => $filter_region, 'category' => $filter_cat > 0 ? (string)$filter_cat : ''];
$has_filter = ($search !== '' || $filter_region !== '' || $filter_cat > 0);
$today = new DateTime('today');

// Giao diện: Views/admin/list_tours.php
require VIEW_PATH . '/admin/list_tours.php';
