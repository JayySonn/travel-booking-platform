<?php
/**
 * app/Services/BookingService.php — TẦNG NGHIỆP VỤ — tính tiền, giữ chỗ, hủy đơn, trạng thái đơn.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Giá & nhóm tuổi (người lớn / trẻ em 2–11 / em bé <2, tính theo NGÀY KHỞI HÀNH) ───────────── */

/** Nhóm tuổi của một người tại ngày khởi hành: 'em_be' (<2), 'tre_em' (2–11), 'nguoi_lon' (>=12). */
function nhom_tuoi(string $ngay_sinh, string $ngay_khoi_hanh): ?string
{
    $s = DateTimeImmutable::createFromFormat('!Y-m-d', $ngay_sinh);
    $k = DateTimeImmutable::createFromFormat('!Y-m-d', $ngay_khoi_hanh);
    if (!$s || !$k || $s > $k) { return null; }
    $tuoi = (int)$s->diff($k)->y;
    $tre_tu = (int)(cai_dat_lay('tuoi_tre_em_tu') ?? 2);
    $tre_den = (int)(cai_dat_lay('tuoi_tre_em_den') ?? 11);
    if ($tuoi < $tre_tu) { return 'em_be'; }
    if ($tuoi <= $tre_den) { return 'tre_em'; }
    return 'nguoi_lon';
}

/**
 * Tính tiền đơn từ giá người lớn. Đơn giá từng nhóm được CHỐT vào đơn lúc đặt.
 * Em bé không chiếm chỗ. @return array{don_gia_nguoi_lon:int,don_gia_tre_em:int,don_gia_em_be:int,tong:int,cho:int}
 */
function tinh_tien_don(float $gia_nguoi_lon, int $pct_tre_em, int $pct_em_be, int $nguoi_lon, int $tre_em, int $em_be): array
{
    $gia_tre = (int)round($gia_nguoi_lon * $pct_tre_em / 100);
    $gia_eb = (int)round($gia_nguoi_lon * $pct_em_be / 100);
    $gia_nl = (int)round($gia_nguoi_lon);
    return [
        'don_gia_nguoi_lon' => $gia_nl, 'don_gia_tre_em' => $gia_tre, 'don_gia_em_be' => $gia_eb,
        'tong' => $gia_nl * $nguoi_lon + $gia_tre * $tre_em + $gia_eb * $em_be,
        'cho' => $nguoi_lon + $tre_em,
    ];
}

/* ───────────── Lịch khởi hành & chỗ ngồi (transaction + SELECT ... FOR UPDATE) ───────────── */

const GIU_CHO_PHUT = 30;   // giữ chỗ cho đơn chờ thanh toán online
/**
 * Trạng thái của "ĐƠN TẠM": khách chọn VNPay / chuyển khoản và đang ở bước thanh toán nhưng CHƯA thanh toán.
 * Đơn tạm chỉ giữ chỗ, không hiện ở "Đơn của tôi" và trang quản trị; thanh toán xong (VNPay thành công / khách báo đã chuyển khoản)
 * thì thành 'Chờ xác nhận'. Khách bỏ ngang hoặc hết hạn giữ chỗ thì đơn tạm bị xóa hẳn (xem don_tam_xoa).
 */
const TT_CHO_THANH_TOAN = 'Chờ thanh toán';

/**
 * Trạng thái THANH TOÁN (cột trang_thai_thanh_toan của 3 bảng đơn) của luồng chuyển khoản:
 *   Chưa thanh toán (hiển thị "Chờ thanh toán" khi đơn còn là đơn tạm)
 *   -> khách bấm "Tôi đã chuyển khoản"  -> Chờ xác nhận thanh toán
 *   -> nhân viên đối chiếu: nhận đủ tiền -> Đã thanh toán | từ chối -> Thanh toán không hợp lệ (khách thanh toán lại được).
 */
const TT_TT_CHO_XAC_NHAN = 'Chờ xác nhận thanh toán';
const TT_TT_KHONG_HOP_LE = 'Thanh toán không hợp lệ';
/** Các trạng thái thanh toán mà quản trị còn có thể xác nhận đã thu tiền (tiền chưa được ghi nhận). */
const TT_THANH_TOAN_CHUA_THU = ['Chưa thanh toán', TT_TT_CHO_XAC_NHAN, TT_TT_KHONG_HOP_LE];
/**
 * Đơn khách đã báo chuyển khoản mà quản trị chưa xử lý: sau 24 giờ giữ chỗ (han_giu_cho) KHÔNG hủy ngay vì khách có thể đã chuyển tiền thật.
 * Chỗ được giữ thêm GIA_HAN_XAC_NHAN_GIO giờ "ân hạn" (đơn hiện cảnh báo quá hạn cho quản trị); hết ân hạn mới tự hủy để nhả chỗ,
 * và quản trị vẫn khôi phục + xác nhận được nếu sau đó tìm thấy khoản tiền (khoi_phuc_va_thu_tien).
 */
