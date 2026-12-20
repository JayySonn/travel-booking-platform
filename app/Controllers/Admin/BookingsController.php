<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Chỉ quản trị viên đã đăng nhập mới được vào trang này (kiểm tra trước mọi đầu ra).
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}

include APP_PATH . '/bootstrap.php';
nha_cho_het_han(); // nhả chỗ các đơn thanh toán online quá hạn giữ chỗ
date_default_timezone_set('Asia/Ho_Chi_Minh');

/** Chạy câu lệnh SELECT có tham số, trả về mảng các dòng. */
function bk_fetch_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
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

function bk_money($v): string
{
    return number_format((float)$v, 0, ',', '.') . ' ₫';
}

function bk_date($v, string $fmt = 'd/m/Y'): string
{
    $ts = $v ? strtotime((string)$v) : false;
    return $ts ? date($fmt, $ts) : '—';
}

/** Mô tả số khách theo nhóm, ví dụ "4 khách (2 người lớn, 1 trẻ em, 1 em bé)". Đơn cũ chưa có chi tiết thì chỉ ghi tổng. */
function bk_guest_text(array $row): string
{
    $nl = (int)($row['so_nguoi_lon'] ?? 0);
    $te = (int)($row['so_tre_em'] ?? 0);
    $eb = (int)($row['so_em_be'] ?? 0);
    $tong = (int)($row['so_nguoi'] ?? 0) . ' khách';
    if ($nl + $te + $eb <= 0) { return $tong; }
    $p = [];
    if ($nl > 0) { $p[] = $nl . ' người lớn'; }
    if ($te > 0) { $p[] = $te . ' trẻ em'; }
    if ($eb > 0) { $p[] = $eb . ' em bé'; }
    return $tong . ' (' . implode(', ', $p) . ')';
}

function bk_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Trả về [mã, nhãn, tông màu, icon] của trạng thái thanh toán hiệu lực của một đơn. */
function bk_pay_info(array $row): array
{
    $gw = $row['GatewayPaymentStatus'] ?? '';
    $bk = $row['trang_thai_thanh_toan'] ?? '';
    if ($bk === 'Đã thanh toán' || $gw === 'Paid') {
        return ['paid', 'Đã thanh toán', 'success', 'bi-check-circle-fill'];
    }
    if ($bk === 'Hoàn tiền' || $gw === 'Refunded') {
        return ['refunded', 'Đã hoàn tiền', 'info', 'bi-arrow-counterclockwise'];
    }
    // Trạng thái thanh toán lưu trên đơn quyết định trước (khớp luồng khách báo chuyển khoản -> nhân viên xác nhận / từ chối)
    if ($bk === TT_TT_CHO_XAC_NHAN) {
        return ['cho_xn', 'Chờ xác nhận thanh toán', 'warning', 'bi-bank'];
    }
    if ($bk === TT_TT_KHONG_HOP_LE) {
        return ['invalid', 'Thanh toán không hợp lệ', 'danger', 'bi-exclamation-triangle-fill'];
    }
    if ($gw === 'Pending') {
        if (!empty($row['KhachBaoChuyen'])) {
            return ['pending', 'Khách báo đã chuyển khoản', 'warning', 'bi-bank'];
        }
        return ['pending', 'Đang chờ thanh toán', 'warning', 'bi-clock-fill'];
    }
    if ($gw === 'Failed') {
        return ['failed', 'Thanh toán thất bại', 'danger', 'bi-x-circle-fill'];
    }
    if ($gw === 'Cancelled') {
        return ['cancelled', 'Đã hủy thanh toán', 'muted', 'bi-dash-circle-fill'];
    }
    return ['unpaid', 'Chưa thanh toán', 'muted', 'bi-hourglass-split'];
}

/** Trạng thái hiệu lực tính ngay trong SQL (khớp bk_pay_info) để lọc theo trạng thái thanh toán. */
const BK_PAY_EXPR = "CASE
        WHEN b.trang_thai_thanh_toan = 'Đã thanh toán' OR lp.trang_thai = 'Paid' THEN 'paid'
        WHEN b.trang_thai_thanh_toan = 'Hoàn tiền' OR lp.trang_thai = 'Refunded' THEN 'refunded'
        WHEN b.trang_thai_thanh_toan = 'Chờ xác nhận thanh toán' THEN 'cho_xn'
        WHEN b.trang_thai_thanh_toan = 'Thanh toán không hợp lệ' THEN 'invalid'
        WHEN lp.trang_thai = 'Pending' THEN 'pending'
        WHEN lp.trang_thai = 'Failed' THEN 'failed'
        WHEN lp.trang_thai = 'Cancelled' THEN 'cancelled'
        ELSE 'unpaid' END";

const BK_LATEST_PAYMENT_JOIN = "LEFT JOIN thanh_toan lp ON lp.ma_thanh_toan = (
        SELECT MAX(P2.ma_thanh_toan) FROM thanh_toan P2 WHERE P2.ma_don = b.ma_don)";

$BK_STATUSES = ['Chờ thanh toán', 'Chờ xác nhận', 'Đã duyệt', 'Đã hủy'];
$BK_PAY_FILTERS = [
    'unpaid'   => 'Chưa thanh toán',
    'cho_xn'   => 'Chờ xác nhận thanh toán',
    'invalid'  => 'Thanh toán không hợp lệ',
    'pending'  => 'Đang chờ thanh toán',
    'paid'     => 'Đã thanh toán',
    'failed'   => 'Thanh toán thất bại',
    'cancelled' => 'Đã hủy thanh toán',
    'refunded' => 'Đã hoàn tiền',
];

// Giữ nguyên các tham số lọc hiện tại khi chuyển hướng sau thao tác.
$keep_keys = ['id', 'search', 'status', 'pay', 'method', 'date_from', 'date_to', 'tour', 'departure', 'page'];
$return_params = [];
foreach ($keep_keys as $k) {
    if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') {
        $return_params[$k] = $_GET[$k];
    }
}
$return_url = 'admin_bookings.php' . ($return_params ? '?' . http_build_query($return_params) : '');

