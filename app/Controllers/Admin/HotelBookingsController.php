<?php
/*
 * admin_hotel_bookings.php - Yêu cầu đặt phòng khách sạn (admin).
 * Đây là YÊU CẦU do khách gửi từ website, nhân viên phải xác nhận còn phòng với khách sạn;
 * hệ thống KHÔNG tự giữ phòng. Không có chức năng thêm; chỉ cập nhật trạng thái / thanh toán (ghi nhận thủ công) / ghi chú,
 * và xóa các yêu cầu đã hủy.
 *   (mặc định)  : danh sách + lọc + phân trang
 *   ?view=ID    : chi tiết + thao tác
 *   ?hotel_id=N : lọc theo khách sạn (liên kết từ trang khách sạn)
 * Ghi dữ liệu: POST + CSRF + prepared statements (do = status | payment | note | delete).
 */
include APP_PATH . '/bootstrap.php';
if (session_status() === PHP_SESSION_NONE) { require_once APP_PATH . '/Core/session_boot.php'; }
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit;
}

$SELF = 'admin_hotel_bookings.php';
$PER_PAGE = 10;
$HB_STATUS = [
    'Chờ thanh toán' => ['info', 'bi-credit-card'],
    'Chờ xác nhận' => ['warning', 'bi-hourglass-split'],
    'Đã xác nhận' => ['primary', 'bi-check-circle'],
    'Hoàn thành' => ['success', 'bi-flag'],
    'Đã hủy' => ['danger', 'bi-x-circle'],
];
// Luồng chuyển trạng thái hợp lệ
$HB_FLOW = [
    'Chờ thanh toán' => ['Đã hủy'],
    'Chờ xác nhận' => ['Đã xác nhận', 'Đã hủy'],
    'Đã xác nhận' => ['Hoàn thành', 'Đã hủy'],
    'Hoàn thành' => [],
    'Đã hủy' => [],
];
$HB_PAY = [
    'Chưa thanh toán' => ['muted', 'bi-dash-circle'],
    'Chờ xác nhận thanh toán' => ['warning', 'bi-bank'],
    'Thanh toán không hợp lệ' => ['danger', 'bi-exclamation-triangle-fill'],
    'Đã thanh toán' => ['success', 'bi-cash-coin'],
    'Hoàn tiền' => ['info', 'bi-arrow-counterclockwise'],
];

/* ───────── Hàm tiện ích ───────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; }
function dmy($d): string { $t = $d ? strtotime((string)$d) : false; return $t ? date('d/m/Y', $t) : '—'; }
function dmyhi($d): string { $t = $d ? strtotime((string)$d) : false; return $t ? date('d/m/Y H:i', $t) : '—'; }
function valid_date($s): bool { $d = DateTime::createFromFormat('Y-m-d', (string)$s); return $d && $d->format('Y-m-d') === $s; }
function like_escape(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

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

/** Giữ lại các tham số lọc hợp lệ. */
function list_params(array $src, array $STATUSES): array
{
    $p = [];
    foreach (['q', 'status', 'hotel_id', 'from', 'to'] as $k) {
        if (isset($src[$k]) && is_string($src[$k]) && trim($src[$k]) !== '') { $p[$k] = trim($src[$k]); }
    }
    if (isset($p['status']) && !isset($STATUSES[$p['status']])) { unset($p['status']); }
    if (isset($p['hotel_id']) && !preg_match('/^\d{1,10}$/', $p['hotel_id'])) { unset($p['hotel_id']); }
    foreach (['from', 'to'] as $k) { if (isset($p[$k]) && !valid_date($p[$k])) { unset($p[$k]); } }
    if (isset($p['from'], $p['to']) && $p['from'] > $p['to']) { [$p['from'], $p['to']] = [$p['to'], $p['from']]; }
    return $p;
}
function list_url(string $self, array $params, int $page = 1): string
{
    if ($page > 1) { $params['page'] = $page; }
    return $self . ($params ? '?' . http_build_query($params) : '');
}

