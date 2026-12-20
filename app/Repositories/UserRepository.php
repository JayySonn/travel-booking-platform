<?php
/**
 * app/Repositories/UserRepository.php — TẦNG DỮ LIỆU — người dùng (hồ sơ liên hệ).
 */

/** Họ tên, email, số điện thoại của tài khoản (gợi ý thông tin liên hệ khi đặt tour). @return array */
function nguoi_dung_ho_so_lien_he(mysqli $conn, int $uid): array
{
    $st_u = mysqli_prepare($conn, 'SELECT ho_ten, email, so_dien_thoai FROM nguoi_dung WHERE ma_nguoi_dung = ?');
    mysqli_stmt_bind_param($st_u, 'i', $uid);
    mysqli_stmt_execute($st_u);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st_u)) ?: [];
    mysqli_stmt_close($st_u);
    return $r;
}

/** Tìm tài khoản theo tên đăng nhập HOẶC email (để đăng nhập). @return array|false */
function nguoi_dung_tim_de_dang_nhap(string $login)
{
    $st = pdo()->prepare('SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, mat_khau FROM nguoi_dung WHERE ten_dang_nhap = ? OR email = ? LIMIT 1');
    $st->execute([$login, $login]);
    return $st->fetch();
}

/** Ghi mật khẩu đã băm (nâng cấp thuật toán băm khi đăng nhập). */
function nguoi_dung_doi_mat_khau($ma_nguoi_dung, string $mat_khau_bam): void
{
    pdo()->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ?')->execute([$mat_khau_bam, $ma_nguoi_dung]);
}

/** Các tài khoản trùng tên đăng nhập hoặc email (tối đa 2 dòng). @return array<int,array> */
function nguoi_dung_tim_trung(PDO $pdo, $ten_dang_nhap, $email): array
{
    $st = $pdo->prepare('SELECT ten_dang_nhap, email FROM nguoi_dung WHERE ten_dang_nhap = ? OR email = ? LIMIT 2');
    $st->execute([$ten_dang_nhap, $email]);
    return $st->fetchAll();
}

/** Tạo tài khoản. $tham_so theo thứ tự: ho_ten, email, so_dien_thoai, ten_dang_nhap, mat_khau(đã băm), gioi_tinh, ngay_sinh. @return int mã người dùng mới */
function nguoi_dung_tao(PDO $pdo, array $tham_so): int
{
    $pdo->prepare('INSERT INTO nguoi_dung (ho_ten, email, so_dien_thoai, ten_dang_nhap, mat_khau, gioi_tinh, ngay_sinh) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute($tham_so);
    return (int)$pdo->lastInsertId();
}

/** Tài khoản đầu tiên có email này (khôi phục mật khẩu). @return array|false */
function nguoi_dung_tim_theo_email(string $email)
{
    $st = pdo()->prepare('SELECT ma_nguoi_dung, ho_ten FROM nguoi_dung WHERE email = ? ORDER BY ma_nguoi_dung ASC LIMIT 1');
    $st->execute([$email]);
    return $st->fetch();
}

/** Lưu mã đặt lại mật khẩu (đã băm) cho mọi tài khoản dùng chung email. */
function nguoi_dung_dat_ma_dat_lai(string $token_bam, string $het_han, string $email): void
{
    pdo()->prepare('UPDATE nguoi_dung SET ma_dat_lai = ?, han_dat_lai = ? WHERE email = ?')->execute([$token_bam, $het_han, $email]);
}
