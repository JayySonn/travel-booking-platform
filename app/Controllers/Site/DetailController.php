<?php 
include APP_PATH . '/bootstrap.php'; // app/bootstrap.php đã khởi tạo session an toàn
require_once VIEW_PATH . '/components/tour_card.php'; // nạp TourRepository (tour_chi_tiet_theo_id, gio_chot_dang_ap_dung...) trước khi gọi bên dưới

// Việc gửi đánh giá được xử lý tại process_review.php (CSRF + Validator + chống spam)

if(isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id <= 0) {
        header("Location: index.php");
        exit();
    }
    
    // SỬ DỤNG PREPARED STATEMENT
    $tour = tour_chi_tiet_theo_id($conn, $id);
    
    if(!$tour) {
        echo "<script>alert('Tour không tồn tại hoặc đã bị xóa!'); window.location.href='index.php';</script>";
        exit();
    }
    
    // CHECK FLASH SALE
    // FLASH SALE - Prepared Statement
    $fs_row = gio_chot_dang_ap_dung($conn, $id);
    if ($fs_row) {
        $discount_p = (float)$fs_row['gia_khuyen_mai'];
        $orig_p = (float)$tour['gia'];
        if ($discount_p > 0 && $discount_p < $orig_p) {
            $tour['OriginalPrice'] = $orig_p;
            $tour['gia'] = $discount_p;
            $tour['is_flash_sale'] = true;
            $tour['FlashSaleEnd'] = $fs_row['ngay_ket_thuc'];
            $tour['FlashQuota'] = $fs_row['so_suat'];
            $tour['FlashSold'] = $fs_row['da_ban'];
        }
    }
} else { 
    header("Location: index.php"); 
    exit(); 
}

$is_fixed_date = false;
$fixed_date_value = "";
$schedule = trim((string)$tour['lich_khoi_hanh_cu']);
$is_expired = false; // Biến cờ hiệu kiểm tra hết hạn

// ── Lịch khởi hành CHÍNH THỨC (admin tạo): tour có lịch này thì khách chọn một trong các ngày; giá/chỗ tính theo từng ngày ──
$gia_thuong = isset($tour['OriginalPrice']) ? (float)$tour['OriginalPrice'] : (float)$tour['gia'];   // giá bán thường (trước giờ chót)
$fs_con = !empty($tour['is_flash_sale']) ? max(0, (int)$tour['FlashQuota'] - (int)$tour['FlashSold']) : null;
$deps = [];
foreach (lich_chinh_thuc_ds($conn, $id) as $d) {
    $goc = ($d['gia_nguoi_lon'] !== null && (float)$d['gia_nguoi_lon'] > 0) ? (float)$d['gia_nguoi_lon'] : $gia_thuong;
    $ban = (!empty($tour['is_flash_sale']) && (float)$tour['gia'] < $goc) ? (float)$tour['gia'] : $goc;   // giờ chót chỉ áp dụng khi thấp hơn
    $con = max(0, (int)$d['so_cho'] - (int)$d['da_dat']);
    $deps[$d['ngay_khoi_hanh']] = ['ngay' => $d['ngay_khoi_hanh'], 'con_lai' => $con, 'goc' => (int)round($goc), 'gia' => (int)round($ban),
                                   'max' => ($fs_con !== null && $ban < $goc) ? min($con, $fs_con) : $con];
}
$co_lich = count($deps) > 0;

// Ngày đang chọn: ?ngay= hợp lệ → ngày đã nhập trước đó (khi form báo lỗi) → ngày gần nhất còn chỗ
$ngay_chon = '';
if ($co_lich) {
    foreach ([(string)($_GET['ngay'] ?? ''), (string)($_SESSION['booking_old']['departure_date'] ?? '')] as $thu) {
        if ($thu !== '' && isset($deps[$thu]) && $deps[$thu]['con_lai'] > 0) { $ngay_chon = $thu; break; }
    }
    if ($ngay_chon === '') { foreach ($deps as $k => $d) { if ($d['con_lai'] > 0) { $ngay_chon = $k; break; } } }
}

