<?php
/**
 * app/Services/PaymentService.php — TẦNG NGHIỆP VỤ — ghi nhận thu tiền, báo chuyển khoản, từ chối, hoàn tiền.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/**
 * Quản trị xác nhận ĐÃ THU TIỀN cho đơn tiền mặt (tại quầy) hoặc chuyển khoản; áp dụng cho cả 3 loại đơn.
 * Ghi một dòng 'Paid' vào thanh_toan (để doanh thu/đối soát thống nhất với VNPay) rồi mới đặt đơn thành 'Đã thanh toán',
 * trong cùng một transaction và sau khi khóa đơn. Đơn VNPay không xác nhận tay: chỉ ghi nhận khi VNPay xác nhận hợp lệ.
 * @return array{ma:string,so_tien:float,phuong_thuc:string}
 *   ma: ok | khong_co | pt (phương thức không xác nhận tay) | huy | doi (đã thanh toán / vừa bị thay đổi) | chua_co_gia | pm | loi
 */
function ghi_nhan_thu_tien(string $loai, int $id, int $ma_quan_tri): array
{
    $kq = ['ma' => 'loi', 'so_tien' => 0.0, 'phuong_thuc' => ''];
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { $kq['ma'] = 'khong_co'; return $kq; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, tong_tien, phuong_thuc_thanh_toan FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $st->execute([$id]);
        $d = $st->fetch();
        if (!$d) { $pdo->rollBack(); $kq['ma'] = 'khong_co'; return $kq; }

        $pt = (string)$d['phuong_thuc_thanh_toan'];
        $kq['phuong_thuc'] = $pt;
        $kq['so_tien'] = (float)$d['tong_tien'];
        $ma_so = ['Tiền mặt' => 'CASH', 'Chuyển khoản' => 'BANK_TRANSFER', 'BANK_TRANSFER' => 'BANK_TRANSFER'][$pt] ?? null;
        $da_tt = $pdo->prepare("SELECT COUNT(*) FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'");
        $da_tt->execute([$id]);

        if ($ma_so === null) { $pdo->rollBack(); $kq['ma'] = 'pt'; return $kq; }
        if ($d['trang_thai'] === 'Đã hủy') { $pdo->rollBack(); $kq['ma'] = 'huy'; return $kq; }
        if (!in_array($d['trang_thai_thanh_toan'], TT_THANH_TOAN_CHUA_THU, true) || (int)$da_tt->fetchColumn() > 0) { $pdo->rollBack(); $kq['ma'] = 'doi'; return $kq; }
        if ((float)$d['tong_tien'] <= 0) { $pdo->rollBack(); $kq['ma'] = 'chua_co_gia'; return $kq; }

        $pm = $pdo->prepare('SELECT ma_phuong_thuc_thanh_toan FROM phuong_thuc_thanh_toan WHERE ma_so = ? LIMIT 1');
        $pm->execute([$ma_so]);
        $ma_pm = $pm->fetchColumn();
        if (!$ma_pm) { $pdo->rollBack(); $kq['ma'] = 'pm'; return $kq; }

        $noi_dung = 'Quản trị #' . $ma_quan_tri . ' xác nhận đã thu ' . ($ma_so === 'CASH' ? 'tiền mặt tại quầy' : 'tiền chuyển khoản');
        // Chuyển khoản mà khách đã báo: chuyển CHÍNH giao dịch đó thành Paid (giữ mã giao dịch / thông tin khách gửi, không tạo dòng trùng).
        // Chưa có (tiền mặt, hoặc quản trị thu thẳng): ghi một giao dịch Paid mới.
        $da_ghi = false;
        if ($ma_so === 'BANK_TRANSFER') {
            $bao = $pdo->prepare("SELECT ma_thanh_toan FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Pending' AND khach_bao_chuyen_luc IS NOT NULL AND ABS(so_tien - ?) < 0.01
                                  ORDER BY ma_thanh_toan DESC LIMIT 1 FOR UPDATE");
            $bao->execute([$id, $d['tong_tien']]);
            $ma_gd_bao = $bao->fetchColumn();
            if ($ma_gd_bao) {
                $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Paid', thoi_gian_thanh_toan = NOW(), xu_ly_luc = NOW(), ma_quan_tri_xu_ly = ?, noi_dung_giao_dich = ?, ly_do_loi = NULL, ngay_cap_nhat = NOW()
                               WHERE ma_thanh_toan = ?")->execute([$ma_quan_tri, $noi_dung, $ma_gd_bao]);
                $da_ghi = true;
            }
        }
        // Các mã QR / giao dịch đang chờ còn lại không còn cần nữa
        $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Cancelled', ngay_cap_nhat = NOW() WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Pending'")->execute([$id]);
        if (!$da_ghi) {
            $ma_don_hang = ($ma_so === 'CASH' ? 'QT' : 'CK') . date('YmdHis') . strtoupper(bin2hex(random_bytes(4))) . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO thanh_toan ({$cf['cot_tt']}, ma_phuong_thuc_thanh_toan, ma_tai_khoan_thanh_toan, ma_don_hang, so_tien, trang_thai, noi_dung_giao_dich, thoi_gian_thanh_toan, xu_ly_luc, ma_quan_tri_xu_ly, ngay_tao, ngay_cap_nhat)
                           VALUES (?, ?, NULL, ?, ?, 'Paid', ?, NOW(), NOW(), ?, NOW(), NOW())")
                ->execute([$id, $ma_pm, $ma_don_hang, $d['tong_tien'], $noi_dung, $ma_quan_tri]);
        }
        // Đã nhận tiền: hết hạn giữ chỗ (không còn bị dọn), đơn tạm (QR / chuyển khoản) vào hàng đợi "Chờ xác nhận"
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Đã thanh toán', han_giu_cho = NULL WHERE {$cf['khoa']} = ? AND trang_thai_thanh_toan IN " . SQL_THANH_TOAN_CHUA_THU)->execute([$id]);
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai = 'Chờ xác nhận' WHERE {$cf['khoa']} = ? AND trang_thai = '" . TT_CHO_THANH_TOAN . "'")->execute([$id]);
        $pdo->commit();
        $kq['ma'] = 'ok';
        return $kq;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[ghi_nhan_thu_tien] ' . $e->getMessage());
        $kq['ma'] = 'loi';
        return $kq;
    }
}

/**
 * Khách bấm "Tôi đã chuyển khoản" (chỉ phương thức Chuyển khoản; VNPay và phương thức khác không đi qua đây).
 * Trong MỘT transaction, sau khi khóa đơn: ghi thời điểm khách báo (+ thông tin chứng minh, không bắt buộc) vào giao dịch Pending,
 * đổi trạng thái thanh toán của đơn thành "Chờ xác nhận thanh toán" (đơn tạm vào hàng đợi "Chờ xác nhận" của quản trị) và gia hạn giữ chỗ
 * tối đa 24 giờ. KHÔNG đổi sang "Đã thanh toán", không tạo đơn mới, không đổi tổng tiền / mã đặt chỗ / thông tin tour.
 * Chỉ báo được MỘT lần cho mỗi giao dịch (đã chờ xác nhận thì từ chối); đã bị từ chối thì được báo lại với giao dịch mới.
 * @return string ok | da_bao | het_han | khong_hop_le
 */
function khach_bao_chuyen_khoan(string $loai, int $id, int $ma_nguoi_dung, ?string $chung_minh = null): string
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0 || $ma_nguoi_dung <= 0) { return 'khong_hop_le'; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, phuong_thuc_thanh_toan, da_nha_cho, han_giu_cho, (han_giu_cho > NOW()) AS con_han
                             FROM {$cf['bang']} WHERE {$cf['khoa']} = ? AND ma_nguoi_dung = ? FOR UPDATE");
        $st->execute([$id, $ma_nguoi_dung]);
        $d = $st->fetch();
        if (!$d || !in_array($d['phuong_thuc_thanh_toan'], ['Chuyển khoản', 'BANK_TRANSFER'], true) || $d['trang_thai'] === 'Đã hủy' || (int)$d['da_nha_cho'] === 1) {
            $pdo->rollBack();
            return 'khong_hop_le';
        }
        if ($d['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN) { $pdo->rollBack(); return 'da_bao'; }
        if (!in_array($d['trang_thai_thanh_toan'], ['Chưa thanh toán', TT_TT_KHONG_HOP_LE], true)) { $pdo->rollBack(); return 'khong_hop_le'; }
        if ($d['han_giu_cho'] !== null && (int)$d['con_han'] !== 1) { $pdo->rollBack(); return 'het_han'; }

        $tx = $pdo->prepare("SELECT ma_thanh_toan FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Pending' AND khach_bao_chuyen_luc IS NULL
                             ORDER BY ma_thanh_toan DESC LIMIT 1 FOR UPDATE");
        $tx->execute([$id]);
        $ma_tx = $tx->fetchColumn();
        if (!$ma_tx) { $pdo->rollBack(); return 'khong_hop_le'; }

        $chung_minh = $chung_minh !== null ? trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $chung_minh), 0, 100)) : null;
        $pdo->prepare("UPDATE thanh_toan SET khach_bao_chuyen_luc = NOW(), ma_giao_dich = COALESCE(?, ma_giao_dich), ngay_cap_nhat = NOW() WHERE ma_thanh_toan = ?")
            ->execute([($chung_minh !== null && $chung_minh !== '') ? $chung_minh : null, $ma_tx]);
        $moi_trang_thai = $d['trang_thai'] === TT_CHO_THANH_TOAN ? 'Chờ xác nhận' : $d['trang_thai'];
        $moi_han = $d['han_giu_cho'] === null ? 'NULL' : 'DATE_ADD(NOW(), INTERVAL 24 HOUR)';
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = ?, trang_thai = ?, han_giu_cho = $moi_han WHERE {$cf['khoa']} = ?")
            ->execute([TT_TT_CHO_XAC_NHAN, $moi_trang_thai, $id]);
        $pdo->commit();
        return 'ok';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[khach_bao_chuyen_khoan] ' . $e->getMessage());
        return 'khong_hop_le';
    }
}

