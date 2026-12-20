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

/**
 * Chuyển chuỗi từ <input type="datetime-local"> sang timestamp (naive, cùng múi giờ với NOW() của CSDL).
 * Trả về null nếu sai định dạng.
 */
function fs_parse_dt(string $s): ?int
{
    $s = trim($s);
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $s);
        if ($d && $d->format($fmt) === $s) { return $d->getTimestamp(); }
    }
    return null;
}

// "Bây giờ" theo CSDL — cùng nguồn với process_booking.php (SaleEnd > NOW())
$db_now = date('Y-m-d H:i:s');
try {
    $rn = mysqli_query($conn, "SELECT NOW()");
    $db_now = mysqli_fetch_row($rn)[0];
} catch (mysqli_sql_exception $e) {
    error_log('admin_flashsale now: ' . $e->getMessage());
}
$now_ts = strtotime($db_now);

$form = ['id' => 0, 'tour_id' => '', 'discount_price' => '', 'quota' => '', 'sale_start' => date('Y-m-d\TH:i', $now_ts), 'sale_end' => ''];
$errors = [];
$open_modal = false;
$form_sold = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: admin_flashsale.php');
        exit();
    }
    $action = $_POST['action'] ?? '';
    $ret_page = (int)($_POST['ret_page'] ?? 1);
    $back = 'admin_flashsale.php' . ($ret_page > 1 ? '?page=' . $ret_page : '');

    try {
        // --- THÊM / SỬA ---
        if ($action === 'create' || $action === 'update') {
            $form['id'] = (int)($_POST['id'] ?? 0);
            $form['tour_id'] = trim((string)($_POST['tour_id'] ?? ''));
            $form['discount_price'] = trim((string)($_POST['discount_price'] ?? ''));
            $form['quota'] = trim((string)($_POST['quota'] ?? ''));
            $form['sale_start'] = trim((string)($_POST['sale_start'] ?? ''));
            $form['sale_end'] = trim((string)($_POST['sale_end'] ?? ''));

            $existing = null;
            if ($action === 'update') {
                $stmt = mysqli_prepare($conn, "SELECT ma_gio_chot, ma_tour, da_ban, trang_thai FROM tour_gio_chot WHERE ma_gio_chot = ? AND trang_thai <> 'Deleted'");
                mysqli_stmt_bind_param($stmt, "i", $form['id']);
                mysqli_stmt_execute($stmt);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if (!$existing) {
                    flash_set('warning', 'Không tìm thấy tour giờ chót cần sửa (có thể đã bị xóa).');
                    header('Location: ' . $back);
                    exit();
                }
                $form_sold = (int)$existing['da_ban'];
                // Đã có người đặt theo suất này thì không được đổi sang tour khác
                if ($form_sold > 0) { $form['tour_id'] = (string)$existing['ma_tour']; }
            }

            // Tour phải tồn tại
            $tour_id = (int)$form['tour_id'];
            $tour_price = null;
            if ($tour_id > 0) {
                $stmt = mysqli_prepare($conn, "SELECT gia FROM tours WHERE ma_tour = ?");
                mysqli_stmt_bind_param($stmt, "i", $tour_id);
                mysqli_stmt_execute($stmt);
                $tr = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if ($tr) { $tour_price = (float)$tr['gia']; }
            }
            if ($tour_price === null) { $errors['tour_id'] = 'Vui lòng chọn một tour hợp lệ.'; }

            // Giá ưu đãi
            $digits = preg_replace('/[^\d]/', '', $form['discount_price']);
            $discount = ($digits !== '') ? (float)$digits : 0;
            if ($discount <= 0) { $errors['discount_price'] = 'Giá ưu đãi phải lớn hơn 0.'; }
            elseif ($tour_price !== null && $discount >= $tour_price) {
                $errors['discount_price'] = 'Giá ưu đãi phải thấp hơn giá gốc của tour (' . number_format($tour_price, 0, ',', '.') . 'đ).';
            }
            elseif ($tour_price !== null) {
                // Quy đổi sang % giảm và kiểm tra trong khoảng 1% - 90% (kiểm tra ở SERVER, không tin trình duyệt)
                $pct_off = (1 - ($discount / $tour_price)) * 100;
                if ($pct_off < 1) { $errors['discount_price'] = 'Mức giảm tối thiểu là 1% (giá ưu đãi tối đa ' . number_format(floor($tour_price * 0.99), 0, ',', '.') . 'đ).'; }
                elseif ($pct_off > 90) { $errors['discount_price'] = 'Mức giảm tối đa là 90% (giá ưu đãi tối thiểu ' . number_format(ceil($tour_price * 0.10), 0, ',', '.') . 'đ).'; }
            }

            // Số suất
            $quota = filter_var($form['quota'], FILTER_VALIDATE_INT);
            if ($quota === false || $quota <= 0) { $errors['quota'] = 'Số suất phải là số nguyên lớn hơn 0.'; }
            elseif ($quota > 100000) { $errors['quota'] = 'Số suất quá lớn.'; }
            elseif ($action === 'update' && $quota < $form_sold) { $errors['quota'] = 'Số suất không được nhỏ hơn số đã bán (' . $form_sold . ').'; }

            // Thời gian
            $start_ts = fs_parse_dt($form['sale_start']);
            $end_ts = fs_parse_dt($form['sale_end']);
            if ($start_ts === null) { $errors['sale_start'] = 'Thời gian bắt đầu không hợp lệ.'; }
            if ($end_ts === null) { $errors['sale_end'] = 'Thời gian kết thúc không hợp lệ.'; }
            if ($start_ts !== null && $end_ts !== null) {
                if ($end_ts <= $start_ts) { $errors['sale_end'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.'; }
                elseif ($action === 'create' && $end_ts <= $now_ts) { $errors['sale_end'] = 'Thời gian kết thúc phải ở tương lai (hiện tại: ' . date('d/m/Y H:i', $now_ts) . ').'; }
            }

            if (!$errors) {
                $sale_start = date('Y-m-d H:i:s', $start_ts);
                $sale_end = date('Y-m-d H:i:s', $end_ts);
                if ($action === 'create') {
                    $stmt = mysqli_prepare($conn, "INSERT INTO tour_gio_chot (ma_tour, gia_khuyen_mai, ngay_bat_dau, ngay_ket_thuc, so_suat, da_ban, trang_thai) VALUES (?, ?, ?, ?, ?, 0, 'Active')");
                    mysqli_stmt_bind_param($stmt, "idssi", $tour_id, $discount, $sale_start, $sale_end, $quota);
                    mysqli_stmt_execute($stmt);
                    $ok = mysqli_stmt_affected_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);
                    flash_set($ok ? 'success' : 'danger', $ok ? 'Đã thêm tour giờ chót.' : 'Không thể thêm tour giờ chót. Vui lòng thử lại.');
                } else {
                    $stmt = mysqli_prepare($conn, "UPDATE tour_gio_chot SET ma_tour = ?, gia_khuyen_mai = ?, ngay_bat_dau = ?, ngay_ket_thuc = ?, so_suat = ? WHERE ma_gio_chot = ? AND trang_thai <> 'Deleted'");
                    mysqli_stmt_bind_param($stmt, "idssii", $tour_id, $discount, $sale_start, $sale_end, $quota, $form['id']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    flash_set('success', 'Đã cập nhật tour giờ chót.');
                }
                header('Location: ' . $back);
                exit();
            }
            $open_modal = true;
        }

        // --- BẬT / TẠM DỪNG ---
        elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, "UPDATE tour_gio_chot SET trang_thai = IF(trang_thai = 'Active', 'Paused', 'Active') WHERE ma_gio_chot = ? AND trang_thai IN ('Active','Paused')");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $changed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($changed > 0) {
                $stmt = mysqli_prepare($conn, "SELECT trang_thai FROM tour_gio_chot WHERE ma_gio_chot = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $st = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                flash_set('success', ($st && $st['trang_thai'] === 'Active') ? 'Đã bật lại tour giờ chót.' : 'Đã tạm dừng tour giờ chót. Khách sẽ không thấy giá ưu đãi cho đến khi bật lại.');
            } else {
                flash_set('warning', 'Không tìm thấy tour giờ chót cần đổi trạng thái.');
            }
            header('Location: ' . $back);
            exit();
        }

        // --- XÓA (xóa mềm: đổi trạng thái sang Deleted, giữ lịch sử số đã bán) ---
        elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, "UPDATE tour_gio_chot SET trang_thai = 'Deleted' WHERE ma_gio_chot = ? AND trang_thai <> 'Deleted'");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $changed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            flash_set($changed > 0 ? 'success' : 'warning', $changed > 0 ? 'Đã xóa tour giờ chót.' : 'Không tìm thấy tour giờ chót cần xóa (có thể đã bị xóa trước đó).');
            header('Location: ' . $back);
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_flashsale: ' . $e->getMessage());
        if ($action === 'create' || $action === 'update') {
            $errors['_form'] = 'Không thể lưu do lỗi hệ thống. Vui lòng thử lại sau.';
            $open_modal = true;
        } else {
            flash_set('danger', 'Không thể thực hiện thao tác do lỗi hệ thống. Vui lòng thử lại sau.');
            header('Location: ' . $back);
            exit();
        }
    }
}

