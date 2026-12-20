<?php
if (!function_exists('cai_dat_lay')) { http_response_code(403); exit; }   // thành phần dùng chung: không truy cập trực tiếp
// footer.php - Footer chuẩn dùng chung cho website Miền Tây Travel
?>
<style>
/* ── FOOTER STYLING BẢO ĐẢM HIỂN THỊ ĐẦY ĐỦ, CHỮ TO RÕ RÀNG VÀ SẮC NÉT ── */
footer.footer-premium {
    background-color: #1a3c6e !important;
    color: #CBD5E1 !important;
    padding: 55px 0 25px 0 !important;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    position: relative !important;
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    width: 100% !important;
    margin-top: auto !important;
}

/* Triệt tiêu hoàn toàn opacity: 0 hoặc transform ẩn từ bất kỳ nguồn CSS nào */
footer.footer-premium,
footer.footer-premium *,
footer.footer-premium .container,
footer.footer-premium .row,
footer.footer-premium [class*="col-"] {
    visibility: visible !important;
}

footer.footer-premium .col-md-6,
footer.footer-premium .col-lg-5,
footer.footer-premium .col-lg-4,
footer.footer-premium .col-lg-3,
footer.footer-premium .col-lg-2,
footer.footer-premium .col-sm-6,
footer.footer-premium .col-12 {
    opacity: 1 !important;
    transform: none !important;
    display: block !important;
}

/* Tiêu đề các cột trong footer */
footer.footer-premium h5.footer-heading {
    color: #FFFFFF !important;
    font-size: 1.2rem !important;
    font-weight: 700 !important;
    letter-spacing: 0.5px;
    margin-bottom: 1.4rem !important;
    text-transform: uppercase;
}

/* Tên thương hiệu */
footer.footer-premium .brand-name {
    color: #FFFFFF !important;
    font-size: 1.5rem !important;
    font-weight: 800 !important;
    letter-spacing: 0.5px;
}

/* Thông tin liên hệ (Địa chỉ, Số điện thoại) */
footer.footer-premium .footer-contact-item {
    font-size: 1.05rem !important;
    color: #CBD5E1 !important;
    line-height: 1.6 !important;
    margin-bottom: 0.6rem !important;
}

/* Các liên kết trang */
footer.footer-premium .footer-link {
    display: block;
    color: #CBD5E1 !important;
    text-decoration: none;
    margin-bottom: 11px !important;
    font-size: 1.05rem !important;
    font-weight: 400;
    transition: color 0.2s ease, transform 0.2s ease;
}

footer.footer-premium .footer-link:hover {
    color: #FF6B00 !important;
    transform: translateX(4px);
    text-decoration: none;
}

/* Hotline */
footer.footer-premium .phone-link {
    color: #FFFFFF !important;
    font-weight: 700 !important;
    text-decoration: none;
    font-size: 1.25rem !important;
    transition: color 0.2s ease;
}

footer.footer-premium .phone-link:hover {
    color: #FF6B00 !important;
    text-decoration: underline;
}

/* Mạng xã hội */
footer.footer-premium .social-icon {
    width: 42px !important;
    height: 42px !important;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    color: #FFFFFF !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    font-size: 1.25rem !important;
    transition: all 0.25s ease;
}

footer.footer-premium .social-icon:hover {
    background: #FF6B00 !important;
    transform: translateY(-3px);
    box-shadow: 0 4px 10px rgba(255, 134, 46, 0.4);
}

/* Bản quyền chân trang */
footer.footer-premium .copyright-text {
    font-size: 0.98rem !important;
    color: #94A3B8 !important;
}
</style>

<?php
/* ───── Giai đoạn 5.5: bản tin + chân trang đầy đủ (liên hệ lấy từ cai_dat, điểm đến phổ biến lấy từ diem_den) ───── */
require_once VIEW_PATH . '/components/tour_card.php';
$fo_hotline = trim((string)(cai_dat_lay('hotline_trong_nuoc') ?: cai_dat_lay('so_dien_thoai')));
$fo_doan = trim((string)cai_dat_lay('hotline_khach_doan'));
$fo_email = trim((string)cai_dat_lay('email_lien_he'));
$fo_dia_chi = trim((string)cai_dat_lay('dia_chi')) !== '' ? trim((string)cai_dat_lay('dia_chi')) : 'Xã Châu Thành, tỉnh Đồng Tháp';
$fo_diem_den = isset($conn) ? tour_q($conn, "SELECT d.ma_diem_den, d.ten_diem_den FROM diem_den d LEFT JOIN tours t ON t.ma_diem_den = d.ma_diem_den WHERE d.trang_thai = 1 GROUP BY d.ma_diem_den, d.ten_diem_den, d.thu_tu ORDER BY COUNT(t.ma_tour) DESC, d.thu_tu ASC LIMIT 6") : [];
?>
<section class="ft-ban-tin" aria-labelledby="ftBanTinTieuDe">
    <div class="container">
        <div class="ft-ban-tin-hop">
            <div>
                <h2 id="ftBanTinTieuDe"><i class="bi bi-envelope-paper-heart" aria-hidden="true"></i> Nhận cẩm nang &amp; ưu đãi tour</h2>
                <p>Để lại email, chúng tôi gửi bài viết kinh nghiệm du lịch và thông tin tour mới. Mỗi email chỉ đăng ký một lần.</p>
            </div>
            <form id="ftBanTinForm" novalidate>
                <label for="ftBanTinEmail" class="visually-hidden">Địa chỉ email</label>
                <div class="ft-ban-tin-o">
                    <input type="email" id="ftBanTinEmail" name="email" placeholder="Nhập email của bạn" maxlength="100" autocomplete="email" required>
                    <button type="submit">Đăng ký</button>
                </div>
                <div id="ftBanTinKq" class="ft-ban-tin-kq" role="status" aria-live="polite" hidden></div>
            </form>
        </div>
    </div>
</section>

