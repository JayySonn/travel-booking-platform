<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tieu_de) ?> - MIỀN TÂY Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="trang-ds">
<?php include VIEW_PATH . '/layouts/navbar.php'; ?>

<section class="ds-hero"<?php $anh_bn = banner_tour_url($conn, $f); if ($anh_bn !== ''): ?> style="--ds-anh:url('<?= e(banner_css_url($anh_bn)) ?>')"<?php endif; ?>>
    <div class="container">
        <nav aria-label="Đường dẫn"><ol class="ds-crumb"><li><a href="index.php">Trang chủ</a></li><li aria-current="page">Tour trong nước</li></ol></nav>
        <h1><?= e($tieu_de) ?></h1>
        <?= tim_kiem_form($conn, $_GET) ?>
    </div>
</section>

<div class="container ds-bo-cuc">
    <button class="ds-nut-loc d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#boLocBox" aria-expanded="false" aria-controls="boLocBox"><i class="bi bi-funnel" aria-hidden="true"></i> Bộ lọc</button>
    <div class="row g-4">
        <aside class="col-lg-3" aria-label="Bộ lọc tour">
            <div class="collapse d-lg-block" id="boLocBox">
                <form id="bo-loc" class="ds-loc" method="get" action="list_tours.php">
                    <?php foreach (['q' => $f['q'], 'diem_den' => $f['diem_den'] ?: '', 'thang' => $f['thang'], 'mien' => $f['mien'], 'nhom' => $f['nhom'], 'loai' => $f['loai'], 'khuyen_mai' => $f['khuyen_mai'] ?: ''] as $k => $v): if ($v !== '' && $v !== null): ?>
                        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endif; endforeach; ?>

                    <fieldset class="ds-nhom">
                        <legend>Khoảng giá (VNĐ)</legend>
                        <div class="ds-gia">
                            <input type="text" inputmode="numeric" name="gia_tu" value="<?= $f['gia_tu'] ?: '' ?>" placeholder="Từ" aria-label="Giá từ" maxlength="11" autocomplete="off">
                            <span aria-hidden="true">–</span>
                            <input type="text" inputmode="numeric" name="gia_den" value="<?= $f['gia_den'] ?: '' ?>" placeholder="Đến" aria-label="Giá đến" maxlength="11" autocomplete="off">
                        </div>
                        <div class="ds-gia-nhanh">
                            <?php foreach (tim_kiem_muc_gia() as $val => $nhan): [$a, $b] = tim_kiem_tach_gia($val); ?>
                                <button type="button" class="ds-chip-gia<?= ($f['gia_tu'] === $a && $f['gia_den'] === $b) ? ' is-on' : '' ?>" data-tu="<?= $a ?>" data-den="<?= $b ?>"><?= e($nhan) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset class="ds-nhom">
                        <legend>Số ngày</legend>
                        <?php /* Chọn MỘT khoảng ngày (radio); "Tất cả" = không lọc. Tên ngay[] giữ nguyên để URL cũ vẫn dùng được. */ ?>
                        <label class="form-check"><input class="form-check-input" type="radio" name="ngay[]" value=""<?= !$f['ngay'] ? ' checked' : '' ?>><span class="form-check-label">Tất cả</span></label>
                        <?php foreach ($tc['ngay'] as $k => $nhan): ?>
                            <label class="form-check"><input class="form-check-input" type="radio" name="ngay[]" value="<?= e($k) ?>"<?= in_array((string)$k, $f['ngay'], true) ? ' checked' : '' ?>><span class="form-check-label"><?= e($nhan) ?></span></label>
                        <?php endforeach; ?>
                    </fieldset>

                    <fieldset class="ds-nhom">
                        <legend><label for="loc-xp">Điểm khởi hành</label></legend>
                        <select class="form-select" id="loc-xp" name="xp">
                            <option value="">Tất cả</option>
                            <?php foreach ($ds_xp as $r): ?><option value="<?= (int)$r['ma_diem_khoi_hanh'] ?>"<?= $f['xp'] === (int)$r['ma_diem_khoi_hanh'] ? ' selected' : '' ?>><?= e($r['ten_diem']) ?></option><?php endforeach; ?>
                        </select>
                    </fieldset>

                    <fieldset class="ds-nhom">
                        <legend>Đánh giá</legend>
                        <?php foreach ($tc['dg'] as $k => $nhan): ?>
                            <label class="form-check"><input class="form-check-input" type="radio" name="dg" value="<?= e($k) ?>"<?= (string)$f['dg'] === (string)$k ? ' checked' : '' ?>><span class="form-check-label"><?php if ((int)$k > 0): ?><i class="bi bi-star-fill text-warning" aria-hidden="true"></i> <?php endif; ?><?= e($nhan) ?></span></label>
                        <?php endforeach; ?>
                    </fieldset>

                    <noscript><button type="submit" class="ts-nut w-100">Áp dụng bộ lọc</button></noscript>
                    <a class="ds-xoa-loc" href="list_tours.php">Xóa tất cả bộ lọc</a>
                </form>
            </div>
        </aside>

        <section class="col-lg-9" aria-label="Kết quả">
            <div class="ds-thanh">
                <label for="ds-sort">Sắp xếp theo</label>
                <select id="ds-sort" name="sort" form="bo-loc" class="form-select">
                    <?php foreach ($tc['sort'] as $k => $nhan): ?><option value="<?= e($k) ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= e($nhan) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div id="ket-qua" aria-live="polite" aria-busy="false"><?= tour_loc_html($conn, $f, $kq) ?></div>
        </section>
    </div>
