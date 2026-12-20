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
$hotel_id = hf_int(hf_in('id')) ?? 0;
$hotel = null;
$rooms = [];
$load_error = false;

if ($hotel_id > 0) {
    $rows = hf_query($conn, "SELECT ma_khach_san, ten_khach_san, dia_chi, thanh_pho, mien, so_sao, mo_ta, so_dien_thoai_lien_he, email_lien_he, anh_dai_dien FROM khach_san WHERE ma_khach_san = ? AND trang_thai = 'Active' LIMIT 1", 'i', [$hotel_id]);
    if ($rows === null) {
        $load_error = true;
    } elseif ($rows) {
        $hotel = $rows[0];
        $rooms = hf_query($conn, "SELECT ma_phong_khach_san, ten_loai_phong, suc_chua_nguoi_lon, suc_chua_tre_em, gia_moi_dem, tien_nghi, mo_ta, anh_dai_dien FROM phong_khach_san WHERE ma_khach_san = ? AND trang_thai = 'Available' ORDER BY gia_moi_dem ASC, ma_phong_khach_san ASC", 'i', [$hotel_id]);
        if ($rooms === null) {
            $load_error = true;
            $rooms = [];
        }
    }
}

/** Kiểm tra cặp ngày nhận/trả. Trả về [errors, checkin, checkout, nights]. */
function hd_check_dates(string $ci_raw, string $co_raw, DateTimeImmutable $today): array
{
    $err = [];
    $ci = $co = null;
    $nights = 0;
    if ($ci_raw === '') {
        $err['checkin'] = 'Vui lòng chọn ngày nhận phòng.';
    } elseif (!($ci = hf_date($ci_raw))) {
        $err['checkin'] = 'Ngày nhận phòng không hợp lệ.';
    } elseif ($ci < $today) {
        $err['checkin'] = 'Ngày nhận phòng không được trước hôm nay.';
    }
    if ($co_raw === '') {
        $err['checkout'] = 'Vui lòng chọn ngày trả phòng.';
    } elseif (!($co = hf_date($co_raw))) {
        $err['checkout'] = 'Ngày trả phòng không hợp lệ.';
    }
    if ($ci && $co && !isset($err['checkin'])) {
        $nights = (int)$ci->diff($co)->format('%r%a');
        if ($nights < 1) {
            $err['checkout'] = 'Ngày trả phòng phải sau ngày nhận phòng.';
        } elseif ($nights > 30) {
            $err['checkout'] = 'Thời gian lưu trú tối đa 30 đêm.';
        }
    }
    if ($err) {
        $nights = 0;
    }
    return [$err, $ci, $co, $nights];
}

$errors = [];
$form_error = '';
$is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');
$src = $is_post ? $_POST : $_GET;

$f = [
    'name'     => $is_post ? hf_in('name', '', $_POST) : (string)($_SESSION['user_name'] ?? ''),
    'phone'    => hf_in('phone', '', $is_post ? $_POST : []),
    'email'    => hf_in('email', '', $is_post ? $_POST : []),
    'room'     => hf_in('room', '', $src),
    'checkin'  => hf_in('checkin', '', $src),
    'checkout' => hf_in('checkout', '', $src),
    'rooms'    => hf_in('rooms', '1', $src),
    'guests'   => hf_in('guests', '2', $src),
    'pay'      => hf_in('payment_method', 'Tiền mặt', $is_post ? $_POST : []),
    'note'     => $is_post ? (is_string($_POST['note'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['note'])) : '') : '',
];
if ($f['rooms'] === '') { $f['rooms'] = '1'; }
if ($f['guests'] === '') { $f['guests'] = '2'; }

// Ngày hợp lệ (dùng để tạm tính trong danh sách phòng). Với GET chỉ báo lỗi nếu khách có nhập ngày.
$dates_ok = false;
$nights = 0;
$ci = $co = null;
if ($f['checkin'] !== '' || $f['checkout'] !== '' || $is_post) {
    [$date_err, $ci, $co, $nights] = hd_check_dates($f['checkin'], $f['checkout'], $today);
    if ($date_err) {
        $errors += $date_err;
        $ci = $co = null;
    } else {
        $dates_ok = true;
    }
}
$rooms_n = hf_int($f['rooms']);
$guests_n = hf_int($f['guests']);
if (!$is_post) {
    // GET: chỉ cảnh báo số phòng/khách nếu sai, không chặn trang
    if ($rooms_n === null || $rooms_n < 1 || $rooms_n > 10) { $errors['rooms'] = 'Số phòng từ 1 đến 10.'; }
    if ($guests_n === null || $guests_n < 1 || $guests_n > 60) { $errors['guests'] = 'Số khách từ 1 đến 60.'; }
}
$est_rooms = ($rooms_n !== null && $rooms_n >= 1 && $rooms_n <= 10) ? $rooms_n : 1;