<footer class="footer-premium">
    <div class="container text-md-start text-center">
        <div class="row gy-4 mb-4">
            <div class="col-lg-4 col-md-12">
                <div class="d-flex align-items-center gap-2 justify-content-md-start justify-content-center mb-3">
                    <img src="image/giao-dien/giao-dien-6469dbfb8a.png" width="38" height="38" style="filter: brightness(0) invert(1);" alt="Miền Tây Travel Logo">
                    <span class="brand-name">MIỀNTÂY TRAVEL</span>
                </div>
                <p class="footer-contact-item mb-2"><i class="bi bi-geo-alt-fill me-2 text-warning fs-5 align-middle" aria-hidden="true"></i> <?= e($fo_dia_chi) ?></p>
                <?php if ($fo_hotline !== ''): ?>
                <p class="footer-contact-item mb-2"><i class="bi bi-telephone-fill me-2 text-warning fs-5 align-middle" aria-hidden="true"></i> Hotline: <a href="tel:<?= e(preg_replace('/\D+/', '', $fo_hotline)) ?>" class="phone-link"><?= e($fo_hotline) ?></a></p>
                <?php endif; ?>
                <?php if ($fo_doan !== ''): ?>
                <p class="footer-contact-item mb-2"><i class="bi bi-people-fill me-2 text-warning fs-5 align-middle" aria-hidden="true"></i> Khách đoàn: <a href="tel:<?= e(preg_replace('/\D+/', '', $fo_doan)) ?>" class="phone-link"><?= e($fo_doan) ?></a></p>
                <?php endif; ?>
                <?php if ($fo_email !== ''): ?>
                <p class="footer-contact-item mb-2"><i class="bi bi-envelope-fill me-2 text-warning fs-5 align-middle" aria-hidden="true"></i> <a href="mailto:<?= e($fo_email) ?>" class="phone-link" style="font-size:1.05rem!important"><?= e($fo_email) ?></a></p>
                <?php endif; ?>
                <div class="d-flex mt-3 justify-content-center justify-content-md-start gap-2">
                    <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://tiktok.com" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5 class="footer-heading">Điểm đến</h5>
                <?php foreach ($fo_diem_den as $d): ?><a href="list_tours.php?diem_den=<?= (int)$d['ma_diem_den'] ?>" class="footer-link">Tour <?= e($d['ten_diem_den']) ?></a><?php endforeach; ?>
                <a href="list_tours.php" class="footer-link">Tất cả tour</a>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5 class="footer-heading">Thông tin</h5>
                <a href="about.php" class="footer-link">Về chúng tôi</a>
                <a href="news.php" class="footer-link">Kinh nghiệm du lịch</a>
                <a href="hotels.php" class="footer-link">Khách sạn</a>
                <a href="flights.php" class="footer-link">Vé máy bay</a>
                <a href="contact.php" class="footer-link">Liên hệ</a>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5 class="footer-heading">Hỗ trợ</h5>
                <a href="my_bookings.php" class="footer-link">Đơn hàng của tôi</a>
                <a href="vi_voucher.php" class="footer-link">Ví voucher</a>
                <a href="wishlist.php" class="footer-link">Tour yêu thích</a>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5 class="footer-heading">Chính sách</h5>
                <a href="policy.php?tab=terms" class="footer-link">Điều khoản sử dụng</a>
                <a href="policy.php?tab=privacy" class="footer-link">Chính sách bảo mật</a>
                <a href="policy.php?tab=cancel" class="footer-link">Điều kiện hủy tour</a>
            </div>
        </div>

        <div class="border-top border-secondary pt-3 mt-4 text-center copyright-text" style="border-color: rgba(255, 255, 255, 0.12) !important;">
            Bản quyền của Miền Tây Travel ® 2026. Bảo lưu mọi quyền.
            <?php /* Ghi công ảnh theo giấy phép CC BY 4.0 (bắt buộc nêu tên tác giả): ảnh chợ nổi Cái Răng lấy từ Wikimedia Commons */ ?>
            <div style="font-size:.78rem;margin-top:6px;opacity:.75">
                Ảnh chợ nổi Cái Răng: Vyacheslav Argenberg / <a href="https://commons.wikimedia.org/wiki/File:Can_Tho,_Vietnam,_Floating_Market.jpg" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline">Wikimedia Commons</a>
                (<a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline">CC BY 4.0</a>)
            </div>
        </div>
    </div>
</footer>

<?php
/* ───── Giai đoạn 5.2: dữ liệu khởi động cho JS, modal đăng nhập/đăng ký, nút nổi Zalo + gọi điện ───── */
$ft_nd = (int)($_SESSION['ma_nguoi_dung'] ?? 0);
// Trang yêu cầu đăng nhập chuyển về index.php?dang_nhap=1&redirect=...: tự bật hộp thoại, đăng nhập xong quay lại trang đích
$ft_thong_bao = '';
if ($ft_nd === 0 && !empty($_SESSION['login_notice'])) {
    $ft_thong_bao = (string)$_SESSION['login_notice'];
    unset($_SESSION['login_notice']);                       // chỉ hiện một lần
}
$ft_tu_mo = $ft_nd === 0 && (isset($_GET['dang_nhap']) || $ft_thong_bao !== '');
$ft_quay_lai = $ft_tu_mo ? safe_redirect_target($_GET['redirect'] ?? '', 'index.php') : '';
$ft_qua = !empty($_SESSION['hien_qua_chao_mung']) && $ft_nd > 0;
if ($ft_qua) { unset($_SESSION['hien_qua_chao_mung']); }   // chỉ hiện một lần
$ft_hotline = trim((string)(cai_dat_lay('hotline_trong_nuoc') ?: cai_dat_lay('so_dien_thoai')));
$ft_zalo = preg_replace('/\D+/', '', (string)(trim((string)cai_dat_lay('zalo_so')) !== '' ? cai_dat_lay('zalo_so') : $ft_hotline));
$ft_tel = preg_replace('/\D+/', '', $ft_hotline);
$ft_ngay_sinh_max = date('Y-m-d');   // lịch chọn đến hôm nay; đủ 18 tuổi do máy chủ kiểm tra khi gửi form
?>
<div id="mtt-boot" data-csrf="<?= e(csrf_token()) ?>" data-login="<?= $ft_nd > 0 ? '1' : '0' ?>" data-qua="<?= $ft_qua ? '1' : '0' ?>" data-google="<?= $ft_nd > 0 ? '' : e(google_client_id()) ?>" hidden></div>

<?php if ($ft_zalo !== '' || $ft_tel !== ''): ?>
<div class="mtt-noi" aria-label="Liên hệ nhanh">
    <?php if ($ft_zalo !== ''): ?><a class="mtt-noi-zalo" href="https://zalo.me/<?= e($ft_zalo) ?>" target="_blank" rel="noopener noreferrer" aria-label="Xem thông tin và mã QR Zalo của Miền Tây Travel" title="Chat Zalo" aria-haspopup="dialog" aria-controls="mttZalo">Zalo</a><?php endif; ?>
    <?php if ($ft_tel !== ''): ?><a class="mtt-noi-goi" href="tel:<?= e($ft_tel) ?>" aria-label="Gọi hotline <?= e($ft_hotline) ?>" title="Gọi <?= e($ft_hotline) ?>"><i class="bi bi-telephone-fill" aria-hidden="true"></i></a><?php endif; ?>
</div>
<?php
// Thẻ thông tin Zalo (mở khi bấm nút Zalo nổi). Dữ liệu lấy từ Cài đặt của quản trị; mã QR là ảnh assets/img/zalo-qr.(png|jpg|jpeg|webp)
$ft_ten = trim((string)cai_dat_lay('ten_website')) ?: 'Miền Tây Travel';
$ft_dia_chi = trim((string)cai_dat_lay('dia_chi'));
$ft_qr = '';
foreach (['png', 'jpg', 'jpeg', 'webp'] as $ft_ext) {
    if (is_file(BASE_PATH . '/assets/img/zalo-qr.' . $ft_ext)) { $ft_qr = 'assets/img/zalo-qr.' . $ft_ext; break; }
}
$ft_host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
$ft_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$ft_web = $ft_host !== '' ? (($ft_https ? 'https://' : 'http://') . $ft_host) : '';
?>
<dialog class="mtt-zalo" id="mttZalo" aria-labelledby="mttZaloTen">
    <button type="button" class="mtt-zalo-dong" aria-label="Đóng"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    <div class="mtt-zalo-khung">
        <div class="mtt-zalo-tt">
            <div class="mtt-zalo-dau">
                <img class="mtt-zalo-logo" src="image/giao-dien/giao-dien-6469dbfb8a.png" alt="" width="100" height="100">
                <div class="mtt-zalo-ten">
                    <h2 id="mttZaloTen"><?= e($ft_ten) ?></h2>
                    <p>Du lịch &amp; Lưu trú</p>
                    <?php if ($ft_zalo !== ''): ?><a class="mtt-zalo-nhan" href="https://zalo.me/<?= e($ft_zalo) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-chat-dots" aria-hidden="true"></i> Nhắn tin</a><?php endif; ?>
                </div>
            </div>
            <h3>Thông tin chi tiết</h3>
            <ul class="mtt-zalo-ds">
                <?php if ($ft_dia_chi !== ''): ?><li><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= e($ft_dia_chi) ?></span></li><?php endif; ?>
                <?php if ($ft_tel !== ''): ?><li><i class="bi bi-telephone" aria-hidden="true"></i><a href="tel:<?= e($ft_tel) ?>"><?= e($ft_hotline) ?></a></li><?php endif; ?>
                <?php if ($ft_web !== ''): ?><li><i class="bi bi-house" aria-hidden="true"></i><a href="<?= e($ft_web) ?>/index.php"><?= e($ft_web) ?></a></li><?php endif; ?>
            </ul>
            <p class="mtt-zalo-gt">Tour trong nước lịch khởi hành rõ ràng • Khách sạn • Vé máy bay • Thanh toán an toàn bằng VNPay hoặc chuyển khoản.</p>
        </div>
        <?php if ($ft_qr !== ''): ?>
        <figure class="mtt-zalo-qr">
            <img src="<?= e($ft_qr) ?>" alt="Mã QR Zalo của <?= e($ft_ten) ?>" width="220" height="220" loading="lazy">
            <figcaption>Mở Zalo, ấn quét QR để quét và xem trên điện thoại</figcaption>
        </figure>
        <?php elseif ($ft_zalo !== ''): ?>
        <figure class="mtt-zalo-qr">
            <div class="mtt-zalo-qr-ve" data-qr="https://zalo.me/<?= e($ft_zalo) ?>" role="img" aria-label="Mã QR Zalo của <?= e($ft_ten) ?>"></div>
            <figcaption>Mở Zalo, ấn quét QR để quét và xem trên điện thoại</figcaption>
        </figure>
        <script src="assets/js/qrcode-generator.js" defer></script>
        <?php endif; ?>
    </div>
</dialog>
<?php endif; ?>

<?php if ($ft_nd === 0): ?>
<!-- Modal đăng nhập -->
<div class="modal fade mtt-modal" id="modalDangNhap" tabindex="-1" aria-labelledby="tieuDeDangNhap" aria-hidden="true"<?= $ft_tu_mo ? ' data-tu-mo="1"' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="mtt-modal-dau">
                <h2 id="tieuDeDangNhap">Đăng nhập</h2>
                <p>Chào mừng bạn quay lại Miền Tây Travel</p>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <form id="formDangNhap" data-auth="dang_nhap"<?= $ft_quay_lai !== '' ? ' data-quay-lai="' . htmlspecialchars($ft_quay_lai, ENT_QUOTES, 'UTF-8') . '"' : '' ?> novalidate>
                    <div class="mtt-loi-chung" role="alert"<?= $ft_thong_bao === '' ? ' hidden' : '' ?>><?= htmlspecialchars($ft_thong_bao, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="mb-3">
                        <label class="form-label" for="mdn-user">Tên đăng nhập hoặc email</label>
                        <input class="form-control" id="mdn-user" name="username" type="text" maxlength="100" autocomplete="username" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="mdn-pass">Mật khẩu</label>
                        <div class="mtt-mat-khau">
                            <input class="form-control" id="mdn-pass" name="password" type="password" maxlength="<?= (int)VRules::PASSWORD_MAX ?>" autocomplete="current-password" required>
                            <button type="button" data-hien-mat-khau="mdn-pass" aria-label="Hiện hoặc ẩn mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="text-end mb-3"><a href="forgot_password.php" data-chuyen-modal="modalQuenMatKhau" class="small">Quên mật khẩu?</a></div>
                    <button type="submit" class="mtt-nut-chinh">Đăng nhập</button>
                    <p class="text-center mt-3 mb-0 small">Chưa có tài khoản? <a href="register.php" data-chuyen-modal="modalDangKy" class="fw-bold">Đăng ký ngay</a> và nhận quà 100.000đ</p>
                    <div class="mtt-google" data-google-text="signin_with">
                        <div class="mtt-hoac"><span>hoặc</span></div>
                        <div class="mtt-google-nut" aria-label="Đăng nhập bằng Google"></div>
                        <div class="mtt-loi-google" role="alert" hidden></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal quên mật khẩu -->
<div class="modal fade mtt-modal" id="modalQuenMatKhau" tabindex="-1" aria-labelledby="tieuDeQuenMatKhau" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="mtt-modal-dau">
                <h2 id="tieuDeQuenMatKhau">Quên mật khẩu</h2>
                <p>Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu</p>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <form id="formQuenMatKhau" data-auth="quen_mat_khau" novalidate>
                    <div class="mtt-loi-chung" role="alert" hidden></div>
                    <div class="mtt-ok-chung" role="status" hidden>Nếu email này đã đăng ký, chúng tôi đã gửi liên kết đặt lại mật khẩu (hiệu lực 30 phút). Vui lòng kiểm tra hộp thư, kể cả mục thư rác.</div>
                    <div class="mtt-an-khi-xong">
                        <div class="mb-3">
                            <label class="form-label" for="mqm-email">Email đã đăng ký</label>
                            <input class="form-control" id="mqm-email" name="email" type="email" maxlength="100" autocomplete="email" required>
                        </div>
                        <button type="submit" class="mtt-nut-chinh">Gửi liên kết đặt lại</button>
                    </div>
                    <p class="text-center mt-3 mb-0 small"><a href="index.php?dang_nhap=1" data-chuyen-modal="modalDangNhap" class="fw-bold">Quay lại đăng nhập</a></p>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal đăng ký -->
<div class="modal fade mtt-modal" id="modalDangKy" tabindex="-1" aria-labelledby="tieuDeDangKy" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="mtt-modal-dau">
                <h2 id="tieuDeDangKy">Tạo tài khoản</h2>
                <p>Thành viên mới nhận ngay voucher 100.000đ</p>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <form id="formDangKy" data-auth="dang_ky" novalidate>
                    <div class="mtt-loi-chung" role="alert" hidden></div>
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label" for="mdk-ten">Họ và tên</label>
                            <input class="form-control" id="mdk-ten" name="fullname" type="text" maxlength="100" autocomplete="name" required></div>
                        <div class="col-sm-6"><label class="form-label" for="mdk-email">Email</label>
                            <input class="form-control" id="mdk-email" name="email" type="email" maxlength="100" autocomplete="email" required></div>
                        <div class="col-sm-6"><label class="form-label" for="mdk-sdt">Số điện thoại</label>
                            <input class="form-control" id="mdk-sdt" name="phone" type="tel" maxlength="15" autocomplete="tel" inputmode="tel"></div>
                        <div class="col-sm-6"><label class="form-label" for="mdk-gt">Giới tính</label>
                            <select class="form-select" id="mdk-gt" name="gioi_tinh">
                                <option value="">-- Chọn --</option><option value="nam">Nam</option><option value="nu">Nữ</option><option value="khac">Khác</option>
                            </select></div>
                        <div class="col-sm-6"><label class="form-label" for="mdk-ns">Ngày sinh</label>
                            <input class="form-control" id="mdk-ns" name="ngay_sinh" type="date" min="1900-01-01" max="<?= e($ft_ngay_sinh_max) ?>" autocomplete="bday" required></div>
                        <div class="col-12"><label class="form-label" for="mdk-user">Tên đăng nhập</label>
                            <input class="form-control" id="mdk-user" name="username" type="text" maxlength="50" autocomplete="username" required></div>
                        <div class="col-sm-6"><label class="form-label" for="mdk-pass">Mật khẩu</label>
                            <div class="mtt-mat-khau">
                                <input class="form-control" id="mdk-pass" name="password" type="password" maxlength="<?= (int)VRules::PASSWORD_MAX ?>" autocomplete="new-password" required>
                                <button type="button" data-hien-mat-khau="mdk-pass" aria-label="Hiện hoặc ẩn mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div></div>
                        <div class="col-sm-6"><label class="form-label" for="mdk-pass2">Nhập lại mật khẩu</label>
                            <div class="mtt-mat-khau">
                                <input class="form-control" id="mdk-pass2" name="password_confirm" type="password" maxlength="<?= (int)VRules::PASSWORD_MAX ?>" autocomplete="new-password" required>
                                <button type="button" data-hien-mat-khau="mdk-pass2" aria-label="Hiện hoặc ẩn mật khẩu nhập lại" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div></div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="mdk-agree" name="agree" value="1">
                                <label class="form-check-label small" for="mdk-agree">Tôi đồng ý với <a href="policy.php?tab=terms" target="_blank" rel="noopener">điều khoản sử dụng</a> và <a href="policy.php?tab=privacy" target="_blank" rel="noopener">chính sách bảo mật</a>.</label>
                            </div>
                        </div>
                        <div class="col-12"><button type="submit" class="mtt-nut-chinh">Đăng ký</button></div>
                        <div class="col-12">
                            <div class="mtt-google" data-google-text="signup_with">
                                <div class="mtt-hoac"><span>hoặc</span></div>
                                <div class="mtt-google-nut" aria-label="Đăng ký bằng Google"></div>
                                <div class="mtt-loi-google" role="alert" hidden></div>
                            </div>
                        </div>
                    </div>
                    <p class="text-center mt-3 mb-0 small">Đã có tài khoản? <a href="index.php?dang_nhap=1" data-chuyen-modal="modalDangNhap" class="fw-bold">Đăng nhập</a></p>
                </form>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Modal quà chào mừng (chỉ hiện sau khi vừa đăng ký) -->
<div class="modal fade mtt-modal" id="modalQuaTang" tabindex="-1" aria-labelledby="tieuDeQua" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="mtt-modal-dau text-center">
                <h2 id="tieuDeQua"><i class="bi bi-gift-fill" aria-hidden="true"></i> Quà chào mừng</h2>
                <p>Cảm ơn bạn đã tham gia Miền Tây Travel</p>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body mtt-qua">
                <p class="mb-0">Tặng bạn voucher giảm <strong>100.000đ</strong> cho tour đầu tiên</p>
                <div class="mtt-qua-ma">WELCOME</div>
                <p class="small text-muted">Hạn dùng 30 ngày, mỗi tài khoản dùng một lần. Mã đã nằm sẵn trong ví voucher của bạn.</p>
                <a href="vi_voucher.php" class="mtt-nut-chinh d-inline-flex align-items-center justify-content-center text-decoration-none">Xem ví voucher</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<!-- Thông báo voucher mới: nội dung do site.js dựng từ api_site.php?a=voucher_moi khi có voucher admin vừa tung -->
<div class="modal fade mtt-modal" id="modalVoucherMoi" tabindex="-1" aria-labelledby="tieuDeVoucherMoi" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="mtt-modal-dau">
                <h2 id="tieuDeVoucherMoi"><i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i> Voucher mới dành cho bạn</h2>
                <p>Lưu mã vào ví để dùng khi đặt tour</p>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div id="vcMoiDs" class="vcm-ds"></div>
                <div class="vcm-chan">
                    <a href="vi_voucher.php" class="vcm-vi"><i class="bi bi-wallet2" aria-hidden="true"></i> Xem ví voucher</a>
                    <button type="button" class="vcm-sau" data-bs-dismiss="modal">Để sau</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php if ($ft_nd === 0): ?><script src="https://accounts.google.com/gsi/client" async defer></script><?php endif; ?>
<script src="assets/js/site.js" defer></script>

<?php if (!isset($hide_chatbot) || !$hide_chatbot): ?>
<div id="ai-chat-root">
    <div id="chat-greeting-bubble" class="chat-greeting-bubble" role="dialog" aria-label="Lời chào từ trợ lý AI">
        <button type="button" class="greeting-close" id="close-greeting" aria-label="Đóng lời chào" title="Đóng">&times;</button>
        <div class="greeting-body" id="greeting-trigger" title="Bấm để trò chuyện với Trợ lý AI">
            <div class="greeting-badge">
                <span class="greeting-badge-dot"></span>
                <span>Trợ lý du lịch AI</span>
            </div>
            <div class="greeting-text">
                Xin chào! Mình có thể giúp bạn tìm tour phù hợp 😊
            </div>
        </div>
        <div class="greeting-tail"></div>
    </div>

    <div class="chat-btn-tooltip" id="chat-btn-tooltip">Trợ lý du lịch AI</div>

    <div id="chat-circle" 
         class="chat-circle-btn" 
         role="button" 
         tabindex="0" 
         aria-label="Mở Trợ lý du lịch AI Miền Tây Travel" 
         aria-expanded="false" 
         aria-haspopup="dialog"
         title="Trợ lý du lịch AI">
        
        <span class="chat-pulse-halo" aria-hidden="true"></span>
        <span class="chat-pulse-halo pulse-halo-secondary" aria-hidden="true"></span>

        <span class="chat-online-badge" title="Đang trực tuyến">
            <span class="online-ping"></span>
            <span class="online-core"></span>
        </span>

        <div class="chat-icon-container" id="chat-icon-robot" aria-hidden="true">
            <svg class="robot-vector-svg" viewBox="0 0 100 132" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <defs>
                    <linearGradient id="rbBody" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#FFFFFF"/>
                        <stop offset="1" stop-color="#DCE6F1"/>
                    </linearGradient>
                    <linearGradient id="rbHat" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#FDBA74"/>
                        <stop offset="1" stop-color="#e55e00"/>
                    </linearGradient>
                    <linearGradient id="rbVisor" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#001833"/>
                        <stop offset="1" stop-color="#00406F"/>
                    </linearGradient>
                </defs>

                <ellipse class="rb-shadow" cx="50" cy="128" rx="26" ry="3.2" fill="#1a3c6e" opacity="0.18"/>

                <g class="rb-all">
                    <rect x="22" y="70" width="14" height="30" rx="6" fill="#FF6B00" stroke="#C2410C" stroke-width="1"/>
                    <rect x="25" y="78" width="8" height="8" rx="2" fill="#FDBA74"/>

                    <g class="rb-leg rb-leg-l">
                        <rect x="38" y="100" width="9" height="15" rx="4.5" fill="#00558F"/>
                        <ellipse cx="41" cy="118" rx="9.5" ry="5" fill="#1a3c6e"/>
                        <ellipse cx="39" cy="116.5" rx="4" ry="1.8" fill="#FFFFFF" opacity="0.35"/>
                    </g>
                    <g class="rb-leg rb-leg-r">
                        <rect x="53" y="100" width="9" height="15" rx="4.5" fill="#00558F"/>
                        <ellipse cx="59" cy="118" rx="9.5" ry="5" fill="#1a3c6e"/>
                        <ellipse cx="57" cy="116.5" rx="4" ry="1.8" fill="#FFFFFF" opacity="0.35"/>
                    </g>

                    <rect x="32" y="70" width="36" height="36" rx="15" fill="url(#rbBody)" stroke="#B6C6D8" stroke-width="1.2"/>
                    <rect x="39" y="78" width="22" height="16" rx="7" fill="#1a3c6e"/>
                    <path d="M50 81.5c-2.6 0-4.6 2-4.6 4.5 0 3.2 4.6 7 4.6 7s4.6-3.8 4.6-7c0-2.5-2-4.5-4.6-4.5z" fill="#FF6B00"/>
                    <circle cx="50" cy="86" r="1.7" fill="#FFFFFF"/>
                    <circle cx="44" cy="99" r="1.3" fill="#38BDF8"/>
                    <circle cx="50" cy="99" r="1.3" fill="#FF6B00"/>
                    <circle cx="56" cy="99" r="1.3" fill="#38BDF8"/>

                    <g class="rb-arm-l">
                        <rect x="22" y="74" width="9" height="24" rx="4.5" fill="url(#rbBody)" stroke="#B6C6D8" stroke-width="1"/>
                        <circle cx="26.5" cy="100" r="5.2" fill="#FF6B00" stroke="#C2410C" stroke-width="0.8"/>
                        <circle cx="26.5" cy="77" r="3.6" fill="#00558F" stroke="#FFFFFF" stroke-width="1"/>
                    </g>

                    <g class="rb-arm-r">
                        <rect x="68" y="56" width="9" height="26" rx="4.5" transform="rotate(-18 72.5 80)" fill="url(#rbBody)" stroke="#B6C6D8" stroke-width="1"/>
                        <circle cx="79.5" cy="53.5" r="5.4" fill="#FF6B00" stroke="#C2410C" stroke-width="0.8"/>
                        <circle cx="77.5" cy="51.5" r="1.4" fill="#FFFFFF" opacity="0.55"/>
                        <circle cx="72" cy="80" r="3.8" fill="#00558F" stroke="#FFFFFF" stroke-width="1"/>
                    </g>

                    <g class="rb-head">
                        <line x1="50" y1="14" x2="50" y2="25" stroke="#94A3B8" stroke-width="1.8" stroke-linecap="round"/>
                        <circle class="rb-antenna" cx="50" cy="12" r="3" fill="#FF6B00" stroke="#FFFFFF" stroke-width="1"/>

                        <rect x="16" y="39" width="6" height="14" rx="3" fill="#1a3c6e"/>
                        <rect x="78" y="39" width="6" height="14" rx="3" fill="#FF6B00"/>

                        <rect x="21" y="24" width="58" height="46" rx="22" fill="url(#rbBody)" stroke="#B6C6D8" stroke-width="1.4"/>
                        <rect x="27" y="33" width="46" height="28" rx="14" fill="url(#rbVisor)" stroke="#0284C7" stroke-width="0.9"/>
                        <path d="M33 36c6-2 28-2 34 0-5 2.2-29 2.2-34 0z" fill="#FFFFFF" opacity="0.22"/>

                        <g class="rb-eyes">
                            <ellipse class="rb-eye" cx="40" cy="46" rx="4.2" ry="5" fill="#38BDF8"/>
                            <ellipse class="rb-eye" cx="60" cy="46" rx="4.2" ry="5" fill="#38BDF8"/>
                            <circle cx="41.5" cy="44" r="1.3" fill="#FFFFFF"/>
                            <circle cx="61.5" cy="44" r="1.3" fill="#FFFFFF"/>
                        </g>
                        <path d="M44 54c2.2 2.6 9.8 2.6 12 0" stroke="#38BDF8" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="33" cy="53" r="2.2" fill="#FF6B00" opacity="0.55"/>
                        <circle cx="67" cy="53" r="2.2" fill="#FF6B00" opacity="0.55"/>

                        <path d="M50 3L22 27c9 4 47 4 56 0z" fill="url(#rbHat)" stroke="#FFFFFF" stroke-width="1.3" stroke-linejoin="round"/>
                        <path d="M50 3L38 27M50 3l12 24M50 3v24" stroke="#FFFFFF" stroke-width="0.8" opacity="0.45"/>
                        <path d="M27 24.5c13 3.6 33 3.6 46 0" stroke="#1a3c6e" stroke-width="2" fill="none"/>
                    </g>
                </g>
            </svg>
        </div>

        <div class="chat-icon-close" id="chat-icon-close" aria-hidden="true">
            <i class="bi bi-x-lg"></i>
        </div>
    </div>
</div>

<div id="chat-box" class="card shadow-lg border-0" role="dialog" aria-modal="false" aria-label="Cửa sổ Trợ lý du lịch AI">
    <div class="card-header text-white d-flex justify-content-between align-items-center py-3 px-3" style="background: linear-gradient(135deg, #001E3D 0%, #003865 50%, #00558F 100%); border-bottom: 1px solid rgba(255,255,255,0.1);">
        <div class="d-flex align-items-center gap-2">
            <div class="chat-header-avatar">
                <i class="bi bi-robot"></i>
                <span class="header-avatar-status"></span>
            </div>
            <div>
                <div class="fw-bold d-flex align-items-center gap-1 lh-sm" style="font-size: 0.98rem; letter-spacing: -0.2px;">
                    Trợ lý du lịch AI
                    <span class="badge bg-warning text-dark px-1 py-0" style="font-size: 0.65rem; font-weight: 700; border-radius: 4px; background: #FF6B00 !important; color: #fff !important;">24/7</span>
                </div>
                <div class="text-white-50 small d-flex align-items-center gap-1" style="font-size: 0.75rem; margin-top: 1px;">
                    <span class="chat-status-pulse-dot"></span>
                    <span id="chat-mode-label">Tra cứu dữ liệu tour trên website</span>
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-link text-white text-decoration-none p-1 rounded-circle chat-header-close-btn" id="close-chat" aria-label="Đóng cửa sổ chat" title="Đóng chat">
            <i class="bi bi-x-lg fs-6"></i>
        </button>
    </div>

    <div class="card-body" id="chat-content" tabindex="0" aria-label="Lịch sử tin nhắn">
        <div class="bot-msg-wrapper mb-3">
            <div class="bot-avatar-mini" aria-hidden="true"><i class="bi bi-robot"></i></div>
            <div class="bot-msg-body">
                <div class="bot-bubble">
                    Xin chào! Mình là <b>trợ lý du lịch của Miền Tây Travel</b>. Mình tra cứu tour, giá, khách sạn và bài viết từ dữ liệu có thật trên website để gợi ý cho bạn. Bạn muốn đi đâu, ngân sách khoảng bao nhiêu?
                </div>
                <div class="msg-timestamp">Vừa xong</div>
            </div>
        </div>

        <div class="chat-suggestions-box mb-3">
            <div class="suggestions-label text-muted small mb-2"><i class="bi bi-stars text-warning me-1"></i> Gợi ý câu hỏi nhanh:</div>
            <div class="d-flex flex-wrap gap-1">
                <button type="button" class="btn-suggestion" onclick="fillSuggest('Tour giờ chót')">⚡ Tour giờ chót</button>
                <button type="button" class="btn-suggestion" onclick="fillSuggest('Tìm tour Cần Thơ')">🌴 Tour Cần Thơ</button>
                <button type="button" class="btn-suggestion" onclick="fillSuggest('Chính sách đặt phòng và vé')">✈️ Vé máy bay & Phòng</button>
                <button type="button" class="btn-suggestion" onclick="fillSuggest('Hotline liên hệ tư vấn')">📞 Hotline hỗ trợ</button>
            </div>
        </div>
    </div>

    <div class="chat-limit-note" id="chat-mode-note">
        Trợ lý tra cứu thông tin có sẵn trên website, không tự đặt tour hay thanh toán thay bạn.
    </div>

    <div class="card-footer bg-white border-top p-2 px-3">
        <form id="chat-form" onsubmit="event.preventDefault(); sendMsg();" class="d-flex align-items-center gap-2">
            <div class="input-wrapper flex-grow-1 position-relative">
                <input type="text" 
                       id="user-input" 
                       class="form-control chat-input" 
                       placeholder="Nhập câu hỏi cần tư vấn..." 
                       aria-label="Nhập câu hỏi cho Trợ lý AI" 
                       autocomplete="off">
            </div>
            <button type="submit" 
                    class="btn chat-send-btn" 
                    id="send-chat-btn" 
                    aria-label="Gửi câu hỏi" 
                    title="Gửi câu hỏi">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>

<style>
/* ══════════════════════════════════════════════════════════
   AI TRAVEL CHATBOT STYLES – MIỀN TÂY TRAVEL
   ══════════════════════════════════════════════════════════ */

/* Container gốc nút chat */
#ai-chat-root {
    position: fixed;
    bottom: 28px;
    right: 28px;
    z-index: 1050;
    font-family: inherit;
}

/* Nút Chatbot nổi chính (Desktop: 72px) */
#chat-circle.chat-circle-btn {
    position: relative;
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00558F 0%, #0284C7 45%, #FF6B00 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 2px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 10px 28px -4px rgba(0, 85, 143, 0.45), 
                0 6px 18px -2px rgba(255, 134, 46, 0.35), 
                inset 0 2px 4px rgba(255, 255, 255, 0.45);
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), 
                box-shadow 0.25s ease, 
                filter 0.25s ease,
                background 0.3s ease;
    user-select: none;
    -webkit-tap-highlight-color: transparent;
    animation: chatBtnEntrance 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

