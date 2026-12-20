<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Điểm đến & nhóm tour - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php $adm_title = 'Điểm đến & nhóm tour'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Điểm đến, điểm khởi hành, nhóm tour</h2><p>Dữ liệu này tự cập nhật menu "Tour", bộ lọc tìm kiếm và trang chủ.</p></div>
        <div class="adm-head-actions"><button type="button" class="adm-btn adm-btn-add" id="btnThem"><i class="bi bi-plus-lg"></i> Thêm mới</button></div>
    </div>
    <?php if (isset($errors['_form'])): ?><div class="adm-alert-error"><?= e($errors['_form']) ?></div><?php endif; ?>
    <ul class="nav nav-pills mb-3"><?php foreach ($TABS as $k => $nhan): ?><li class="nav-item"><a class="nav-link<?= $tab === $k ? ' active' : '' ?>" href="admin_danh_muc_tour.php?tab=<?= e($k) ?>"><?= e($nhan) ?></a></li><?php endforeach; ?></ul>

<?php if ($tab === 'diem_den'): ?>
    <div class="adm-card p-0"><div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Điểm đến</th><th>Miền</th><th class="col-num">Số tour</th><th class="col-num">Thứ tự</th><th>Trang chủ</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead><tbody>
        <?php foreach ($dd as $r): ?>
            <tr><td><span class="adm-cell-title"><?= e($r['ten_diem_den']) ?></span></td><td><?= e($r['mien']) ?></td><td class="col-num"><?= (int)$r['n'] ?></td><td class="col-num"><?= (int)$r['thu_tu'] ?></td>
                <td><?= (int)$r['noi_bat'] ? adm_badge('primary', 'Nổi bật') : '<span class="adm-cell-sub">—</span>' ?></td><td><?= (int)$r['trang_thai'] ? adm_badge('success', 'Hiển thị') : adm_badge('muted', 'Ẩn') ?></td>
                <td class="col-actions"><div class="adm-actions"><button type="button" class="adm-icon-btn edit js-sua" aria-label="Sửa" title="Sửa" data-d='<?= e(json_encode(['id' => (int)$r['ma_diem_den'], 'ten' => $r['ten_diem_den'], 'mien' => $r['mien'], 'anh' => $r['anh_dai_dien'], 'mo_ta' => $r['mo_ta'], 'noi_bat' => (int)$r['noi_bat'], 'thu_tu' => (int)$r['thu_tu'], 'tt' => (int)$r['trang_thai']], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil-square"></i></button><?= $nut_xoa('dd_xoa', (int)$r['ma_diem_den'], $r['ten_diem_den'], (int)$r['n']) ?></div></td></tr>
        <?php endforeach; ?></tbody></table></div></div>
    <div class="modal fade" id="mdl" tabindex="-1" aria-labelledby="mdlTieuDe" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="admin_danh_muc_tour.php?tab=diem_den" style="border-radius:16px;" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="dd_luu"><input type="hidden" name="id" id="f-id" value="<?= $o('id', '0') ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="mdlTieuDe">Điểm đến</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-8"><label class="adm-label required" for="f-ten">Tên điểm đến</label><input class="form-control<?= isset($errors['ten']) ? ' is-invalid' : '' ?>" id="f-ten" name="ten" maxlength="100" value="<?= $o('ten') ?>" required><?= $loi('ten') ?></div>
                <div class="col-4"><label class="adm-label required" for="f-mien">Miền</label><select class="form-select" id="f-mien" name="mien"><?php foreach (['Bắc', 'Trung', 'Nam'] as $m): ?><option<?= ($old['mien'] ?? 'Nam') === $m ? ' selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select><?= $loi('mien') ?></div>
                <div class="col-12"><label class="adm-label" for="f-anh">Ảnh đại diện (dán link, tự tải về thư mục image/)</label><input class="form-control<?= isset($errors['anh']) ? ' is-invalid' : '' ?>" id="f-anh" name="anh" maxlength="500" value="<?= $o('anh') ?>"><?= $loi('anh') ?></div>
                <div class="col-12"><label class="adm-label" for="f-mo-ta">Mô tả ngắn</label><input class="form-control" id="f-mo-ta" name="mo_ta" maxlength="500" value="<?= $o('mo_ta') ?>"><?= $loi('mo_ta') ?></div>
                <div class="col-4"><label class="adm-label" for="f-thu-tu">Thứ tự</label><input type="number" class="form-control" id="f-thu-tu" name="thu_tu" min="0" max="999" value="<?= $o('thu_tu', '0') ?>"><?= $loi('thu_tu') ?></div>
                <div class="col-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-nb" name="noi_bat" value="1"<?= (!$old || !empty($old['noi_bat'])) ? ' checked' : '' ?>><label class="form-check-label" for="f-nb">Hiện ở trang chủ</label></div></div>
                <div class="col-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-tt" name="trang_thai" value="1"<?= (!$old || !empty($old['trang_thai'])) ? ' checked' : '' ?>><label class="form-check-label" for="f-tt">Hiển thị</label></div></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button><button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu</button></div></form></div></div>

