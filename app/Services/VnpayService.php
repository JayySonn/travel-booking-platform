<?php

date_default_timezone_set('Asia/Ho_Chi_Minh');

/*
 * Cấu hình VNPAY.
 * Ưu tiên biến môi trường để KHÔNG phải lưu khóa thật trong mã nguồn khi triển khai:
 *   VNPAY_TMN_CODE, VNPAY_HASH_SECRET, VNPAY_URL, VNPAY_RETURN_URL, VNPAY_IPN_URL
 * Giá trị mặc định bên dưới là tài khoản SANDBOX (thử nghiệm) đang dùng sẵn trong dự án.
 * Khi lên production phải thay bằng khóa thật qua biến môi trường.
 * Lưu ý: URL ngrok dưới đây chỉ là địa chỉ thử nghiệm, cần đổi theo domain thật.
 */
define('VNPAY_TMN_CODE', getenv('VNPAY_TMN_CODE') ?: 'O0NV5UXB');

define(
    'VNPAY_HASH_SECRET',
    getenv('VNPAY_HASH_SECRET') ?: 'ARFSOWXRNHISXDQLGBLAMJKUOQSZEZSS'
);

define(
    'VNPAY_URL',
    getenv('VNPAY_URL') ?: 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'
);

define(
    'VNPAY_RETURN_URL',
    getenv('VNPAY_RETURN_URL') ?: 'http://localhost:8083/vnpay_return.php'
);

define(
    'VNPAY_IPN_URL',
    getenv('VNPAY_IPN_URL') ?: 'http://localhost:8083/vnpay_ipn.php'
);

function vnpay_is_configured(): bool
{
    return VNPAY_TMN_CODE !== ''
        && VNPAY_HASH_SECRET !== '';
}

function vnpay_build_url(array $inputData): string
{
    ksort($inputData);

    $hashData = '';
    $query = '';
    $i = 0;

    foreach ($inputData as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }

        $encodedKey = urlencode($key);
        $encodedValue = urlencode($value);

        if ($i === 1) {
            $hashData .= '&';
        }

        $hashData .= $encodedKey . '=' . $encodedValue;
        $query .= $encodedKey . '=' . $encodedValue . '&';

        $i = 1;
    }

    $secureHash = hash_hmac(
        'sha512',
        $hashData,
        VNPAY_HASH_SECRET
    );

    return VNPAY_URL
        . '?'
        . $query
        . 'vnp_SecureHash='
        . $secureHash;
}

function vnpay_get_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    return filter_var(
        $ip,
        FILTER_VALIDATE_IP
    )
        ? $ip
        : '127.0.0.1';
}

function vnpay_verify_response(array $params): bool
{
    if (!isset($params['vnp_SecureHash'])) {
        return false;
    }

    $secureHash = $params['vnp_SecureHash'];

    $inputData = [];

    foreach ($params as $key => $value) {
        if (
            strpos($key, 'vnp_') === 0 &&
            $key !== 'vnp_SecureHash' &&
            $key !== 'vnp_SecureHashType'
        ) {
            $inputData[$key] = $value;
        }
    }

    ksort($inputData);

    $hashData = '';
    $i = 0;

    foreach ($inputData as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }

        if ($i === 1) {
            $hashData .= '&';
        }

        $hashData .= urlencode($key) . '=' . urlencode($value);

        $i = 1;
    }

    $calculatedHash = hash_hmac(
        'sha512',
        $hashData,
        VNPAY_HASH_SECRET
    );

    return hash_equals(
        $calculatedHash,
        $secureHash
    );
}

/**
 * Ghi nhận kết quả giao dịch VNPay. DÙNG CHUNG cho vnpay_return.php (khách quay lại) và vnpay_ipn.php (VNPay gọi máy chủ)
 * để hai đường đi luôn cho cùng một kết quả.
 *
 * Quy tắc:
 *  - Chỉ tin dữ liệu khi chữ ký HMAC-SHA512 hợp lệ, đúng mã merchant (vnp_TmnCode) và đúng số tiền của giao dịch đã tạo.
 *  - Chỉ giao dịch có ResponseCode=00 và TransactionStatus=00 mới thành 'Paid'; các kết quả khác chỉ làm giao dịch 'Failed'
 *    (và chỉ khi đang 'Pending'), KHÔNG đổi trạng thái thanh toán của đơn.
 *  - Khóa đơn rồi mới khóa giao dịch (cùng thứ tự với huy_don()) trong một transaction; giao dịch đã 'Paid' thì
 *    không ghi lần hai nên IPN gửi lặp không cộng tiền lại.
 *  - Đơn chỉ chuyển 'Đã thanh toán' khi số tiền giao dịch khớp tổng tiền hiện tại của đơn.
 *
 * @return array{ma:string,msg:string,thanh_cong:bool,ma_don:int,loai:string,so_tien:float}
 *   loai: tour | phong | ve (giao dịch gắn với loại đơn nào); ma_don: mã của đơn thuộc loại đó.
 *   ma: '00' vừa ghi nhận, '02' đã ghi nhận trước đó, '97' sai chữ ký, '01' không có giao dịch,
 *       '04' sai số tiền/merchant, '99' lỗi hệ thống. thanh_cong: VNPay báo giao dịch này thành công.
 */