/* Hiệu ứng ban đầu khi tải trang: Fade-in kết hợp phóng nhẹ từ 0.88 lên 1 */
@keyframes chatBtnEntrance {
    0% {
        opacity: 0;
        transform: translateY(18px) scale(0.88);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Hover: Phóng to nhẹ 1.08 lần, bóng đổ tăng và sáng hơn */
#chat-circle.chat-circle-btn:hover {
    transform: translateY(-2px) scale(1.08);
    box-shadow: 0 16px 36px -4px rgba(0, 85, 143, 0.55), 
                0 10px 24px -2px rgba(255, 134, 46, 0.45), 
                inset 0 2px 5px rgba(255, 255, 255, 0.6);
    filter: brightness(1.06);
}

/* Active / Nhấn: Thu nhỏ nhẹ rồi trở lại */
#chat-circle.chat-circle-btn:active {
    transform: scale(0.95);
    transition-duration: 0.1s;
}

/* Focus visible dành cho bàn phím tiếp cận (Accessibility) */
#chat-circle.chat-circle-btn:focus-visible {
    outline: 3px solid #FF6B00;
    outline-offset: 4px;
}

/* Vòng hào quang phát sáng lan rộng rồi biến mất (Pulse Halo 3.5s) */
.chat-pulse-halo {
    position: absolute;
    inset: -6px;
    border-radius: 50%;
    pointer-events: none;
    border: 2px solid rgba(255, 134, 46, 0.65);
    animation: chatPulseHalo 3.5s cubic-bezier(0.25, 0.8, 0.25, 1) infinite;
    z-index: -1;
}
.chat-pulse-halo.pulse-halo-secondary {
    border-color: rgba(0, 85, 143, 0.55);
    animation-delay: 1.75s;
}

