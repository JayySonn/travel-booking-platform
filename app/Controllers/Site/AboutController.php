<?php
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';

// ─── DATABASE (schema thực tế: tours không có Destination) ────────────────────
$categories = [];
$r_cats = mysqli_query($conn, "SELECT ma_danh_muc, ten_danh_muc FROM danh_muc ORDER BY ma_danh_muc ASC LIMIT 6");
if ($r_cats) { while ($row = mysqli_fetch_assoc($r_cats)) $categories[] = $row; }

$total_tours = 0;
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM tours");
if ($r && $row = mysqli_fetch_assoc($r)) $total_tours = (int)$row['c'];
// ─────────────────────────────────────────────────────────────────────────────

$cat_images = [
    'Du Lịch Biển'       => 'image/giao-dien/giao-dien-2f91db32c2.jpg',
    'Du Lịch Núi Rừng'   => 'image/giao-dien/giao-dien-08c721dfd7.jpg',
    'Du lịch Miền Tây'   => 'image/giao-dien/giao-dien-50aa5e8923.jpg',
    'Du lịch Hành Hương' => 'image/giao-dien/giao-dien-de7beb4bb8.jpg',
    'Du lịch Hải Đảo'    => 'image/giao-dien/giao-dien-58e90cc30d.jpg',
    'Du Lịch Miền Trung' => 'image/giao-dien/giao-dien-5ccbedac8c.jpg',
];
$fallback = array_values($cat_images);

// Giao diện: Views/site/about.php
require VIEW_PATH . '/site/about.php';
