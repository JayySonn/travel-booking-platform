<?php
/**
 * admin_nhat_ky.php — Nhật ký hoạt động của quản trị viên (ai làm gì, lúc nào, từ đâu).
 * CHỈ ĐỌC: không có chức năng sửa hoặc xóa nhật ký. Dữ liệu nhạy cảm (mật khẩu, bí mật) đã bị che trước khi ghi.
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_admin();

const NK_PER_PAGE = 20;

function adm_nk_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function adm_nk_str(string $key): string { return (isset($_GET[$key]) && is_string($_GET[$key])) ? trim($_GET[$key]) : ''; }

$f_q = mb_substr(adm_nk_str('q'), 0, 100, 'UTF-8');
$f_admin = adm_nk_str('admin');
$f_admin = ctype_digit($f_admin) ? $f_admin : '';
$f_loai = mb_substr(adm_nk_str('loai'), 0, 50, 'UTF-8');
$f_tu = adm_nk_str('tu');
$f_den = adm_nk_str('den');
$f_tu = (Validator::parseDate($f_tu) ? $f_tu : '');
$f_den = (Validator::parseDate($f_den) ? $f_den : '');
$f_sx = adm_nk_str('sx') === 'cu' ? 'cu' : 'moi';
$f_page = max(1, (int)adm_nk_str('page'));
$filter_params = ['q' => $f_q, 'admin' => $f_admin, 'loai' => $f_loai, 'tu' => $f_tu, 'den' => $f_den, 'sx' => $f_sx === 'moi' ? '' : $f_sx];

$where = []; $types = ''; $params = [];
if ($f_q !== '') {
    $like = '%' . addcslashes($f_q, '\\%_') . '%';
    $where[] = '(n.hanh_dong LIKE ? OR n.dia_chi_ip LIKE ? OR n.loai_doi_tuong LIKE ? OR q.ten_dang_nhap LIKE ? OR q.ho_ten LIKE ?)';
    $types .= 'sssss'; array_push($params, $like, $like, $like, $like, $like);
}
if ($f_admin !== '') { $where[] = 'n.ma_quan_tri = ?'; $types .= 'i'; $params[] = (int)$f_admin; }
if ($f_loai !== '') { $where[] = 'n.loai_doi_tuong = ?'; $types .= 's'; $params[] = $f_loai; }
if ($f_tu !== '') { $where[] = 'n.ngay_tao >= ?'; $types .= 's'; $params[] = $f_tu . ' 00:00:00'; }
if ($f_den !== '') { $where[] = 'n.ngay_tao <= ?'; $types .= 's'; $params[] = $f_den . ' 23:59:59'; }
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$from = ' FROM nhat_ky_quan_tri n LEFT JOIN quan_tri q ON q.ma_quan_tri = n.ma_quan_tri';

$rows = []; $total = 0; $loi_db = false;
$ds_admin = []; $ds_loai = [];
try {
    $st = mysqli_prepare($conn, 'SELECT COUNT(*)' . $from . $where_sql);
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    $total = (int)mysqli_fetch_row(mysqli_stmt_get_result($st))[0];
    mysqli_stmt_close($st);

    $total_pages = max(1, (int)ceil($total / NK_PER_PAGE));
    $f_page = min($f_page, $total_pages);
    $offset = ($f_page - 1) * NK_PER_PAGE;
    $order = $f_sx === 'cu' ? 'ASC' : 'DESC';
    $st = mysqli_prepare($conn, 'SELECT n.*, q.ten_dang_nhap, q.ho_ten' . $from . $where_sql . " ORDER BY n.ngay_tao $order, n.ma_nhat_ky $order LIMIT " . NK_PER_PAGE . ' OFFSET ' . $offset);
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    mysqli_stmt_close($st);

    $ds_admin = mysqli_fetch_all(mysqli_query($conn, 'SELECT ma_quan_tri, ten_dang_nhap, ho_ten FROM quan_tri ORDER BY ten_dang_nhap'), MYSQLI_ASSOC);
    $ds_loai = array_column(mysqli_fetch_all(mysqli_query($conn, 'SELECT DISTINCT loai_doi_tuong FROM nhat_ky_quan_tri WHERE loai_doi_tuong IS NOT NULL ORDER BY 1'), MYSQLI_NUM), 0);
} catch (Throwable $ex) {
    error_log('[admin_nhat_ky] ' . $ex->getMessage());
    $loi_db = true; $total_pages = 1;
}
$has_filter = ($f_q !== '' || $f_admin !== '' || $f_loai !== '' || $f_tu !== '' || $f_den !== '');

/** JSON đã lưu -> chuỗi dễ đọc (đã escape khi in). */
function adm_nk_json($raw): string
{
    if ($raw === null || $raw === '') { return ''; }
    $d = json_decode((string)$raw, true);
    return $d === null ? (string)$raw : json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// Giao diện: Views/admin/nhat_ky.php
require VIEW_PATH . '/admin/nhat_ky.php';
