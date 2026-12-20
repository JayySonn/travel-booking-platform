    <style>
        .fl-anh-ghi-cong{margin:18px 0 0;text-align:center;font-size:.72rem;color:#8a94a6}
        .fl-hot{padding:34px 0 6px}
        .fl-hot h2{font-family:'Lexend',sans-serif;font-weight:800;font-size:clamp(1.3rem,2.4vw,1.65rem);color:#1a3c6e;margin:0 0 4px}
        .fl-hot-sub{color:#6c757d;margin:0 0 18px;font-size:.95rem}
        .fl-hot-luoi{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}
        .fl-hot-the{display:flex;flex-direction:column;background:#fff;border:1.5px solid #E2E8F0;border-radius:14px;overflow:hidden;text-decoration:none;color:inherit;transition:border-color .2s,box-shadow .2s,transform .2s}
        .fl-hot-the:hover,.fl-hot-the:focus-visible{border-color:#FF6B00;box-shadow:0 8px 24px rgba(255,107,0,.15);transform:translateY(-4px);outline:none}
        .fl-hot-anh{position:relative;display:block;aspect-ratio:16/9;overflow:hidden;background:linear-gradient(135deg,#1a3c6e 0%,#2f66a8 60%,#4a8fd4 100%);color:#fff}
        .fl-hot-anh img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
        .fl-hot-anh::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(14,36,72,.05) 35%,rgba(14,36,72,.78) 100%)}
        .fl-hot-den{position:absolute;z-index:1;left:0;right:0;top:34%;text-align:center;font-family:'Lexend',sans-serif;font-weight:800;font-size:clamp(1.3rem,2.6vw,1.7rem);letter-spacing:.04em;text-transform:uppercase;text-shadow:0 2px 10px rgba(0,0,0,.35)}
        .fl-hot-nhan{position:absolute;z-index:2;top:10px;right:10px;background:#FF6B00;color:#fff;font-size:.74rem;font-weight:800;padding:4px 10px;border-radius:99px;box-shadow:0 2px 8px rgba(0,0,0,.25)}
        .fl-hot-ten{position:absolute;z-index:2;left:12px;right:12px;bottom:10px;font-weight:700;font-size:.95rem;text-shadow:0 1px 6px rgba(0,0,0,.5)}
        .fl-hot-than{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 14px;font-size:.88rem;color:#475569;white-space:nowrap}
        .fl-hot-gia b{color:#FF6B00;font-family:'Lexend',sans-serif;font-size:1.05rem}
        .fl-hot-ghichu{margin:14px 0 0;font-size:.84rem;color:#64748B}
        @media (prefers-reduced-motion:reduce){.fl-hot-the{transition:none}.fl-hot-the:hover{transform:none}}
        .fl-trip label.fl-radio{display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border:1.5px solid #CBD5E1;border-radius:50px;font-weight:600;color:#1E293B;cursor:pointer;background:#fff;margin:0 8px 0 0}
        .fl-trip input{accent-color:#00558F;width:18px;height:18px}
        .fl-trip label.fl-radio:has(input:checked){border-color:#00558F;background:#E0F2FE;color:#003F6B}
        .fl-trip label.fl-radio:has(input:focus-visible){outline:3px solid #0284C7;outline-offset:2px}
        .fl-route{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
        .fl-code{font-family:'Lexend',sans-serif;font-size:2rem;font-weight:800;color:#1a3c6e;line-height:1}
        .fl-city{font-size:.85rem;color:#64748B}
        .fl-arrow{color:#FF6B00;font-size:1.6rem}
        .fl-swap{min-width:46px;padding:0;width:46px}
        .fl-steps{counter-reset:s;list-style:none;padding:0;margin:0;display:grid;gap:14px}
        .fl-steps li{counter-increment:s;display:flex;gap:14px;align-items:flex-start}
        .fl-steps li::before{content:counter(s);flex:0 0 34px;height:34px;border-radius:50%;background:#00558F;color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center}
        .fl-airline{display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid #E2E8F0;border-radius:12px;background:#fff;font-weight:600;color:#1E293B}
        .fl-airline img{height:26px;width:96px;object-fit:contain;object-position:left center;flex:none}
        .fl-conf dl{display:grid;grid-template-columns:150px 1fr;gap:8px 16px;margin:0}.fl-conf dt{color:#64748B;font-weight:600;font-size:.86rem}.fl-conf dd{margin:0;color:#0F172A;font-weight:600}
        .fl-ticket{display:inline-block;font-family:'Lexend',sans-serif;font-size:1.5rem;font-weight:800;color:#1a3c6e;background:#FFF3E8;border:2px dashed #FF6B00;border-radius:14px;padding:6px 20px;word-break:break-all}
        @media (max-width:575.98px){.fl-code{font-size:1.6rem}.fl-conf dl{grid-template-columns:1fr;gap:2px}.fl-conf dd{margin-bottom:8px}}
    </style>
</head>
<body>
    <a class="hf-skip" href="#hfMain">Bỏ qua điều hướng, tới nội dung chính</a>
    <?php include VIEW_PATH . '/layouts/navbar.php'; ?>

    <main class="hf-page" id="hfMain">
<?php if ($confirm): ?>
        <div class="container hf-section fl-conf">
            <div class="hf-card p-4 p-md-5 mx-auto" style="max-width:760px">
                <div class="text-center mb-4">
                    <i class="bi bi-envelope-check" style="font-size:2.6rem;color:#00558F" aria-hidden="true"></i>
                    <h1 class="h3 mt-2" style="font-family:'Lexend',sans-serif"><?= $co_gia_don ? 'Đã ghi nhận đơn đặt vé máy bay' : 'Đã nhận yêu cầu tư vấn &amp; báo giá vé máy bay' ?></h1>
                    <p class="mb-2"><?= $co_gia_don ? 'Mã đặt chỗ' : 'Mã yêu cầu' ?></p>
                    <span class="fl-ticket"><?= hf_e($confirm['ma_dat_cho']) ?></span>
                </div>
                <div class="hf-note hf-note-warn mb-4" role="status">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <?php if ($co_gia_don): ?><div><strong>Vé chưa được xuất.</strong> Nhân viên sẽ xác nhận chỗ với hãng bay và xuất vé sau khi nhận được thanh toán. Nếu không xác nhận được chỗ, bạn sẽ được hoàn lại tiền. Theo dõi đơn trong mục "Đơn của tôi".</div>
                    <?php else: ?><div><strong>Website chưa kết nối hệ thống hãng bay.</strong> Nhân viên sẽ báo giá và xác nhận lại với bạn. Yêu cầu này chưa phải vé đã đặt hay đã xuất.</div><?php endif; ?>
                </div>
                <dl>
                    <dt>Hành trình</dt><dd><?= hf_e($ap_label(strtoupper($confirm['san_bay_di']))) ?> → <?= hf_e($ap_label(strtoupper($confirm['san_bay_den']))) ?> (<?= $confirm['loai_hanh_trinh'] === 'roundtrip' ? 'khứ hồi' : 'một chiều' ?>)</dd>
                    <dt>Ngày đi</dt><dd><?= hf_e(date('d/m/Y', strtotime($confirm['ngay_di']))) ?></dd>
                    <?php if ($confirm['loai_hanh_trinh'] === 'roundtrip' && $confirm['ngay_ve']): ?><dt>Ngày về</dt><dd><?= hf_e(date('d/m/Y', strtotime($confirm['ngay_ve']))) ?></dd><?php endif; ?>
                    <dt>Hạng ghế</dt><dd><?= hf_e($seat_labels[$confirm['hang_ghe']] ?? $confirm['hang_ghe']) ?></dd>
                    <dt>Số hành khách</dt><dd><?= (int)$confirm['so_hanh_khach'] ?></dd>
                    <dt>Người liên hệ</dt><dd><?= hf_e($confirm['ten_khach_hang']) ?> · <?= hf_e($confirm['so_dien_thoai']) ?></dd>
                    <?php if ($co_gia_don): ?>
                    <dt>Tổng tiền</dt><dd><?= hf_e(number_format((float)$confirm['tong_tien'], 0, ',', '.')) ?>₫</dd>
                    <dt>Thanh toán</dt><dd><?= hf_e($confirm['phuong_thuc_thanh_toan']) ?> · <?= hf_e($confirm['trang_thai_thanh_toan']) ?></dd>
                    <dt>Trạng thái</dt><dd><?= hf_e($confirm['trang_thai']) ?></dd>
                    <?php else: ?>
                    <dt>Trạng thái</dt><dd><?= hf_e($confirm['trang_thai']) ?> (chưa có giá, chưa thanh toán)</dd>
                    <?php endif; ?>
                </dl>
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                    <?php if ($co_gia_don): ?><a class="hf-btn hf-btn-blue" href="my_bookings.php"><i class="bi bi-receipt" aria-hidden="true"></i> Xem đơn của tôi</a><?php endif; ?>
                    <a class="hf-btn hf-btn-ghost" href="flights.php"><i class="bi bi-airplane" aria-hidden="true"></i> <?= $co_gia_don ? 'Đặt chuyến khác' : 'Tạo yêu cầu khác' ?></a>
                    <a class="hf-btn hf-btn-ghost" href="index.php">Về trang chủ</a>
                </div>
            </div>
        </div>
<?php else: ?>
        <header class="hf-hero" style="--hf-anh:url('assets/img/hero-may-bay.jpg')">
            <div class="container">
                <span class="hf-eyebrow"><i class="bi bi-airplane" aria-hidden="true"></i> Vé máy bay</span>
                <h1>Đặt <span>vé máy bay</span> nội địa, thanh toán ngay</h1>
                <p>Chọn hành trình, xem giá và thanh toán trực tuyến. Vé được xuất sau khi nhân viên xác nhận chỗ với hãng bay; nếu không xác nhận được chỗ, bạn được hoàn lại tiền.</p>
            </div>
        </header>

        <div class="container">
            <form class="hf-card hf-search" id="flSearch" method="get" action="flights.php" role="search" aria-label="Chọn hành trình" novalidate>
                <fieldset class="fl-trip mb-3">
                    <legend class="hf-label">Loại hành trình</legend>
                    <label class="fl-radio"><input type="radio" name="trip_type" value="oneway"<?= $trip['trip_type'] === 'oneway' ? ' checked' : '' ?>> Một chiều</label>
                    <label class="fl-radio"><input type="radio" name="trip_type" value="roundtrip"<?= $trip['trip_type'] === 'roundtrip' ? ' checked' : '' ?>> Khứ hồi</label>
                    <?= $err('trip_type') ?>
                </fieldset>
                <div class="row g-3 align-items-start">
                    <div class="col-12 col-md-5 col-lg-3">
                        <label class="hf-label" for="from">Điểm đi *</label>
                        <select class="form-select<?= $field('from') ?>" id="from" name="from"<?= $aria('from') ?>>
                            <option value="">Chọn sân bay</option>
                            <?php foreach ($airports as $code => $a): ?>
                                <option value="<?= hf_e($code) ?>"<?= $trip['from'] === $code ? ' selected' : '' ?>><?= hf_e($a['thanh_pho']) ?> (<?= hf_e($code) ?>) - <?= hf_e($a['ten_san_bay']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('from') ?>
                    </div>
                    <div class="col-12 col-md-2 col-lg-auto d-flex align-items-end justify-content-center">
                        <div>
                            <span class="hf-label d-none d-lg-block" aria-hidden="true">&nbsp;</span>
                            <button class="hf-btn hf-btn-ghost fl-swap" type="button" id="flSwap" aria-label="Đổi chiều điểm đi và điểm đến"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="col-12 col-md-5 col-lg-3">
                        <label class="hf-label" for="to">Điểm đến *</label>
                        <select class="form-select<?= $field('to') ?>" id="to" name="to"<?= $aria('to') ?>>
                            <option value="">Chọn sân bay</option>
                            <?php foreach ($airports as $code => $a): ?>
                                <option value="<?= hf_e($code) ?>"<?= $trip['to'] === $code ? ' selected' : '' ?>><?= hf_e($a['thanh_pho']) ?> (<?= hf_e($code) ?>) - <?= hf_e($a['ten_san_bay']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('to') ?>
                    </div>
                    <div class="col-6 col-lg">
                        <label class="hf-label" for="depart">Ngày đi *</label>
                        <input class="form-control<?= $field('depart') ?>" type="date" id="depart" name="depart" min="<?= $today->format('Y-m-d') ?>" value="<?= hf_e($trip['depart']) ?>"<?= $aria('depart') ?>>
                        <?= $err('depart') ?>
                    </div>
                    <div class="col-6 col-lg" id="flReturnWrap">
                        <label class="hf-label" for="return">Ngày về</label>
                        <input class="form-control<?= $field('return') ?>" type="date" id="return" name="return" min="<?= $today->format('Y-m-d') ?>" value="<?= hf_e($trip['return']) ?>"<?= $aria('return') ?>>
                        <?= $err('return') ?>
                    </div>
                </div>
                <div class="row g-3 mt-0 align-items-start">
                    <div class="col-4 col-md-2">
                        <label class="hf-label" for="adults">Người lớn</label>
                        <input class="form-control<?= $field('adults') ?>" type="number" id="adults" name="adults" min="1" max="9" inputmode="numeric" value="<?= hf_e($trip['adults']) ?>"<?= $aria('adults') ?>>
                        <?= $err('adults') ?>
                    </div>
                    <div class="col-4 col-md-2">
                        <label class="hf-label" for="children">Trẻ em (2–11)</label>
                        <input class="form-control<?= $field('children') ?>" type="number" id="children" name="children" min="0" max="8" inputmode="numeric" value="<?= hf_e($trip['children']) ?>"<?= $aria('children') ?>>
                        <?= $err('children') ?>
                    </div>
                    <div class="col-4 col-md-2">
                        <label class="hf-label" for="infants">Em bé (&lt;2)</label>
                        <input class="form-control<?= $field('infants') ?>" type="number" id="infants" name="infants" min="0" max="9" inputmode="numeric" value="<?= hf_e($trip['infants']) ?>"<?= $aria('infants') ?>>
                        <?= $err('infants') ?>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="hf-label" for="seat_class">Hạng ghế</label>
                        <select class="form-select<?= $field('seat_class') ?>" id="seat_class" name="seat_class"<?= $aria('seat_class') ?>>
                            <?php foreach ($seat_labels as $k => $lbl): ?>
                                <option value="<?= $k ?>"<?= $trip['seat_class'] === $k ? ' selected' : '' ?>><?= hf_e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('seat_class') ?>
                    </div>
                    <div class="col-12 col-md-3">
                        <span class="hf-label d-none d-md-block" aria-hidden="true">&nbsp;</span>
                        <button class="hf-btn hf-btn-orange w-100" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Xem giá vé</button>
                    </div>
                </div>
            </form>
        </div>

<?php if ($routes_hot && !$trip_valid): $hot_cap_nhat = max(array_map(static function ($c) { return strtotime((string)$c['ngay_cap_nhat']) ?: 0; }, $routes_hot)); ?>
        <section class="fl-hot" aria-labelledby="flHotTitle">
            <div class="container">
                <h2 id="flHotTitle">Chặng bay nổi bật</h2>
                <p class="fl-hot-sub">Chọn nhanh chặng bay để xem giá và đặt vé.</p>
                <div class="fl-hot-luoi">
                    <?php foreach ($routes_hot as $c):
                        $qs = http_build_query(['trip_type' => 'oneway', 'from' => $c['san_bay_di'], 'to' => $c['san_bay_den'], 'depart' => $c['ngay_di']]);
                        $anh_the = (preg_match('#^https?://#i', (string)$c['anh'])) ? (string)$c['anh'] : ''; ?>
                        <a class="fl-hot-the" href="flights.php?<?= hf_e($qs) ?>#hfMain" aria-label="<?= hf_e($c['tp_di'] . ' đến ' . $c['tp_den'] . ', ngày ' . date('d/m/Y', strtotime($c['ngay_di'])) . ', giá từ ' . number_format((float)$c['gia_tu'], 0, ',', '.') . ' đồng') ?>">
                            <span class="fl-hot-anh">
                                <?php if ($anh_the !== ''): ?><img src="<?= hf_e($anh_the) ?>" alt="" loading="lazy" width="640" height="360" onerror="this.remove()"><?php endif; ?>
                                <span class="fl-hot-den"><?= hf_e($c['tp_den']) ?></span>
                                <?php if (!empty($c['nhan'])): ?><span class="fl-hot-nhan"><?= hf_e($c['nhan']) ?></span><?php endif; ?>
                                <span class="fl-hot-ten"><?= hf_e($c['tp_di']) ?> → <?= hf_e($c['tp_den']) ?></span>
                            </span>
                            <span class="fl-hot-than">
                                <span class="fl-hot-ngay"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= hf_e(date('d/m/Y', strtotime($c['ngay_di']))) ?></span>
                                <span class="fl-hot-gia">Giá từ <b><?= hf_e(number_format((float)$c['gia_tu'], 0, ',', '.')) ?>đ</b></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <p class="fl-hot-ghichu"><i class="bi bi-info-circle" aria-hidden="true"></i> Giá tham khảo, nhân viên cập nhật ngày <?= hf_e(date('d/m/Y', $hot_cap_nhat)) ?>; giá thanh toán là giá hiển thị khi bạn chọn hành trình và bấm “Xem giá vé”.</p>
            </div>
        </section>
<?php endif; ?>
        <section class="hf-section">
            <div class="container">
                <div class="hf-note hf-note-info mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <div><strong>Lưu ý:</strong> Giá theo bảng giá của MIỀNTÂY Travel cho từng chặng và hạng ghế. Website chưa kết nối hệ thống hãng bay nên chưa hiển thị giờ bay hay số ghế trống; vé được xuất sau khi nhân viên xác nhận chỗ với hãng bay, nếu không xác nhận được chỗ bạn sẽ được hoàn lại tiền.</div>
                </div>

                <?php if ($load_error): ?>
                    <div class="hf-empty" role="alert"><i class="bi bi-wifi-off" aria-hidden="true"></i><h2>Chưa tải được danh sách sân bay</h2><p class="mb-3">Hệ thống đang gặp sự cố tạm thời. Vui lòng thử lại sau ít phút.</p><a class="hf-btn hf-btn-blue" href="flights.php">Tải lại trang</a></div>
                <?php elseif ($searched && $errors): ?>
                    <div class="hf-note hf-note-warn" role="alert"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><div>Hành trình chưa hợp lệ. Vui lòng xem thông báo cạnh từng trường ở biểu mẫu phía trên và chỉnh lại.</div></div>
                <?php elseif ($trip_valid): ?>
                    <div class="row g-4">
                        <div class="col-12 col-lg-6">
                            <section class="hf-card p-4 h-100" aria-labelledby="flSummary">
                                <h2 class="hf-sec-title mb-3" id="flSummary">Hành trình của bạn</h2>
                                <div class="fl-route mb-3">
                                    <div><div class="fl-code"><?= hf_e($trip['from']) ?></div><div class="fl-city"><?= hf_e($airports[$trip['from']]['thanh_pho']) ?></div></div>
                                    <i class="bi <?= $trip['trip_type'] === 'roundtrip' ? 'bi-arrow-left-right' : 'bi-arrow-right' ?> fl-arrow" aria-hidden="true"></i>
                                    <div><div class="fl-code"><?= hf_e($trip['to']) ?></div><div class="fl-city"><?= hf_e($airports[$trip['to']]['thanh_pho']) ?></div></div>
                                </div>
                                <ul class="list-unstyled mb-0" style="line-height:2">
                                    <li><i class="bi bi-airplane-engines text-primary" aria-hidden="true"></i> <?= $trip['trip_type'] === 'roundtrip' ? 'Khứ hồi' : 'Một chiều' ?> · <?= hf_e($seat_labels[$trip['seat_class']]) ?></li>
                                    <li><i class="bi bi-calendar-event text-primary" aria-hidden="true"></i> Đi: <strong><?= hf_e(hf_date($trip['depart'])->format('d/m/Y')) ?></strong><?php if ($trip['trip_type'] === 'roundtrip'): ?> · Về: <strong><?= hf_e(hf_date($trip['return'])->format('d/m/Y')) ?></strong><?php endif; ?></li>
                                    <li><i class="bi bi-people text-primary" aria-hidden="true"></i> <?= $pax_total ?> hành khách (<?= $trip['n_adults'] ?> người lớn<?= $trip['n_children'] ? ', ' . $trip['n_children'] . ' trẻ em' : '' ?><?= $trip['n_infants'] ? ', ' . $trip['n_infants'] . ' em bé' : '' ?>)</li>
                                    <?php if ($gia !== null): ?>
                                    <li><i class="bi bi-cash-coin text-primary" aria-hidden="true"></i> Giá vé: <strong><?= hf_e(number_format($gia['tong'], 0, ',', '.')) ?>₫</strong><?= $trip['trip_type'] === 'roundtrip' ? ' (cả hai chiều)' : '' ?></li>
                                    </ul>
                                    <div class="hf-gia-tom mt-3">
                                        <div><span><?= $gia['nl'] ?> người lớn × <?= hf_e(number_format($gia['gia_nl'], 0, ',', '.')) ?>₫</span><span><?= hf_e(number_format($gia['nl'] * $gia['gia_nl'] * $gia['chieu'], 0, ',', '.')) ?>₫</span></div>
                                        <?php if ($gia['te'] > 0): ?><div><span><?= $gia['te'] ?> trẻ em × <?= hf_e(number_format($gia['gia_te'], 0, ',', '.')) ?>₫</span><span><?= hf_e(number_format($gia['te'] * $gia['gia_te'] * $gia['chieu'], 0, ',', '.')) ?>₫</span></div><?php endif; ?>
                                        <?php if ($gia['eb'] > 0): ?><div><span><?= $gia['eb'] ?> em bé × <?= hf_e(number_format($gia['gia_eb'], 0, ',', '.')) ?>₫</span><span><?= hf_e(number_format($gia['eb'] * $gia['gia_eb'] * $gia['chieu'], 0, ',', '.')) ?>₫</span></div><?php endif; ?>
                                        <?php if ($gia['chieu'] === 2): ?><div><span>Khứ hồi tính 2 chặng</span><span>× 2</span></div><?php endif; ?>
                                        <div class="hf-gia-tong"><span>Tổng cộng</span><span><?= hf_e(number_format($gia['tong'], 0, ',', '.')) ?>₫</span></div>
                                    </div>
                                    <ul class="list-unstyled mb-0">
                                    <?php else: ?>
                                    <li><i class="bi bi-cash-coin text-primary" aria-hidden="true"></i> Giá vé: <strong>chặng này chưa mở bán</strong></li>
                                    <?php endif; ?>
                                </ul>
                                <hr>
                                <p class="small mb-0" style="color:#64748B">Bạn có thể chỉnh hành trình ở biểu mẫu phía trên rồi bấm “Xem giá vé” lại trước khi đặt.</p>
                            </section>
                        </div>
                        <div class="col-12 col-lg-6" id="request">
                            <?php if ($gia !== null): ?>
                            <section class="hf-card p-4" aria-labelledby="flFormTitle">
                                <h2 class="hf-sec-title mb-1" id="flFormTitle">Đặt vé và thanh toán</h2>
                                <p class="small mb-3" style="color:#64748B">Giá theo bảng giá của MIỀNTÂY Travel. Vé được xuất sau khi nhân viên xác nhận chỗ với hãng bay; nếu không xác nhận được chỗ, bạn sẽ được hoàn lại tiền.</p>
                                <?php if ($form_error !== ''): ?>
                                    <div class="hf-note hf-note-err mb-3" role="alert"><i class="bi bi-x-octagon" aria-hidden="true"></i><div><?= hf_e($form_error) ?></div></div>
                                <?php endif; ?>
                                <?php if (!$da_dang_nhap): ?>
                                    <div class="hf-note hf-note-info mb-3"><i class="bi bi-person-lock" aria-hidden="true"></i><div>Bạn cần đăng nhập để đặt vé và theo dõi thanh toán trong mục đơn của tôi.</div></div>
                                    <?php $quay_lai_dn = 'flights.php?' . http_build_query(['trip_type' => $trip['trip_type'], 'from' => $trip['from'], 'to' => $trip['to'], 'depart' => $trip['depart'], 'return' => $trip['return'], 'adults' => $trip['adults'], 'children' => $trip['children'], 'infants' => $trip['infants'], 'seat_class' => $trip['seat_class']]); ?>
                                    <a class="hf-btn hf-btn-orange w-100" href="<?= hf_e(url_dang_nhap($quay_lai_dn)) ?>" data-mo-dang-nhap data-quay-lai="<?= hf_e($quay_lai_dn) ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Đăng nhập để đặt vé</a>
                                <?php else: ?>
                                <form method="post" action="flights.php#request" id="flForm" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= hf_e(csrf_token()) ?>">
                                    <input type="hidden" name="form_token" value="<?= hf_e($_SESSION['flight_form_token']) ?>">
                                    <?php foreach (['trip_type', 'from', 'to', 'depart', 'return', 'adults', 'children', 'infants', 'seat_class'] as $k): ?>
                                        <input type="hidden" name="<?= $k ?>" value="<?= hf_e($trip[$k]) ?>">
                                    <?php endforeach; ?>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="hf-label" for="c_name">Họ và tên *</label>
                                            <input class="form-control<?= $field('name') ?>" type="text" id="c_name" name="name" maxlength="100" autocomplete="name" required value="<?= hf_e($f['name'] !== '' ? $f['name'] : (string)($_SESSION['user_name'] ?? '')) ?>"<?= $aria('name') ?>>
                                            <?= $err('name') ?>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="hf-label" for="c_phone">Số điện thoại *</label>
                                            <input class="form-control<?= $field('phone') ?>" type="tel" id="c_phone" name="phone" maxlength="14" inputmode="tel" autocomplete="tel" placeholder="09xxxxxxxx" required value="<?= hf_e($f['phone']) ?>"<?= $aria('phone') ?>>
                                            <?= $err('phone') ?>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="hf-label" for="c_email">Email (không bắt buộc)</label>
                                            <input class="form-control<?= $field('email') ?>" type="email" id="c_email" name="email" maxlength="100" autocomplete="email" value="<?= hf_e($f['email']) ?>"<?= $aria('email') ?>>
                                            <?= $err('email') ?>
                                        </div>
                                        <div class="col-12">
                                            <label class="hf-label" for="c_note">Ghi chú (tối đa 500 ký tự)</label>
                                            <textarea class="form-control<?= $field('note') ?>" id="c_note" name="note" rows="2" maxlength="500" style="min-height:70px" placeholder="Ví dụ: ưu tiên giờ bay buổi sáng, hãng bay mong muốn…"<?= $aria('note') ?>><?= hf_e($f['note']) ?></textarea>
                                            <?= $err('note') ?>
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
                                            <button class="hf-btn hf-btn-orange w-100" type="submit" id="flSubmit"><i class="bi bi-lock" aria-hidden="true"></i> Đặt vé và thanh toán <?= hf_e(number_format($gia['tong'], 0, ',', '.')) ?>₫</button>
                                            <p class="hf-help text-center mt-2 mb-0">Đơn VNPay hoặc chuyển khoản được giữ <?= (int)GIU_CHO_PHUT ?> phút chờ thanh toán, quá hạn sẽ tự hủy.</p>
                                        </div>
                                    </div>
                                </form>
                                <?php endif; ?>
                            </section>
                            <?php else: ?>
                            <section class="hf-card p-4" aria-labelledby="flFormTitle">
                                <h2 class="hf-sec-title mb-1" id="flFormTitle">Chặng bay này chưa mở bán</h2>
                                <p class="small mb-3" style="color:#64748B">MIỀNTÂY Travel chưa có giá cho chặng và hạng ghế bạn chọn nên chưa thể đặt vé. Bạn có thể chọn hạng ghế hoặc chặng khác, hoặc liên hệ hotline để được hỗ trợ.</p>
                                <a class="hf-btn hf-btn-blue" href="flights.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Chọn hành trình khác</a>
                            </section>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <div class="col-12 col-lg-7">
                            <section class="hf-card p-4 h-100" aria-labelledby="flHow">
                                <h2 class="hf-sec-title mb-3" id="flHow">Cách thức hoạt động</h2>
                                <ol class="fl-steps">
                                    <li><div><strong>Chọn hành trình</strong><br><span>Điểm đi, điểm đến, ngày bay, số hành khách và hạng ghế.</span></div></li>
                                    <li><div><strong>Xem giá và đặt vé</strong><br><span>Hệ thống tính tổng tiền theo số hành khách. Đăng nhập, điền thông tin liên hệ rồi chọn cách thanh toán.</span></div></li>
                                    <li><div><strong>Thanh toán và nhận xác nhận</strong><br><span>Thanh toán bằng VNPay, chuyển khoản hoặc tiền mặt tại quầy. Nhân viên xác nhận chỗ với hãng bay và xuất vé; nếu không xác nhận được chỗ, bạn được hoàn lại tiền.</span></div></li>
                                </ol>
                            </section>
                        </div>
                        <div class="col-12 col-lg-5">
                            <section class="hf-card p-4 h-100" aria-labelledby="flAir">
                                <h2 class="hf-sec-title mb-1" id="flAir">Hãng bay nội địa</h2>
                                <p class="small" style="color:#64748B">Vé được đặt và xuất qua nhân viên MIỀNTÂY Travel; website chưa kết nối trực tiếp hệ thống của các hãng.</p>
                                <?php if ($airlines): ?>
                                <ul class="list-unstyled d-flex flex-wrap gap-2 mb-0">
                                    <?php foreach ($airlines as $al):
                                        // Logo lưu trong assets/img/airlines (chỉ nhận đường dẫn nội bộ có thật) hoặc link http(s)
                                        $logo_raw = trim((string)$al['duong_dan_logo']);
                                        $logo = (preg_match('#^assets/img/airlines/[A-Za-z0-9_-]+\.(png|jpe?g|webp|svg)$#', $logo_raw) && is_file(BASE_PATH . '/' . $logo_raw)) ? $logo_raw : hf_safe_url($logo_raw); ?>
                                        <li class="fl-airline">
                                            <?php if ($logo): ?><img src="<?= hf_e($logo) ?>" alt="" width="96" height="26" loading="lazy" onerror="this.style.display='none'"><?php endif; ?>
                                            <span><?= hf_e($al['ten_hang']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php else: ?>
                                    <p class="mb-0">Chưa có thông tin hãng bay.</p>
                                <?php endif; ?>
                            </section>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
<?php endif; ?>
        <p class="fl-anh-ghi-cong">Ảnh nền: AKS.9955 / Wikimedia Commons (CC BY-SA 4.0)</p>
    </main>

    <?php include VIEW_PATH . '/layouts/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        var radios = document.querySelectorAll('input[name="trip_type"]'), wrap = document.getElementById('flReturnWrap'),
            dep = document.getElementById('depart'), ret = document.getElementById('return'),
            from = document.getElementById('from'), to = document.getElementById('to'), swap = document.getElementById('flSwap');
        function sync() {
            if (!wrap) return;
            var round = document.querySelector('input[name="trip_type"]:checked');
            round = round && round.value === 'roundtrip';
            wrap.style.display = round ? '' : 'none';
            ret.disabled = !round;
        }
        radios.forEach(function (r) { r.addEventListener('change', sync); });
        sync();
        if (dep && ret) {
            dep.addEventListener('change', function () { if (dep.value) { ret.min = dep.value; if (ret.value && ret.value < dep.value) { ret.value = dep.value; } } });
            if (dep.value) { ret.min = dep.value; }
        }
        if (swap && from && to) {
            swap.addEventListener('click', function () { var t = from.value; from.value = to.value; to.value = t; });
        }
        var form = document.getElementById('flForm');
        if (form) {
            form.addEventListener('submit', function () {
                var b = document.getElementById('flSubmit');
                setTimeout(function () { b.disabled = true; b.innerHTML = 'Đang xử lý…'; }, 0);
            });
            var bad = form.querySelector('.is-invalid'); if (bad) { bad.focus(); }
        }
    })();
    </script>
</body>
</html>