<?php elseif ($tab === 'diem_khoi_hanh'): ?>
    <div class="adm-card p-0"><div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Điểm khởi hành</th><th>Thành phố</th><th class="col-num">Số tour</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead><tbody>
        <?php foreach ($xp as $r): ?>
            <tr><td><span class="adm-cell-title"><?= e($r['ten_diem']) ?></span></td><td><?= e($r['thanh_pho']) ?></td><td class="col-num"><?= (int)$r['n'] ?></td><td><?= (int)$r['trang_thai'] ? adm_badge('success', 'Đang dùng') : adm_badge('muted', 'Tắt') ?></td>
                <td class="col-actions"><div class="adm-actions"><button type="button" class="adm-icon-btn edit js-sua" aria-label="Sửa" title="Sửa" data-d='<?= e(json_encode(['id' => (int)$r['ma_diem_khoi_hanh'], 'ten' => $r['ten_diem'], 'thanh_pho' => $r['thanh_pho'], 'tt' => (int)$r['trang_thai']], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil-square"></i></button><?= $nut_xoa('xp_xoa', (int)$r['ma_diem_khoi_hanh'], $r['ten_diem'], (int)$r['n']) ?></div></td></tr>
        <?php endforeach; ?></tbody></table></div></div>
    <div class="modal fade" id="mdl" tabindex="-1" aria-labelledby="mdlTieuDe" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="admin_danh_muc_tour.php?tab=diem_khoi_hanh" style="border-radius:16px;" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="xp_luu"><input type="hidden" name="id" id="f-id" value="<?= $o('id', '0') ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="mdlTieuDe">Điểm khởi hành</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-12"><label class="adm-label required" for="f-ten">Tên điểm khởi hành</label><input class="form-control<?= isset($errors['ten']) ? ' is-invalid' : '' ?>" id="f-ten" name="ten" maxlength="100" value="<?= $o('ten') ?>" placeholder="VD: TP. Hồ Chí Minh" required><?= $loi('ten') ?></div>
                <div class="col-12"><label class="adm-label" for="f-tp">Thành phố</label><input class="form-control" id="f-tp" name="thanh_pho" maxlength="100" value="<?= $o('thanh_pho') ?>" placeholder="Để trống = giống tên điểm"><?= $loi('thanh_pho') ?></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-tt" name="trang_thai" value="1"<?= (!$old || !empty($old['trang_thai'])) ? ' checked' : '' ?>><label class="form-check-label" for="f-tt">Đang dùng</label></div></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button><button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu</button></div></form></div></div>