const GIA_HAN_XAC_NHAN_GIO = 48;
/**
 * Lý do hủy khi KHÁCH hủy đơn sau khi đã báo chuyển khoản (chưa được xác nhận đã nhận tiền). Đơn thành "Đã hủy" và trả chỗ ngay,
 * nhưng giao dịch khách đã báo vẫn 'Pending' để quản trị đối chiếu: nhận được tiền thì chuyển sang hoàn tiền (ghi_nhan_tien_don_khach_huy),
 * không thấy tiền thì đóng giao dịch (dong_giao_dich_don_khach_huy). Cũng là dấu hiệu để nhận ra loại đơn này.
 */
const LY_DO_HUY_SAU_BAO = 'Khách hủy sau khi báo chuyển khoản (cần đối chiếu tiền)';
/** Đoạn SQL tương ứng, dùng trong IN (...). Chỉ chứa hằng cố định, không có dữ liệu người dùng. */
const SQL_THANH_TOAN_CHUA_THU = "('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ')";

/** Nhãn trạng thái thanh toán hiển thị cho người dùng: đơn tạm chưa báo chuyển khoản/VNPay hiện "Chờ thanh toán". */
function nhan_thanh_toan(?string $pay, ?string $trang_thai_don = ''): string
{
    $pay = (string)($pay ?? '') !== '' ? (string)$pay : 'Chưa thanh toán';
    return ($pay === 'Chưa thanh toán' && (string)$trang_thai_don === TT_CHO_THANH_TOAN) ? 'Chờ thanh toán' : $pay;
}

/**
 * Đơn (đã khóa FOR UPDATE, $don là hàng vừa đọc) có còn được khách tự hủy không: chỉ khi CHƯA thanh toán và CHƯA có giao dịch 'Paid'.
 * Dùng trong transaction của huy_don* khi $chi_neu_chua_thanh_toan = true.
 */
function huy_duoc_khi_chua_thanh_toan(PDO $pdo, string $loai, int $id, array $don, bool $cho_phep_da_bao = false): bool
{
    $cf = don_cau_hinh($loai);
    // $cho_phep_da_bao = khách tự bấm hủy: cho hủy cả khi đã báo chuyển khoản (chưa được nhân viên xác nhận đã nhận tiền); khoản đã báo
    // được giữ lại cho nhân viên đối chiếu (xem huy_don / huy_don_dich_vu). Hủy tự động (hết hạn giữ chỗ...) không dùng chế độ này.
    $khong_huy = $cho_phep_da_bao ? ['Đã thanh toán'] : ['Đã thanh toán', TT_TT_CHO_XAC_NHAN];
    if (!$cf || in_array((string)($don['trang_thai_thanh_toan'] ?? ''), $khong_huy, true)) { return false; }
    return thanh_toan_dem_paid($pdo, $cf['cot_tt'], $id) === 0;
}

/**
 * Hủy đơn và hoàn chỗ về lịch khởi hành. An toàn khi gọi nhiều lần: chỉ hoàn chỗ ĐÚNG MỘT LẦN (cờ da_nha_cho).
 * @return bool true nếu lần gọi này thực sự hủy/hoàn chỗ; false nếu đơn không tồn tại hoặc đã hủy trước đó.
 */