/* ──────────────────────────────────────────────
 * XỬ LÝ THAO TÁC GHI (POST + CSRF) - trước khi xuất HTML
 * ────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $return_url);
        exit();
    }

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = (int)($_POST['booking_id'] ?? 0);

    if ($id <= 0 || !in_array($action, ['approve', 'cancel', 'collect', 'reject', 'restore_collect', 'delete'], true)) {
        flash_set('danger', 'Yêu cầu không hợp lệ.');
        header('Location: ' . $return_url);
        exit();
    }

    try {
        $found = bk_fetch_all(
            $conn,
            "SELECT b.ma_don, b.trang_thai, b.trang_thai_thanh_toan, b.phuong_thuc_thanh_toan, b.tong_tien,
                    (SELECT COUNT(*) FROM thanh_toan px WHERE px.ma_don = b.ma_don) AS PayCount,
                    (SELECT COUNT(*) FROM thanh_toan py WHERE py.ma_don = b.ma_don AND py.trang_thai = 'Paid') AS PaidCount
             FROM don_dat_tour b WHERE b.ma_don = ? LIMIT 1",
            'i',
            [$id]
        );
        $cur = $found[0] ?? null;

        if (!$cur) {
            flash_set('danger', 'Không tìm thấy đơn #' . $id . '.');
        } elseif ($action === 'approve') {
            if ($cur['trang_thai'] !== 'Chờ xác nhận') {
                flash_set('warning', 'Chỉ duyệt được đơn đang ở trạng thái "Chờ xác nhận". Đơn #' . $id . ' hiện là "' . $cur['trang_thai'] . '".');
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE don_dat_tour SET trang_thai = 'Đã duyệt' WHERE ma_don = ? AND trang_thai = 'Chờ xác nhận'");
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $changed = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);

                if ($changed < 1) {
                    flash_set('warning', 'Đơn #' . $id . ' đã được thay đổi trạng thái bởi thao tác khác. Danh sách đã được tải lại.');
                } else {
                    // Gửi email xác nhận (nếu có thư viện, cấu hình SMTP và địa chỉ email của khách).
                    $mail_note = '';
                    $info = bk_fetch_all(
                        $conn,
                        "SELECT b.ten_khach_hang, t.ten_tour, u.email
                         FROM don_dat_tour b
                         JOIN tours t ON b.ma_tour = t.ma_tour
                         LEFT JOIN nguoi_dung u ON b.ma_nguoi_dung = u.ma_nguoi_dung
                         WHERE b.ma_don = ? LIMIT 1",
                        'i',
                        [$id]
                    )[0] ?? null;

                    if (!$info || empty($info['email'])) {
                        $mail_note = ' Không gửi email xác nhận vì đơn không có email khách.';
                    } else {
                        // Ghi nhật ký email trước, gửi sau; lỗi gửi không ảnh hưởng việc duyệt đơn và có thể gửi lại ở trang Nhật ký email.
                        $ten_kh = htmlspecialchars((string)$info['ten_khach_hang'], ENT_QUOTES, 'UTF-8');
                        $ten_tour_h = htmlspecialchars((string)$info['ten_tour'], ENT_QUOTES, 'UTF-8');
                        $kq_mail = gui_mail(
                            (string)$info['email'],
                            'XÁC NHẬN ĐẶT TOUR THÀNH CÔNG - ĐƠN HÀNG #' . $id,
                            "<div style='font-family:Arial,sans-serif;border:1px solid #eee;padding:20px;border-radius:10px;'>"
                            . "<h2 style='color:#198754;'>Chào {$ten_kh},</h2>"
                            . "<p>Đơn đặt tour <strong>{$ten_tour_h}</strong> của bạn đã được xác nhận thành công!</p>"
                            . "<p>Mã đơn: <strong>#{$id}</strong></p>"
                            . "<p><a href='" . htmlspecialchars(app_url('my_bookings.php'), ENT_QUOTES, 'UTF-8') . "'>Xem đơn của tôi</a></p></div>"
                        );
                        if (!$kq_mail['ok']) {
                            $mail_note = ' Gửi email xác nhận chưa thành công (có thể gửi lại ở trang Nhật ký email).';
                        } elseif (!$kq_mail['gui_that']) {
                            $mail_note = ' Email xác nhận đã được ghi vào nhật ký (chế độ chưa gửi thật).';
                        }
                    }
                    ghi_nhat_ky('duyet_don', 'don', $id);
                    flash_set('success', 'Đã duyệt đơn #' . $id . '.' . $mail_note);
                }
            }
        } elseif ($action === 'collect') {
            // Xác nhận ĐÃ THU TIỀN cho đơn tiền mặt (tại quầy) / chuyển khoản. Duyệt đơn KHÔNG tự coi là đã thu tiền.
            // Đơn VNPay chỉ được ghi nhận khi VNPay xác nhận hợp lệ (vnpay_return.php / vnpay_ipn.php), không xác nhận tay ở đây.
            // Ghi sổ giao dịch + đặt đơn "Đã thanh toán" trong một transaction (hàm dùng chung với đơn khách sạn / vé máy bay).
            $kq_thu = ghi_nhan_thu_tien('tour', $id, (int)$_SESSION['ma_quan_tri']);
            if ($kq_thu['ma'] === 'ok') {
                ghi_nhat_ky('thu_tien', 'don', $id, null, ['phuong_thuc' => $kq_thu['phuong_thuc'], 'so_tien' => $kq_thu['so_tien']]);
                flash_set('success', 'Đã ghi nhận thu ' . bk_money($kq_thu['so_tien']) . ' (' . $kq_thu['phuong_thuc'] . ') cho đơn #' . $id . '.');
            } elseif ($kq_thu['ma'] === 'pt') {
                flash_set('danger', 'Đơn #' . $id . ' thanh toán qua "' . $kq_thu['phuong_thuc'] . '" nên không xác nhận thu tiền thủ công. Đơn VNPay được ghi nhận tự động khi VNPay xác nhận giao dịch.');
            } elseif ($kq_thu['ma'] === 'huy') {
                flash_set('warning', 'Đơn #' . $id . ' đã hủy nên không thể xác nhận thu tiền.');
            } elseif ($kq_thu['ma'] === 'doi') {
                flash_set('warning', 'Đơn #' . $id . ' đã được ghi nhận thanh toán hoặc vừa bị thay đổi bởi thao tác khác. Danh sách đã được tải lại.');
            } elseif ($kq_thu['ma'] === 'pm') {
                flash_set('danger', 'Chưa có phương thức thanh toán "' . $kq_thu['phuong_thuc'] . '" trong hệ thống nên chưa ghi nhận được. Đơn được giữ nguyên.');
            } else {
                flash_set('danger', 'Không ghi nhận được thu tiền do lỗi cơ sở dữ liệu. Đơn được giữ nguyên.');
            }
        } elseif ($action === 'restore_collect') {
            // Đơn đã TỰ HỦY vì quá hạn nhưng khách đã báo chuyển khoản và nhân viên tìm thấy tiền: ghi nhận thu tiền + khôi phục nếu còn chỗ
            $kq_kp = khoi_phuc_va_thu_tien('tour', $id, (int)$_SESSION['ma_quan_tri']);
            if ($kq_kp['ma'] === 'ok') {
                ghi_nhat_ky('thu_tien_khoi_phuc', 'don', $id, null, ['so_tien' => $kq_kp['so_tien']]);
                flash_set('success', 'Đã ghi nhận thu ' . bk_money($kq_kp['so_tien']) . ' và khôi phục đơn #' . $id . ' (đã giữ lại chỗ).');
            } elseif ($kq_kp['ma'] === 'het_cho') {
                ghi_nhat_ky('thu_tien_khoi_phuc', 'don', $id, null, ['so_tien' => $kq_kp['so_tien'], 'het_cho' => true]);
                flash_set('warning', 'Đã ghi nhận thu ' . bk_money($kq_kp['so_tien']) . ' cho đơn #' . $id . ' nhưng chuyến đã hết chỗ nên chưa khôi phục được. Hãy liên hệ khách để xếp lại hoặc hoàn tiền.');
            } elseif ($kq_kp['ma'] === 'khong_hop_le') {
                flash_set('warning', 'Đơn #' . $id . ' không thuộc trường hợp tự hủy do quá hạn chờ xác nhận, hoặc đã được xử lý.');
            } else {
                flash_set('danger', 'Không khôi phục được do lỗi cơ sở dữ liệu. Đơn được giữ nguyên.');
            }
        } elseif ($action === 'reject') {
            // Từ chối xác nhận chuyển khoản (không thấy tiền về / sai số tiền / sai nội dung): đơn thành "Thanh toán không hợp lệ", KHÔNG đánh dấu đã thanh toán
            $kq_tc = tu_choi_thanh_toan('tour', $id, (int)$_SESSION['ma_quan_tri'], 'Chưa nhận được khoản chuyển khoản hoặc sai số tiền / nội dung');
            if ($kq_tc === 'ok') {
                flash_set('success', 'Đã từ chối xác nhận thanh toán đơn #' . $id . '. Đơn chuyển sang "Thanh toán không hợp lệ", khách có thể chuyển khoản lại trong thời gian giữ chỗ.');
            } elseif ($kq_tc === 'huy') {
                flash_set('warning', 'Đơn #' . $id . ' đã hủy nên không còn gì để từ chối.');
            } elseif ($kq_tc === 'doi') {
                flash_set('warning', 'Đơn #' . $id . ' không còn ở trạng thái "Chờ xác nhận thanh toán" (đã được xử lý bởi thao tác khác). Danh sách đã được tải lại.');
            } else {
                flash_set('danger', 'Không từ chối được do lỗi cơ sở dữ liệu. Đơn được giữ nguyên.');
            }
        } elseif ($action === 'cancel') {
            if (!in_array($cur['trang_thai'], ['Chờ thanh toán', 'Chờ xác nhận', 'Đã duyệt'], true)) {
                flash_set('warning', 'Đơn #' . $id . ' đã ở trạng thái "' . $cur['trang_thai'] . '", không thể hủy thêm.');
            } elseif ($cur['trang_thai_thanh_toan'] === 'Đã thanh toán' || (int)$cur['PaidCount'] > 0) {
                // Đơn đã thu tiền: hủy phải kèm quyết định hoàn tiền và email cho khách, làm ở trang riêng để không hủy rồi quên hoàn tiền
                flash_set('warning', 'Đơn #' . $id . ' đã thanh toán nên cần hủy kèm hoàn tiền. Hãy dùng trang "Hủy tour & hoàn tiền".');
                header('Location: admin_hoan_tien.php?don=' . $id);
                exit();
            } else {
                $changed = huy_don($id, 'Quản trị hủy đơn') ? 1 : 0;   // hủy + hoàn chỗ đúng một lần

                if ($changed < 1) {
                    flash_set('warning', 'Đơn #' . $id . ' đã được thay đổi trạng thái bởi thao tác khác. Danh sách đã được tải lại.');
                } else {
                    $paid_note = ($cur['trang_thai_thanh_toan'] === 'Đã thanh toán' || (int)$cur['PaidCount'] > 0)
                        ? ' Lưu ý: đơn này đã thanh toán, hệ thống không tự hoàn tiền; hãy xử lý hoàn tiền riêng với khách.'
                        : '';
                    flash_set('success', 'Đã hủy đơn #' . $id . '.' . $paid_note);
                }
            }
        } else { // delete
            if ($cur['trang_thai'] !== 'Đã hủy') {
                flash_set('danger', 'Không thể xóa đơn #' . $id . ' vì đơn chưa bị hủy. Hãy dùng "Hủy đơn" trước.');
            } elseif ($cur['trang_thai_thanh_toan'] === 'Đã thanh toán' || (int)$cur['PaidCount'] > 0) {
                flash_set('danger', 'Không thể xóa đơn #' . $id . ' vì đơn đã thanh toán. Đơn đã thanh toán chỉ được giữ lại để đối soát (dùng "Hủy đơn" nếu cần).');
            } elseif ((int)$cur['PayCount'] > 0) {
                flash_set('danger', 'Không thể xóa đơn #' . $id . ' vì đã có lịch sử giao dịch thanh toán. Đơn được giữ lại để đối soát; dùng "Hủy đơn" để ngừng xử lý.');
            } else {
                // Xóa có điều kiện nguyên tử: chỉ xóa khi vẫn đang hủy, chưa thanh toán và chưa có giao dịch.
                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM don_dat_tour
                     WHERE ma_don = ? AND trang_thai = 'Đã hủy'
                       AND COALESCE(trang_thai_thanh_toan, '') <> 'Đã thanh toán'
                       AND NOT EXISTS (SELECT 1 FROM thanh_toan p WHERE p.ma_don = ?)"
                );
                mysqli_stmt_bind_param($stmt, 'ii', $id, $id);
                mysqli_stmt_execute($stmt);
                $changed = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);

                if ($changed > 0) {
                    ghi_nhat_ky('xoa_don', 'don', $id, $cur);
                    flash_set('success', 'Đã xóa đơn #' . $id . ' (đơn đã hủy, chưa thanh toán).');
                } else {
                    flash_set('danger', 'Không xóa được đơn #' . $id . ' vì dữ liệu vừa thay đổi. Vui lòng tải lại trang.');
                }
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_bookings POST error: ' . $e->getMessage());
        flash_set('danger', 'Không thực hiện được thao tác do lỗi cơ sở dữ liệu. Đơn được giữ nguyên.');
    }

    header('Location: ' . $return_url);
    exit();
}

/* ──────────────────────────────────────────────
 * ĐỌC BỘ LỌC + TRUY VẤN DANH SÁCH
 * ────────────────────────────────────────────── */
