<?php

require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';   // thanh tiến trình đặt tour

if (!isset($_SESSION['ma_nguoi_dung'])) {
    header('Location: ' . url_dang_nhap('my_bookings.php'));
    exit();
}

$user_id = (int) $_SESSION['ma_nguoi_dung'];
$booking_id = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;

if ($booking_id <= 0) {
    die("Mã đơn hàng không hợp lệ.");
}

/*
|--------------------------------------------------------------------------
| 1. LẤY THÔNG TIN ĐƠN HÀNG
|--------------------------------------------------------------------------
*/

// Loại đơn: tour (mặc định), phong (khách sạn), ve (vé máy bay) - cùng thanh toán qua bảng thanh_toan
$loai = (isset($_GET['loai']) && is_string($_GET['loai']) && don_cau_hinh($_GET['loai'])) ? $_GET['loai'] : 'tour';
$booking = don_tai($loai, $booking_id, $user_id);
$cot_tt = $booking['cot_tt'] ?? 'ma_don';

if (!$booking) {
    die("Không tìm thấy đơn hàng.");
}

/*
|--------------------------------------------------------------------------
| 2. CHỈ CHO PHÉP THANH TOÁN CHUYỂN KHOẢN
|--------------------------------------------------------------------------
*/

if (
    $booking['phuong_thuc_thanh_toan'] !== 'Chuyển khoản'
    && $booking['phuong_thuc_thanh_toan'] !== 'BANK_TRANSFER'
) {
    die("Đơn hàng này không sử dụng thanh toán chuyển khoản.");
}

/*
|--------------------------------------------------------------------------
| 3. KHÔNG CHO THANH TOÁN ĐƠN ĐÃ HỦY
|--------------------------------------------------------------------------
*/

// Đã quá hạn giữ chỗ mà chưa được dọn: dọn ngay (hủy + trả chỗ) rồi đọc lại đơn
$giay_giu_cho = giu_cho_giay_con($loai, $booking_id);
if ($booking['trang_thai'] !== 'Đã hủy' && $booking['trang_thai_thanh_toan'] !== 'Đã thanh toán' && $giay_giu_cho !== null && $giay_giu_cho <= 0) {
    nha_cho_het_han();
    $booking = don_tai($loai, $booking_id, $user_id) ?: $booking;
}
if ($booking['trang_thai'] === 'Đã hủy') {
    $thoat = $loai === 'tour' ? 'detail.php?id=' . (int)$booking['ma_tour'] : ($loai === 'phong' ? 'hotels.php' : 'flights.php');
    http_response_code(410);
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Hết hạn giữ chỗ - Miền Tây Travel</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
       . '<body style="background:#f4f7f9"><div class="container" style="max-width:560px;margin:80px auto"><div class="bg-white rounded-4 shadow-sm p-4 text-center">'
       . '<h4 class="fw-bold" style="color:#DC2626">Yêu cầu giữ chỗ không còn hiệu lực</h4>'
       . '<p class="text-muted mt-3">Đơn này đã hết hạn giữ chỗ hoặc đã bị hủy, chỗ đã được trả lại nên không thể thanh toán nữa. Nếu bạn vẫn muốn đi, vui lòng đặt lại.</p>'
       . '<a class="btn btn-primary rounded-pill px-4" href="' . htmlspecialchars($thoat) . '">Đặt lại</a> '
       . '<a class="btn btn-outline-secondary rounded-pill px-4" href="my_bookings.php">Đơn của tôi</a>'
       . '</div></div></body></html>';
    exit();
}

if ($booking['trang_thai_thanh_toan'] === 'Đã thanh toán') {
    header('Location: my_bookings.php');
    exit();
}

/*
|--------------------------------------------------------------------------
| 4. LẤY TÀI KHOẢN NGÂN HÀNG
|--------------------------------------------------------------------------
*/

$sql_account = "
    SELECT
        pa.ma_tai_khoan_thanh_toan,
        pa.ten_chu_tai_khoan,
        pa.so_tai_khoan,
        pa.ten_ngan_hang,
        pa.ma_ngan_hang
    FROM tai_khoan_thanh_toan pa
    INNER JOIN phuong_thuc_thanh_toan pm
        ON pa.ma_phuong_thuc_thanh_toan = pm.ma_phuong_thuc_thanh_toan
    WHERE pm.ma_so = 'BANK_TRANSFER'
      AND pm.trang_thai = 1
      AND pa.trang_thai = 1
      AND pa.mac_dinh = 1
    LIMIT 1
";

$result_account = mysqli_query($conn, $sql_account);

if (!$result_account) {
    die("Không thể lấy thông tin tài khoản thanh toán.");
}