</div>

<template id="tpl-skeleton"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4"><?= tour_skeleton(6) ?></div></template>

<?php include VIEW_PATH . '/layouts/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* Lọc AJAX: đổi bộ lọc => hiện khung chờ => thay vùng kết quả, cập nhật URL; lỗi mạng thì gửi form bình thường. */
(function () {
    var form = document.getElementById('bo-loc'), box = document.getElementById('ket-qua'), skel = document.getElementById('tpl-skeleton');
    if (!form || !box || !window.fetch || !window.URLSearchParams) { return; }
    var timer = null, ctl = null;

    function chuoi() {
        var p = new URLSearchParams();
        new FormData(form).forEach(function (v, k) { if (v !== '') { p.append(k, v); } });
        return p.toString();
    }
    function tai(query, cuon) {
        if (ctl && ctl.abort) { ctl.abort(); }
        ctl = window.AbortController ? new AbortController() : null;
        box.setAttribute('aria-busy', 'true');
        box.innerHTML = '';
        box.appendChild(skel.content.cloneNode(true));
        fetch('ajax_filter_tours.php?' + query, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined, headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.ok) { throw new Error(j.loi || 'loi'); }
                box.innerHTML = j.html;    // HTML do chính máy chủ dựng, dữ liệu đã được escape
                box.setAttribute('aria-busy', 'false');
                history.replaceState(null, '', 'list_tours.php' + (j.qs ? '?' + j.qs : ''));
                if (cuon) { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            })
            .catch(function (e) {
                if (e && e.name === 'AbortError') { return; }
                location.href = 'list_tours.php?' + query;   // dự phòng: tải trang đầy đủ
            });
    }
    function lap(tre) { clearTimeout(timer); timer = setTimeout(function () { tai(chuoi(), false); }, tre); }

    form.addEventListener('change', function () { lap(150); });
    var sort = document.getElementById('ds-sort');
    if (sort) { sort.addEventListener('change', function () { lap(0); }); }
    form.addEventListener('submit', function (e) { e.preventDefault(); lap(0); });
    ['gia_tu', 'gia_den'].forEach(function (n) {
        var el = form.elements[n];
        if (el) {
            el.addEventListener('input', function () { el.value = el.value.replace(/[^\d]/g, ''); });   // chỉ nhận chữ số
            el.addEventListener('keyup', function () { lap(600); });
        }
    });
    Array.prototype.forEach.call(form.querySelectorAll('.ds-chip-gia'), function (b) {
        b.addEventListener('click', function () {
            var on = b.classList.contains('is-on');
            form.elements.gia_tu.value = on ? '' : (b.dataset.tu !== '0' ? b.dataset.tu : '');
            form.elements.gia_den.value = on ? '' : (b.dataset.den !== '0' ? b.dataset.den : '');
            Array.prototype.forEach.call(form.querySelectorAll('.ds-chip-gia'), function (x) { x.classList.remove('is-on'); });
            if (!on) { b.classList.add('is-on'); }
            lap(0);
        });
    });
    box.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('.pagination a.page-link') : null;
        if (!a || a.getAttribute('href') === '#') { return; }
        e.preventDefault();
        tai(a.search.replace(/^\?/, ''), true);
    });
})();
</script>
</body>
</html>