// --- Dữ liệu hiển thị ---
$tours_arr = [];
$rows = [];
$total = 0;
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_pages = 1;
$offset = 0;
$db_error = false;
try {
    $rt = mysqli_query($conn, "SELECT ma_tour, ten_tour, gia, mien FROM tours ORDER BY ma_tour DESC");
    while ($t = mysqli_fetch_assoc($rt)) { $tours_arr[] = $t; }

    $total = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tour_gio_chot WHERE trang_thai <> 'Deleted'"))[0];
    $total_pages = max(1, (int)ceil($total / $limit));
    if ($page > $total_pages) { $page = $total_pages; }
    $offset = ($page - 1) * $limit;

    $stmt = mysqli_prepare($conn, "SELECT fs.*, t.ten_tour, t.gia AS OriginalPrice, t.mien
                                   FROM tour_gio_chot fs JOIN tours t ON fs.ma_tour = t.ma_tour
                                   WHERE fs.trang_thai <> 'Deleted'
                                   ORDER BY fs.ma_gio_chot DESC LIMIT ? OFFSET ?");
    mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) { $rows[] = $r; }
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log('admin_flashsale list: ' . $e->getMessage());
    $db_error = true;
}

$modal_state = ['open' => $open_modal, 'mode' => ($form['id'] > 0 ? 'update' : 'create'), 'id' => $form['id'], 'sold' => $form_sold];
$min_end = date('Y-m-d\TH:i', $now_ts + 60);

// Giao diện: Views/admin/flashsale.php
require VIEW_PATH . '/admin/flashsale.php';
