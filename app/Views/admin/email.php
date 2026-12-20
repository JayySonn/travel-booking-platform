<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhật ký email - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>.em-body { white-space: pre-wrap; overflow-wrap: anywhere; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: .8rem 1rem; max-height: 320px; overflow: auto; font-size: .85rem; }</style>
</head>
<body>
<?php $adm_title = 'Nhật ký email'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Nhật ký email</h2><p>Email hệ thống được ghi lại trước khi gửi. Lỗi gửi không ảnh hưởng đơn hàng và có thể gửi lại tại đây.</p></div>
    </div>

    <?php if ($cfg['chi_ghi_log']): ?>
        <div class="adm-alert-error" style="background:#FFFBEB;border-color:#FDE68A;color:#92400E"><i class="bi bi-info-circle me-1"></i> Đang ở <strong>chế độ chỉ ghi nhật ký</strong>: email chưa được gửi thật. Điền SMTP trong <code>.env</code> và đặt <code>MAIL_LOG_ONLY=false</code> để gửi.</div>
    <?php endif; ?>
    <?php if ($loi_db): ?><div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Không tải được nhật ký email.</div><?php endif; ?>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="d-flex flex-wrap gap-2 mb-3 small">
                <?php foreach ($TRANG_THAI as $k => [$tone, $nhan, $icon]): ?>
                    <a href="admin_email.php?tt=<?php echo $k; ?>" class="text-decoration-none"><?php echo adm_badge($tone, $nhan . ': ' . $dem[$k], $icon); ?></a>
                <?php endforeach; ?>
            </div>
            <div class="adm-toolbar">
                <form method="get" action="admin_email.php">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?php echo adm_em_e($f_q); ?>" maxlength="100" placeholder="Tìm người nhận, tiêu đề..." aria-label="Tìm kiếm email"></div>
                    <select class="form-select" name="tt" aria-label="Lọc theo trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <?php foreach ($TRANG_THAI as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $f_tt === $k ? 'selected' : ''; ?>><?php echo adm_em_e($v[1]); ?></option><?php endforeach; ?>
                    </select>
                    <input class="form-control" type="date" name="tu" value="<?php echo adm_em_e($f_tu); ?>" aria-label="Từ ngày" style="max-width:160px">
                    <input class="form-control" type="date" name="den" value="<?php echo adm_em_e($f_den); ?>" aria-label="Đến ngày" style="max-width:160px">
                    <select class="form-select" name="sx" aria-label="Sắp xếp">
                        <option value="moi" <?php echo $f_sx === 'moi' ? 'selected' : ''; ?>>Mới nhất trước</option>
                        <option value="cu" <?php echo $f_sx === 'cu' ? 'selected' : ''; ?>>Cũ nhất trước</option>
                        <option value="loi" <?php echo $f_sx === 'loi' ? 'selected' : ''; ?>>Lỗi/chờ gửi trước</option>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter || $f_sx !== 'moi'): ?><a class="adm-btn adm-btn-ghost" href="admin_email.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (!$rows): ?>
            <div class="adm-empty"><i class="bi bi-envelope"></i><strong><?php echo $has_filter ? 'Không có email phù hợp' : 'Chưa có email nào'; ?></strong>
                <?php echo $has_filter ? 'Thử đổi từ khóa hoặc bỏ bớt bộ lọc.' : 'Email xác nhận đơn, đặt lại mật khẩu... sẽ xuất hiện ở đây.'; ?></div>
        <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>#</th><th>Người nhận</th><th>Tiêu đề</th><th>Trạng thái</th><th>Số lần thử</th><th>Thời gian</th><th class="col-actions">Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    [$tone, $nhan, $icon] = $TRANG_THAI[$r['trang_thai']] ?? ['muted', (string)$r['trang_thai'], ''];
                    $co_the_gui_lai = ($r['trang_thai'] !== 'da_gui');
                ?>
                    <tr>
                        <td class="text-muted">#<?php echo (int)$r['ma_email']; ?></td>
                        <td style="overflow-wrap:anywhere;"><?php echo adm_em_e($r['dia_chi_nhan']); ?></td>
                        <td style="min-width:200px;"><div class="adm-clamp"><?php echo adm_em_e($r['tieu_de']); ?></div><?php if ($r['loi_cuoi']): ?><div class="adm-cell-sub text-danger"><?php echo adm_em_e(mb_substr((string)$r['loi_cuoi'], 0, 120, 'UTF-8')); ?></div><?php endif; ?></td>
                        <td><?php echo adm_badge($tone, $nhan, $icon); ?></td>
                        <td class="col-num"><?php echo (int)$r['so_lan_thu']; ?></td>
                        <td class="adm-cell-sub" style="white-space:nowrap;"><?php echo adm_em_e(date('H:i d/m/Y', strtotime((string)$r['ngay_tao']))); ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <button type="button" class="adm-icon-btn view js-em" title="Xem nội dung" aria-label="Xem nội dung email"
                                    data-den="<?php echo adm_em_e($r['dia_chi_nhan']); ?>" data-td="<?php echo adm_em_e($r['tieu_de']); ?>"
                                    data-nd="<?php echo adm_em_e($r['noi_dung'] !== null && $r['noi_dung'] !== '' ? html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</div>'], "\n", (string)$r['noi_dung'])), ENT_QUOTES, 'UTF-8') : '(Nội dung không được lưu vì chứa liên kết bí mật)'); ?>"
                                    data-loi="<?php echo adm_em_e($r['loi_cuoi']); ?>"><i class="bi bi-eye"></i></button>
                                <?php if ($co_the_gui_lai): ?>
                                <form method="post" action="admin_email.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_em_e($csrf); ?>">
                                    <input type="hidden" name="action" value="gui_lai">
                                    <input type="hidden" name="id" value="<?php echo (int)$r['ma_email']; ?>">
                                    <input type="hidden" name="q" value="<?php echo adm_em_e($f_q); ?>">
                                    <input type="hidden" name="tt" value="<?php echo adm_em_e($f_tt); ?>">
                                    <input type="hidden" name="tu" value="<?php echo adm_em_e($f_tu); ?>">
                                    <input type="hidden" name="den" value="<?php echo adm_em_e($f_den); ?>">
                                    <input type="hidden" name="sx" value="<?php echo adm_em_e($f_sx); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn ok" title="Gửi lại" aria-label="Gửi lại email #<?php echo (int)$r['ma_email']; ?>"
                                            data-adm-confirm="Gửi lại email tới" data-adm-name="<?php echo adm_em_e($r['dia_chi_nhan']); ?>" data-adm-title="Gửi lại email" data-adm-ok="Gửi lại"><i class="bi bi-arrow-repeat"></i></button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span>Hiển thị <?php echo count($rows); ?> / tổng <?php echo $total; ?> email</span>
            <?php echo adm_pagination($f_page, $total_pages, $filter_params); ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<div class="modal fade" id="modalEm" tabindex="-1" aria-labelledby="modalEmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="modalEmTitle">Nội dung email</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body">
                <dl class="row small mb-2"><dt class="col-sm-3 text-muted fw-normal">Người nhận</dt><dd class="col-sm-9" id="em-den" style="overflow-wrap:anywhere;"></dd>
                <dt class="col-sm-3 text-muted fw-normal">Tiêu đề</dt><dd class="col-sm-9 fw-semibold" id="em-td"></dd></dl>
                <div class="em-body" id="em-nd"></div>
                <div class="small text-danger mt-2" id="em-loi"></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button></div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.js-em').forEach(function (b) {
    b.addEventListener('click', function () {
        var d = this.dataset;
        document.getElementById('em-den').textContent = d.den;
        document.getElementById('em-td').textContent = d.td;
        document.getElementById('em-nd').textContent = d.nd;
        document.getElementById('em-loi').textContent = d.loi ? 'Lỗi gần nhất: ' + d.loi : '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEm')).show();
    });
});
</script>
</body>
</html>
