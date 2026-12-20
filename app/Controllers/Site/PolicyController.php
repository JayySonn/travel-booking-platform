<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}
include APP_PATH . '/bootstrap.php';

$tab = in_array($_GET['tab'] ?? '', ['terms','privacy','cancel']) ? ($_GET['tab'] ?? 'terms') : 'terms';
$tab_titles = [
    'terms'   => 'Điều Khoản Sử Dụng',
    'privacy' => 'Chính Sách Bảo Mật',
    'cancel'  => 'Điều Kiện Hủy Tour',
];

// Giao diện: Views/site/policy.php
require VIEW_PATH . '/site/policy.php';
