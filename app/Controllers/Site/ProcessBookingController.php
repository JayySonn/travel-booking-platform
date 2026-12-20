<?php
/**
 * process_booking.php — Xử lý đặt tour theo 4 bước (detail.php?id=…&buoc=1..4).
 *
 *  - POST btnBuoc2 (bước 2 "Nhập thông tin"): kiểm tra thông tin liên hệ + số khách + mã giảm giá, lưu vào PHIÊN rồi
 *    chuyển sang bước 3. Chưa ghi đơn, chưa giữ chỗ.
 *  - POST btnBooking (bước 3 "Thanh toán"): đọc lại thông tin trong phiên + phương thức thanh toán khách chọn, KIỂM TRA LẠI
 *    toàn bộ ở máy chủ rồi tạo / cộng dồn đơn trong một transaction, giữ chỗ, và chuyển tới trang thanh toán hoặc bước 4.
 *
 * Bảo vệ (giữ nguyên từ bản trước):
 *  - Chỉ nhận POST, bắt buộc đăng nhập, kiểm tra CSRF.
 *  - Kiểm tra dữ liệu bằng Validator; giá lấy từ DB, không tin dữ liệu từ trình duyệt.
 *  - Transaction + SELECT ... FOR UPDATE trên tour / lịch khởi hành / giờ chót để chống đặt vượt chỗ hoặc vượt suất ưu đãi.
 *  - Lỗi hiển thị ngay trên đúng bước chứa trường bị lỗi, không dùng alert, không lộ lỗi SQL.
 *
 * Nhóm khách: người lớn / trẻ em (2–11 tuổi, giá theo % của tour) / em bé (<2 tuổi). Chỗ chiếm = người lớn + trẻ em;
 * em bé không chiếm chỗ nhưng vẫn được tính vào tổng số khách của đơn.
 */
include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Repositories/TourRepository.php'; // tour_dat_lay() (bootstrap.php không nạp tệp này)
nha_cho_het_han(); // nhả chỗ các đơn thanh toán online quá hạn giữ chỗ

const BOOKING_HOURLY_LIMIT = 10;      // số lần đặt tối đa / giờ / người dùng
const DAT_TOUR_PHIEN_PHUT = 90;       // thông tin đã nhập ở bước 2 được nhớ trong phiên tối đa 90 phút

/*
|--------------------------------------------------------------------------
| 1. Chặn truy cập không đúng + kiểm tra đăng nhập
|--------------------------------------------------------------------------
*/
$la_buoc2 = isset($_POST['btnBuoc2']);
$la_buoc3 = isset($_POST['btnBooking']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!$la_buoc2 && !$la_buoc3)) {
    header("Location: index.php");
    exit();
}

$tour_id = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
if ($tour_id <= 0) {
    header("Location: index.php");
    exit();
}
$ngay_post = (isset($_POST['departure_date']) && is_string($_POST['departure_date'])) ? trim($_POST['departure_date']) : '';

/** Địa chỉ một bước của quy trình đặt tour. */
function dt_url(int $tour, int $buoc, string $ngay = ''): string
{
    return 'detail.php?id=' . $tour . '&buoc=' . $buoc . ($ngay !== '' ? '&ngay=' . rawurlencode($ngay) : '');
}

if (!isset($_SESSION['ma_nguoi_dung'])) {
    $_SESSION['login_notice'] = 'Vui lòng đăng nhập để đặt tour.';
    header('Location: ' . url_dang_nhap(dt_url($tour_id, $la_buoc2 ? 2 : 3, $ngay_post)));
    exit();
}
$user_id = (int)$_SESSION['ma_nguoi_dung'];

/**
 * Lưu lỗi vào phiên rồi đưa khách về đúng bước có trường bị lỗi (ngày -> bước 1; thông tin/số khách/mã giảm giá -> bước 2;
 * còn lại -> bước mặc định của giai đoạn đang xử lý).
 */
function booking_fail(int $tour_id, string $ngay, array $errors, array $old, int $buoc_mac_dinh): void
{
    $buoc = $buoc_mac_dinh;
    if (isset($errors['departure_date'])) {
        $buoc = 1;
    } elseif (array_intersect_key($errors, array_flip(['customer_name', 'customer_email', 'customer_phone', 'customer_address', 'customer_note', 'adults', 'children', 'infants', 'voucher_code']))) {
        $buoc = 2;
    }
    $_SESSION['booking_errors'] = $errors;
    $_SESSION['booking_old'] = $old;
    header('Location: ' . dt_url($tour_id, $buoc, $ngay) . '#bookingForm');
    exit();
}

