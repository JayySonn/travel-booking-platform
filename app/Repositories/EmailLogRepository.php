<?php
/**
 * app/Repositories/EmailLogRepository.php — TẦNG DỮ LIỆU — bảng nhat_ky_email (hàng đợi và nhật ký email).
 */

/** Đọc một dòng nhật ký email. @return array|false */
function email_nhat_ky_tim(PDO $pdo, int $ma_email)
{
    $st = $pdo->prepare('SELECT * FROM nhat_ky_email WHERE ma_email = ?');
    $st->execute([$ma_email]);
    return $st->fetch();
}

/** Ghi lỗi gần nhất (không đổi trạng thái). */
function email_nhat_ky_ghi_loi(PDO $pdo, int $ma_email, string $loi): void
{
    $pdo->prepare("UPDATE nhat_ky_email SET loi_cuoi = ? WHERE ma_email = ?")->execute([$loi, $ma_email]);
}

/** Ghi kết quả một lần gửi: đổi trạng thái, tăng số lần thử, ghi lỗi (null nếu thành công). */
function email_nhat_ky_ghi_ket_qua(PDO $pdo, int $ma_email, string $trang_thai, ?string $loi): void
{
    $pdo->prepare('UPDATE nhat_ky_email SET trang_thai = ?, so_lan_thu = so_lan_thu + 1, lan_thu_cuoi = NOW(), loi_cuoi = ? WHERE ma_email = ?')
        ->execute([$trang_thai, $loi, $ma_email]);
}

/** Thêm email vào nhật ký ở trạng thái chờ gửi. @return int mã email mới */
function email_nhat_ky_them(PDO $pdo, string $den, string $tieu_de, string $noi_dung): int
{
    $pdo->prepare("INSERT INTO nhat_ky_email (dia_chi_nhan, tieu_de, noi_dung, trang_thai) VALUES (?, ?, ?, 'cho_gui')")
        ->execute([$den, $tieu_de, $noi_dung]);
    return (int)$pdo->lastInsertId();
}

/** Xóa nội dung đã lưu (email chứa liên kết bí mật). */
function email_nhat_ky_xoa_noi_dung(PDO $pdo, int $ma_email): void
{
    $pdo->prepare('UPDATE nhat_ky_email SET noi_dung = NULL WHERE ma_email = ?')->execute([$ma_email]);
}
