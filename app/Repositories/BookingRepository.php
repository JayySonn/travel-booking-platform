<?php
/**
 * app/Repositories/BookingRepository.php — TẦNG DỮ LIỆU — truy vấn đơn đặt (tour / khách sạn / vé), lịch khởi hành, giá áp dụng.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/**
 * Lấy (và khóa FOR UPDATE) dòng lich_khoi_hanh của tour + ngày; chưa có thì tạo với $so_cho_mac_dinh.
 * PHẢI gọi trong transaction, sau khi đã khóa dòng tours (khóa theo thứ tự tour -> đơn -> lịch để tránh deadlock).
 * @return array|null null nếu lịch đã bị hủy/hoàn thành.
 */
function lich_khoa(PDO $pdo, int $ma_tour, string $ngay, int $so_cho_mac_dinh): ?array
{
    $sel = $pdo->prepare('SELECT * FROM lich_khoi_hanh WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND ma_diem_khoi_hanh IS NULL FOR UPDATE');
    $sel->execute([$ma_tour, $ngay]);
    $row = $sel->fetch();
    if (!$row) {
        $pdo->prepare('INSERT INTO lich_khoi_hanh (ma_tour, ngay_khoi_hanh, so_cho, da_dat) VALUES (?, ?, ?, 0)')
            ->execute([$ma_tour, $ngay, max(1, $so_cho_mac_dinh)]);
        $sel->execute([$ma_tour, $ngay]);
        $row = $sel->fetch();
    }
    return ($row && $row['trang_thai'] === 'hoat_dong') ? $row : null;
}

/**
 * Tour đã có lịch khởi hành CHÍNH THỨC (do admin tạo, còn hiệu lực) thì chỉ nhận đúng các ngày trong lịch đó.
 * Tour chưa có lịch chính thức vẫn cho khách tự chọn ngày (hành vi cũ).
 * @return string|null thông báo lỗi nếu $ngay không nằm trong lịch; null nếu hợp lệ
 */
function lich_chinh_thuc_loi(PDO $pdo, int $ma_tour, string $ngay): ?string
{
    $ds = "ma_tour = ? AND do_quan_tri = 1 AND trang_thai = 'hoat_dong' AND ngay_khoi_hanh >= CURDATE()";
    $c = $pdo->prepare("SELECT COUNT(*) FROM lich_khoi_hanh WHERE $ds");
    $c->execute([$ma_tour]);
    if ((int)$c->fetchColumn() === 0) { return null; }
    $d = $pdo->prepare("SELECT 1 FROM lich_khoi_hanh WHERE $ds AND ngay_khoi_hanh = ? LIMIT 1");
    $d->execute([$ma_tour, $ngay]);
    return $d->fetchColumn() ? null : 'Tour này chỉ khởi hành vào các ngày có trong lịch. Vui lòng chọn một ngày khởi hành được liệt kê.';
}
/* ───────────── Đơn khách sạn / vé máy bay: thanh toán chung với đơn tour ───────────── */

/**
 * Ba loại đơn cùng thanh toán qua bảng thanh_toan.
 * 'khoa' = khóa chính của bảng đơn; 'cot_tt' = cột liên kết tương ứng trong thanh_toan. Chỉ dùng tên từ danh sách cố định này
 * khi ghép vào câu SQL (không bao giờ ghép dữ liệu người dùng).
 */
function don_cau_hinh(string $loai): ?array
{
    static $ds = [
        'tour'  => ['bang' => 'don_dat_tour',   'khoa' => 'ma_don',            'cot_tt' => 'ma_don'],
        'phong' => ['bang' => 'don_dat_phong',  'khoa' => 'ma_don_dat_phong',  'cot_tt' => 'ma_don_dat_phong'],
        've'    => ['bang' => 'don_ve_may_bay', 'khoa' => 'ma_don_ve_may_bay', 'cot_tt' => 'ma_don_ve_may_bay'],
    ];
    return $ds[$loai] ?? null;
}

