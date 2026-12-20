<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Điều hành tour - Quản trị</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .op-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.25rem; }
        .op-tour { display: flex; align-items: center; gap: .85rem; min-width: 240px; }
        .op-thumb-ph { width: 84px; height: 56px; border-radius: 8px; border: 1px solid var(--adm-border); background: #E2E8F0; color: #94A3B8; display: inline-flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
        .op-detail-row > td { background: #F8FAFC; padding: 1rem !important; }
        .op-detail-row[hidden] { display: none; }
        .op-sub-table { width: 100%; background: #fff; border: 1px solid var(--adm-border); border-radius: 10px; overflow: hidden; border-collapse: separate; border-spacing: 0; font-size: .86rem; }
        .op-sub-table th { background: #F1F5F9; color: #475569; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; padding: .55rem .8rem; white-space: nowrap; }
        .op-sub-table td { padding: .6rem .8rem; border-top: 1px solid #EEF2F7; vertical-align: middle; }
        .op-toggle .bi-chevron-down { transition: transform .15s ease; }
        .op-toggle[aria-expanded="true"] .bi-chevron-down { transform: rotate(180deg); }
        @media (max-width: 767.98px) { .op-stats { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php $adm_title = 'Điều hành tour'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Điều hành đoàn theo tour</h2>
            <p>Gom đơn theo tour và ngày khởi hành (không tính đơn đã hủy) để chuẩn bị đoàn.</p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="admin_bookings.php"><i class="bi bi-cart-check"></i> Tất cả đơn đặt tour</a>
        </div>
    </div>

    <?php if ($load_error !== ''): ?>
        <div class="adm-alert-error" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> <?= op_e($load_error) ?></div>
    <?php endif; ?>

    <div class="op-stats">
        <div class="adm-stat"><span class="adm-stat-icon"><i class="bi bi-bus-front"></i></span><div><div class="adm-stat-value"><?= number_format($total_groups) ?></div><div class="adm-stat-label">Đoàn (tour &times; ngày đi)</div></div></div>
        <div class="adm-stat"><span class="adm-stat-icon" style="background:#FEF3C7;color:#92400E"><i class="bi bi-receipt"></i></span><div><div class="adm-stat-value"><?= number_format($total_orders) ?></div><div class="adm-stat-label">Đơn đặt</div></div></div>
        <div class="adm-stat"><span class="adm-stat-icon" style="background:#DCFCE7;color:#166534"><i class="bi bi-people"></i></span><div><div class="adm-stat-value"><?= number_format($total_guests) ?></div><div class="adm-stat-label">Tổng số khách</div></div></div>
    </div>

    <div class="adm-card p-0">
        <div class="p-3 pb-0">
            <div class="adm-toolbar">
                <form method="get" action="admin_tour_operations.php">
                    <div class="adm-search">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" name="q" value="<?= op_e($q) ?>" placeholder="Tên tour hoặc nơi khởi hành..." aria-label="Tìm tour">
                    </div>
                    <select class="form-select" name="scope" aria-label="Phạm vi ngày khởi hành">
                        <?php foreach ($SCOPES as $k => $label): ?>
                            <option value="<?= op_e($k) ?>" <?= $scope === $k ? 'selected' : '' ?>><?= op_e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select class="form-select" name="status" aria-label="Trạng thái đơn">
                        <option value="">Đơn chờ xác nhận + đã duyệt</option>
                        <option value="Chờ xác nhận" <?= $status_val === 'Chờ xác nhận' ? 'selected' : '' ?>>Chỉ chờ xác nhận</option>
                        <option value="Đã duyệt" <?= $status_val === 'Đã duyệt' ? 'selected' : '' ?>>Chỉ đã duyệt</option>
                    </select>
                    <input type="date" class="form-control" name="date_from" value="<?= op_e($date_from) ?>" aria-label="Khởi hành từ ngày" title="Khởi hành từ ngày">
                    <input type="date" class="form-control" name="date_to" value="<?= op_e($date_to) ?>" aria-label="Khởi hành đến ngày" title="Khởi hành đến ngày">
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter): ?><a class="adm-btn adm-btn-ghost" href="admin_tour_operations.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Tour</th>
                        <th>Ngày khởi hành</th>
                        <th class="col-num">Số đơn</th>
                        <th class="col-num">Số khách</th>
                        <th>Tình trạng đơn</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($groups): foreach ($groups as $i => $g):
                    $rid = 'opd' . $i;
                    $img = trim((string)($g['anh_dai_dien'] ?? ''));
                ?>
                    <tr>
                        <td>
                            <div class="op-tour">
                                <?php if ($img !== ''): ?>
                                    <img class="adm-thumb" src="<?= op_e($img) ?>" alt="" loading="lazy" onerror="this.outerHTML='<span class=&quot;op-thumb-ph&quot;><i class=&quot;bi bi-image&quot;></i></span>'">
                                <?php else: ?>
                                    <span class="op-thumb-ph"><i class="bi bi-image"></i></span>
                                <?php endif; ?>
                                <div>
                                    <div class="adm-cell-title adm-clamp"><?= op_e($g['ten_tour']) ?></div>
                                    <?php if (!empty($g['noi_khoi_hanh'])): ?><div class="adm-cell-sub"><i class="bi bi-geo-alt"></i> <?= op_e($g['noi_khoi_hanh']) ?></div><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><strong><?= op_e(op_date($g['ngay_khoi_hanh'])) ?></strong></td>
                        <td class="col-num"><?= (int)$g['Orders'] ?></td>
                        <td class="col-num"><strong><?= (int)$g['Guests'] ?></strong></td>
                        <td>
                            <?php if ((int)$g['PendingOrders'] > 0): ?><?= adm_badge('warning', (int)$g['PendingOrders'] . ' chờ xác nhận', 'bi-hourglass-split') ?><?php endif; ?>
                            <?php if ((int)$g['ApprovedOrders'] > 0): ?><?= adm_badge('success', (int)$g['ApprovedOrders'] . ' đã duyệt', 'bi-check-circle-fill') ?><?php endif; ?>
                        </td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <a class="adm-icon-btn more" href="admin_bookings.php?tour=<?= (int)$g['ma_tour'] ?>&amp;departure=<?= op_e($g['ngay_khoi_hanh']) ?>" title="Mở danh sách đơn của đoàn này" aria-label="Mở danh sách đơn của đoàn này"><i class="bi bi-box-arrow-up-right"></i></a>
                                <button type="button" class="adm-icon-btn view op-toggle" title="Xem danh sách khách" aria-label="Xem danh sách khách của đoàn" aria-expanded="false" aria-controls="<?= $rid ?>" data-target="<?= $rid ?>"><i class="bi bi-chevron-down"></i></button>
                            </div>
                        </td>
                    </tr>
                    <tr class="op-detail-row" id="<?= $rid ?>" hidden>
                        <td colspan="6">
                            <div class="table-responsive">
                                <table class="op-sub-table">
                                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Điện thoại</th><th>Số khách</th><th>Thanh toán</th><th>Trạng thái</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($details[$i] ?? [] as $d): ?>
                                        <tr>
                                            <td><a href="admin_bookings.php?id=<?= (int)$d['ma_don'] ?>" class="fw-bold text-decoration-none">#<?= (int)$d['ma_don'] ?></a></td>
                                            <td><?= op_e($d['ten_khach_hang'] ?? '') ?></td>
                                            <td><?= op_e($d['so_dien_thoai'] ?? '') ?></td>
                                            <td><strong><?= (int)$d['so_nguoi'] ?></strong></td>
                                            <td><?= op_e($d['phuong_thuc_thanh_toan'] ?? '') ?> &middot; <?= adm_badge(($d['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán' ? 'success' : 'muted', (string)($d['trang_thai_thanh_toan'] ?? 'Chưa thanh toán')) ?></td>
                                            <td><?= adm_badge(($d['trang_thai'] ?? '') === 'Đã duyệt' ? 'success' : 'warning', (string)$d['trang_thai'], ($d['trang_thai'] ?? '') === 'Đã duyệt' ? 'bi-check-circle-fill' : 'bi-hourglass-split') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6">
                        <div class="adm-empty">
                            <i class="bi bi-bus-front"></i>
                            <strong><?= $has_filter ? 'Không có đoàn nào khớp bộ lọc' : 'Chưa có đoàn nào sắp khởi hành' ?></strong>
                            <?= $has_filter ? 'Thử đổi bộ lọc hoặc bấm "Xóa lọc".' : 'Khi có đơn đặt tour còn hiệu lực với ngày đi sắp tới, đoàn sẽ hiện ở đây.' ?>
                        </div>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="adm-table-foot">
            <span>
                <?php if ($total_groups > 0): ?>
                    Hiển thị <?= $offset + 1 ?>–<?= $offset + count($groups) ?> / tổng <?= $total_groups ?> đoàn
                <?php else: ?>
                    Tổng 0 đoàn
                <?php endif; ?>
            </span>
            <?= adm_pagination($page, $total_pages, $filter_params) ?>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.op-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var row = document.getElementById(btn.getAttribute('data-target'));
        if (!row) { return; }
        var open = row.hasAttribute('hidden');
        if (open) { row.removeAttribute('hidden'); } else { row.setAttribute('hidden', ''); }
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});
</script>
</body>
</html>