function vnpay_ghi_nhan_ket_qua(mysqli $conn, array $params): array
{
    $kq = ['ma' => '99', 'msg' => 'Database error', 'thanh_cong' => false, 'ma_don' => 0, 'loai' => 'tour', 'so_tien' => -1.0];

    if (!vnpay_verify_response($params)) {
        $kq['ma'] = '97';
        $kq['msg'] = 'Fail checksum';
        return $kq;
    }

    $txn_ref = trim((string)($params['vnp_TxnRef'] ?? ''));
    if ($txn_ref === '') {
        $kq['ma'] = '01';
        $kq['msg'] = 'Order not found';
        return $kq;
    }

    $vnp_amount = (isset($params['vnp_Amount']) && is_numeric($params['vnp_Amount'])) ? (float)$params['vnp_Amount'] / 100 : -1.0;
    $thanh_cong_vnpay = (($params['vnp_ResponseCode'] ?? '') === '00' && ($params['vnp_TransactionStatus'] ?? '') === '00');
    $ma_gd = (string)($params['vnp_TransactionNo'] ?? '');
    $ma_nh = (string)($params['vnp_BankCode'] ?? '');
    $noi_dung = mb_substr((string)($params['vnp_OrderInfo'] ?? ''), 0, 255);

    if ((string)($params['vnp_TmnCode'] ?? '') !== VNPAY_TMN_CODE) {
        $kq['ma'] = '04';
        $kq['msg'] = 'Invalid merchant';
        return $kq;
    }

    $da_mo_giao_dich = false;
    try {
        // Tìm mã đơn của giao dịch (chưa khóa) để khóa theo thứ tự đơn -> giao dịch
        $st = $conn->prepare('SELECT ma_thanh_toan, ma_don, ma_don_dat_phong, ma_don_ve_may_bay FROM thanh_toan WHERE ma_don_hang = ? LIMIT 1');
        $st->bind_param('s', $txn_ref);
        $st->execute();
        $tim = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$tim) {
            $kq['ma'] = '01';
            $kq['msg'] = 'Order not found';
            return $kq;
        }
        $ma_tt = (int)$tim['ma_thanh_toan'];
        // Giao dịch gắn với đúng một loại đơn: tour, khách sạn hoặc vé máy bay
        $loai = !empty($tim['ma_don_dat_phong']) ? 'phong' : (!empty($tim['ma_don_ve_may_bay']) ? 've' : 'tour');
        $ma_don = (int)($loai === 'phong' ? $tim['ma_don_dat_phong'] : ($loai === 've' ? $tim['ma_don_ve_may_bay'] : $tim['ma_don']));
        $cf = don_cau_hinh($loai);
        if (!$cf || $ma_don <= 0) {
            $kq['ma'] = '01';
            $kq['msg'] = 'Order not found';
            return $kq;
        }
        $kq['ma_don'] = $ma_don;
        $kq['loai'] = $loai;

        $conn->begin_transaction();
        $da_mo_giao_dich = true;

        $st = $conn->prepare("SELECT tong_tien, trang_thai, trang_thai_thanh_toan, da_nha_cho, ly_do_huy FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $st->bind_param('i', $ma_don);
        $st->execute();
        $don = $st->get_result()->fetch_assoc();
        $st->close();

        $st = $conn->prepare('SELECT so_tien, trang_thai FROM thanh_toan WHERE ma_thanh_toan = ? FOR UPDATE');
        $st->bind_param('i', $ma_tt);
        $st->execute();
        $gd = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$don || !$gd) {
            $conn->rollback();
            $kq['ma'] = '01';
            $kq['msg'] = 'Order not found';
            return $kq;
        }

        $so_tien = (float)$gd['so_tien'];
        $kq['so_tien'] = $so_tien;

        if (abs($so_tien - $vnp_amount) > 0.01) {
            $conn->rollback();
            $kq['ma'] = '04';
            $kq['msg'] = 'Invalid amount';
            return $kq;
        }

        // Idempotency: giao dịch đã Paid thì không ghi lần hai
        if ($gd['trang_thai'] === 'Paid') {
            $conn->rollback();
            $kq['ma'] = '02';
            $kq['msg'] = 'Order already confirmed';
            $kq['thanh_cong'] = $thanh_cong_vnpay;
            return $kq;
        }

        if ($thanh_cong_vnpay) {
            $ngay_tt = date('Y-m-d H:i:s');
            $pd = (string)($params['vnp_PayDate'] ?? '');
            if (strlen($pd) === 14 && ctype_digit($pd)) {
                $ngay_tt = substr($pd, 0, 4) . '-' . substr($pd, 4, 2) . '-' . substr($pd, 6, 2) . ' '
                         . substr($pd, 8, 2) . ':' . substr($pd, 10, 2) . ':' . substr($pd, 12, 2);
            }

            $khop_don = abs((float)$don['tong_tien'] - $so_tien) <= 0.01;
            $ghi_chu = null;
            // Thanh toán đến SAU khi yêu cầu giữ chỗ đã hết hạn / bị hủy: nếu còn chỗ thì khôi phục đơn, hết chỗ thì để đối soát/hoàn tiền
            $khoi_phuc = false;
            if ($khop_don && $don['trang_thai'] === 'Đã hủy' && (int)$don['da_nha_cho'] === 1
                && preg_match('/^(Hết hạn giữ chỗ|Khách hủy thanh toán|Khách tự hủy yêu cầu)/u', (string)$don['ly_do_huy'])) {
                $khoi_phuc = vnpay_khoi_phuc_don_het_han($conn, $loai, $ma_don);
            }
            if (!$khop_don) {
                $ghi_chu = 'Số tiền giao dịch khác tổng tiền hiện tại của đơn (đơn đã sửa sau khi tạo giao dịch). Cần đối soát hoặc hoàn tiền thủ công.';
            } elseif ($khoi_phuc) {
                $ghi_chu = 'Thanh toán đến sau khi hết hạn giữ chỗ; đơn đã được khôi phục vì vẫn còn chỗ.';
            } elseif ($don['trang_thai'] === 'Đã hủy') {
                $ghi_chu = 'Thanh toán đến muộn: đơn đã hủy và không còn chỗ (hoặc bị hủy thủ công). Cần hoàn tiền hoặc liên hệ khách hàng.';
            }

            $st = $conn->prepare("UPDATE thanh_toan
                                  SET trang_thai = 'Paid', ma_giao_dich = ?, ma_giao_dich_doi_tac = ?, ma_ngan_hang = ?,
                                      noi_dung_giao_dich = ?, thoi_gian_thanh_toan = ?, ly_do_loi = ?, ngay_cap_nhat = NOW()
                                  WHERE ma_thanh_toan = ? AND trang_thai <> 'Paid'");
            $st->bind_param('ssssssi', $ma_gd, $ma_gd, $ma_nh, $noi_dung, $ngay_tt, $ghi_chu, $ma_tt);
            $st->execute();
            $st->close();

            // Đã nhận tiền: đơn tạm trở thành đơn thật, chờ nhân viên xác nhận
            $st = $conn->prepare("UPDATE {$cf['bang']} SET trang_thai = 'Chờ xác nhận', han_giu_cho = NULL
                                  WHERE {$cf['khoa']} = ? AND trang_thai = '" . TT_CHO_THANH_TOAN . "'");
            $st->bind_param('i', $ma_don);
            $st->execute();
            $st->close();

            // Đơn chỉ thành "Đã thanh toán" khi số tiền khớp và đang chưa thanh toán (không đè trạng thái Hoàn tiền)
            if ($khop_don) {
                $st = $conn->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Đã thanh toán'
                                      WHERE {$cf['khoa']} = ? AND trang_thai_thanh_toan = 'Chưa thanh toán'");
                $st->bind_param('i', $ma_don);
                $st->execute();
                $st->close();
            }
        } else {
            // Thất bại / khách hủy / hết hạn: chỉ đánh dấu giao dịch đang chờ là Failed, đơn giữ nguyên trạng thái thanh toán
            $tt_moi = ((string)($params['vnp_ResponseCode'] ?? '') === '24') ? 'Cancelled' : 'Failed';   // 24 = khách chủ động hủy ở VNPay
            $ly_do = 'VNPay ResponseCode=' . (string)($params['vnp_ResponseCode'] ?? '') . ', TransactionStatus=' . (string)($params['vnp_TransactionStatus'] ?? '');
            $st = $conn->prepare("UPDATE thanh_toan
                                  SET trang_thai = ?, ma_giao_dich = ?, ma_giao_dich_doi_tac = ?, ma_ngan_hang = ?,
                                      noi_dung_giao_dich = ?, ly_do_loi = ?, ngay_cap_nhat = NOW()
                                  WHERE ma_thanh_toan = ? AND trang_thai = 'Pending'");
            $st->bind_param('ssssssi', $tt_moi, $ma_gd, $ma_gd, $ma_nh, $noi_dung, $ly_do, $ma_tt);
            $st->execute();
            $st->close();
        }

        $conn->commit();
        $kq['ma'] = '00';
        $kq['msg'] = 'Confirm Success';
        $kq['thanh_cong'] = $thanh_cong_vnpay;
        return $kq;
    } catch (Throwable $e) {
        if ($da_mo_giao_dich) {
            try { $conn->rollback(); } catch (Throwable $e2) { /* bỏ qua */ }
        }
        error_log('[vnpay_ghi_nhan_ket_qua] ' . $e->getMessage());
        $kq['ma'] = '99';
        $kq['msg'] = 'Database error';
        return $kq;
    }
}

/**
 * Khôi phục đơn đã bị hủy do hết hạn giữ chỗ khi VNPay xác nhận thanh toán thành công đến muộn (gọi TRONG transaction của
 * vnpay_ghi_nhan_ket_qua, đơn đã được khóa FOR UPDATE). Chỉ khôi phục khi vẫn còn chỗ:
 *  - tour: đủ chỗ ở lịch khởi hành + đủ suất Tour Giờ Chót (nếu đơn có); voucher được tính lại lượt dùng nếu còn lượt.
 *  - khách sạn: phòng không giới hạn số lượng hoặc còn đủ phòng trong khoảng ngày; vé máy bay: không giới hạn chỗ.
 * @return bool true nếu đã khôi phục (đơn về 'Chờ xác nhận'); false nếu hết chỗ, cần đối soát/hoàn tiền.
 */
function vnpay_khoi_phuc_don_het_han(mysqli $conn, string $loai, int $ma_don): bool
{
    $khoi_phuc = "UPDATE %s SET trang_thai = 'Chờ xác nhận', da_nha_cho = 0, ngay_huy = NULL, ly_do_huy = NULL, han_giu_cho = NULL WHERE %s = ?";
    if ($loai === 'tour') {
        $st = $conn->prepare('SELECT ma_nguoi_dung, ma_lich_khoi_hanh, so_nguoi_lon, so_tre_em, so_nguoi, ma_giam_gia, giam_voucher FROM don_dat_tour WHERE ma_don = ?');
        $st->bind_param('i', $ma_don);
        $st->execute();
        $o = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$o) { return false; }
        $cho = (int)$o['so_nguoi_lon'] + (int)$o['so_tre_em'];
        if ($cho <= 0) { $cho = (int)$o['so_nguoi']; }
        $ma_lich = (int)$o['ma_lich_khoi_hanh'];
        if ($ma_lich > 0) {
            $st = $conn->prepare('SELECT so_cho, da_dat FROM lich_khoi_hanh WHERE ma_lich_khoi_hanh = ? FOR UPDATE');
            $st->bind_param('i', $ma_lich);
            $st->execute();
            $l = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$l || (int)$l['da_dat'] + $cho > (int)$l['so_cho']) { return false; }
        }
        $gc = $conn->prepare('SELECT d.ma_gio_chot, d.so_suat AS so_don, f.so_suat, f.da_ban FROM don_tour_gio_chot d JOIN tour_gio_chot f ON f.ma_gio_chot = d.ma_gio_chot WHERE d.ma_don = ? FOR UPDATE');
        $gc->bind_param('i', $ma_don);
        $gc->execute();
        $ds_gc = $gc->get_result()->fetch_all(MYSQLI_ASSOC);
        $gc->close();
        foreach ($ds_gc as $g) {
            if ((int)$g['da_ban'] + (int)$g['so_don'] > (int)$g['so_suat']) { return false; }
        }
        // Đủ chỗ: giữ lại chỗ, suất, voucher rồi mở lại đơn
        if ($ma_lich > 0) {
            $up = $conn->prepare('UPDATE lich_khoi_hanh SET da_dat = da_dat + ? WHERE ma_lich_khoi_hanh = ?');
            $up->bind_param('ii', $cho, $ma_lich);
            $up->execute();
            $up->close();
        }
        foreach ($ds_gc as $g) {
            $up = $conn->prepare('UPDATE tour_gio_chot SET da_ban = da_ban + ? WHERE ma_gio_chot = ?');
            $so = (int)$g['so_don']; $mg = (int)$g['ma_gio_chot'];
            $up->bind_param('ii', $so, $mg);
            $up->execute();
            $up->close();
        }
        if (!empty($o['ma_giam_gia']) && (int)$o['giam_voucher'] > 0) {
            $mgg = (int)$o['ma_giam_gia']; $nd = (int)$o['ma_nguoi_dung'];
            $up = $conn->prepare('UPDATE ma_giam_gia SET da_dung = da_dung + 1 WHERE ma_giam_gia = ? AND da_dung < so_luong');
            $up->bind_param('i', $mgg);
            $up->execute();
            $up->close();
            $up = $conn->prepare('UPDATE phieu_giam_gia_nguoi_dung SET da_su_dung = 1, ngay_su_dung = NOW() WHERE ma_nguoi_dung = ? AND ma_giam_gia = ? AND da_su_dung = 0');
            $up->bind_param('ii', $nd, $mgg);
            $up->execute();
            $up->close();
        }
        $up = $conn->prepare(sprintf($khoi_phuc, 'don_dat_tour', 'ma_don'));
        $up->bind_param('i', $ma_don);
        $up->execute();
        $ok = $up->affected_rows > 0;
        $up->close();
        return $ok;
    }
    if ($loai === 'phong') {
        $st = $conn->prepare('SELECT b.ma_phong_khach_san, b.so_phong, b.ngay_nhan_phong, b.ngay_tra_phong, r.so_luong_phong FROM don_dat_phong b JOIN phong_khach_san r ON r.ma_phong_khach_san = b.ma_phong_khach_san WHERE b.ma_don_dat_phong = ? FOR UPDATE');
        $st->bind_param('i', $ma_don);
        $st->execute();
        $o = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$o) { return false; }
        if ($o['so_luong_phong'] !== null) {   // NULL = không giới hạn số phòng
            $rid = (int)$o['ma_phong_khach_san'];
            $st = $conn->prepare("SELECT COALESCE(SUM(so_phong), 0) FROM don_dat_phong WHERE ma_phong_khach_san = ? AND trang_thai <> 'Đã hủy' AND da_nha_cho = 0 AND ngay_nhan_phong < ? AND ngay_tra_phong > ?");
            $st->bind_param('iss', $rid, $o['ngay_tra_phong'], $o['ngay_nhan_phong']);
            $st->execute();
            $dang_giu = (int)$st->get_result()->fetch_row()[0];
            $st->close();
            if ($dang_giu + (int)$o['so_phong'] > (int)$o['so_luong_phong']) { return false; }
        }
        $up = $conn->prepare(sprintf($khoi_phuc, 'don_dat_phong', 'ma_don_dat_phong'));
        $up->bind_param('i', $ma_don);
        $up->execute();
        $ok = $up->affected_rows > 0;
        $up->close();
        return $ok;
    }
    $up = $conn->prepare(sprintf($khoi_phuc, 'don_ve_may_bay', 'ma_don_ve_may_bay'));
    $up->bind_param('i', $ma_don);
    $up->execute();
    $ok = $up->affected_rows > 0;
    $up->close();
    return $ok;
}
/**
 * Phương thức thanh toán đang dùng được thật (dùng chung cho đặt khách sạn / vé máy bay).
 * Tiền mặt luôn dùng được; VNPay khi đã cấu hình khóa; Chuyển khoản khi có tài khoản ngân hàng mặc định đang bật.
 * @return array<string,bool>
 */
function phuong_thuc_thanh_toan_kha_dung(mysqli $conn): array
{
    $kq = ['Tiền mặt' => true, 'VNPay' => vnpay_is_configured(), 'Chuyển khoản' => false];
    try {
        $rs = mysqli_query($conn, "SELECT 1 FROM tai_khoan_thanh_toan pa JOIN phuong_thuc_thanh_toan pm ON pa.ma_phuong_thuc_thanh_toan = pm.ma_phuong_thuc_thanh_toan
                                   WHERE pm.ma_so = 'BANK_TRANSFER' AND pm.trang_thai = 1 AND pa.trang_thai = 1 AND pa.mac_dinh = 1 LIMIT 1");
        $kq['Chuyển khoản'] = $rs && mysqli_num_rows($rs) > 0;
        $rs2 = mysqli_query($conn, "SELECT 1 FROM phuong_thuc_thanh_toan WHERE ma_so = 'VNPAY' AND trang_thai = 1 LIMIT 1");
        $kq['VNPay'] = $kq['VNPay'] && $rs2 && mysqli_num_rows($rs2) > 0;
    } catch (Throwable $e) {
        error_log('[phuong_thuc_thanh_toan_kha_dung] ' . $e->getMessage());
    }
    return $kq;
}