// Số chỗ còn lại = sức chứa tối đa - tổng khách của các đơn chưa hủy (cùng cách tính với process_booking.php)
$tour_capacity = (isset($tour['so_cho_toi_da']) && (int)$tour['so_cho_toi_da'] > 0) ? (int)$tour['so_cho_toi_da'] : 10;
$seats_booked = 0;
if ($co_lich) {
    $sel = $ngay_chon !== '' ? $deps[$ngay_chon] : null;
    $seats_left = $sel ? $sel['con_lai'] : 0;
    $max_allowed = $sel ? $sel['max'] : 0;
    if ($sel) { $tour['gia'] = $sel['gia']; if ($sel['goc'] > $sel['gia']) { $tour['OriginalPrice'] = $sel['goc']; } else { unset($tour['OriginalPrice']); $tour['is_flash_sale'] = false; } }
} else {
    // Tour chưa có lịch chính thức: giữ cách cũ (ngày cố định d/m/Y hoặc khách tự chọn ngày)
    if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $schedule)) {
        $date_parts = explode('/', $schedule);
        $fixed_date_value = sprintf('%04d-%02d-%02d', (int)$date_parts[2], (int)$date_parts[1], (int)$date_parts[0]);
        $is_fixed_date = true;
        if (strtotime($fixed_date_value) < strtotime(date('Y-m-d'))) { $is_expired = true; }   // KIỂM TRA NGÀY HẾT HẠN
    }
    if ($is_fixed_date) {
        $lich_row = lich_tu_sinh_chi_tiet($conn, $id, $fixed_date_value);
        if ($lich_row) {
            $tour_capacity = (int)$lich_row['so_cho'];
            $seats_booked = (int)$lich_row['da_dat'];
            if ($lich_row['trang_thai'] !== 'hoat_dong') { $seats_booked = $tour_capacity; }
        }
    }
    $seats_left = max(0, $tour_capacity - (int)$seats_booked);
    $max_allowed = $seats_left;
    if ($fs_con !== null) { $max_allowed = min($max_allowed, $fs_con); }
}
$is_sold_out = ($max_allowed <= 0);

// Voucher trong ví, tour liên quan, trạng thái yêu thích (hiển thị)
$uid_ct = (int)($_SESSION['ma_nguoi_dung'] ?? 0);
$vi_vc = array_values(array_filter($uid_ct ? voucher_trong_vi($uid_ct) : [], fn($r) => $r['dung_duoc']));
$da_tim = $uid_ct ? in_array($id, yeu_thich_ids($uid_ct), true) : false;
$lien_quan = tour_lay($conn, 't.ma_tour <> ? AND (t.ma_diem_den = ? OR t.mien = ?)', 'iis', [$id, (int)($tour['ma_diem_den'] ?? 0), (string)($tour['mien'] ?? '')],
                      '(t.ma_diem_den = ' . (int)($tour['ma_diem_den'] ?? 0) . ') DESC, t.ma_tour DESC', 4);
if ($uid_ct) { $yt_ids = array_flip(yeu_thich_ids($uid_ct)); foreach ($lien_quan as &$lq) { $lq['_da_yeu_thich'] = isset($yt_ids[(int)$lq['ma_tour']]); } unset($lq); }

// Lỗi/giá trị cũ do process_booking.php lưu lại khi dữ liệu không hợp lệ
$bk_err = $_SESSION['booking_errors'] ?? [];
$bk_old = $_SESSION['booking_old'] ?? [];
unset($_SESSION['booking_errors'], $_SESSION['booking_old']);

/* ─────────── ĐẶT TOUR 4 BƯỚC: detail.php?id=…&buoc=1..4 (không có buoc = trang giới thiệu tour) ───────────
 * 1 Chọn ngày -> 2 Nhập thông tin -> 3 Thanh toán -> 4 Hoàn tất. Thông tin bước 2 nhớ trong phiên; đơn chỉ được tạo (và giữ chỗ)
 * khi khách xác nhận ở bước 3 (process_booking.php). Mọi số tiền hiển thị ở đây đều tính lại ở máy chủ. */