$valid_date = function ($s) {
    $s = is_string($s) ? trim($s) : '';
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : '';
};

$id_val = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$status_val = isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], $BK_STATUSES, true) ? $_GET['status'] : '';
$pay_val = isset($_GET['pay']) && is_string($_GET['pay']) && isset($BK_PAY_FILTERS[$_GET['pay']]) ? $_GET['pay'] : '';
$method_val = isset($_GET['method']) && is_string($_GET['method']) ? trim($_GET['method']) : '';
$date_from = $valid_date($_GET['date_from'] ?? '');
$date_to = $valid_date($_GET['date_to'] ?? '');
$tour_val = isset($_GET['tour']) ? (int)$_GET['tour'] : 0;
$departure_val = $valid_date($_GET['departure'] ?? '');

// Mặc định ẩn yêu cầu chờ thanh toán (VNPay / QR chưa thanh toán) khỏi hàng đợi; xem bằng bộ lọc "Chờ thanh toán"
$where = [$status_val === 'Chờ thanh toán' ? '1=1' : "b.trang_thai <> 'Chờ thanh toán'"];
$types = '';
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = "(b.ten_khach_hang LIKE ? OR b.so_dien_thoai LIKE ? OR u.email LIKE ? OR CAST(b.ma_don AS CHAR) = ?
        OR EXISTS (SELECT 1 FROM thanh_toan ps WHERE ps.ma_don = b.ma_don
                   AND (ps.ma_don_hang LIKE ? OR ps.ma_giao_dich LIKE ? OR ps.ma_giao_dich_doi_tac LIKE ?)))";
    $types .= 'sssssss';
    array_push($params, $like, $like, $like, ltrim($search, '#'), $like, $like, $like);
}
if ($id_val > 0) {
    $where[] = 'b.ma_don = ?';
    $types .= 'i';
    $params[] = $id_val;
}
if ($status_val !== '') {
    $where[] = 'b.trang_thai = ?';
    $types .= 's';
    $params[] = $status_val;
}
if ($pay_val !== '') {
    $where[] = '(' . BK_PAY_EXPR . ') = ?';
    $types .= 's';
    $params[] = $pay_val;
}
if ($method_val !== '') {
    $where[] = 'b.phuong_thuc_thanh_toan = ?';
    $types .= 's';
    $params[] = $method_val;
}
if ($date_from !== '') {
    $where[] = 'DATE(b.ngay_dat) >= ?';
    $types .= 's';
    $params[] = $date_from;
}
if ($date_to !== '') {
    $where[] = 'DATE(b.ngay_dat) <= ?';
    $types .= 's';
    $params[] = $date_to;
}
if ($tour_val > 0) {
    $where[] = 'b.ma_tour = ?';
    $types .= 'i';
    $params[] = $tour_val;
}
if ($departure_val !== '') {
    $where[] = 'b.ngay_khoi_hanh = ?';
    $types .= 's';
    $params[] = $departure_val;
}
$where_sql = implode(' AND ', $where);