@keyframes chatPulseHalo {
    0% {
        transform: scale(0.96);
        opacity: 0.75;
    }
    60% {
        transform: scale(1.36);
        opacity: 0;
    }
    100% {
        transform: scale(1.36);
        opacity: 0;
    }
}

/* Tắt vòng halo khi đang mở cửa sổ chat để không gây khó chịu */
#ai-chat-root.chat-is-open .chat-pulse-halo {
    display: none !important;
}

/* Chấm xanh trạng thái trực tuyến ở góc nút */
.chat-online-badge {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
.chat-online-badge .online-core {
    width: 12px;
    height: 12px;
    background: #10B981;
    border: 2.2px solid #FFFFFF;
    border-radius: 50%;
    box-shadow: 0 0 6px rgba(16, 185, 129, 0.6);
    display: block;
}
.chat-online-badge .online-ping {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: rgba(16, 185, 129, 0.4);
    animation: onlineGlow 2.5s infinite ease-out;
}
@keyframes onlineGlow {
    0% { transform: scale(0.9); opacity: 0.8; }
    60% { transform: scale(1.6); opacity: 0; }
    100% { transform: scale(1.6); opacity: 0; }
}

/* Biểu tượng robot: Bồng bềnh lên xuống nhẹ nhàng (Float) */
.chat-icon-container {
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.25s ease, transform 0.3s ease;
    animation: robotFloat 3.2s ease-in-out infinite;
}
.robot-vector-svg {
    width: 100%;
    height: 100%;
    display: block;
    filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.22));
}

