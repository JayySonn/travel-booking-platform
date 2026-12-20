<?php
/**
 * reset_password.php — Đặt mật khẩu mới bằng liên kết gửi qua email (cùng giao diện với hộp thoại đăng nhập/đăng ký).
 * Token trong URL là chuỗi 64 ký tự hex; CSDL lưu bản băm SHA-256. Hết hạn sau 30 phút, dùng một lần.
 */
include APP_PATH . '/bootstrap.php';

$errors = [];
$form_error = '';
$valid_token = false;
$done = false;

$token = isset($_GET['token']) && is_string($_GET['token']) ? trim($_GET['token']) : '';
if ($token === '') {
    header('Location: index.php');
    exit();
}

$tokenOk = (bool)preg_match('/^[a-f0-9]{64}$/', $token);
$tokenHash = $tokenOk ? hash('sha256', $token) : '';

try {
    if ($tokenOk) {
        $st = pdo()->prepare('SELECT ma_nguoi_dung FROM nguoi_dung WHERE ma_dat_lai = ? AND han_dat_lai >= NOW() LIMIT 1');
        $st->execute([$tokenHash]);
        $valid_token = (bool)$st->fetch();
    }

    if ($valid_token && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $ip = client_ip();
        if (!csrf_ok()) {
            $form_error = MSG_CSRF_ERROR;
        } elseif (rate_blocked_seconds('reset_pw', 'ip:' . $ip, 10, 900) > 0) {
            $form_error = 'Bạn thao tác quá nhiều lần. Vui lòng thử lại sau ít phút.';
        } else {
            rate_hit('reset_pw', 'ip:' . $ip);
            $v = new Validator($_POST);
            $v->password('new_password', 'confirm_password', 'Mật khẩu mới');
            if ($v->fails()) {
                $errors = $v->errors();
            } else {
                // Cập nhật + hủy token trong cùng một câu lệnh có điều kiện => token chỉ dùng được một lần, kể cả khi gửi trùng
                $up = pdo()->prepare('UPDATE nguoi_dung SET mat_khau = ?, ma_dat_lai = NULL, han_dat_lai = NULL WHERE ma_dat_lai = ? AND han_dat_lai >= NOW()');
                $up->execute([hash_password($v->value('new_password')), $tokenHash]);
                if ($up->rowCount() > 0) {
                    $done = true;
                    $valid_token = false; // ẩn form
                } else {
                    $form_error = 'Liên kết không còn hiệu lực. Vui lòng yêu cầu lại.';
                    $valid_token = false;
                }
            }
        }
    }
} catch (Throwable $e) {
    error_log('reset_password.php: ' . $e->getMessage());
    $form_error = MSG_SYSTEM_ERROR;
    $valid_token = false;
}

// Giao diện: Views/site/reset_password.php
require VIEW_PATH . '/site/reset_password.php';