/** Đọc một đơn của đúng người dùng ở dạng thống nhất (id, tong_tien, trang_thai, trang_thai_thanh_toan, phuong_thuc_thanh_toan, ...). */
function don_tai(string $loai, int $id, int $ma_nguoi_dung): ?array
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return null; }
    $tieu_de = [
        'tour'  => '(SELECT t.ten_tour FROM tours t WHERE t.ma_tour = b.ma_tour)',
        'phong' => "(SELECT CONCAT(h.ten_khach_san, ' - ', r.ten_loai_phong) FROM phong_khach_san r JOIN khach_san h ON h.ma_khach_san = r.ma_khach_san WHERE r.ma_phong_khach_san = b.ma_phong_khach_san)",
        've'    => "CONCAT(b.san_bay_di, ' - ', b.san_bay_den)",
    ][$loai];
    $ma_tour = $loai === 'tour' ? 'b.ma_tour' : 'NULL';
    $st = pdo()->prepare("SELECT b.{$cf['khoa']} AS id, b.ma_nguoi_dung, b.tong_tien, b.trang_thai, b.trang_thai_thanh_toan,
                                 b.phuong_thuc_thanh_toan, b.da_nha_cho, b.han_giu_cho, $ma_tour AS ma_tour, $tieu_de AS tieu_de
                          FROM {$cf['bang']} b WHERE b.{$cf['khoa']} = ? AND b.ma_nguoi_dung = ? LIMIT 1");
    $st->execute([$id, $ma_nguoi_dung]);
    $r = $st->fetch();
    if (!$r) { return null; }
    $r['loai'] = $loai;
    $r['cot_tt'] = $cf['cot_tt'];
    return $r;
}

/**
 * Đọc và khóa (FOR UPDATE) đơn do KHÁCH hủy sau khi báo chuyển khoản cùng giao dịch đã báo, trong một transaction đang mở.
 * Dùng chung cho hai hàm xử lý bên dưới. @return array{0:string,1:?array} [mã, giao dịch]; mã 'ok' khi đúng loại đơn này, 'khong_co' | 'doi' khi không.
 */
function don_khach_huy_khoa_giao_dich(PDO $pdo, array $cf, int $id): array
{
    $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, da_nha_cho, ly_do_huy FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
    $st->execute([$id]);
    $d = $st->fetch();
    if (!$d) { return ['khong_co', null]; }
    if ($d['trang_thai'] !== 'Đã hủy' || $d['trang_thai_thanh_toan'] !== TT_TT_CHO_XAC_NHAN || (string)$d['ly_do_huy'] !== LY_DO_HUY_SAU_BAO) { return ['doi', null]; }
    $paid = $pdo->prepare("SELECT COUNT(*) FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'");
    $paid->execute([$id]);
    if ((int)$paid->fetchColumn() > 0) { return ['doi', null]; }
    $gd = $pdo->prepare("SELECT ma_thanh_toan, so_tien FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Pending' AND khach_bao_chuyen_luc IS NOT NULL ORDER BY ma_thanh_toan DESC LIMIT 1 FOR UPDATE");
    $gd->execute([$id]);
    $g = $gd->fetch();
    return $g ? ['ok', $g] : ['doi', null];
}

