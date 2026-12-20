<?php

require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Services/VnpayService.php';

if (!isset($_SESSION['ma_nguoi_dung'])) {
    header('Location: ' . url_dang_nhap('my_bookings.php'));
    exit();
}

if (!vnpay_is_configured()) {
    die('VNPAY chưa được cấu hình. Hãy điền VNPAY_TMN_CODE và VNPAY_HASH_SECRET trong app/Services/VnpayService.php.');
}

$user_id = (int) $_SESSION['ma_nguoi_dung'];
$booking_id = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;
// Loại đơn: tour (mặc định), phong (khách sạn), ve (vé máy bay). Cả ba cùng thanh toán qua bảng thanh_toan.
$loai = (isset($_GET['loai']) && is_string($_GET['loai']) && don_cau_hinh($_GET['loai'])) ? $_GET['loai'] : 'tour';

if ($booking_id <= 0) {
    die('Mã đơn hàng không hợp lệ.');
}

/* 1. Lấy đơn đúng user */
$booking = don_tai($loai, $booking_id, $user_id);

if (!$booking) {
    die('Không tìm thấy đơn hàng.');
}

if ($booking['phuong_thuc_thanh_toan'] !== 'VNPay') {
    die('Đơn hàng này không sử dụng VNPAY.');
}

// Đã quá hạn giữ chỗ mà chưa được dọn: dọn ngay để không mở cổng thanh toán cho đơn hết hạn
$giay_giu_cho = giu_cho_giay_con($loai, $booking_id);
if ($booking['trang_thai'] !== 'Đã hủy' && $booking['trang_thai_thanh_toan'] !== 'Đã thanh toán' && $giay_giu_cho !== null && $giay_giu_cho <= 0) {
    nha_cho_het_han();
    $booking = don_tai($loai, $booking_id, $user_id) ?: $booking;
}

if ($booking['trang_thai'] === 'Đã hủy') {
    die('Yêu cầu giữ chỗ đã hết hạn hoặc đã bị hủy nên không thể thanh toán. Vui lòng đặt lại.');
}

if ($booking['trang_thai_thanh_toan'] === 'Đã thanh toán') {
    header('Location: my_bookings.php');
    exit();
}

/* 2. Lấy PaymentMethodID bằng Code để không hard-code ID */
$sql_method = "
    SELECT ma_phuong_thuc_thanh_toan
    FROM phuong_thuc_thanh_toan
    WHERE ma_so = 'VNPAY'
      AND trang_thai = 1
    LIMIT 1
";

$result_method = mysqli_query($conn, $sql_method);
$method = mysqli_fetch_assoc($result_method);

if (!$method) {
    die('Phương thức VNPAY chưa được kích hoạt.');
}

$payment_method_id = (int)$method['ma_phuong_thuc_thanh_toan'];
$amount = (float)$booking['tong_tien'];

if ($amount <= 0) {
    die('Số tiền thanh toán không hợp lệ.');
}

// Cột liên kết trong thanh_toan tương ứng với loại đơn (tên lấy từ danh sách cố định)
$cot_tt = $booking['cot_tt'];

/* 3. Dùng lại payment Pending nếu còn */
$sql_existing = "
    SELECT ma_thanh_toan, ma_don_hang, so_tien, trang_thai, duong_dan_thanh_toan, het_han_luc
    FROM thanh_toan
    WHERE $cot_tt = ?
      AND ma_phuong_thuc_thanh_toan = ?
      AND trang_thai = 'Pending'
    ORDER BY ma_thanh_toan DESC
    LIMIT 1
";

$stmt_existing = mysqli_prepare($conn, $sql_existing);
mysqli_stmt_bind_param(
    $stmt_existing,
    'ii',
    $booking_id,
    $payment_method_id
);
mysqli_stmt_execute($stmt_existing);
$result_existing = mysqli_stmt_get_result($stmt_existing);
$existing = mysqli_fetch_assoc($result_existing);
mysqli_stmt_close($stmt_existing);

if (
    $existing
    && (float)$existing['so_tien'] === $amount
    && !empty($existing['duong_dan_thanh_toan'])
    && !empty($existing['het_han_luc'])
    && strtotime($existing['het_han_luc']) > time()
) {
    header('Location: ' . $existing['duong_dan_thanh_toan']);
    exit();
}

/* 4. Tạo mã tham chiếu duy nhất */
$order_code = 'MT'
    . date('YmdHis')
    . strtoupper(bin2hex(random_bytes(4)))
    . str_pad((string)$booking_id, 6, '0', STR_PAD_LEFT);

$create_date = date('YmdHis');
$expire_date = date('YmdHis', time() + 15 * 60);

$order_info = 'Thanh toan don ' . ['tour' => 'tour', 'phong' => 'khach san', 've' => 've may bay'][$loai] . ' ' . $order_code;

$vnp_params = [
    'vnp_Version'    => '2.1.0',
    'vnp_Command'    => 'pay',
    'vnp_TmnCode'    => VNPAY_TMN_CODE,
    'vnp_Amount'     => (string)round($amount * 100),
    'vnp_CreateDate' => $create_date,
    'vnp_CurrCode'   => 'VND',
    'vnp_IpAddr'     => vnpay_get_client_ip(),
    'vnp_Locale'     => 'vn',
    'vnp_OrderInfo'  => $order_info,
    'vnp_OrderType'  => 'other',
    'vnp_ReturnUrl'  => VNPAY_RETURN_URL,
    'vnp_TxnRef'     => $order_code,
    'vnp_ExpireDate' => $expire_date,
];

$vnpay_url = vnpay_build_url($vnp_params);

/* 5. Lưu payment Pending */
$sql_payment = "
    INSERT INTO thanh_toan
    (
        $cot_tt,
        ma_phuong_thuc_thanh_toan,
        ma_tai_khoan_thanh_toan,
        ma_don_hang,
        so_tien,
        trang_thai,
        duong_dan_thanh_toan,
        het_han_luc,
        ngay_tao,
        ngay_cap_nhat
    )
    VALUES
    (?, ?, NULL, ?, ?, 'Pending', ?, ?, NOW(), NOW())
";

$stmt_payment = mysqli_prepare($conn, $sql_payment);
if (!$stmt_payment) {
    die('Không thể tạo giao dịch VNPAY.');
}

$het_han_luc = date('Y-m-d H:i:s', time() + 15 * 60);

mysqli_stmt_bind_param(
    $stmt_payment,
    'iisdss',
    $booking_id,
    $payment_method_id,
    $order_code,
    $amount,
    $vnpay_url,
    $het_han_luc
);

if (!mysqli_stmt_execute($stmt_payment)) {
    mysqli_stmt_close($stmt_payment);
    die('Không thể lưu giao dịch VNPAY.');
}

mysqli_stmt_close($stmt_payment);

/* 6. Chuyển sang VNPAY */
header('Location: ' . $vnpay_url);
exit();