@keyframes robotFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-3.5px); }
}

/* Icon Đóng khi chatbox mở (dấu X xoay) */
.chat-icon-close {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    font-size: 1.6rem;
    opacity: 0;
    transform: rotate(-90deg) scale(0.6);
    transition: opacity 0.25s ease, transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    pointer-events: none;
}

/* Trạng thái chatbox đang mở */
#ai-chat-root.chat-is-open #chat-circle {
    background: linear-gradient(135deg, #1a3c6e 0%, #00558F 100%);
    box-shadow: 0 10px 25px rgba(0, 40, 77, 0.45);
}
#ai-chat-root.chat-is-open #chat-icon-robot {
    opacity: 0;
    transform: scale(0.6) rotate(90deg);
    animation: none;
}
#ai-chat-root.chat-is-open #chat-icon-close {
    opacity: 1;
    transform: rotate(0) scale(1);
    pointer-events: auto;
}

/* Desktop Tooltip "Trợ lý du lịch AI" */
.chat-btn-tooltip {
    position: absolute;
    right: 82px;
    top: 50%;
    transform: translateY(-50%) translateX(6px);
    background: #1a3c6e;
    color: #FFFFFF;
    font-size: 0.8rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 8px;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s;
    pointer-events: none;
}
.chat-btn-tooltip::after {
    content: '';
    position: absolute;
    right: -5px;
    top: 50%;
    transform: translateY(-50%);
    border-width: 5px 0 5px 6px;
    border-style: solid;
    border-color: transparent transparent transparent #1a3c6e;
}
#chat-circle:hover ~ .chat-btn-tooltip {
    opacity: 1;
    visibility: visible;
    transform: translateY(-50%) translateX(0);
}
#ai-chat-root.chat-is-open .chat-btn-tooltip {
    display: none !important;
}

