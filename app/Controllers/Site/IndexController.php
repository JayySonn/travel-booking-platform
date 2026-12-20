<?php
/**
 * index.php — Trang chủ (Giai đoạn 5.5).
 * Thứ tự: Hero + tìm kiếm → Deal hot (slider, admin quản lý) → Khám phá điểm đến → Tour giờ chót (đếm ngược, kiểm tra hạn ở server)
 *         → Tour trong nước theo tab → Kinh nghiệm du lịch (băng chuyền) → Cam kết → Ô dịch vụ → (footer: bản tin + chân trang)
 * Mọi số liệu lấy từ CSDL; mục nào chưa có dữ liệu thì ẩn (không hiển thị dữ liệu giả).
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
// Đã đăng nhập mà vào index.php?dang_nhap=1&redirect=... thì đi thẳng tới trang đích (chặn vòng lặp tự chuyển về chính nó)
if (isset($_GET['dang_nhap']) && !empty($_SESSION['ma_nguoi_dung'])) {
    $dich = safe_redirect_target($_GET['redirect'] ?? '', 'index.php');
    header('Location: ' . (strpos($dich, 'dang_nhap') !== false ? 'index.php' : $dich));
    exit();
}
require_once VIEW_PATH . '/components/tour_card.php';
header('Content-Type: text/html; charset=UTF-8');

$uid = (int)($_SESSION['ma_nguoi_dung'] ?? 0);
$da_yt = $uid > 0 ? array_flip(yeu_thich_ids($uid)) : [];
/** Gắn cờ tim cho danh sách tour của người dùng đang đăng nhập. */
$gan_tim = function (array $ds) use ($da_yt): array { foreach ($ds as &$t) { $t['_da_yeu_thich'] = isset($da_yt[(int)$t['ma_tour']]); } unset($t); return $ds; };
/** Liên kết banner: dùng banner_lien_ket_hop_le() (app/Core + app/Services). Liên kết rỗng/sai thì KHÔNG hiện liên kết và nút, không tự chuyển về trang khác. */

// 1. Deal hot: banner đang hiệu lực (admin quản lý ở admin_banner.php)
$banners = tour_q($conn, "SELECT * FROM banner WHERE trang_thai = 1 AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= NOW()) AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc > NOW()) ORDER BY thu_tu ASC, ma_banner ASC LIMIT 8");

// 2. Điểm đến nổi bật (kèm số tour)
$diem_den = tour_q($conn, "SELECT d.ma_diem_den, d.ten_diem_den, d.mien, d.anh_dai_dien, COUNT(t.ma_tour) AS so_tour
                           FROM diem_den d LEFT JOIN tours t ON t.ma_diem_den = d.ma_diem_den
                           WHERE d.trang_thai = 1 AND d.noi_bat = 1
                           GROUP BY d.ma_diem_den, d.ten_diem_den, d.mien, d.anh_dai_dien, d.thu_tu
                           ORDER BY d.thu_tu ASC, so_tour DESC, d.ten_diem_den ASC LIMIT 12");
$anh_hero = '';
foreach ($diem_den as $d) { if (!empty($d['anh_dai_dien'])) { $anh_hero = $d['anh_dai_dien']; break; } }

// 3. Tour giờ chót: chỉ lấy chương trình CÒN HẠN và CÒN SUẤT (kiểm tra ngay trong SQL, không tin đồng hồ trình duyệt)
$flash_where = "EXISTS (SELECT 1 FROM tour_gio_chot f WHERE f.ma_tour = t.ma_tour AND f.trang_thai = 'Active' AND f.ngay_bat_dau <= NOW() AND f.ngay_ket_thuc > NOW() AND f.da_ban < f.so_suat)";
$flash_order = "(SELECT MIN(f.ngay_ket_thuc) FROM tour_gio_chot f WHERE f.ma_tour = t.ma_tour AND f.trang_thai = 'Active' AND f.ngay_bat_dau <= NOW() AND f.ngay_ket_thuc > NOW() AND f.da_ban < f.so_suat) ASC";
$tour_flash = $gan_tim(tour_lay($conn, $flash_where, '', [], $flash_order, 6));

// 3b. Slide của "Deal hot hôm nay": mỗi banner admin thêm là một slide (ảnh, tiêu đề, nút, liên kết do admin nhập).
//     Tour giờ chót có mục riêng ở dưới nên KHÔNG chèn vào đây.
$slides = [];
foreach ($banners as $b) {
    $slides[] = ['loai' => 'banner', 'b' => $b];
}

// 5. Tour trong nước theo tab
$tab_tour = [
    'noi-bat' => ['Nổi bật', 'list_tours.php', $gan_tim(tour_lay($conn, '1=1', '', [], "(t.noi_bat IS NULL OR t.noi_bat = '') ASC, t.ma_tour DESC", 8))],
    'bac' => ['Miền Bắc', 'list_tours.php?mien=' . rawurlencode('Bắc'), $gan_tim(tour_lay($conn, 't.mien = ?', 's', ['Bắc'], 't.ma_tour DESC', 8))],
    'trung' => ['Miền Trung', 'list_tours.php?mien=Trung', $gan_tim(tour_lay($conn, 't.mien = ?', 's', ['Trung'], 't.ma_tour DESC', 8))],
    'nam' => ['Miền Nam', 'list_tours.php?mien=Nam', $gan_tim(tour_lay($conn, 't.mien = ?', 's', ['Nam'], 't.ma_tour DESC', 8))],
];

// 6. Kinh nghiệm du lịch: 3 bài đang hiển thị, mới nhất trước (lấy từ bảng tin_tuc, do admin quản lý ở admin_news.php)
$bai_viet = tour_q($conn, 'SELECT ma_tin, tieu_de, mo_ta, anh_dai_dien, chuyen_muc, ngay_dang FROM tin_tuc WHERE trang_thai = 1 ORDER BY ngay_dang DESC, ma_tin DESC LIMIT 8');

// Giao diện: Views/site/index.php
require VIEW_PATH . '/site/index.php';