/* ───────── Xử lý POST (trước khi xuất HTML) ───────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['do'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $back = [];
    if (!empty($_POST['back']) && is_string($_POST['back'])) { parse_str($_POST['back'], $b); $back = list_params(is_array($b) ? $b : [], $HB_STATUS); }
    $back_page = isset($_POST['back_page']) ? max(1, (int)$_POST['back_page']) : 1;
    $list_dest = list_url($SELF, $back, $back_page);
    $detail_dest = $SELF . '?view=' . $id;

    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $SELF);
        exit;
    }

    try {
        $bk = $id > 0 ? q_row($conn, 'SELECT ma_don_dat_phong, trang_thai, trang_thai_thanh_toan FROM don_dat_phong WHERE ma_don_dat_phong = ?', 'i', [$id]) : null;
        if (!$bk) {
            flash_set('danger', 'Không tìm thấy yêu cầu đặt phòng.');
            header('Location: ' . $list_dest); exit;
        }

        if ($do === 'status') {
            $to = (string)($_POST['to'] ?? '');
            $allowed = $HB_FLOW[$bk['trang_thai']] ?? [];
            if (!in_array($to, $allowed, true)) {
                flash_set('danger', 'Không thể chuyển yêu cầu #' . $id . ' từ “' . $bk['trang_thai'] . '” sang “' . $to . '”.' . (!$allowed ? ' Yêu cầu này đã ở trạng thái cuối.' : ''));
            } elseif ($to === 'Đã hủy' && $bk['trang_thai_thanh_toan'] === 'Đã thanh toán') {
                // Đơn đã thu tiền: hủy phải kèm quyết định hoàn tiền + email cho khách nên chuyển sang trang "Hủy đơn & hoàn tiền"
                flash_set('warning', 'Yêu cầu #' . $id . ' đã thanh toán nên cần hủy kèm hoàn tiền. Hãy xử lý ở trang này.');
                header('Location: admin_hoan_tien.php?loai=phong&don=' . $id); exit;
            } elseif ($to === 'Đã hủy') {
                // Hủy: đặt trạng thái và hủy giao dịch đang chờ (hàm dùng chung)
                if (huy_don_dich_vu('phong', $id, 'Quản trị hủy đơn')) {
                    flash_set('success', 'Đã hủy yêu cầu #' . $id . '.' . ($bk['trang_thai_thanh_toan'] === 'Đã thanh toán' ? ' Lưu ý: đơn này đã thanh toán, hệ thống không tự hoàn tiền; hãy hoàn tiền cho khách rồi bấm “Ghi nhận đã hoàn tiền”.' : ''));
                } else {
                    flash_set('warning', 'Yêu cầu #' . $id . ' vừa được người khác cập nhật. Vui lòng kiểm tra lại trạng thái.');
                }
            } else {
                $st = q_exec($conn, 'UPDATE don_dat_phong SET trang_thai = ? WHERE ma_don_dat_phong = ? AND trang_thai = ?', 'sis', [$to, $id, $bk['trang_thai']]);
                if (mysqli_stmt_affected_rows($st) === 1) {
                    flash_set('success', 'Đã chuyển yêu cầu #' . $id . ' sang “' . $to . '”.');
                } else {
                    flash_set('warning', 'Yêu cầu #' . $id . ' vừa được người khác cập nhật. Vui lòng kiểm tra lại trạng thái.');
                }
            }
            header('Location: ' . $detail_dest); exit;
        }

        if ($do === 'restore_collect') {
            // Đơn đã tự hủy vì quá hạn chờ xác nhận nhưng khách đã báo chuyển khoản: nhân viên tìm thấy tiền -> ghi nhận thu + khôi phục nếu còn chỗ
            $kq_kp = khoi_phuc_va_thu_tien('phong', $id, (int)$_SESSION['ma_quan_tri']);
            if ($kq_kp['ma'] === 'ok') {
                ghi_nhat_ky('thu_tien_khoi_phuc', 'don_phong', $id, null, ['so_tien' => $kq_kp['so_tien']]);
                flash_set('success', 'Đã ghi nhận thu ' . money($kq_kp['so_tien']) . ' và khôi phục đơn #' . $id . '.');
            } elseif ($kq_kp['ma'] === 'het_cho') {
                flash_set('warning', 'Đã ghi nhận thu ' . money($kq_kp['so_tien']) . ' nhưng đã hết chỗ nên chưa khôi phục được đơn #' . $id . '. Hãy liên hệ khách để xếp lại hoặc hoàn tiền.');
            } elseif ($kq_kp['ma'] === 'khong_hop_le') {
                flash_set('warning', 'Đơn #' . $id . ' không thuộc trường hợp tự hủy do quá hạn chờ xác nhận, hoặc đã được xử lý.');
            } else {
                flash_set('danger', 'Không khôi phục được do lỗi hệ thống. Đơn được giữ nguyên.');
            }
            header('Location: ' . $detail_dest); exit;
        }
        if ($do === 'payment') {
            $pay = (string)($_POST['payment'] ?? '');
            if (!isset($HB_PAY[$pay])) {
                flash_set('danger', 'Trạng thái thanh toán không hợp lệ.');
            } elseif ($pay === $bk['trang_thai_thanh_toan']) {
                flash_set('info', 'Trạng thái thanh toán không thay đổi.');
            } elseif ($pay === 'Đã thanh toán') {
                // Ghi sổ giao dịch + đặt đơn "Đã thanh toán" trong một transaction (hàm dùng chung với đơn tour / vé máy bay)
                $kq = ghi_nhan_thu_tien('phong', $id, (int)$_SESSION['ma_quan_tri']);
                if ($kq['ma'] === 'ok') {
                    ghi_nhat_ky('thu_tien', 'don_dat_phong', $id, null, ['phuong_thuc' => $kq['phuong_thuc'], 'so_tien' => $kq['so_tien']]);
                    flash_set('success', 'Đã ghi nhận thu ' . money($kq['so_tien']) . ' (' . $kq['phuong_thuc'] . ') cho yêu cầu #' . $id . '.');
                } elseif ($kq['ma'] === 'pt') {
                    flash_set('danger', 'Đơn thanh toán qua “' . $kq['phuong_thuc'] . '” nên không xác nhận tay. Đơn VNPay được ghi nhận tự động khi VNPay xác nhận giao dịch.');
                } elseif ($kq['ma'] === 'huy') {
                    flash_set('warning', 'Yêu cầu #' . $id . ' đã hủy nên không thể ghi nhận thu tiền.');
                } elseif ($kq['ma'] === 'doi') {
                    flash_set('warning', 'Yêu cầu #' . $id . ' đã được ghi nhận thanh toán hoặc vừa bị thay đổi. Vui lòng tải lại trang.');
                } else {
                    flash_set('danger', 'Không ghi nhận được thu tiền do lỗi hệ thống. Yêu cầu được giữ nguyên.');
                }
            } elseif ($pay === TT_TT_KHONG_HOP_LE) {
                // Từ chối xác nhận chuyển khoản mà khách đã báo (hàm dùng chung, có transaction); KHÔNG đánh dấu đã thanh toán
                $kq_tc = tu_choi_thanh_toan('phong', $id, (int)$_SESSION['ma_quan_tri'], 'Chưa nhận được khoản chuyển khoản hoặc sai số tiền / nội dung');
                if ($kq_tc === 'ok') {
                    flash_set('success', 'Đã đánh dấu thanh toán không hợp lệ cho ' . 'Yêu cầu #' . $id . '. Khách có thể chuyển khoản lại trong thời gian giữ chỗ.');
                } else {
                    flash_set('warning', 'Chỉ từ chối được đơn đang ở trạng thái “Chờ xác nhận thanh toán” và chưa hủy. Vui lòng tải lại trang.');
                }
            } elseif ($pay === TT_TT_CHO_XAC_NHAN) {
                flash_set('danger', 'Trạng thái “Chờ xác nhận thanh toán” do khách bấm “Tôi đã chuyển khoản”, không đặt thủ công.');
            } elseif ($pay === 'Hoàn tiền') {
                // Hoàn tiền đi qua quy trình đầy đủ (quyết định số tiền, hình thức, mã giao dịch, email cho khách)
                flash_set('info', 'Hoàn tiền được xử lý ở trang "Hủy đơn & hoàn tiền".');
                header('Location: admin_hoan_tien.php?loai=phong&don=' . $id); exit;
            } else {
                flash_set('danger', 'Không đặt lại về “Chưa thanh toán” vì khoản tiền đã được ghi vào sổ giao dịch.');
            }
            header('Location: ' . $detail_dest); exit;
        }
        if ($do === 'note') {
            $note = trim(str_replace("\r\n", "\n", (string)($_POST['note'] ?? '')));
            if (mb_strlen($note) > 5000) {
                flash_set('danger', 'Ghi chú tối đa 5000 ký tự.');
            } else {
                $val = $note !== '' ? $note : null;
                q_exec($conn, 'UPDATE don_dat_phong SET ghi_chu = ? WHERE ma_don_dat_phong = ?', 'si', [$val, $id]);
                flash_set('success', 'Đã lưu ghi chú cho yêu cầu #' . $id . '.');
            }
            header('Location: ' . $detail_dest); exit;
        }

        if ($do === 'delete') {
            if ($bk['trang_thai'] !== 'Đã hủy') {
                flash_set('danger', 'Chỉ được xóa yêu cầu ở trạng thái “Đã hủy”. Yêu cầu #' . $id . ' đang ở trạng thái “' . $bk['trang_thai'] . '”.');
                header('Location: ' . (($_POST['from'] ?? '') === 'detail' ? $detail_dest : $list_dest)); exit;
            }
            $st = q_exec($conn, "DELETE FROM don_dat_phong WHERE ma_don_dat_phong = ? AND trang_thai = 'Đã hủy'", 'i', [$id]);
            if (mysqli_stmt_affected_rows($st) > 0) { flash_set('success', 'Đã xóa yêu cầu đặt phòng #' . $id . '.'); }
            else { flash_set('danger', 'Không xóa được yêu cầu #' . $id . '.'); }
            header('Location: ' . $list_dest); exit;
        }

        flash_set('danger', 'Thao tác không hợp lệ.');
        header('Location: ' . $list_dest); exit;
    } catch (mysqli_sql_exception $e) {
        error_log('admin_hotel_bookings.php: ' . $e->getMessage());
        flash_set('danger', 'Không thể lưu dữ liệu do lỗi hệ thống. Vui lòng thử lại sau.');
        header('Location: ' . ($id > 0 ? $SELF . '?view=' . $id : $SELF)); exit;
    }
}

/* ───────── Nạp dữ liệu hiển thị ───────── */
$view_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$detail = null;
$detail_gd = [];
$rows = [];
$params = [];
$total = 0;
$total_pages = 1;
$page = 1;
$counts = [];
$hotel_filter_name = '';
$hotel_opts = [];

