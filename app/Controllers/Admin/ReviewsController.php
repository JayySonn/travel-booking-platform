<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Guard: chưa đăng nhập admin thì chuyển về trang đăng nhập
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}

include APP_PATH . '/bootstrap.php';
// navbar_admin.php được include trong <body> bên dưới, sau khi mọi header() đã xử lý.

const REVIEWS_PER_PAGE = 10;

function adm_rev_str(array $src, string $key): string
{
    return (isset($src[$key]) && is_string($src[$key])) ? trim($src[$key]) : '';
}

function adm_rev_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// --- Bộ lọc (GET cho danh sách, POST để quay lại đúng trang sau thao tác) ---
$src_f  = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$f_st   = adm_rev_str($src_f, 'st');
if (!in_array($f_st, ['', '0', '1'], true)) { $f_st = ''; }
$f_tour = ctype_digit(adm_rev_str($src_f, 'tour')) ? adm_rev_str($src_f, 'tour') : '';
if ($f_tour === '0') { $f_tour = ''; }
$f_star = adm_rev_str($src_f, 'star');
if (!in_array($f_star, ['', '1', '2', '3', '4', '5'], true)) { $f_star = ''; }
$f_page = max(1, (int)adm_rev_str($src_f, 'page'));
$filter_params = ['st' => $f_st, 'tour' => $f_tour, 'star' => $f_star];
$qs = http_build_query(array_filter($filter_params + ['page' => $f_page > 1 ? $f_page : ''], function ($v) { return $v !== '' && $v !== null; }));
$back_url = 'admin_reviews.php' . ($qs !== '' ? '?' . $qs : '');

$csrf = csrf_token();

// --- Xử lý POST: duyệt / ẩn / xóa ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
        header('Location: ' . $back_url);
        exit();
    }
    $action = adm_rev_str($_POST, 'action');
    $id = (int)adm_rev_str($_POST, 'id');

    try {
        $stmt = mysqli_prepare($conn, 'SELECT r.ma_danh_gia, r.trang_thai, u.ho_ten FROM danh_gia r LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = r.ma_nguoi_dung WHERE r.ma_danh_gia = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$found) {
            flash_set('danger', 'Không tìm thấy bình luận.');
        } elseif ($action === 'approve' || $action === 'hide') {
            $new = ($action === 'approve') ? 1 : 0;
            $stmt = mysqli_prepare($conn, 'UPDATE danh_gia SET trang_thai = ? WHERE ma_danh_gia = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $new, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            flash_set('success', $new === 1
                ? 'Đã duyệt bình luận của ' . ($found['ho_ten'] ?? 'khách') . ' — bình luận hiển thị trên website.'
                : 'Đã ẩn bình luận của ' . ($found['ho_ten'] ?? 'khách') . ' khỏi website.');
        } elseif ($action === 'delete') {
            $stmt = mysqli_prepare($conn, 'DELETE FROM danh_gia WHERE ma_danh_gia = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $deleted = mysqli_stmt_affected_rows($stmt) === 1;
            mysqli_stmt_close($stmt);
            flash_set($deleted ? 'success' : 'danger', $deleted ? 'Đã xóa bình luận.' : 'Không thể xóa bình luận lúc này.');
        } else {
            flash_set('danger', 'Yêu cầu không hợp lệ.');
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_reviews lỗi thao tác: ' . $e->getMessage());
        flash_set('danger', 'Thao tác không thành công. Vui lòng thử lại.');
    }
    header('Location: ' . $back_url);
    exit();
}

// --- Dữ liệu cho bộ lọc tour ---
$tour_options = [];
$rt = mysqli_query($conn, 'SELECT DISTINCT t.ma_tour, t.ten_tour FROM danh_gia r JOIN tours t ON t.ma_tour = r.ma_tour ORDER BY t.ten_tour');
if ($rt) { while ($t = mysqli_fetch_assoc($rt)) { $tour_options[] = $t; } }

// --- Danh sách bình luận ---
$where = []; $types = ''; $params = [];
if ($f_st !== '')   { $where[] = 'r.trang_thai = ?'; $types .= 'i'; $params[] = (int)$f_st; }
if ($f_tour !== '') { $where[] = 'r.ma_tour = ?'; $types .= 'i'; $params[] = (int)$f_tour; }
if ($f_star !== '') { $where[] = 'r.so_sao = ?'; $types .= 'i'; $params[] = (int)$f_star; }
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM danh_gia r' . $where_sql);
if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
mysqli_stmt_execute($stmt);
$total = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
mysqli_stmt_close($stmt);

$total_pages = max(1, (int)ceil($total / REVIEWS_PER_PAGE));
$f_page = min($f_page, $total_pages);
$offset = ($f_page - 1) * REVIEWS_PER_PAGE;
$stmt = mysqli_prepare($conn, 'SELECT r.ma_danh_gia, r.ma_tour, r.so_sao, r.noi_dung, r.trang_thai, r.ngay_tao, u.ho_ten, t.ten_tour
    FROM danh_gia r LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = r.ma_nguoi_dung LEFT JOIN tours t ON t.ma_tour = r.ma_tour'
    . $where_sql . ' ORDER BY r.ngay_tao DESC, r.ma_danh_gia DESC LIMIT ' . REVIEWS_PER_PAGE . ' OFFSET ' . $offset);
if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$has_filter = ($f_st !== '' || $f_tour !== '' || $f_star !== '');

function adm_rev_stars(int $n): string
{
    $n = max(0, min(5, $n));
    return '<span class="adm-stars" role="img" aria-label="' . $n . ' trên 5 sao">' . str_repeat('<i class="bi bi-star-fill"></i>', $n) . str_repeat('<i class="bi bi-star"></i>', 5 - $n) . '</span>';
}

// Giao diện: Views/admin/reviews.php
require VIEW_PATH . '/admin/reviews.php';