/* Bong bóng lời mời trò chuyện (Greeting Bubble) */
.chat-greeting-bubble {
    position: absolute;
    bottom: 84px;
    right: 4px;
    width: 250px;
    background: #FFFFFF;
    border-radius: 14px;
    padding: 12px 14px 12px 14px;
    box-shadow: 0 12px 30px rgba(0, 40, 77, 0.2), 0 2px 6px rgba(0, 0, 0, 0.06);
    border: 1px solid rgba(0, 85, 143, 0.15);
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px) scale(0.92);
    transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), 
                transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), 
                visibility 0.3s;
    cursor: pointer;
    z-index: 1049;
}
.chat-greeting-bubble.is-visible {
    opacity: 1;
    visibility: visible;
    transform: translateY(0) scale(1);
}
.greeting-close {
    position: absolute;
    top: 4px;
    right: 8px;
    background: transparent;
    border: none;
    font-size: 1.25rem;
    line-height: 1;
    color: #94A3B8;
    cursor: pointer;
    padding: 2px 4px;
    border-radius: 4px;
    transition: color 0.2s, background 0.2s;
}
.greeting-close:hover {
    color: #0F172A;
    background: #F1F5F9;
}
.greeting-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.72rem;
    font-weight: 700;
    color: #00558F;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 4px;
}
.greeting-badge-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #FF6B00;
}
.greeting-text {
    font-size: 0.85rem;
    color: #1E293B;
    line-height: 1.4;
    font-weight: 500;
}
.greeting-tail {
    position: absolute;
    bottom: -7px;
    right: 28px;
    width: 14px;
    height: 14px;
    background: #FFFFFF;
    transform: rotate(45deg);
    border-right: 1px solid rgba(0, 85, 143, 0.15);
    border-bottom: 1px solid rgba(0, 85, 143, 0.15);
}

/* ════════════ CỬA SỔ CHAT (CHATBOX) ════════════ */
#chat-box {
    position: fixed;
    bottom: 110px;
    right: 28px;
    width: 380px;
    height: 530px;
    display: none;
    flex-direction: column;
    z-index: 1050;
    border-radius: 20px;
    overflow: hidden;
    background: #FFFFFF;
    box-shadow: 0 20px 48px -6px rgba(0, 32, 64, 0.3), 0 8px 18px rgba(0, 0, 0, 0.08) !important;
    border: 1px solid rgba(0, 85, 143, 0.12) !important;
    transform-origin: bottom right;
}
#chat-box.is-active {
    display: flex !important;
    animation: chatBoxOpen 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes chatBoxOpen {
    0% {
        opacity: 0;
        transform: translateY(16px) scale(0.94);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Header Avatar */
.chat-header-avatar {
    position: relative;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.18);
    border: 1.5px solid rgba(255, 255, 255, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    color: #FFFFFF;
    flex-shrink: 0;
}
.header-avatar-status {
    position: absolute;
    bottom: -1px;
    right: -1px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #10B981;
    border: 2px solid #1a3c6e;
}
.chat-status-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #34D399;
    display: inline-block;
    box-shadow: 0 0 5px #34D399;
}
.chat-header-close-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.12);
    transition: background 0.2s, transform 0.2s;
}
.chat-header-close-btn:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: scale(1.05);
}

/* Khung tin nhắn */
#chat-content {
    overflow-y: auto;
    background: #F8FAFC;
    height: calc(100% - 132px);
    padding: 16px;
    scroll-behavior: smooth;
}
#chat-content::-webkit-scrollbar {
    width: 5px;
}
#chat-content::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 4px;
}

/* Tin nhắn Bot */
.bot-msg-wrapper {
    display: flex;
    gap: 8px;
    align-items: flex-end;
}
.bot-avatar-mini {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00558F, #FF6B00);
    color: #FFFFFF;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-bottom: 16px;
}
.bot-msg-body {
    max-width: 82%;
}
.bot-bubble {
    background: #FFFFFF;
    color: #1E293B;
    font-size: 0.85rem;
    line-height: 1.5;
    padding: 10px 14px;
    border-radius: 16px 16px 16px 4px;
    border: 1px solid rgba(226, 232, 240, 0.9);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
    word-break: break-word;
}
.bot-bubble b, .bot-bubble strong {
    color: #1a3c6e;
}
.bot-bubble a {
    color: #00558F;
    font-weight: 600;
    text-decoration: underline;
}

/* Tin nhắn Người dùng */
.user-msg-wrapper {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 12px;
}
.user-msg-body {
    max-width: 82%;
    text-align: right;
}
.user-bubble {
    background: linear-gradient(135deg, #00558F 0%, #0284C7 100%);
    color: #FFFFFF;
    font-size: 0.85rem;
    line-height: 1.45;
    padding: 10px 14px;
    border-radius: 16px 16px 4px 16px;
    display: inline-block;
    text-align: left;
    box-shadow: 0 4px 12px rgba(0, 85, 143, 0.25);
    word-break: break-word;
}
.msg-timestamp {
    font-size: 0.68rem;
    color: #94A3B8;
    margin-top: 3px;
    padding: 0 4px;
}

/* Typing Indicator (Đang xử lý) */
.typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 2px;
}
.typing-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #00558F;
    animation: typingBounce 1.4s infinite ease-in-out both;
}
.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }
.typing-dot:nth-child(3) { animation-delay: 0s; }

@keyframes typingBounce {
    0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
    40% { transform: scale(1.15); opacity: 1; }
}

/* Gợi ý nhanh (Pill Buttons) */
.btn-suggestion {
    background: #FFFFFF;
    border: 1px solid rgba(0, 85, 143, 0.22);
    color: #00558F;
    font-size: 0.76rem;
    font-weight: 500;
    padding: 5px 10px;
    border-radius: 20px;
    transition: all 0.2s ease;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}
.btn-suggestion:hover {
    background: #FFF7ED;
    border-color: #FF6B00;
    color: #e55e00;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(255, 134, 46, 0.15);
}

/* Footer & Input */
.chat-input {
    border-radius: 22px !important;
    background: #F1F5F9 !important;
    border: 1px solid #E2E8F0 !important;
    font-size: 0.85rem !important;
    padding: 9px 16px !important;
    transition: all 0.2s ease !important;
}
.chat-input:focus {
    background: #FFFFFF !important;
    border-color: #00558F !important;
    box-shadow: 0 0 0 3px rgba(0, 85, 143, 0.14) !important;
}
.chat-send-btn {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00558F 0%, #FF6B00 100%);
    border: none;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    box-shadow: 0 4px 12px rgba(0, 85, 143, 0.3);
    transition: all 0.2s ease;
    flex-shrink: 0;
}
.chat-send-btn:hover:not(:disabled) {
    transform: scale(1.06);
    filter: brightness(1.08);
}
.chat-send-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* ════════════ RESPONSIVE CHO MOBILE ════════════ */
@media (max-width: 575.98px) {
    #ai-chat-root {
        bottom: 20px;
        right: 20px;
    }
    #chat-circle.chat-circle-btn {
        width: 64px;
        height: 64px;
    }
    .chat-icon-container {
        width: 40px;
        height: 40px;
    }
    .chat-greeting-bubble {
        bottom: 76px;
        right: 0;
        width: 230px;
    }
    .chat-btn-tooltip {
        display: none !important;
    }
    #chat-box {
        width: calc(100vw - 32px) !important;
        max-width: 390px !important;
        right: 16px !important;
        bottom: 92px !important;
        height: min(520px, calc(100vh - 110px)) !important;
    }
}

/* Tôn trọng người dùng bật Reduced Motion */
@media (prefers-reduced-motion: reduce) {
    #chat-circle.chat-circle-btn,
    .chat-pulse-halo,
    .chat-icon-container,
    .chat-online-badge .online-ping,
    .typing-dot {
        animation: none !important;
        transition: none !important;
    }
}