/** Đã có giao dịch mà khách từng báo "Tôi đã chuyển khoản" (kể cả khi đơn đã bị hủy). */
function da_bao_chuyen_khoan(string $loai, int $id): bool
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return false; }
    try {
        $st = pdo()->prepare("SELECT COUNT(*) FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND khach_bao_chuyen_luc IS NOT NULL");
        $st->execute([$id]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

/**
 * Thống kê đơn đang "Chờ xác nhận thanh toán" cho quản trị: tổng số và số đơn đã quá hạn 24 giờ (han_giu_cho đã qua).
 * @return array{tour:array{tong:int,qua_han:int},phong:array{tong:int,qua_han:int},ve:array{tong:int,qua_han:int}}
 */
function cho_xac_nhan_thong_ke(): array
{
    $kq = [];
    foreach (['tour', 'phong', 've'] as $lv) {
        $kq[$lv] = ['tong' => 0, 'qua_han' => 0];
        $cf = don_cau_hinh($lv);
        try {
            $st = pdo()->query("SELECT COUNT(*), COALESCE(SUM(han_giu_cho IS NOT NULL AND han_giu_cho < NOW()), 0) FROM {$cf['bang']}
                                WHERE trang_thai_thanh_toan = '" . TT_TT_CHO_XAC_NHAN . "' AND trang_thai <> 'Đã hủy' AND da_nha_cho = 0");
            [$kq[$lv]['tong'], $kq[$lv]['qua_han']] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
        } catch (Throwable $e) { error_log('[cho_xac_nhan_thong_ke] ' . $e->getMessage()); }
    }
    return $kq;
}

/**
 * Giá áp dụng cho một tour vào một ngày khởi hành, tính ở server (cùng quy tắc với process_booking.php):
 * giá riêng của ngày (nếu admin đặt) hoặc giá tour; nếu có Tour giờ chót đang hiệu lực và thấp hơn thì dùng giá giờ chót.
 * @return array{gia:int,gia_goc:int,flash:bool}|null null nếu tour không tồn tại
 */
function gia_ap_dung(PDO $pdo, int $ma_tour, ?string $ngay): ?array
{
    $st = $pdo->prepare('SELECT gia FROM tours WHERE ma_tour = ?');
    $st->execute([$ma_tour]);
    $gia = $st->fetchColumn();
    if ($gia === false) { return null; }
    $goc = (float)$gia;
    if ($ngay) {
        $l = $pdo->prepare("SELECT gia_nguoi_lon FROM lich_khoi_hanh WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND ma_diem_khoi_hanh IS NULL AND trang_thai = 'hoat_dong' LIMIT 1");
        $l->execute([$ma_tour, $ngay]);
        $gl = $l->fetchColumn();
        if ($gl !== false && $gl !== null && (float)$gl > 0) { $goc = (float)$gl; }
    }
    $f = $pdo->prepare("SELECT MIN(gia_khuyen_mai) FROM tour_gio_chot WHERE ma_tour = ? AND trang_thai = 'Active' AND ngay_bat_dau <= NOW() AND ngay_ket_thuc > NOW() AND da_ban < so_suat AND gia_khuyen_mai > 0");
    $f->execute([$ma_tour]);
    $fp = $f->fetchColumn();
    if ($fp !== false && $fp !== null && (float)$fp < $goc) { return ['gia' => (int)round((float)$fp), 'gia_goc' => (int)round($goc), 'flash' => true]; }
    return ['gia' => (int)round($goc), 'gia_goc' => (int)round($goc), 'flash' => false];
}

/* ───────── Mã tra cứu đơn ngẫu nhiên: MT-YYMM-XXXXXX ───────── */

/** Sinh mã không đoán được (không dùng id tăng dần), kiểm tra trùng trong CSDL. */
function ma_dat_cho_moi(PDO $pdo): string
{
    $kyTu = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // bỏ ký tự dễ nhầm: I, O, 0, 1
    for ($lan = 0; $lan < 10; $lan++) {
        $s = '';
        for ($i = 0; $i < 6; $i++) { $s .= $kyTu[random_int(0, strlen($kyTu) - 1)]; }
        $ma = 'MT-' . date('ym') . '-' . $s;
        $st = $pdo->prepare('SELECT 1 FROM don_dat_tour WHERE ma_dat_cho = ?');
        $st->execute([$ma]);
        if (!$st->fetchColumn()) { return $ma; }
    }
    throw new RuntimeException('Không sinh được mã đặt chỗ duy nhất.');
}

// ===== Truy vấn phục vụ hủy đơn / nhả chỗ (chuyển từ BookingService; SQL giữ nguyên) =====

/** Số giao dịch đã thu tiền (Paid) của một đơn. $cot_tt = cột khóa ngoại trong bảng thanh_toan (cấu hình từ don_cau_hinh). */
function thanh_toan_dem_paid(PDO $pdo, string $cot_tt, int $id): int
{
    $p = $pdo->prepare("SELECT COUNT(*) FROM thanh_toan WHERE {$cot_tt} = ? AND trang_thai = 'Paid'");
    $p->execute([$id]);
    return (int)$p->fetchColumn();
}

/** Mã tour của đơn tour (false nếu đơn không tồn tại). */
function don_tour_lay_ma_tour(PDO $pdo, int $ma_don)
{
    $pre = $pdo->prepare('SELECT ma_tour FROM don_dat_tour WHERE ma_don = ?');
    $pre->execute([$ma_don]);
    return $pre->fetchColumn();
}

/** Khóa dòng tour trong transaction (thứ tự khóa: tour -> đơn -> lịch). */
function tour_khoa_dong(PDO $pdo, $ma_tour): void
{
    $pdo->prepare('SELECT ma_tour FROM tours WHERE ma_tour = ? FOR UPDATE')->execute([$ma_tour]);
}

/** Đọc và khóa dòng đơn tour (FOR UPDATE). @return array|false */
function don_tour_khoa_dong(PDO $pdo, int $ma_don)
{
    $st = $pdo->prepare('SELECT ma_don, ma_nguoi_dung, ma_lich_khoi_hanh, trang_thai, trang_thai_thanh_toan, da_nha_cho, so_nguoi, so_nguoi_lon, so_tre_em, ma_giam_gia, giam_voucher FROM don_dat_tour WHERE ma_don = ? FOR UPDATE');
    $st->execute([$ma_don]);
    return $st->fetch();
}

/** Khóa dòng lịch khởi hành. */
function lich_khoi_hanh_khoa_dong(PDO $pdo, $ma_lich): void
{
    $pdo->prepare('SELECT ma_lich_khoi_hanh FROM lich_khoi_hanh WHERE ma_lich_khoi_hanh = ? FOR UPDATE')->execute([$ma_lich]);
}

/** Trả $cho chỗ về lịch khởi hành (không để âm). */
function lich_khoi_hanh_tra_cho(PDO $pdo, $ma_lich, int $cho): void
{
    $pdo->prepare('UPDATE lich_khoi_hanh SET da_dat = GREATEST(0, da_dat - ?) WHERE ma_lich_khoi_hanh = ?')
        ->execute([$cho, $ma_lich]);
}

/** Các suất Tour Giờ Chót mà đơn đang chiếm. @return array<int,array> */
function don_tour_gio_chot_theo_don(PDO $pdo, int $ma_don): array
{
    $gc = $pdo->prepare('SELECT ma_gio_chot, so_suat FROM don_tour_gio_chot WHERE ma_don = ?');
    $gc->execute([$ma_don]);
    return $gc->fetchAll();
}

/** Trả lại suất Tour Giờ Chót. */
function gio_chot_tra_suat(PDO $pdo, int $ma_gio_chot, int $so_suat): void
{
    $pdo->prepare('UPDATE tour_gio_chot SET da_ban = GREATEST(0, da_ban - ?) WHERE ma_gio_chot = ?')
        ->execute([$so_suat, $ma_gio_chot]);
}

/** Đánh dấu đơn tour đã hủy (lý do cắt tối đa 255 ký tự; rỗng = NULL). */
function don_tour_danh_dau_huy(PDO $pdo, int $ma_don, string $ly_do): void
{
    $pdo->prepare("UPDATE don_dat_tour SET trang_thai = 'Đã hủy', da_nha_cho = 1, ngay_huy = NOW(), ly_do_huy = ?, han_giu_cho = NULL WHERE ma_don = ?")
        ->execute([$ly_do !== '' ? mb_substr($ly_do, 0, 255) : null, $ma_don]);
}

/** Hủy các giao dịch đang chờ của đơn. $giu_giao_dich_bao = true: giữ lại khoản khách đã báo chuyển khoản. */
function thanh_toan_huy_dang_cho(PDO $pdo, string $cot_tt, int $id, string $ly_do, bool $giu_giao_dich_bao): void
{
    $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Cancelled', ly_do_loi = COALESCE(ly_do_loi, ?), ngay_cap_nhat = NOW() WHERE {$cot_tt} = ? AND trang_thai = 'Pending'" . ($giu_giao_dich_bao ? ' AND khach_bao_chuyen_luc IS NULL' : ''))
        ->execute([$ly_do !== '' ? mb_substr($ly_do, 0, 255) : null, $id]);
}

/** Đơn khách sạn / vé máy bay: đọc và khóa dòng. @return array|false */
function don_dich_vu_khoa_dong(PDO $pdo, array $cf, int $id)
{
    $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, da_nha_cho FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
    $st->execute([$id]);
    return $st->fetch();
}

/** Đánh dấu đơn khách sạn / vé máy bay đã hủy. */
function don_dich_vu_danh_dau_huy(PDO $pdo, array $cf, int $id, string $ly_do): void
{
    $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai = 'Đã hủy', da_nha_cho = 1, ngay_huy = NOW(), ly_do_huy = ?, han_giu_cho = NULL WHERE {$cf['khoa']} = ?")
        ->execute([$ly_do !== '' ? mb_substr($ly_do, 0, 255) : null, $id]);
}

/** Danh sách đơn quá hạn giữ chỗ cần hủy: mỗi dòng [mã đơn, trạng thái thanh toán]. */
function don_het_han_ds(array $cf, int $toi_da): array
{
    $ds = pdo()->prepare("SELECT b.{$cf['khoa']}, b.trang_thai_thanh_toan FROM {$cf['bang']} b
                          WHERE b.han_giu_cho IS NOT NULL AND b.han_giu_cho < NOW() AND b.da_nha_cho = 0
                            AND b.trang_thai <> 'Đã hủy' AND b.trang_thai_thanh_toan <> 'Đã thanh toán'
                            AND (b.trang_thai_thanh_toan <> '" . TT_TT_CHO_XAC_NHAN . "' OR b.han_giu_cho < DATE_SUB(NOW(), INTERVAL " . GIA_HAN_XAC_NHAN_GIO . " HOUR))
                            AND NOT EXISTS (SELECT 1 FROM thanh_toan p WHERE p.{$cf['cot_tt']} = b.{$cf['khoa']} AND p.trang_thai = 'Paid')
                          ORDER BY b.han_giu_cho ASC LIMIT " . (int)$toi_da);

    $ds->execute();
    return $ds->fetchAll(PDO::FETCH_NUM);
}

/** Số giây còn lại của hạn giữ chỗ theo đồng hồ CSDL (false/null nếu không có). */
function don_giu_cho_giay_con_db(array $cf, int $id)
{
    $st = pdo()->prepare("SELECT TIMESTAMPDIFF(SECOND, NOW(), han_giu_cho) FROM {$cf['bang']} WHERE {$cf['khoa']} = ? AND han_giu_cho IS NOT NULL");
    $st->execute([$id]);
    return $st->fetchColumn();
}

/** Trạng thái hiện tại của đơn (có thể ràng buộc theo chủ đơn). false nếu không có. */
function don_trang_thai_theo_ma(PDO $pdo, array $cf, int $id, ?int $ma_nguoi_dung = null)
{
    $sql = "SELECT trang_thai FROM {$cf['bang']} WHERE {$cf['khoa']} = ?" . ($ma_nguoi_dung !== null ? ' AND ma_nguoi_dung = ?' : '');
    $st = $pdo->prepare($sql);
    $st->execute($ma_nguoi_dung !== null ? [$id, $ma_nguoi_dung] : [$id]);
    return $st->fetchColumn();
}

/** Thời điểm khách bấm "Tôi đã chuyển khoản" gần nhất cho giao dịch đang chờ (null nếu chưa). */
function thanh_toan_khach_bao_luc_moi_nhat(string $cot_tt, int $id)
{
    $st = pdo()->prepare("SELECT MAX(khach_bao_chuyen_luc) FROM thanh_toan WHERE {$cot_tt} = ? AND trang_thai = 'Pending'");
    $st->execute([$id]);
    return $st->fetchColumn();
}

// ===== Truy vấn phục vụ đặt tour (chuyển từ ProcessBookingController; SQL giữ nguyên) =====

/** Số lịch khởi hành CHÍNH THỨC (admin tạo) còn hiệu lực của tour. */
function lich_chinh_thuc_dem(PDO $pdo, int $ma_tour): int
{
    $dem_lich = $pdo->prepare("SELECT COUNT(*) FROM lich_khoi_hanh WHERE ma_tour = ? AND do_quan_tri = 1 AND trang_thai = 'hoat_dong' AND ngay_khoi_hanh >= CURDATE()");
    $dem_lich->execute([$ma_tour]);
    return (int)$dem_lich->fetchColumn();
}

/** Lịch tự sinh của ngày: số chỗ còn lại + trạng thái (không khóa). @return array|false */
function lich_tu_sinh_con_lai(PDO $pdo, int $ma_tour, string $ngay)
{
    $lc = $pdo->prepare("SELECT so_cho - da_dat AS con_lai, trang_thai FROM lich_khoi_hanh WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND ma_diem_khoi_hanh IS NULL LIMIT 1");
    $lc->execute([$ma_tour, $ngay]);
    return $lc->fetch();
}

/** Danh sách cột của bảng don_dat_tour (để biết CSDL đã chạy migration các cột liên hệ mở rộng chưa). */
function don_tour_danh_sach_cot(PDO $pdo): array
{
    return $pdo->query('SHOW COLUMNS FROM don_dat_tour')->fetchAll(PDO::FETCH_COLUMN);
}

/** Tour Giờ Chót hợp lệ (còn hạn + còn suất), mức giá ưu đãi thấp nhất; khóa dòng. @return array|false */
function gio_chot_hop_le_khoa(PDO $pdo, int $ma_tour, int $ma_lich)
{
    $fs = $pdo->prepare("SELECT ma_gio_chot, gia_khuyen_mai, so_suat, da_ban FROM tour_gio_chot
                         WHERE ma_tour = ? AND ngay_ket_thuc > NOW() AND ngay_bat_dau <= NOW() AND trang_thai = 'Active' AND da_ban < so_suat
                           AND (ma_lich_khoi_hanh IS NULL OR ma_lich_khoi_hanh = ?)
                         ORDER BY gia_khuyen_mai ASC, ma_gio_chot ASC LIMIT 1 FOR UPDATE");
    $fs->execute([$ma_tour, $ma_lich]);

    return $fs->fetch();
}

/** Đơn tiền mặt chưa thanh toán cùng tour + cùng ngày của người dùng (để cộng dồn); khóa dòng. @return array|false */
function don_tour_cong_don_khoa(PDO $pdo, int $ma_nguoi_dung, int $ma_tour, string $ngay)
{
    $ex = $pdo->prepare("SELECT ma_don, so_nguoi, so_nguoi_lon, so_tre_em, so_em_be, tong_tien, tong_tien_goc, muc_giam_gia, giam_voucher, ma_giam_gia FROM don_dat_tour
                         WHERE ma_nguoi_dung = ? AND ma_tour = ? AND ngay_khoi_hanh = ?
                           AND trang_thai_thanh_toan = 'Chưa thanh toán' AND trang_thai = 'Chờ xác nhận' AND da_nha_cho = 0 AND phuong_thuc_thanh_toan = 'Tiền mặt'
                         LIMIT 1 FOR UPDATE");
    $ex->execute([$ma_nguoi_dung, $ma_tour, $ngay]);

    return $ex->fetch();
}

/** Cập nhật đơn khi cộng dồn: $set = danh sách "cột = ?", $val = giá trị (phần tử cuối là mã đơn). */
function don_tour_cap_nhat_cong_don(PDO $pdo, array $set, array $val, bool $online): void
{
    $pdo->prepare('UPDATE don_dat_tour SET ' . implode(', ', $set) . ', ngay_dat = NOW(), han_giu_cho = '
                  . ($online ? 'DATE_ADD(NOW(), INTERVAL ' . GIU_CHO_PHUT . ' MINUTE)' : 'NULL') . ' WHERE ma_don = ?')
        ->execute($val);
}

/** Hủy giao dịch Pending cũ của đơn để tạo lại theo số tiền mới. */
function thanh_toan_huy_cho_theo_don(PDO $pdo, int $ma_don): void
{
    $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Cancelled', ngay_cap_nhat = NOW() WHERE ma_don = ? AND trang_thai = 'Pending'")
        ->execute([$ma_don]);
}

/** Tạo đơn tour mới từ mảng cột => giá trị. @return int mã đơn vừa tạo */
function don_tour_tao(PDO $pdo, array $cot, bool $online): int
{
    $pdo->prepare('INSERT INTO don_dat_tour (' . implode(', ', array_keys($cot)) . ', ngay_dat, han_giu_cho) VALUES ('
                  . implode(', ', array_fill(0, count($cot), '?')) . ', NOW(), '
                  . ($online ? 'DATE_ADD(NOW(), INTERVAL ' . GIU_CHO_PHUT . ' MINUTE)' : 'NULL') . ')')
        ->execute(array_values($cot));
    return (int)$pdo->lastInsertId();
}

/** Giữ chỗ: tăng da_dat nếu còn đủ chỗ. @return bool true nếu giữ được */
function lich_khoi_hanh_giu_cho(PDO $pdo, int $ma_lich, int $cho): bool
{
    $upl = $pdo->prepare("UPDATE lich_khoi_hanh SET da_dat = da_dat + ? WHERE ma_lich_khoi_hanh = ? AND da_dat + ? <= so_cho");
    $upl->execute([$cho, $ma_lich, $cho]);
    return $upl->rowCount() === 1;
}

/** Trừ suất Tour Giờ Chót nếu còn đủ suất. @return bool true nếu trừ được */
function gio_chot_giu_suat(PDO $pdo, int $ma_gio_chot, int $cho): bool
{
    $upf = $pdo->prepare("UPDATE tour_gio_chot SET da_ban = da_ban + ? WHERE ma_gio_chot = ? AND da_ban + ? <= so_suat");
    $upf->execute([$cho, $ma_gio_chot, $cho]);
    return $upf->rowCount() === 1;
}

/** Ghi nhớ số suất giờ chót đơn đang chiếm (đơn cộng dồn nhiều đợt thì cộng thêm). */
function don_tour_gio_chot_ghi(PDO $pdo, int $ma_don, int $ma_gio_chot, int $cho): void
{
    $pdo->prepare('INSERT INTO don_tour_gio_chot (ma_don, ma_gio_chot, so_suat) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE so_suat = so_suat + VALUES(so_suat)')
        ->execute([$ma_don, $ma_gio_chot, $cho]);
}

// ===== Truy vấn trang chi tiết tour / đơn của khách / sửa đơn (chuyển từ Controller; SQL giữ nguyên) =====

/** Các ngày khởi hành CHÍNH THỨC còn hiệu lực của tour (kèm số chỗ và giá riêng). @return array<int,array> */
function lich_chinh_thuc_ds(mysqli $conn, int $id): array
{
    $st_dep = mysqli_prepare($conn, "SELECT ngay_khoi_hanh, so_cho, da_dat, gia_nguoi_lon FROM lich_khoi_hanh
                                 WHERE ma_tour = ? AND do_quan_tri = 1 AND trang_thai = 'hoat_dong' AND ngay_khoi_hanh >= CURDATE() ORDER BY ngay_khoi_hanh ASC");
    mysqli_stmt_bind_param($st_dep, 'i', $id);
    mysqli_stmt_execute($st_dep);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($st_dep), MYSQLI_ASSOC);
    mysqli_stmt_close($st_dep);
    return $rows;
}

/** Lịch tự sinh của một ngày: sức chứa, số chỗ đã đặt, trạng thái. @return array|null */
function lich_tu_sinh_chi_tiet(mysqli $conn, int $id, string $ngay): ?array
{
    $st_seat = mysqli_prepare($conn, "SELECT so_cho, da_dat, trang_thai FROM lich_khoi_hanh WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND ma_diem_khoi_hanh IS NULL");
    mysqli_stmt_bind_param($st_seat, 'is', $id, $ngay);
    mysqli_stmt_execute($st_seat);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st_seat));
    mysqli_stmt_close($st_seat);
    return $r ?: null;
}

/** Đơn tour vừa tạo (chỉ chủ đơn xem được) kèm thông tin tour. @return array|null */
function don_tour_chi_tiet_cua_khach(mysqli $conn, int $don_id, int $uid, int $tour_id): ?array
{
    $st_d = mysqli_prepare($conn, "SELECT d.*, t.ten_tour, t.anh_dai_dien AS anh_tour, t.thoi_luong, t.noi_khoi_hanh AS noi_kh FROM don_dat_tour d JOIN tours t ON t.ma_tour = d.ma_tour
                                           WHERE d.ma_don = ? AND d.ma_nguoi_dung = ? AND d.ma_tour = ? LIMIT 1");
    mysqli_stmt_bind_param($st_d, 'iii', $don_id, $uid, $tour_id);
    mysqli_stmt_execute($st_d);
    $don = mysqli_fetch_assoc(mysqli_stmt_get_result($st_d)) ?: null;
    mysqli_stmt_close($st_d);
    return $don;
}

/** Trạng thái thanh toán của đơn tour còn mở (Chờ xác nhận / Chờ thanh toán) của đúng khách; false nếu không có. */
function don_tour_trang_thai_tt_cua_khach(int $ma_don, int $ma_nguoi_dung)
{
    $chk = pdo()->prepare("SELECT trang_thai_thanh_toan FROM don_dat_tour WHERE ma_don = ? AND ma_nguoi_dung = ? AND trang_thai IN ('Chờ xác nhận', 'Chờ thanh toán')");
    $chk->execute([$ma_don, $ma_nguoi_dung]);
    return $chk->fetchColumn();
}

/** Toàn bộ đơn tour của khách (kèm tour, thời điểm thanh toán, giây còn lại giữ chỗ), mới nhất trước. @return array<int,array> */
function don_tour_cua_khach_ds(mysqli $conn, int $user_id): array
{
    $sql_bookings = "SELECT b.*, t.ten_tour, t.anh_dai_dien, t.noi_khoi_hanh, t.diem_den, t.so_ngay, t.so_dem, t.thoi_luong, t.phuong_tien,
                        (SELECT MAX(p.thoi_gian_thanh_toan) FROM thanh_toan p
                          WHERE p.ma_don = b.ma_don AND p.trang_thai = 'Paid') AS thoi_gian_tt,
                        (SELECT MAX(p.khach_bao_chuyen_luc) FROM thanh_toan p WHERE p.ma_don = b.ma_don) AS bao_ck_luc,
                        TIMESTAMPDIFF(SECOND, NOW(), b.han_giu_cho) AS giay_con
                 FROM don_dat_tour b
                 JOIN tours t ON b.ma_tour = t.ma_tour
                 WHERE b.ma_nguoi_dung = ?
                 ORDER BY b.ngay_dat DESC, b.ma_don DESC";
    $stmt = mysqli_prepare($conn, $sql_bookings);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) { $rows[] = $row; }
    return $rows;
}

/** Đơn khách sạn của khách. @return array<int,array> */
function don_phong_cua_khach_ds(mysqli $conn, int $user_id): array
{
    $q_phong = $conn->prepare("SELECT b.*, b.ma_don_dat_phong AS ma_don, b.ngay_tao AS ngay_dat, h.ten_khach_san, h.thanh_pho, h.anh_dai_dien AS anh_ks, r.ten_loai_phong,
                                      (SELECT MAX(p.thoi_gian_thanh_toan) FROM thanh_toan p WHERE p.ma_don_dat_phong = b.ma_don_dat_phong AND p.trang_thai = 'Paid') AS thoi_gian_tt,
                                      (SELECT MAX(p.khach_bao_chuyen_luc) FROM thanh_toan p WHERE p.ma_don_dat_phong = b.ma_don_dat_phong) AS bao_ck_luc,
                                      TIMESTAMPDIFF(SECOND, NOW(), b.han_giu_cho) AS giay_con
                               FROM don_dat_phong b
                               LEFT JOIN khach_san h ON h.ma_khach_san = b.ma_khach_san
                               LEFT JOIN phong_khach_san r ON r.ma_phong_khach_san = b.ma_phong_khach_san
                               WHERE b.ma_nguoi_dung = ?");
    $q_phong->bind_param('i', $user_id);
    $q_phong->execute();
    $rows = $q_phong->get_result()->fetch_all(MYSQLI_ASSOC);
    $q_phong->close();
    return $rows;
}

/** Đơn vé máy bay của khách. @return array<int,array> */
function don_ve_cua_khach_ds(mysqli $conn, int $user_id): array
{
    $q_ve = $conn->prepare("SELECT b.*, b.ma_don_ve_may_bay AS ma_don, b.ngay_tao AS ngay_dat, sd.thanh_pho AS tp_di, sa.thanh_pho AS tp_den,
                                   (SELECT MAX(p.thoi_gian_thanh_toan) FROM thanh_toan p WHERE p.ma_don_ve_may_bay = b.ma_don_ve_may_bay AND p.trang_thai = 'Paid') AS thoi_gian_tt,
                                   (SELECT MAX(p.khach_bao_chuyen_luc) FROM thanh_toan p WHERE p.ma_don_ve_may_bay = b.ma_don_ve_may_bay) AS bao_ck_luc,
                                   TIMESTAMPDIFF(SECOND, NOW(), b.han_giu_cho) AS giay_con
                            FROM don_ve_may_bay b
                            LEFT JOIN san_bay sd ON sd.ma_san_bay = b.san_bay_di
                            LEFT JOIN san_bay sa ON sa.ma_san_bay = b.san_bay_den
                            WHERE b.ma_nguoi_dung = ?");
    $q_ve->bind_param('i', $user_id);
    $q_ve->execute();
    $rows = $q_ve->get_result()->fetch_all(MYSQLI_ASSOC);
    $q_ve->close();
    return $rows;
}

/** Đơn tour 'Chờ xác nhận' của đúng khách, kèm thông tin tour (trang sửa đơn). @return array|false */
function don_tour_cua_khach_de_sua(PDO $pdo, int $booking_id, int $user_id)
{
    $st = $pdo->prepare("SELECT b.*, t.ten_tour, t.so_cho_toi_da, t.gia, t.phan_tram_gia_tre_em
                         FROM don_dat_tour b JOIN tours t ON b.ma_tour = t.ma_tour
                         WHERE b.ma_don = ? AND b.ma_nguoi_dung = ? AND b.trang_thai = 'Chờ xác nhận' LIMIT 1");
    $st->execute([$booking_id, $user_id]);
    return $st->fetch();
}

/** Đọc và khóa dòng đơn của đúng khách để kiểm tra còn sửa được. @return array|false */
function don_tour_khoa_dong_cua_khach(PDO $pdo, int $booking_id, int $user_id)
{
    $bk = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, da_nha_cho, ma_lich_khoi_hanh, so_nguoi, so_nguoi_lon, so_tre_em, so_em_be, don_gia_nguoi_lon, don_gia_tre_em, don_gia_em_be, muc_giam_gia, giam_voucher
                                     FROM don_dat_tour WHERE ma_don = ? AND ma_nguoi_dung = ? FOR UPDATE");
    $bk->execute([$booking_id, $user_id]);
    return $bk->fetch();
}

/** Cộng (hoặc trừ nếu âm) chỗ đã đặt của lịch khởi hành, không để âm. */
function lich_khoi_hanh_cong_cho(PDO $pdo, $ma_lich, int $so_cho): void
{
    $pdo->prepare("UPDATE lich_khoi_hanh SET da_dat = GREATEST(0, da_dat + ?) WHERE ma_lich_khoi_hanh = ?")->execute([$so_cho, $ma_lich]);
}

/** Cập nhật đơn khi khách sửa. $tham_so theo thứ tự các dấu ? của câu lệnh. */
function don_tour_cap_nhat_khach_sua(PDO $pdo, array $tham_so): void
{
    $up = $pdo->prepare("UPDATE don_dat_tour SET ten_khach_hang = ?, so_dien_thoai = ?, ngay_khoi_hanh = ?, so_nguoi = ?, so_nguoi_lon = ?, so_tre_em = ?, so_em_be = ?,
                                                    tong_tien = ?, tong_tien_goc = ?, muc_giam_gia = ?, giam_voucher = ?, tong_thanh_toan = ?, ma_lich_khoi_hanh = ?
                                             WHERE ma_don = ? AND ma_nguoi_dung = ?");
    $up->execute($tham_so);
}