/**
 * Quản trị TỪ CHỐI xác nhận chuyển khoản (không thấy tiền về / sai số tiền / sai nội dung). Trong một transaction:
 * giao dịch khách đã báo thành 'Failed' (kèm lý do, người xử lý, thời điểm), đơn thành "Thanh toán không hợp lệ", đơn tạm trở về
 * "Chờ thanh toán" với 30 phút để khách thanh toán lại (chỗ vẫn được giữ). KHÔNG đánh dấu đã thanh toán.
 * @return string ok | khong_co | huy | doi (không còn ở trạng thái chờ xác nhận) | loi
 */
function tu_choi_thanh_toan(string $loai, int $id, int $ma_quan_tri, string $ly_do = ''): string
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return 'khong_co'; }
    $ly_do = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ly_do), 0, 150));
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, da_nha_cho FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $st->execute([$id]);
        $d = $st->fetch();
        if (!$d) { $pdo->rollBack(); return 'khong_co'; }
        if ($d['trang_thai'] === 'Đã hủy' || (int)$d['da_nha_cho'] === 1) { $pdo->rollBack(); return 'huy'; }
        if ($d['trang_thai_thanh_toan'] !== TT_TT_CHO_XAC_NHAN) { $pdo->rollBack(); return 'doi'; }
        $paid = $pdo->prepare("SELECT COUNT(*) FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'");
        $paid->execute([$id]);
        if ((int)$paid->fetchColumn() > 0) { $pdo->rollBack(); return 'doi'; }

        $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Failed', ly_do_loi = ?, xu_ly_luc = NOW(), ma_quan_tri_xu_ly = ?, ngay_cap_nhat = NOW()
                       WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Pending' AND khach_bao_chuyen_luc IS NOT NULL")
            ->execute(['Quản trị từ chối xác nhận' . ($ly_do !== '' ? ': ' . $ly_do : ''), $ma_quan_tri, $id]);
        if ($d['trang_thai'] === 'Chờ xác nhận') {
            // Đơn tạm về lại bước thanh toán, cho khách 30 phút để chuyển lại
            $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = ?, trang_thai = ?, han_giu_cho = DATE_ADD(NOW(), INTERVAL " . GIU_CHO_PHUT . " MINUTE) WHERE {$cf['khoa']} = ?")
                ->execute([TT_TT_KHONG_HOP_LE, TT_CHO_THANH_TOAN, $id]);
        } else {
            $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = ? WHERE {$cf['khoa']} = ?")->execute([TT_TT_KHONG_HOP_LE, $id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[tu_choi_thanh_toan] ' . $e->getMessage());
        return 'loi';
    }
    ghi_nhat_ky('tu_choi_thanh_toan', 'don_' . $loai, $id, null, ['ly_do' => $ly_do]);
    return 'ok';
}