/* ══════════════════════════════════════════════════════════
   ROBOT TRỢ LÝ DU LỊCH TOÀN THÂN (góc dưới bên TRÁI)
   Kích thước điều khiển bằng 2 biến --rb-w / --rb-h.
   ══════════════════════════════════════════════════════════ */
:root {
    --rb-w: 150px;
    --rb-h: 198px;
}
#ai-chat-root {
    left: 20px;
    right: auto;
    bottom: 12px;
    z-index: 1040;
    pointer-events: none; /* vùng trống quanh robot không chặn click vào nội dung trang */
}
#ai-chat-root > * { pointer-events: auto; }

#chat-circle.chat-circle-btn {
    width: var(--rb-w);
    height: var(--rb-h);
    border-radius: 24px;
    background: transparent;
    border: 0;
    box-shadow: none;
    filter: none;
    animation: none;
    overflow: visible;
    pointer-events: none; /* chỉ phần robot được vẽ mới nhận click (xem .rb-all) */
}
#chat-circle.chat-circle-btn:hover { transform: none; box-shadow: none; filter: none; }
#chat-circle.chat-circle-btn:active { transform: none; }
#chat-circle .rb-all { pointer-events: auto; cursor: pointer; }
#chat-circle.chat-circle-btn:focus-visible { outline: 3px solid #FF6B00; outline-offset: 2px; }
#ai-chat-root .chat-pulse-halo,
#ai-chat-root .chat-icon-close,
#ai-chat-root .chat-online-badge { display: none !important; }
#ai-chat-root.chat-is-open #chat-circle { background: transparent; box-shadow: none; }
#ai-chat-root.chat-is-open #chat-icon-robot { opacity: 1 !important; transform: none !important; }

#chat-circle .chat-icon-container {
    width: 100%;
    height: 100%;
    animation: rbBob 3.2s ease-in-out infinite;
    will-change: transform;
}
#chat-circle .robot-vector-svg {
    width: 100%;
    height: 100%;
    overflow: visible;
    filter: drop-shadow(0 6px 8px rgba(0, 40, 77, 0.28));
}
#chat-circle:hover .rb-all { filter: brightness(1.04); }

/* Tooltip & lời chào nằm bên phải robot */
.chat-btn-tooltip {
    right: auto;
    left: calc(var(--rb-w) + 4px);
    top: 36%;
    transform: translateY(-50%) translateX(-6px);
}
.chat-btn-tooltip::after {
    right: auto; left: -5px;
    border-width: 5px 6px 5px 0;
    border-color: transparent #1a3c6e transparent transparent;
}
#chat-circle:hover ~ .chat-btn-tooltip,
#chat-circle:focus-visible ~ .chat-btn-tooltip { opacity: 1; visibility: visible; transform: translateY(-50%) translateX(0); }
.chat-greeting-bubble {
    right: auto;
    left: calc(var(--rb-w) - 16px);
    bottom: calc(var(--rb-h) - 70px);
    transform-origin: bottom left;
}
.greeting-tail { right: auto; left: 22px; bottom: -7px; }

/* Khung chat mở BÊN CẠNH robot (robot vẫn thấy, không bị che, không che hội thoại) */
#chat-box {
    right: auto;
    left: calc(20px + var(--rb-w) + 6px);
    bottom: 16px;
    width: 400px;
    height: min(580px, calc(100vh - 32px));
    max-height: calc(100vh - 32px);
    transform-origin: bottom left;
    z-index: 1040;
}
#chat-box.is-active { display: flex !important; flex-direction: column; }
#chat-box > .card-header,
#chat-box > .chat-limit-note,
#chat-box > .card-footer { flex: 0 0 auto; }
#chat-box > #chat-content { flex: 1 1 auto; height: auto; min-height: 0; }
#chat-box .bot-bubble, #chat-box .user-bubble { font-size: 0.9rem; line-height: 1.55; }
#chat-box .chat-input { font-size: 0.92rem !important; }

.chat-limit-note {
    font-size: 0.72rem;
    color: #64748B;
    background: #F8FAFC;
    border-top: 1px dashed #E2E8F0;
    padding: 6px 14px;
    line-height: 1.4;
}

/* ── Chuyển động (chỉ dùng transform/opacity để mượt và nhẹ CPU) ── */
@keyframes rbBob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
@keyframes rbWave { 0%, 100% { transform: rotate(10deg); } 50% { transform: rotate(-24deg); } }
@keyframes rbBlink { 0%, 92%, 100% { transform: scaleY(1); } 95% { transform: scaleY(0.08); } }
@keyframes rbTilt { 0%, 80%, 100% { transform: rotate(0deg); } 88% { transform: rotate(-4deg); } 94% { transform: rotate(3deg); } }
@keyframes rbStep { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-2.5px); } }
@keyframes rbHop { 0% { transform: translateY(0); } 35% { transform: translateY(-12px); } 70% { transform: translateY(0); } 85% { transform: translateY(-3px); } 100% { transform: translateY(0); } }
@keyframes rbThink { 0%, 100% { transform: translateX(-1.6px); } 50% { transform: translateX(1.6px); } }
@keyframes rbPing { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.5); } }

/* Tay phải vẫy liên tục khi ở trạng thái bình thường */
.rb-arm-r { transform-box: view-box; transform-origin: 72px 80px; animation: rbWave 1.5s ease-in-out infinite; }
.rb-eye { transform-box: fill-box; transform-origin: center; animation: rbBlink 4.6s infinite; }
.rb-head { transform-box: view-box; transform-origin: 50px 68px; animation: rbTilt 7s ease-in-out infinite; }
.rb-antenna { transform-box: fill-box; transform-origin: center; }
.rb-leg { transform-box: fill-box; transform-origin: center; }
#chat-circle:hover .rb-leg-l { animation: rbStep 0.5s ease-in-out infinite; }
#chat-circle:hover .rb-leg-r { animation: rbStep 0.5s ease-in-out 0.25s infinite; }

/* Phản hồi khi mở khung chat: nhảy một lần, tay ngừng vẫy để không gây xao nhãng */
#ai-chat-root.chat-is-open .rb-all { animation: rbHop 0.6s ease-out 1; }
#ai-chat-root.chat-is-open .rb-arm-r { animation: none; transform: rotate(-4deg); }
#ai-chat-root.is-thinking .rb-eyes { animation: rbThink 0.9s ease-in-out infinite; }
#ai-chat-root.is-thinking .rb-antenna { animation: rbPing 0.8s ease-in-out infinite; }
#ai-chat-root.has-new-reply .rb-all { animation: rbHop 0.6s ease-out 1; }

/* ── Màn hình trung bình (máy tính bảng): robot nhỏ lại ── */
@media (max-width: 991.98px) {
    :root { --rb-w: 118px; --rb-h: 156px; }
    #ai-chat-root { left: 12px; }
    #chat-box { left: calc(12px + var(--rb-w) + 6px); width: min(380px, calc(100vw - var(--rb-w) - 36px)); }
}

/* ── Điện thoại: robot nhỏ, khung chat nằm phía trên robot và rộng gần hết màn hình ── */
@media (max-width: 639.98px) {
    :root { --rb-w: 90px; --rb-h: 119px; }
    #ai-chat-root { left: 6px; bottom: 6px; }
    .chat-btn-tooltip { display: none !important; }
    .chat-greeting-bubble { left: calc(var(--rb-w) - 10px); bottom: calc(var(--rb-h) - 50px); width: 200px; }
    #chat-box {
        left: 8px !important;
        right: 8px !important;
        width: auto !important;
        max-width: none !important;
        bottom: calc(var(--rb-h) + 12px) !important;
        height: min(520px, calc(100vh - var(--rb-h) - 28px)) !important;
        max-height: none !important;
    }
}

/* Điện thoại nằm ngang / màn hình thấp: thu nhỏ thêm để không chiếm chiều cao */
@media (max-height: 520px) {
    :root { --rb-w: 76px; --rb-h: 100px; }
    #chat-box { bottom: 8px !important; height: calc(100vh - 16px) !important; }
}

/* Người dùng bật "giảm chuyển động": robot đứng yên (tay giữ tư thế chào) */
@media (prefers-reduced-motion: reduce) {
    #chat-circle .chat-icon-container,
    .rb-arm-r, .rb-eye, .rb-head, .rb-all, .rb-leg, .rb-eyes, .rb-antenna {
        animation: none !important;
        transition: none !important;
    }
    #chat-box.is-active { animation: none !important; }
}
</style>

