<?php
/**
 * forgot_password.php — Yêu cầu liên kết đặt lại mật khẩu qua email (trang đầy đủ, cùng giao diện với hộp thoại đăng nhập/đăng ký).
 * Hộp thoại "Quên mật khẩu" trong footer.php và trang này dùng chung quen_mat_khau_gui_lien_ket() (app/Core + app/Services):
 * luôn trả thông báo CHUNG, giới hạn tần suất theo email + IP, token 256-bit chỉ lưu bản băm SHA-256, hiệu lực 30 phút, dùng một lần.
 */
include APP_PATH . '/bootstrap.php';

$errors = [];
$form_error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $form_error = MSG_CSRF_ERROR;
    } else {
        $kq = quen_mat_khau_gui_lien_ket($_POST);
        $done = $kq['ok'];
        $errors = $kq['errors'];
        $form_error = $kq['error'];
    }
}

// Giao diện: Views/site/forgot_password.php
require VIEW_PATH . '/site/forgot_password.php';