require_once APP_PATH . '/Services/VnpayService.php';
$buoc = (int)($_GET['buoc'] ?? 0);
if ($buoc < 1 || $buoc > 4) { $buoc = 0; }
$url_buoc = function (int $b, string $ngay = '') use ($id): string {
    return 'detail.php?id=' . $id . '&buoc=' . $b . ($ngay !== '' ? '&ngay=' . rawurlencode($ngay) : '');
};
$url_hien_tai = 'detail.php?' . http_build_query(array_intersect_key($_GET, array_flip(['id', 'buoc', 'ngay', 'don'])));
$pct_tre = (int)($tour['phan_tram_gia_tre_em'] ?? 70);
$pct_eb = (int)($tour['phan_tram_gia_em_be'] ?? 0);
$tuoi_tre_tu = (int)(cai_dat_lay('tuoi_tre_em_tu') ?? 2);
$tuoi_tre_den = (int)(cai_dat_lay('tuoi_tre_em_den') ?? 11);
$tt_ngay = ''; $tt_cho = 0;
$goi_y_khach_san_url = null; $goi_y_ve_may_bay_url = null; $goi_y_so_dem = 1;
$gia_ap = (int)round((float)$tour['gia']); $goc_ap = $gia_ap;
$luu = null; $don = null; $ho_so = ['ho_ten' => '', 'email' => '', 'so_dien_thoai' => '']; $vk_xem = null; $pt_kha_dung = []; $thong_bao_don = '';
$ngay_hop_le = fn(string $s): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && ($d = DateTime::createFromFormat('!Y-m-d', $s)) && $d->format('Y-m-d') === $s;