<?php else: ?>
    <div class="adm-card p-0"><div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Nhóm</th><th>Mã ngắn</th><th class="col-num">Tour gắn tay</th><th class="col-num">Thứ tự</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead><tbody>
        <?php foreach ($nhom as $r): ?>
            <tr><td><i class="bi <?= e($r['bieu_tuong']) ?> me-1"></i><span class="adm-cell-title"><?= e($r['ten_nhom']) ?></span><?php if ($r['ma_ngan'] === 'gia-tot'): ?><br><span class="adm-cell-sub">Tự tính theo ngưỡng giá ở Cài đặt hệ thống, tour gắn tay được cộng thêm</span><?php endif; ?></td>
                <td><code><?= e($r['ma_ngan']) ?></code></td><td class="col-num"><?= (int)$r['n'] ?></td><td class="col-num"><?= (int)$r['thu_tu'] ?></td><td><?= (int)$r['trang_thai'] ? adm_badge('success', 'Hiển thị') : adm_badge('muted', 'Ẩn') ?></td>
                <td class="col-actions"><div class="adm-actions">
                    <button type="button" class="adm-icon-btn view js-gan" aria-label="Gắn tour vào nhóm" title="Chọn tour thuộc nhóm" data-id="<?= (int)$r['ma_nhom_tour'] ?>" data-ten="<?= e($r['ten_nhom']) ?>" data-chon="<?= e(json_encode($gan[(int)$r['ma_nhom_tour']] ?? [])) ?>"><i class="bi bi-list-check"></i></button>
                    <button type="button" class="adm-icon-btn edit js-sua" aria-label="Sửa" title="Sửa" data-d='<?= e(json_encode(['id' => (int)$r['ma_nhom_tour'], 'ma_ngan' => $r['ma_ngan'], 'ten' => $r['ten_nhom'], 'bieu_tuong' => $r['bieu_tuong'], 'thu_tu' => (int)$r['thu_tu'], 'tt' => (int)$r['trang_thai']], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil-square"></i></button>
                    <?= $nut_xoa('nhom_xoa', (int)$r['ma_nhom_tour'], $r['ten_nhom'], 0) ?></div></td></tr>
        <?php endforeach; ?></tbody></table></div></div>
    <div class="modal fade" id="mdl" tabindex="-1" aria-labelledby="mdlTieuDe" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="admin_danh_muc_tour.php?tab=nhom" style="border-radius:16px;" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="nhom_luu"><input type="hidden" name="id" id="f-id" value="<?= $o('id', '0') ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="mdlTieuDe">Nhóm tour</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-12"><label class="adm-label required" for="f-ten">Tên nhóm</label><input class="form-control<?= isset($errors['ten']) ? ' is-invalid' : '' ?>" id="f-ten" name="ten" maxlength="100" value="<?= $o('ten') ?>" required><?= $loi('ten') ?></div>
                <div class="col-6"><label class="adm-label required" for="f-ma">Mã ngắn (trên đường dẫn)</label><input class="form-control<?= isset($errors['ma_ngan']) ? ' is-invalid' : '' ?>" id="f-ma" name="ma_ngan" maxlength="40" value="<?= $o('ma_ngan') ?>" placeholder="vd: bao-hieu"><?= $loi('ma_ngan') ?></div>
                <div class="col-6"><label class="adm-label" for="f-bt">Biểu tượng (Bootstrap Icons)</label><input class="form-control<?= isset($errors['bieu_tuong']) ? ' is-invalid' : '' ?>" id="f-bt" name="bieu_tuong" maxlength="60" value="<?= $o('bieu_tuong', 'bi-tag') ?>"><?= $loi('bieu_tuong') ?></div>
                <div class="col-6"><label class="adm-label" for="f-thu-tu">Thứ tự</label><input type="number" class="form-control" id="f-thu-tu" name="thu_tu" min="0" max="999" value="<?= $o('thu_tu', '0') ?>"><?= $loi('thu_tu') ?></div>
                <div class="col-6 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-tt" name="trang_thai" value="1"<?= (!$old || !empty($old['trang_thai'])) ? ' checked' : '' ?>><label class="form-check-label" for="f-tt">Hiển thị</label></div></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button><button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu</button></div></form></div></div>
    <div class="modal fade" id="mdlGan" tabindex="-1" aria-labelledby="ganTieuDe" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="post" action="admin_danh_muc_tour.php?tab=nhom" style="border-radius:16px;"><?= csrf_field() ?><input type="hidden" name="action" value="nhom_gan_tour"><input type="hidden" name="id" id="g-id" value="0">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="ganTieuDe">Tour thuộc nhóm</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body"><?php foreach ($tour_ds as $t): ?><div class="form-check mb-1"><input class="form-check-input js-chon-tour" type="checkbox" name="tour[]" id="t<?= (int)$t['ma_tour'] ?>" value="<?= (int)$t['ma_tour'] ?>"><label class="form-check-label" for="t<?= (int)$t['ma_tour'] ?>"><?= e($t['ten_tour']) ?></label></div><?php endforeach; ?></div>
            <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button><button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu danh sách</button></div></form></div></div>
