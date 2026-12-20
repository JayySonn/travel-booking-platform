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

const CONTACTS_PER_PAGE = 10;
const CONTACTS_NEWSLETTER_MARKER = 'Đăng ký nhận cẩm nang du lịch (Bản tin Miền Tây Travel từ news.php)';

function adm_con_str(array $src, string $key): string
{
    return (isset($src[$key]) && is_string($src[$key])) ? trim($src[$key]) : '';
}

function adm_con_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Dòng đăng ký bản tin (tạo từ news.php) chứ không phải tin nhắn liên hệ thông thường. */
function adm_con_is_newsletter(string $message): bool
{
    return $message === CONTACTS_NEWSLETTER_MARKER || mb_stripos($message, 'bản tin', 0, 'UTF-8') !== false;
}

// --- Bộ lọc (GET cho danh sách, POST để quay lại đúng trang sau thao tác) ---
$src_f  = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$f_q    = adm_con_str($src_f, 'q');
$f_st   = adm_con_str($src_f, 'st');
if (!in_array($f_st, ['', '0', '1'], true)) { $f_st = ''; }
$f_type = adm_con_str($src_f, 'type');
if (!in_array($f_type, ['', 'contact', 'newsletter'], true)) { $f_type = ''; }
$f_page = max(1, (int)adm_con_str($src_f, 'page'));
$filter_params = ['q' => $f_q, 'st' => $f_st, 'type' => $f_type];
$qs = http_build_query(array_filter($filter_params + ['page' => $f_page > 1 ? $f_page : ''], function ($v) { return $v !== '' && $v !== null; }));
$back_url = 'admin_contacts.php' . ($qs !== '' ? '?' . $qs : '');

$csrf = csrf_token();

// --- Xử lý POST: đánh dấu đã xử lý / chưa xử lý / xóa ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
        header('Location: ' . $back_url);
        exit();
    }
    $action = adm_con_str($_POST, 'action');
    $id = (int)adm_con_str($_POST, 'id');

    try {
        $stmt = mysqli_prepare($conn, 'SELECT ma_lien_he, ho_ten FROM lien_he WHERE ma_lien_he = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$found) {
            flash_set('danger', 'Không tìm thấy tin nhắn.');
        } elseif ($action === 'mark_done' || $action === 'mark_new') {
            $new = ($action === 'mark_done') ? 1 : 0;
            $stmt = mysqli_prepare($conn, 'UPDATE lien_he SET trang_thai = ? WHERE ma_lien_he = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $new, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            flash_set('success', $new === 1
                ? 'Đã đánh dấu tin nhắn của ' . $found['ho_ten'] . ' là đã xử lý.'
                : 'Đã chuyển tin nhắn của ' . $found['ho_ten'] . ' về chưa xử lý.');
        } elseif ($action === 'delete') {
            $stmt = mysqli_prepare($conn, 'DELETE FROM lien_he WHERE ma_lien_he = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $deleted = mysqli_stmt_affected_rows($stmt) === 1;
            mysqli_stmt_close($stmt);
            flash_set($deleted ? 'success' : 'danger', $deleted ? 'Đã xóa tin nhắn của ' . $found['ho_ten'] . '.' : 'Không thể xóa tin nhắn lúc này.');
        } else {
            flash_set('danger', 'Yêu cầu không hợp lệ.');
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_contacts lỗi thao tác: ' . $e->getMessage());
        flash_set('danger', 'Thao tác không thành công. Vui lòng thử lại.');
    }
    header('Location: ' . $back_url);
    exit();
}

// --- Danh sách liên hệ (mới nhất trước) ---
$where = []; $types = ''; $params = [];
if ($f_q !== '') {
    $where[] = '(ho_ten LIKE ? OR email LIKE ? OR so_dien_thoai LIKE ? OR noi_dung LIKE ?)';
    $like = '%' . addcslashes($f_q, '\\%_') . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
if ($f_st !== '') { $where[] = 'trang_thai = ?'; $types .= 'i'; $params[] = (int)$f_st; }
if ($f_type !== '') {
    $nl = "(noi_dung = ? OR noi_dung LIKE '%bản tin%')";
    $where[] = ($f_type === 'newsletter') ? $nl : "NOT $nl";
    $types .= 's';
    $params[] = CONTACTS_NEWSLETTER_MARKER;
}
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM lien_he' . $where_sql);
if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
mysqli_stmt_execute($stmt);
$total = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
mysqli_stmt_close($stmt);

$total_pages = max(1, (int)ceil($total / CONTACTS_PER_PAGE));
$f_page = min($f_page, $total_pages);
$offset = ($f_page - 1) * CONTACTS_PER_PAGE;
$stmt = mysqli_prepare($conn, 'SELECT ma_lien_he, ho_ten, email, so_dien_thoai, noi_dung, trang_thai, ngay_tao FROM lien_he'
    . $where_sql . ' ORDER BY ngay_tao DESC, ma_lien_he DESC LIMIT ' . CONTACTS_PER_PAGE . ' OFFSET ' . $offset);
if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$has_filter = ($f_q !== '' || $f_st !== '' || $f_type !== '');

// Giao diện: Views/admin/contacts.php
require VIEW_PATH . '/admin/contacts.php';
