<?php
/**
 * admin_dem_viec.php — Trả về JSON số việc cần xử lý của từng mục menu quản trị.
 * navbar_admin.php gọi định kỳ để cập nhật huy hiệu và báo "có đơn mới" mà không cần tải lại trang.
 * Chỉ quản trị viên đã đăng nhập, chỉ nhận GET, không ghi dữ liệu.
 */
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['ma_quan_tri'])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['ok' => false]);
    exit;
}
include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Services/AdminBadgeService.php';
session_write_close();   // chỉ đọc: nhả khóa phiên để không chặn các yêu cầu khác của quản trị viên
echo json_encode(['ok' => true, 'dem' => adm_dem_viec($conn)], JSON_UNESCAPED_UNICODE);
