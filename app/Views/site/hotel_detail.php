    <style>
        .hd-crumb{font-size:.85rem;margin-bottom:14px}.hd-crumb a{color:#00558F}.hd-crumb ol{list-style:none;display:flex;gap:6px;flex-wrap:wrap;padding:0;margin:0}.hd-crumb li+li::before{content:'›';margin-right:6px;color:#94A3B8}
        .hd-top{padding:26px 0 0}
        .hd-photo{aspect-ratio:16/8;background:#E2E8F0;border-radius:18px;overflow:hidden}.hd-photo img{width:100%;height:100%;object-fit:cover;display:block}
        .hd-room{display:grid;grid-template-columns:200px 1fr;gap:0;overflow:hidden}
        .hd-room-img{background:#E2E8F0;min-height:150px}.hd-room-img img{width:100%;height:100%;object-fit:cover;display:block}
        .hd-room-body{padding:16px 18px}
        .hd-room.is-selected{border-color:#00558F;box-shadow:0 0 0 3px rgba(0,85,143,.15)}
        .hd-room h3{font-family:'Lexend',sans-serif;font-size:1.05rem;font-weight:700;color:#0F172A;margin:0 0 6px}
        .hd-price{font-size:1.25rem;font-weight:800;color:#00558F}.hd-price small{font-size:.76rem;font-weight:500;color:#64748B}
        .hd-aside{position:sticky;top:96px}
        .hd-est{background:#F1F5F9;border-radius:12px;padding:10px 14px;font-size:.88rem;color:#1E293B}
        .hd-info li{display:flex;gap:10px;margin-bottom:8px;font-size:.92rem}.hd-info i{color:#00558F;margin-top:3px}
        .hd-conf dl{display:grid;grid-template-columns:150px 1fr;gap:8px 16px;margin:0}.hd-conf dt{color:#64748B;font-weight:600;font-size:.86rem}.hd-conf dd{margin:0;color:#0F172A;font-weight:600}
        .hd-code{display:inline-block;font-family:'Lexend',sans-serif;font-size:1.6rem;font-weight:800;color:#1a3c6e;background:#FFF3E8;border:2px dashed #FF6B00;border-radius:14px;padding:6px 20px}
        @media (max-width:767.98px){.hd-room{grid-template-columns:1fr}.hd-room-img{aspect-ratio:16/9;min-height:0}.hd-aside{position:static}.hd-conf dl{grid-template-columns:1fr;gap:2px}.hd-conf dd{margin-bottom:8px}}
    </style>
</head>
<body>
    <a class="hf-skip" href="#hfMain">Bỏ qua điều hướng, tới nội dung chính</a>
    <?php include VIEW_PATH . '/layouts/navbar.php'; ?>

    <main class="hf-page" id="hfMain">
<?php if (!$hotel): ?>
        <div class="container hf-section">
            <div class="hf-empty" role="alert">
                <i class="bi bi-building-slash" aria-hidden="true"></i>
                <h1 class="h3 mt-2"><?= $load_error ? 'Chưa tải được thông tin khách sạn' : 'Không tìm thấy khách sạn' ?></h1>
                <p class="mb-3"><?= $load_error ? 'Hệ thống đang gặp sự cố tạm thời. Vui lòng thử lại sau ít phút.' : 'Khách sạn này không tồn tại hoặc hiện không nhận yêu cầu đặt phòng.' ?></p>
                <a class="hf-btn hf-btn-blue" href="hotels.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Xem danh sách khách sạn</a>
            </div>
        </div>
<?php elseif ($confirm): ?>
        <div class="container hf-section hd-conf">
            <div class="hf-card p-4 p-md-5 mx-auto" style="max-width:760px">
                <div class="text-center mb-4">
                    <i class="bi bi-envelope-check" style="font-size:2.6rem;color:#00558F" aria-hidden="true"></i>
                    <h1 class="h3 mt-2" style="font-family:'Lexend',sans-serif">Đã ghi nhận đơn đặt phòng của bạn</h1>
                    <p class="mb-2">Mã đơn</p>
                    <span class="hd-code">#<?= (int)$confirm['ma_don_dat_phong'] ?></span>
                </div>
                <div class="hf-note hf-note-warn mb-4" role="status">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <div><strong>Thanh toán tiền mặt tại quầy.</strong> Đơn đang chờ nhân viên xác nhận. Đơn chỉ chuyển sang "Đã thanh toán" khi nhân viên xác nhận đã nhận tiền.</div>
                </div>
                <dl>
                    <dt>Khách sạn</dt><dd><?= hf_e($hotel['ten_khach_san']) ?></dd>
                    <dt>Loại phòng</dt><dd><?= hf_e($confirm['ten_loai_phong']) ?></dd>
                    <dt>Nhận phòng</dt><dd><?= hf_e(date('d/m/Y', strtotime($confirm['ngay_nhan_phong']))) ?></dd>
                    <dt>Trả phòng</dt><dd><?= hf_e(date('d/m/Y', strtotime($confirm['ngay_tra_phong']))) ?> (<?= (int)$confirm['tong_so_dem'] ?> đêm)</dd>
                    <dt>Số phòng / khách</dt><dd><?= (int)$confirm['so_phong'] ?> phòng · <?= (int)$confirm['so_khach'] ?> khách</dd>
                    <dt>Tổng tiền</dt><dd><?= hf_money($confirm['tong_tien']) ?></dd>
                    <dt>Thanh toán</dt><dd><?= hf_e($confirm['phuong_thuc_thanh_toan']) ?> · <?= hf_e($confirm['trang_thai_thanh_toan']) ?></dd>
                    <dt>Người đặt</dt><dd><?= hf_e($confirm['ten_khach_hang']) ?> · <?= hf_e($confirm['so_dien_thoai']) ?></dd>
                    <dt>Trạng thái</dt><dd><?= hf_e($confirm['trang_thai']) ?></dd>
                </dl>
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                    <a class="hf-btn hf-btn-blue" href="my_bookings.php"><i class="bi bi-receipt" aria-hidden="true"></i> Xem đơn của tôi</a>
                    <a class="hf-btn hf-btn-ghost" href="hotels.php"><i class="bi bi-building" aria-hidden="true"></i> Xem thêm khách sạn</a>
                    <a class="hf-btn hf-btn-ghost" href="index.php">Về trang chủ</a>
                </div>
            </div>
        </div>
<?php else: ?>
        <div class="container hd-top">
            <nav class="hd-crumb" aria-label="Đường dẫn">
                <ol>
                    <li><a href="index.php">Trang chủ</a></li>
                    <li><a href="hotels.php">Khách sạn</a></li>
                    <li aria-current="page"><?= hf_e($hotel['ten_khach_san']) ?></li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                <div>
                    <?= hf_stars((int)$hotel['so_sao']) ?>
                    <h1 style="font-family:'Lexend',sans-serif;font-size:1.85rem;font-weight:800;margin:4px 0 6px"><?= hf_e($hotel['ten_khach_san']) ?></h1>
                    <div style="color:#64748B"><i class="bi bi-geo-alt-fill" style="color:#00558F" aria-hidden="true"></i> <?= hf_e($hotel['dia_chi']) ?>, <?= hf_e($hotel['thanh_pho']) ?></div>
                </div>
                <?php if ($rooms): ?>
                <div class="text-md-end">
                    <span class="small d-block" style="color:#64748B">Giá từ</span>
                    <span class="hd-price"><?= hf_money($rooms[0]['gia_moi_dem']) ?> <small>/đêm</small></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="container hf-section pt-3">
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="hd-photo mb-4">
                        <img src="<?= hf_e(hf_safe_url($hotel['anh_dai_dien']) ?: HF_FALLBACK_IMG) ?>" alt="Ảnh khách sạn <?= hf_e($hotel['ten_khach_san']) ?>" width="1200" height="600" loading="lazy" onerror="this.onerror=null;this.src='<?= HF_FALLBACK_IMG ?>'">
                    </div>

                    <section class="hf-card p-4 mb-4" aria-labelledby="hdAbout">
                        <h2 class="hf-sec-title mb-3" id="hdAbout">Giới thiệu</h2>
                        <?php if (trim((string)$hotel['mo_ta']) !== ''): ?>
                            <p class="mb-3"><?= nl2br(hf_e($hotel['mo_ta']), false) ?></p>
                        <?php else: ?>
                            <p class="mb-3">Thông tin mô tả đang được cập nhật.</p>
                        <?php endif; ?>
                        <ul class="hd-info list-unstyled mb-0">
                            <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= hf_e($hotel['dia_chi']) ?>, <?= hf_e($hotel['thanh_pho']) ?></span></li>
                            <?php if (trim((string)$hotel['so_dien_thoai_lien_he']) !== ''): ?>
                                <li><i class="bi bi-telephone" aria-hidden="true"></i><span>Liên hệ khách sạn: <a href="tel:<?= hf_e(preg_replace('/[^0-9+]/', '', $hotel['so_dien_thoai_lien_he'])) ?>"><?= hf_e($hotel['so_dien_thoai_lien_he']) ?></a></span></li>
                            <?php endif; ?>
                            <?php if (filter_var($hotel['email_lien_he'], FILTER_VALIDATE_EMAIL)): ?>
                                <li><i class="bi bi-envelope" aria-hidden="true"></i><span><a href="mailto:<?= hf_e($hotel['email_lien_he']) ?>"><?= hf_e($hotel['email_lien_he']) ?></a></span></li>
                            <?php endif; ?>
                        </ul>
                    </section>

                    <section aria-labelledby="hdRooms">
                        <h2 class="hf-sec-title mb-1" id="hdRooms">Các loại phòng</h2>
                        <p class="small mb-3" style="color:#64748B">Giá theo đêm.<?php if ($dates_ok): ?> Tổng tiền tạm tính cho <?= $nights ?> đêm × <?= $est_rooms ?> phòng.<?php endif; ?></p>
                        <?php if (!$rooms): ?>
                            <div class="hf-empty"><i class="bi bi-door-closed" aria-hidden="true"></i><h3 class="h5 mt-2">Hiện chưa có loại phòng nào nhận đặt</h3><p class="mb-0">Vui lòng quay lại sau hoặc xem khách sạn khác.</p></div>
                        <?php endif; ?>
                        <div class="d-grid gap-3">
                        <?php foreach ($rooms as $r):
                            $rid = (int)$r['ma_phong_khach_san'];
                            $am = hf_amenities($r['tien_nghi']);
                            $pick = http_build_query(['id' => $hotel_id] + $q_common + ['room' => $rid]);
                        ?>
                            <article class="hf-card hd-room<?= $rid === $sel_room ? ' is-selected' : '' ?>">
                                <div class="hd-room-img"><img src="<?= hf_e(hf_safe_url($r['anh_dai_dien']) ?: HF_FALLBACK_IMG) ?>" alt="Phòng <?= hf_e($r['ten_loai_phong']) ?>" width="400" height="300" loading="lazy" onerror="this.onerror=null;this.src='<?= HF_FALLBACK_IMG ?>'"></div>
                                <div class="hd-room-body d-flex flex-column">
                                    <h3><?= hf_e($r['ten_loai_phong']) ?></h3>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="hf-chip"><i class="bi bi-people" aria-hidden="true"></i><?= (int)$r['suc_chua_nguoi_lon'] ?> người lớn<?= (int)$r['suc_chua_tre_em'] > 0 ? ' + ' . (int)$r['suc_chua_tre_em'] . ' trẻ em' : '' ?></span>
                                    </div>
                                    <?php if (trim((string)$r['mo_ta']) !== ''): ?><p class="small mb-2"><?= hf_e($r['mo_ta']) ?></p><?php endif; ?>
                                    <?php if ($am): ?>
                                    <div class="d-flex flex-wrap gap-1 mb-3">
                                        <?php foreach ($am as $a): ?><span class="hf-chip"><i class="bi bi-check2" aria-hidden="true"></i><?= hf_e($a) ?></span><?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-auto">
                                        <div>
                                            <span class="hd-price"><?= hf_money($r['gia_moi_dem']) ?> <small>/đêm</small></span>
                                            <?php if ($dates_ok): ?><div class="small" style="color:#1E293B">Tạm tính <?= $nights ?> đêm × <?= $est_rooms ?> phòng: <strong><?= hf_money((float)$r['gia_moi_dem'] * $nights * $est_rooms) ?></strong></div><?php endif; ?>
                                        </div>
                                        <a class="hf-btn hf-btn-ghost" style="min-height:40px" href="hotel_detail.php?<?= hf_e($pick) ?>#booking-form" aria-label="Chọn phòng <?= hf_e($r['ten_loai_phong']) ?> để đặt phòng"><?= $rid === $sel_room ? '<i class="bi bi-check-circle-fill" aria-hidden="true"></i> Đang chọn' : 'Chọn phòng này' ?></a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        </div>
                    </section>
                </div>

                <aside class="col-12 col-lg-4" id="booking-form" aria-labelledby="hdFormTitle">
                    <div class="hf-card p-4 hd-aside">
                        <h2 class="hf-sec-title mb-1" id="hdFormTitle">Đặt phòng và thanh toán</h2>
                        <p class="small mb-3" style="color:#64748B">Giá theo bảng giá của khách sạn. Chọn VNPay hoặc chuyển khoản để giữ phòng <?= (int)GIU_CHO_PHUT ?> phút trong lúc thanh toán.</p>

                        <?php if ($form_error !== ''): ?>
                            <div class="hf-note hf-note-err mb-3" role="alert"><i class="bi bi-x-octagon" aria-hidden="true"></i><div><?= hf_e($form_error) ?></div></div>
                        <?php endif; ?>

                        <?php if (!$rooms): ?>
                            <div class="hf-note hf-note-info"><i class="bi bi-info-circle" aria-hidden="true"></i><div>Khách sạn chưa có phòng nhận đặt. Vui lòng quay lại sau.</div></div>
                        <?php elseif (!$da_dang_nhap): ?>
                            <div class="hf-note hf-note-info mb-3"><i class="bi bi-person-lock" aria-hidden="true"></i><div>Bạn cần đăng nhập để đặt phòng và theo dõi thanh toán trong mục đơn của tôi.</div></div>
                            <a class="hf-btn hf-btn-orange w-100" href="<?= hf_e(url_dang_nhap('hotel_detail.php?id=' . $hotel_id)) ?>" data-mo-dang-nhap data-quay-lai="<?= hf_e('hotel_detail.php?id=' . $hotel_id) ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Đăng nhập để đặt phòng</a>
                        <?php else: ?>
                        <form method="post" action="hotel_detail.php?id=<?= $hotel_id ?>#booking-form" id="hdForm" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= hf_e(csrf_token()) ?>">
                            <input type="hidden" name="form_token" value="<?= hf_e($_SESSION['hotel_form_token']) ?>">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="hf-label" for="f_name">Họ và tên *</label>
                                    <input class="form-control<?= $field('name') ?>" type="text" id="f_name" name="name" maxlength="100" autocomplete="name" required value="<?= hf_e($f['name']) ?>"<?= $aria('name') ?>>
                                    <?= $err('name') ?>
                                </div>
                                <div class="col-12">
                                    <label class="hf-label" for="f_phone">Số điện thoại *</label>
                                    <input class="form-control<?= $field('phone') ?>" type="tel" id="f_phone" name="phone" maxlength="14" inputmode="tel" autocomplete="tel" placeholder="09xxxxxxxx" required value="<?= hf_e($f['phone']) ?>"<?= $aria('phone') ?>>
                                    <?= $err('phone') ?>
                                </div>
                                <div class="col-12">
                                    <label class="hf-label" for="f_email">Email (không bắt buộc)</label>
                                    <input class="form-control<?= $field('email') ?>" type="email" id="f_email" name="email" maxlength="100" autocomplete="email" value="<?= hf_e($f['email']) ?>"<?= $aria('email') ?>>
                                    <?= $err('email') ?>
                                </div>
                                <div class="col-12">
                                    <label class="hf-label" for="f_room">Loại phòng *</label>
                                    <select class="form-select<?= $field('room') ?>" id="f_room" name="room" required<?= $aria('room') ?>>
                                        <?php foreach ($rooms as $r): $rid = (int)$r['ma_phong_khach_san']; ?>
                                            <option value="<?= $rid ?>" data-price="<?= (int)round((float)$r['gia_moi_dem']) ?>" data-cap="<?= (int)$r['suc_chua_nguoi_lon'] + (int)$r['suc_chua_tre_em'] ?>"<?= $rid === $sel_room ? ' selected' : '' ?>><?= hf_e($r['ten_loai_phong']) ?> — <?= hf_money($r['gia_moi_dem']) ?>/đêm</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?= $err('room') ?>
                                </div>
                                <div class="col-6">
                                    <label class="hf-label" for="f_checkin">Nhận phòng *</label>
                                    <input class="form-control<?= $field('checkin') ?>" type="date" id="f_checkin" name="checkin" required min="<?= $today->format('Y-m-d') ?>" value="<?= hf_e($f['checkin']) ?>"<?= $aria('checkin') ?>>
                                    <?= $err('checkin') ?>
                                </div>
                                <div class="col-6">
                                    <label class="hf-label" for="f_checkout">Trả phòng *</label>
                                    <input class="form-control<?= $field('checkout') ?>" type="date" id="f_checkout" name="checkout" required min="<?= $today->modify('+1 day')->format('Y-m-d') ?>" value="<?= hf_e($f['checkout']) ?>"<?= $aria('checkout') ?>>
                                    <?= $err('checkout') ?>
                                </div>
                                <div class="col-6">
                                    <label class="hf-label" for="f_rooms">Số phòng *</label>
                                    <input class="form-control<?= $field('rooms') ?>" type="number" id="f_rooms" name="rooms" min="1" max="10" inputmode="numeric" required value="<?= hf_e($f['rooms']) ?>"<?= $aria('rooms') ?>>
                                    <?= $err('rooms') ?>
                                </div>
                                <div class="col-6">
                                    <label class="hf-label" for="f_guests">Số khách *</label>
                                    <input class="form-control<?= $field('guests') ?>" type="number" id="f_guests" name="guests" min="1" max="60" inputmode="numeric" required value="<?= hf_e($f['guests']) ?>"<?= $aria('guests') ?>>
                                    <?= $err('guests') ?>
                                </div>
                                <div class="col-12"><div class="hf-help" id="hdCapHint" aria-live="polite"></div></div>
                                <div class="col-12">
                                    <label class="hf-label" for="f_note">Ghi chú (tối đa 500 ký tự)</label>
                                    <textarea class="form-control<?= $field('note') ?>" id="f_note" name="note" rows="3" maxlength="500" style="min-height:90px"<?= $aria('note') ?>><?= hf_e($f['note']) ?></textarea>
                                    <?= $err('note') ?>
                                </div>
                                <div class="col-12">
                                    <div class="hd-est" id="hdEst" aria-live="polite">Chọn ngày để xem tổng tiền.</div>
                                </div>
                                <div class="col-12">
                                    <fieldset class="hf-pt">
                                        <legend class="hf-label">Phương thức thanh toán *</legend>
                                        <?php $pt_mo_ta = [
                                            'Tiền mặt' => ['bi-cash-coin', 'Tiền mặt tại quầy', 'Nhân viên xác nhận khi nhận tiền.'],
                                            'VNPay' => ['bi-credit-card-2-front', 'VNPay (QR / thẻ / ví)', 'Thanh toán ngay, tự động xác nhận.'],
                                            'Chuyển khoản' => ['bi-qr-code', 'Chuyển khoản ngân hàng', 'Quét QR, nhân viên xác nhận khi nhận tiền.'],
                                        ];
                                        $pt_chon = empty($pt_kha_dung[$f['pay']]) ? 'Tiền mặt' : $f['pay'];
                                        foreach ($pt_mo_ta as $ten_pt => [$ic, $tieu, $mota]): if (empty($pt_kha_dung[$ten_pt])) { continue; } ?>
                                            <label class="hf-pt-o"><input type="radio" name="payment_method" value="<?= hf_e($ten_pt) ?>"<?= $ten_pt === $pt_chon ? ' checked' : '' ?>><i class="bi <?= $ic ?>" aria-hidden="true"></i><span><strong><?= hf_e($tieu) ?></strong><small><?= hf_e($mota) ?></small></span></label>
                                        <?php endforeach; ?>
                                        <?= $err('payment_method') ?>
                                    </fieldset>
                                </div>
                                <div class="col-12">
                                    <button class="hf-btn hf-btn-orange w-100" type="submit" id="hdSubmit"><i class="bi bi-lock" aria-hidden="true"></i> Đặt phòng và thanh toán</button>
                                    <p class="hf-help text-center mt-2 mb-0">Phòng chỉ được giữ trong lúc chờ thanh toán. Đơn VNPay quá hạn sẽ tự hủy.</p>
                                </div>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        </div>
<?php endif; ?>
    </main>

    <?php include VIEW_PATH . '/layouts/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        var form = document.getElementById('hdForm');
        if (!form) return;
        var ci = document.getElementById('f_checkin'), co = document.getElementById('f_checkout'),
            rm = document.getElementById('f_rooms'), gs = document.getElementById('f_guests'),
            room = document.getElementById('f_room'), est = document.getElementById('hdEst'), hint = document.getElementById('hdCapHint');
        function pad(n) { return ('0' + n).slice(-2); }
        function fmt(n) { return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '₫'; }
        function nights() {
            if (!ci.value || !co.value) return 0;
            var a = new Date(ci.value + 'T00:00:00'), b = new Date(co.value + 'T00:00:00');
            return Math.round((b - a) / 86400000);
        }
        function update() {
            var opt = room.options[room.selectedIndex], r = parseInt(rm.value, 10), n = nights();
            if (opt && r >= 1) {
                hint.textContent = 'Loại phòng này chứa tối đa ' + (parseInt(opt.dataset.cap, 10) * r) + ' khách cho ' + r + ' phòng.';
            } else { hint.textContent = ''; }
            if (opt && n >= 1 && n <= 30 && r >= 1 && r <= 10) {
                est.textContent = 'Tổng tiền: ' + n + ' đêm × ' + r + ' phòng = ' + fmt(parseInt(opt.dataset.price, 10) * n * r) + '.';
            } else { est.textContent = 'Chọn ngày hợp lệ (tối đa 30 đêm) để xem tổng tiền.'; }
        }
        ci.addEventListener('change', function () {
            var d = new Date(ci.value + 'T00:00:00');
            if (!isNaN(d)) { d.setDate(d.getDate() + 1);
                var min = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
                co.min = min; if (co.value && co.value < min) { co.value = min; } }
            update();
        });
        [co, rm, gs, room].forEach(function (el) { el.addEventListener('input', update); el.addEventListener('change', update); });
        update();
        form.addEventListener('submit', function () {
            var b = document.getElementById('hdSubmit');
            setTimeout(function () { b.disabled = true; b.innerHTML = 'Đang gửi…'; }, 0);
        });
        if (location.hash === '#booking-form' || document.querySelector('.is-invalid')) {
            var first = document.querySelector('#hdForm .is-invalid');
            if (first) { first.focus({ preventScroll: false }); }
        }
    })();
    </script>
</body>
</html>
