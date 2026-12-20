<?php
/**
 * edit_booking.php — Khách chỉnh sửa đơn đặt tour (chỉ khi còn "Chờ xác nhận" và chưa thanh toán).
 * Bảo vệ: đăng nhập + đúng chủ đơn, CSRF, Validator, PDO prepared statement,
 * transaction + SELECT ... FOR UPDATE trên dòng tour để chống đặt vượt chỗ khi nhiều người sửa/đặt cùng lúc.
 */
include APP_PATH . '/bootstrap.php';
nha_cho_het_han();

require_user();

$user_id = (int)$_SESSION['ma_nguoi_dung'];
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id <= 0) {
    header("Location: my_bookings.php");
    exit();
}

$errors = [];
$form_error = '';

try {
    $pdo = pdo();

    // 1. Kiểm tra quyền sở hữu đơn & trạng thái: chỉ sửa đơn 'Chờ xác nhận'
    $data = don_tour_cua_khach_de_sua($pdo, $booking_id, $user_id);
} catch (Throwable $ex) {
    error_log('[edit_booking] ' . $ex->getMessage());
    header("Location: my_bookings.php?msg=booking_error");
    exit();
}

if (!$data) {
    header("Location: my_bookings.php?msg=booking_locked");
    exit();
}
if (in_array($data['trang_thai_thanh_toan'], ['Đã thanh toán', TT_TT_CHO_XAC_NHAN], true)) {
    header("Location: my_bookings.php?msg=booking_paid");
    exit();
}

$limit = (int)($data['so_cho_toi_da'] > 0 ? $data['so_cho_toi_da'] : 10);
$tour_id = (int)$data['ma_tour'];

// Giá trị hiển thị trong form (mặc định lấy từ đơn hiện tại)
$view = [
    'customer_name'  => (string)$data['ten_khach_hang'],
    'customer_phone' => (string)$data['so_dien_thoai'],
    'departure_date' => (string)$data['ngay_khoi_hanh'],
    'adults'         => (string)max(1, (int)$data['so_nguoi_lon']),
    'children'       => (string)(int)$data['so_tre_em'],
    'infants'        => (string)(int)$data['so_em_be'],
];