<?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var tab = <?= json_encode($tab) ?>, g = function (i) { return document.getElementById(i); };
    var el = g('mdl'); if (!el) { return; }
    var m = new bootstrap.Modal(el);
    function reset() { el.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); }); el.querySelectorAll('.adm-field-error').forEach(function (x) { x.remove(); }); }
    function dat(map) { Object.keys(map).forEach(function (k) { var x = g(k); if (!x) { return; } if (x.type === 'checkbox') { x.checked = !!map[k]; } else { x.value = map[k] == null ? '' : map[k]; } }); }
    g('btnThem').addEventListener('click', function () {
        reset(); g('f-id').value = '0';
        if (tab === 'diem_den') { g('mdlTieuDe').textContent = 'Thêm điểm đến'; dat({ 'f-ten': '', 'f-mien': 'Nam', 'f-anh': '', 'f-mo-ta': '', 'f-thu-tu': 0, 'f-nb': 1, 'f-tt': 1 }); }
        else if (tab === 'diem_khoi_hanh') { g('mdlTieuDe').textContent = 'Thêm điểm khởi hành'; dat({ 'f-ten': '', 'f-tp': '', 'f-tt': 1 }); }
        else { g('mdlTieuDe').textContent = 'Thêm nhóm tour'; dat({ 'f-ten': '', 'f-ma': '', 'f-bt': 'bi-tag', 'f-thu-tu': 0, 'f-tt': 1 }); g('f-ma').readOnly = false; }
        m.show();
    });
    document.querySelectorAll('.js-sua').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = JSON.parse(b.getAttribute('data-d')); reset(); g('f-id').value = d.id;
            if (tab === 'diem_den') { g('mdlTieuDe').textContent = 'Sửa điểm đến'; dat({ 'f-ten': d.ten, 'f-mien': d.mien, 'f-anh': d.anh, 'f-mo-ta': d.mo_ta, 'f-thu-tu': d.thu_tu, 'f-nb': d.noi_bat, 'f-tt': d.tt }); }
            else if (tab === 'diem_khoi_hanh') { g('mdlTieuDe').textContent = 'Sửa điểm khởi hành'; dat({ 'f-ten': d.ten, 'f-tp': d.thanh_pho, 'f-tt': d.tt }); }
            else { g('mdlTieuDe').textContent = 'Sửa nhóm tour'; dat({ 'f-ten': d.ten, 'f-ma': d.ma_ngan, 'f-bt': d.bieu_tuong, 'f-thu-tu': d.thu_tu, 'f-tt': d.tt }); g('f-ma').readOnly = true; }
            m.show();
        });
    });
    var gm = g('mdlGan');
    if (gm) {
        var mg = new bootstrap.Modal(gm);
        document.querySelectorAll('.js-gan').forEach(function (b) {
            b.addEventListener('click', function () {
                var chon = JSON.parse(b.getAttribute('data-chon') || '[]').map(String);
                g('g-id').value = b.dataset.id; g('ganTieuDe').textContent = 'Tour thuộc nhóm "' + b.dataset.ten + '"';
                gm.querySelectorAll('.js-chon-tour').forEach(function (c) { c.checked = chon.indexOf(c.value) >= 0; });
                mg.show();
            });
        });
    }
    <?php if ($mo_modal): ?>g('mdlTieuDe').textContent = g('f-id').value !== '0' ? 'Sửa' : 'Thêm mới'; m.show();<?php endif; ?>
})();
</script>
</body>
</html>