/** Bộ luật kiểm tra dùng chung cho cả hai giai đoạn (dữ liệu đưa vào là mảng chuỗi). */
function dt_kiem_tra(array $in, bool $kiem_tra_thanh_toan): Validator
{
    $v = new Validator($in);
    $v->name('customer_name', 'Họ tên');
    $v->email('customer_email', 'Email');
    $v->phone('customer_phone', 'Số điện thoại');
    $v->text('customer_address', 'Địa chỉ', 0, 255, false, false);
    $v->text('customer_note', 'Ghi chú', 0, 500, false, true);
    $v->date('departure_date', 'Ngày khởi hành', 'today');
    $v->intRange('adults', 'Số người lớn', 1, 100);
    $v->intRange('children', 'Số trẻ em', 0, 100);
    $v->intRange('infants', 'Số em bé', 0, 100);
    $v->couponCode('voucher_code', 'Mã giảm giá', false);   // không bắt buộc; hạn/lượt dùng được kiểm tra ở bước giao dịch
    if ($kiem_tra_thanh_toan) {
        $v->choice('payment_method', 'Phương thức thanh toán', ['Tiền mặt', 'Chuyển khoản', 'VNPay']);
    }
    if (!$v->fails() && (int)$v->value('infants') > (int)$v->value('adults')) {
        $v->addError('infants', 'Mỗi em bé cần đi cùng ít nhất một người lớn.');
    }
    return $v;
}

/** Chuỗi thô từ $_POST (mảng/null -> ''). */
function dt_post(string $k): string
{
    return (isset($_POST[$k]) && is_string($_POST[$k])) ? trim($_POST[$k]) : '';
}

/*
|--------------------------------------------------------------------------
| 2. Lấy dữ liệu đầu vào: bước 2 từ form; bước 3 từ phiên (đã kiểm tra ở bước 2) + phương thức thanh toán
|--------------------------------------------------------------------------
*/
$buoc_mac_dinh = $la_buoc2 ? 2 : 3;
if ($la_buoc2) {
    $in = [];
    foreach (['customer_name', 'customer_email', 'customer_phone', 'customer_address', 'customer_note', 'departure_date', 'adults', 'children', 'infants', 'voucher_code'] as $k) {
        $in[$k] = dt_post($k);
    }
    $old = $in;
} else {
    $luu = $_SESSION['dat_tour'][$tour_id] ?? null;
    if (!is_array($luu) || (time() - (int)($luu['luc'] ?? 0)) > DAT_TOUR_PHIEN_PHUT * 60) {
        unset($_SESSION['dat_tour'][$tour_id]);
        booking_fail($tour_id, $ngay_post, ['departure_date' => 'Phiên đặt tour đã hết hạn. Vui lòng chọn lại ngày khởi hành và nhập lại thông tin.'], [], 1);
    }
    $in = [
        'customer_name' => (string)$luu['ten'], 'customer_email' => (string)$luu['email'], 'customer_phone' => (string)$luu['sdt'],
        'customer_address' => (string)$luu['dia_chi'], 'customer_note' => (string)$luu['ghi_chu'], 'departure_date' => (string)$luu['ngay'],
        'adults' => (string)(int)$luu['nl'], 'children' => (string)(int)$luu['te'], 'infants' => (string)(int)$luu['eb'],
        'voucher_code' => (string)$luu['voucher'], 'payment_method' => dt_post('payment_method'),
    ];
    $old = $in;
}
$ngay_ui = $in['departure_date'];

if (!csrf_ok()) {
    booking_fail($tour_id, $ngay_ui, ['_form' => MSG_CSRF_ERROR], $old, $buoc_mac_dinh);
}

$v = dt_kiem_tra($in, $la_buoc3);
if ($v->fails()) {
    booking_fail($tour_id, $ngay_ui, $v->errors(), $old, $buoc_mac_dinh);
}

