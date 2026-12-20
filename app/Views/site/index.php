<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MIỀNTÂY Travel - Đặt tour du lịch trong nước trực tuyến</title>
    <meta name="description" content="Đặt tour du lịch trong nước: Miền Bắc, Miền Trung, Miền Nam. Lịch khởi hành rõ ràng, giá minh bạch, thanh toán an toàn.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11.0.5/swiper-bundle.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="trang-chu">
<?php include VIEW_PATH . '/layouts/navbar.php'; ?>

<!-- ══ 1. HERO + TÌM KIẾM ══ -->
<section class="hp-hero"<?= $anh_hero !== '' ? ' style="--hero-anh:url(\'' . e(str_replace(["'", '\\'], ['%27', '%5C'], anh_url_css($anh_hero))) . '\')"' : '' ?>>
    <div class="container">
        <h1>Khám phá Việt Nam<br><span>cùng MIỀNTÂY Travel</span></h1>
        <p class="hp-hero-phu">Tour trong nước lịch khởi hành rõ ràng, giá minh bạch, thanh toán an toàn.</p>
        <?php
        // Dữ liệu cho hai tab Khách sạn / Vé máy bay (cùng nguồn với hotels.php và flights.php)
        $hp_tp_ks = [];
        $hp_san_bay = [];
        try {
            $rs = mysqli_query($conn, "SELECT DISTINCT thanh_pho FROM khach_san WHERE trang_thai = 'Active' AND thanh_pho <> '' ORDER BY thanh_pho");
            while ($rs && ($x = mysqli_fetch_assoc($rs))) { $hp_tp_ks[] = $x['thanh_pho']; }
            $rs = mysqli_query($conn, "SELECT ma_san_bay, ten_san_bay, thanh_pho FROM san_bay WHERE trang_thai = 'Active' ORDER BY thanh_pho ASC, ten_san_bay ASC");
            while ($rs && ($x = mysqli_fetch_assoc($rs))) { $hp_san_bay[strtoupper($x['ma_san_bay'])] = $x; }
        } catch (Throwable $ex) {
            error_log('[index hero tabs] ' . $ex->getMessage());
        }
        $hp_hom_nay = date('Y-m-d');
        $hp_ngay_mai = date('Y-m-d', strtotime('+1 day'));
        ?>
        <div class="hp-tim">
            <!-- Bấm tab chỉ đổi khung tìm kiếm tại chỗ; liên kết href chỉ dùng khi trình duyệt tắt JavaScript -->
            <ul class="hp-tabs" role="tablist" aria-label="Dịch vụ">
                <li role="presentation"><a href="index.php" id="hpTabTour" role="tab" data-hp-tab="tour" aria-controls="hpPanelTour" aria-selected="true" class="is-on"><i class="bi bi-map" aria-hidden="true"></i> Tour</a></li>
                <li role="presentation"><a href="hotels.php" id="hpTabKs" role="tab" data-hp-tab="ks" aria-controls="hpPanelKs" aria-selected="false"><i class="bi bi-building" aria-hidden="true"></i> Khách sạn</a></li>
                <li role="presentation"><a href="flights.php" id="hpTabBay" role="tab" data-hp-tab="bay" aria-controls="hpPanelBay" aria-selected="false"><i class="bi bi-airplane" aria-hidden="true"></i> Vé máy bay</a></li>
            </ul>

            <div class="hp-tim-khung">
            <div id="hpPanelTour" role="tabpanel" aria-labelledby="hpTabTour" data-hp-panel="tour">
                <?= tim_kiem_form($conn, [], 'list_tours.php', 'hp') ?>
            </div>

            <div id="hpPanelKs" role="tabpanel" aria-labelledby="hpTabKs" data-hp-panel="ks" class="hp-an" aria-hidden="true">
                <form class="ts-hop" method="get" action="hotels.php" role="search" aria-label="Tìm khách sạn">
                    <div class="ts-luoi ts-luoi-ks">
                        <div class="ts-o">
                            <label for="hpKsDen"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Điểm đến / khách sạn</label>
                            <input type="text" id="hpKsDen" name="destination" maxlength="100" list="hpKsTp" autocomplete="off" placeholder="Ví dụ: Cần Thơ">
                            <datalist id="hpKsTp">
                                <?php foreach ($hp_tp_ks as $tp): ?><option value="<?= e($tp) ?>"><?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="ts-o">
                            <label for="hpKsNhan"><i class="bi bi-calendar-event" aria-hidden="true"></i> Nhận phòng</label>
                            <input type="date" id="hpKsNhan" name="checkin" min="<?= e($hp_hom_nay) ?>">
                        </div>
                        <div class="ts-o">
                            <label for="hpKsTra"><i class="bi bi-calendar-check" aria-hidden="true"></i> Trả phòng</label>
                            <input type="date" id="hpKsTra" name="checkout" min="<?= e($hp_ngay_mai) ?>">
                        </div>
                        <div class="ts-o">
                            <label for="hpKsPhong"><i class="bi bi-door-open" aria-hidden="true"></i> Phòng</label>
                            <input type="number" id="hpKsPhong" name="rooms" min="1" max="10" value="1" inputmode="numeric">
                        </div>
                        <div class="ts-o">
                            <label for="hpKsKhach"><i class="bi bi-people" aria-hidden="true"></i> Số khách</label>
                            <input type="number" id="hpKsKhach" name="guests" min="1" max="60" value="2" inputmode="numeric">
                        </div>
                        <button class="ts-nut" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Tìm khách sạn</button>
                    </div>
                </form>
            </div>

            <div id="hpPanelBay" role="tabpanel" aria-labelledby="hpTabBay" data-hp-panel="bay" class="hp-an" aria-hidden="true">
                <form class="ts-hop" method="get" action="flights.php" role="search" aria-label="Tìm chuyến bay">
                    <div class="ts-luoi ts-luoi-bay">
                        <div class="ts-o">
                            <label for="hpBayDi"><i class="bi bi-airplane" aria-hidden="true"></i> Điểm đi</label>
                            <select id="hpBayDi" name="from" required>
                                <option value="">Chọn sân bay</option>
                                <?php foreach ($hp_san_bay as $ma => $sb): ?>
                                    <option value="<?= e($ma) ?>"><?= e($sb['thanh_pho']) ?> (<?= e($ma) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ts-o">
                            <label for="hpBayDen"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Điểm đến</label>
                            <select id="hpBayDen" name="to" required>
                                <option value="">Chọn sân bay</option>
                                <?php foreach ($hp_san_bay as $ma => $sb): ?>
                                    <option value="<?= e($ma) ?>"><?= e($sb['thanh_pho']) ?> (<?= e($ma) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ts-o">
                            <label for="hpBayDi2"><i class="bi bi-calendar-event" aria-hidden="true"></i> Ngày đi</label>
                            <input type="date" id="hpBayDi2" name="depart" min="<?= e($hp_hom_nay) ?>" required>
                        </div>
                        <div class="ts-o">
                            <label for="hpBayVe"><i class="bi bi-calendar-check" aria-hidden="true"></i> Ngày về</label>
                            <input type="date" id="hpBayVe" name="return" min="<?= e($hp_hom_nay) ?>" disabled>
                        </div>
                        <div class="ts-o">
                            <label for="hpBayNl"><i class="bi bi-people" aria-hidden="true"></i> Người lớn</label>
                            <input type="number" id="hpBayNl" name="adults" min="1" max="9" value="1" inputmode="numeric">
                        </div>
                        <button class="ts-nut" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Tìm chuyến bay</button>
                    </div>
                    <input type="hidden" name="children" value="0">
                    <input type="hidden" name="infants" value="0">
                    <input type="hidden" name="seat_class" value="ECONOMY">
                    <fieldset class="ts-gia">
                        <legend>Hành trình</legend>
                        <label class="ts-chip-gia"><input type="radio" name="trip_type" value="oneway" checked><span>Một chiều</span></label>
                        <label class="ts-chip-gia"><input type="radio" name="trip_type" value="roundtrip"><span>Khứ hồi</span></label>
                    </fieldset>
                </form>
            </div>
        </div>
        <script>
        // Đổi giữa Tour / Khách sạn / Vé máy bay ngay trong khung tìm kiếm, không chuyển trang
        (function () {
            var tabs = document.querySelectorAll('.hp-tabs [data-hp-tab]');
            var panels = document.querySelectorAll('[data-hp-panel]');
            function chon(ten) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-hp-tab') === ten;
                    t.classList.toggle('is-on', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    var an = p.getAttribute('data-hp-panel') !== ten;
                    p.classList.toggle('hp-an', an);
                    p.setAttribute('aria-hidden', an ? 'true' : 'false');
                });
            }
            tabs.forEach(function (t) {
                t.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    chon(t.getAttribute('data-hp-tab'));
                });
            });

            // Khách sạn: ngày trả luôn sau ngày nhận
            var nhan = document.getElementById('hpKsNhan'), tra = document.getElementById('hpKsTra');
            function congNgay(s, n) { var d = new Date(s + 'T00:00:00'); d.setDate(d.getDate() + n); return d.toISOString ? new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10) : ''; }
            if (nhan && tra) {
                nhan.addEventListener('change', function () {
                    if (!nhan.value) { return; }
                    var toi_thieu = congNgay(nhan.value, 1);
                    tra.min = toi_thieu;
                    if (!tra.value || tra.value < toi_thieu) { tra.value = toi_thieu; }
                });
            }

            // Vé máy bay: chỉ nhập ngày về khi chọn khứ hồi
            var loai = document.querySelectorAll('#hpPanelBay input[name="trip_type"]');
            var ve = document.getElementById('hpBayVe'), di = document.getElementById('hpBayDi2');
            function dongBo() {
                var kh = document.querySelector('#hpPanelBay input[name="trip_type"]:checked');
                var khuHoi = kh && kh.value === 'roundtrip';
                ve.disabled = !khuHoi;
                ve.required = khuHoi;
                if (!khuHoi) { ve.value = ''; }
            }
            loai.forEach(function (r) { r.addEventListener('change', dongBo); });
            if (di && ve) { di.addEventListener('change', function () { if (di.value) { ve.min = di.value; } }); }
            dongBo();
        })();
        </script>
    </div>
