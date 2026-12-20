<?php
/**
 * admin_email.php — Nhật ký email: mọi email hệ thống (xác nhận đơn, đặt lại mật khẩu, bản tin, email thử).
 * Email thất bại/chờ gửi có nút "Gửi lại" (thử lại một lần mỗi lần bấm). Nội dung được hiển thị dạng văn bản đã escape (không chạy HTML).
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_admin();

const EM_PER_PAGE = 15;
$TRANG_THAI = ['cho_gui' => ['warning', 'Chờ gửi', 'bi-hourglass-split'], 'da_gui' => ['success', 'Đã gửi', 'bi-check2-circle'], 'that_bai' => ['danger', 'Thất bại', 'bi-x-octagon']];

function adm_em_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$src = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
function adm_em_str(array $src, string $key): string { return (isset($src[$key]) && is_string($src[$key])) ? trim($src[$key]) : ''; }

$f_q = mb_substr(adm_em_str($src, 'q'), 0, 100, 'UTF-8');
$f_tt = adm_em_str($src, 'tt'); if (!isset($TRANG_THAI[$f_tt])) { $f_tt = ''; }
$f_tu = adm_em_str($src, 'tu'); $f_tu = Validator::parseDate($f_tu) ? $f_tu : '';
$f_den = adm_em_str($src, 'den'); $f_den = Validator::parseDate($f_den) ? $f_den : '';
$f_sx = adm_em_str($src, 'sx'); if (!in_array($f_sx, ['moi', 'cu', 'loi'], true)) { $f_sx = 'moi'; }
$f_page = max(1, (int)adm_em_str($src, 'page'));
$filter_params = ['q' => $f_q, 'tt' => $f_tt, 'tu' => $f_tu, 'den' => $f_den, 'sx' => $f_sx === 'moi' ? '' : $f_sx];
$qs = http_build_query(array_filter($filter_params + ['page' => $f_page > 1 ? $f_page : ''], function ($v) { return $v !== '' && $v !== null; }));
$back_url = 'admin_email.php' . ($qs !== '' ? '?' . $qs : '');

/* ── Gửi lại (POST + CSRF) ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('danger', MSG_CSRF_ERROR);
    } elseif (adm_em_str($_POST, 'action') === 'gui_lai') {
        $id = (int)adm_em_str($_POST, 'id');
        $wait = rate_blocked_seconds('resend_mail', 'a:' . (int)$_SESSION['ma_quan_tri'], 20, 600);
        if ($id <= 0) {
            flash_set('danger', 'Yêu cầu không hợp lệ.');
        } elseif ($wait > 0) {
            flash_set('warning', 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ' . ceil($wait / 60) . ' phút.');
        } else {
            rate_hit('resend_mail', 'a:' . (int)$_SESSION['ma_quan_tri']);
            $kq = gui_lai_mail($id);
            ghi_nhat_ky('gui_lai_email', 'email', $id, null, ['ket_qua' => $kq['ok'] ? ($kq['gui_that'] ? 'da_gui' : 'chi_ghi_log') : 'that_bai']);
            if (!$kq['ok']) {
                flash_set('danger', 'Gửi lại email #' . $id . ' chưa thành công: ' . ($kq['loi'] ?: 'lỗi không xác định'));
            } elseif (!$kq['gui_that']) {
                flash_set('warning', 'Email #' . $id . ' vẫn ở chế độ chỉ ghi nhật ký (chưa gửi thật). Cấu hình SMTP và đặt MAIL_LOG_ONLY=false để gửi.');
            } else {
                flash_set('success', 'Đã gửi lại email #' . $id . '.');
            }
        }
    }
    header('Location: ' . $back_url);
    exit();
}

$where = []; $types = ''; $params = [];
if ($f_q !== '') {
    $like = '%' . addcslashes($f_q, '\\%_') . '%';
    $where[] = '(dia_chi_nhan LIKE ? OR tieu_de LIKE ?)';
    $types .= 'ss'; array_push($params, $like, $like);
}
if ($f_tt !== '') { $where[] = 'trang_thai = ?'; $types .= 's'; $params[] = $f_tt; }
if ($f_tu !== '') { $where[] = 'ngay_tao >= ?'; $types .= 's'; $params[] = $f_tu . ' 00:00:00'; }
if ($f_den !== '') { $where[] = 'ngay_tao <= ?'; $types .= 's'; $params[] = $f_den . ' 23:59:59'; }
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$order = ['moi' => 'ngay_tao DESC, ma_email DESC', 'cu' => 'ngay_tao ASC, ma_email ASC', 'loi' => "FIELD(trang_thai, 'that_bai', 'cho_gui', 'da_gui'), ngay_tao DESC"][$f_sx];

$rows = []; $total = 0; $total_pages = 1; $loi_db = false; $dem = ['cho_gui' => 0, 'da_gui' => 0, 'that_bai' => 0];
try {
    $st = mysqli_prepare($conn, 'SELECT COUNT(*) FROM nhat_ky_email' . $where_sql);
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    $total = (int)mysqli_fetch_row(mysqli_stmt_get_result($st))[0];
    mysqli_stmt_close($st);
    $total_pages = max(1, (int)ceil($total / EM_PER_PAGE));
    $f_page = min($f_page, $total_pages);
    $st = mysqli_prepare($conn, 'SELECT * FROM nhat_ky_email' . $where_sql . " ORDER BY $order LIMIT " . EM_PER_PAGE . ' OFFSET ' . (($f_page - 1) * EM_PER_PAGE));
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    $rs = mysqli_query($conn, 'SELECT trang_thai, COUNT(*) FROM nhat_ky_email GROUP BY trang_thai');
    while ($r = mysqli_fetch_row($rs)) { $dem[$r[0]] = (int)$r[1]; }
} catch (Throwable $ex) {
    error_log('[admin_email] ' . $ex->getMessage());
    $loi_db = true;
}
$cfg = mail_cau_hinh();
$csrf = csrf_token();
$has_filter = ($f_q !== '' || $f_tt !== '' || $f_tu !== '' || $f_den !== '');

// Giao diện: Views/admin/email.php
require VIEW_PATH . '/admin/email.php';
