<?php
if (!function_exists('cai_dat_lay')) { http_response_code(403); exit; }   // thành phần dùng chung: không truy cập trực tiếp
/**
 * navbar.php — Đầu trang dùng chung (Giai đoạn 5.2): thanh trên cùng + menu chính có mega menu "Tour".
 * Dữ liệu động: hotline/email từ bảng cai_dat (trống thì ẩn), danh sách tỉnh từ bảng diem_den (tự cập nhật khi admin thêm điểm đến).
 * Đăng nhập/đăng ký mở bằng modal (nằm trong footer.php); đường dẫn index.php?dang_nhap=1 cũng tự mở hộp thoại đăng nhập.
 */
require_once VIEW_PATH . '/components/tour_card.php';

$ma_nd = (int)($_SESSION['ma_nguoi_dung'] ?? 0);
$ten_hien_thi = (string)($_SESSION['user_name'] ?? $_SESSION['user'] ?? 'Bạn');
$trang = basename($_SERVER['PHP_SELF'] ?? '');
$la = fn(array $ds) => in_array($trang, $ds, true);
$la_khuyen_mai = ($trang === 'list_tours.php' && !empty($_GET['khuyen_mai']));

$hotline = trim((string)(cai_dat_lay('hotline_trong_nuoc') ?: cai_dat_lay('so_dien_thoai')));
$hotline_doan = trim((string)cai_dat_lay('hotline_khach_doan'));
$email_lh = trim((string)cai_dat_lay('email_lien_he'));
$so_tel = fn(string $s) => preg_replace('/\D+/', '', $s);

$dem_tim = $ma_nd ? count(yeu_thich_ids($ma_nd)) : 0;
$dem_gio = $ma_nd ? gio_dem($ma_nd) : 0;

