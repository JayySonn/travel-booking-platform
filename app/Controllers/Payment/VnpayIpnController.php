<?php

include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Services/VnpayService.php';

header('Content-Type: application/json; charset=utf-8');

function ipn_response(string $code, string $message): void
{
    echo json_encode([
        'RspCode' => $code,
        'noi_dung' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if (!vnpay_is_configured()) {
    ipn_response('99', 'VNPAY chưa được cấu hình');
}

/*
 * Toàn bộ kiểm tra (chữ ký, merchant, số tiền) và ghi nhận nằm trong vnpay_ghi_nhan_ket_qua() (app/Services/VnpayService.php),
 * dùng chung với vnpay_return.php. Giao dịch đã Paid thì trả mã 02 và không ghi lần hai, nên IPN gửi lặp không cộng tiền nhiều lần.
 * Với giao dịch thất bại, VNPay vẫn cần mã 00 để biết máy chủ đã nhận thông báo.
 */
$kq = vnpay_ghi_nhan_ket_qua($conn, $_GET);
ipn_response($kq['ma'], $kq['msg']);