// 2. Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnUpdate'])) {
    foreach ($view as $k => $_) {
        if (isset($_POST[$k]) && is_string($_POST[$k])) { $view[$k] = trim($_POST[$k]); }
    }

    if (!csrf_ok()) {
        $form_error = MSG_CSRF_ERROR;
    } else {
        $v = new Validator($_POST);
        $v->name('customer_name', 'Họ tên');
        $v->phone('customer_phone', 'Số điện thoại');
        $v->date('departure_date', 'Ngày khởi hành', 'today');
        $v->intRange('adults', 'Số người lớn', 1, $limit);
        $v->intRange('children', 'Số trẻ em', 0, $limit);
        $v->intRange('infants', 'Số em bé', 0, $limit);
        if (!$v->fails()) {
            if ((int)$v->value('adults') + (int)$v->value('children') > $limit) { $v->addError('adults', 'Tổng người lớn và trẻ em tối đa ' . $limit . ' khách.'); }
            elseif ((int)$v->value('infants') > (int)$v->value('adults')) { $v->addError('infants', 'Mỗi em bé cần đi cùng ít nhất một người lớn.'); }
        }
        $errors = $v->errors();

        if (!$v->fails()) {
            try {
                $pdo->beginTransaction();

                // Khóa dòng tour: mọi lần đặt/sửa/hủy đồng thời của cùng tour phải xếp hàng
                tour_khoa_dong($pdo, $tour_id);

                // Khóa và đọc lại đơn để chắc chắn vẫn còn sửa được
                $cur = don_tour_khoa_dong_cua_khach($pdo, $booking_id, $user_id);
                if (!$cur || $cur['trang_thai'] !== 'Chờ xác nhận' || in_array($cur['trang_thai_thanh_toan'], ['Đã thanh toán', TT_TT_CHO_XAC_NHAN], true) || (int)$cur['da_nha_cho'] === 1) {
                    $pdo->rollBack();
                    header("Location: my_bookings.php?msg=booking_locked");
                    exit();
                }

                $sl_nl = (int)$v->value('adults'); $sl_te = (int)$v->value('children'); $sl_eb = (int)$v->value('infants');
                $qty = $sl_nl + $sl_te;                      // số CHỖ chiếm (em bé không chiếm chỗ)
                $ngay_moi = $v->value('departure_date');
                $cho_cu = (int)$cur['so_nguoi_lon'] + (int)$cur['so_tre_em'];
                if ($cho_cu <= 0) { $cho_cu = (int)$cur['so_nguoi']; }

                // Lịch khởi hành của ngày (mới) — SELECT ... FOR UPDATE
                $lich = lich_khoa($pdo, $tour_id, $ngay_moi, $limit);
                $loi_lich = $lich ? lich_chinh_thuc_loi($pdo, $tour_id, $ngay_moi) : null;   // tour có lịch chính thức: chỉ đổi sang ngày trong lịch
                if (!$lich) {
                    $pdo->rollBack();
                    $errors['departure_date'] = 'Ngày khởi hành này không còn nhận đặt.';
                } elseif ($loi_lich !== null) {
                    $pdo->rollBack();
                    $errors['departure_date'] = $loi_lich;
                } else {
                    $cung_lich = ((int)$lich['ma_lich_khoi_hanh'] === (int)$cur['ma_lich_khoi_hanh']);
                    $can_them = $cung_lich ? ($qty - $cho_cu) : $qty;        // số chỗ cần lấy thêm ở lịch này
                    $con_lai = (int)$lich['so_cho'] - (int)$lich['da_dat'];
                    if ($can_them > $con_lai) {
                        $pdo->rollBack();
                        $errors['adults'] = 'Tour chỉ còn trống tối đa ' . ($cung_lich ? $con_lai + $cho_cu : $con_lai) . ' chỗ. Không thể đổi thành ' . $qty . ' người.';
                    } else {
                        if (!$cung_lich && !empty($cur['ma_lich_khoi_hanh'])) {
                            // Đổi ngày: trả chỗ ở lịch cũ
                            lich_khoi_hanh_khoa_dong($pdo, $cur['ma_lich_khoi_hanh']);
                            lich_khoi_hanh_tra_cho($pdo, $cur['ma_lich_khoi_hanh'], $cho_cu);
                        }
                        lich_khoi_hanh_cong_cho($pdo, $lich['ma_lich_khoi_hanh'], $can_them);

                        // Giá lấy từ DB (đơn giá từng nhóm đã chốt lúc đặt; đơn cũ thiếu thì dùng giá tour), không tin dữ liệu gửi lên
                        $gia_nl = (float)($cur['don_gia_nguoi_lon'] ?: $data['gia']);
                        $gia_te = ($cur['don_gia_tre_em'] !== null && $cur['don_gia_tre_em'] !== '') ? (float)$cur['don_gia_tre_em'] : round($gia_nl * (int)$data['phan_tram_gia_tre_em'] / 100);
                        $gia_eb = (float)($cur['don_gia_em_be'] ?? 0);
                        $tong_goc = (int)round($gia_nl * $sl_nl + $gia_te * $sl_te + $gia_eb * $sl_eb);   // theo đơn giá đã chốt (đã gồm giá giờ chót nếu có)
                        // Giảm giá: voucher giữ nguyên số tiền (không vượt tổng); phần giảm do giờ chót tăng/giảm theo số chỗ
                        $giam_vc = min((int)$cur['giam_voucher'], $tong_goc);
                        $giam_gc_cu = max(0, (int)$cur['muc_giam_gia'] - (int)$cur['giam_voucher']);
                        $giam_gc_moi = $cho_cu > 0 ? (int)round($giam_gc_cu * $qty / $cho_cu) : 0;
                        $tong = max(0, $tong_goc - $giam_vc);
                        $tong_goc_chua_giam = $tong_goc + $giam_gc_moi;

                        don_tour_cap_nhat_khach_sua($pdo, [$v->value('customer_name'), $v->value('customer_phone'), $ngay_moi, $sl_nl + $sl_te + $sl_eb, $sl_nl, $sl_te, $sl_eb,
                                      $tong, $tong_goc_chua_giam, $giam_gc_moi + $giam_vc, $giam_vc, $tong, $lich['ma_lich_khoi_hanh'], $booking_id, $user_id]);

                        // Hủy giao dịch đang chờ cũ vì số tiền có thể đã thay đổi
                        thanh_toan_huy_cho_theo_don($pdo, $booking_id);

                        $pdo->commit();
                        header("Location: my_bookings.php?msg=updated");
                        exit();
                    }
                }
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('[edit_booking] ' . $ex->getMessage());
                $form_error = MSG_SYSTEM_ERROR;
            }
        }
    }
}

// Giao diện: Views/site/edit_booking.php
require VIEW_PATH . '/site/edit_booking.php';
