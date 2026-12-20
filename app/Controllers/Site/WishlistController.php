<?php
/**
 * wishlist.php — Danh sách tour yêu thích của khách (bấm tim ở mọi thẻ tour). Cần đăng nhập.
 */
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';
yeu_cau_dang_nhap('wishlist.php');

$uid = (int)$_SESSION['ma_nguoi_dung'];
$tours = tour_lay($conn, 'EXISTS (SELECT 1 FROM yeu_thich y WHERE y.ma_tour = t.ma_tour AND y.ma_nguoi_dung = ?)', 'i', [$uid],
                  '(SELECT MAX(y.ma_yeu_thich) FROM yeu_thich y WHERE y.ma_tour = t.ma_tour AND y.ma_nguoi_dung = ' . $uid . ') DESC', 60);
foreach ($tours as &$t) { $t['_da_yeu_thich'] = true; }
unset($t);

// Giao diện: Views/site/wishlist.php
require VIEW_PATH . '/site/wishlist.php';
