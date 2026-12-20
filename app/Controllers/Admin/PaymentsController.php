<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Chỉ quản trị viên đã đăng nhập mới được xem lịch sử thanh toán.
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}

// Trang xem là chính; chỉ nhận POST cho hai thao tác đối chiếu chuyển khoản (xác nhận đã nhận tiền / từ chối) ở cuối phần xử lý bên dưới.
// Giao dịch đã ghi nhận (Paid, Failed, Cancelled, Refunded) vẫn không sửa hay xóa được tại đây.
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit('Phương thức không được hỗ trợ.');
}

include APP_PATH . '/bootstrap.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

function pay_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function pay_money($v): string
{
    return number_format((float)$v, 0, ',', '.') . ' ₫';
}

function pay_dt($v, string $fmt = 'd/m/Y H:i:s'): string
{
    $ts = $v ? strtotime((string)$v) : false;
    return $ts ? date($fmt, $ts) : '';
}

function pay_fetch_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

$PAY_STATUS = [
    'Paid'      => ['Thành công', 'success', 'bi-check-circle-fill'],
    'Pending'   => ['Đang xử lý', 'warning', 'bi-hourglass-split'],
    'Failed'    => ['Thất bại', 'danger', 'bi-x-circle-fill'],
    'Cancelled' => ['Đã hủy', 'muted', 'bi-slash-circle'],
    'Refunded'  => ['Đã hoàn tiền', 'info', 'bi-arrow-counterclockwise'],
];

// Mỗi giao dịch gắn với đúng một loại đơn: [nhãn đơn, nhãn dịch vụ, trang quản lý + tham số xem chi tiết, nhãn trạng thái đơn, nhãn ngày, tên đối tượng ghi nhật ký, tên trang]
$PAY_LOAI = [
    'tour'  => ['Đơn tour',    'Tour',        'admin_bookings.php?id=',            'Trạng thái đơn tour',    'Ngày khởi hành', 'don',            'Đơn đặt tour'],
    'phong' => ['Đặt phòng',   'Khách sạn · phòng', 'admin_hotel_bookings.php?view=', 'Trạng thái đơn phòng',   'Ngày nhận phòng', 'don_dat_phong',  'Yêu cầu đặt phòng'],
    've'    => ['Vé máy bay', 'Chặng bay',   'admin_flight_requests.php?view=',   'Trạng thái yêu cầu vé',  'Ngày bay',       'don_ve_may_bay', 'Yêu cầu vé máy bay'],
];

$valid_date = function ($s) {
    $s = is_string($s) ? trim($s) : '';
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : '';
};