</section>

<!-- ══ 2. BANNER ƯU ĐÃI TOUR (nhiều thẻ xếp ngang, thấy một phần thẻ kế tiếp) ══ -->
<?php if ($slides): ?>
<section class="hp-muc hp-deal" aria-labelledby="dealHotTieuDe">
    <div class="container">
        <header class="hp-deal-dau">
            <span class="hp-deal-icon" aria-hidden="true"><i class="bi bi-fire"></i></span>
            <h2 id="dealHotTieuDe">Deal hot hôm nay</h2>
            <p>Ưu đãi tốt, đừng bỏ lỡ</p>
        </header>
        <div class="hp-deal-khung">
            <div class="swiper" id="swDeal" data-so="<?= count($slides) ?>">
                <div class="swiper-wrapper">
                    <?php foreach ($slides as $i => $sl): $uu_tien = ($i < 2); ?>
                        <div class="swiper-slide">
                        <?php $b = $sl['b']; $url_b = banner_lien_ket_hop_le($b['duong_dan']); $the_b = $url_b !== '' ? 'a' : 'div'; ?>
                            <<?= $the_b ?> class="hp-banner"<?= $url_b !== '' ? ' href="' . e($url_b) . '"' : '' ?>>
                                <img src="<?= e($b['anh']) ?>" alt="<?= e($b['tieu_de']) ?>" <?= $uu_tien ? 'fetchpriority="high"' : 'loading="lazy"' ?> width="640" height="400" data-fb="<?= e(TC_ANH_DU_PHONG) ?>">
                                <span class="hp-banner-chu">
                                    <strong><?= e($b['tieu_de']) ?></strong>
                                    <?php if (!empty($b['phu_de'])): ?><span class="hp-banner-phu"><?= e($b['phu_de']) ?></span><?php endif; ?>
                                    <?php if (!empty($b['nhan_nut']) && $url_b !== ''): ?><span class="hp-banner-duoi"><em><?= e($b['nhan_nut']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></em></span><?php endif; ?>
                                </span>
                            </<?= $the_b ?>>

                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (count($slides) > 1): ?>
                <button type="button" class="hp-deal-nut hp-deal-truoc" aria-label="Ưu đãi trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <button type="button" class="hp-deal-nut hp-deal-sau" aria-label="Ưu đãi sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                <div class="hp-deal-cham" aria-label="Chọn ưu đãi"></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ══ 3. TOUR GIỜ CHÓT ══ -->
<section class="hp-muc hp-flash section-gio-chot" id="flash-sale-section">
    <div class="container">
        <div class="gio-chot__khung">
            <div class="gio-chot__header">
                <div class="gio-chot__title-wrap">
                    <i class="bi bi-fire icon-fire" aria-hidden="true"></i>
                    <h2 class="gio-chot__title">TOUR GIỜ CHÓT</h2>
                    <span class="gio-chot__badge">Ưu đãi có hạn</span>
                </div>
                <?php if ($tour_flash): ?><a class="gio-chot__xem" href="list_tours.php?khuyen_mai=1">Xem tất cả <i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
            </div>
            <?php if (!$tour_flash): ?>
                <div class="gio-chot__trong"><i class="bi bi-clock-history" aria-hidden="true"></i> Hiện chưa có tour giờ chót. Quay lại sau nhé!</div>
            <?php else: ?>
                <?php /* Dải lướt ngang: kéo/vuốt hoặc bấm mũi tên; không có JS/Swiper thì CSS vẫn cho cuộn ngang */ ?>
                <div class="gio-chot__truot">
                    <div class="swiper gio-chot__luoi" id="swGc">
                        <div class="swiper-wrapper">
                            <?php foreach ($tour_flash as $t): ?><div class="swiper-slide"><?= tour_card($t, ['dem_nguoc' => true, 'nhan_gio_chot' => true]) ?></div><?php endforeach; ?>
                        </div>
                    </div>
                    <?php if (count($tour_flash) > 1): ?>
                        <button type="button" class="hp-deal-nut hp-gc-truoc" aria-label="Tour giờ chót trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                        <button type="button" class="hp-deal-nut hp-gc-sau" aria-label="Tour giờ chót sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<!-- ══ 4. KHÁM PHÁ ĐIỂM ĐẾN ══ -->
<?php if ($diem_den): ?>
<section class="hp-muc" id="diem-den-section">
    <div class="container">
        <header class="hp-muc-dau"><h2>Khám phá điểm đến</h2><a href="list_tours.php">Xem tất cả tour <i class="bi bi-arrow-right" aria-hidden="true"></i></a></header>
        <ul class="hp-diem-den">
            <?php foreach ($diem_den as $d): ?>
                <li>
                    <a href="list_tours.php?diem_den=<?= (int)$d['ma_diem_den'] ?>">
                        <span class="hp-dd-anh"><img src="<?= e($d['anh_dai_dien'] ?: TC_ANH_DU_PHONG) ?>" alt="" loading="lazy" width="200" height="200" data-fb="<?= e(TC_ANH_DU_PHONG) ?>"></span>
                        <span class="hp-dd-ten"><?= e($d['ten_diem_den']) ?></span>
                        <span class="hp-dd-so"><?= (int)$d['so_tour'] ?> tour</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- ══ 5. TOUR TRONG NƯỚC THEO TAB ══ -->
<section class="hp-muc" id="tour-section">
    <div class="container">
        <header class="hp-muc-dau"><h2>Tour trong nước</h2></header>
        <ul class="nav hp-nav-tab" role="tablist">
            <?php $i = 0; foreach ($tab_tour as $k => [$ten, $url, $ds]): ?>
                <li class="nav-item" role="presentation"><button class="nav-link<?= $i === 0 ? ' active' : '' ?>" id="tab-<?= e($k) ?>" data-bs-toggle="tab" data-bs-target="#pane-<?= e($k) ?>" type="button" role="tab" aria-controls="pane-<?= e($k) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($ten) ?></button></li>
            <?php $i++; endforeach; ?>
        </ul>
        <div class="tab-content">
            <?php $i = 0; foreach ($tab_tour as $k => [$ten, $url, $ds]): ?>
                <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="pane-<?= e($k) ?>" role="tabpanel" aria-labelledby="tab-<?= e($k) ?>" tabindex="0">
                    <?php if ($ds): ?>
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4">
                            <?php foreach ($ds as $t): ?><div class="col"><?= tour_card($t, ['bien_the' => 'chip']) ?></div><?php endforeach; ?>
                        </div>
                        <div class="text-center mt-4"><a class="hp-nut-xem" href="<?= e($url) ?>">Xem tất cả tour <?= $k === 'noi-bat' ? '' : e($ten) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    <?php else: ?>
                        <?= tour_rong('Chưa có tour ' . ($k === 'noi-bat' ? '' : $ten), 'Chúng tôi đang cập nhật thêm tour. Bạn có thể xem các khu vực khác.', 'list_tours.php', 'Xem tất cả tour') ?>
                    <?php endif; ?>
                </div>
            <?php $i++; endforeach; ?>
        </div>
    </div>
</section>

<!-- ══ 6. KINH NGHIỆM DU LỊCH (băng chuyền ảnh: bấm thẻ để đọc bài ngay trong website) ══ -->
<?php if ($bai_viet): ?>
<section class="hp-muc hp-tin" id="kinh-nghiem" aria-label="Kinh nghiệm du lịch">
    <div class="container">
        <div class="hp-kn">
            <header class="hp-kn-dau">
                <h2>Kinh nghiệm du lịch</h2>
                <a class="hp-kn-xem" href="news.php">Xem tất cả <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </header>
            <div class="hp-kn-khung">
                <div class="swiper" id="swKn">
                    <div class="swiper-wrapper">
                        <?php foreach ($bai_viet as $b): ?>
                            <div class="swiper-slide">
                                <a class="hp-kn-the" href="news.php?id=<?= (int)$b['ma_tin'] ?>">
                                    <span class="hp-kn-anh"><img src="<?= e($b['anh_dai_dien'] ?: TC_ANH_DU_PHONG) ?>" alt="" loading="lazy" width="640" height="400" data-fb="<?= e(TC_ANH_DU_PHONG) ?>"></span>
                                    <span class="hp-kn-than">
                                        <strong><?= e($b['tieu_de']) ?></strong>
                                        <small><?= e(trim(($b['chuyen_muc'] ?? '') . (!empty($b['ngay_dang']) ? ' · ' . date('d/m/Y', strtotime($b['ngay_dang'])) : ''), ' ·')) ?></small>
                                    </span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if (count($bai_viet) > 1): ?>
                    <button type="button" class="hp-deal-nut hp-kn-truoc" aria-label="Bài trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" class="hp-deal-nut hp-kn-sau" aria-label="Bài sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ══ 8. CAM KẾT DỊCH VỤ ══ -->
<section class="hp-muc hp-cam-ket" aria-label="Cam kết dịch vụ">
    <div class="container">
        <ul class="row row-cols-2 row-cols-lg-4 g-3">
            <li class="col"><i class="bi bi-shield-check" aria-hidden="true"></i><strong>Thanh toán an toàn</strong><span>VNPay hoặc chuyển khoản, có xác nhận đơn</span></li>
            <li class="col"><i class="bi bi-calendar-check" aria-hidden="true"></i><strong>Lịch khởi hành rõ ràng</strong><span>Số chỗ còn lại cập nhật theo thời gian thực</span></li>
            <li class="col"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><strong>Chính sách hủy minh bạch</strong><span>Điều kiện hủy tour công khai trước khi đặt</span></li>
            <li class="col"><i class="bi bi-headset" aria-hidden="true"></i><strong>Hỗ trợ tận tình</strong><span>Hotline và Zalo hỗ trợ trong giờ làm việc</span></li>
        </ul>
    </div>
</section>

<!-- ══ 9. DỊCH VỤ: lối tắt tới các trang có thật trên website ══ -->
<section class="hp-muc hp-dich-vu" aria-label="Dịch vụ của Miền Tây Travel">
    <div class="container">
        <ul class="hp-dv">
            <li><a class="hp-dv-o hp-dv-tour" href="list_tours.php"><i class="bi bi-map-fill" aria-hidden="true"></i><span><strong>Tour trong nước</strong><small>Ba miền, lịch khởi hành rõ ràng, thanh toán an toàn.</small></span></a></li>
            <li><a class="hp-dv-o hp-dv-ks" href="hotels.php"><i class="bi bi-building-fill" aria-hidden="true"></i><span><strong>Khách sạn</strong><small>Khách sạn tuyển chọn tại các điểm du lịch trong nước.</small></span></a></li>
            <li><a class="hp-dv-o hp-dv-bay" href="flights.php"><i class="bi bi-airplane-fill" aria-hidden="true"></i><span><strong>Vé máy bay</strong><small>Gửi yêu cầu, nhân viên báo giá vé nội địa cho bạn.</small></span></a></li>
            <li><a class="hp-dv-o hp-dv-lh" href="contact.php"><i class="bi bi-headset" aria-hidden="true"></i><span><strong>Tư vấn &amp; hỗ trợ</strong><small>Hotline, Zalo và biểu mẫu liên hệ trong giờ làm việc.</small></span></a></li>
        </ul>
    </div>
</section>

<?php include VIEW_PATH . '/layouts/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11.0.5/swiper-bundle.min.js"></script>
<script>
(function () {
    if (!window.Swiper) { return; }   // CDN lỗi: CSS tự chuyển slider thành dải cuộn ngang
    var giamChuyenDong = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var deal = document.getElementById('swDeal');
    if (deal) {
        var n = deal.querySelectorAll('.swiper-slide').length;
        var khung = deal.parentNode;
        // Số thẻ hiện cùng lúc không vượt quá số thẻ có thật (ít thẻ thì giãn đều, không để khoảng trống bên phải)
        var spv = function (toiDa) { return Math.min(n, toiDa); };
        new Swiper(deal, {
            slidesPerView: spv(1.12), spaceBetween: 14, grabCursor: true, rewind: n > 1, watchOverflow: true,
            autoplay: (n > 1 && !giamChuyenDong) ? { delay: 5000, disableOnInteraction: false, pauseOnMouseEnter: true } : false,
            pagination: { el: khung.querySelector('.hp-deal-cham'), clickable: true, bulletClass: 'hp-deal-bullet', bulletActiveClass: 'is-on' },
            navigation: { nextEl: khung.querySelector('.hp-deal-sau'), prevEl: khung.querySelector('.hp-deal-truoc'), disabledClass: 'is-tat' },
            breakpoints: { 640: { slidesPerView: spv(1.6) }, 992: { slidesPerView: spv(2.2) }, 1200: { slidesPerView: spv(2.4), spaceBetween: 16 } },
            keyboard: { enabled: true }, a11y: { enabled: true }
        });
    }
    var gc = document.getElementById('swGc');
    if (gc) {
        var ng = gc.querySelectorAll('.swiper-slide').length, kg = gc.parentNode;
        var spg = function (toiDa) { return Math.min(ng, toiDa); };   // ít tour thì giãn đều, không để khoảng trống bên phải
        new Swiper(gc, {
            slidesPerView: spg(1.15), spaceBetween: 14, grabCursor: true, rewind: ng > 1, watchOverflow: true,
            navigation: { nextEl: kg.querySelector('.hp-gc-sau'), prevEl: kg.querySelector('.hp-gc-truoc'), disabledClass: 'is-tat' },
            breakpoints: { 576: { slidesPerView: spg(2.1) }, 992: { slidesPerView: spg(3.1), spaceBetween: 16 }, 1200: { slidesPerView: spg(3.2), spaceBetween: 18 } },
            a11y: { enabled: true }
        });
    }
    var kn = document.getElementById('swKn');
    if (kn) {
        var nk = kn.querySelectorAll('.swiper-slide').length, kk = kn.parentNode;
        var spk = function (toiDa) { return Math.min(nk, toiDa); };   // ít bài thì giãn đều, không để khoảng trống bên phải
        new Swiper(kn, {
            slidesPerView: spk(1.3), spaceBetween: 12, grabCursor: true, rewind: nk > 1, watchOverflow: true,
            navigation: { nextEl: kk.querySelector('.hp-kn-sau'), prevEl: kk.querySelector('.hp-kn-truoc'), disabledClass: 'is-tat' },
            breakpoints: { 576: { slidesPerView: spk(2.3) }, 768: { slidesPerView: spk(3.2) }, 1200: { slidesPerView: spk(4.3) } },
            a11y: { enabled: true }
        });
    }
})();
</script>
</body>
</html>
