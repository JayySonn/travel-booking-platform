<?php
/**
 * app/Services/VoucherService.php — TẦNG NGHIỆP VỤ — kiểm tra, áp dụng, lưu mã giảm giá.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/** Chuẩn hóa mã nhập vào: bỏ khoảng trắng, viết HOA; hợp lệ = chữ HOA + số, 4–20 ký tự. @return string|null null nếu sai định dạng */
function voucher_chuan_hoa(string $raw): ?string
{
    $m = strtoupper(preg_replace('/\s+/', '', trim($raw)) ?? '');
    return preg_match(VRules::COUPON_REGEX, $m) ? $m : null;
}

/** Số tiền giảm của một voucher (dòng ma_giam_gia) cho đơn $tong: phần trăm tối đa 90%, không vượt tổng đơn, không âm. */
function voucher_giam(array $v, int $tong): int
{
    $giam = ($v['loai_giam'] === 'phan_tram') ? (int)floor($tong * min(90, max(0, (int)$v['gia_tri'])) / 100) : (int)$v['gia_tri'];
    return max(0, min($giam, $tong));
}

/**
 * Kiểm tra voucher Ở SERVER cho đơn có tổng tiền $tong. $khoa = true: khóa dòng voucher + phiếu (FOR UPDATE) – dùng trong transaction đặt tour.
 * Điều kiện: đang bật, trong thời hạn, còn lượt, đơn tối thiểu; nếu mã có "phiếu" trong ví của người dùng thì phiếu phải chưa dùng và chưa hết hạn;
 * mã WELCOME chỉ dùng được khi tài khoản đã được tặng (mỗi tài khoản 1 lần).
 * @return array{ok:bool,loi:string,ma_giam_gia:int,giam:int,ma_so:string,phieu:int}
 */
function voucher_kiem_tra(PDO $pdo, string $ma_nhap, int $ma_nguoi_dung, int $tong, bool $khoa = false): array
{
    $fail = fn(string $loi) => ['ok' => false, 'loi' => $loi, 'ma_giam_gia' => 0, 'giam' => 0, 'ma_so' => '', 'phieu' => 0];
    $ma = voucher_chuan_hoa($ma_nhap);
    if ($ma === null) { return $fail('Mã giảm giá gồm chữ HOA và số, từ 4 đến 20 ký tự.'); }
    $v = voucher_tim_theo_ma($pdo, $ma, $khoa);
    if (!$v || (int)$v['trang_thai'] !== 1) { return $fail('Mã giảm giá không tồn tại hoặc đã bị tắt.'); }
    $now = date('Y-m-d H:i:s');
    if ($now < $v['ngay_bat_dau']) { return $fail('Mã giảm giá chưa đến thời gian áp dụng.'); }
    if ($now > $v['ngay_ket_thuc']) { return $fail('Mã giảm giá đã hết hạn.'); }
    if ((int)$v['da_dung'] >= (int)$v['so_luong']) { return $fail('Mã giảm giá đã hết lượt sử dụng.'); }
    if ($tong < (int)$v['don_toi_thieu']) { return $fail('Đơn tối thiểu ' . number_format((int)$v['don_toi_thieu'], 0, ',', '.') . 'đ mới áp dụng được mã này.'); }

    $phieu = voucher_phieu_cua_nguoi_dung($pdo, $ma_nguoi_dung, $v['ma_giam_gia'], $khoa);
    if ($ma === 'WELCOME' && !$phieu) { return $fail('Mã WELCOME chỉ dành cho thành viên mới đã được tặng.'); }
    if ($phieu) {
        if ((int)$phieu['da_su_dung'] === 1) { return $fail('Bạn đã sử dụng mã này rồi.'); }
        if ($phieu['han_dung'] !== null && $now > $phieu['han_dung']) { return $fail('Mã trong ví của bạn đã hết hạn.'); }
    }
    if (!$phieu && (int)($v['cong_khai'] ?? 0) === 1 && voucher_da_dung_trong_don($pdo, (int)$v['ma_giam_gia'], $ma_nguoi_dung)) {
        return $fail('Bạn đã sử dụng mã này rồi.');   // mã công khai chưa lưu vào ví vẫn chỉ dùng một lần cho mỗi tài khoản
    }
    $giam = voucher_giam($v, $tong);
    return ['ok' => true, 'loi' => '', 'ma_giam_gia' => (int)$v['ma_giam_gia'], 'giam' => $giam, 'ma_so' => $ma, 'phieu' => $phieu ? (int)$phieu['ma_phieu_giam_gia_nguoi_dung'] : 0];
}

/** Chữ hiển thị mức giảm: "50%" hoặc "100.000đ". */
function voucher_chu_giam(array $v): string
{
    return $v['loai_giam'] === 'phan_tram' ? (int)$v['gia_tri'] . '%' : number_format((float)$v['gia_tri'], 0, ',', '.') . 'đ';
}

/**
 * Lưu một mã vào ví của người dùng (khách bấm "Lưu" ở thông báo hoặc nhập mã ở trang Ví voucher). Kiểm tra ở server:
 * mã tồn tại, đang bật, trong thời hạn, còn lượt; WELCOME chỉ được tặng khi đăng ký. Phiếu có hạn dùng = ngày kết thúc của mã; mỗi người một phiếu cho mỗi mã.
 * @return array{ok:bool,loi:string,da_co:bool,ma_so:string,ten:string}
 */
function voucher_luu_vao_vi(int $ma_nguoi_dung, string $ma_nhap): array
{
    $kq = fn(bool $ok, string $loi, bool $da_co = false, string $ma = '', string $ten = '') => ['ok' => $ok, 'loi' => $loi, 'da_co' => $da_co, 'ma_so' => $ma, 'ten' => $ten];
    $ma = voucher_chuan_hoa($ma_nhap);
    if ($ma === null) { return $kq(false, 'Mã giảm giá gồm chữ HOA và số, từ 4 đến 20 ký tự.'); }
    try {
        $pdo = pdo();
        $v = voucher_tim_theo_ma($pdo, $ma);
        if (!$v || (int)$v['trang_thai'] !== 1) { return $kq(false, 'Mã giảm giá không tồn tại hoặc đã bị tắt.'); }
        $now = date('Y-m-d H:i:s');
        if ($now < $v['ngay_bat_dau']) { return $kq(false, 'Mã giảm giá chưa đến thời gian áp dụng.'); }
        if ($now > $v['ngay_ket_thuc']) { return $kq(false, 'Mã giảm giá đã hết hạn.'); }
        if ((int)$v['da_dung'] >= (int)$v['so_luong']) { return $kq(false, 'Mã giảm giá đã hết lượt sử dụng.'); }
        if (voucher_phieu_ton_tai($pdo, $ma_nguoi_dung, $v['ma_giam_gia'])) { return $kq(true, '', true, $ma, (string)$v['ten_ma']); }
        if ($ma === 'WELCOME') { return $kq(false, 'Mã WELCOME được tặng tự động khi đăng ký tài khoản mới.'); }
        if (voucher_da_dung_trong_don($pdo, (int)$v['ma_giam_gia'], $ma_nguoi_dung)) { return $kq(false, 'Bạn đã sử dụng mã này rồi.'); }
        voucher_phieu_them($pdo, $ma_nguoi_dung, $v['ma_giam_gia'], $v['ngay_ket_thuc']);
        return $kq(true, '', false, $ma, (string)$v['ten_ma']);
    } catch (Throwable $e) {
        error_log('[voucher_luu_vao_vi] ' . $e->getMessage());
        return $kq(false, MSG_SYSTEM_ERROR);
    }
}