/**
 * Đơn khách đã HỦY sau khi báo chuyển khoản, quản trị đối chiếu thấy ĐÃ NHẬN TIỀN: giao dịch thành 'Paid', đơn (vẫn 'Đã hủy', chỗ đã trả)
 * thành "Đã thanh toán" để vào hàng đợi "Đơn hủy chưa hoàn" ở trang Hủy tour & hoàn tiền, nơi quản trị chọn số tiền hoàn và chuyển trả khách.
 * @return array{ma:string,so_tien:float} ma: ok | khong_co | doi (đã được xử lý / không phải loại đơn này) | loi
 */
function ghi_nhan_tien_don_khach_huy(string $loai, int $id, int $ma_quan_tri): array
{
    $kq = ['ma' => 'loi', 'so_tien' => 0.0];
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { $kq['ma'] = 'khong_co'; return $kq; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        [$ma, $g] = don_khach_huy_khoa_giao_dich($pdo, $cf, $id);
        if ($ma !== 'ok') { $pdo->rollBack(); $kq['ma'] = $ma; return $kq; }
        $noi_dung = 'Quản trị #' . $ma_quan_tri . ' xác nhận đã nhận tiền chuyển khoản của đơn khách đã hủy (chờ hoàn tiền)';
        $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Paid', thoi_gian_thanh_toan = NOW(), xu_ly_luc = NOW(), ma_quan_tri_xu_ly = ?, noi_dung_giao_dich = ?, ly_do_loi = NULL, ngay_cap_nhat = NOW() WHERE ma_thanh_toan = ?")
            ->execute([$ma_quan_tri, $noi_dung, $g['ma_thanh_toan']]);
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Đã thanh toán' WHERE {$cf['khoa']} = ?")->execute([$id]);
        $pdo->commit();
        $kq['ma'] = 'ok';
        $kq['so_tien'] = (float)$g['so_tien'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[ghi_nhan_tien_don_khach_huy] ' . $e->getMessage());
        return $kq;
    }
    ghi_nhat_ky('thu_tien_don_khach_huy', 'don_' . $loai, $id, null, ['so_tien' => $kq['so_tien']]);
    return $kq;
}

/**
 * Đơn khách đã HỦY sau khi báo chuyển khoản, quản trị đối chiếu KHÔNG thấy tiền về: đóng giao dịch ('Failed', ghi người xử lý) và đưa đơn về
 * "Chưa thanh toán" như mọi đơn hủy chưa thu tiền. Không còn gì phải hoàn. @return string ok | khong_co | doi | loi
 */
function dong_giao_dich_don_khach_huy(string $loai, int $id, int $ma_quan_tri): string
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return 'khong_co'; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        [$ma, $g] = don_khach_huy_khoa_giao_dich($pdo, $cf, $id);
        if ($ma !== 'ok') { $pdo->rollBack(); return $ma; }
        $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Failed', ly_do_loi = ?, xu_ly_luc = NOW(), ma_quan_tri_xu_ly = ?, ngay_cap_nhat = NOW() WHERE ma_thanh_toan = ?")
            ->execute(['Khách đã hủy đơn; quản trị không nhận được tiền chuyển khoản', $ma_quan_tri, $g['ma_thanh_toan']]);
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Chưa thanh toán' WHERE {$cf['khoa']} = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[dong_giao_dich_don_khach_huy] ' . $e->getMessage());
        return 'loi';
    }
    ghi_nhat_ky('dong_giao_dich_don_khach_huy', 'don_' . $loai, $id);
    return 'ok';
}