$account = mysqli_fetch_assoc($result_account);

if (!$account) {
    die("Chưa cấu hình tài khoản ngân hàng nhận tiền.");
}

/*
|--------------------------------------------------------------------------
| 5. LẤY SỐ TIỀN
|--------------------------------------------------------------------------
*/

$amount = (float) $booking['tong_tien'];

if ($amount <= 0) {
    die("Số tiền thanh toán không hợp lệ.");
}

/*
|--------------------------------------------------------------------------
| 6. TÌM PAYMENT PENDING ĐÃ TẠO
|--------------------------------------------------------------------------
*/

// Lấy PaymentMethodID theo Code thay vì hard-code ID = 2 (ID có thể khác trên môi trường khác)
$res_pm = mysqli_query(
    $conn,
    "SELECT ma_phuong_thuc_thanh_toan FROM phuong_thuc_thanh_toan WHERE ma_so = 'BANK_TRANSFER' AND trang_thai = 1 LIMIT 1"
);
$row_pm = $res_pm ? mysqli_fetch_assoc($res_pm) : null;

if (!$row_pm) {
    die("Phương thức chuyển khoản chưa được kích hoạt.");
}

$payment_method_id = (int) $row_pm['ma_phuong_thuc_thanh_toan'];

// Chỉ dùng lại giao dịch Pending khi SỐ TIỀN vẫn khớp tổng tiền đơn hiện tại
// (tránh hiển thị QR cũ sai số tiền sau khi đơn bị cộng dồn/thay đổi).
$sql_existing = "
    SELECT
        ma_thanh_toan,
        ma_don_hang,
        so_tien,
        trang_thai,
        noi_dung_qr
    FROM thanh_toan
    WHERE $cot_tt = ?
      AND ma_phuong_thuc_thanh_toan = ?
      AND trang_thai = 'Pending'
      AND so_tien = ?
    ORDER BY ma_thanh_toan DESC
    LIMIT 1
";

$stmt_existing = mysqli_prepare($conn, $sql_existing);

if (!$stmt_existing) {
    die("Không thể kiểm tra giao dịch.");
}

mysqli_stmt_bind_param(
    $stmt_existing,
    "iid",
    $booking_id,
    $payment_method_id,
    $amount
);

mysqli_stmt_execute($stmt_existing);

$result_existing = mysqli_stmt_get_result($stmt_existing);
$existing_payment = mysqli_fetch_assoc($result_existing);

mysqli_stmt_close($stmt_existing);

/*
|--------------------------------------------------------------------------
| 7. NẾU ĐÃ CÓ PAYMENT THÌ DÙNG LẠI
|--------------------------------------------------------------------------
*/

if ($existing_payment) {

    $payment_id = (int) $existing_payment['ma_thanh_toan'];
    $order_code = $existing_payment['ma_don_hang'];
    $qr_url = $existing_payment['noi_dung_qr'];

} else {

    /*
    |--------------------------------------------------------------------------
    | 8. TẠO MÃ ĐƠN
    |--------------------------------------------------------------------------
    */

    $order_code =
        'MT'
        . date('YmdHis')
        . str_pad(
            (string)$booking_id,
            6,
            '0',
            STR_PAD_LEFT
        );

    /*
    |--------------------------------------------------------------------------
    | 9. TẠO QR VIETQR
    |--------------------------------------------------------------------------
    */

    $qr_url =
        "https://img.vietqr.io/image/"
        . urlencode($account['ma_ngan_hang'])
        . "-"
        . urlencode($account['so_tai_khoan'])
        . "-compact2.png"
        . "?amount="
        . (int)$amount
        . "&addInfo="
        . urlencode($order_code)
        . "&accountName="
        . urlencode($account['ten_chu_tai_khoan']);

    /*
    |--------------------------------------------------------------------------
    | 10. LƯU GIAO DỊCH
    |--------------------------------------------------------------------------
    */

    // Hủy các giao dịch Pending cũ (sai số tiền) của đơn này để không còn nhiều QR chờ cùng lúc
    $stmt_stale = mysqli_prepare(
        $conn,
        "UPDATE thanh_toan SET trang_thai = 'Cancelled', ngay_cap_nhat = NOW()
         WHERE $cot_tt = ? AND ma_phuong_thuc_thanh_toan = ? AND trang_thai = 'Pending'"
    );
    if ($stmt_stale) {
        mysqli_stmt_bind_param($stmt_stale, "ii", $booking_id, $payment_method_id);
        mysqli_stmt_execute($stmt_stale);
        mysqli_stmt_close($stmt_stale);
    }

    $sql_payment = "
        INSERT INTO thanh_toan
        (
            $cot_tt,
            ma_phuong_thuc_thanh_toan,
            ma_tai_khoan_thanh_toan,
            ma_don_hang,
            so_tien,
            trang_thai,
            noi_dung_qr,
            ngay_tao,
            ngay_cap_nhat
        )
        VALUES
        (?, ?, ?, ?, ?, 'Pending', ?, NOW(), NOW())
    ";

    $stmt_payment = mysqli_prepare($conn, $sql_payment);

    if (!$stmt_payment) {
        die("Không thể tạo giao dịch thanh toán.");
    }

    $payment_account_id = (int)$account['ma_tai_khoan_thanh_toan'];

    mysqli_stmt_bind_param(
        $stmt_payment,
        "iiisds",
        $booking_id,
        $payment_method_id,
        $payment_account_id,
        $order_code,
        $amount,
        $qr_url
    );

    if (!mysqli_stmt_execute($stmt_payment)) {
        mysqli_stmt_close($stmt_payment);
        die("Không thể lưu giao dịch thanh toán.");
    }

    $payment_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt_payment);
}