// Danh sách điểm đến theo miền (tự sinh từ CSDL)
$mm_mien = ['Bắc' => [], 'Trung' => [], 'Nam' => []];
foreach (tour_q($conn, "SELECT d.ma_diem_den, d.ten_diem_den, d.mien, COUNT(t.ma_tour) AS so_tour
                        FROM diem_den d LEFT JOIN tours t ON t.ma_diem_den = d.ma_diem_den
                        WHERE d.trang_thai = 1 GROUP BY d.ma_diem_den, d.ten_diem_den, d.mien, d.thu_tu
                        ORDER BY d.thu_tu ASC, d.ten_diem_den ASC") as $r) {
    $mm_mien[$r['mien']][] = $r;
}
$mm_trong_ngay = tour_q($conn, 'SELECT ma_tour, ten_tour FROM tours WHERE so_ngay = 1 ORDER BY ma_tour DESC LIMIT 8');
$mm_hanh_huong = tour_q($conn, "SELECT t.ma_tour, t.ten_tour FROM tours t JOIN tour_nhom g ON g.ma_tour = t.ma_tour JOIN nhom_tour n ON n.ma_nhom_tour = g.ma_nhom_tour
                                WHERE n.ma_ngan = 'hanh-huong' AND n.trang_thai = 1 ORDER BY t.ma_tour DESC LIMIT 8");
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">

<a class="mtt-bo-qua" href="#noi-dung-chinh">Bỏ qua menu, tới nội dung chính</a>

<div class="mtt-topbar">
    <div class="container d-flex justify-content-between align-items-center gap-3">
        <div class="mtt-top-trai">
            <?php if ($hotline !== ''): ?>
                <a href="tel:<?= e($so_tel($hotline)) ?>"><i class="bi bi-telephone-fill" aria-hidden="true"></i> <span class="d-none d-sm-inline">Tour trong nước:</span> <strong><?= e($hotline) ?></strong></a>
            <?php endif; ?>
            <?php if ($hotline_doan !== ''): ?>
                <a href="tel:<?= e($so_tel($hotline_doan)) ?>" class="d-none d-md-inline-flex"><i class="bi bi-people-fill" aria-hidden="true"></i> Khách đoàn: <strong><?= e($hotline_doan) ?></strong></a>
            <?php endif; ?>
            <?php if ($email_lh !== ''): ?>
                <a href="mailto:<?= e($email_lh) ?>" class="d-none d-lg-inline-flex"><i class="bi bi-envelope-fill" aria-hidden="true"></i> <?= e($email_lh) ?></a>
            <?php endif; ?>
        </div>
        <div class="mtt-top-phai">
            <a href="wishlist.php" class="mtt-top-icon" aria-label="Tour yêu thích" title="Tour yêu thích">
                <i class="bi bi-heart" aria-hidden="true"></i>
                <span class="mtt-badge js-dem-tim"<?= $dem_tim > 0 ? '' : ' hidden' ?>><?= $dem_tim ?></span>
            </a>
            <a href="gio_tour.php" class="mtt-top-icon" aria-label="Giỏ tour" title="Giỏ tour">
                <i class="bi bi-cart3" aria-hidden="true"></i>
                <span class="mtt-badge js-dem-gio"<?= $dem_gio > 0 ? '' : ' hidden' ?>><?= $dem_gio ?></span>
            </a>
        </div>
    </div>
</div>

<nav class="navbar navbar-expand-xxl sticky-top mtt-navbar" aria-label="Thanh điều hướng chính">
    <div class="container">
        <a class="navbar-brand" href="index.php" title="Miền Tây Travel - Trang chủ">
            <img src="image/giao-dien/giao-dien-6469dbfb8a.png" width="44" height="44" alt="Miền Tây Travel Logo" class="brand-logo" data-fb="<?= e(TC_ANH_DU_PHONG) ?>">
            <span class="brand-text">MIỀNTÂY <span class="brand-accent">TRAVEL</span></span>
        </a>

        <button class="navbar-toggler mtt-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu điều hướng">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-xxl-4 align-items-xxl-center mtt-nav-list">

                <li class="nav-item mm-item">
                    <a class="nav-link mtt-nav-link mm-toggle<?= ($la(['list_tours.php', 'detail.php']) && !$la_khuyen_mai) ? ' active' : '' ?>" href="index.php" aria-haspopup="true" aria-expanded="false" aria-controls="mmPanel">
                        Tour <i class="bi bi-chevron-down mm-mui-ten" aria-hidden="true"></i>
                    </a>
                    <div class="mm-panel" id="mmPanel">
                        <div class="container mm-khung">
                            <div class="mm-tabs" role="tablist" aria-label="Loại tour">
                                <button type="button" class="mm-tab is-on" role="tab" data-pane="trong-nuoc" aria-selected="true"><i class="bi bi-map" aria-hidden="true"></i> Trong nước</button>
                                <button type="button" class="mm-tab" role="tab" data-pane="trong-ngay" aria-selected="false"><i class="bi bi-sun" aria-hidden="true"></i> Trong ngày</button>
                                <button type="button" class="mm-tab" role="tab" data-pane="hanh-huong" aria-selected="false"><i class="bi bi-flower1" aria-hidden="true"></i> Hành hương</button>
                            </div>
                            <div class="mm-noi-dung">
                                <div class="mm-pane is-on" data-pane="trong-nuoc" role="tabpanel">
                                    <div class="row g-4">
                                        <?php foreach ($mm_mien as $mien => $ds): ?>
                                            <div class="col-md-4">
                                                <a class="mm-mien" href="list_tours.php?mien=<?= e($mien) ?>">Miền <?= e($mien) ?> <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                                                <ul class="mm-ds">
                                                    <?php foreach ($ds as $d): ?>
                                                        <li><a href="list_tours.php?diem_den=<?= (int)$d['ma_diem_den'] ?>"><?= e($d['ten_diem_den']) ?><?php if ((int)$d['so_tour'] > 0): ?> <small><?= (int)$d['so_tour'] ?></small><?php endif; ?></a></li>
                                                    <?php endforeach; ?>
                                                    <?php if (!$ds): ?><li class="mm-trong">Đang cập nhật</li><?php endif; ?>
                                                </ul>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="mm-pane" data-pane="trong-ngay" role="tabpanel">
                                    <a class="mm-mien" href="list_tours.php?loai=trong-ngay">Tour trong ngày <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                                    <ul class="mm-ds mm-ds-dai">
                                        <?php foreach ($mm_trong_ngay as $t): ?><li><a href="detail.php?id=<?= (int)$t['ma_tour'] ?>"><?= e($t['ten_tour']) ?></a></li><?php endforeach; ?>
                                        <?php if (!$mm_trong_ngay): ?><li class="mm-trong">Chưa có tour trong ngày.</li><?php endif; ?>
                                    </ul>
                                </div>
                                <div class="mm-pane" data-pane="hanh-huong" role="tabpanel">
                                    <a class="mm-mien" href="list_tours.php?nhom=hanh-huong">Tour hành hương <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                                    <ul class="mm-ds mm-ds-dai">
                                        <?php foreach ($mm_hanh_huong as $t): ?><li><a href="detail.php?id=<?= (int)$t['ma_tour'] ?>"><?= e($t['ten_tour']) ?></a></li><?php endforeach; ?>
                                        <?php if (!$mm_hanh_huong): ?><li class="mm-trong">Chưa có tour hành hương.</li><?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>

                <li class="nav-item"><a class="nav-link mtt-nav-link<?= $la(['hotels.php', 'hotel_detail.php']) ? ' active' : '' ?>" href="hotels.php">Khách sạn</a></li>
                <li class="nav-item"><a class="nav-link mtt-nav-link<?= $la(['flights.php']) ? ' active' : '' ?>" href="flights.php">Vé máy bay</a></li>
                <li class="nav-item"><a class="nav-link mtt-nav-link<?= $la_khuyen_mai ? ' active' : '' ?>" href="list_tours.php?khuyen_mai=1"><i class="bi bi-lightning-charge-fill text-warning" aria-hidden="true"></i> Khuyến mãi</a></li>
                <li class="nav-item"><a class="nav-link mtt-nav-link<?= $la(['news.php']) ? ' active' : '' ?>" href="news.php">Kinh nghiệm du lịch</a></li>
                <li class="nav-item"><a class="nav-link mtt-nav-link<?= $la(['contact.php', 'about.php']) ? ' active' : '' ?>" href="contact.php">Liên hệ</a></li>
            </ul>

            <div class="d-flex align-items-xxl-center flex-column flex-xxl-row gap-2 mtt-tai-khoan">
                <?php if ($ma_nd): ?>
                    <div class="dropdown">
                        <button class="mtt-user-badge dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <span class="mtt-user-name"><?= e($ten_hien_thi) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end mtt-dropdown">
                            <li><a class="dropdown-item" href="my_bookings.php"><i class="bi bi-bag-check" aria-hidden="true"></i> Đơn hàng của tôi</a></li>
                            <li><a class="dropdown-item" href="vi_voucher.php"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Ví voucher</a></li>
                            <li><a class="dropdown-item" href="wishlist.php"><i class="bi bi-heart" aria-hidden="true"></i> Tour yêu thích</a></li>
                            <li><a class="dropdown-item" href="gio_tour.php"><i class="bi bi-cart3" aria-hidden="true"></i> Giỏ tour</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Đăng xuất</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="mtt-login-link" href="index.php?dang_nhap=1" data-mo-dang-nhap><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Đăng nhập</a>
                    <a class="mtt-btn-register" href="register.php" data-mo-dang-ky><i class="bi bi-person-plus-fill" aria-hidden="true"></i> Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<div id="noi-dung-chinh"></div>