function huy_don(int $ma_don, string $ly_do = '', ?int $ma_quan_tri_thuc_hien = null, bool $chi_neu_chua_thanh_toan = false, bool $cho_phep_da_bao = false): bool
{
    $pdo = pdo();
    try {
        // Khóa theo thứ tự: tour -> đơn -> lịch (giống process_booking.php)
        $ma_tour = don_tour_lay_ma_tour($pdo, $ma_don);
        if (!$ma_tour) { return false; }

        $pdo->beginTransaction();
        tour_khoa_dong($pdo, $ma_tour);

        $don = don_tour_khoa_dong($pdo, $ma_don);
        if (!$don || $don['trang_thai'] === 'Đã hủy' || (int)$don['da_nha_cho'] === 1) {
            $pdo->rollBack();
            return false;
        }
        // Chế độ của khách: đơn đã được xác minh thanh toán (hoặc đã có giao dịch Paid) thì TUYỆT ĐỐI không hủy. Kiểm tra sau khi đã khóa đơn
        // nên nếu VNPay vừa ghi nhận thành công cùng lúc thì lệnh hủy thấy kết quả đó và dừng lại, tiền của khách không bị bỏ sót.
        if ($chi_neu_chua_thanh_toan && !huy_duoc_khi_chua_thanh_toan($pdo, 'tour', $ma_don, $don, $cho_phep_da_bao)) {
            $pdo->rollBack();
            return false;
        }
        // Khách hủy khi đã báo chuyển khoản: tiền có thể đã về tài khoản nên giữ lại giao dịch đã báo để nhân viên đối chiếu / hoàn tiền
        $giu_giao_dich_bao = $cho_phep_da_bao && (string)$don['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN;
        if ($giu_giao_dich_bao) { $ly_do = LY_DO_HUY_SAU_BAO; }

        if (!empty($don['ma_lich_khoi_hanh'])) {
            lich_khoi_hanh_khoa_dong($pdo, $don['ma_lich_khoi_hanh']);
            // Số chỗ đơn đang giữ: người lớn + trẻ em (em bé không chiếm chỗ); đơn cũ chỉ có so_nguoi
            $cho = (int)$don['so_nguoi_lon'] + (int)$don['so_tre_em'];
            if ($cho <= 0) { $cho = (int)$don['so_nguoi']; }
            lich_khoi_hanh_tra_cho($pdo, $don['ma_lich_khoi_hanh'], $cho);
        }

        // Hoàn lại suất Tour Giờ Chót mà đơn đã chiếm (cùng cờ da_nha_cho nên chỉ hoàn đúng một lần)
        foreach (don_tour_gio_chot_theo_don($pdo, $ma_don) as $g) {
            gio_chot_tra_suat($pdo, (int)$g['ma_gio_chot'], (int)$g['so_suat']);
        }

        // Hoàn lại lượt dùng voucher (cùng cờ da_nha_cho nên chỉ hoàn đúng một lần)
        if (!empty($don['ma_giam_gia']) && (int)$don['giam_voucher'] > 0) {
            voucher_hoan_luot($pdo, $don['ma_giam_gia']);
            voucher_phieu_hoan($pdo, $don['ma_nguoi_dung'], $don['ma_giam_gia']);
        }

        don_tour_danh_dau_huy($pdo, $ma_don, $ly_do);
        // Giao dịch đang chờ của đơn này không còn hiệu lực (trừ khoản khách đã báo chuyển khoản, xem trên)
        thanh_toan_huy_dang_cho($pdo, 'ma_don', $ma_don, $ly_do, $giu_giao_dich_bao);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[huy_don] ' . $e->getMessage());
        return false;
    }
    if (isset($_SESSION['ma_quan_tri'])) {
        ghi_nhat_ky('huy_don', 'don', $ma_don, null, ['ly_do' => $ly_do]);
    }
    return true;
}

/**
 * Hủy các đơn quá hạn giữ chỗ (han_giu_cho < NOW()), giữ lại làm lịch sử với lý do "Hết hạn giữ chỗ". Gọi đầu process_booking.php,
 * my_bookings.php, trang đơn của admin và tự chạy tối đa mỗi 60 giây ở app/bootstrap.php. Có thể gọi lại nhiều lần: mỗi đơn chỉ được nhả chỗ một lần
 * (huy_don* dùng cờ da_nha_cho). Không bao giờ hủy đơn đã thanh toán hoặc đã có giao dịch 'Paid'.
 * Áp dụng cho cả "đơn tạm" (Chờ thanh toán) lẫn đơn chưa thanh toán còn hạn giữ chỗ. @return int số đơn đã hủy.
 */
function nha_cho_het_han(int $toi_da = 50): int
{
    try {
        $n = 0;
        $ly_do = 'Hết hạn giữ chỗ (quá ' . GIU_CHO_PHUT . ' phút chưa thanh toán)';
        foreach (['tour', 'phong', 've'] as $lv) {
            $cf = don_cau_hinh($lv);
            foreach (don_het_han_ds($cf, (int)$toi_da) as $r) {
                $ld = $r[1] === TT_TT_CHO_XAC_NHAN
                    ? 'Hết hạn giữ chỗ (khách báo chuyển khoản nhưng quá ' . (24 + GIA_HAN_XAC_NHAN_GIO) . ' giờ chưa được nhân viên xác nhận)'
                    : $ly_do;
                $ok = $lv === 'tour' ? huy_don((int)$r[0], $ld) : huy_don_dich_vu($lv, (int)$r[0], $ld);
                if ($ok) { $n++; }
            }
        }
        return $n;
    } catch (Throwable $e) {
        error_log('[nha_cho_het_han] ' . $e->getMessage());
        return 0;
    }
}

/**
 * Số giây còn lại của hạn giữ chỗ, TÍNH BẰNG ĐỒNG HỒ MÁY CHỦ CSDL (NOW()), không phụ thuộc đồng hồ trình duyệt.
 * @return int|null null nếu đơn không tồn tại hoặc không có hạn giữ chỗ; số âm/0 nghĩa là đã hết hạn.
 */
function giu_cho_giay_con(string $loai, int $id): ?int
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return null; }
    try {
        $v = don_giu_cho_giay_con_db($cf, $id);
        return ($v === false || $v === null) ? null : (int)$v;
    } catch (Throwable $e) {
        error_log('[giu_cho_giay_con] ' . $e->getMessage());
        return null;
    }
}

