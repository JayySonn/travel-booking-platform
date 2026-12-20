<?php
/**
 * login_admin.php — Đăng nhập quản trị.
 * PDO prepared statements; CSRF; khóa tài khoản 10 phút sau 5 lần sai (cột FailedAttempts/LockUntil có sẵn)
 * + giới hạn theo IP (bảng rate_limits); thông báo lỗi chung; session_regenerate_id khi thành công.
 * Chỉ đăng nhập bằng tên đăng nhập + mật khẩu (đã bỏ đăng nhập Google cho quản trị).
 */
include APP_PATH . '/bootstrap.php';

// Nếu đã đăng nhập Admin rồi thì chuyển thẳng vào Dashboard
if (isset($_SESSION['ma_quan_tri'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$error = '';
$MAX_FAILS = 5;
$WINDOW = 15 * 60;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ip = client_ip();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $key = 'a:' . mb_strtolower($username, 'UTF-8');

    if (!csrf_ok()) {
        $error = MSG_CSRF_ERROR;
    } elseif ($username === '' || $password === '' || mb_strlen($username, 'UTF-8') > 50 || strlen($password) > 128) {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } elseif (($wait = max(
        rate_blocked_seconds('login_admin_fail', 'ip:' . $ip, $MAX_FAILS * 3, $WINDOW),
        rate_blocked_seconds('login_admin_fail', $key, $MAX_FAILS, $WINDOW)
    )) > 0) {
        $error = 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ' . ceil($wait / 60) . ' phút.';
    } else {
        try {
            $pdo = pdo();
            $st = $pdo->prepare('SELECT ma_quan_tri, ten_dang_nhap, mat_khau, so_lan_sai, khoa_den FROM quan_tri WHERE ten_dang_nhap = ? LIMIT 1');
            $st->execute([$username]);
            $row = $st->fetch();

            // Tài khoản đang bị khóa theo cột LockUntil (khóa 10 phút sau 5 lần sai)
            if ($row && !empty($row['khoa_den']) && strtotime($row['khoa_den']) > time()) {
                $minutes = (int)ceil((strtotime($row['khoa_den']) - time()) / 60);
                $error = 'Tài khoản đang bị khóa do nhập sai nhiều lần. Thử lại sau ' . $minutes . ' phút.';
            } elseif ($row && password_verify($password, $row['mat_khau'])) {
                $pdo->prepare('UPDATE quan_tri SET so_lan_sai = 0, khoa_den = NULL, dang_nhap_cuoi = NOW() WHERE ma_quan_tri = ?')->execute([$row['ma_quan_tri']]);
                rate_clear('login_admin_fail', $key);
                session_regenerate_id(true); // chống Session Fixation
                $_SESSION['ma_quan_tri'] = (int)$row['ma_quan_tri'];
                $_SESSION['admin_user'] = $row['ten_dang_nhap'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header("Location: admin_dashboard.php");
                exit();
            } else {
                rate_hit('login_admin_fail', $key);
                rate_hit('login_admin_fail', 'ip:' . $ip);
                if ($row) {
                    $attempts = (int)$row['so_lan_sai'] + 1;
                    if ($attempts >= $MAX_FAILS) {
                        $pdo->prepare('UPDATE quan_tri SET so_lan_sai = ?, khoa_den = ? WHERE ma_quan_tri = ?')
                            ->execute([$attempts, date('Y-m-d H:i:s', time() + 600), $row['ma_quan_tri']]);
                    } else {
                        $pdo->prepare('UPDATE quan_tri SET so_lan_sai = ? WHERE ma_quan_tri = ?')->execute([$attempts, $row['ma_quan_tri']]);
                    }
                }
                // Thông báo chung: không cho biết tên đăng nhập có tồn tại hay không
                $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
            }
        } catch (Throwable $e) {
            error_log('login_admin.php: ' . $e->getMessage());
            $error = MSG_SYSTEM_ERROR;
        }
    }
}

$anh_nen = anh_nen_diem_den();   // ảnh điểm đến nét nhất (app/Core + app/Services);

// Giao diện: Views/admin/login.php
require VIEW_PATH . '/admin/login.php';
