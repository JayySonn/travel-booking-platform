<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhật ký hoạt động - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .nk-json { white-space: pre-wrap; overflow-wrap: anywhere; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: .75rem 1rem; max-height: 260px; overflow: auto; font-size: .82rem; }
    </style>
</head>
<body>
<?php $adm_title = 'Nhật ký hoạt động'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Nhật ký hoạt động</h2><p>Ai đã sửa hoặc xóa gì, vào lúc nào. Nhật ký chỉ được thêm tự động, không thể sửa hay xóa.</p></div>
    </div>

    <?php if ($loi_db): ?><div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Không tải được nhật ký. Vui lòng thử lại sau.</div><?php endif; ?>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="admin_nhat_ky.php">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?php echo adm_nk_e($f_q); ?>" maxlength="100" placeholder="Tìm hành động, người làm, IP..." aria-label="Tìm kiếm nhật ký"></div>
                    <select class="form-select" name="admin" aria-label="Lọc theo người thực hiện">
                        <option value="">Mọi quản trị viên</option>
                        <?php foreach ($ds_admin as $a): ?><option value="<?php echo (int)$a['ma_quan_tri']; ?>" <?php echo $f_admin === (string)$a['ma_quan_tri'] ? 'selected' : ''; ?>><?php echo adm_nk_e($a['ho_ten'] ?: $a['ten_dang_nhap']); ?></option><?php endforeach; ?>
                    </select>
                    <select class="form-select" name="loai" aria-label="Lọc theo đối tượng">
                        <option value="">Mọi đối tượng</option>
                        <?php foreach ($ds_loai as $l): ?><option value="<?php echo adm_nk_e($l); ?>" <?php echo $f_loai === $l ? 'selected' : ''; ?>><?php echo adm_nk_e($l); ?></option><?php endforeach; ?>
                    </select>
                    <input class="form-control" type="date" name="tu" value="<?php echo adm_nk_e($f_tu); ?>" aria-label="Từ ngày" style="max-width:160px">
                    <input class="form-control" type="date" name="den" value="<?php echo adm_nk_e($f_den); ?>" aria-label="Đến ngày" style="max-width:160px">
                    <select class="form-select" name="sx" aria-label="Sắp xếp">
                        <option value="moi" <?php echo $f_sx === 'moi' ? 'selected' : ''; ?>>Mới nhất trước</option>
                        <option value="cu" <?php echo $f_sx === 'cu' ? 'selected' : ''; ?>>Cũ nhất trước</option>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter || $f_sx !== 'moi'): ?><a class="adm-btn adm-btn-ghost" href="admin_nhat_ky.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (!$rows): ?>
            <div class="adm-empty"><i class="bi bi-journal-text"></i><strong><?php echo $has_filter ? 'Không có nhật ký phù hợp' : 'Chưa có hoạt động nào được ghi'; ?></strong>
                <?php echo $has_filter ? 'Thử đổi từ khóa hoặc bỏ bớt bộ lọc.' : 'Các thao tác thêm/sửa/xóa của quản trị sẽ xuất hiện ở đây.'; ?></div>
        <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>IP</th><th class="col-actions">Chi tiết</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $nguoi = $r['ho_ten'] ?: ($r['ten_dang_nhap'] ?: ($r['ma_quan_tri'] ? 'Quản trị #' . $r['ma_quan_tri'] : 'Hệ thống/khách'));
                    $doi_tuong = $r['loai_doi_tuong'] ? $r['loai_doi_tuong'] . ($r['ma_doi_tuong'] ? ' #' . $r['ma_doi_tuong'] : '') : '—';
                    $cu = adm_nk_json($r['du_lieu_cu']); $moi = adm_nk_json($r['du_lieu_moi']);
                ?>
                    <tr>
                        <td class="adm-cell-sub" style="white-space:nowrap;"><?php echo adm_nk_e(date('H:i:s d/m/Y', strtotime((string)$r['ngay_tao']))); ?></td>
                        <td><div class="adm-cell-title"><?php echo adm_nk_e($nguoi); ?></div></td>
                        <td><?php echo adm_badge('info', (string)$r['hanh_dong']); ?></td>
                        <td><?php echo adm_nk_e($doi_tuong); ?></td>
                        <td class="adm-cell-sub"><?php echo adm_nk_e($r['dia_chi_ip']); ?></td>
                        <td class="col-actions">
                            <button type="button" class="adm-icon-btn view js-nk" title="Xem chi tiết" aria-label="Xem chi tiết nhật ký"
                                data-hd="<?php echo adm_nk_e($r['hanh_dong']); ?>" data-nguoi="<?php echo adm_nk_e($nguoi); ?>"
                                data-tg="<?php echo adm_nk_e(date('H:i:s d/m/Y', strtotime((string)$r['ngay_tao']))); ?>" data-dt="<?php echo adm_nk_e($doi_tuong); ?>"
                                data-ip="<?php echo adm_nk_e($r['dia_chi_ip']); ?>" data-ua="<?php echo adm_nk_e($r['trinh_duyet']); ?>"
                                data-cu="<?php echo adm_nk_e($cu); ?>" data-moi="<?php echo adm_nk_e($moi); ?>"><i class="bi bi-eye"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span>Hiển thị <?php echo count($rows); ?> / tổng <?php echo $total; ?> dòng nhật ký</span>
            <?php echo adm_pagination($f_page, $total_pages, $filter_params); ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<div class="modal fade" id="modalNk" tabindex="-1" aria-labelledby="modalNkTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="modalNkTitle">Chi tiết nhật ký</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body">
                <dl class="row small mb-3">
                    <dt class="col-sm-3 text-muted fw-normal">Hành động</dt><dd class="col-sm-9 fw-semibold" id="nk-hd"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Người thực hiện</dt><dd class="col-sm-9" id="nk-nguoi"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Thời gian</dt><dd class="col-sm-9" id="nk-tg"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Đối tượng</dt><dd class="col-sm-9" id="nk-dt"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">IP / Trình duyệt</dt><dd class="col-sm-9" id="nk-ip" style="overflow-wrap:anywhere;"></dd>
                </dl>
                <div class="row g-3">
                    <div class="col-md-6"><div class="small fw-semibold mb-1">Dữ liệu trước</div><div class="nk-json" id="nk-cu"></div></div>
                    <div class="col-md-6"><div class="small fw-semibold mb-1">Dữ liệu sau</div><div class="nk-json" id="nk-moi"></div></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button></div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.js-nk').forEach(function (b) {
    b.addEventListener('click', function () {
        var d = this.dataset;
        document.getElementById('nk-hd').textContent = d.hd;
        document.getElementById('nk-nguoi').textContent = d.nguoi;
        document.getElementById('nk-tg').textContent = d.tg;
        document.getElementById('nk-dt').textContent = d.dt;
        document.getElementById('nk-ip').textContent = d.ip + (d.ua ? ' — ' + d.ua : '');
        document.getElementById('nk-cu').textContent = d.cu || '(không có)';
        document.getElementById('nk-moi').textContent = d.moi || '(không có)';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNk')).show();
    });
});
</script>
</body>
</html>
