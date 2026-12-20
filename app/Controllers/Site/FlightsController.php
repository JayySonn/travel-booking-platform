<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}
include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Helpers/hotel_flight.php';
require_once APP_PATH . '/Services/VnpayService.php';
csrf_token();

$today = hf_today();
$pt_kha_dung = phuong_thuc_thanh_toan_kha_dung($conn);   // chỉ hiện phương thức dùng được thật
$da_dang_nhap = (hf_current_user_id($conn) !== null);
$seat_labels = ['ECONOMY' => 'Phổ thông', 'PREMIUM_ECONOMY' => 'Phổ thông đặc biệt', 'BUSINESS' => 'Thương gia'];

$airports_rows = hf_query($conn, "SELECT ma_san_bay, ten_san_bay, thanh_pho FROM san_bay WHERE trang_thai = 'Active' ORDER BY thanh_pho ASC, ten_san_bay ASC");
$load_error = ($airports_rows === null);
$airports = [];
foreach ($airports_rows ?? [] as $a) {
    $airports[strtoupper($a['ma_san_bay'])] = $a;
}
$airlines = hf_query($conn, "SELECT ma_hang_hang_khong, ten_hang, duong_dan_logo FROM hang_hang_khong WHERE trang_thai = 'Active' ORDER BY ten_hang ASC") ?? [];

/** Kiểm tra hành trình từ mảng nguồn ($_GET hoặc $_POST). Trả về [errors, trip, searched]. */
function fl_validate_trip(array $src, array $airports, array $seat_labels, DateTimeImmutable $today): array
{
    $err = [];
    $raw = [
        'trip_type'  => hf_in('trip_type', 'oneway', $src),
        'from'       => strtoupper(hf_in('from', '', $src)),
        'to'         => strtoupper(hf_in('to', '', $src)),
        'depart'     => hf_in('depart', '', $src),
        'return'     => hf_in('return', '', $src),
        'adults'     => hf_in('adults', '1', $src),
        'children'   => hf_in('children', '0', $src),
        'infants'    => hf_in('infants', '0', $src),
        'seat_class' => strtoupper(hf_in('seat_class', 'ECONOMY', $src)),
    ];
    foreach (['adults' => '1', 'children' => '0', 'infants' => '0', 'trip_type' => 'oneway', 'seat_class' => 'ECONOMY'] as $k => $d) {
        if ($raw[$k] === '') { $raw[$k] = $d; }
    }
    $searched = ($raw['from'] !== '' || $raw['to'] !== '' || $raw['depart'] !== '' || $raw['return'] !== '');

    $trip = $raw;
    if (!in_array($raw['trip_type'], ['oneway', 'roundtrip'], true)) {
        $err['trip_type'] = 'Loại hành trình không hợp lệ.';
        $trip['trip_type'] = 'oneway';
    }
    $round = ($trip['trip_type'] === 'roundtrip');

    if ($raw['from'] === '') {
        $err['from'] = 'Vui lòng chọn điểm đi.';
    } elseif (!isset($airports[$raw['from']])) {
        $err['from'] = 'Điểm đi không hợp lệ hoặc chưa được hỗ trợ.';
    }
    if ($raw['to'] === '') {
        $err['to'] = 'Vui lòng chọn điểm đến.';
    } elseif (!isset($airports[$raw['to']])) {
        $err['to'] = 'Điểm đến không hợp lệ hoặc chưa được hỗ trợ.';
    } elseif ($raw['from'] === $raw['to']) {
        $err['to'] = 'Điểm đến phải khác điểm đi.';
    }

    $limit = $today->modify('+365 days');
    $d1 = null;
    if ($raw['depart'] === '') {
        $err['depart'] = 'Vui lòng chọn ngày đi.';
    } elseif (!($d1 = hf_date($raw['depart']))) {
        $err['depart'] = 'Ngày đi không hợp lệ.';
    } elseif ($d1 < $today) {
        $err['depart'] = 'Ngày đi không được trước hôm nay.';
    } elseif ($d1 > $limit) {
        $err['depart'] = 'Chỉ bán vé trong vòng 365 ngày tới.';
    }
    if ($round) {
        if ($raw['return'] === '') {
            $err['return'] = 'Vui lòng chọn ngày về cho vé khứ hồi.';
        } elseif (!($d2 = hf_date($raw['return']))) {
            $err['return'] = 'Ngày về không hợp lệ.';
        } elseif ($d1 && !isset($err['depart']) && $d2 < $d1) {
            $err['return'] = 'Ngày về phải sau hoặc cùng ngày đi.';
        } elseif ($d2 > $limit) {
            $err['return'] = 'Chỉ bán vé trong vòng 365 ngày tới.';
        }
    } else {
        $trip['return'] = '';
    }

    $ad = hf_int($raw['adults']);
    $ch = hf_int($raw['children']);
    $in = hf_int($raw['infants']);
    if ($ad === null || $ad < 1 || $ad > 9) {
        $err['adults'] = 'Người lớn từ 1 đến 9.';
    }
    if ($ch === null || $ch > 8) {
        $err['children'] = 'Trẻ em từ 0 đến 8.';
    }
    if ($in === null) {
        $err['infants'] = 'Số em bé không hợp lệ.';
    } elseif (!isset($err['adults']) && $in > $ad) {
        $err['infants'] = 'Số em bé không được nhiều hơn số người lớn.';
    }
    if (!isset($err['adults']) && !isset($err['children']) && !isset($err['infants']) && ($ad + $ch + $in) > 9) {
        $err['adults'] = 'Tổng số hành khách (kể cả em bé) tối đa là 9.';
    }
    if (!isset($seat_labels[$raw['seat_class']])) {
        $err['seat_class'] = 'Hạng ghế không hợp lệ.';
        $trip['seat_class'] = 'ECONOMY';
    }
    $trip['n_adults'] = $ad ?? 1;
    $trip['n_children'] = $ch ?? 0;
    $trip['n_infants'] = $in ?? 0;
    return [$err, $trip, $searched];
}