/**
 * Quản trị tìm thấy khoản tiền của đơn đã bị TỰ HỦY vì quá hạn (khách đã báo chuyển khoản): ghi nhận đã thu tiền và khôi phục đơn nếu còn chỗ.
 * Một transaction: giao dịch khách báo thành 'Paid' (ghi người xử lý + thời gian), đơn thành "Đã thanh toán"; còn chỗ thì đơn trở lại
 * "Chờ xác nhận" (giữ lại chỗ / suất / voucher), hết chỗ thì đơn vẫn "Đã hủy" kèm ghi chú cần hoàn tiền hoặc xếp lại cho khách.
 * @return array{ma:string,so_tien:float} ma: ok (đã khôi phục) | het_cho (đã ghi nhận tiền nhưng hết chỗ) | khong_hop_le | loi
 */
function khoi_phuc_va_thu_tien(string $loai, int $id, int $ma_quan_tri): array
{
    global $conn;
    $kq = ['ma' => 'loi', 'so_tien' => 0.0];
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0 || !($conn instanceof mysqli)) { $kq['ma'] = 'khong_hop_le'; return $kq; }
    require_once APP_PATH . '/Services/VnpayService.php';
    $mo = false;
    try {
        $conn->begin_transaction(); $mo = true;
        $st = $conn->prepare("SELECT trang_thai, da_nha_cho, ly_do_huy, tong_tien, phuong_thuc_thanh_toan, trang_thai_thanh_toan FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $st->bind_param('i', $id); $st->execute();
        $d = $st->get_result()->fetch_assoc(); $st->close();
        $hop_le = $d && $d['trang_thai'] === 'Đã hủy' && (int)$d['da_nha_cho'] === 1 && strpos((string)$d['ly_do_huy'], 'Hết hạn giữ chỗ') === 0
                  && in_array($d['phuong_thuc_thanh_toan'], ['Chuyển khoản', 'BANK_TRANSFER'], true) && in_array($d['trang_thai_thanh_toan'], TT_THANH_TOAN_CHUA_THU, true);
        if (!$hop_le) { $conn->rollback(); $kq['ma'] = 'khong_hop_le'; return $kq; }
        $st = $conn->prepare("SELECT COUNT(*) FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'");
        $st->bind_param('i', $id); $st->execute();
        $da_paid = (int)$st->get_result()->fetch_row()[0]; $st->close();
        $st = $conn->prepare("SELECT ma_thanh_toan, so_tien FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND khach_bao_chuyen_luc IS NOT NULL ORDER BY ma_thanh_toan DESC LIMIT 1 FOR UPDATE");
        $st->bind_param('i', $id); $st->execute();
        $gd = $st->get_result()->fetch_assoc(); $st->close();
        if ($da_paid > 0 || !$gd || abs((float)$gd['so_tien'] - (float)$d['tong_tien']) > 0.01) { $conn->rollback(); $kq['ma'] = 'khong_hop_le'; return $kq; }
        $kq['so_tien'] = (float)$d['tong_tien'];

        $khoi_phuc = vnpay_khoi_phuc_don_het_han($conn, $loai, $id);
        $ghi_chu = $khoi_phuc ? null : 'Quản trị xác nhận đã nhận tiền nhưng đơn đã hết hạn và không còn chỗ. Cần hoàn tiền hoặc xếp lại chuyến cho khách.';
        $noi_dung = 'Quản trị #' . $ma_quan_tri . ' xác nhận đã thu tiền chuyển khoản sau khi đơn quá hạn';
        $ma_gd = (int)$gd['ma_thanh_toan'];
        $st = $conn->prepare("UPDATE thanh_toan SET trang_thai = 'Paid', thoi_gian_thanh_toan = NOW(), xu_ly_luc = NOW(), ma_quan_tri_xu_ly = ?, noi_dung_giao_dich = ?, ly_do_loi = ?, ngay_cap_nhat = NOW() WHERE ma_thanh_toan = ?");
        $st->bind_param('issi', $ma_quan_tri, $noi_dung, $ghi_chu, $ma_gd); $st->execute(); $st->close();
        $st = $conn->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Đã thanh toán' WHERE {$cf['khoa']} = ?");
        $st->bind_param('i', $id); $st->execute(); $st->close();
        $conn->commit();
        $kq['ma'] = $khoi_phuc ? 'ok' : 'het_cho';
        return $kq;
    } catch (Throwable $e) {
        if ($mo) { try { $conn->rollback(); } catch (Throwable $e2) { /* bỏ qua */ } }
        error_log('[khoi_phuc_va_thu_tien] ' . $e->getMessage());
        $kq['ma'] = 'loi';
        return $kq;
    }
}

/**
 * Ghi nhận ĐÃ HOÀN TIỀN (sau khi nhân viên hoàn tiền thật cho khách): giao dịch 'Paid' thành 'Refunded' và đơn thành 'Hoàn tiền'
 * trong một transaction. Chỉ áp dụng cho đơn đang 'Đã thanh toán'. @return bool true nếu đã ghi nhận.
 */
function ghi_nhan_hoan_tien(string $loai, int $id): bool
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return false; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT trang_thai_thanh_toan FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $st->execute([$id]);
        if ($st->fetchColumn() !== 'Đã thanh toán') { $pdo->rollBack(); return false; }
        $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Refunded', ngay_cap_nhat = NOW() WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'")->execute([$id]);
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Hoàn tiền' WHERE {$cf['khoa']} = ?")->execute([$id]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[ghi_nhan_hoan_tien] ' . $e->getMessage());
        return false;
    }
}