$room_map = [];
foreach ($rooms as $r) {
    $room_map[(int)$r['ma_phong_khach_san']] = $r;
}
$sel_room = hf_int($f['room']) ?? 0;
if (!isset($room_map[$sel_room])) {
    $sel_room = $rooms ? (int)$rooms[0]['ma_phong_khach_san'] : 0;
}

// ── XỬ LÝ GỬI YÊU CẦU ĐẶT PHÒNG ──────────────────────────────────────────────────
$redirect_sent = static function (int $hid, int $bid): void {
    $_SESSION['hotel_done'] = $bid;
    header('Location: hotel_detail.php?id=' . $hid . '&sent=1', true, 303);
    exit;
};

if ($is_post && $hotel) {
    $posted_token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $form_token = is_string($_POST['form_token'] ?? null) ? $_POST['form_token'] : '';
    $errors = []; // POST: tính lại toàn bộ lỗi
    $room_id = hf_int($f['room']) ?? 0;
    $hash = sha1(json_encode([$hotel_id, $f['name'], $f['phone'], $f['email'], $f['room'], $f['checkin'], $f['checkout'], $f['rooms'], $f['guests'], $f['note']]));

    if (!csrf_check($posted_token)) {
        http_response_code(403);
        $form_error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang rồi gửi lại yêu cầu.';
    } elseif (!empty($_SESSION['hotel_last']) && $_SESSION['hotel_last']['hash'] === $hash && (time() - (int)$_SESSION['hotel_last']['time']) < 15) {
        // Gửi trùng cùng nội dung trong 15 giây: không tạo bản ghi mới, quay về trang xác nhận của yêu cầu trước
        $redirect_sent($hotel_id, (int)$_SESSION['hotel_last']['id']);
    } elseif ($form_token === '' || empty($_SESSION['hotel_form_token']) || !hash_equals($_SESSION['hotel_form_token'], $form_token)) {
        $form_error = 'Biểu mẫu này đã được gửi hoặc đã hết hạn. Vui lòng kiểm tra lại thông tin rồi gửi lần nữa.';
    } elseif (hf_current_user_id($conn) === null) {
        $form_error = 'Vui lòng đăng nhập để đặt phòng và thanh toán.';
    } else {
        // Validate từng trường
        $name = preg_replace('/\s+/u', ' ', $f['name']);
        if ($name === '' || hf_len($name) < 2) {
            $errors['name'] = 'Vui lòng nhập họ tên (ít nhất 2 ký tự).';
        } elseif (hf_len($name) > 100 || !preg_match('/^[\p{L}\p{M}0-9 .\'\-]+$/u', $name)) {
            $errors['name'] = 'Họ tên chỉ gồm chữ cái, số, dấu cách, dấu chấm, gạch nối (tối đa 100 ký tự).';
        }
        $phone = hf_phone($f['phone']);
        if ($phone === '') {
            $errors['phone'] = 'Số điện thoại gồm 10 số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.';
        }
        $email = $f['email'];
        if ($email !== '' && (hf_len($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if (!isset($room_map[$room_id])) {
            $errors['room'] = 'Vui lòng chọn loại phòng còn nhận đặt.';
        }
        if ($rooms_n === null || $rooms_n < 1 || $rooms_n > 10) {
            $errors['rooms'] = 'Số phòng từ 1 đến 10.';
        }
        if ($guests_n === null || $guests_n < 1 || $guests_n > 60) {
            $errors['guests'] = 'Số khách từ 1 đến 60.';
        }
        $pt = $f['pay'];
        if (empty($pt_kha_dung[$pt])) {
            $errors['payment_method'] = 'Vui lòng chọn phương thức thanh toán đang được hỗ trợ.';
        }
        if (hf_len($f['note']) > 500) {
            $errors['note'] = 'Ghi chú tối đa 500 ký tự.';
        }
        if (isset($date_err)) {
            $errors += $date_err;
        }

        if (!$errors) {
            $new_id = 0;
            $dup_id = 0;
            try {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // lỗi SQL -> ngoại lệ để rollback
                mysqli_begin_transaction($conn);
                // Khóa dòng phòng & đọc lại giá từ DB (không tin giá từ client)
                $lock = $conn->prepare("SELECT r.gia_moi_dem, r.suc_chua_nguoi_lon, r.suc_chua_tre_em, r.so_luong_phong FROM phong_khach_san r JOIN khach_san h ON h.ma_khach_san = r.ma_khach_san WHERE r.ma_phong_khach_san = ? AND r.ma_khach_san = ? AND r.trang_thai = 'Available' AND h.trang_thai = 'Active' FOR UPDATE");
                $lock->bind_param('ii', $room_id, $hotel_id);
                $lock->execute();
                $row = $lock->get_result()->fetch_assoc();
                $lock->close();
                if (!$row) {
                    $errors['room'] = 'Loại phòng này hiện không nhận đặt. Vui lòng chọn phòng khác.';
                    mysqli_rollback($conn);
                } else {
                    $cap = ((int)$row['suc_chua_nguoi_lon'] + (int)$row['suc_chua_tre_em']) * $rooms_n;
                    if ($guests_n > $cap) {
                        $errors['guests'] = "Loại phòng này chứa tối đa {$cap} khách cho {$rooms_n} phòng. Hãy tăng số phòng hoặc chọn phòng khác.";
                        mysqli_rollback($conn);
                    } else {
                        $ci_s = $ci->format('Y-m-d');
                        $co_s = $co->format('Y-m-d');
                        $total = sprintf('%.2f', round((float)$row['gia_moi_dem'] * $nights * $rooms_n, 2));
                        // Số phòng còn trống: chỉ kiểm tra khi admin đã nhập số phòng của loại này (NULL = không giới hạn). Phòng đã khóa FOR UPDATE ở trên.
                        $het_phong = false;
                        if ($row['so_luong_phong'] !== null) {
                            $dd = $conn->prepare("SELECT COALESCE(SUM(so_phong), 0) FROM don_dat_phong WHERE ma_phong_khach_san = ? AND trang_thai <> 'Đã hủy' AND da_nha_cho = 0 AND ngay_nhan_phong < ? AND ngay_tra_phong > ?");
                            $dd->bind_param('iss', $room_id, $co_s, $ci_s);
                            $dd->execute();
                            $da_dat = (int)$dd->get_result()->fetch_row()[0];
                            $dd->close();
                            $con_lai = (int)$row['so_luong_phong'] - $da_dat;
                            if ($rooms_n > $con_lai) {
                                $het_phong = true;
                                $errors['rooms'] = $con_lai > 0 ? "Loại phòng này chỉ còn {$con_lai} phòng trong thời gian bạn chọn." : 'Loại phòng này đã hết phòng trong thời gian bạn chọn. Vui lòng chọn ngày hoặc loại phòng khác.';
                            }
                        }
                        $chk = $conn->prepare('SELECT ma_don_dat_phong FROM don_dat_phong WHERE ma_phong_khach_san = ? AND so_dien_thoai = ? AND ten_khach_hang = ? AND ngay_nhan_phong = ? AND ngay_tra_phong = ? AND so_phong = ? AND so_khach = ? AND ngay_tao >= (NOW() - INTERVAL 15 SECOND) LIMIT 1');
                        $chk->bind_param('issssii', $room_id, $phone, $name, $ci_s, $co_s, $rooms_n, $guests_n);
                        $chk->execute();
                        $d = $chk->get_result()->fetch_assoc();
                        $chk->close();
                        if ($het_phong) {
                            mysqli_rollback($conn);
                        } elseif ($d) {
                            $dup_id = (int)$d['ma_don_dat_phong'];
                            mysqli_rollback($conn);
                        } else {
                            $uid = hf_current_user_id($conn);
                            $status = ($pt === 'Tiền mặt') ? 'Chờ xác nhận' : TT_CHO_THANH_TOAN;   // online: đơn tạm cho tới khi thanh toán
                            $pay = 'Chưa thanh toán';
                            $email_db = ($email === '') ? null : $email;
                            $note_db = ($f['note'] === '') ? null : $f['note'];
                            $ins = $conn->prepare('INSERT INTO don_dat_phong (ma_khach_san, ma_phong_khach_san, ma_nguoi_dung, ten_khach_hang, so_dien_thoai, email, ngay_nhan_phong, ngay_tra_phong, tong_so_dem, so_phong, so_khach, tong_tien, trang_thai, trang_thai_thanh_toan, ghi_chu, phuong_thuc_thanh_toan, han_giu_cho) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, IF(?, DATE_ADD(NOW(), INTERVAL ' . (int)GIU_CHO_PHUT . ' MINUTE), NULL))');
                            $online = ($pt === 'Tiền mặt') ? 0 : 1;   // VNPay / chuyển khoản: giữ phòng trong thời hạn chờ thanh toán
                            $ins->bind_param('iiisssssiiisssssi', $hotel_id, $room_id, $uid, $name, $phone, $email_db, $ci_s, $co_s, $nights, $rooms_n, $guests_n, $total, $status, $pay, $note_db, $pt, $online);
                            $ins->execute();
                            $new_id = (int)$ins->insert_id;
                            $ins->close();
                            mysqli_commit($conn);
                        }
                    }
                }
            } catch (Throwable $e) {
                @mysqli_rollback($conn);
                error_log('hotel_detail.php ghi yêu cầu lỗi: ' . $e->getMessage());
                $form_error = 'Hệ thống chưa ghi nhận được yêu cầu của bạn do sự cố tạm thời. Vui lòng thử lại sau hoặc liên hệ hotline.';
                $new_id = 0;
            }
            mysqli_report(MYSQLI_REPORT_OFF);
            if ($dup_id > 0) {
                $redirect_sent($hotel_id, $dup_id);
            }
            if ($new_id > 0) {
                unset($_SESSION['hotel_form_token']);
                $_SESSION['hotel_last'] = ['hash' => $hash, 'time' => time(), 'id' => $new_id];
                if ($pt === 'VNPay') {
                    header('Location: vnpay_create.php?loai=phong&booking_id=' . $new_id, true, 303);
                    exit;
                }
                if ($pt === 'Chuyển khoản') {
                    $_SESSION['booking_notice'] = 'Đã ghi nhận đơn đặt phòng #' . $new_id . '. Đơn sẽ được xác nhận sau khi nhân viên nhận được tiền chuyển khoản.';
                    header('Location: payment_create.php?loai=phong&booking_id=' . $new_id, true, 303);
                    exit;
                }
                $redirect_sent($hotel_id, $new_id);
            }
        }
        if ($errors && $form_error === '') {
            http_response_code(422);
        }
    }
    if ($form_error === '' && !$errors) {
        // trường hợp không lỗi nhưng không ghi được (đã xử lý ở trên) -> giữ thông báo chung
        $form_error = 'Chưa gửi được yêu cầu. Vui lòng thử lại.';
    }
}

if (empty($_SESSION['hotel_form_token'])) {
    $_SESSION['hotel_form_token'] = bin2hex(random_bytes(16));
}

// ── TRANG XÁC NHẬN (sau PRG) ────────────────────────────────────────────────────
$confirm = null;
if ($hotel && !$is_post && hf_in('sent') === '1' && !empty($_SESSION['hotel_done'])) {
    $c = hf_query($conn, 'SELECT b.ma_don_dat_phong, b.ten_khach_hang, b.so_dien_thoai, b.ngay_nhan_phong, b.ngay_tra_phong, b.tong_so_dem, b.so_phong, b.so_khach, b.tong_tien, b.trang_thai, b.trang_thai_thanh_toan, b.phuong_thuc_thanh_toan, r.ten_loai_phong FROM don_dat_phong b JOIN phong_khach_san r ON r.ma_phong_khach_san = b.ma_phong_khach_san WHERE b.ma_don_dat_phong = ? AND b.ma_khach_san = ? LIMIT 1', 'ii', [(int)$_SESSION['hotel_done'], $hotel_id]);
    if ($c) {
        $confirm = $c[0];
    }
}

// ── HIỂN THỊ ────────────────────────────────────────────────────────────────────
$field = static function (string $n) use (&$errors): string { return isset($errors[$n]) ? ' is-invalid' : ''; };
$err = static function (string $n) use (&$errors): string {
    return isset($errors[$n]) ? '<div class="hf-err" id="err-' . $n . '" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>' . hf_e($errors[$n]) . '</span></div>' : '';
};
$aria = static function (string $n) use (&$errors): string { return isset($errors[$n]) ? ' aria-invalid="true" aria-describedby="err-' . $n . '"' : ''; };

if (!$hotel) {
    http_response_code($load_error ? 500 : 404);
    $title = $load_error ? 'Chưa tải được khách sạn' : 'Không tìm thấy khách sạn';
    $desc = 'Khách sạn bạn tìm không tồn tại hoặc hiện không nhận yêu cầu đặt phòng.';
} else {
    $title = $hotel['ten_khach_san'] . ' - Đặt phòng khách sạn tại ' . $hotel['thanh_pho'] . ' | MIỀNTÂY TRAVEL';
    $desc = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$hotel['mo_ta']))), 0, 155, 'UTF-8');
}
hf_head($title, $desc, !$hotel || $confirm !== null || $is_post);

$q_common = [];
if ($dates_ok) { $q_common += ['checkin' => $ci->format('Y-m-d'), 'checkout' => $co->format('Y-m-d')]; }
$q_common += ['rooms' => $est_rooms, 'guests' => ($guests_n !== null && $guests_n >= 1 && $guests_n <= 60) ? $guests_n : 2];

// Giao diện: Views/site/hotel_detail.php
require VIEW_PATH . '/site/hotel_detail.php';
