<?php
/**
 * list_tours.php — Trang kết quả tìm kiếm / danh sách tour trong nước (Giai đoạn 5.3).
 * Bộ lọc: điểm đến, điểm khởi hành, tháng khởi hành, giá, số ngày, đánh giá; sắp xếp; phân trang; lọc AJAX có khung chờ.
 * Toàn bộ logic truy vấn nằm ở app/Views/components/tour_card.php (tour_loc) để dùng chung với ajax_filter_tours.php.
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';
header('Content-Type: text/html; charset=UTF-8');

$f = tour_loc_chuan_hoa($_GET);
$kq = tour_loc($conn, $f);
$tc = tour_loc_tuy_chon();
$ds_xp = tour_q($conn, 'SELECT d.ma_diem_khoi_hanh, d.ten_diem FROM diem_khoi_hanh d WHERE EXISTS (SELECT 1 FROM tours t WHERE t.ma_diem_khoi_hanh = d.ma_diem_khoi_hanh) ORDER BY d.ten_diem');

// Tiêu đề trang theo bộ lọc chính
$tieu_de = 'Tất cả tour trong nước';
if ($f['diem_den'] > 0) { $r = tour_q($conn, 'SELECT ten_diem_den FROM diem_den WHERE ma_diem_den = ?', 'i', [$f['diem_den']]); if ($r) { $tieu_de = 'Tour ' . $r[0]['ten_diem_den']; } }
elseif ($f['nhom'] !== '') { $r = tour_q($conn, 'SELECT ten_nhom FROM nhom_tour WHERE ma_ngan = ?', 's', [$f['nhom']]); if ($r) { $tieu_de = $r[0]['ten_nhom']; } }
elseif ($f['mien'] !== '') { $tieu_de = 'Tour Miền ' . $f['mien']; }
elseif ($f['loai'] === 'trong-ngay') { $tieu_de = 'Tour trong ngày'; }
elseif ($f['khuyen_mai']) { $tieu_de = 'Tour đang khuyến mãi'; }
elseif ($f['q'] !== '') { $tieu_de = 'Kết quả cho "' . $f['q'] . '"'; }

// Giao diện: Views/site/list_tours.php
require VIEW_PATH . '/site/list_tours.php';