$cust_name = $v->value('customer_name');
$cust_email = $v->value('customer_email');
$cust_phone = $v->value('customer_phone');
$cust_addr = (string)$v->value('customer_address', '');
$cust_note = (string)$v->value('customer_note', '');
$dep_date = $v->value('departure_date');
$nl = (int)$v->value('adults');
$te = (int)$v->value('children');
$eb = (int)$v->value('infants');
$cho = $nl + $te;                 // số chỗ chiếm (em bé không chiếm chỗ)
$tong_khach = $nl + $te + $eb;
$payment_method = $la_buoc3 ? $v->value('payment_method') : '';
$voucher_nhap = (string)($v->value('voucher_code') ?? '');

try {
    $pdo = pdo();

    /*
    |----------------------------------------------------------------------
    | 3. Lấy thông tin tour từ DATABASE (giá không lấy từ frontend)
    |----------------------------------------------------------------------
    */
    $row_tour = tour_dat_lay($pdo, $tour_id);
    if (!$row_tour) {
        header("Location: index.php");
        exit();
    }
    $pct_tre = (int)$row_tour['phan_tram_gia_tre_em'];
    $pct_eb = (int)$row_tour['phan_tram_gia_em_be'];

    // Tour đã có lịch khởi hành CHÍNH THỨC (admin tạo): chỉ nhận đúng các ngày trong lịch
    $loi_lich = lich_chinh_thuc_loi($pdo, $tour_id, $dep_date);
    if ($loi_lich !== null) {
        booking_fail($tour_id, $dep_date, ['departure_date' => $loi_lich], $old, $buoc_mac_dinh);
    }
    $co_lich_chinh_thuc = lich_chinh_thuc_dem($pdo, $tour_id) > 0;

    // Tour chưa có lịch chính thức mà có lịch cố định cũ (d/m/Y): phải đặt đúng ngày đó và chưa quá hạn
    $schedule = trim((string)$row_tour['lich_khoi_hanh_cu']);
    if (!$co_lich_chinh_thuc && preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $schedule)) {
        [$sd, $sm, $sy] = array_map('intval', explode('/', $schedule));
        $fixed = sprintf('%04d-%02d-%02d', $sy, $sm, $sd);
        if ($fixed < date('Y-m-d')) {
            booking_fail($tour_id, $dep_date, ['departure_date' => 'Tour này đã qua ngày khởi hành, không thể đặt thêm.'], $old, $buoc_mac_dinh);
        }
        $dep_date = $fixed;
    }

    $limit = ((int)$row_tour['so_cho_toi_da'] > 0) ? (int)$row_tour['so_cho_toi_da'] : 10;

    /*
    |----------------------------------------------------------------------
    | 3b. BƯỚC 2: kiểm tra nhanh (không khóa) về chỗ trống + mã giảm giá rồi lưu vào phiên, chuyển sang bước 3
    |----------------------------------------------------------------------
    */
    if ($la_buoc2) {
        $lr = lich_tu_sinh_con_lai($pdo, $tour_id, $dep_date);
        if ($lr && $lr['trang_thai'] !== 'hoat_dong') {
            booking_fail($tour_id, $dep_date, ['departure_date' => 'Ngày khởi hành này không còn nhận đặt. Vui lòng chọn ngày khác.'], $old, 2);
        }
        $con_lai_nhanh = $lr ? max(0, (int)$lr['con_lai']) : $limit;
        if ($cho > $con_lai_nhanh) {
            booking_fail($tour_id, $dep_date, ['adults' => $con_lai_nhanh > 0
                ? 'Ngày khởi hành này chỉ còn ' . $con_lai_nhanh . ' chỗ (người lớn + trẻ em), bạn đang chọn ' . $cho . ' chỗ.'
                : 'Ngày khởi hành này đã hết chỗ.'], $old, 2);
        }
        if ($voucher_nhap !== '') {
            $g = gia_ap_dung($pdo, $tour_id, $dep_date);
            $tong_xem = tinh_tien_don((float)($g['gia'] ?? $row_tour['gia']), $pct_tre, $pct_eb, $nl, $te, $eb)['tong'];
            $vk = voucher_kiem_tra($pdo, $voucher_nhap, $user_id, $tong_xem, false);
            if (!$vk['ok']) {
                booking_fail($tour_id, $dep_date, ['voucher_code' => $vk['loi']], $old, 2);
            }
        }
        $_SESSION['dat_tour'][$tour_id] = [
            'ngay' => $dep_date, 'nl' => $nl, 'te' => $te, 'eb' => $eb,
            'ten' => $cust_name, 'email' => $cust_email, 'sdt' => $cust_phone, 'dia_chi' => $cust_addr, 'ghi_chu' => $cust_note,
            'voucher' => $voucher_nhap, 'luc' => time(),
        ];
        unset($_SESSION['booking_errors'], $_SESSION['booking_old']);
        header('Location: ' . dt_url($tour_id, 3, $dep_date));
        exit();
    }

    // Chống spam: tối đa N lượt đặt mỗi giờ cho mỗi tài khoản
    if (rate_count('booking_user', (string)$user_id, 3600) >= BOOKING_HOURLY_LIMIT) {
        booking_fail($tour_id, $dep_date, ['_form' => 'Bạn thao tác quá nhiều lần. Vui lòng thử lại sau ít phút.'], $old, 3);
    }

    /*
    |----------------------------------------------------------------------
    | 4. Chống gửi form liên tiếp (Anti Double-Submit)
    |----------------------------------------------------------------------
    */
    $submit_hash = md5($user_id . '_' . $tour_id . '_' . $nl . '_' . $te . '_' . $eb . '_' . $dep_date . '_' . $payment_method . '_' . $voucher_nhap);
    $now_time = microtime(true);
    if (isset($_SESSION['last_booking_hash']) && $_SESSION['last_booking_hash'] === $submit_hash
        && ($now_time - ($_SESSION['last_booking_time'] ?? 0)) < 2.5) {
        header('Location: my_bookings.php');
        exit();
    }
    $_SESSION['last_booking_hash'] = $submit_hash;
    $_SESSION['last_booking_time'] = $now_time;

    $gia_goc = (float)$row_tour['gia'];
    $online = in_array($payment_method, ['VNPay', 'Chuyển khoản'], true);   // chỉ đơn thanh toán online mới bị giữ chỗ có thời hạn

    // Các cột liên hệ mở rộng chỉ ghi khi CSDL đã chạy migration (email_lien_he, dia_chi_lien_he, ghi_chu_khach)
    $cot_co = don_tour_danh_sach_cot($pdo);
    $lien_he_mo_rong = [];
    foreach (['email_lien_he' => $cust_email, 'dia_chi_lien_he' => ($cust_addr !== '' ? $cust_addr : null), 'ghi_chu_khach' => ($cust_note !== '' ? $cust_note : null)] as $cot => $gia_tri) {
        if (in_array($cot, $cot_co, true)) { $lien_he_mo_rong[$cot] = $gia_tri; }
    }

    /*
    |----------------------------------------------------------------------
    | 5. Transaction. Thứ tự khóa (thống nhất với huy_don()): tour -> lịch khởi hành -> flash sale -> đơn cộng dồn
    |----------------------------------------------------------------------
    */
    $pdo->beginTransaction();

    // Khóa dòng tour (mutex cho mọi thao tác đặt/sửa/hủy của cùng tour)
    tour_khoa_dong($pdo, $tour_id);

    // Lịch khởi hành của ngày đã chọn (SELECT ... FOR UPDATE); chưa có thì tạo với sức chứa mặc định của tour
    $lich = lich_khoa($pdo, $tour_id, $dep_date, $limit);
    if (!$lich) {
        $pdo->rollBack();
        booking_fail($tour_id, $dep_date, ['departure_date' => 'Ngày khởi hành này không còn nhận đặt. Vui lòng chọn ngày khác.'], $old, 3);
    }
    $ma_lich = (int)$lich['ma_lich_khoi_hanh'];
    // Lịch chính thức có thể vừa bị admin hủy/chuyển thành lịch tự sinh trong lúc khách đang đặt
    if ($co_lich_chinh_thuc && (int)$lich['do_quan_tri'] !== 1) {
        $pdo->rollBack();
        booking_fail($tour_id, $dep_date, ['departure_date' => 'Ngày khởi hành này không còn trong lịch. Vui lòng chọn ngày khác.'], $old, 3);
    }
    // Giá theo ngày khởi hành (nếu admin đặt giá riêng cho ngày đó), nếu không thì giá tour
    if ($lich['gia_nguoi_lon'] !== null && (float)$lich['gia_nguoi_lon'] > 0) { $gia_goc = (float)$lich['gia_nguoi_lon']; }
    $con_lai = (int)$lich['so_cho'] - (int)$lich['da_dat'];
    if ($cho > $con_lai) {
        $pdo->rollBack();
        booking_fail($tour_id, $dep_date, ['adults' => $con_lai > 0
            ? 'Ngày khởi hành này chỉ còn ' . $con_lai . ' chỗ (người lớn + trẻ em), bạn đang chọn ' . $cho . ' chỗ.'
            : 'Ngày khởi hành này đã hết chỗ.'], $old, 3);
    }

    // Tour Giờ Chót hợp lệ (kiểm tra hạn + suất ở SERVER): mức giá ưu đãi thấp nhất còn suất, áp dụng cho ngày này hoặc mọi ngày
    $fs_row = gio_chot_hop_le_khoa($pdo, $tour_id, $ma_lich);

    $price = $gia_goc;
    $is_flash_sale = false;
    $flash_sale_id = null;

    if ($fs_row) {
        $available_fs = (int)$fs_row['so_suat'] - (int)$fs_row['da_ban'];
        $discount_p = (float)$fs_row['gia_khuyen_mai'];
        // Giá ưu đãi phải > 0 và nhỏ hơn giá gốc mới được áp dụng
        if ($discount_p > 0 && $discount_p < $price) {
            if ($available_fs <= 0 || $cho > $available_fs) {
                $pdo->rollBack();
                $msg = ($available_fs <= 0)
                    ? 'Chương trình Tour Giờ Chót này đã hết suất ưu đãi.'
                    : 'Tour Giờ Chót này chỉ còn ' . $available_fs . ' suất ưu đãi (người lớn + trẻ em).';
                booking_fail($tour_id, $dep_date, ['adults' => $msg], $old, 3);
            }
            $price = $discount_p;
            $is_flash_sale = true;
            $flash_sale_id = (int)$fs_row['ma_gio_chot'];
        }
    }
    // Tiền của lần đặt này: theo giá đang áp dụng và theo giá chưa giảm (để biết phần giảm do giờ chót)
    $tinh = tinh_tien_don($price, $pct_tre, $pct_eb, $nl, $te, $eb);
    $tinh_goc = tinh_tien_don($gia_goc, $pct_tre, $pct_eb, $nl, $te, $eb);
    $giam_them = $tinh_goc['tong'] - $tinh['tong'];

    /*
    |----------------------------------------------------------------------
    | 6. Đơn chưa thanh toán cùng tour + cùng ngày => CỘNG DỒN số khách
    |----------------------------------------------------------------------
    */
    $ex_row = don_tour_cong_don_khoa($pdo, $user_id, $tour_id, $dep_date);
    $existing = $online ? false : $ex_row;   // chỉ cộng dồn đơn tiền mặt; đặt online luôn là đơn tạm riêng

    $is_merged = false;
    $final_khach = $tong_khach;
    $ma_voucher = null; $ma_phieu = 0; $giam_voucher = 0;

    /** Áp mã giảm giá (nếu khách nhập): kiểm tra Ở SERVER, khóa dòng voucher + phiếu trong transaction. */
    $ap_voucher = function (int $tong_truoc_voucher) use ($pdo, $user_id, $voucher_nhap, $tour_id, $dep_date, $old, &$ma_voucher, &$ma_phieu, &$giam_voucher): void {
        if ($voucher_nhap === '') { return; }
        $vk = voucher_kiem_tra($pdo, $voucher_nhap, $user_id, $tong_truoc_voucher, true);
        if (!$vk['ok']) { $pdo->rollBack(); booking_fail($tour_id, $dep_date, ['voucher_code' => $vk['loi']], $old, 2); }
        $ma_voucher = $vk['ma_giam_gia']; $ma_phieu = $vk['phieu']; $giam_voucher = $vk['giam'];
    };

    if ($existing) {
        // ── Cộng dồn vào đơn hiện có (giữ nguyên đơn giá đã chốt của đơn trước đó) ──
        $is_merged = true;
        $booking_id = (int)$existing['ma_don'];
        $final_khach = (int)$existing['so_nguoi'] + $tong_khach;
        $nl_moi = (int)$existing['so_nguoi_lon'] + $nl;
        $te_moi = (int)$existing['so_tre_em'] + $te;
        $eb_moi = (int)$existing['so_em_be'] + $eb;
        // Tổng trước voucher = tiền phải trả hiện tại + phần voucher đã trừ + tiền của lần đặt này
        $truoc_vc_moi = (int)round((float)$existing['tong_tien'] + (int)$existing['giam_voucher'] + $tinh['tong']);
        $goc_moi = (int)round((float)($existing['tong_tien_goc'] ?? ((float)$existing['tong_tien'] + (float)$existing['muc_giam_gia'])) + $tinh_goc['tong']);
        $giam_khac_moi = (int)round((float)$existing['muc_giam_gia'] - (int)$existing['giam_voucher'] + $giam_them);   // giảm giá không phải voucher (giờ chót)

        if (!empty($existing['ma_giam_gia']) && (int)$existing['giam_voucher'] > 0) {
            if ($voucher_nhap !== '') {
                $pdo->rollBack();
                booking_fail($tour_id, $dep_date, ['voucher_code' => 'Đơn chưa thanh toán cùng ngày này đã áp dụng một mã giảm giá rồi.'], $old, 2);
            }
            // Giữ voucher cũ, tính lại mức giảm theo tổng mới (loại phần trăm thay đổi theo tổng, loại số tiền cố định thì giữ nguyên)
            $vrow = voucher_tim_theo_id($pdo, $existing['ma_giam_gia']);
            $giam_voucher = $vrow ? voucher_giam($vrow, $truoc_vc_moi) : 0;
            $ma_voucher = $vrow ? (int)$existing['ma_giam_gia'] : null;
            $ma_phieu = -1;   // đã tiêu thụ từ lần đặt trước, không tiêu thụ lại
        } else {
            $ap_voucher($truoc_vc_moi);
        }
        $final_total_price = $truoc_vc_moi - $giam_voucher;
        $giam_moi = $giam_khac_moi + $giam_voucher;

        $set = ['so_nguoi = ?', 'so_nguoi_lon = ?', 'so_tre_em = ?', 'so_em_be = ?', 'tong_tien = ?', 'tong_tien_goc = ?', 'muc_giam_gia = ?', 'tong_thanh_toan = ?',
                'giam_voucher = ?', 'ma_giam_gia = ?', 'ma_lich_khoi_hanh = ?', 'ten_khach_hang = ?', 'so_dien_thoai = ?', 'phuong_thuc_thanh_toan = ?'];
        $val = [$final_khach, $nl_moi, $te_moi, $eb_moi, $final_total_price, $goc_moi, $giam_moi, $final_total_price,
                $giam_voucher, $ma_voucher, $ma_lich, $cust_name, $cust_phone, $payment_method];
        foreach ($lien_he_mo_rong as $cot => $gia_tri) { $set[] = $cot . ' = ?'; $val[] = $gia_tri; }
        $val[] = $booking_id;
        don_tour_cap_nhat_cong_don($pdo, $set, $val, $online);

        // Hủy giao dịch Pending cũ để tạo lại theo số tiền mới
        thanh_toan_huy_cho_theo_don($pdo, $booking_id);
    } else {
        // ── Tạo đơn mới: đơn giá từng nhóm được CHỐT vào đơn ──
        $ap_voucher($tinh['tong']);
        $final_total_price = $tinh['tong'] - $giam_voucher;
        $ma_dat_cho = ma_dat_cho_moi($pdo);

        $cot = [
            'ma_nguoi_dung' => $user_id, 'ma_tour' => $tour_id, 'so_nguoi' => $tong_khach, 'tong_tien' => $final_total_price,
            'trang_thai' => $online ? TT_CHO_THANH_TOAN : 'Chờ xác nhận', 'ngay_khoi_hanh' => $dep_date, 'ten_khach_hang' => $cust_name, 'so_dien_thoai' => $cust_phone,
            'phuong_thuc_thanh_toan' => $payment_method, 'trang_thai_thanh_toan' => 'Chưa thanh toán',
            'ma_lich_khoi_hanh' => $ma_lich, 'so_nguoi_lon' => $nl, 'so_tre_em' => $te, 'so_em_be' => $eb,
            'don_gia_nguoi_lon' => $tinh['don_gia_nguoi_lon'], 'don_gia_tre_em' => $tinh['don_gia_tre_em'], 'don_gia_em_be' => $tinh['don_gia_em_be'],
            'tong_tien_goc' => $tinh_goc['tong'], 'muc_giam_gia' => (int)round($giam_them) + $giam_voucher, 'tong_thanh_toan' => $final_total_price,
            'giam_voucher' => $giam_voucher, 'ma_giam_gia' => $ma_voucher, 'ma_dat_cho' => $ma_dat_cho, 'da_nha_cho' => 0,
        ] + $lien_he_mo_rong;
        $booking_id = don_tour_tao($pdo, $cot, $online);
    }

    // Tiêu thụ voucher vừa áp (điều kiện da_dung < so_luong và phiếu chưa dùng chống dùng quá lượt khi nhiều người đặt cùng lúc)
    if ($ma_voucher && $ma_phieu >= 0 && $giam_voucher > 0) {
        $uv_ok = voucher_tieu_thu_luot($pdo, $ma_voucher);
        $ok_phieu = true;
        if ($ma_phieu > 0) {
            $ok_phieu = voucher_phieu_tieu_thu($pdo, $ma_phieu);
        }
        if (!$uv_ok || !$ok_phieu) {
            $pdo->rollBack();
            booking_fail($tour_id, $dep_date, ['voucher_code' => 'Mã giảm giá vừa hết lượt dùng hoặc đã được sử dụng. Vui lòng thử lại.'], $old, 2);
        }
    }

    // Giữ chỗ: tăng da_dat của lịch khởi hành (điều kiện da_dat + n <= so_cho chống vượt chỗ ở tầng SQL)
    if (!lich_khoi_hanh_giu_cho($pdo, $ma_lich, $cho)) {
        $pdo->rollBack();
        booking_fail($tour_id, $dep_date, ['adults' => 'Ngày khởi hành này vừa hết chỗ. Vui lòng tải lại trang.'], $old, 3);
    }

    // Trừ suất Tour Giờ Chót (điều kiện da_ban + n <= so_suat chống vượt suất)
    if ($is_flash_sale && $flash_sale_id) {
        if (!gio_chot_giu_suat($pdo, $flash_sale_id, $cho)) {
            $pdo->rollBack();
            booking_fail($tour_id, $dep_date, ['adults' => 'Suất ưu đãi Tour Giờ Chót vừa hết. Vui lòng tải lại trang.'], $old, 3);
        }
        // Ghi nhớ số suất giờ chót đơn đang chiếm để hoàn lại đúng khi hủy (đơn cộng dồn nhiều đợt thì cộng thêm)
        don_tour_gio_chot_ghi($pdo, $booking_id, $flash_sale_id, $cho);
    }
    $pdo->commit();
    rate_hit('booking_user', (string)$user_id);
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('[booking] ' . $ex->getMessage());
    booking_fail($tour_id, $ngay_ui, ['_form' => MSG_SYSTEM_ERROR], $old, $buoc_mac_dinh);
}

// Đơn đã được ghi: bỏ thông tin tạm của bước 2 và lỗi cũ
unset($_SESSION['dat_tour'][$tour_id], $_SESSION['booking_errors'], $_SESSION['booking_old']);

/*
|--------------------------------------------------------------------------
| 7. Điều hướng theo phương thức thanh toán
|--------------------------------------------------------------------------
*/
if ($payment_method === 'Chuyển khoản') {
    header("Location: payment_create.php?booking_id=" . $booking_id);
    exit();
}
if ($payment_method === 'VNPay') {
    header("Location: vnpay_create.php?booking_id=" . $booking_id);
    exit();
}

// Tiền mặt tại văn phòng: sang bước 4 "Hoàn tất" (lời nhắn cộng dồn / mã giảm giá hiện ở đó)
$_SESSION['booking_notice'] = ($is_merged
        ? 'Đã cộng dồn vào đơn chưa thanh toán cùng ngày, hiện có ' . $final_khach . ' khách. '
        : '')
    . ($giam_voucher > 0 ? 'Đã áp mã giảm giá, giảm ' . number_format($giam_voucher, 0, ',', '.') . 'đ.' : '');
header('Location: ' . dt_url($tour_id, 4) . '&don=' . $booking_id);
exit();