$filter_params = [
    'id' => $id_val > 0 ? (string)$id_val : '', 'search' => $search, 'status' => $status_val, 'pay' => $pay_val, 'method' => $method_val,
    'date_from' => $date_from, 'date_to' => $date_to,
    'tour' => $tour_val > 0 ? (string)$tour_val : '', 'departure' => $departure_val,
];
$has_filter = count(array_filter($filter_params, function ($v) { return $v !== ''; })) > 0;

$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total_records = 0;
$total_pages = 1;
$rows = [];
$methods = [];
$tour_filter_name = '';
$load_error = '';
$offset = 0;

try {
    $count_row = bk_fetch_all(
        $conn,
        "SELECT COUNT(*) AS total
         FROM don_dat_tour b
         JOIN tours t ON b.ma_tour = t.ma_tour
         LEFT JOIN nguoi_dung u ON b.ma_nguoi_dung = u.ma_nguoi_dung
         " . BK_LATEST_PAYMENT_JOIN . "
         WHERE $where_sql",
        $types,
        $params
    );
    $total_records = (int)($count_row[0]['total'] ?? 0);
    $total_pages = max(1, (int)ceil($total_records / $limit));
    if ($page > $total_pages) {
        $page = $total_pages;
    }
    $offset = ($page - 1) * $limit;

    $rows = bk_fetch_all(
        $conn,
        "SELECT b.*, t.ten_tour, t.noi_khoi_hanh, t.diem_den, u.email, (SELECT g.ma_so FROM ma_giam_gia g WHERE g.ma_giam_gia = b.ma_giam_gia) AS ma_voucher,
                lp.ma_don_hang AS PaymentOrderCode, lp.so_tien AS PaymentAmount,
                lp.trang_thai AS GatewayPaymentStatus, lp.khach_bao_chuyen_luc AS KhachBaoChuyen, lp.xu_ly_luc AS XuLyLuc,
                (SELECT qt.ho_ten FROM quan_tri qt WHERE qt.ma_quan_tri = lp.ma_quan_tri_xu_ly) AS NguoiXuLy, lp.ma_giao_dich,
                lp.ma_giao_dich_doi_tac, lp.ma_ngan_hang, lp.thoi_gian_thanh_toan, lp.ly_do_loi,
                (SELECT COUNT(*) FROM thanh_toan px WHERE px.ma_don = b.ma_don) AS PayCount
         FROM don_dat_tour b
         JOIN tours t ON b.ma_tour = t.ma_tour
         LEFT JOIN nguoi_dung u ON b.ma_nguoi_dung = u.ma_nguoi_dung
         " . BK_LATEST_PAYMENT_JOIN . "
         WHERE $where_sql
         ORDER BY b.ma_don DESC
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$limit, $offset])
    );

    foreach (bk_fetch_all($conn, "SELECT DISTINCT phuong_thuc_thanh_toan FROM don_dat_tour WHERE phuong_thuc_thanh_toan IS NOT NULL AND phuong_thuc_thanh_toan <> '' ORDER BY phuong_thuc_thanh_toan") as $m) {
        $methods[] = $m['phuong_thuc_thanh_toan'];
    }
    if ($tour_val > 0) {
        $tn = bk_fetch_all($conn, 'SELECT ten_tour FROM tours WHERE ma_tour = ?', 'i', [$tour_val]);
        $tour_filter_name = $tn[0]['ten_tour'] ?? ('Tour #' . $tour_val);
    }
} catch (mysqli_sql_exception $e) {
    error_log('admin_bookings load error: ' . $e->getMessage());
    $load_error = 'Không tải được danh sách đơn đặt tour. Vui lòng thử lại sau.';
    
}

