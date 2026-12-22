<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch khởi hành - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php $adm_title = 'Lịch khởi hành'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Lịch khởi hành</h2>
            <p>Tour đã có lịch chính thức chỉ nhận đặt đúng các ngày bên dưới. Tour chưa có lịch vẫn cho khách tự chọn ngày.</p>
        </div>
    </div>

    <?php if (isset($errors['_form'])): ?><div class="adm-alert-error"><?= e($errors['_form']) ?></div><?php endif; ?>

    <div class="adm-card mb-4">
        <form method="get" action="admin_lich_khoi_hanh.php" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="adm-label" for="sel-tour">Chọn tour</label>
                <select class="form-select" id="sel-tour" name="tour" onchange="this.form.submit()">
                    <option value="">-- Chọn tour --</option>
                    <?php foreach ($ds_tour as $t): ?><option value="<?= (int)$t['ma_tour'] ?>"<?= $ma_tour === (int)$t['ma_tour'] ? ' selected' : '' ?>><?= e($t['ten_tour']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><noscript><button class="adm-btn adm-btn-primary">Xem</button></noscript></div>
        </form>
    </div>

    <?php if ($tour): ?>
    <div class="row g-4">
        <div class="col-lg-4">
            <form class="adm-card" method="post" action="admin_lich_khoi_hanh.php?tour=<?= $ma_tour ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tao_hang_loat">
                <input type="hidden" name="tour" value="<?= $ma_tour ?>">
                <h3 class="fs-6 fw-bold mb-3"><i class="bi bi-calendar-plus"></i> Tạo nhiều ngày khởi hành</h3>
                <div class="mb-3">
                    <span class="adm-label d-block required">Khởi hành vào các thứ</span>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($THU_NGAN as $n => $nhan): ?>
                            <label class="form-check-label border rounded-pill px-3 py-1" style="cursor:pointer;">
                                <input class="form-check-input me-1" type="checkbox" name="thu[]" value="<?= $n ?>"<?= in_array($n, $old['thu'], true) ? ' checked' : '' ?>><?= $nhan ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['thu'])): ?><div class="adm-field-error"><?= e($errors['thu']) ?></div><?php endif; ?>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="adm-label required" for="tu_ngay">Từ ngày</label>
                        <input type="date" class="form-control<?= isset($errors['tu_ngay']) ? ' is-invalid' : '' ?>" id="tu_ngay" name="tu_ngay" min="<?= date('Y-m-d') ?>" value="<?= e($old['tu_ngay']) ?>" required>
                        <?php if (isset($errors['tu_ngay'])): ?><div class="adm-field-error"><?= e($errors['tu_ngay']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-6">
                        <label class="adm-label required" for="den_ngay">Đến ngày</label>
                        <input type="date" class="form-control<?= isset($errors['den_ngay']) ? ' is-invalid' : '' ?>" id="den_ngay" name="den_ngay" min="<?= date('Y-m-d') ?>" value="<?= e($old['den_ngay']) ?>" required>
                        <?php if (isset($errors['den_ngay'])): ?><div class="adm-field-error"><?= e($errors['den_ngay']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="adm-label required" for="so_cho">Số chỗ mỗi ngày</label>
                    <input type="number" class="form-control<?= isset($errors['so_cho']) ? ' is-invalid' : '' ?>" id="so_cho" name="so_cho" min="1" max="<?= LKH_CHO_TOI_DA ?>" value="<?= e($old['so_cho'] !== '' ? $old['so_cho'] : (string)max(1, (int)$tour['so_cho_toi_da'])) ?>" required>
                    <?php if (isset($errors['so_cho'])): ?><div class="adm-field-error"><?= e($errors['so_cho']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="adm-label" for="gia">Giá riêng cho các ngày này (VNĐ)</label>
                    <input type="text" inputmode="numeric" class="form-control<?= isset($errors['gia']) ? ' is-invalid' : '' ?>" id="gia" name="gia" value="<?= e($old['gia']) ?>" placeholder="Để trống = theo giá tour (<?= number_format((float)$tour['gia'], 0, ',', '.') ?>đ)">
                    <?php if (isset($errors['gia'])): ?><div class="adm-field-error"><?= e($errors['gia']) ?></div><?php endif; ?>
                </div>
                <button type="submit" class="adm-btn adm-btn-primary w-100"><i class="bi bi-check2"></i> Tạo lịch</button>
                <p class="small text-muted mt-2 mb-0">Ngày đã có lịch sẽ được bỏ qua; ngày do khách tự chọn trước đây sẽ được chuyển thành lịch chính thức (giữ nguyên số chỗ đã đặt).</p>
            </form>
        </div>

        <div class="col-lg-8">
            <div class="adm-card p-0">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                    <strong><?= e($tour['ten_tour']) ?></strong>
                    <a class="adm-btn adm-btn-ghost" href="admin_lich_khoi_hanh.php?tour=<?= $ma_tour ?><?= $xem_qua_khu ? '' : '&qua_khu=1' ?>"><?= $xem_qua_khu ? 'Xem ngày sắp tới' : 'Xem ngày đã qua' ?></a>
                </div>
                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead><tr><th>Ngày</th><th class="col-num">Số chỗ</th><th class="col-num">Đã đặt</th><th class="col-num">Còn</th><th>Giá người lớn</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead>
                        <tbody>
                        <?php if (!$lich): ?>
                            <tr><td colspan="7"><div class="adm-empty"><i class="bi bi-calendar-x"></i><strong>Chưa có ngày khởi hành nào</strong>Dùng biểu mẫu bên trái để tạo nhiều ngày cùng lúc.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($lich as $l): $con = max(0, (int)$l['so_cho'] - (int)$l['da_dat']); $dt = strtotime($l['ngay_khoi_hanh']); ?>
                            <tr>
                                <td><span class="adm-cell-title"><?= e(date('d/m/Y', $dt)) ?></span> <span class="adm-cell-sub"><?= e($THU[(int)date('N', $dt)]) ?></span></td>
                                <td class="col-num"><?= (int)$l['so_cho'] ?></td>
                                <td class="col-num"><?= (int)$l['da_dat'] ?></td>
                                <td class="col-num"><?= $con ?></td>
                                <td><?= $l['gia_nguoi_lon'] !== null ? number_format((float)$l['gia_nguoi_lon'], 0, ',', '.') . 'đ' : '<span class="adm-cell-sub">Theo giá tour</span>' ?></td>
                                <td><?= $l['trang_thai'] === 'hoat_dong' ? adm_badge('success', 'Đang mở') : ($l['trang_thai'] === 'da_huy' ? adm_badge('danger', 'Đã hủy') : adm_badge('muted', 'Hoàn thành')) ?></td>
                                <td class="col-actions">
                                    <div class="adm-actions">
                                        <button type="button" class="adm-icon-btn edit js-sua" title="Sửa" aria-label="Sửa ngày <?= e(date('d/m/Y', $dt)) ?>"
                                                data-ma="<?= (int)$l['ma_lich_khoi_hanh'] ?>" data-ngay="<?= e(date('d/m/Y', $dt)) ?>" data-cho="<?= (int)$l['so_cho'] ?>" data-dat="<?= (int)$l['da_dat'] ?>"
                                                data-gia="<?= $l['gia_nguoi_lon'] !== null ? (int)$l['gia_nguoi_lon'] : '' ?>" data-tt="<?= e($l['trang_thai'] === 'da_huy' ? 'da_huy' : 'hoat_dong') ?>"><i class="bi bi-pencil-square"></i></button>
                                        <?php if ((int)$l['da_dat'] === 0): ?>
                                            <form method="post" action="admin_lich_khoi_hanh.php?tour=<?= $ma_tour ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="xoa">
                                                <input type="hidden" name="tour" value="<?= $ma_tour ?>">
                                                <input type="hidden" name="ma_lich" value="<?= (int)$l['ma_lich_khoi_hanh'] ?>">
                                                <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa ngày <?= e(date('d/m/Y', $dt)) ?>" data-adm-confirm="Bạn có chắc chắn muốn xóa ngày khởi hành" data-adm-name="<?= e(date('d/m/Y', $dt)) ?>"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="adm-table-foot"><span><?= count($lich) ?> ngày <?= $xem_qua_khu ? 'đã qua (tối đa 400)' : 'sắp tới' ?></span></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="suaModal" tabindex="-1" aria-labelledby="suaTieuDe" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="admin_lich_khoi_hanh.php?tour=<?= $ma_tour ?>" style="border-radius:16px;" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="sua"><input type="hidden" name="tour" value="<?= $ma_tour ?>"><input type="hidden" name="ma_lich" id="s-ma" value="0">
                <div class="modal-header"><h5 class="modal-title fw-bold" id="suaTieuDe">Sửa ngày khởi hành</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
                <div class="modal-body">
                    <p class="small text-muted" id="s-ghi-chu"></p>
                    <div class="mb-3"><label class="adm-label required" for="s-cho">Số chỗ</label><input type="number" class="form-control" id="s-cho" name="so_cho" min="0" max="<?= LKH_CHO_TOI_DA ?>" required></div>
                    <div class="mb-3"><label class="adm-label" for="s-gia">Giá người lớn riêng (VNĐ)</label><input type="text" inputmode="numeric" class="form-control" id="s-gia" name="gia" placeholder="Để trống = theo giá tour"></div>
                    <div class="mb-1"><label class="adm-label" for="s-tt">Trạng thái</label>
                        <select class="form-select" id="s-tt" name="trang_thai"><option value="hoat_dong">Đang mở</option><option value="da_huy">Hủy ngày này</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button><button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu</button></div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var el = document.getElementById('suaModal'); if (!el) { return; }
    var modal = new bootstrap.Modal(el);
    document.querySelectorAll('.js-sua').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('suaTieuDe').textContent = 'Sửa ngày ' + b.dataset.ngay;
            document.getElementById('s-ma').value = b.dataset.ma;
            document.getElementById('s-cho').value = b.dataset.cho;
            document.getElementById('s-cho').min = b.dataset.dat;
            document.getElementById('s-gia').value = b.dataset.gia;
            document.getElementById('s-tt').value = b.dataset.tt;
            document.getElementById('s-ghi-chu').textContent = 'Đã có ' + b.dataset.dat + ' chỗ được đặt. Số chỗ không được nhỏ hơn số này; chỉ hủy được ngày chưa có khách.';
            modal.show();
        });
    });
    ['gia', 's-gia'].forEach(function (id) {
        var i = document.getElementById(id); if (i) { i.addEventListener('input', function () { i.value = i.value.replace(/[^\d.,\s]/g, ''); }); }
    });
    var tuEl = document.getElementById('tu_ngay'), denEl = document.getElementById('den_ngay');
    function dongBoThu() {
        if (!tuEl || !denEl || !/^\d{4}-\d{2}-\d{2}$/.test(tuEl.value) || !/^\d{4}-\d{2}-\d{2}$/.test(denEl.value)) { return; }
        var p1 = tuEl.value.split('-'), p2 = denEl.value.split('-');
        var d1 = Date.UTC(+p1[0], +p1[1] - 1, +p1[2]), d2 = Date.UTC(+p2[0], +p2[1] - 1, +p2[2]);
        var diff = Math.round((d2 - d1) / 86400000);
       if (diff !== 0) { return; }
        var tap = {};
        for (var i = 0; i <= diff; i++) {
            var g = new Date(d1 + i * 86400000).getUTCDay();
            tap[g === 0 ? 7 : g] = true;
        }
        document.querySelectorAll('input[name="thu[]"]').forEach(function (cb) {
            cb.checked = !!tap[parseInt(cb.value, 10)];
        });
    }
    if (tuEl) { tuEl.addEventListener('change', dongBoThu); }
    if (denEl) { denEl.addEventListener('change', dongBoThu); }
})();
</script>
</body>
</html>