<script>
(function() {
    function initChatWidget() {
        const root = document.getElementById('ai-chat-root');
        const circle = document.getElementById('chat-circle');
        const box = document.getElementById('chat-box');
        const closeBtn = document.getElementById('close-chat');
        const input = document.getElementById('user-input');
        const sendBtn = document.getElementById('send-chat-btn');
        const greetingBubble = document.getElementById('chat-greeting-bubble');
        const closeGreetingBtn = document.getElementById('close-greeting');
        const greetingTrigger = document.getElementById('greeting-trigger');
        let isSending = false;
        let greetingTimer = null;
        let lastUserMsg = '';

        if (!circle || !box) return;

        // Trạng thái mở / đóng
        function openChat() {
            box.classList.add('is-active');
            if (root) root.classList.add('chat-is-open');
            circle.setAttribute('aria-expanded', 'true');
            hideGreeting(true);
            setTimeout(() => {
                if (input) input.focus();
            }, 100);
        }

        function closeChat() {
            box.classList.remove('is-active');
            if (root) root.classList.remove('chat-is-open');
            circle.setAttribute('aria-expanded', 'false');
        }

        function toggleChat() {
            if (box.classList.contains('is-active')) {
                closeChat();
            } else {
                openChat();
            }
        }

        circle.addEventListener('click', toggleChat);
        circle.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleChat();
            }
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closeChat);
        }

        // Xử lý Lời chào trò chuyện (Greeting Bubble)
        function hideGreeting(markSeen) {
            if (greetingBubble) {
                greetingBubble.classList.remove('is-visible');
            }
            if (greetingTimer) {
                clearTimeout(greetingTimer);
                greetingTimer = null;
            }
            if (markSeen) {
                try {
                    sessionStorage.setItem('mtt_ai_greet_seen', '1');
                } catch (e) {}
            }
        }

        // Kiểm tra xem đã hiển thị lời chào trong phiên duyệt web chưa
        let alreadyGreeted = false;
        try {
            alreadyGreeted = sessionStorage.getItem('mtt_ai_greet_seen') === '1';
        } catch (e) {}

        if (!alreadyGreeted && greetingBubble) {
            // Hiện lời chào sau 1.8 giây tải trang mượt mà
            greetingTimer = setTimeout(() => {
                // Chỉ hiện nếu chatbox chưa mở
                if (!box.classList.contains('is-active')) {
                    greetingBubble.classList.add('is-visible');
                    // Tự động biến mất sau 9 giây nếu người dùng không tương tác
                    setTimeout(() => {
                        hideGreeting(true);
                    }, 9000);
                }
            }, 1800);

            if (closeGreetingBtn) {
                closeGreetingBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    hideGreeting(true);
                });
            }

            if (greetingTrigger) {
                greetingTrigger.addEventListener('click', function() {
                    openChat();
                });
            }
        }

        // Hàm gợi ý câu hỏi nhanh
        window.fillSuggest = function(txt) {
            if (input) {
                input.value = txt;
                input.focus();
                window.sendMsg();
            }
        };

        // Hàm định dạng văn bản nhẹ (Markdown: in đậm, link, xuống dòng)
        function formatBotResponse(text) {
            if (!text) return '';
            // Escape HTML cơ bản trước
            let safe = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            // Link dạng [Tiêu đề](url)
            // Chỉ cho phép liên kết nội bộ (*.php) hoặc http/https; chặn javascript:, data:...
            safe = safe.replace(/\[(.*?)\]\((.*?)\)/g, function (m, label, url) {
                var u = url.replace(/&amp;/g, '&').trim();
                if (!/^(https?:\/\/|[A-Za-z0-9_\-]+\.php(\?[A-Za-z0-9_=&%\-.]*)?$)/i.test(u)) { return label; }
                return '<a href="' + u.replace(/"/g, '%22') + '" target="_blank" rel="noopener noreferrer">' + label + '</a>';
            });
            // Chữ đậm **nội dung**
            safe = safe.replace(/\*\*(.*?)\*\*/g, '<b>$1</b>');
            // Bullet points • hoặc * đầu dòng
            safe = safe.replace(/^\s*[•*]\s*(.*)$/gm, '<div class="ps-2">• $1</div>');
            // Xuống dòng
            safe = safe.replace(/\n/g, '<br>');
            return safe;
        }

        // Hàm gửi tin nhắn
        window.sendMsg = async function() {
            if (!input || isSending) return;
            const msg = input.value.trim();
            const content = document.getElementById('chat-content');
            if (!msg || !content) return;

            isSending = true;
            lastUserMsg = msg;
            if (root) { root.classList.remove('has-new-reply'); root.classList.add('is-thinking'); }
            if (sendBtn) sendBtn.disabled = true;
            input.disabled = true;

            const timeNow = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            // Thêm tin nhắn của User
            content.innerHTML += `
                <div class="user-msg-wrapper">
                    <div class="user-msg-body">
                        <div class="user-bubble">${msg.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')}</div>
                        <div class="msg-timestamp">${timeNow}</div>
                    </div>
                </div>
            `;
            input.value = '';
            content.scrollTop = content.scrollHeight;

            // Hiển thị trạng thái đang tra cứu (Typing indicator)
            const loadingId = 'loading-' + Date.now();
            content.innerHTML += `
                <div class="bot-msg-wrapper mb-3" id="${loadingId}">
                    <div class="bot-avatar-mini"><i class="bi bi-robot"></i></div>
                    <div class="bot-msg-body">
                        <div class="bot-bubble d-flex align-items-center gap-2">
                            <span class="typing-dots">
                                <span class="typing-dot"></span>
                                <span class="typing-dot"></span>
                                <span class="typing-dot"></span>
                            </span>
                            <span class="text-muted small">Trợ lý AI đang tra cứu...</span>
                        </div>
                    </div>
                </div>
            `;
            content.scrollTop = content.scrollHeight;

            try {
                const response = await fetch('chat_ai.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: msg })
                });

                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                const result = await response.json();
                const loader = document.getElementById(loadingId);
                if (loader) loader.remove();

                // Hiển thị đúng chế độ trả lời mà máy chủ đang dùng (không giả vờ là AI khi chỉ tra cứu dữ liệu)
                const modeLabel = document.getElementById('chat-mode-label');
                if (modeLabel && result && result.mode) {
                    modeLabel.textContent = result.mode === 'ai'
                        ? 'AI Gemini + dữ liệu tour trên website'
                        : 'Tra cứu dữ liệu tour trên website (chưa bật AI)';
                }
                if (root) {
                    root.classList.add('has-new-reply');
                    setTimeout(function () { root.classList.remove('has-new-reply'); }, 800);
                }

                const replyRaw = (result && result.reply) ? result.reply : 'Xin lỗi bạn, hiện tại mình chưa thể xử lý yêu cầu này. Vui lòng liên hệ Hotline: 0382 123 805 để được hỗ trợ ngay!';
                const formattedReply = formatBotResponse(replyRaw);

                content.innerHTML += `
                    <div class="bot-msg-wrapper mb-3">
                        <div class="bot-avatar-mini"><i class="bi bi-robot"></i></div>
                        <div class="bot-msg-body">
                            <div class="bot-bubble">${formattedReply}</div>
                            <div class="msg-timestamp">${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</div>
                        </div>
                    </div>
                `;
                content.scrollTop = content.scrollHeight;
            } catch (err) {
                const loader = document.getElementById(loadingId);
                if (loader) {
                    loader.innerHTML = `
                        <div class="bot-avatar-mini" style="background:#EF4444;"><i class="bi bi-exclamation-triangle"></i></div>
                        <div class="bot-msg-body">
                            <div class="bot-bubble text-danger border-danger-subtle bg-danger-subtle">
                                Không thể kết nối với máy chủ lúc này. Bạn có thể thử lại hoặc gọi Hotline: <b>0382 123 805</b>.
                                <div class="mt-2"><button type="button" class="btn btn-sm btn-outline-danger rounded-pill js-chat-retry">Thử lại</button></div>
                            </div>
                        </div>
                    `;
                }
            } finally {
                isSending = false;
                if (root) root.classList.remove('is-thinking');
                if (sendBtn) sendBtn.disabled = false;
                input.disabled = false;
                input.focus();
            }
        };

        // Nút "Thử lại" gửi lại câu hỏi gần nhất khi lỗi kết nối
        const chatContent = document.getElementById('chat-content');
        if (chatContent) {
            chatContent.addEventListener('click', function(e) {
                const btn = e.target.closest('.js-chat-retry');
                if (!btn || isSending || !lastUserMsg) return;
                const holder = btn.closest('.bot-msg-wrapper');
                if (holder) holder.remove();
                input.value = lastUserMsg;
                window.sendMsg();
            });
        }

        if (input) {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    window.sendMsg();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatWidget);
    } else {
        initChatWidget();
    }
})();
</script>
<?php endif; ?>