$csrf = csrf_token();
// Chỉ giữ tham số không rỗng
$action_q = array_filter(array_merge($filter_params, ['page' => $page > 1 ? (string)$page : '']), function ($v) { return $v !== ''; });
$action_url = 'admin_bookings.php' . ($action_q ? '?' . http_build_query($action_q) : '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đơn đặt tour - Quản trị</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .adm-icon-btn.cancel { color: #9A3412; border-color: #FED7AA; }
        .adm-icon-btn.cancel:hover { background: #EA580C; border-color: #EA580C; color: #fff; }
        .adm-toolbar select.form-select { min-width: 160px; }
        .bk-filter-chip { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E3A8A; border-radius: 10px; padding: .55rem .9rem; margin: 0 1rem 1rem; font-size: .86rem; }
        .bk-filter-chip a { margin-left: auto; font-weight: 600; }
        .bk-dl { display: grid; grid-template-columns: 170px 1fr; gap: .55rem 1rem; margin: 0; }
        .bk-dl dt { color: var(--adm-muted); font-weight: 500; font-size: .85rem; }
        .bk-dl dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        .bk-section { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: #475569; font-weight: 800; margin: 1.1rem 0 .6rem; padding-bottom: .35rem; border-bottom: 1px solid var(--adm-border); }
        .bk-section:first-child { margin-top: 0; }
        .bk-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .8rem; }
        #modalDetail .modal-content { border: 0; border-radius: 16px; }
        #modalDetail .modal-header { border-bottom: 1px solid var(--adm-border); }
        @media (max-width: 575.98px) { .bk-dl { grid-template-columns: 1fr; gap: .1rem; } .bk-dl dd { margin-bottom: .55rem; } }
    </style>
</head>
<body>
<?php $adm_title = 'Đơn đặt tour'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Danh sách đơn đặt tour</h2>
            <p>Duyệt, hủy và theo dõi tình trạng thanh toán của từng đơn.</p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="admin_payments.php"><i class="bi bi-wallet2"></i> Lịch sử thanh toán</a>
            <a class="adm-btn adm-btn-ghost" href="admin_tour_operations.php"><i class="bi bi-bus-front"></i> Điều hành tour</a>
        </div>
    </div>

    <?php if ($load_error !== ''): ?>
        <div class="adm-alert-error" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> <?= bk_e($load_error) ?></div>
    <?php endif; ?>
    <?php $cx_tk = cho_xac_nhan_thong_ke()['tour']; if ($cx_tk['tong'] > 0): ?>
        <div class="adm-alert-error" role="status" style="background:#FFF7ED;border-color:#FDBA74;color:#9A3412"><i class="bi bi-bank"></i> Có <strong><?= (int)$cx_tk['tong'] ?></strong> đơn khách đã báo chuyển khoản đang chờ bạn xác nhận<?= $cx_tk['qua_han'] > 0 ? ', trong đó <strong>' . (int)$cx_tk['qua_han'] . '</strong> đơn đã quá 24 giờ (chỗ chỉ được giữ thêm ' . (int)GIA_HAN_XAC_NHAN_GIO . ' giờ rồi tự hủy)' : '' ?>. <a href="admin_bookings.php?pay=cho_xn" class="fw-bold">Xem các đơn này</a></div>
    <?php endif; ?>

    <div class="adm-card p-0">
        <div class="p-3 pb-0">
            <div class="adm-toolbar">
                <form method="get" action="admin_bookings.php">
                    <?php if ($id_val > 0): ?><input type="hidden" name="id" value="<?= $id_val ?>"><?php endif; ?>
                    <?php if ($tour_val > 0): ?><input type="hidden" name="tour" value="<?= $tour_val ?>"><?php endif; ?>
                    <?php if ($departure_val !== ''): ?><input type="hidden" name="departure" value="<?= bk_e($departure_val) ?>"><?php endif; ?>
                    <div class="adm-search">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" name="search" value="<?= bk_e($search) ?>" placeholder="Mã đơn, tên khách, SĐT, email, mã giao dịch..." aria-label="Tìm kiếm đơn đặt tour">
                    </div>
                    <select class="form-select" name="status" aria-label="Trạng thái đơn">
                        <option value="">Mọi trạng thái đơn</option>
                        <?php foreach ($BK_STATUSES as $s): ?>
                            <option value="<?= bk_e($s) ?>" <?= $status_val === $s ? 'selected' : '' ?>><?= bk_e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select class="form-select" name="pay" aria-label="Trạng thái thanh toán">
                        <option value="">Mọi trạng thái thanh toán</option>
                        <?php foreach ($BK_PAY_FILTERS as $k => $label): ?>
                            <option value="<?= bk_e($k) ?>" <?= $pay_val === $k ? 'selected' : '' ?>><?= bk_e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select class="form-select" name="method" aria-label="Phương thức thanh toán">
                        <option value="">Mọi phương thức</option>
                        <?php foreach ($methods as $m): ?>
                            <option value="<?= bk_e($m) ?>" <?= $method_val === $m ? 'selected' : '' ?>><?= bk_e($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" class="form-control" name="date_from" value="<?= bk_e($date_from) ?>" aria-label="Đặt từ ngày" title="Ngày đặt: từ">
                    <input type="date" class="form-control" name="date_to" value="<?= bk_e($date_to) ?>" aria-label="Đặt đến ngày" title="Ngày đặt: đến">
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter): ?><a class="adm-btn adm-btn-ghost" href="admin_bookings.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <?php if ($tour_val > 0 || $departure_val !== ''): ?>
            <div class="bk-filter-chip">
                <i class="bi bi-bus-front"></i>
                <span>Đang xem đơn của tour <strong><?= bk_e($tour_filter_name !== '' ? $tour_filter_name : 'tất cả tour') ?></strong><?= $departure_val !== '' ? ', khởi hành ' . bk_e(bk_date($departure_val)) : '' ?></span>
                <?php
                $clear_tour = array_filter(array_merge($filter_params, ['tour' => '', 'departure' => '']), function ($v) { return $v !== ''; });
                ?>
                <a href="admin_bookings.php<?= $clear_tour ? '?' . bk_e(http_build_query($clear_tour)) : '' ?>">Bỏ lọc tour</a>
            </div>
        <?php endif; ?>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Tour / Ngày đi</th>
                        <th class="col-num">Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($rows): foreach ($rows as $row):
                    $bid = (int)$row['ma_don'];
                    [$pay_code, $pay_text, $pay_tone, $pay_icon] = bk_pay_info($row);
                    $status = (string)$row['trang_thai'];
                    $status_map = [
                        'Chờ thanh toán' => ['info', 'bi-credit-card'],
                        'Chờ xác nhận' => ['warning', 'bi-hourglass-split'],
                        'Đã duyệt' => ['success', 'bi-check-circle-fill'],
                        'Đã hủy' => ['danger', 'bi-x-circle-fill'],
                    ];
                    [$st_tone, $st_icon] = $status_map[$status] ?? ['muted', 'bi-question-circle'];
                    $trans = $row['ma_giao_dich'] ?: ($row['ma_giao_dich_doi_tac'] ?: '');
                    $is_paid = ($pay_code === 'paid') || ($row['trang_thai_thanh_toan'] === 'Đã thanh toán');
                    $can_delete = ($status === 'Đã hủy' && !$is_paid && (int)$row['PayCount'] === 0);
                    // Đơn tiền mặt/chuyển khoản còn hiệu lực mà chưa thu tiền: quản trị xác nhận khi nhận được tiền
                    $can_collect = ($status !== 'Đã hủy' && !$is_paid && in_array((string)($row['trang_thai_thanh_toan'] ?? ''), TT_THANH_TOAN_CHUA_THU, true)
                        && in_array((string)($row['phuong_thuc_thanh_toan'] ?? ''), ['Tiền mặt', 'Chuyển khoản', 'BANK_TRANSFER'], true));
                    $can_reject = ($status !== 'Đã hủy' && (($row['trang_thai_thanh_toan'] ?? '') === TT_TT_CHO_XAC_NHAN));
                    $can_restore = ($status === 'Đã hủy' && !$is_paid && strpos((string)($row['ly_do_huy'] ?? ''), 'Hết hạn giữ chỗ') === 0 && !empty($row['KhachBaoChuyen'])
                        && in_array((string)($row['phuong_thuc_thanh_toan'] ?? ''), ['Chuyển khoản', 'BANK_TRANSFER'], true));
                    $name_label = '#' . $bid . ' - ' . (string)$row['ten_khach_hang'];

                    $detail = [
                        'id' => $bid,
                        'name' => (string)$row['ten_khach_hang'],
                        'phone' => (string)$row['so_dien_thoai'],
                        'email' => (string)($row['email'] ?? ''),
                        'tour' => (string)$row['ten_tour'],
                        'location' => (string)($row['noi_khoi_hanh'] ?? ''),
                        'depart' => bk_date($row['ngay_khoi_hanh']),
                        'qty' => (int)$row['so_nguoi'],
                        'total' => bk_money($row['tong_tien']),
                        'booked' => bk_date($row['ngay_dat'], 'd/m/Y H:i:s'),
                        'status' => $status,
                        'method' => (string)($row['phuong_thuc_thanh_toan'] ?? ''),
                        'pay_text' => $pay_text,
                        'pay_amount' => $row['PaymentAmount'] !== null ? bk_money($row['PaymentAmount']) : '',
                        'paid_at' => !empty($row['thoi_gian_thanh_toan']) ? bk_date($row['thoi_gian_thanh_toan'], 'd/m/Y H:i:s') : '',
                        'order_code' => (string)($row['PaymentOrderCode'] ?? ''),
                        'transaction' => (string)($row['ma_giao_dich'] ?? ''),
                        'provider' => (string)($row['ma_giao_dich_doi_tac'] ?? ''),
                        'bank' => (string)($row['ma_ngan_hang'] ?? ''),
                        'failure' => (string)($row['ly_do_loi'] ?? ''),
                        'reported' => !empty($row['KhachBaoChuyen']) ? bk_date($row['KhachBaoChuyen'], 'd/m/Y H:i:s') : '',
                        'handled' => !empty($row['XuLyLuc']) ? bk_date($row['XuLyLuc'], 'd/m/Y H:i:s') . (!empty($row['NguoiXuLy']) ? ' · ' . (string)$row['NguoiXuLy'] : '') : '',
                        'code' => (string)($row['ma_dat_cho'] ?? ''),
                        'destination' => (string)($row['diem_den'] ?? ''),
                        'guests' => bk_guest_text($row),
                        'unit_adult' => (float)($row['don_gia_nguoi_lon'] ?? 0) > 0 ? bk_money($row['don_gia_nguoi_lon']) : '',
                        'unit_child' => (float)($row['don_gia_tre_em'] ?? 0) > 0 ? bk_money($row['don_gia_tre_em']) : '',
                        'list_total' => (float)($row['tong_tien_goc'] ?? 0) > 0 ? bk_money($row['tong_tien_goc']) : '',
                        'discount' => (float)($row['muc_giam_gia'] ?? 0) > 0 ? '−' . bk_money($row['muc_giam_gia']) : '',
                        'voucher' => !empty($row['ma_voucher']) ? (string)$row['ma_voucher'] . ((float)($row['giam_voucher'] ?? 0) > 0 ? ' (−' . bk_money($row['giam_voucher']) . ')' : '') : '',
                        'contact_email' => (string)($row['email_lien_he'] ?? ''),
                        'address' => (string)($row['dia_chi_lien_he'] ?? ''),
                        'note' => (string)($row['ghi_chu_khach'] ?? ''),
                        'hold' => (!$is_paid && $status !== 'Đã hủy' && !empty($row['han_giu_cho'])) ? bk_date($row['han_giu_cho'], 'd/m/Y H:i') : '',
                        'cancelled' => !empty($row['ngay_huy']) ? bk_date($row['ngay_huy'], 'd/m/Y H:i') . (!empty($row['ly_do_huy']) ? ' · ' . (string)$row['ly_do_huy'] : '') : '',
                    ];
                ?>
                    <tr>
                        <td>
                            <div class="adm-cell-title">#<?= $bid ?></div><?php if (!empty($row['ma_dat_cho'])): ?><div class="adm-cell-sub bk-mono"><?= bk_e($row['ma_dat_cho']) ?></div><?php endif; ?>
                            <div class="adm-cell-sub"><?= bk_e(bk_date($row['ngay_dat'], 'd/m/Y H:i')) ?></div>
                        </td>
                        <td>
                            <div class="adm-cell-title"><?= bk_e($row['ten_khach_hang'] ?? '') ?></div>
                            <div class="adm-cell-sub"><i class="bi bi-telephone"></i> <?= bk_e($row['so_dien_thoai'] ?? '') ?></div>
                            <?php if (!empty($row['email'])): ?><div class="adm-cell-sub"><i class="bi bi-envelope"></i> <?= bk_e($row['email']) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <div class="adm-cell-title adm-clamp"><?= bk_e($row['ten_tour']) ?></div>
                            <div class="adm-cell-sub"><i class="bi bi-calendar-check"></i> Đi: <?= bk_e(bk_date($row['ngay_khoi_hanh'])) ?> &middot; <?= bk_e(bk_guest_text($row)) ?></div>
                        </td>
                        <td class="col-num"><strong class="text-danger"><?= bk_e(bk_money($row['tong_tien'])) ?></strong></td>
                        <td>
                            <div class="adm-cell-sub mb-1"><?= bk_e($row['phuong_thuc_thanh_toan'] ?? 'Chưa xác định') ?></div>
                            <?= adm_badge($pay_tone, $pay_text, $pay_icon) ?>
                            <?php if (($row['trang_thai_thanh_toan'] ?? '') === TT_TT_CHO_XAC_NHAN && !empty($row['han_giu_cho']) && $status !== 'Đã hủy'): $qua_han = strtotime((string)$row['han_giu_cho']) < time(); ?>
                                <div class="adm-cell-sub mt-1"<?= $qua_han ? ' style="color:#B91C1C;font-weight:600"' : '' ?>><?= $qua_han ? 'Quá hạn xác nhận 24 giờ · tự hủy lúc ' . bk_e(date('H:i d/m', strtotime((string)$row['han_giu_cho']) + GIA_HAN_XAC_NHAN_GIO * 3600)) : 'Cần xác nhận trước ' . bk_e(date('H:i d/m', strtotime((string)$row['han_giu_cho']))) ?></div>
                            <?php elseif ($can_restore): ?>
                                <div class="adm-cell-sub mt-1" style="color:#B45309">Khách đã báo chuyển khoản nhưng đơn tự hủy do quá hạn</div>
                            <?php endif; ?>
                            <?php if (!empty($row['thoi_gian_thanh_toan'])): ?><div class="adm-cell-sub mt-1"><?= bk_e(bk_date($row['thoi_gian_thanh_toan'], 'd/m/Y H:i:s')) ?></div><?php endif; ?>
                            <?php if ($trans !== ''): ?><div class="adm-cell-sub bk-mono mt-1" title="<?= bk_e($trans) ?>">Mã GD: <?= bk_e(mb_strimwidth($trans, 0, 24, '…', 'UTF-8')) ?></div><?php endif; ?>
                        </td>
                        <td><?= adm_badge($st_tone, ($status === 'Đã hủy' && strpos((string)($row['ly_do_huy'] ?? ''), 'Hết hạn giữ chỗ') === 0) ? 'Hết hạn giữ chỗ' : $status, $st_icon) ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <?php if ($status === 'Chờ xác nhận'): ?>
                                    <form method="post" action="<?= bk_e($action_url) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= bk_e($csrf) ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" class="adm-icon-btn ok" title="Duyệt đơn" aria-label="Duyệt đơn #<?= $bid ?>"
                                                data-adm-confirm="Xác nhận duyệt đơn" data-adm-name="<?= bk_e($name_label) ?>"
                                                data-adm-title="Duyệt đơn" data-adm-ok="Duyệt đơn" data-adm-tone="primary"><i class="bi bi-check-lg"></i></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($can_collect): ?>
                                    <form method="post" action="<?= bk_e($action_url) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= bk_e($csrf) ?>">
                                        <input type="hidden" name="action" value="collect">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" class="adm-icon-btn ok" title="Xác nhận đã thu tiền" aria-label="Xác nhận đã thu tiền đơn #<?= $bid ?>"
                                                data-adm-confirm="Xác nhận đã nhận đủ <?= bk_e(bk_money($row['tong_tien'])) ?> (<?= bk_e($row['phuong_thuc_thanh_toan']) ?>) cho đơn" data-adm-name="<?= bk_e($name_label) ?>"
                                                data-adm-title="Xác nhận đã thu tiền" data-adm-ok="Đã thu tiền" data-adm-tone="primary"><i class="bi bi-cash-coin"></i></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($can_restore): ?>
                                    <form method="post" action="<?= bk_e($action_url) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= bk_e($csrf) ?>">
                                        <input type="hidden" name="action" value="restore_collect">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" class="adm-icon-btn ok" title="Đã nhận tiền: khôi phục đơn và xác nhận thu" aria-label="Khôi phục đơn #<?= $bid ?> và xác nhận đã thu tiền"
                                                data-adm-confirm="Xác nhận ĐÃ NHẬN <?= bk_e(bk_money($row['tong_tien'])) ?> trong tài khoản. Khôi phục đơn (nếu còn chỗ) và ghi nhận đã thu cho đơn" data-adm-name="<?= bk_e($name_label) ?>"
                                                data-adm-title="Khôi phục đơn và xác nhận đã thu" data-adm-ok="Khôi phục và xác nhận" data-adm-tone="primary"><i class="bi bi-arrow-counterclockwise"></i></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($can_reject): ?>
                                    <form method="post" action="<?= bk_e($action_url) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= bk_e($csrf) ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" class="adm-icon-btn cancel" title="Từ chối xác nhận thanh toán" aria-label="Từ chối xác nhận thanh toán đơn #<?= $bid ?>"
                                                data-adm-confirm="Chưa nhận được tiền hoặc khoản chuyển không khớp: đánh dấu thanh toán KHÔNG hợp lệ (khách được chuyển lại), đơn" data-adm-name="<?= bk_e($name_label) ?>"
                                                data-adm-title="Từ chối xác nhận thanh toán" data-adm-ok="Từ chối"><i class="bi bi-slash-circle"></i></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($is_paid && in_array($status, ['Chờ xác nhận', 'Đã duyệt', 'Đã hủy'], true) && ($row['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán'): ?>
                                    <?php /* Đơn đã thanh toán: hủy phải đi cùng hoàn tiền (yêu cầu của khách hoặc công ty hủy) nên chuyển sang trang Hủy tour & hoàn tiền */ ?>
                                    <a class="adm-icon-btn cancel" href="admin_hoan_tien.php?don=<?= $bid ?>" title="<?= $status === 'Đã hủy' ? 'Hoàn tiền cho đơn đã hủy' : 'Hủy đơn và hoàn tiền' ?>" aria-label="<?= $status === 'Đã hủy' ? 'Hoàn tiền' : 'Hủy đơn và hoàn tiền' ?> đơn #<?= $bid ?>"><i class="bi bi-arrow-counterclockwise"></i></a>
                                <?php endif; ?>
                                <?php if (!$is_paid && ($status === 'Chờ thanh toán' || $status === 'Chờ xác nhận' || $status === 'Đã duyệt')): ?>
                                    <form method="post" action="<?= bk_e($action_url) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= bk_e($csrf) ?>">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" class="adm-icon-btn cancel" title="Hủy đơn" aria-label="Hủy đơn #<?= $bid ?>"
                                                data-adm-confirm="<?= $is_paid ? 'Đơn này đã thanh toán, việc hủy không tự hoàn tiền. Vẫn hủy đơn' : 'Hủy đơn đặt tour' ?>" data-adm-name="<?= bk_e($name_label) ?>"
                                                data-adm-title="Hủy đơn" data-adm-ok="Hủy đơn"><i class="bi bi-x-circle"></i></button>
                                    </form>
                                <?php endif; ?>
                                <a class="adm-icon-btn more" href="export_pdf.php?id=<?= $bid ?>" target="_blank" rel="noopener" title="In vé / Hóa đơn PDF" aria-label="In hóa đơn PDF đơn #<?= $bid ?>"><i class="bi bi-file-earmark-pdf"></i></a>
                                <button type="button" class="adm-icon-btn view view-detail" title="Xem chi tiết" aria-label="Xem chi tiết đơn #<?= $bid ?>"
                                        data-detail="<?= bk_e(json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"><i class="bi bi-eye"></i></button>
                                <?php if ($can_delete): ?>
                                    <form method="post" action="<?= bk_e($action_url) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= bk_e($csrf) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa đơn #<?= $bid ?>"
                                                data-adm-confirm="Xóa vĩnh viễn đơn đã hủy" data-adm-name="<?= bk_e($name_label) ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">
                        <div class="adm-empty">
                            <i class="bi bi-inbox"></i>
                            <strong><?= $has_filter ? 'Không có đơn nào khớp bộ lọc' : 'Chưa có đơn đặt tour' ?></strong>
                            <?= $has_filter ? 'Thử đổi từ khóa hoặc bấm "Xóa lọc" để xem tất cả.' : 'Đơn khách đặt sẽ xuất hiện tại đây.' ?>
                        </div>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="adm-table-foot">
            <span>
                <?php if ($total_records > 0): ?>
                    Hiển thị <?= $offset + 1 ?>–<?= $offset + count($rows) ?> / tổng <?= $total_records ?> đơn
                <?php else: ?>
                    Tổng 0 đơn
                <?php endif; ?>
                &middot; Chỉ đơn đã hủy, chưa thanh toán và chưa có giao dịch mới được xóa.
            </span>
            <?= adm_pagination($page, $total_pages, $filter_params) ?>
        </div>
    </div>
</main>

<div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="dtTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="dtTitle">Chi tiết đơn</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4" id="dtBody"></div>
            <div class="modal-footer">
                <a id="dtPay" href="#" class="adm-btn adm-btn-ghost"><i class="bi bi-wallet2"></i> Xem giao dịch</a>
                <a id="dtPdf" href="#" target="_blank" rel="noopener" class="adm-btn adm-btn-ghost"><i class="bi bi-file-earmark-pdf"></i> In vé / Hóa đơn PDF</a>
                <button type="button" class="adm-btn adm-btn-primary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var modalEl = document.getElementById('modalDetail');
    var body = document.getElementById('dtBody');
    var modal = null;

    function section(title) {
        var h = document.createElement('div');
        h.className = 'bk-section';
        h.textContent = title;
        body.appendChild(h);
        var dl = document.createElement('dl');
        dl.className = 'bk-dl';
        body.appendChild(dl);
        return dl;
    }
    function row(dl, label, value, cls) {
        var dt = document.createElement('dt'); dt.textContent = label;
        var dd = document.createElement('dd'); dd.textContent = (value === '' || value == null) ? '—' : value;
        if (cls) { dd.className = cls; }
        dl.appendChild(dt); dl.appendChild(dd);
    }

    document.querySelectorAll('.view-detail').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d;
            try { d = JSON.parse(btn.getAttribute('data-detail')); } catch (e) { return; }
            document.getElementById('dtTitle').textContent = 'Chi tiết đơn #' + d.id;
            body.textContent = '';
            var a = section('Khách hàng');
            row(a, 'Họ tên', d.name); row(a, 'Số điện thoại', d.phone); row(a, 'Email tài khoản', d.email);
            if (d.contact_email) { row(a, 'Email liên hệ khi đặt', d.contact_email); }
            if (d.address) { row(a, 'Địa chỉ', d.address); }
            if (d.note) { row(a, 'Ghi chú của khách', d.note); }
            var b = section('Tour');
            if (d.code) { row(b, 'Mã đặt chỗ', d.code, 'bk-mono'); }
            row(b, 'Tên tour', d.tour); row(b, 'Điểm đến', d.destination); row(b, 'Nơi khởi hành', d.location); row(b, 'Ngày đi', d.depart);
            row(b, 'Số khách', d.guests);
            if (d.unit_adult) { row(b, 'Đơn giá người lớn', d.unit_adult); }
            if (d.unit_child) { row(b, 'Đơn giá trẻ em', d.unit_child); }
            if (d.list_total) { row(b, 'Giá niêm yết', d.list_total); }
            if (d.discount) { row(b, 'Giảm giá', d.discount); }
            if (d.voucher) { row(b, 'Mã giảm giá', d.voucher); }
            row(b, 'Tổng tiền', d.total, 'text-danger');
            var c = section('Thanh toán');
            row(c, 'Phương thức', d.method); row(c, 'Trạng thái', d.pay_text);
            row(c, 'Số tiền giao dịch', d.pay_amount); row(c, 'Khách báo chuyển khoản lúc', d.reported); row(c, 'Thời điểm thanh toán', d.paid_at);
            row(c, 'Nhân viên xử lý (lúc · tên)', d.handled);
            row(c, 'Ngân hàng', d.bank); row(c, 'Mã đơn thanh toán', d.order_code, 'bk-mono');
            row(c, 'Mã giao dịch', d.transaction, 'bk-mono'); row(c, 'Mã giao dịch nhà cung cấp', d.provider, 'bk-mono');
            if (d.failure) { row(c, 'Lý do thất bại', d.failure, 'text-danger'); }
            var e = section('Đơn đặt');
            row(e, 'Trạng thái đơn', d.status); row(e, 'Ngày đặt', d.booked);
            if (d.hold) { row(e, 'Giữ chỗ đến', d.hold); }
            if (d.cancelled) { row(e, 'Đã hủy lúc', d.cancelled, 'text-danger'); }
            document.getElementById('dtPdf').href = 'export_pdf.php?id=' + encodeURIComponent(d.id);
            document.getElementById('dtPay').href = 'admin_payments.php?booking=' + encodeURIComponent(d.id);
            modal = modal || new bootstrap.Modal(modalEl);
            modal.show();
        });
    });
})();
</script>
</body>
</html>
