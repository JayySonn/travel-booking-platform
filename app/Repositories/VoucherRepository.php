<?php
/**
 * app/Repositories/VoucherRepository.php — TẦNG DỮ LIỆU — mã giảm giá và ví voucher của khách.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/** Người dùng đã có đơn còn hiệu lực dùng voucher này chưa (đơn đã hủy thì voucher đã được hoàn lại nên không tính). */
function voucher_da_dung_trong_don(PDO $pdo, int $ma_giam_gia, int $ma_nguoi_dung): bool
{
    $st = $pdo->prepare("SELECT 1 FROM don_dat_tour WHERE ma_giam_gia = ? AND ma_nguoi_dung = ? AND giam_voucher > 0 AND da_nha_cho = 0 AND trang_thai <> 'Đã hủy' LIMIT 1");
    $st->execute([$ma_giam_gia, $ma_nguoi_dung]);
    return (bool)$st->fetchColumn();
}

/**
 * Voucher admin đã "tung" (cong_khai = 1) đang chạy mà người dùng chưa lưu vào ví và chưa dùng. $ma_nguoi_dung = 0: khách chưa đăng nhập (liệt kê tất cả).
 * @return array<int,array<string,mixed>>
 */
function voucher_cong_khai_moi(int $ma_nguoi_dung = 0, int $gioi_han = 3): array
{
    try {
        $st = pdo()->prepare("SELECT v.ma_so, v.ten_ma, v.loai_giam, v.gia_tri, v.don_toi_thieu, v.ngay_ket_thuc, (v.so_luong - v.da_dung) AS con_lai
                              FROM ma_giam_gia v
                              WHERE v.cong_khai = 1 AND v.trang_thai = 1 AND v.ma_so <> 'WELCOME'
                                AND v.ngay_bat_dau <= NOW() AND v.ngay_ket_thuc > NOW() AND v.da_dung < v.so_luong
                                AND (? = 0 OR (NOT EXISTS (SELECT 1 FROM phieu_giam_gia_nguoi_dung p WHERE p.ma_giam_gia = v.ma_giam_gia AND p.ma_nguoi_dung = ?)
                                               AND NOT EXISTS (SELECT 1 FROM don_dat_tour d WHERE d.ma_giam_gia = v.ma_giam_gia AND d.ma_nguoi_dung = ? AND d.giam_voucher > 0 AND d.da_nha_cho = 0 AND d.trang_thai <> 'Đã hủy')))
                              ORDER BY v.ma_giam_gia DESC LIMIT " . max(1, min(50, $gioi_han)));
        $st->execute([$ma_nguoi_dung, $ma_nguoi_dung, $ma_nguoi_dung]);
        return $st->fetchAll();
    } catch (Throwable $e) { error_log('[voucher_cong_khai_moi] ' . $e->getMessage()); return []; }
}

/**
 * Voucher trong ví của một người dùng (kèm điều kiện còn dùng được). Mỗi phần tử có thêm khóa 'dung_duoc' (bool) và 'ly_do' (nếu không dùng được).
 * @return array<int,array<string,mixed>>
 */
function voucher_trong_vi(int $ma_nguoi_dung): array
{
    try {
        $st = pdo()->prepare("SELECT p.ma_phieu_giam_gia_nguoi_dung, p.da_su_dung, p.ngay_su_dung, p.han_dung, p.ngay_tao,
                                     v.ma_so, v.ten_ma, v.loai_giam, v.gia_tri, v.don_toi_thieu, v.ngay_bat_dau, v.ngay_ket_thuc, v.trang_thai, v.so_luong, v.da_dung
                              FROM phieu_giam_gia_nguoi_dung p JOIN ma_giam_gia v ON v.ma_giam_gia = p.ma_giam_gia
                              WHERE p.ma_nguoi_dung = ? ORDER BY p.da_su_dung ASC, p.han_dung ASC, p.ma_phieu_giam_gia_nguoi_dung DESC");
        $st->execute([$ma_nguoi_dung]);
        $now = date('Y-m-d H:i:s');
        $ds = $st->fetchAll();
        foreach ($ds as &$r) {
            $ly_do = '';
            if ((int)$r['da_su_dung'] === 1) { $ly_do = 'Đã sử dụng'; }
            elseif ($r['han_dung'] !== null && $now > $r['han_dung']) { $ly_do = 'Đã hết hạn'; }
            elseif ((int)$r['trang_thai'] !== 1) { $ly_do = 'Mã đang tạm tắt'; }
            elseif ($now > $r['ngay_ket_thuc']) { $ly_do = 'Đã hết hạn'; }
            elseif ((int)$r['da_dung'] >= (int)$r['so_luong']) { $ly_do = 'Đã hết lượt dùng'; }
            $r['dung_duoc'] = ($ly_do === '');
            $r['ly_do'] = $ly_do;
        }
        unset($r);
        return $ds;
    } catch (Throwable $e) { error_log('[voucher_trong_vi] ' . $e->getMessage()); return []; }
}

/** Tìm mã giảm giá theo chuỗi mã. $khoa = true: khóa dòng (FOR UPDATE) trong transaction đặt tour. @return array|null */
function voucher_tim_theo_ma(PDO $pdo, string $ma, bool $khoa = false): ?array
{
    $st = $pdo->prepare('SELECT * FROM ma_giam_gia WHERE ma_so = ?' . ($khoa ? ' FOR UPDATE' : ''));
    $st->execute([$ma]);
    $v = $st->fetch();
    return $v ?: null;
}

/** Phiếu giảm giá trong ví của người dùng cho một mã. $khoa = true: FOR UPDATE. @return array|null */
function voucher_phieu_cua_nguoi_dung(PDO $pdo, int $ma_nguoi_dung, $ma_giam_gia, bool $khoa = false): ?array
{
    $ps = $pdo->prepare('SELECT * FROM phieu_giam_gia_nguoi_dung WHERE ma_nguoi_dung = ? AND ma_giam_gia = ?' . ($khoa ? ' FOR UPDATE' : ''));
    $ps->execute([$ma_nguoi_dung, $ma_giam_gia]);
    $p = $ps->fetch();
    return $p ?: null;
}

/** Người dùng đã có phiếu của mã này trong ví chưa. */
function voucher_phieu_ton_tai(PDO $pdo, int $ma_nguoi_dung, $ma_giam_gia): bool
{
    $ps = $pdo->prepare('SELECT 1 FROM phieu_giam_gia_nguoi_dung WHERE ma_nguoi_dung = ? AND ma_giam_gia = ?');
    $ps->execute([$ma_nguoi_dung, $ma_giam_gia]);
    return (bool)$ps->fetchColumn();
}

/** Thêm phiếu vào ví (bỏ qua nếu đã có). */
function voucher_phieu_them(PDO $pdo, int $ma_nguoi_dung, $ma_giam_gia, $han_dung): void
{
    $pdo->prepare('INSERT IGNORE INTO phieu_giam_gia_nguoi_dung (ma_nguoi_dung, ma_giam_gia, han_dung) VALUES (?, ?, ?)')
        ->execute([$ma_nguoi_dung, $ma_giam_gia, $han_dung]);
}

/** Hoàn lại 1 lượt dùng của mã khi đơn bị hủy. */
function voucher_hoan_luot(PDO $pdo, $ma_giam_gia): void
{
    $pdo->prepare('UPDATE ma_giam_gia SET da_dung = GREATEST(0, da_dung - 1) WHERE ma_giam_gia = ?')->execute([$ma_giam_gia]);
}

/** Đưa phiếu trong ví về trạng thái chưa dùng khi đơn bị hủy. */
function voucher_phieu_hoan(PDO $pdo, $ma_nguoi_dung, $ma_giam_gia): void
{
    $pdo->prepare('UPDATE phieu_giam_gia_nguoi_dung SET da_su_dung = 0, ngay_su_dung = NULL WHERE ma_nguoi_dung = ? AND ma_giam_gia = ?')
        ->execute([$ma_nguoi_dung, $ma_giam_gia]);
}

/** Tìm mã giảm giá theo khóa chính. @return array|null */
function voucher_tim_theo_id(PDO $pdo, $ma_giam_gia): ?array
{
    $vr = $pdo->prepare('SELECT * FROM ma_giam_gia WHERE ma_giam_gia = ?');
    $vr->execute([$ma_giam_gia]);
    $v = $vr->fetch();
    return $v ?: null;
}

/** Tiêu thụ 1 lượt dùng (chỉ khi còn lượt). @return bool true nếu thành công */
function voucher_tieu_thu_luot(PDO $pdo, $ma_giam_gia): bool
{
    $uv = $pdo->prepare('UPDATE ma_giam_gia SET da_dung = da_dung + 1 WHERE ma_giam_gia = ? AND da_dung < so_luong');
    $uv->execute([$ma_giam_gia]);
    return $uv->rowCount() === 1;
}

/** Đánh dấu phiếu trong ví đã dùng (chỉ khi chưa dùng). @return bool true nếu thành công */
function voucher_phieu_tieu_thu(PDO $pdo, int $ma_phieu): bool
{
    $up = $pdo->prepare('UPDATE phieu_giam_gia_nguoi_dung SET da_su_dung = 1, ngay_su_dung = NOW() WHERE ma_phieu_giam_gia_nguoi_dung = ? AND da_su_dung = 0');
    $up->execute([$ma_phieu]);
    return $up->rowCount() === 1;
}

/** Chuỗi mã (ma_so) của mã giảm giá theo khóa chính; rỗng nếu không có. */
function voucher_ma_so_theo_id(mysqli $conn, int $ma_vc): string
{
    $st_vc = $conn->prepare('SELECT ma_so FROM ma_giam_gia WHERE ma_giam_gia = ?');
    $st_vc->bind_param('i', $ma_vc);
    $st_vc->execute();
    $kq = (string)($st_vc->get_result()->fetch_column() ?: '');
    $st_vc->close();
    return $kq;
}

/** Tặng mã WELCOME vào ví (hạn 30 ngày, chỉ một lần mỗi tài khoản). @return bool true nếu vừa tặng mới */
function voucher_tang_chao_mung(int $ma_nguoi_dung): bool
{
    $st = pdo()->prepare("INSERT IGNORE INTO phieu_giam_gia_nguoi_dung (ma_nguoi_dung, ma_giam_gia, han_dung)
                          SELECT ?, ma_giam_gia, DATE_ADD(NOW(), INTERVAL 30 DAY) FROM ma_giam_gia WHERE ma_so = 'WELCOME' AND trang_thai = 1");
    $st->execute([$ma_nguoi_dung]);
    return $st->rowCount() > 0;
}