if ($buoc > 0) {
    $luu_phien = $_SESSION['dat_tour'][$id] ?? null;
    if (is_array($luu_phien) && (time() - (int)($luu_phien['luc'] ?? 0)) <= 90 * 60) { $luu = $luu_phien; }

    if ($buoc === 4) {
        // Bước 4: hiển thị đơn vừa tạo (chỉ chủ đơn mới xem được)
        $don_id = (int)($_GET['don'] ?? 0);
        if ($uid_ct > 0 && $don_id > 0) {
            $don = don_tour_chi_tiet_cua_khach($conn, $don_id, $uid_ct, $id);
        }
        if ($uid_ct > 0 && !$don) { header('Location: my_bookings.php'); exit(); }
        $thong_bao_don = (string)($_SESSION['booking_notice'] ?? '');
        unset($_SESSION['booking_notice']);
    } else {
        // Chỗ còn lại (đã trừ suất giờ chót) của một ngày bất kỳ
        $cho_con_ngay = function (string $ngay) use ($co_lich, $deps, $conn, $id, $tour_capacity, $fs_con): int {
            if ($co_lich) { return isset($deps[$ngay]) ? (int)$deps[$ngay]['max'] : 0; }
            $r = lich_tu_sinh_chi_tiet($conn, $id, $ngay);
            $con = $r ? ($r['trang_thai'] === 'hoat_dong' ? max(0, (int)$r['so_cho'] - (int)$r['da_dat']) : 0) : $tour_capacity;
            return $fs_con !== null ? min($con, $fs_con) : $con;
        };
        // Ngày đang chọn: bước 3 lấy đúng ngày đã lưu ở bước 2; các bước khác lấy ?ngay= → ngày nhập lỗi gần nhất → ngày đã lưu
        $ung_vien = ($buoc === 3 && $luu) ? [(string)$luu['ngay']] : [(string)($_GET['ngay'] ?? ''), (string)($bk_old['departure_date'] ?? ''), (string)($luu['ngay'] ?? '')];
        if ($co_lich) {
            foreach ($ung_vien as $c) { if ($c !== '' && isset($deps[$c]) && $deps[$c]['con_lai'] > 0) { $tt_ngay = $c; break; } }
            if ($tt_ngay === '' && $buoc === 1) { $tt_ngay = $ngay_chon; }
        } elseif ($is_fixed_date) {
            $tt_ngay = $is_expired ? '' : $fixed_date_value;
        } else {
            foreach ($ung_vien as $c) { if ($c !== '' && $ngay_hop_le($c) && $c >= date('Y-m-d')) { $tt_ngay = $c; break; } }
        }
        if ($tt_ngay !== '') {
            $tt_cho = $cho_con_ngay($tt_ngay);
            if ($co_lich) { $gia_ap = (int)$deps[$tt_ngay]['gia']; $goc_ap = (int)$deps[$tt_ngay]['goc']; }
            else { $goc_ap = (int)round((float)($tour['OriginalPrice'] ?? $tour['gia'])); }
        }
        if ($buoc === 1 && $tt_ngay !== '' && $ngay_hop_le($tt_ngay)) {
            $goi_y_so_dem = max(1, min(30, (int)($tour['so_dem'] ?? 0)));
            $so_khach_lon = max(1, (int)($luu['nl'] ?? 2));
            $ten_diem_den = trim((string)($tour['diem_den'] ?? ''));
            if ($ten_diem_den !== '') {
                $goi_y_khach_san_url = 'hotels.php?' . http_build_query([
                    'destination' => $ten_diem_den,
                    'checkin'     => $tt_ngay,
                    'checkout'    => (new DateTimeImmutable($tt_ngay))->modify("+{$goi_y_so_dem} days")->format('Y-m-d'),
                    'guests'      => $so_khach_lon,
                ]);
            }
            if (!empty($tour['ma_diem_den'])) {
                $r_sb = tour_q($conn, 'SELECT ma_san_bay_gan_nhat FROM diem_den WHERE ma_diem_den = ?', 'i', [(int)$tour['ma_diem_den']]);
                $ma_sb = trim((string)($r_sb[0]['ma_san_bay_gan_nhat'] ?? ''));
                if ($ma_sb !== '') {
                    $goi_y_ve_may_bay_url = 'flights.php?' . http_build_query([
                        'to'     => $ma_sb,
                        'depart' => $tt_ngay,
                    ]);
                }
            }
        }
        if ($buoc >= 2 && $tt_ngay === '') {
            // Ngày vừa chọn đã hết chỗ (khách khác đặt trước): giữ lại thông báo để bước 1 hiển thị, không lặng lẽ quay về
            if ($bk_err) { $_SESSION['booking_errors'] = ['departure_date' => 'Ngày bạn chọn vừa hết chỗ (có khách khác đặt trước). Vui lòng chọn ngày khác.']; }
            header('Location: ' . $url_buoc(1)); exit();
        }

        if ($buoc === 2 && $uid_ct > 0) {
            // Gợi ý thông tin liên hệ từ hồ sơ tài khoản
            $ho_so = array_merge($ho_so, array_map('strval', nguoi_dung_ho_so_lien_he($conn, $uid_ct)));
        }
        if ($buoc === 3) {
            if (!$luu) { header('Location: ' . $url_buoc(2, $tt_ngay)); exit(); }
            if ((int)$luu['nl'] + (int)$luu['te'] > $tt_cho) {
                $_SESSION['booking_errors'] = ['adults' => $tt_cho > 0 ? 'Ngày này chỉ còn ' . $tt_cho . ' chỗ. Vui lòng giảm số khách.' : 'Ngày này đã hết chỗ.'];
                header('Location: ' . $url_buoc(2, $tt_ngay)); exit();
            }
            if ($luu['voucher'] !== '' && $uid_ct > 0) {
                $tong_xem = tinh_tien_don((float)$gia_ap, $pct_tre, $pct_eb, (int)$luu['nl'], (int)$luu['te'], (int)$luu['eb'])['tong'];
                $vk_xem = voucher_kiem_tra(pdo(), (string)$luu['voucher'], $uid_ct, $tong_xem, false);
            }
            // Chỉ hiện phương thức đã cấu hình thật
            $pt_kha_dung = ['Tiền mặt' => true, 'VNPay' => vnpay_is_configured(), 'Chuyển khoản' => false];
            $pt_kha_dung['Chuyển khoản'] = tai_khoan_chuyen_khoan_mac_dinh_co($conn);
        }
    }
}

// Giao diện: Views/site/detail.php
require VIEW_PATH . '/site/detail.php';
