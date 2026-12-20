<?php
/**
 * ajax_filter_tours.php — Trả về vùng kết quả (HTML) của trang danh sách tour theo bộ lọc, dùng cho lọc không tải lại trang.
 * Dùng chung logic với list_tours.php (app/Views/components/tour_card.php::tour_loc) nên kết quả hai nơi luôn giống nhau.
 * Tham số được chuẩn hóa/kiểm tra ở server; mọi truy vấn dùng prepared statement.
 */
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') { json_response(['ok' => false, 'loi' => 'Yêu cầu không hợp lệ.'], 405); }
if (rate_blocked_seconds('loc_tour', client_ip(), 120, 60) > 0) { json_response(['ok' => false, 'loi' => 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít giây.'], 429); }
rate_hit('loc_tour', client_ip());

$f = tour_loc_chuan_hoa($_GET);
$kq = tour_loc($conn, $f);
json_response([
    'ok' => true,
    'tong' => $kq['tong'],
    'qs' => tour_loc_qs($f, ['page' => $kq['trang']]),
    'html' => tour_loc_html($conn, $f, $kq),
]);
