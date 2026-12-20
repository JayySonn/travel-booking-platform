<?php
/**
 * gio_tour.php — Giỏ tour: các tour khách đã "thêm vào giỏ" để quyết định sau. Mỗi tour vẫn đặt riêng ở trang chi tiết
 * (mỗi tour có ngày khởi hành, chỗ trống và điều kiện riêng nên không gộp thanh toán). Giá hiển thị tính lại ở server.
 */
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';
yeu_cau_dang_nhap('gio_tour.php');

$uid = (int)$_SESSION['ma_nguoi_dung'];
$pdo = pdo();
$st = $pdo->prepare("SELECT g.ma_gio_tour, g.ma_tour, g.ngay_khoi_hanh, t.ten_tour, t.anh_dai_dien, t.thoi_luong
                     FROM gio_tour g JOIN tours t ON t.ma_tour = g.ma_tour WHERE g.ma_nguoi_dung = ? ORDER BY g.ma_gio_tour DESC");
$st->execute([$uid]);
$muc = $st->fetchAll();
$tong = 0;
foreach ($muc as &$m) {
    $ngay = $m['ngay_khoi_hanh'];
    $het_han = ($ngay !== null && $ngay < date('Y-m-d'));
    $g = gia_ap_dung($pdo, (int)$m['ma_tour'], ($ngay !== null && !$het_han) ? $ngay : null);
    $m['gia'] = $g['gia'] ?? 0;
    $m['gia_goc'] = $g['gia_goc'] ?? 0;
    $m['het_han'] = $het_han;
    if (!$het_han) { $tong += $m['gia']; }
}
unset($m);

// Giao diện: Views/site/gio_tour.php
require VIEW_PATH . '/site/gio_tour.php';