// Khách bấm "Tôi đã chuyển khoản": đơn chuyển sang "Chờ xác nhận thanh toán" (KHÔNG tự thành Đã thanh toán; chỉ quản trị xác nhận sau khi
// đối chiếu tiền về tài khoản). Kiểm tra điều kiện (đúng chủ đơn, còn hạn, chưa báo lần nào) và cập nhật nằm trong transaction ở backend.
$sau_khi_bao = $loai === 'tour'
    ? 'detail.php?id=' . (int)$booking['ma_tour'] . '&buoc=4&don=' . (int)$booking_id
    : 'my_bookings.php?msg=booked';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['da_chuyen_khoan'])) {
    $ket_qua_bao = csrf_ok() ? khach_bao_chuyen_khoan($loai, $booking_id, $user_id, (string)($_POST['chung_minh'] ?? '')) : 'khong_hop_le';
    // ok: sang trang đơn; da_bao (bấm lặp) / het_han / khong_hop_le: quay lại trang này để hiển thị đúng trạng thái hiện tại
    header('Location: ' . ($ket_qua_bao === 'ok' ? $sau_khi_bao : 'payment_create.php?booking_id=' . $booking_id . ($loai === 'tour' ? '' : '&loai=' . $loai)));
    exit();
}
// Khách không thanh toán nữa: hủy yêu cầu giữ chỗ (đơn giữ lại làm lịch sử ở mục Đã hủy)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['huy_thanh_toan'])) {
    if (csrf_ok()) { don_tam_huy($loai, $booking_id, $user_id); }
    header('Location: ' . ($loai === 'tour' ? 'detail.php?id=' . (int)$booking['ma_tour'] : ($loai === 'phong' ? 'hotels.php' : 'flights.php')));
    exit();
}
$booking = don_tai($loai, $booking_id, $user_id) ?: $booking;   // đọc lại: trạng thái thanh toán có thể vừa đổi
$cho_xac_nhan = ($booking['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN);
$da_bao_luc = $cho_xac_nhan ? (khach_bao_chuyen_luc($loai, $booking_id) ?? date('Y-m-d H:i:s')) : null;
// Lần chuyển khoản trước bị quản trị từ chối: hiện lý do để khách chuyển lại
$ly_do_tu_choi = null;
if ($booking['trang_thai_thanh_toan'] === TT_TT_KHONG_HOP_LE) {
    $st_tc = pdo()->prepare("SELECT ly_do_loi FROM thanh_toan WHERE $cot_tt = ? AND trang_thai = 'Failed' AND ma_quan_tri_xu_ly IS NOT NULL ORDER BY ma_thanh_toan DESC LIMIT 1");
    $st_tc->execute([$booking_id]);
    $ly_do_tu_choi = (string)($st_tc->fetchColumn() ?: 'Quản trị chưa nhận được khoản chuyển khoản.');
}
$giay_giu_cho = giu_cho_giay_con($loai, $booking_id);   // số giây còn lại tính ở CSDL (đếm ngược ở giu-cho.js)
$han_moi = pdo()->prepare('SELECT han_giu_cho FROM ' . don_cau_hinh($loai)['bang'] . ' WHERE ' . don_cau_hinh($loai)['khoa'] . ' = ?');
$han_moi->execute([$booking_id]);
$han_giu_cho_hien = ($v = $han_moi->fetchColumn()) ? date('H:i d/m/Y', strtotime((string)$v)) : '';

// Giao diện: Views/payment/payment_create.php
require VIEW_PATH . '/payment/payment_create.php';