/**
 * Giá vé theo bảng gia_ve_may_bay do nhân viên nhập (theo chặng + hạng ghế, áp dụng mọi ngày bay).
 * Trả về null nếu chặng/hạng ghế chưa có giá: khi đó chỉ gửi yêu cầu báo giá như cũ, không bịa giá.
 * Giá 1 chiều; khứ hồi tính 2 chặng. Trẻ em/em bé tính theo % giá người lớn do nhân viên quy định.
 */
function fl_tinh_gia(mysqli $conn, array $trip): ?array
{
    $rs = hf_query($conn, "SELECT gia_nguoi_lon, phan_tram_tre_em, phan_tram_em_be FROM gia_ve_may_bay
                           WHERE san_bay_di = ? AND san_bay_den = ? AND hang_ghe = ? AND trang_thai = 'Active' LIMIT 1", 'sss', [$trip['from'], $trip['to'], $trip['seat_class']]);
    if (!$rs) { return null; }
    $gia_nl = (int)round((float)$rs[0]['gia_nguoi_lon']);
    if ($gia_nl <= 0) { return null; }
    $gia_te = (int)round($gia_nl * (int)$rs[0]['phan_tram_tre_em'] / 100);
    $gia_eb = (int)round($gia_nl * (int)$rs[0]['phan_tram_em_be'] / 100);
    $chieu = ($trip['trip_type'] === 'roundtrip') ? 2 : 1;
    $nl = (int)$trip['n_adults']; $te = (int)$trip['n_children']; $eb = (int)$trip['n_infants'];
    return [
        'nl' => $nl, 'te' => $te, 'eb' => $eb, 'gia_nl' => $gia_nl, 'gia_te' => $gia_te, 'gia_eb' => $gia_eb, 'chieu' => $chieu,
        'tong' => ($nl * $gia_nl + $te * $gia_te + $eb * $gia_eb) * $chieu,
    ];
}

function fl_gen_code(): string
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $s = '';
    for ($i = 0; $i < 5; $i++) {
        $s .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return 'FB' . date('ymd') . $s;
}

$is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');
[$errors, $trip, $searched] = fl_validate_trip($is_post ? $_POST : $_GET, $airports, $seat_labels, $today);
if ($is_post) {
    $searched = true;
}
$gia = ($searched && !$errors) ? fl_tinh_gia($conn, $trip) : null;   // null = chưa có giá => chỉ gửi yêu cầu báo giá
$form_error = '';
$f = ['name' => '', 'phone' => '', 'email' => '', 'note' => '', 'pay' => 'Tiền mặt'];
$cerrors = [];

$redirect_sent = static function (string $code): void {
    $_SESSION['flight_done'] = $code;
    header('Location: flights.php?sent=1', true, 303);
    exit;
};

if ($is_post) {
    $f['name'] = hf_in('name', '', $_POST);
    $f['phone'] = hf_in('phone', '', $_POST);
    $f['email'] = hf_in('email', '', $_POST);
    $f['note'] = is_string($_POST['note'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['note'])) : '';
    $f['pay'] = hf_in('payment_method', 'Tiền mặt', $_POST);
    $posted_token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $form_token = is_string($_POST['form_token'] ?? null) ? $_POST['form_token'] : '';
    $hash = sha1(json_encode([$trip['from'], $trip['to'], $trip['depart'], $trip['return'], $trip['trip_type'], $trip['seat_class'], $trip['adults'], $trip['children'], $trip['infants'], $f]));

    if (!csrf_check($posted_token)) {
        http_response_code(403);
        $form_error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang rồi thử lại.';
    } elseif (!empty($_SESSION['flight_last']) && $_SESSION['flight_last']['hash'] === $hash && (time() - (int)$_SESSION['flight_last']['time']) < 15) {
        $redirect_sent((string)$_SESSION['flight_last']['code']);
    } elseif ($form_token === '' || empty($_SESSION['flight_form_token']) || !hash_equals($_SESSION['flight_form_token'], $form_token)) {
        $form_error = 'Biểu mẫu này đã được gửi hoặc đã hết hạn. Vui lòng kiểm tra lại thông tin rồi gửi lần nữa.';
    } elseif (!$da_dang_nhap) {
        $form_error = 'Vui lòng đăng nhập để đặt vé và thanh toán.';
    } elseif ($errors) {
        http_response_code(422);
        $form_error = 'Thông tin hành trình chưa hợp lệ. Vui lòng kiểm tra lại các trường được báo lỗi.';
    } elseif ($gia === null) {
        http_response_code(422);
        $form_error = 'Chặng bay hoặc hạng ghế này hiện chưa mở bán. Vui lòng chọn hành trình khác hoặc liên hệ hotline.';
    } else {
        $name = preg_replace('/\s+/u', ' ', $f['name']);
        if ($name === '' || hf_len($name) < 2) {
            $cerrors['name'] = 'Vui lòng nhập họ tên (ít nhất 2 ký tự).';
        } elseif (hf_len($name) > 100 || !preg_match('/^[\p{L}\p{M}0-9 .\'\-]+$/u', $name)) {
            $cerrors['name'] = 'Họ tên chỉ gồm chữ cái, số, dấu cách, dấu chấm, gạch nối (tối đa 100 ký tự).';
        }
        $phone = hf_phone($f['phone']);
        if ($phone === '') {
            $cerrors['phone'] = 'Số điện thoại gồm 10 số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.';
        }
        if ($f['email'] !== '' && (hf_len($f['email']) > 100 || !filter_var($f['email'], FILTER_VALIDATE_EMAIL))) {
            $cerrors['email'] = 'Email không hợp lệ.';
        }
        if (hf_len($f['note']) > 500) {
            $cerrors['note'] = 'Ghi chú tối đa 500 ký tự.';
        }
        if ($gia !== null && empty($pt_kha_dung[$f['pay']])) {
            $cerrors['payment_method'] = 'Vui lòng chọn phương thức thanh toán đang được hỗ trợ.';
        }

        if (!$cerrors) {
            $code = '';
            $dup_code = '';
            try {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                $round = ($trip['trip_type'] === 'roundtrip');
                $ret_db = $round ? $trip['return'] : null;
                $pax = $trip['n_adults'] + $trip['n_children'] + $trip['n_infants'];
                $chk = $conn->prepare('SELECT ma_dat_cho FROM don_ve_may_bay WHERE so_dien_thoai = ? AND ten_khach_hang = ? AND san_bay_di = ? AND san_bay_den = ? AND ngay_di = ? AND so_hanh_khach = ? AND ngay_tao >= (NOW() - INTERVAL 15 SECOND) LIMIT 1');
                $chk->bind_param('sssssi', $phone, $name, $trip['from'], $trip['to'], $trip['depart'], $pax);
                $chk->execute();
                $d = $chk->get_result()->fetch_assoc();
                $chk->close();
                if ($d) {
                    $dup_code = (string)$d['ma_dat_cho'];
                } else {
                    $uid = hf_current_user_id($conn);
                    $email_db = ($f['email'] === '') ? null : $f['email'];
                    $note_db = 'Hành khách: Người lớn ' . $trip['n_adults'] . '; Trẻ em ' . $trip['n_children'] . '; Em bé ' . $trip['n_infants'] . '.'
                        . ($f['note'] !== '' ? "\nGhi chú của khách: " . $f['note'] : '');
                    $status = ($gia !== null) ? (($f['pay'] === 'Tiền mặt') ? 'Chờ xác nhận' : TT_CHO_THANH_TOAN) : 'Chờ báo giá';   // online: đơn tạm cho tới khi thanh toán   // có giá => đơn thanh toán như tour; chưa có giá => yêu cầu báo giá
                    $pay = 'Chưa thanh toán';
                    $pt = $f['pay'];
                    $online = ($pt === 'Tiền mặt') ? 0 : 1;   // VNPay / chuyển khoản: giữ đơn trong thời hạn chờ thanh toán
                    $tong = ($gia !== null) ? (float)$gia['tong'] : 0.0;
                    $sql = ($gia !== null)
                        ? ('INSERT INTO don_ve_may_bay (ma_nguoi_dung, ma_dat_cho, san_bay_di, san_bay_den, ngay_di, ngay_ve, loai_hanh_trinh, hang_ghe, so_hanh_khach, ten_khach_hang, so_dien_thoai, email, gia_du_kien, trang_thai, trang_thai_thanh_toan, ghi_chu, tong_tien, phuong_thuc_thanh_toan, han_giu_cho, so_nguoi_lon, so_tre_em, so_em_be, nguon_du_lieu) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, IF(?, DATE_ADD(NOW(), INTERVAL ' . (int)GIU_CHO_PHUT . ' MINUTE), NULL), ?,?,?, \'ADMIN_VERIFIED\')')
                        : 'INSERT INTO don_ve_may_bay (ma_nguoi_dung, ma_dat_cho, san_bay_di, san_bay_den, ngay_di, ngay_ve, loai_hanh_trinh, hang_ghe, so_hanh_khach, ten_khach_hang, so_dien_thoai, email, gia_du_kien, trang_thai, trang_thai_thanh_toan, ghi_chu) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NULL,?,?,?)';
                    for ($try = 0; $try < 6 && $code === ''; $try++) {
                        $cand = fl_gen_code();
                        $ck = $conn->prepare('SELECT 1 FROM don_ve_may_bay WHERE ma_dat_cho = ? LIMIT 1');
                        $ck->bind_param('s', $cand);
                        $ck->execute();
                        $exists = $ck->get_result()->num_rows > 0;
                        $ck->close();
                        if ($exists) {
                            continue;
                        }
                        try {
                            mysqli_begin_transaction($conn);
                            $ins = $conn->prepare($sql);
                            if ($gia !== null) {
                                $ins->bind_param('isssssssisssdsssdsiiii', $uid, $cand, $trip['from'], $trip['to'], $trip['depart'], $ret_db, $trip['trip_type'], $trip['seat_class'], $pax, $name, $phone, $email_db, $tong, $status, $pay, $note_db, $tong, $pt, $online, $trip['n_adults'], $trip['n_children'], $trip['n_infants']);
                            } else {
                                $ins->bind_param('isssssssissssss', $uid, $cand, $trip['from'], $trip['to'], $trip['depart'], $ret_db, $trip['trip_type'], $trip['seat_class'], $pax, $name, $phone, $email_db, $status, $pay, $note_db);
                            }
                            $ins->execute();
                            $ins->close();
                            mysqli_commit($conn);
                            $code = $cand;
                        } catch (mysqli_sql_exception $e) {
                            @mysqli_rollback($conn);
                            if ((int)$e->getCode() !== 1062) { // 1062 = trùng mã -> thử mã khác
                                throw $e;
                            }
                        }
                    }
                    if ($code === '') {
                        throw new RuntimeException('Không tạo được mã yêu cầu duy nhất');
                    }
                }
            } catch (Throwable $e) {
                @mysqli_rollback($conn);
                error_log('flights.php ghi yêu cầu lỗi: ' . $e->getMessage());
                $form_error = 'Hệ thống chưa ghi nhận được đơn đặt vé của bạn do sự cố tạm thời. Vui lòng thử lại sau hoặc liên hệ hotline.';
            }
            mysqli_report(MYSQLI_REPORT_OFF);
            if ($dup_code !== '') {
                $redirect_sent($dup_code);
            }
            if ($code !== '') {
                unset($_SESSION['flight_form_token']);
                $_SESSION['flight_last'] = ['hash' => $hash, 'time' => time(), 'code' => $code];
                if ($gia !== null && ($f['pay'] === 'VNPay' || $f['pay'] === 'Chuyển khoản')) {
                    // Đơn có giá: chuyển sang bước thanh toán giống đơn tour
                    $ma_ve = hf_query($conn, 'SELECT ma_don_ve_may_bay FROM don_ve_may_bay WHERE ma_dat_cho = ? LIMIT 1', 's', [$code]);
                    if ($ma_ve) {
                        $ma_ve = (int)$ma_ve[0]['ma_don_ve_may_bay'];
                        if ($f['pay'] === 'VNPay') {
                            header('Location: vnpay_create.php?loai=ve&booking_id=' . $ma_ve, true, 303);
                            exit;
                        }
                        $_SESSION['booking_notice'] = 'Đã ghi nhận đơn đặt vé ' . $code . '. Đơn sẽ được xác nhận sau khi nhân viên nhận được tiền chuyển khoản.';
                        header('Location: payment_create.php?loai=ve&booking_id=' . $ma_ve, true, 303);
                        exit;
                    }
                }
                $redirect_sent($code);
            }
        } else {
            http_response_code(422);
        }
    }
}
if (empty($_SESSION['flight_form_token'])) {
    $_SESSION['flight_form_token'] = bin2hex(random_bytes(16));
}

// Trang xác nhận sau PRG
$confirm = null;
if (!$is_post && hf_in('sent') === '1' && !empty($_SESSION['flight_done'])) {
    $c = hf_query($conn, 'SELECT ma_dat_cho, san_bay_di, san_bay_den, ngay_di, ngay_ve, loai_hanh_trinh, hang_ghe, so_hanh_khach, ten_khach_hang, so_dien_thoai, trang_thai, tong_tien, phuong_thuc_thanh_toan, trang_thai_thanh_toan FROM don_ve_may_bay WHERE ma_dat_cho = ? LIMIT 1', 's', [(string)$_SESSION['flight_done']]);
    if ($c) {
        $confirm = $c[0];
    }
}

$co_gia_don = $confirm && (float)($confirm['tong_tien'] ?? 0) > 0;   // đơn đã có giá (thanh toán như tour) hay chỉ là yêu cầu báo giá
$all_errors = ($searched ? $errors : []) + $cerrors; // chỉ báo lỗi từng ô khi đã gửi tìm kiếm
$field = static function (string $n) use (&$all_errors): string { return isset($all_errors[$n]) ? ' is-invalid' : ''; };
$err = static function (string $n) use (&$all_errors): string {
    return isset($all_errors[$n]) ? '<div class="hf-err" id="err-' . $n . '" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>' . hf_e($all_errors[$n]) . '</span></div>' : '';
};
$aria = static function (string $n) use (&$all_errors): string { return isset($all_errors[$n]) ? ' aria-invalid="true" aria-describedby="err-' . $n . '"' : ''; };
$ap_label = static function (string $code) use ($airports): string {
    return isset($airports[$code]) ? $airports[$code]['thanh_pho'] . ' (' . $code . ')' : $code;
};

$trip_valid = $searched && !$errors && !$confirm;
$pax_total = $trip['n_adults'] + $trip['n_children'] + $trip['n_infants'];

// Chặng bay nổi bật: do nhân viên nhập (admin_flight_requests.php, tab "Chặng bay nổi bật"). Không có dữ liệu mặc định; chặng ẩn hoặc quá ngày đi thì không hiện.
$routes_hot = $load_error ? [] : (hf_query($conn, "SELECT c.ma_chang_bay, c.san_bay_di, c.san_bay_den, c.ngay_di, c.gia_tu, c.nhan, c.anh, c.ngay_cap_nhat, d.thanh_pho AS tp_di, a.thanh_pho AS tp_den
    FROM chang_bay_noi_bat c
    JOIN san_bay d ON d.ma_san_bay = c.san_bay_di AND d.trang_thai = 'Active'
    JOIN san_bay a ON a.ma_san_bay = c.san_bay_den AND a.trang_thai = 'Active'
    WHERE c.trang_thai = 'Active' AND c.ngay_di >= CURDATE()
    ORDER BY c.thu_tu ASC, c.ngay_di ASC, c.ma_chang_bay ASC LIMIT 8") ?? []);
hf_head(
    'Đặt vé máy bay nội địa | MIỀNTÂY TRAVEL',
    'Đặt vé máy bay nội địa và thanh toán trực tuyến bằng VNPay, chuyển khoản hoặc tiền mặt tại quầy.',
    $searched || $confirm !== null
);

// Giao diện: Views/site/flights.php
require VIEW_PATH . '/site/flights.php';