$SELECT_BASE = 'SELECT b.*, h.ten_khach_san, h.ma_so, r.ten_loai_phong, r.ma_loai_phong, r.gia_moi_dem
                FROM don_dat_phong b
                LEFT JOIN khach_san h ON h.ma_khach_san = b.ma_khach_san
                LEFT JOIN phong_khach_san r ON r.ma_phong_khach_san = b.ma_phong_khach_san';

try {
    if (isset($_GET['view'])) {
        $detail = $view_id > 0 ? q_row($conn, $SELECT_BASE . ' WHERE b.ma_don_dat_phong = ?', 'i', [$view_id]) : null;
        if (!$detail) {
            flash_set('danger', 'Không tìm thấy yêu cầu đặt phòng được yêu cầu.');
            header('Location: ' . $SELF); exit;
        }
        $detail_gd = q_all($conn, 'SELECT ma_don_hang, so_tien, trang_thai, thoi_gian_thanh_toan, ngay_tao FROM thanh_toan WHERE ma_don_dat_phong = ? ORDER BY ma_thanh_toan DESC', 'i', [$view_id]);
    } else {
        $params = list_params($_GET, $HB_STATUS);
        $where = [($params['status'] ?? '') === 'Chờ thanh toán' ? '1=1' : "b.trang_thai <> 'Chờ thanh toán'"];   // mặc định ẩn yêu cầu chờ thanh toán
        $types = '';
        $args = [];
        if (isset($params['q'])) {
            $like = like_escape($params['q']);
            $cond = '(b.ten_khach_hang LIKE ? OR b.so_dien_thoai LIKE ? OR b.email LIKE ? OR h.ten_khach_san LIKE ? OR r.ten_loai_phong LIKE ?';
            $types .= 'sssss'; array_push($args, $like, $like, $like, $like, $like);
            $num = ltrim($params['q'], '#');
            if (preg_match('/^\d{1,10}$/', $num)) { $cond .= ' OR b.ma_don_dat_phong = ?'; $types .= 'i'; $args[] = (int)$num; }
            $where[] = $cond . ')';
        }
        if (isset($params['status'])) { $where[] = 'b.trang_thai = ?'; $types .= 's'; $args[] = $params['status']; }
        if (isset($params['hotel_id'])) { $where[] = 'b.ma_khach_san = ?'; $types .= 'i'; $args[] = (int)$params['hotel_id']; }
        if (isset($params['from'])) { $where[] = 'b.ngay_tao >= ?'; $types .= 's'; $args[] = $params['from'] . ' 00:00:00'; }
        if (isset($params['to'])) { $where[] = 'b.ngay_tao < ?'; $types .= 's'; $args[] = date('Y-m-d', strtotime($params['to'] . ' +1 day')) . ' 00:00:00'; }
        $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int)q_val($conn, 'SELECT COUNT(*) FROM don_dat_phong b LEFT JOIN khach_san h ON h.ma_khach_san = b.ma_khach_san LEFT JOIN phong_khach_san r ON r.ma_phong_khach_san = b.ma_phong_khach_san' . $wsql, $types, $args);
        $total_pages = max(1, (int)ceil($total / $PER_PAGE));
        $page = min(max(1, (int)($_GET['page'] ?? 1)), $total_pages);
        $rows = q_all($conn, $SELECT_BASE . $wsql . ' ORDER BY b.ngay_tao DESC, b.ma_don_dat_phong DESC LIMIT ? OFFSET ?', $types . 'ii', array_merge($args, [$PER_PAGE, ($page - 1) * $PER_PAGE]));
        foreach (q_all($conn, 'SELECT trang_thai, COUNT(*) AS c FROM don_dat_phong GROUP BY trang_thai') as $r) { $counts[$r['trang_thai']] = (int)$r['c']; }
        $hotel_opts = q_all($conn, 'SELECT ma_khach_san, ten_khach_san FROM khach_san ORDER BY ten_khach_san');
    }
} catch (mysqli_sql_exception $e) {
    error_log('admin_hotel_bookings.php (load): ' . $e->getMessage());
    flash_set('danger', 'Không tải được dữ liệu. Vui lòng thử lại sau.');
    $rows = [];
}

$adm_title = $detail ? 'Chi tiết yêu cầu đặt phòng' : 'Yêu cầu đặt phòng';
$adm_crumbs = $detail ? ['Yêu cầu đặt phòng' => $SELF] : [];
$csrf = csrf_token();
$back_q = http_build_query($params);

// Giao diện: Views/admin/hotel_bookings.php
require VIEW_PATH . '/admin/hotel_bookings.php';