/* ──────────────────────────────────────────────
 * XỬ LÝ ĐỐI CHIẾU CHUYỂN KHOẢN (POST + CSRF) - trước khi xuất HTML
 * Dùng đúng hàm của trang đơn từng loại (ghi_nhan_thu_tien / tu_choi_thanh_toan) nên kết quả giống hệt khi xử lý ở trang đơn.
 * ────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = [];   // quay lại đúng bộ lọc và trang đang xem
    if (!empty($_POST['back']) && is_string($_POST['back'])) {
        parse_str($_POST['back'], $b);
        foreach (['search', 'booking', 'method', 'status', 'start_date', 'end_date', 'page'] as $k) {
            if (isset($b[$k]) && is_string($b[$k]) && $b[$k] !== '') { $back[$k] = $b[$k]; }
        }
    }
    $dest = 'admin_payments.php' . ($back ? '?' . http_build_query($back) : '');

    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $dest); exit;
    }
    $act = (string)($_POST['action'] ?? '');
    $pid_post = (int)($_POST['payment_id'] ?? 0);
    $ma_qt = (int)$_SESSION['ma_quan_tri'];
    try {
        $g = $pid_post > 0 ? pay_fetch_all($conn, 'SELECT ma_thanh_toan, trang_thai, khach_bao_chuyen_luc, ma_don, ma_don_dat_phong, ma_don_ve_may_bay FROM thanh_toan WHERE ma_thanh_toan = ?', 'i', [$pid_post]) : [];
        $g = $g[0] ?? null;
        if (!in_array($act, ['confirm', 'reject', 'huy_nhan', 'huy_khong'], true) || !$g) {
            flash_set('danger', 'Thao tác hoặc giao dịch không hợp lệ.');
        } elseif ($g['trang_thai'] !== 'Pending' || empty($g['khach_bao_chuyen_luc'])) {
            flash_set('warning', 'Giao dịch #' . $pid_post . ' không còn ở trạng thái chờ xác nhận (đã được xử lý hoặc đơn đã hủy). Danh sách đã được tải lại.');
        } else {
            $loai = !empty($g['ma_don_dat_phong']) ? 'phong' : (!empty($g['ma_don_ve_may_bay']) ? 've' : 'tour');
            $id = (int)($loai === 'phong' ? $g['ma_don_dat_phong'] : ($loai === 've' ? $g['ma_don_ve_may_bay'] : $g['ma_don']));
            $ten = $PAY_LOAI[$loai][0] . ' #' . $id;
            if ($act === 'huy_nhan') {
                // Khách đã báo chuyển khoản rồi hủy đơn; đối chiếu thấy ĐÃ NHẬN TIỀN: ghi nhận thu, đơn vào hàng đợi hoàn tiền
                $kq = ghi_nhan_tien_don_khach_huy($loai, $id, $ma_qt);
                if ($kq['ma'] === 'ok') {
                    flash_set('success', 'Đã ghi nhận nhận ' . pay_money($kq['so_tien']) . ' của ' . $ten . ' (khách đã hủy đơn). Hãy chọn số tiền hoàn và chuyển trả khách ở bước này.');
                    header('Location: admin_hoan_tien.php?' . http_build_query($loai === 'tour' ? ['don' => $id] : ['loai' => $loai, 'don' => $id])); exit;
                } elseif ($kq['ma'] === 'doi') {
                    flash_set('warning', $ten . ' đã được xử lý hoặc không còn ở trạng thái chờ đối chiếu. Danh sách đã được tải lại.');
                } else {
                    flash_set('danger', 'Không ghi nhận được do lỗi hệ thống. Đơn được giữ nguyên.');
                }
            } elseif ($act === 'huy_khong') {
                // Khách đã hủy đơn; đối chiếu KHÔNG thấy tiền về: đóng giao dịch, không còn gì phải hoàn
                $kq_dong = dong_giao_dich_don_khach_huy($loai, $id, $ma_qt);
                if ($kq_dong === 'ok') {
                    flash_set('success', 'Đã đóng giao dịch của ' . $ten . ': khách đã hủy đơn và không nhận được tiền, không cần hoàn.');
                } elseif ($kq_dong === 'doi') {
                    flash_set('warning', $ten . ' đã được xử lý hoặc không còn ở trạng thái chờ đối chiếu. Danh sách đã được tải lại.');
                } else {
                    flash_set('danger', 'Không đóng được giao dịch do lỗi hệ thống. Đơn được giữ nguyên.');
                }
            } elseif ($act === 'confirm') {
                $kq = ghi_nhan_thu_tien($loai, $id, $ma_qt);
                if ($kq['ma'] === 'ok') {
                    ghi_nhat_ky('thu_tien', $PAY_LOAI[$loai][5], $id, null, ['phuong_thuc' => $kq['phuong_thuc'], 'so_tien' => $kq['so_tien'], 'tu_trang' => 'lich_su_thanh_toan']);
                    flash_set('success', 'Đã ghi nhận thu ' . pay_money($kq['so_tien']) . ' (' . $kq['phuong_thuc'] . ') cho ' . $ten . '. Bước tiếp theo: duyệt đơn ở mục “' . $PAY_LOAI[$loai][6] . '”.');
                } elseif ($kq['ma'] === 'pt') {
                    flash_set('danger', $ten . ' thanh toán qua “' . $kq['phuong_thuc'] . '” nên không xác nhận tay. Đơn VNPay được ghi nhận tự động khi VNPay xác nhận giao dịch.');
                } elseif ($kq['ma'] === 'huy') {
                    flash_set('warning', $ten . ' đã hủy nên không thể ghi nhận thu tiền.');
                } elseif ($kq['ma'] === 'doi') {
                    flash_set('warning', $ten . ' đã được ghi nhận thanh toán hoặc vừa bị thay đổi bởi thao tác khác. Danh sách đã được tải lại.');
                } elseif ($kq['ma'] === 'pm') {
                    flash_set('danger', 'Chưa có phương thức thanh toán “' . $kq['phuong_thuc'] . '” trong hệ thống nên chưa ghi nhận được. Đơn được giữ nguyên.');
                } else {
                    flash_set('danger', 'Không ghi nhận được thu tiền do lỗi hệ thống. Đơn được giữ nguyên.');
                }
            } else {
                $kq_tc = tu_choi_thanh_toan($loai, $id, $ma_qt, 'Chưa nhận được khoản chuyển khoản hoặc sai số tiền / nội dung');
                if ($kq_tc === 'ok') {
                    flash_set('success', 'Đã từ chối xác nhận thanh toán ' . $ten . '. Đơn chuyển sang “Thanh toán không hợp lệ”, khách có thể chuyển khoản lại trong thời gian giữ chỗ.');
                } elseif ($kq_tc === 'huy') {
                    flash_set('warning', $ten . ' đã hủy nên không còn gì để từ chối.');
                } elseif ($kq_tc === 'doi') {
                    flash_set('warning', $ten . ' không còn ở trạng thái “Chờ xác nhận thanh toán” (đã được xử lý bởi thao tác khác). Danh sách đã được tải lại.');
                } else {
                    flash_set('danger', 'Không từ chối được do lỗi hệ thống. Đơn được giữ nguyên.');
                }
            }
        }
    } catch (Throwable $e) {
        error_log('admin_payments POST: ' . $e->getMessage());
        flash_set('danger', 'Không xử lý được do lỗi hệ thống. Vui lòng thử lại sau.');
    }
    header('Location: ' . $dest); exit;
}

// --- Bộ lọc ---
$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$method_filter = isset($_GET['method']) && is_string($_GET['method']) ? trim($_GET['method']) : '';
// 'cho_xn' là bộ lọc riêng: giao dịch chuyển khoản khách đã báo và đang chờ nhân viên đối chiếu
$status_raw = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$status_filter = ($status_raw === 'cho_xn' || isset($PAY_STATUS[$status_raw])) ? $status_raw : '';
$start_date = $valid_date($_GET['start_date'] ?? '');
$end_date = $valid_date($_GET['end_date'] ?? '');
$booking_filter = isset($_GET['booking']) ? (int)$_GET['booking'] : 0;

$where = ["COALESCE(b.trang_thai, bp.trang_thai, bv.trang_thai, '') <> 'Chờ thanh toán'"];   // ẩn giao dịch của đơn tạm (đơn khách hủy sau khi báo chuyển khoản là 'Đã hủy' nên vẫn hiện để đối chiếu)
$types = '';
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = "(p.ma_don_hang LIKE ? OR p.ma_giao_dich LIKE ? OR p.ma_giao_dich_doi_tac LIKE ?
        OR COALESCE(b.ten_khach_hang, bp.ten_khach_hang, bv.ten_khach_hang) LIKE ? OR COALESCE(b.so_dien_thoai, bp.so_dien_thoai, bv.so_dien_thoai) LIKE ? OR u.ho_ten LIKE ? OR u.email LIKE ?
        OR CAST(p.ma_don AS CHAR) = ?)";
    $types .= 'ssssssss';
    array_push($params, $like, $like, $like, $like, $like, $like, $like, ltrim($search, '#'));
}
if ($booking_filter > 0) {
    $where[] = 'p.ma_don = ?';
    $types .= 'i';
    $params[] = $booking_filter;
}
if ($method_filter !== '') {
    $where[] = 'pm.ma_so = ?';
    $types .= 's';
    $params[] = $method_filter;
}
if ($status_filter === 'cho_xn') {
    $where[] = "p.trang_thai = 'Pending' AND p.khach_bao_chuyen_luc IS NOT NULL";
} elseif ($status_filter !== '') {
    $where[] = 'p.trang_thai = ?';
    $types .= 's';
    $params[] = $status_filter;
}
if ($start_date !== '') {
    $where[] = 'DATE(COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao)) >= ?';
    $types .= 's';
    $params[] = $start_date;
}
if ($end_date !== '') {
    $where[] = 'DATE(COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao)) <= ?';
    $types .= 's';
    $params[] = $end_date;
}
$where_sql = implode(' AND ', $where);

$filter_params = [
    'search' => $search, 'booking' => $booking_filter > 0 ? (string)$booking_filter : '',
    'method' => $method_filter, 'status' => $status_filter,
    'start_date' => $start_date, 'end_date' => $end_date,
];
$has_filter = count(array_filter($filter_params, function ($v) { return $v !== ''; })) > 0;
$csrf = csrf_token();

$joins = "FROM thanh_toan p
    LEFT JOIN phuong_thuc_thanh_toan pm ON p.ma_phuong_thuc_thanh_toan = pm.ma_phuong_thuc_thanh_toan
    LEFT JOIN don_dat_tour b ON p.ma_don = b.ma_don
    LEFT JOIN tours t ON b.ma_tour = t.ma_tour
    LEFT JOIN don_dat_phong bp ON p.ma_don_dat_phong = bp.ma_don_dat_phong
    LEFT JOIN khach_san hs ON hs.ma_khach_san = bp.ma_khach_san
    LEFT JOIN phong_khach_san rp ON rp.ma_phong_khach_san = bp.ma_phong_khach_san
    LEFT JOIN don_ve_may_bay bv ON p.ma_don_ve_may_bay = bv.ma_don_ve_may_bay
    LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = COALESCE(b.ma_nguoi_dung, bp.ma_nguoi_dung, bv.ma_nguoi_dung)";

$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$stat = ['paid_count' => 0, 'paid_revenue' => 0, 'failed_count' => 0, 'pending_count' => 0, 'total_records' => 0];
$rows = [];
$active_methods = [];
$total_pages = 1;
$offset = 0;
$load_error = '';

try {
    $stat_rows = pay_fetch_all(
        $conn,
        "SELECT
            COUNT(CASE WHEN p.trang_thai = 'Paid' THEN 1 END) AS paid_count,
            COALESCE(SUM(CASE WHEN p.trang_thai = 'Paid' THEN p.so_tien ELSE 0 END), 0) AS paid_revenue,
            COUNT(CASE WHEN p.trang_thai IN ('Failed', 'Cancelled') THEN 1 END) AS failed_count,
            COUNT(CASE WHEN p.trang_thai = 'Pending' THEN 1 END) AS pending_count,
            COUNT(*) AS total_records
         $joins WHERE $where_sql",
        $types,
        $params
    );
    $stat = array_merge($stat, $stat_rows[0] ?? []);

    $total_rows = (int)$stat['total_records'];
    $total_pages = max(1, (int)ceil($total_rows / $limit));
    if ($page > $total_pages) {
        $page = $total_pages;
    }
    $offset = ($page - 1) * $limit;

    $rows = pay_fetch_all(
        $conn,
        "SELECT p.ma_thanh_toan, p.ma_don, p.ma_don_dat_phong, p.ma_don_ve_may_bay, p.ma_don_hang, p.so_tien, p.ma_giao_dich, p.ma_giao_dich_doi_tac,
                p.trang_thai, p.thoi_gian_thanh_toan, p.ngay_tao, p.het_han_luc, p.ma_ngan_hang, p.noi_dung_giao_dich, p.ly_do_loi,
                p.khach_bao_chuyen_luc, p.xu_ly_luc, (SELECT qt.ho_ten FROM quan_tri qt WHERE qt.ma_quan_tri = p.ma_quan_tri_xu_ly) AS NguoiXuLy, p.ma_quan_tri_xu_ly,
                pm.ten_phuong_thuc, pm.ma_so AS MethodCode,
                COALESCE(b.ten_khach_hang, bp.ten_khach_hang, bv.ten_khach_hang) AS BookingCustomerName, COALESCE(b.so_dien_thoai, bp.so_dien_thoai, bv.so_dien_thoai) AS BookingPhone,
                COALESCE(b.ngay_khoi_hanh, bp.ngay_nhan_phong, bv.ngay_di) AS ngay_khoi_hanh,
                COALESCE(b.trang_thai, bp.trang_thai, bv.trang_thai) AS BookingStatus, COALESCE(b.ly_do_huy, bp.ly_do_huy, bv.ly_do_huy) AS BookingCancelReason, COALESCE(b.trang_thai_thanh_toan, bp.trang_thai_thanh_toan, bv.trang_thai_thanh_toan) AS BookingPayStatus,
                u.ho_ten AS UserFullName, u.email AS UserEmail, u.so_dien_thoai AS UserPhone,
                COALESCE(t.ten_tour, CONCAT(hs.ten_khach_san, ' · ', rp.ten_loai_phong), CONCAT(bv.san_bay_di, ' → ', bv.san_bay_den)) AS ten_tour
         $joins
         WHERE $where_sql
         ORDER BY COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao) DESC, p.ma_thanh_toan DESC
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$limit, $offset])
    );

    $active_methods = pay_fetch_all($conn, 'SELECT ma_so, ten_phuong_thuc FROM phuong_thuc_thanh_toan WHERE trang_thai = 1 ORDER BY ten_phuong_thuc');
} catch (mysqli_sql_exception $e) {
    error_log('admin_payments load error: ' . $e->getMessage());
    $load_error = 'Không tải được lịch sử thanh toán. Vui lòng thử lại sau.';
}

// Bộ lọc + trang hiện tại: gửi kèm khi xác nhận / từ chối để quay lại đúng chỗ đang xem
$back_q = http_build_query(array_filter(array_merge($filter_params, ['page' => $page > 1 ? (string)$page : '']), function ($v) { return $v !== ''; }));

// Liên kết xuất Excel theo khoảng ngày đang lọc (mặc định: từ đầu tháng đến hôm nay).
$export_start = $start_date !== '' ? $start_date : date('Y-m-01');
$export_end = $end_date !== '' ? $end_date : date('Y-m-d');

// Giao diện: Views/admin/payments.php
require VIEW_PATH . '/admin/payments.php';
