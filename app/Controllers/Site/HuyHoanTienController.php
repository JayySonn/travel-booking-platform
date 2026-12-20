<?php
/**
 * huy_hoan_tien.php — Khách gửi yêu cầu HỦY đơn đã thanh toán (tour, khách sạn, vé máy bay) và xem số tiền được hoàn theo chính sách.
 * Địa chỉ: huy_hoan_tien.php?don=<mã đơn>&loai=tour|phong|ve (mặc định tour).
 * Gửi yêu cầu KHÔNG hủy đơn ngay: quản trị duyệt ở admin_hoan_tien.php, hoàn tiền rồi hệ thống gửi email cho khách.
 * Logic nằm ở app/Services/RefundService.php (yeu_cau_huy_gui). Chỉ chủ đơn mới xem/gửi được.
 */
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';
$loai = hoan_tien_loai_hop_le($_GET['loai'] ?? $_POST['loai'] ?? 'tour');
$cfg = hoan_tien_loai($loai);
$ma_don = (int)($_GET['don'] ?? $_POST['don'] ?? 0);
yeu_cau_dang_nhap('huy_hoan_tien.php' . ($ma_don > 0 ? '?don=' . $ma_don . '&loai=' . $loai : ''));
$uid = (int)$_SESSION['ma_nguoi_dung'];

$don = $ma_don > 0 ? hoan_tien_don($loai, $ma_don) : null;
if (!$don || (int)$don['ma_nguoi_dung'] !== $uid) {
    header('Location: my_bookings.php?msg=khong_thay');
    exit();
}
$url_don = $loai === 'tour' ? 'my_bookings.php?don=' . $ma_don : 'my_bookings.php';

$yc = yeu_cau_huy_cua_don($loai, $ma_don);
$du_kien = hoan_tien_du_kien($loai, $ma_don, $don['ngay_di'], (float)$don['tong_tien']);
$gui_duoc = yeu_cau_huy_gui_duoc($loai, $don, $yc);
$la_vnpay = ($don['phuong_thuc_thanh_toan'] === 'VNPay');
$loi = '';
$ly_do = '';
$ten_chu_tk = '';
$so_tk = '';
$ten_ngan_hang = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ly_do = trim((string)($_POST['ly_do'] ?? ''));
    $ten_chu_tk = trim((string)($_POST['ten_chu_tk_hoan'] ?? ''));
    $so_tk = preg_replace('/\s+/', '', trim((string)($_POST['so_tk_hoan'] ?? '')));
    $ten_ngan_hang = trim((string)($_POST['ten_ngan_hang_hoan'] ?? ''));
    if (!csrf_ok()) {
        $loi = MSG_CSRF_ERROR;
    } elseif (rate_blocked_seconds('huy_hoan_tien', 'u:' . $uid, 5, 600) > 0) {
        $loi = 'Bạn thao tác quá nhiều lần. Vui lòng thử lại sau ít phút.';
    } elseif (mb_strlen($ly_do, 'UTF-8') < 5) {
        $loi = 'Vui lòng cho chúng tôi biết lý do hủy (ít nhất 5 ký tự).';
    } elseif (empty($_POST['dong_y'])) {
        $loi = 'Vui lòng tick xác nhận bạn đã đọc số tiền hoàn theo chính sách.';
    } elseif (!$la_vnpay && mb_strlen($ten_chu_tk, 'UTF-8') < 2) {
        $loi = 'Vui lòng nhập tên chủ tài khoản nhận hoàn tiền.';
    } elseif (!$la_vnpay && !preg_match('/^\d{6,50}$/', $so_tk)) {
        $loi = 'Số tài khoản nhận hoàn tiền phải gồm 6–50 chữ số.';
    } elseif (!$la_vnpay && mb_strlen($ten_ngan_hang, 'UTF-8') < 2) {
        $loi = 'Vui lòng nhập tên ngân hàng nhận hoàn tiền.';
    } else {
        rate_hit('huy_hoan_tien', 'u:' . $uid);
        $kq = yeu_cau_huy_gui($ma_don, $uid, $ly_do, $loai, $la_vnpay ? '' : $ten_chu_tk, $la_vnpay ? '' : $so_tk, $la_vnpay ? '' : $ten_ngan_hang);
        if ($kq['ma'] === 'ok') {
            $_SESSION['booking_notice'] = 'Đã gửi yêu cầu hủy ' . $cfg['nhan'] . ' #' . $ma_don . '. Nhân viên sẽ phản hồi trong 1–2 ngày làm việc và thông báo qua email.';
            header('Location: my_bookings.php?msg=booked' . ($loai === 'tour' ? '&don=' . $ma_don : ''));
            exit();
        }
        $loi = [
            'da_co' => 'Đơn này đã có yêu cầu hủy đang được xử lý.',
            'da_huy' => 'Đơn này đã được hủy trước đó.',
            'chua_thanh_toan' => 'Chỉ đơn đã thanh toán mới gửi được yêu cầu hủy và hoàn tiền tại đây.',
            'qua_han' => 'Dịch vụ đã đến ngày sử dụng nên không thể hủy.',
            'khong_thay' => 'Không tìm thấy đơn này trong tài khoản của bạn.',
        ][$kq['ma']] ?? MSG_SYSTEM_ERROR;
        // Đọc lại để trang phản ánh đúng trạng thái mới
        $yc = yeu_cau_huy_cua_don($loai, $ma_don);
        $gui_duoc = false;
    }
}

$tien = fn($v) => number_format((float)$v, 0, ',', '.') . ' ₫';
$ngay_di = !empty($don['ngay_di']) ? date('d/m/Y', strtotime((string)$don['ngay_di'])) : '';
$hotline = trim((string)(cai_dat_lay('hotline_trong_nuoc') ?: cai_dat_lay('so_dien_thoai')));
$tieu_de_trang = 'Hủy ' . $cfg['nhan'] . ' & hoàn tiền';

// Giao diện: Views/site/huy_hoan_tien.php
require VIEW_PATH . '/site/huy_hoan_tien.php';
