<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($adm_title) ?> - Quản trị Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .adm-notice { display: flex; gap: .7rem; align-items: flex-start; background: #FFFBEB; border: 1px solid #FDE68A; color: #78350F; border-radius: 12px; padding: .8rem 1rem; margin-bottom: 1.1rem; font-size: .88rem; line-height: 1.5; }
        .adm-notice i { font-size: 1.15rem; margin-top: .1rem; }
        .adm-stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .adm-stat-link { text-decoration: none; color: inherit; transition: box-shadow .15s ease, border-color .15s ease; }
        .adm-stat-link:hover { border-color: #93C5FD; box-shadow: 0 4px 14px rgba(15,23,42,.08); }
        .adm-stat-link.is-on { border-color: var(--blue, #00558F); box-shadow: 0 0 0 2px rgba(0,85,143,.15); }
        .adm-datefilter { display: inline-flex; align-items: center; gap: .4rem; font-size: .84rem; color: var(--adm-muted); }
        .adm-toolbar .adm-datefilter .form-control { min-width: 140px; }
        .bk-info dt { color: var(--adm-muted); font-weight: 600; font-size: .76rem; text-transform: uppercase; letter-spacing: .04em; }
        .bk-info dd { margin-bottom: .85rem; overflow-wrap: anywhere; }
        .bk-sec { font-size: .95rem; font-weight: 700; margin: 0 0 .8rem; color: #0F172A; }
        .bk-divider { margin-top: 1.1rem; }
        .bk-actions { display: flex; flex-wrap: wrap; gap: .6rem; }
        .bk-actions form { margin: 0; }
        .adm-btn.adm-btn-outline-danger { background: #fff; color: #B91C1C; border-color: #FECACA; }
        .adm-btn.adm-btn-outline-danger:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
        .fr-route { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; font-weight: 700; }
        .fr-route .code { background: #E0F2FE; color: #075985; border-radius: 8px; padding: .15rem .55rem; font-size: .9rem; }
    </style>
</head>
<body>
<?php include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">

<div class="adm-notice" role="note">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div><strong>Hệ thống không phát hành vé.</strong> Khách đặt vé theo bảng giá hoặc gửi yêu cầu báo giá; nhân viên tự xác nhận chỗ và xuất vé qua hãng/đại lý. Chỉ chuyển sang “Đã xuất vé” khi vé đã phát hành thật và đã thu tiền. Đơn VNPay tự ghi nhận thanh toán; đơn tiền mặt/chuyển khoản chỉ ghi nhận khi nhân viên bấm “Xác nhận đã thu tiền”.</div>
</div>

<?php if (!$detail): ?>
    <nav class="mb-3 d-flex gap-2 flex-wrap" aria-label="Chuyển mục">
        <a class="adm-btn <?= $tab === 'yeu_cau' ? 'adm-btn-primary' : 'adm-btn-ghost' ?>" href="<?= h($SELF) ?>"><i class="bi bi-inbox"></i> Yêu cầu của khách</a>
        <a class="adm-btn <?= $tab === 'chang_bay' ? 'adm-btn-primary' : 'adm-btn-ghost' ?>" href="<?= h($SELF) ?>?tab=chang_bay"><i class="bi bi-signpost-split"></i> Chặng bay nổi bật</a>
        <a class="adm-btn <?= $tab === 'bang_gia' ? 'adm-btn-primary' : 'adm-btn-ghost' ?>" href="<?= h($SELF) ?>?tab=bang_gia"><i class="bi bi-cash-coin"></i> Bảng giá vé</a>
    </nav>
<?php endif; ?>

<?php if ($tab === 'bang_gia'):
    $f = $fare_old ?: ($fare_edit ? [
        'san_bay_di' => $fare_edit['san_bay_di'], 'san_bay_den' => $fare_edit['san_bay_den'], 'hang_ghe' => $fare_edit['hang_ghe'],
        'gia_nguoi_lon' => (string)(int)$fare_edit['gia_nguoi_lon'], 'phan_tram_tre_em' => (string)$fare_edit['phan_tram_tre_em'],
        'phan_tram_em_be' => (string)$fare_edit['phan_tram_em_be'], 'trang_thai' => $fare_edit['trang_thai'] === 'Active' ? '1' : '0',
    ] : ['san_bay_di' => '', 'san_bay_den' => '', 'hang_ghe' => 'ECONOMY', 'gia_nguoi_lon' => '', 'phan_tram_tre_em' => '75', 'phan_tram_em_be' => '10', 'trang_thai' => '1']);
    $dang_sua = (bool)$fare_edit;
    $mo_form = $dang_sua || $fare_old || isset($_GET['add']); ?>
    <div class="adm-page-head">
        <div>
            <h2>Bảng giá vé máy bay</h2>
            <p>Mỗi dòng là <strong>giá 1 chiều cho 1 người lớn</strong> của một chặng và hạng ghế, áp dụng cho mọi ngày bay. Chặng nào có giá thì khách đặt vé và thanh toán trực tuyến; chặng chưa có giá chỉ gửi được yêu cầu báo giá. Khứ hồi tính 2 chặng. <strong>Giá do nhân viên tự nhập</strong> sau khi tra với hãng/đại lý; vé chỉ được xuất sau khi nhân viên xác nhận chỗ với hãng.</p>
        </div>
        <?php if (!$mo_form): ?><div class="adm-head-actions"><a class="adm-btn adm-btn-add" href="<?= h($SELF) ?>?tab=bang_gia&amp;add=1"><i class="bi bi-plus-lg"></i> Thêm giá</a></div><?php endif; ?>
    </div>

    <?php if ($mo_form): ?>
    <div class="adm-card adm-form-card mb-3">
        <h3 class="bk-sec"><?= $dang_sua ? 'Sửa giá #' . (int)$fare_edit['ma_gia'] : 'Thêm giá vé' ?></h3>
        <?php if (!empty($fare_old['loi'])): ?><div class="adm-alert-error" role="alert"><?php foreach ($fare_old['loi'] as $l): ?><div><?= h($l) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="<?= h($SELF) ?>?tab=bang_gia" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="do" value="fare_save">
            <input type="hidden" name="fid" value="<?= $dang_sua ? (int)$fare_edit['ma_gia'] : 0 ?>">
            <div class="adm-form-grid">
                <div class="col-4"><label class="adm-label required" for="bg-di">Sân bay đi</label>
                    <select class="form-select" id="bg-di" name="san_bay_di" required>
                        <option value="">Chọn sân bay</option>
                        <?php foreach ($airports_ad as $a): ?><option value="<?= h($a['ma_san_bay']) ?>" <?= $f['san_bay_di'] === $a['ma_san_bay'] ? 'selected' : '' ?>><?= h($a['thanh_pho']) ?> (<?= h($a['ma_san_bay']) ?>)</option><?php endforeach; ?>
                    </select></div>
                <div class="col-4"><label class="adm-label required" for="bg-den">Sân bay đến</label>
                    <select class="form-select" id="bg-den" name="san_bay_den" required>
                        <option value="">Chọn sân bay</option>
                        <?php foreach ($airports_ad as $a): ?><option value="<?= h($a['ma_san_bay']) ?>" <?= $f['san_bay_den'] === $a['ma_san_bay'] ? 'selected' : '' ?>><?= h($a['thanh_pho']) ?> (<?= h($a['ma_san_bay']) ?>)</option><?php endforeach; ?>
                    </select></div>
                <div class="col-4"><label class="adm-label required" for="bg-hang">Hạng ghế</label>
                    <select class="form-select" id="bg-hang" name="hang_ghe">
                        <?php foreach ($FR_SEAT as $k => $lbl): ?><option value="<?= h($k) ?>" <?= $f['hang_ghe'] === $k ? 'selected' : '' ?>><?= h($lbl) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-4"><label class="adm-label required" for="bg-gia">Giá người lớn, 1 chiều (VNĐ)</label>
                    <input class="form-control" type="text" inputmode="numeric" id="bg-gia" name="gia_nguoi_lon" maxlength="16" value="<?= h($f['gia_nguoi_lon']) ?>" placeholder="Ví dụ: 1290000" required></div>
                <div class="col-3"><label class="adm-label required" for="bg-te">Giá trẻ em (% giá người lớn)</label>
                    <input class="form-control" type="text" inputmode="numeric" id="bg-te" name="phan_tram_tre_em" maxlength="3" value="<?= h($f['phan_tram_tre_em']) ?>"></div>
                <div class="col-3"><label class="adm-label required" for="bg-eb">Giá em bé (% giá người lớn)</label>
                    <input class="form-control" type="text" inputmode="numeric" id="bg-eb" name="phan_tram_em_be" maxlength="3" value="<?= h($f['phan_tram_em_be']) ?>"></div>
                <div class="col-2"><label class="adm-label" for="bg-hien">Áp dụng</label>
                    <select class="form-select" id="bg-hien" name="trang_thai"><option value="1" <?= $f['trang_thai'] === '1' ? 'selected' : '' ?>>Bật</option><option value="0" <?= $f['trang_thai'] !== '1' ? 'selected' : '' ?>>Tắt</option></select></div>
                <div class="col-12">
                    <label class="d-inline-flex align-items-center gap-2"><input type="checkbox" name="nguoc" value="1"> Áp dụng cùng mức giá cho chiều ngược lại</label>
                    <div class="adm-help">Trẻ em 2–11 tuổi và em bé dưới 2 tuổi tính theo phần trăm giá người lớn. Hãng bay mỗi nơi quy định khác nhau, hãy nhập đúng với hãng/đại lý bạn bán.</div></div>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>?tab=bang_gia">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu giá</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="adm-card p-0">
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Chặng bay</th><th>Hạng ghế</th><th class="col-num">Người lớn</th><th>Trẻ em</th><th>Em bé</th><th>Trạng thái</th><th>Cập nhật</th><th class="col-actions">Thao tác</th></tr></thead>
                <tbody>
                <?php if (!$fares): ?>
                    <tr><td colspan="8"><div class="adm-empty"><i class="bi bi-cash-coin"></i><strong>Chưa có giá vé nào</strong>Khi chưa có giá, mọi hành trình chỉ gửi được yêu cầu báo giá. Bấm “Thêm giá” và nhập giá thật để khách đặt vé và thanh toán trực tuyến.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($fares as $r): $bat = ($r['trang_thai'] === 'Active'); ?>
                    <tr>
                        <td><div class="adm-cell-title"><?= h($r['san_bay_di']) ?> → <?= h($r['san_bay_den']) ?></div><div class="adm-cell-sub"><?= h(($r['tp_di'] ?? '—') . ' → ' . ($r['tp_den'] ?? '—')) ?></div></td>
                        <td><?= h($FR_SEAT[$r['hang_ghe']] ?? $r['hang_ghe']) ?></td>
                        <td class="col-num fw-bold"><?= h(money($r['gia_nguoi_lon'])) ?></td>
                        <td><?= (int)$r['phan_tram_tre_em'] ?>% · <?= h(money($r['gia_nguoi_lon'] * $r['phan_tram_tre_em'] / 100)) ?></td>
                        <td><?= (int)$r['phan_tram_em_be'] ?>% · <?= h(money($r['gia_nguoi_lon'] * $r['phan_tram_em_be'] / 100)) ?></td>
                        <td><?= $bat ? adm_badge('success', 'Đang bán', 'bi-check-circle') : adm_badge('muted', 'Đang tắt', 'bi-pause-circle') ?></td>
                        <td><?= h(dmyhi($r['ngay_cap_nhat'])) ?></td>
                        <td class="col-actions"><div class="adm-actions">
                            <a class="adm-icon-btn edit" title="Sửa" aria-label="Sửa giá <?= h($r['san_bay_di'] . ' - ' . $r['san_bay_den']) ?>" href="<?= h($SELF) ?>?tab=bang_gia&amp;edit=<?= (int)$r['ma_gia'] ?>"><i class="bi bi-pencil-square"></i></a>
                            <form method="post" action="<?= h($SELF) ?>?tab=bang_gia">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="fare_toggle"><input type="hidden" name="fid" value="<?= (int)$r['ma_gia'] ?>">
                                <button type="submit" class="adm-icon-btn <?= $bat ? 'more' : 'ok' ?>" title="<?= $bat ? 'Tắt (khách chỉ gửi yêu cầu báo giá)' : 'Bật bán' ?>" aria-label="<?= $bat ? 'Tắt giá' : 'Bật giá' ?>"><i class="bi <?= $bat ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i></button>
                            </form>
                            <form method="post" action="<?= h($SELF) ?>?tab=bang_gia">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="fare_delete"><input type="hidden" name="fid" value="<?= (int)$r['ma_gia'] ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa giá" data-adm-confirm="Xóa vĩnh viễn dòng giá" data-adm-name="<?= h($r['san_bay_di'] . ' → ' . $r['san_bay_den'] . ' (' . ($FR_SEAT[$r['hang_ghe']] ?? '') . ')') ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot"><span>Tổng <?= count($fares) ?> dòng giá</span></div>
    </div>

<?php elseif ($tab === 'chang_bay'):
    $f = $route_old ?: ($route_edit ? [
        'san_bay_di' => $route_edit['san_bay_di'], 'san_bay_den' => $route_edit['san_bay_den'], 'ngay_di' => $route_edit['ngay_di'],
        'gia_tu' => (string)(int)$route_edit['gia_tu'], 'nhan' => (string)$route_edit['nhan'], 'anh' => (string)$route_edit['anh'],
        'thu_tu' => (string)$route_edit['thu_tu'], 'trang_thai' => $route_edit['trang_thai'] === 'Active' ? '1' : '0',
    ] : ['san_bay_di' => '', 'san_bay_den' => '', 'ngay_di' => '', 'gia_tu' => '', 'nhan' => '', 'anh' => '', 'thu_tu' => '0', 'trang_thai' => '1']);
    $dang_sua = (bool)$route_edit;
    $mo_form = $dang_sua || $route_old || isset($_GET['add']);
    $hom_nay = date('Y-m-d'); ?>
    <div class="adm-page-head">
        <div>
            <h2>Chặng bay nổi bật</h2>
            <p>Hiện ở trang Vé máy bay cho khách xem nhanh. <strong>Giá do nhân viên tự nhập</strong> sau khi tra với hãng/đại lý, chỉ để tham khảo, không phải giá thời gian thực. Chặng đã quá ngày đi hoặc đang ẩn sẽ không hiện cho khách.</p>
        </div>
        <?php if (!$mo_form): ?><div class="adm-head-actions"><a class="adm-btn adm-btn-add" href="<?= h($SELF) ?>?tab=chang_bay&amp;add=1"><i class="bi bi-plus-lg"></i> Thêm chặng bay</a></div><?php endif; ?>
    </div>

    <?php if ($mo_form): ?>
    <div class="adm-card adm-form-card mb-3">
        <h3 class="bk-sec"><?= $dang_sua ? 'Sửa chặng bay #' . (int)$route_edit['ma_chang_bay'] : 'Thêm chặng bay' ?></h3>
        <?php if (!empty($route_old['loi'])): ?><div class="adm-alert-error" role="alert"><?php foreach ($route_old['loi'] as $l): ?><div><?= h($l) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="<?= h($SELF) ?>?tab=chang_bay" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="do" value="route_save">
            <input type="hidden" name="rid" value="<?= $dang_sua ? (int)$route_edit['ma_chang_bay'] : 0 ?>">
            <div class="adm-form-grid">
                <div class="col-6"><label class="adm-label required" for="cb-di">Sân bay đi</label>
                    <select class="form-select" id="cb-di" name="san_bay_di" required>
                        <option value="">Chọn sân bay</option>
                        <?php foreach ($airports_ad as $a): ?><option value="<?= h($a['ma_san_bay']) ?>" <?= $f['san_bay_di'] === $a['ma_san_bay'] ? 'selected' : '' ?>><?= h($a['thanh_pho']) ?> (<?= h($a['ma_san_bay']) ?>)</option><?php endforeach; ?>
                    </select></div>
                <div class="col-6"><label class="adm-label required" for="cb-den">Sân bay đến</label>
                    <select class="form-select" id="cb-den" name="san_bay_den" required>
                        <option value="">Chọn sân bay</option>
                        <?php foreach ($airports_ad as $a): ?><option value="<?= h($a['ma_san_bay']) ?>" <?= $f['san_bay_den'] === $a['ma_san_bay'] ? 'selected' : '' ?>><?= h($a['thanh_pho']) ?> (<?= h($a['ma_san_bay']) ?>)</option><?php endforeach; ?>
                    </select></div>
                <div class="col-4"><label class="adm-label required" for="cb-ngay">Ngày đi (của mức giá này)</label>
                    <input class="form-control" type="date" id="cb-ngay" name="ngay_di" min="<?= h($hom_nay) ?>" value="<?= h($f['ngay_di']) ?>" required></div>
                <div class="col-4"><label class="adm-label required" for="cb-gia">Giá từ (VNĐ / khách)</label>
                    <input class="form-control" type="text" inputmode="numeric" id="cb-gia" name="gia_tu" maxlength="16" value="<?= h($f['gia_tu']) ?>" placeholder="Ví dụ: 1290000" required></div>
                <div class="col-4"><label class="adm-label" for="cb-nhan">Nhãn trên thẻ (tùy chọn)</label>
                    <input class="form-control" type="text" id="cb-nhan" name="nhan" maxlength="60" value="<?= h($f['nhan']) ?>" placeholder="Ví dụ: Giảm ngay 200K"></div>
                <div class="col-12"><label class="adm-label" for="cb-anh">Link ảnh thẻ (tùy chọn)</label>
                    <input class="form-control" type="text" id="cb-anh" name="anh" maxlength="500" value="<?= h($f['anh']) ?>" placeholder="https://...">
                    <div class="adm-help">Để trống thì dùng ảnh điểm đến cùng tên thành phố (nếu có), không thì hiện thẻ màu.</div></div>
                <div class="col-3"><label class="adm-label" for="cb-tt">Thứ tự (nhỏ hiện trước)</label>
                    <input class="form-control" type="text" inputmode="numeric" id="cb-tt" name="thu_tu" maxlength="3" value="<?= h($f['thu_tu']) ?>"></div>
                <div class="col-3"><label class="adm-label" for="cb-hien">Hiển thị trên website</label>
                    <select class="form-select" id="cb-hien" name="trang_thai"><option value="1" <?= $f['trang_thai'] === '1' ? 'selected' : '' ?>>Hiện</option><option value="0" <?= $f['trang_thai'] !== '1' ? 'selected' : '' ?>>Ẩn</option></select></div>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>?tab=chang_bay">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu chặng bay</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="adm-card p-0">
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Chặng bay</th><th>Ngày đi</th><th class="col-num">Giá từ</th><th>Nhãn</th><th>Thứ tự</th><th>Trên website</th><th>Cập nhật</th><th class="col-actions">Thao tác</th></tr></thead>
                <tbody>
                <?php if (!$routes): ?>
                    <tr><td colspan="8"><div class="adm-empty"><i class="bi bi-signpost-split"></i><strong>Chưa có chặng bay nổi bật nào</strong>Mục “Chặng bay nổi bật” ở trang Vé máy bay đang ẩn. Bấm “Thêm chặng bay” và nhập giá tham khảo thật để hiển thị.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($routes as $r):
                    $het_han = ($r['ngay_di'] < date('Y-m-d'));
                    $dang_hien = ($r['trang_thai'] === 'Active' && !$het_han); ?>
                    <tr>
                        <td><div class="adm-cell-title"><?= h($r['san_bay_di']) ?> → <?= h($r['san_bay_den']) ?></div><div class="adm-cell-sub"><?= h(($r['tp_di'] ?? '—') . ' → ' . ($r['tp_den'] ?? '—')) ?></div></td>
                        <td><?= h(dmy($r['ngay_di'])) ?></td>
                        <td class="col-num fw-bold"><?= h(money($r['gia_tu'])) ?></td>
                        <td><?= $r['nhan'] ? h($r['nhan']) : '<span class="text-muted">—</span>' ?></td>
                        <td><?= (int)$r['thu_tu'] ?></td>
                        <td><?= $dang_hien ? adm_badge('success', 'Đang hiện', 'bi-eye') : ($het_han ? adm_badge('warning', 'Quá ngày đi', 'bi-calendar-x') : adm_badge('muted', 'Đang ẩn', 'bi-eye-slash')) ?></td>
                        <td><?= h(dmyhi($r['ngay_cap_nhat'])) ?></td>
                        <td class="col-actions"><div class="adm-actions">
                            <a class="adm-icon-btn edit" title="Sửa" aria-label="Sửa chặng <?= h($r['san_bay_di'] . ' - ' . $r['san_bay_den']) ?>" href="<?= h($SELF) ?>?tab=chang_bay&amp;edit=<?= (int)$r['ma_chang_bay'] ?>"><i class="bi bi-pencil-square"></i></a>
                            <form method="post" action="<?= h($SELF) ?>?tab=chang_bay">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="route_toggle"><input type="hidden" name="rid" value="<?= (int)$r['ma_chang_bay'] ?>">
                                <button type="submit" class="adm-icon-btn <?= $r['trang_thai'] === 'Active' ? 'more' : 'ok' ?>" title="<?= $r['trang_thai'] === 'Active' ? 'Ẩn khỏi website' : 'Hiện trên website' ?>" aria-label="<?= $r['trang_thai'] === 'Active' ? 'Ẩn chặng' : 'Hiện chặng' ?>"><i class="bi <?= $r['trang_thai'] === 'Active' ? 'bi-eye-slash' : 'bi-eye' ?>"></i></button>
                            </form>
                            <form method="post" action="<?= h($SELF) ?>?tab=chang_bay">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="route_delete"><input type="hidden" name="rid" value="<?= (int)$r['ma_chang_bay'] ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa chặng" data-adm-confirm="Xóa vĩnh viễn chặng bay nổi bật" data-adm-name="<?= h($r['san_bay_di'] . ' → ' . $r['san_bay_den'] . ' (' . dmy($r['ngay_di']) . ')') ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot"><span>Tổng <?= count($routes) ?> chặng</span></div>
    </div>

<?php elseif (!$detail): ?>
    <div class="adm-page-head">
        <div>
            <h2>Danh sách yêu cầu vé máy bay</h2>
            <p>Yêu cầu do khách gửi từ trang Vé máy bay. “Giá báo” do nhân viên nhập, không phải giá thời gian thực.</p>
        </div>
    </div>

    <div class="adm-stat-grid">
        <?php foreach ($FR_STATUS as $name => $meta):
            $on = (($params['status'] ?? '') === $name);
            $link_params = $params; if ($on) { unset($link_params['status']); } else { $link_params['status'] = $name; } ?>
            <a class="adm-stat adm-stat-link<?= $on ? ' is-on' : '' ?>" href="<?= h(list_url($SELF, $link_params)) ?>" aria-label="Lọc: <?= h($name) ?>">
                <span class="adm-stat-icon"><i class="bi <?= h($meta[1]) ?>"></i></span>
                <div><div class="adm-stat-value"><?= (int)($counts[$name] ?? 0) ?></div><div class="adm-stat-label"><?= h($name) ?></div></div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="<?= h($SELF) ?>">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?= h($params['q'] ?? '') ?>" placeholder="Tìm mã, tên, SĐT, email, sân bay…" aria-label="Từ khóa"></div>
                    <select class="form-select" name="status" aria-label="Trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <?php foreach ($FR_STATUS as $name => $meta): ?><option value="<?= h($name) ?>" <?= (($params['status'] ?? '') === $name) ? 'selected' : '' ?>><?= h($name) ?></option><?php endforeach; ?>
                    </select>
                    <select class="form-select" name="trip" aria-label="Loại hành trình">
                        <option value="">Mọi hành trình</option>
                        <?php foreach ($FR_TRIP as $k => $label): ?><option value="<?= h($k) ?>" <?= (($params['trip'] ?? '') === $k) ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                    </select>
                    <span class="adm-datefilter">Ngày gửi từ <input class="form-control" type="date" name="from" value="<?= h($params['from'] ?? '') ?>" aria-label="Từ ngày"> đến <input class="form-control" type="date" name="to" value="<?= h($params['to'] ?? '') ?>" aria-label="Đến ngày"></span>
                    <button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button>
                    <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>">Xóa lọc</a>
                </form>
            </div>
        </div>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr>
                    <th>Mã yêu cầu</th><th>Khách hàng</th><th>Chặng bay</th><th>Ngày đi / về</th><th>Hành khách</th><th class="col-num">Giá báo</th><th>Trạng thái</th><th>Ngày gửi</th><th class="col-actions">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="9"><div class="adm-empty"><i class="bi bi-airplane"></i><strong>Chưa có yêu cầu vé máy bay nào</strong>Yêu cầu sẽ xuất hiện tại đây khi khách gửi từ trang Vé máy bay.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r):
                    $sm = $FR_STATUS[$r['trang_thai']] ?? ['muted', 'bi-dash-circle'];
                    $pm = $FR_PAY[$r['trang_thai_thanh_toan']] ?? ['muted', 'bi-dash-circle']; ?>
                    <tr>
                        <td><a class="fw-bold text-decoration-none" href="<?= h($SELF) ?>?view=<?= (int)$r['ma_don_ve_may_bay'] ?>"><?= h($r['ma_dat_cho']) ?></a></td>
                        <td><div class="adm-cell-title"><?= h($r['ten_khach_hang']) ?></div>
                            <div class="adm-cell-sub"><a class="text-reset" href="tel:<?= h(preg_replace('/[^0-9+]/', '', $r['so_dien_thoai'])) ?>"><?= h($r['so_dien_thoai']) ?></a></div>
                            <?php if ($r['email']): ?><div class="adm-cell-sub"><a class="text-reset" href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a></div><?php endif; ?></td>
                        <td><div class="adm-cell-title"><?= h($r['san_bay_di']) ?> → <?= h($r['san_bay_den']) ?></div>
                            <div class="adm-cell-sub"><?= h(($r['DepCity'] ?? '—') . ' → ' . ($r['ArrCity'] ?? '—')) ?></div>
                            <div class="adm-cell-sub"><?= h($FR_TRIP[$r['loai_hanh_trinh']] ?? $r['loai_hanh_trinh']) ?> · <?= h($FR_SEAT[$r['hang_ghe']] ?? $r['hang_ghe']) ?></div></td>
                        <td><div><?= h(dmy($r['ngay_di'])) ?></div><div class="adm-cell-sub"><?= $r['loai_hanh_trinh'] === 'roundtrip' ? 'Về ' . h(dmy($r['ngay_ve'])) : 'Một chiều' ?></div></td>
                        <td><?= (int)$r['so_hanh_khach'] ?> khách</td>
                        <td class="col-num"><?= $r['gia_du_kien'] !== null ? h(money($r['gia_du_kien'])) : '<span class="text-muted">Chưa báo giá</span>' ?></td>
                        <td><?= adm_badge($sm[0], $r['trang_thai'], $sm[1]) ?><div class="mt-1"><?= adm_badge($pm[0], $r['trang_thai_thanh_toan'], $pm[1]) ?></div></td>
                        <td><?= h(dmyhi($r['ngay_tao'])) ?></td>
                        <td class="col-actions"><div class="adm-actions">
                            <a class="adm-icon-btn view" title="Xem chi tiết &amp; xử lý" aria-label="Xem yêu cầu <?= h($r['ma_dat_cho']) ?>" href="<?= h($SELF) ?>?view=<?= (int)$r['ma_don_ve_may_bay'] ?>"><i class="bi bi-eye"></i></a>
                            <?php if ($r['trang_thai'] === 'Đã hủy'): ?>
                            <form method="post" action="<?= h($SELF) ?>">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="do" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$r['ma_don_ve_may_bay'] ?>">
                                <input type="hidden" name="back" value="<?= h($back_q) ?>">
                                <input type="hidden" name="back_page" value="<?= $page ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa yêu cầu đã hủy" aria-label="Xóa yêu cầu <?= h($r['ma_dat_cho']) ?>" data-adm-confirm="Xóa vĩnh viễn yêu cầu vé máy bay đã hủy. Bạn có chắc chắn muốn xóa" data-adm-name="<?= h($r['ma_dat_cho']) ?> - <?= h($r['ten_khach_hang']) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span><?= $total ? 'Hiển thị ' . (($page - 1) * $PER_PAGE + 1) . '–' . (($page - 1) * $PER_PAGE + count($rows)) . ' / tổng ' . $total . ' yêu cầu' : 'Không có kết quả' ?></span>
            <?= adm_pagination($page, $total_pages, $params) ?>
        </div>
    </div>

<?php else:
    $d = $detail;
    $sm = $FR_STATUS[$d['trang_thai']] ?? ['muted', 'bi-dash-circle'];
    $next = $FR_FLOW[$d['trang_thai']] ?? [];
    $can_quote = in_array($d['trang_thai'], ['Chờ báo giá', 'Đã xác nhận'], true); ?>
    <div class="adm-page-head">
        <div><h2>Yêu cầu vé máy bay <?= h($d['ma_dat_cho']) ?></h2><p>Gửi lúc <?= h(dmyhi($d['ngay_tao'])) ?></p></div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>"><i class="bi bi-arrow-left"></i> Danh sách</a>
            <?php if ($d['trang_thai'] === 'Đã hủy'): ?>
            <form method="post" action="<?= h($SELF) ?>" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>">
                <input type="hidden" name="from" value="detail">
                <button type="submit" class="adm-btn adm-btn-outline-danger" data-adm-confirm="Xóa vĩnh viễn yêu cầu vé máy bay đã hủy. Bạn có chắc chắn muốn xóa" data-adm-name="<?= h($d['ma_dat_cho']) ?> - <?= h($d['ten_khach_hang']) ?>"><i class="bi bi-trash"></i> Xóa yêu cầu</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="adm-card h-100">
                <h3 class="bk-sec"><i class="bi bi-person"></i> Khách hàng</h3>
                <dl class="bk-info row mb-0">
                    <div class="col-sm-6"><dt>Họ tên</dt><dd><?= h($d['ten_khach_hang']) ?></dd></div>
                    <div class="col-sm-6"><dt>Điện thoại</dt><dd><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $d['so_dien_thoai'])) ?>"><i class="bi bi-telephone"></i> <?= h($d['so_dien_thoai']) ?></a></dd></div>
                    <div class="col-sm-6"><dt>Email</dt><dd><?= $d['email'] ? '<a href="mailto:' . h($d['email']) . '"><i class="bi bi-envelope"></i> ' . h($d['email']) . '</a>' : '—' ?></dd></div>
                    <div class="col-sm-6"><dt>Tài khoản website</dt><dd><?= $d['ma_nguoi_dung'] ? 'Thành viên #' . (int)$d['ma_nguoi_dung'] : 'Khách vãng lai' ?></dd></div>
                </dl>
                <h3 class="bk-sec bk-divider"><i class="bi bi-airplane"></i> Hành trình yêu cầu</h3>
                <div class="fr-route mb-3">
                    <span class="code"><?= h($d['san_bay_di']) ?></span> <span><?= h($d['DepCity'] ?? '') ?></span>
                    <i class="bi bi-arrow-right"></i>
                    <span class="code"><?= h($d['san_bay_den']) ?></span> <span><?= h($d['ArrCity'] ?? '') ?></span>
                </div>
                <dl class="bk-info row mb-0">
                    <div class="col-sm-6"><dt>Sân bay đi</dt><dd><?= h($d['DepName'] ?? $d['san_bay_di']) ?></dd></div>
                    <div class="col-sm-6"><dt>Sân bay đến</dt><dd><?= h($d['ArrName'] ?? $d['san_bay_den']) ?></dd></div>
                    <div class="col-sm-4"><dt>Loại hành trình</dt><dd><?= h($FR_TRIP[$d['loai_hanh_trinh']] ?? $d['loai_hanh_trinh']) ?></dd></div>
                    <div class="col-sm-4"><dt>Ngày đi</dt><dd><?= h(dmy($d['ngay_di'])) ?></dd></div>
                    <div class="col-sm-4"><dt>Ngày về</dt><dd><?= $d['loai_hanh_trinh'] === 'roundtrip' ? h(dmy($d['ngay_ve'])) : '—' ?></dd></div>
                    <div class="col-sm-4"><dt>Hạng ghế</dt><dd><?= h($FR_SEAT[$d['hang_ghe']] ?? $d['hang_ghe']) ?></dd></div>
                    <div class="col-sm-4"><dt>Số hành khách</dt><dd><?= (int)$d['so_hanh_khach'] ?></dd></div>
                    <div class="col-sm-4"><dt>Giá báo hiện tại</dt><dd class="fw-bold"><?= $d['gia_du_kien'] !== null ? h(money($d['gia_du_kien'])) : 'Chưa báo giá' ?></dd></div>
                </dl>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-diagram-3"></i> Trạng thái xử lý</h3>
                <div class="mb-3"><?= adm_badge($sm[0], $d['trang_thai'], $sm[1]) ?></div>
                <?php if ($next): ?>
                    <div class="bk-actions">
                    <?php foreach ($next as $to):
                        $cancel = ($to === 'Đã hủy');
                        $msgs = [
                            'Đã xác nhận' => 'Chỉ xác nhận khi đã báo giá và khách đồng ý với hành trình',
                            'Đã xuất vé' => 'Chỉ chọn khi vé ĐÃ được phát hành thật qua hãng bay/đại lý. Hệ thống này không phát hành vé',
                            'Đã hủy' => 'Hủy yêu cầu vé máy bay. Sau khi hủy sẽ không thể chuyển lại trạng thái khác',
                        ]; ?>
                        <?php if ($cancel && (string)$d['trang_thai_thanh_toan'] === 'Đã thanh toán'): ?>
                            <a class="adm-btn adm-btn-outline-danger" href="admin_hoan_tien.php?loai=ve&amp;don=<?= (int)$d['ma_don_ve_may_bay'] ?>"><i class="bi bi-x-circle"></i> Hủy &amp; hoàn tiền</a>
                        <?php continue; endif; ?>
                        <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_ve_may_bay'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                            <input type="hidden" name="do" value="status">
                            <input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>">
                            <input type="hidden" name="to" value="<?= h($to) ?>">
                            <button type="submit" class="adm-btn <?= $cancel ? 'adm-btn-outline-danger' : 'adm-btn-primary' ?>"
                                data-adm-confirm="<?= h($msgs[$to] ?? 'Chuyển trạng thái yêu cầu') ?>" data-adm-name="<?= h($d['ma_dat_cho']) ?>"
                                data-adm-title="<?= $cancel ? 'Hủy yêu cầu' : 'Chuyển sang “' . h($to) . '”' ?>" data-adm-ok="<?= $cancel ? 'Hủy yêu cầu' : 'Xác nhận' ?>" data-adm-tone="<?= $cancel ? 'danger' : 'primary' ?>">
                                <i class="bi <?= $cancel ? 'bi-x-circle' : 'bi-check2-circle' ?>"></i> <?= $cancel ? 'Hủy yêu cầu' : 'Chuyển sang “' . h($to) . '”' ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                    </div>
                    <div class="adm-help mt-2">Luồng hợp lệ: Chờ báo giá → Đã xác nhận → Đã xuất vé; có thể hủy trước khi xuất vé.</div>
                <?php else: ?>
                    <div class="adm-help">Yêu cầu đang ở trạng thái cuối, không thể chuyển trạng thái nữa.</div>
                <?php endif; ?>
            </div>

            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-tag"></i> Giá báo cho khách</h3>
                <?php if ($can_quote): ?>
                <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_ve_may_bay'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                    <input type="hidden" name="do" value="quote">
                    <input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>">
                    <label class="adm-label" for="price">Tổng giá báo (VNĐ)</label>
                    <div class="d-flex gap-2 flex-wrap">
                        <input class="form-control" style="max-width:220px" type="text" inputmode="numeric" id="price" name="price" value="<?= $d['gia_du_kien'] !== null ? (int)$d['gia_du_kien'] : '' ?>" placeholder="Ví dụ: 3500000" maxlength="16">
                        <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu giá báo</button>
                    </div>
                    <div class="adm-help">Nhân viên tự nhập sau khi tra giá với hãng/đại lý. Để trống rồi lưu để xóa giá báo.</div>
                </form>
                <?php else: ?>
                    <div class="adm-help">Không thể sửa giá báo khi yêu cầu ở trạng thái “<?= h($d['trang_thai']) ?>”.</div>
                <?php endif; ?>
            </div>

            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-wallet2"></i> Thanh toán</h3>
                <?php
                $pt_don = (string)($d['phuong_thuc_thanh_toan'] ?? 'Tiền mặt');
                $co_gia = ((float)($d['tong_tien'] ?? 0)) > 0;
                $pay_now = (string)$d['trang_thai_thanh_toan'];
                $pmeta = $FR_PAY[$pay_now] ?? ['muted', 'bi-dash-circle'];
                $thu_tay = in_array($pt_don, ['Tiền mặt', 'Chuyển khoản', 'BANK_TRANSFER'], true);
                $nhan_gd = ['Paid' => 'Thành công', 'Pending' => 'Đang chờ', 'Failed' => 'Thất bại', 'Cancelled' => 'Đã hủy', 'Refunded' => 'Đã hoàn tiền']; ?>
                <dl class="bk-info row mb-2">
                    <div class="col-sm-6"><dt>Phương thức</dt><dd><?= h($pt_don) ?></dd></div>
                    <div class="col-sm-6"><dt>Số tiền phải thu</dt><dd class="fw-bold"><?= $co_gia ? h(money($d['tong_tien'])) : 'Chưa có giá' ?></dd></div>
                    <div class="col-sm-6"><dt>Trạng thái thanh toán</dt><dd><?= adm_badge($pmeta[0], $pay_now, $pmeta[1]) ?></dd></div>
                    <?php if (!empty($d['han_giu_cho']) && $pay_now !== 'Đã thanh toán' && $d['trang_thai'] !== 'Đã hủy'): ?><div class="col-sm-6"><dt>Giữ chỗ đến</dt><dd><?= h(dmyhi($d['han_giu_cho'])) ?></dd></div><?php endif; ?>
                </dl>
                <?php if ($detail_gd): ?>
                <div class="adm-table-wrap mb-2"><table class="adm-table">
                    <thead><tr><th>Mã giao dịch</th><th class="col-num">Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
                    <tbody><?php foreach ($detail_gd as $g): ?>
                        <tr><td class="bk-mono"><?= h($g['ma_don_hang']) ?></td><td class="col-num"><?= h(money($g['so_tien'])) ?></td><td><?= h($nhan_gd[$g['trang_thai']] ?? $g['trang_thai']) ?></td><td><?= h(dmyhi($g['thoi_gian_thanh_toan'] ?: $g['ngay_tao'])) ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
                <div class="bk-actions">
                    <?php if ($d['trang_thai'] !== 'Đã hủy' && in_array($pay_now, TT_THANH_TOAN_CHUA_THU, true) && $thu_tay && $co_gia): ?>
                    <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_ve_may_bay'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="payment"><input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>"><input type="hidden" name="payment" value="Đã thanh toán">
                        <button type="submit" class="adm-btn adm-btn-primary" data-adm-confirm="Xác nhận đã nhận đủ <?= h(money($d['tong_tien'])) ?> (<?= h($pt_don) ?>) cho đơn" data-adm-name="<?= h($d['ma_dat_cho']) ?>" data-adm-title="Xác nhận đã thu tiền" data-adm-ok="Đã thu tiền" data-adm-tone="primary"><i class="bi bi-cash-coin"></i> Xác nhận đã thu tiền</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($d['trang_thai'] === 'Đã hủy' && strpos((string)($d['ly_do_huy'] ?? ''), 'Hết hạn giữ chỗ') === 0 && in_array($pay_now, TT_THANH_TOAN_CHUA_THU, true) && da_bao_chuyen_khoan('ve', (int)$d['ma_don_ve_may_bay'])): ?>
                    <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_ve_may_bay'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="restore_collect"><input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>">
                        <button type="submit" class="adm-btn adm-btn-primary" data-adm-confirm="Khách đã báo chuyển khoản nhưng đơn tự hủy do quá hạn. Xác nhận ĐÃ NHẬN tiền, khôi phục đơn (nếu còn chỗ) và ghi nhận đã thu cho đơn" data-adm-name="#<?= (int)$d['ma_don_ve_may_bay'] ?>" data-adm-title="Khôi phục đơn và xác nhận đã thu" data-adm-ok="Khôi phục và xác nhận" data-adm-tone="primary"><i class="bi bi-arrow-counterclockwise"></i> Khôi phục và xác nhận đã thu</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($d['trang_thai'] !== 'Đã hủy' && $pay_now === TT_TT_CHO_XAC_NHAN): ?>
                    <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_ve_may_bay'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="payment"><input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>"><input type="hidden" name="payment" value="Thanh toán không hợp lệ">
                        <button type="submit" class="adm-btn adm-btn-outline-danger" data-adm-confirm="Chưa nhận được tiền hoặc khoản chuyển không khớp: đánh dấu thanh toán KHÔNG hợp lệ (khách được chuyển lại) cho đơn" data-adm-name="#<?= (int)$d['ma_don_ve_may_bay'] ?>" data-adm-title="Từ chối xác nhận thanh toán" data-adm-ok="Từ chối" data-adm-tone="danger"><i class="bi bi-slash-circle"></i> Từ chối xác nhận</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($pay_now === 'Đã thanh toán' && (string)$d['trang_thai'] !== 'Đã xuất vé'): ?>
                    <a class="adm-btn adm-btn-outline-danger" href="admin_hoan_tien.php?loai=ve&amp;don=<?= (int)$d['ma_don_ve_may_bay'] ?>"><i class="bi bi-arrow-counterclockwise"></i> Hủy đơn &amp; hoàn tiền</a>
                    <?php endif; ?>
                </div>
                <div class="adm-help mt-2">Đơn VNPay tự chuyển “Đã thanh toán” khi VNPay xác nhận hợp lệ. Đơn tiền mặt hoặc chuyển khoản chỉ chuyển khi nhân viên bấm “Xác nhận đã thu tiền” sau khi nhận được tiền. Duyệt đơn không tự coi là đã thu tiền.</div>
            </div>

            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-journal-text"></i> Ghi chú</h3>
                <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_ve_may_bay'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                    <input type="hidden" name="do" value="note">
                    <input type="hidden" name="id" value="<?= (int)$d['ma_don_ve_may_bay'] ?>">
                    <label class="adm-label" for="note">Nội dung ghi chú</label>
                    <textarea class="form-control" id="note" name="note" rows="4" maxlength="5000"><?= h($d['ghi_chu']) ?></textarea>
                    <div class="adm-help">Ô này chứa cả chi tiết hành khách và lời nhắn khách gửi kèm khi đặt (người lớn/trẻ em/em bé); hãy bổ sung thay vì xóa.</div>
                    <div class="adm-form-actions" style="margin-top:.9rem;padding-top:.9rem"><button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu ghi chú</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
