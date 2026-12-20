<?php
/**
 * register.php — Đăng ký tài khoản khách hàng.
 * Kiểm tra dữ liệu bằng Validator (server) + assets/js/form-validate.js (client); PDO prepared statements; CSRF; giới hạn tần suất.
 */
include APP_PATH . '/bootstrap.php'; // app/bootstrap.php tự khởi động phiên (cookie HttpOnly/SameSite) và nạp app/Core/Validator.php, security.php

$errors = [];      // lỗi theo từng trường
$form_error = '';  // lỗi chung của form
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $form_error = MSG_CSRF_ERROR;
    } else {
        // Dùng chung hàm với modal đăng ký (api_site.php) để hai nơi luôn cùng quy tắc kiểm tra + tặng voucher WELCOME
        $mat_khau = (string)($_POST['password'] ?? '');
        $kq = dang_ky_nguoi_dung($_POST);
        $errors = $kq['errors'];
        $form_error = $kq['error'];
        if ($kq['ok']) {
            dang_nhap_nguoi_dung((string)($_POST['username'] ?? ''), $mat_khau);   // đăng nhập luôn để thấy quà chào mừng
            $success = 'Đăng ký thành công! Đang chuyển về trang chủ...';
        }
    }
}

// Giao diện: Views/site/register.php
require VIEW_PATH . '/site/register.php';
