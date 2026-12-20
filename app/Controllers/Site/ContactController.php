<?php 
include APP_PATH . '/bootstrap.php'; 

// Mã CSRF dùng chung toàn site (app/bootstrap.php đã bật session an toàn)
csrf_token();

$success_msg = '';

// Dữ liệu form lưu lại khi submit lỗi (tránh bắt người dùng gõ lại từ đầu)
$form_data = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => ''
];

// Nhận dữ liệu pre-fill từ các liên kết yêu cầu báo giá Vé máy bay / Khách sạn
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!empty($_GET['subject']) && is_string($_GET['subject'])) {
        $form_data['subject'] = mb_substr(trim($_GET['subject']), 0, 100, 'UTF-8');
    }
    if (!empty($_GET['message']) && is_string($_GET['message'])) {
        $form_data['message'] = mb_substr(trim($_GET['message']), 0, 2000, 'UTF-8');
    }
}

// Lưu trữ lỗi từng trường cụ thể để hiển thị label đỏ dưới ô nhập
$field_errors = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'message' => ''
];

// Giới hạn chống spam: mỗi IP / mỗi email chỉ gửi lại sau CONTACT_COOLDOWN giây
const CONTACT_COOLDOWN = 60;
const CONTACT_MESSAGE_MAX = 2000;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    // Giữ lại dữ liệu người dùng đã nhập để hiện lại khi có lỗi
    foreach (['name', 'email', 'phone', 'subject', 'message'] as $k) {
        $form_data[$k] = isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
    }

    if (!csrf_ok()) {
        // Token sai/hết hạn: không xử lý dữ liệu
        $field_errors['message'] = MSG_CSRF_ERROR;
    } else {
        // Kiểm tra dữ liệu phía server (nguồn kiểm tra chính)
        $v = new Validator($_POST);
        $v->name('name', 'Họ tên');
        $v->email('email', 'Email');
        $v->phone('phone', 'Số điện thoại');
        $v->text('subject', 'Chủ đề', 0, 100, false, false);
        $v->text('message', 'Nội dung liên hệ', 10, CONTACT_MESSAGE_MAX, true, true);
        foreach ($v->errors() as $f => $msg) {
            if (isset($field_errors[$f])) { $field_errors[$f] = $msg; }
        }

        // Chống spam: mỗi IP và mỗi email phải chờ giữa 2 lần gửi
        if (!$v->fails()) {
            $wait = max(
                cooldown_remaining('contact_ip', client_ip(), CONTACT_COOLDOWN),
                cooldown_remaining('contact_mail', $v->value('email'), CONTACT_COOLDOWN)
            );
            if ($wait > 0) {
                $field_errors['message'] = 'Bạn vừa gửi liên hệ. Vui lòng chờ ' . $wait . ' giây rồi gửi lại.';
            }
        }

        if (!array_filter($field_errors)) {
            $name = $v->value('name');
            $email = $v->value('email');
            $clean_phone = $v->value('phone');
            $subject = (string)$v->value('subject', '');
            $db_message = $v->value('message');
            if ($subject !== '') {
                $db_message = "[Chủ đề: " . $subject . "]\n\n" . $db_message;
            }

            try {
                // Prepared statement (PDO) chống SQL Injection
                $st = pdo()->prepare("INSERT INTO lien_he (ho_ten, email, so_dien_thoai, noi_dung, trang_thai, ngay_tao) VALUES (?, ?, ?, ?, 0, NOW())");
                $st->execute([$name, $email, $clean_phone, $db_message]);

                rate_hit('contact_ip', client_ip());
                rate_hit('contact_mail', $email);

                $success_msg = "Cảm ơn " . e($name) . "! Yêu cầu của bạn đã được gửi thành công. Đội ngũ Miền Tây Travel sẽ liên hệ phản hồi sớm nhất.";
                // Xóa trắng dữ liệu form khi gửi thành công
                $form_data = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
            } catch (Throwable $ex) {
                error_log('[contact] ' . $ex->getMessage());
                $field_errors['message'] = MSG_SYSTEM_ERROR;
            }
        }
    }
}

// Giao diện: Views/site/contact.php
require VIEW_PATH . '/site/contact.php';
