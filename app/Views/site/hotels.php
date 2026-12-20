    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <style>
        /* Gợi ý địa điểm + lịch chọn khoảng ngày (chỉ bật khi JS và thư viện lịch đã tải; không thì dùng ô ngày gốc) */
        .hf-only-js{display:none}
        #hfSearch.hf-js .hf-only-js{display:flex}
        #hfSearch.hf-js input.hf-native{display:none}
        .hf-datebtn{width:100%;min-height:calc(1.5em + .75rem + 2px);align-items:center;gap:8px;padding:.375rem .75rem;border:1px solid #CBD5E1;border-radius:.375rem;background:#fff;color:#0F172A;font:inherit;text-align:left;cursor:pointer}
        .hf-datebtn i{color:#FF6B00}
        .hf-datebtn.is-empty{color:#94A3B8}
        .hf-datebtn:focus-visible{outline:3px solid #0284C7;outline-offset:2px}
        .hf-nights{display:none;margin-left:6px;padding:1px 8px;border-radius:50px;background:#FFF3E8;color:#C2410C;font-size:.72rem;font-weight:700}
        #hfSearch.hf-js .hf-nights.is-on{display:inline-block}
        .hf-fp-anchor{position:absolute;left:0;top:0;width:1px;height:1px;opacity:0;pointer-events:none;border:0;padding:0}
        .hf-dest-wrap{position:relative}
        .hf-suggest{position:absolute;z-index:60;left:0;right:0;top:calc(100% + 6px);margin:0;padding:6px;list-style:none;background:#fff;border:1px solid #E2E8F0;border-radius:12px;box-shadow:0 14px 36px rgba(0,40,77,.18);max-height:320px;overflow:auto;min-width:280px}
        .hf-suggest[hidden]{display:none}
        .hf-suggest .gy-nhom{padding:6px 10px 2px;font-size:.72rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#64748B}
        .hf-suggest [role=option]{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;cursor:pointer;color:#0F172A}
        .hf-suggest [role=option] i{color:#FF6B00;font-size:1.1rem}
        .hf-suggest [role=option] small{display:block;color:#64748B;font-size:.78rem}
        .hf-suggest [role=option].is-on,.hf-suggest [role=option]:hover{background:#FFF3E8}
        .hf-suggest mark{background:none;color:#FF6B00;font-weight:800;padding:0}
        .flatpickr-calendar{font-family:inherit;border-radius:14px;box-shadow:0 18px 44px rgba(0,40,77,.22)}
        .flatpickr-day.selected,.flatpickr-day.startRange,.flatpickr-day.endRange{background:#FF6B00;border-color:#FF6B00}
        .flatpickr-day.inRange{background:#FFE9D6;border-color:#FFE9D6;box-shadow:-5px 0 0 #FFE9D6,5px 0 0 #FFE9D6}
        .flatpickr-day.today:not(.selected){border-color:#00558F}
        span.flatpickr-weekday{color:#475569;font-weight:700}
        .flatpickr-current-month{font-weight:800;color:#1a3c6e}
        .hf-fp-note{padding:8px 14px 12px;font-size:.8rem;color:#64748B;border-top:1px solid #F1F5F9}
        .hf-fp-note b{color:#C2410C}
        .flatpickr-days{overflow:visible}
        .flatpickr-current-month{font-size:1rem;padding-top:6px}
        .flatpickr-current-month span.cur-month{font-weight:800;margin-right:6px}
        .flatpickr-current-month .numInputWrapper{width:4.2ch}
        .flatpickr-current-month .numInputWrapper span{display:none}
        .flatpickr-current-month input.cur-year{font-weight:800;color:#1a3c6e;pointer-events:none;padding:0}
        span.flatpickr-weekday:nth-child(6){color:#2563EB}
        span.flatpickr-weekday:nth-child(7){color:#DC2626}
        .flatpickr-day.is-sat{color:#2563EB}
        .flatpickr-day.is-sun{color:#DC2626}
        .flatpickr-day.flatpickr-disabled.is-sat,.flatpickr-day.flatpickr-disabled.is-sun{color:rgba(72,72,72,.3)}
        .flatpickr-day.selected.is-sat,.flatpickr-day.selected.is-sun,.flatpickr-day.startRange.is-sat,.flatpickr-day.startRange.is-sun,.flatpickr-day.endRange.is-sat,.flatpickr-day.endRange.is-sun{color:#fff}
        .flatpickr-day.today:not(.flatpickr-disabled)::before{content:'Hôm nay';position:absolute;top:0;left:50%;transform:translateX(-50%);font-size:.5rem;font-weight:700;line-height:1;color:#FF6B00;white-space:nowrap;pointer-events:none}
        .flatpickr-day.today.selected::before,.flatpickr-day.today.startRange::before,.flatpickr-day.today.endRange::before{color:#fff}
        .hf-stay-card{display:flex;flex-direction:column;height:100%;overflow:hidden;transition:transform .25s ease,box-shadow .25s ease}
        .hf-stay-card:hover{transform:translateY(-4px);box-shadow:0 18px 40px rgba(0,40,77,.13)}
        .hf-stay-img{position:relative;aspect-ratio:16/10;background:#E2E8F0;overflow:hidden}
        .hf-stay-img img{width:100%;height:100%;object-fit:cover;display:block}
        .hf-stay-city{position:absolute;left:12px;top:12px;background:rgba(0,40,77,.88);color:#fff;border-radius:50px;padding:3px 12px;font-size:.76rem;font-weight:600}
        .hf-stay-body{padding:16px 18px 18px;display:flex;flex-direction:column;flex:1}
        .hf-stay-name{font-family:'Lexend',sans-serif;font-size:1.05rem;font-weight:700;color:#0F172A;margin:4px 0 6px;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .hf-stay-addr{font-size:.84rem;color:#64748B;display:flex;gap:6px;align-items:flex-start;margin-bottom:10px}
        .hf-stay-addr i{color:#00558F;margin-top:3px}
        .hf-stay-foot{margin-top:auto;padding-top:12px;border-top:1px dashed #E2E8F0;display:flex;justify-content:space-between;align-items:flex-end;gap:10px;flex-wrap:wrap}
        .hf-price-from{font-size:.74rem;color:#64748B;display:block}
        .hf-price{font-size:1.2rem;font-weight:800;color:#00558F;line-height:1.2}
        .hf-price small{font-size:.76rem;font-weight:500;color:#64748B}
        .hf-stay-btn{min-height:40px;padding:0 16px;font-size:.88rem}
        .hf-filter summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;font-weight:700;color:#0F172A}
        .hf-filter summary::-webkit-details-marker{display:none}
        .hf-filter fieldset{border:0;padding:0;margin:0 0 16px}
        .hf-filter legend{font-size:.8rem;font-weight:700;color:#1E293B;margin-bottom:6px;float:none;padding:0}
        .hf-check{display:flex;gap:8px;align-items:center;padding:5px 0;font-size:.9rem;color:#334155;cursor:pointer}
        .hf-check input{width:18px;height:18px;accent-color:#00558F;flex-shrink:0}
        .hf-city-chip{display:inline-block;padding:5px 14px;border-radius:50px;border:1px solid #E2E8F0;background:#fff;color:#334155;font-size:.84rem;font-weight:600;text-decoration:none;margin:0 6px 6px 0}
        .hf-city-chip:hover{border-color:#00558F;color:#00558F;background:#E0F2FE}
        .hl-bar{display:flex;justify-content:space-between;align-items:center;gap:10px 24px;flex-wrap:wrap;margin:0 0 14px}
        .hl-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:0}
        .hl-tab{border:1.5px solid #E2E8F0;background:#fff;color:#1E293B;border-radius:50px;padding:7px 20px;font-weight:600;font-size:.95rem;cursor:pointer;transition:background .2s,color .2s,border-color .2s}
        .hl-tab:hover{border-color:#FF6B00;color:#FF6B00}
        .hl-tab[aria-selected="true"]{background:#FF6B00;border-color:#FF6B00;color:#fff}
        .hl-tab:focus-visible{outline:3px solid #0284C7;outline-offset:2px}
        .hl-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
        .hl-more{color:#FF6B00;font-weight:700;text-decoration:none;white-space:nowrap}
        .hl-more:hover{text-decoration:underline}
        .hl-wrap{position:relative}
        .hl-track{display:flex;gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;padding:4px 2px 12px;scrollbar-width:thin}
        .hl-card{flex:0 0 min(78%,270px);scroll-snap-align:start;display:flex;flex-direction:column;background:#fff;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;text-decoration:none;color:inherit;transition:box-shadow .2s,transform .2s,border-color .2s}
        .hl-card:hover,.hl-card:focus-visible{border-color:#FF6B00;box-shadow:0 10px 26px rgba(0,40,77,.14);transform:translateY(-3px);outline:none}
        .hl-card-img{display:block;aspect-ratio:16/10;background:#E2E8F0;overflow:hidden}
        .hl-card-img img{width:100%;height:100%;object-fit:cover;display:block}
        .hl-card-body{padding:12px 14px 14px;display:flex;flex-direction:column;gap:6px;flex:1}
        .hl-card-name{font-family:'Lexend',sans-serif;font-weight:700;font-size:.98rem;line-height:1.35;color:#0F172A;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em}
        .hl-card-addr{font-size:.82rem;color:#64748B;display:flex;gap:6px;align-items:flex-start}
        .hl-card-addr i{color:#FF6B00;margin-top:2px}
        .hl-card-gia{margin-top:auto;padding-top:8px;font-size:.74rem;color:#64748B}
        .hl-card-gia b{display:block;font-size:1.1rem;font-weight:800;color:#00558F}
        .hl-nut{position:absolute;top:38%;z-index:3;width:38px;height:38px;border-radius:50%;border:0;background:#fff;color:#1a3c6e;box-shadow:0 3px 12px rgba(0,0,0,.22);display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
        .hl-nut:hover{background:#FF6B00;color:#fff}
        .hl-nut[disabled]{opacity:.4;pointer-events:none}
        .hl-truoc{left:-14px}.hl-sau{right:-14px}
        @media (max-width:767.98px){.hl-nut{display:none}}
        @media (prefers-reduced-motion:reduce){.hl-track{scroll-behavior:auto}.hl-card{transition:none}.hl-card:hover{transform:none}}
        @media (min-width:992px){.hf-filter-sticky{position:sticky;top:96px}.hf-filter summary{pointer-events:none}.hf-filter summary .bi{display:none}}
    </style>
</head>
<body>
    <a class="hf-skip" href="#hfMain">Bỏ qua điều hướng, tới nội dung chính</a>
    <?php include VIEW_PATH . '/layouts/navbar.php'; ?>

    <main class="hf-page" id="hfMain">
        <?php
        // Banner dùng ảnh khách sạn thật: ưu tiên khách sạn khớp điểm đến đang tìm, nếu không có thì lấy khách sạn nhiều sao nhất
        $anh_ks = '';
        if ($destination !== '') {
            $like = '%' . addcslashes($destination, '%_\\') . '%';
            $r = tour_q($conn, "SELECT anh_dai_dien FROM khach_san WHERE trang_thai = 'Active' AND anh_dai_dien IS NOT NULL AND anh_dai_dien <> '' AND (thanh_pho LIKE ? OR ten_khach_san LIKE ?) ORDER BY so_sao DESC LIMIT 1", 'ss', [$like, $like]);
            $anh_ks = $r[0]['anh_dai_dien'] ?? '';
        }
        if ($anh_ks === '') {
            $r = tour_q($conn, "SELECT anh_dai_dien FROM khach_san WHERE trang_thai = 'Active' AND anh_dai_dien IS NOT NULL AND anh_dai_dien <> '' ORDER BY so_sao DESC, RAND() LIMIT 1");
            $anh_ks = $r[0]['anh_dai_dien'] ?? '';
        }
        ?>
        <header class="hf-hero"<?php if ($anh_ks !== ''): ?> style="--hf-anh:url('<?= htmlspecialchars(banner_css_url($anh_ks), ENT_QUOTES, 'UTF-8') ?>')"<?php endif; ?>>
            <div class="container">
                <span class="hf-eyebrow"><i class="bi bi-building" aria-hidden="true"></i> Khách sạn &amp; nơi lưu trú</span>
                <h1>Tìm nơi nghỉ ngơi cho <span>chuyến đi</span> của bạn</h1>
                <p>Khách sạn do Miền Tây Travel tuyển chọn. Giá hiển thị là giá niêm yết mỗi đêm; tổng tiền được tính khi bạn chọn ngày ở và đặt phòng.</p>
            </div>
        </header>

        <div class="container">
            <form class="hf-card hf-search" id="hfSearch" method="get" action="hotels.php" role="search" aria-label="Tìm khách sạn" novalidate>
                <div class="row g-3 align-items-start">
                    <div class="col-12 col-lg-3">
                        <label class="hf-label" for="destination">Điểm đến / khách sạn</label>
                        <div class="hf-dest-wrap">
                            <input class="form-control<?= $field('destination') ?>" type="text" id="destination" name="destination" maxlength="100" list="hfCities" autocomplete="off" placeholder="Ví dụ: Cần Thơ" value="<?= hf_e($destination) ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="hfSuggest">
                            <ul class="hf-suggest" id="hfSuggest" role="listbox" aria-label="Gợi ý địa điểm" hidden></ul>
                        </div>
                        <datalist id="hfCities">
                            <?php foreach ($cities as $c): ?><option value="<?= hf_e($c['thanh_pho']) ?>"><?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="hf-label" for="checkin">Nhận phòng</label>
                        <input class="form-control hf-native<?= $field('checkin') ?>" type="date" id="checkin" name="checkin" min="<?= $today->format('Y-m-d') ?>" value="<?= hf_e($checkin_raw) ?>"<?= $aria('checkin') ?>>
                        <button type="button" class="hf-datebtn hf-only-js is-empty" id="ciShow" aria-haspopup="dialog"><i class="bi bi-calendar-event" aria-hidden="true"></i><span>Chọn ngày</span></button>
                        <?= $err('checkin') ?>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="hf-label" for="checkout">Trả phòng<span class="hf-nights" id="hfNights"></span></label>
                        <input class="form-control hf-native<?= $field('checkout') ?>" type="date" id="checkout" name="checkout" min="<?= $today->modify('+1 day')->format('Y-m-d') ?>" value="<?= hf_e($checkout_raw) ?>"<?= $aria('checkout') ?>>
                        <button type="button" class="hf-datebtn hf-only-js is-empty" id="coShow" aria-haspopup="dialog"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Chọn ngày</span></button>
                        <input class="hf-fp-anchor" type="text" id="hfRange" tabindex="-1" aria-hidden="true" autocomplete="off">
                        <?= $err('checkout') ?>
                    </div>
                    <div class="col-6 col-lg-1">
                        <label class="hf-label" for="rooms">Phòng</label>
                        <input class="form-control<?= $field('rooms') ?>" type="number" id="rooms" name="rooms" min="1" max="10" inputmode="numeric" value="<?= hf_e($rooms_raw !== '' ? $rooms_raw : '1') ?>"<?= $aria('rooms') ?>>
                        <?= $err('rooms') ?>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="hf-label" for="guests">Số khách</label>
                        <input class="form-control<?= $field('guests') ?>" type="number" id="guests" name="guests" min="1" max="60" inputmode="numeric" value="<?= hf_e($guests_raw !== '' ? $guests_raw : '2') ?>"<?= $aria('guests') ?>>
                        <?= $err('guests') ?>
                    </div>
                    <div class="col-12 col-lg-2">
                        <span class="hf-label d-none d-lg-block" aria-hidden="true">&nbsp;</span>
                        <button class="hf-btn hf-btn-orange w-100" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Tìm khách sạn</button>
                    </div>
                </div>
            </form>

            <?php if ($cities && !$landing): ?>
            <div class="mt-3" aria-label="Điểm đến gợi ý">
                <?php foreach ($cities as $c): ?>
                    <a class="hf-city-chip" href="hotels.php?<?= hf_e(http_build_query(['destination' => $c['thanh_pho']])) ?>"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= hf_e($c['thanh_pho']) ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

<?php if ($landing): ?>
        <section class="hf-section" aria-labelledby="hlTitle">
            <div class="container">
                <h2 class="hf-sec-title" id="hlTitle">Khách sạn giá tốt theo điểm đến</h2>
                <p class="mb-3" style="color:#64748B">Chọn điểm đến để xem khách sạn nổi bật. Giá hiển thị là giá niêm yết mỗi đêm.</p>
                <?php if ($load_error): ?>
                    <div class="hf-empty" role="alert"><i class="bi bi-wifi-off" aria-hidden="true"></i><h2>Chưa tải được danh sách khách sạn</h2><p class="mb-3">Hệ thống đang gặp sự cố tạm thời. Vui lòng thử lại sau ít phút.</p><a class="hf-btn hf-btn-blue" href="hotels.php">Tải lại trang</a></div>
                <?php elseif (!$landing_cities): ?>
                    <div class="hf-empty"><i class="bi bi-building-slash" aria-hidden="true"></i><h2>Chưa có khách sạn nào đang mở bán</h2><p class="mb-0">Vui lòng quay lại sau.</p></div>
                <?php else: ?>
                    <?php $ten_dau = (string)array_key_first($landing_cities); ?>
                    <div class="hl-bar">
                        <div class="hl-tabs" role="tablist" aria-label="Điểm đến">
                            <?php $i = 0; foreach ($landing_cities as $tp => $ds_tp): ?>
                                <button type="button" class="hl-tab" role="tab" id="hlTab<?= $i ?>" aria-controls="hlPanel<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>" data-href="hotels.php?<?= hf_e(http_build_query(['destination' => $tp, 'xem' => 'tat_ca'])) ?>"><?= hf_e($tp) ?></button>
                            <?php $i++; endforeach; ?>
                        </div>
                        <a class="hl-more" id="hlMore" href="hotels.php?<?= hf_e(http_build_query(['destination' => $ten_dau, 'xem' => 'tat_ca'])) ?>"><span>Xem thêm các chỗ nghỉ (<?= hf_e($ten_dau) ?>)</span> <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    </div>
                    <?php $i = 0; foreach ($landing_cities as $tp => $ds_tp): ?>
                        <div class="hl-panel" role="tabpanel" id="hlPanel<?= $i ?>" aria-labelledby="hlTab<?= $i ?>"<?= $i === 0 ? '' : ' hidden' ?>>
                            <div class="hl-head">
                                <span style="color:#64748B"><?= count($ds_tp) ?> khách sạn tại <?= hf_e($tp) ?></span>
                            </div>
                            <div class="hl-wrap">
                                <div class="hl-track">
                                    <?php foreach ($ds_tp as $h):
                                        $img = hf_safe_url($h['anh_dai_dien']) ?: HF_FALLBACK_IMG;
                                        $dq = http_build_query(['id' => (int)$h['ma_khach_san'], 'rooms' => 1, 'guests' => 2]); ?>
                                        <a class="hl-card" href="hotel_detail.php?<?= hf_e($dq) ?>">
                                            <span class="hl-card-img"><img src="<?= hf_e($img) ?>" alt="" width="640" height="400" loading="lazy" onerror="this.onerror=null;this.src='<?= HF_FALLBACK_IMG ?>'"></span>
                                            <span class="hl-card-body">
                                                <?= hf_stars((int)$h['so_sao']) ?>
                                                <h3 class="hl-card-name"><?= hf_e($h['ten_khach_san']) ?></h3>
                                                <span class="hl-card-addr"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span><?= hf_e($h['dia_chi']) ?></span></span>
                                                <span class="hl-card-gia">Giá niêm yết, từ<b><?= hf_money((float)$h['min_price']) ?> <small style="font-weight:500;color:#64748B">/đêm</small></b></span>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (count($ds_tp) > 1): ?>
                                    <button type="button" class="hl-nut hl-truoc" aria-label="Khách sạn trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                                    <button type="button" class="hl-nut hl-sau" aria-label="Khách sạn sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php $i++; endforeach; ?>
                    <div class="text-center mt-3">
                        <a class="hf-btn hf-btn-ghost" href="hotels.php?xem=tat_ca"><i class="bi bi-funnel" aria-hidden="true"></i> Xem các địa điểm khác</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
<?php else: ?>
        <section class="hf-section" aria-labelledby="hfResultsTitle">
            <div class="container">
                <div class="row g-4">
                    <aside class="col-12 col-lg-3" aria-label="Bộ lọc">
                        <details class="hf-card hf-filter hf-filter-sticky p-3" id="hfFilter" open>
                            <summary><span><i class="bi bi-funnel" aria-hidden="true"></i> Bộ lọc</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                            <div class="mt-3">
                                <fieldset>
                                    <legend>Hạng sao</legend>
                                    <label class="hf-check"><input type="radio" name="stars" value="" form="hfSearch"<?= $stars === null ? ' checked' : '' ?>> Tất cả</label>
                                    <?php for ($i = 5; $i >= 3; $i--): ?>
                                        <label class="hf-check"><input type="radio" name="stars" value="<?= $i ?>" form="hfSearch"<?= $stars === $i ? ' checked' : '' ?>> <?= hf_stars($i) ?> <span><?= $i ?> sao</span></label>
                                    <?php endfor; ?>
                                    <?= $err('stars') ?>
                                </fieldset>
                                <fieldset>
                                    <legend>Giá mỗi đêm (₫)</legend>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="hf-sr" for="min_price">Giá tối thiểu</label>
                                            <input class="form-control<?= $field('min_price') ?>" type="number" id="min_price" name="min_price" form="hfSearch" min="0" max="100000000" step="50000" inputmode="numeric" placeholder="Từ" value="<?= hf_e($minp_raw) ?>"<?= $aria('min_price') ?>>
                                        </div>
                                        <div class="col-6">
                                            <label class="hf-sr" for="max_price">Giá tối đa</label>
                                            <input class="form-control<?= $field('max_price') ?>" type="number" id="max_price" name="max_price" form="hfSearch" min="0" max="100000000" step="50000" inputmode="numeric" placeholder="Đến" value="<?= hf_e($maxp_raw) ?>"<?= $aria('max_price') ?>>
                                        </div>
                                    </div>
                                    <?= $err('min_price') ?><?= $err('max_price') ?>
                                </fieldset>
                                <fieldset>
                                    <legend>Tiện nghi</legend>
                                    <?php foreach ($amenity_groups as $key => $g): ?>
                                        <label class="hf-check"><input type="checkbox" name="amenity[]" value="<?= $key ?>" form="hfSearch"<?= in_array($key, $amen_sel, true) ? ' checked' : '' ?>> <i class="bi <?= $g[1] ?>" aria-hidden="true"></i> <?= hf_e($g[0]) ?></label>
                                    <?php endforeach; ?>
                                </fieldset>
                                <input type="hidden" name="sort" value="<?= hf_e($sort) ?>" form="hfSearch">
                                <div class="d-grid gap-2">
                                    <button class="hf-btn hf-btn-blue" type="submit" form="hfSearch"><i class="bi bi-check2" aria-hidden="true"></i> Áp dụng bộ lọc</button>
                                    <?php if ($has_filter || $sort !== ''): ?><a class="hf-btn hf-btn-ghost" href="hotels.php?xem=tat_ca">Xóa bộ lọc</a><?php endif; ?>
                                </div>
                            </div>
                        </details>
                    </aside>

                    <div class="col-12 col-lg-9">
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                            <div>
                                <a class="small d-inline-block mb-1" href="hotels.php" style="color:#00558F;font-weight:600"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về điểm đến nổi bật</a>
                                <h2 class="hf-sec-title" id="hfResultsTitle"><?= $destination !== '' ? 'Khách sạn tại “' . hf_e($destination) . '”' : 'Tất cả khách sạn' ?></h2>
                                <p class="mb-0 small" aria-live="polite">
                                    <?php if (!$load_error): ?>
                                        <strong><?= $total ?></strong> khách sạn phù hợp<?php if ($dates_ok): ?> · <?= $nights ?> đêm (<?= $checkin->format('d/m/Y') ?> – <?= $checkout->format('d/m/Y') ?>)<?php endif; ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <form method="get" action="hotels.php" class="d-flex align-items-center gap-2">
                                <?php foreach ($keep as $k => $v): if ($k === 'sort') continue;
                                    if (is_array($v)) { foreach ($v as $vv): ?><input type="hidden" name="<?= hf_e($k) ?>[]" value="<?= hf_e($vv) ?>"><?php endforeach; } else { ?><input type="hidden" name="<?= hf_e($k) ?>" value="<?= hf_e($v) ?>"><?php }
                                endforeach; ?>
                                <label class="hf-label mb-0" for="sort">Sắp xếp</label>
                                <select class="form-select" id="sort" name="sort" style="min-width:190px">
                                    <option value=""<?= $sort === '' ? ' selected' : '' ?>>Mặc định</option>
                                    <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Giá thấp đến cao</option>
                                    <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Giá cao đến thấp</option>
                                    <option value="stars_desc"<?= $sort === 'stars_desc' ? ' selected' : '' ?>>Hạng sao cao nhất</option>
                                </select>
                                <noscript><button class="hf-btn hf-btn-ghost" type="submit">Áp dụng</button></noscript>
                            </form>
                        </div>

                        <?php if ($errors): ?>
                            <div class="hf-note hf-note-warn mb-3" role="alert">
                                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                <div>Một số thông tin tìm kiếm chưa hợp lệ nên chưa được áp dụng. Vui lòng xem thông báo cạnh từng trường ở trên.</div>
                            </div>
                        <?php endif; ?>

                        <?php if ($load_error): ?>
                            <div class="hf-empty" role="alert">
                                <i class="bi bi-wifi-off" aria-hidden="true"></i>
                                <h2>Chưa tải được danh sách khách sạn</h2>
                                <p class="mb-3">Hệ thống đang gặp sự cố tạm thời. Vui lòng thử lại sau ít phút.</p>
                                <a class="hf-btn hf-btn-blue" href="hotels.php">Tải lại trang</a>
                            </div>
                        <?php elseif ($total === 0): ?>
                            <div class="hf-empty">
                                <i class="bi bi-building-slash" aria-hidden="true"></i>
                                <h2>Chưa có khách sạn phù hợp</h2>
                                <p class="mb-3">Hãy thử bỏ bớt bộ lọc, đổi điểm đến, hoặc tăng số phòng nếu đi nhóm đông.</p>
                                <a class="hf-btn hf-btn-blue" href="hotels.php?xem=tat_ca"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Xem tất cả khách sạn</a>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach ($hotels as $h):
                                    $img = hf_safe_url($h['anh_dai_dien']) ?: HF_FALLBACK_IMG;
                                    $am = array_slice(hf_amenities($h['amen']), 0, 4);
                                    $dq = http_build_query(['id' => (int)$h['ma_khach_san']] + $detail_q);
                                    $minp = (float)$h['min_price'];
                                ?>
                                <div class="col-12 col-md-6 col-xl-4">
                                    <article class="hf-card hf-stay-card">
                                        <a class="hf-stay-img d-block" href="hotel_detail.php?<?= hf_e($dq) ?>" tabindex="-1" aria-hidden="true">
                                            <img src="<?= hf_e($img) ?>" alt="" width="640" height="400" loading="lazy" onerror="this.onerror=null;this.src='<?= HF_FALLBACK_IMG ?>'">
                                            <span class="hf-stay-city"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> <?= hf_e($h['thanh_pho']) ?></span>
                                        </a>
                                        <div class="hf-stay-body">
                                            <?= hf_stars((int)$h['so_sao']) ?>
                                            <h3 class="hf-stay-name"><a href="hotel_detail.php?<?= hf_e($dq) ?>" class="text-decoration-none" style="color:inherit"><?= hf_e($h['ten_khach_san']) ?></a></h3>
                                            <div class="hf-stay-addr"><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= hf_e($h['dia_chi']) ?></span></div>
                                            <?php if ($am): ?>
                                            <div class="d-flex flex-wrap gap-1 mb-3">
                                                <?php foreach ($am as $a): ?><span class="hf-chip"><i class="bi bi-check2" aria-hidden="true"></i><?= hf_e($a) ?></span><?php endforeach; ?>
                                            </div>
                                            <?php endif; ?>
                                            <div class="hf-stay-foot">
                                                <div>
                                                    <span class="hf-price-from">Giá tham khảo, từ</span>
                                                    <span class="hf-price"><?= hf_money($minp) ?> <small>/đêm</small></span>
                                                    <?php if ($dates_ok): ?>
                                                        <span class="hf-price-from">≈ <?= hf_money($minp * $nights * $rooms) ?> cho <?= $nights ?> đêm × <?= $rooms ?> phòng</span>
                                                    <?php endif; ?>
                                                </div>
                                                <a class="hf-btn hf-btn-blue hf-stay-btn" href="hotel_detail.php?<?= hf_e($dq) ?>">Xem chi tiết</a>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?= hf_pagination('hotels.php', $page, $total_pages, $keep) ?>
                            <p class="small text-center mt-3 mb-0" style="color:#64748B">Giá chỉ mang tính tham khảo và có thể thay đổi theo ngày. Việc đặt phòng cần nhân viên xác nhận.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
<?php endif; ?>
    </main>

    <?php include VIEW_PATH . '/layouts/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        var ci = document.getElementById('checkin'), co = document.getElementById('checkout');
        function addDay(v) { var d = new Date(v + 'T00:00:00'); if (isNaN(d)) return ''; d.setDate(d.getDate() + 1);
            var m = ('0' + (d.getMonth() + 1)).slice(-2), day = ('0' + d.getDate()).slice(-2); return d.getFullYear() + '-' + m + '-' + day; }
        if (ci && co) {
            ci.addEventListener('change', function () {
                var min = addDay(ci.value);
                if (min) { co.min = min; if (co.value && co.value < min) { co.value = min; } }
            });
        }
        var tabs = [].slice.call(document.querySelectorAll('.hl-tab'));
        function chonTab(i) {
            tabs.forEach(function (t, k) {
                var on = (k === i);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.tabIndex = on ? 0 : -1;
                var p = document.getElementById(t.getAttribute('aria-controls'));
                if (p) { p.hidden = !on; }
            });
            var more = document.getElementById('hlMore');      // liên kết "Xem thêm" cùng hàng với tab, đổi theo tab đang chọn
            if (more && tabs[i]) {
                more.href = tabs[i].getAttribute('data-href');
                more.querySelector('span').textContent = 'Xem thêm các chỗ nghỉ (' + tabs[i].textContent.trim() + ')';
            }
        }
        tabs.forEach(function (t, i) {
            t.addEventListener('click', function () { chonTab(i); });
            t.addEventListener('keydown', function (e) {
                var k = (e.key === 'ArrowRight') ? i + 1 : (e.key === 'ArrowLeft') ? i - 1 : -1;
                if (k >= 0 && k < tabs.length) { e.preventDefault(); chonTab(k); tabs[k].focus(); }
            });
        });
        document.querySelectorAll('.hl-wrap').forEach(function (w) {
            var tr = w.querySelector('.hl-track'), bt = w.querySelector('.hl-truoc'), bs = w.querySelector('.hl-sau');
            if (!tr || !bt || !bs) { return; }
            function buoc() { return Math.max(240, tr.clientWidth * 0.8); }
            function capNhat() { bt.disabled = tr.scrollLeft <= 4; bs.disabled = tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 4; }
            bt.addEventListener('click', function () { tr.scrollBy({ left: -buoc() }); });
            bs.addEventListener('click', function () { tr.scrollBy({ left: buoc() }); });
            tr.addEventListener('scroll', capNhat, { passive: true });
            window.addEventListener('resize', capNhat);
            capNhat();
        });
        var sort = document.getElementById('sort');
        if (sort) { sort.addEventListener('change', function () { sort.form.submit(); }); }
        var f = document.getElementById('hfFilter');
        if (f && window.matchMedia('(max-width: 991.98px)').matches) { f.removeAttribute('open'); }
    })();
    </script>
    <script type="application/json" id="hfGoiY"><?= json_encode($goi_y, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script>
    (function () {
        var form = document.getElementById('hfSearch');
        var dest = document.getElementById('destination'), list = document.getElementById('hfSuggest');
        var ci = document.getElementById('checkin'), co = document.getElementById('checkout');
        var ciBtn = document.getElementById('ciShow'), coBtn = document.getElementById('coShow');
        var anchor = document.getElementById('hfRange'), badge = document.getElementById('hfNights');
        var rooms = document.getElementById('rooms');
        if (!form || !dest || !list || !ci || !co || !ciBtn || !coBtn || !anchor || !window.flatpickr) { return; }   // thiếu thư viện: dùng ô ngày gốc
        form.classList.add('hf-js');
        dest.removeAttribute('list');

        // ── Lịch chọn khoảng ngày: bấm ngày nhận phòng rồi bấm ngày trả phòng ──
        var THU = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'], TOI_DA = 30;
        function ymd(d) { var m = ('0' + (d.getMonth() + 1)).slice(-2), n = ('0' + d.getDate()).slice(-2); return d.getFullYear() + '-' + m + '-' + n; }
        function parse(v) { var p = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return p ? new Date(+p[1], +p[2] - 1, +p[3]) : null; }
        function nhan(d) { return THU[d.getDay()] + ', ' + d.getDate() + ' thg ' + (d.getMonth() + 1); }
        function dat(btn, d) { var s = btn.querySelector('span'); btn.classList.toggle('is-empty', !d); s.textContent = d ? nhan(d) : 'Chọn ngày'; }
        function dem(a, b) { return Math.round((b - a) / 86400000); }
        function hienThi(a, b) {
            dat(ciBtn, a); dat(coBtn, b);
            var n = (a && b) ? dem(a, b) : 0;
            badge.textContent = n > 0 ? n + ' đêm' : '';
            badge.classList.toggle('is-on', n > 0);
        }
        var VI = {
            weekdays: { shorthand: ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'], longhand: ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'] },
            months: {
                shorthand: ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'],
                longhand: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12']
            },
            firstDayOfWeek: 1, rangeSeparator: ' đến ', weekAbbreviation: 'Tuần', scrollTitle: 'Cuộn để đổi', toggleTitle: 'Bấm để chuyển', time_24hr: true
        };
        var homNay = new Date(); homNay.setHours(0, 0, 0, 0);
        var a0 = parse(ci.value), b0 = parse(co.value);
        var fp = flatpickr(anchor, {
            mode: 'range', locale: VI, monthSelectorType: 'static', ariaDateFormat: 'j F Y', dateFormat: 'Y-m-d', minDate: 'today',
            showMonths: window.innerWidth >= 768 ? 2 : 1, disableMobile: true, clickOpens: false, positionElement: ciBtn,
            defaultDate: (a0 && b0) ? [a0, b0] : null,
            onDayCreate: function (s, str, inst, el) {      // thứ 7 màu xanh, chủ nhật màu đỏ như ảnh mẫu
                var w = el.dateObj.getDay();
                if (w === 6) { el.classList.add('is-sat'); } else if (w === 0) { el.classList.add('is-sun'); }
            },
            onReady: function (s, str, inst) {
                var note = document.createElement('div'); note.className = 'hf-fp-note';
                note.innerHTML = 'Bấm ngày <b>nhận phòng</b>, rồi bấm ngày <b>trả phòng</b> (tối đa ' + TOI_DA + ' đêm).';
                inst.calendarContainer.appendChild(note);
            },
            onChange: function (sel, str, inst) {
                if (sel.length === 1) { hienThi(sel[0], null); ci.value = ymd(sel[0]); co.value = ''; return; }
                if (sel.length === 2) {
                    var a = sel[0], b = sel[1];
                    if (dem(a, b) < 1) { b = new Date(a.getFullYear(), a.getMonth(), a.getDate() + 1); }     // cùng một ngày: tính 1 đêm
                    if (dem(a, b) > TOI_DA) { b = new Date(a.getFullYear(), a.getMonth(), a.getDate() + TOI_DA); }
                    inst.setDate([a, b], false);
                    ci.value = ymd(a); co.value = ymd(b); hienThi(a, b);
                    inst.close();
                    if (rooms) { setTimeout(function () { rooms.focus(); }, 60); }   // xong ngày thì chuyển sang số phòng / số khách
                }
            }
        });
        if (a0 && b0) { hienThi(a0, b0); }
        function moLich() { fp.open(); }
        ciBtn.addEventListener('click', moLich);
        coBtn.addEventListener('click', moLich);

        // ── Gợi ý địa điểm ──
        var du = []; try { du = JSON.parse(document.getElementById('hfGoiY').textContent) || []; } catch (e) { du = []; }
        function bo(s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase(); }
        function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
        function danhDau(ten, q) {
            if (!q) { return esc(ten); }
            var i = bo(ten).indexOf(q); if (i < 0) { return esc(ten); }
            return esc(ten.slice(0, i)) + '<mark>' + esc(ten.slice(i, i + q.length)) + '</mark>' + esc(ten.slice(i + q.length));
        }
        var dang = [], chon = -1;
        function ve() {
            var q = bo(dest.value.trim()), kv = [], ks = [];
            du.forEach(function (x) {
                var hit = !q || bo(x.ten).indexOf(q) >= 0 || (x.tp && bo(x.tp).indexOf(q) >= 0);
                if (!hit) { return; }
                (x.loai === 'khu_vuc' ? kv : ks).push(x);
            });
            dang = kv.slice(0, 6).concat(ks.slice(0, 5)); chon = -1;
            if (!dang.length) { list.hidden = true; dest.setAttribute('aria-expanded', 'false'); return; }
            var h = '', i = 0;
            if (kv.length) {
                h += '<li class="gy-nhom" role="presentation">Khu vực</li>';
                kv.slice(0, 6).forEach(function (x) { h += '<li role="option" id="gy' + i + '" data-i="' + i + '"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>' + danhDau(x.ten, q) + '<small>' + x.so + ' khách sạn</small></span></li>'; i++; });
            }
            if (ks.length) {
                h += '<li class="gy-nhom" role="presentation">Khách sạn</li>';
                ks.slice(0, 5).forEach(function (x) { h += '<li role="option" id="gy' + i + '" data-i="' + i + '"><i class="bi bi-building" aria-hidden="true"></i><span>' + danhDau(x.ten, q) + '<small>' + esc(x.tp) + '</small></span></li>'; i++; });
            }
            list.innerHTML = h; list.hidden = false; dest.setAttribute('aria-expanded', 'true');
        }
        function dong() { list.hidden = true; dest.setAttribute('aria-expanded', 'false'); dest.removeAttribute('aria-activedescendant'); }
        function sang(i) {
            var ops = list.querySelectorAll('[role=option]'); if (!ops.length) { return; }
            chon = (i + ops.length) % ops.length;
            ops.forEach(function (o, k) { o.classList.toggle('is-on', k === chon); });
            dest.setAttribute('aria-activedescendant', ops[chon].id); ops[chon].scrollIntoView({ block: 'nearest' });
        }
        function chonMuc(i) {
            var x = dang[i]; if (!x) { return; }
            dest.value = x.ten; dong();
            setTimeout(moLich, 40);     // chọn xong địa điểm thì mở lịch ngay để chọn ngày nhận phòng, trả phòng
        }
        dest.addEventListener('input', ve);
        dest.addEventListener('focus', ve);
        dest.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) { ve(); } sang(chon + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); sang(chon - 1); }
            else if (e.key === 'Escape') { dong(); }
            else if (e.key === 'Enter') {
                if (!list.hidden && chon >= 0) { e.preventDefault(); chonMuc(chon); }
                else if (!ci.value || !co.value) { e.preventDefault(); dong(); moLich(); }   // chưa chọn ngày thì sang bước chọn ngày
            }
        });
        list.addEventListener('mousedown', function (e) {
            var o = e.target.closest('[role=option]'); if (!o) { return; }
            e.preventDefault(); chonMuc(+o.getAttribute('data-i'));
        });
        document.addEventListener('click', function (e) { if (!e.target.closest('.hf-dest-wrap')) { dong(); } });
    })();
    </script>
</body>
</html>
