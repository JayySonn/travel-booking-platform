<?php

require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Services/VnpayService.php';
require_once VIEW_PATH . '/components/tour_card.php';   // thanh tiến trình đặt tour

$params = $_GET;

if (!vnpay_is_configured()) {
    die('VNPAY chưa được cấu hình.');
}

// Ghi nhận kết quả bằng hàm dùng chung với vnpay_ipn.php: kiểm tra chữ ký, merchant, số tiền; không ghi hai lần.
$kq = vnpay_ghi_nhan_ket_qua($conn, $params);
$loi_he_thong = ($kq['ma'] === '99');
$signature_valid = !in_array($kq['ma'], ['97', '04'], true);
$code = $params['vnp_ResponseCode'] ?? '99';
$txn_ref = $params['vnp_TxnRef'] ?? '';
$vnp_amount = isset($params['vnp_Amount']) ? (float)$params['vnp_Amount'] / 100 : -1;
$vnp_transaction_no = $params['vnp_TransactionNo'] ?? '';
$vnp_bank_code = $params['vnp_BankCode'] ?? '';

// Có giao dịch hợp lệ trong hệ thống (dùng cho nút "Thanh toán lại")
$payment = ($signature_valid && !$loi_he_thong && $kq['ma_don'] > 0) ? ['ma_don' => $kq['ma_don'], 'loai' => $kq['loai']] : null;
$is_success = $payment !== null && $kq['thanh_cong'] && in_array($kq['ma'], ['00', '02'], true);

// Đơn tạm (chưa thanh toán): khách hủy ở trang VNPay (mã 24) hoặc bấm "Không thanh toán nữa" thì hủy yêu cầu giữ chỗ
$la_don_tam = false;
if ($payment) {
    $cf_don = don_cau_hinh($payment['loai']);
    try {
        $st_don = pdo()->prepare("SELECT trang_thai FROM {$cf_don['bang']} WHERE {$cf_don['khoa']} = ?");
        $st_don->execute([(int)$payment['ma_don']]);
        $la_don_tam = ($st_don->fetchColumn() === TT_CHO_THANH_TOAN);
    } catch (Throwable $e) { error_log('[vnpay_return] ' . $e->getMessage()); }
}
$uid_hien_tai = (int)($_SESSION['ma_nguoi_dung'] ?? 0);
$khach_huy = ($signature_valid && !$loi_he_thong && !$is_success && $code === '24');
$khong_tt_nua = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['khong_thanh_toan_nua']) && csrf_ok());
$da_xoa_don_tam = false;
if ($payment && $la_don_tam && $uid_hien_tai > 0 && !$is_success && ($khach_huy || $khong_tt_nua)) {
    $da_xoa_don_tam = don_tam_huy($payment['loai'], (int)$payment['ma_don'], $uid_hien_tai);
}

// Giao diện: Views/payment/vnpay_return.php
require VIEW_PATH . '/payment/vnpay_return.php';