/**
 * Hủy một ĐƠN TẠM (khách hủy thanh toán): hoàn lại chỗ / suất giờ chót / voucher, giao dịch đang chờ thành 'Cancelled'.
 * Bản ghi đơn và giao dịch được GIỮ LẠI để đối soát (đơn thành 'Đã hủy', không còn nằm trong hàng đợi xử lý).
 * Chỉ hủy khi đơn đang ở TT_CHO_THANH_TOAN và chưa có giao dịch Paid. $ma_nguoi_dung != null: chỉ hủy đơn của đúng người đó.
 */
function don_tam_huy(string $loai, int $id, ?int $ma_nguoi_dung = null, string $ly_do = 'Khách hủy thanh toán'): bool
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return false; }
    $pdo = pdo();
    try {
        if (don_trang_thai_theo_ma($pdo, $cf, $id, $ma_nguoi_dung) !== TT_CHO_THANH_TOAN) { return false; }
        if (thanh_toan_dem_paid($pdo, $cf['cot_tt'], $id) > 0) { return false; }   // đã nhận tiền thì không hủy ở đây
        return $loai === 'tour' ? huy_don($id, $ly_do, null, true) : huy_don_dich_vu($loai, $id, $ly_do, true);
    } catch (Throwable $e) {
        error_log('[don_tam_huy] ' . $e->getMessage());
        return false;
    }
}

/** Thời điểm khách bấm "Tôi đã chuyển khoản" cho giao dịch chuyển khoản đang chờ của đơn (null = chưa báo). Chưa phải đã thu tiền. */
function khach_bao_chuyen_luc(string $loai, int $id): ?string
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $id <= 0) { return null; }
    try {
        $v = thanh_toan_khach_bao_luc_moi_nhat($cf['cot_tt'], $id);
        return $v ? (string)$v : null;
    } catch (Throwable $e) {
        error_log('khach_bao_chuyen_luc: ' . $e->getMessage());
        return null;
    }
}

/** Hủy đơn khách sạn / vé máy bay (một lần duy nhất) và hủy giao dịch đang chờ. Đơn tour dùng huy_don(). */
function huy_don_dich_vu(string $loai, int $id, string $ly_do = '', bool $chi_neu_chua_thanh_toan = false, bool $cho_phep_da_bao = false): bool
{
    $cf = don_cau_hinh($loai);
    if (!$cf || $loai === 'tour') { return false; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $d = don_dich_vu_khoa_dong($pdo, $cf, $id);
        if (!$d || $d['trang_thai'] === 'Đã hủy' || (int)$d['da_nha_cho'] === 1) {
            $pdo->rollBack();
            return false;
        }
        if ($chi_neu_chua_thanh_toan && !huy_duoc_khi_chua_thanh_toan($pdo, $loai, $id, $d, $cho_phep_da_bao)) {
            $pdo->rollBack();
            return false;
        }
        // Khách hủy khi đã báo chuyển khoản: tiền có thể đã về tài khoản nên giữ lại giao dịch đã báo để nhân viên đối chiếu / hoàn tiền
        $giu_giao_dich_bao = $cho_phep_da_bao && (string)$d['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN;
        if ($giu_giao_dich_bao) { $ly_do = LY_DO_HUY_SAU_BAO; }
        don_dich_vu_danh_dau_huy($pdo, $cf, $id, $ly_do);
        thanh_toan_huy_dang_cho($pdo, $cf['cot_tt'], $id, $ly_do, $giu_giao_dich_bao);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[huy_don_dich_vu] ' . $e->getMessage());
        return false;
    }
    return true;
}
