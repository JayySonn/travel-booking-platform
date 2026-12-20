<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hủy đơn &amp; hoàn tiền - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .ht-tabs { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1rem; }
        .ht-tab { display: inline-flex; align-items: center; gap: .4rem; padding: .4rem .8rem; border: 1px solid #E2E8F0; border-radius: 999px; background: #fff; color: #334155; font-size: .86rem; font-weight: 600; text-decoration: none; }
        .ht-tab.on { background: #00558F; border-color: #00558F; color: #fff; }
        .ht-tab .n { background: #F1F5F9; color: #0F172A; border-radius: 999px; padding: 0 .45rem; font-size: .76rem; }
        .ht-tab.on .n { background: rgba(255,255,255,.22); color: #fff; }
        .ht-ly-do { max-width: 260px; overflow-wrap: anywhere; font-size: .84rem; color: #475569; }
        .ht-nut { padding: .32rem .7rem; font-size: .82rem; }
        .ht-loai { display: inline-flex; align-items: center; gap: .3rem; font-size: .74rem; font-weight: 700; color: #00558F; background: #E8F1F8; border-radius: 6px; padding: .1rem .45rem; margin-top: .25rem; }
    </style>
</head>
<body>
<?php $adm_title = 'Hủy đơn & hoàn tiền'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Hủy đơn &amp; hoàn tiền</h2>
            <p>Khách gửi yêu cầu hủy đơn đã thanh toán (tour, khách sạn, vé máy bay) → bạn duyệt và chọn số tiền hoàn → chuyển tiền cho khách → bấm "Đã chuyển tiền hoàn". Mỗi bước đều gửi email cho khách.</p></div>
        <div class="adm-head-actions"><a class="adm-btn adm-btn-ghost" href="policy.php?tab=cancel" target="_blank" rel="noopener"><i class="bi bi-file-text"></i> Chính sách hủy</a></div>
    </div>

    <?php if ($cfg['chi_ghi_log']): ?>
        <div class="adm-alert-error" style="background:#FFFBEB;border-color:#FDE68A;color:#92400E"><i class="bi bi-info-circle me-1"></i> Email đang ở <strong>chế độ chỉ ghi nhật ký</strong> (chưa gửi thật). Xem tại <a href="admin_email.php">Nhật ký email</a>.</div>
    <?php endif; ?>
    <?php if ($loi_db): ?><div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Không tải được dữ liệu. Hãy chạy đoạn SQL tạo / cập nhật bảng <code>yeu_cau_huy_hoan_tien</code> ở cuối <code>web_du_lich.sql</code>.</div><?php endif; ?>

    <div class="adm-card p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="adm-cell-sub mb-1">Tổng tiền chờ chuyển hoàn<?= $f_loai !== '' ? ' (' . ht_e($HT_LOAI[$f_loai][0]) . ')' : '' ?> · <?= (int)$dem[YC_CHO_HOAN] ?> yêu cầu</div>
            <div class="fs-4 fw-bold text-success"><?= ht_e(ht_tien($tong_cho_hoan)) ?></div>
        </div>
        <?php if ($f_tab === YC_CHO_HOAN && $f_don === 0): ?>
            <a class="adm-btn adm-btn-primary" href="admin_hoan_tien_export.php<?= $f_loai !== '' ? '?loai=' . ht_e($f_loai) : '' ?>"><i class="bi bi-filetype-csv"></i> Xuất CSV chuyển khoản</a>
        <?php endif; ?>
    </div>

    <div class="adm-card p-3">
        <?php if ($f_don > 0): ?>
            <div class="mb-3"><strong>Đang xem đơn #<?= (int)$f_don ?></strong> (<?= ht_e($HT_LOAI[$f_loai !== '' ? $f_loai : 'tour'][0]) ?>) · <a href="admin_hoan_tien.php">Xem tất cả</a></div>
        <?php else: ?>
            <div class="ht-tabs">
                <?php foreach ($HT_TAB as $k => [$nhan]): ?>
                    <a class="ht-tab<?= $f_tab === $k ? ' on' : '' ?>" href="<?= ht_e('admin_hoan_tien.php' . (($qq = http_build_query(array_filter(['tab' => $k === 'can_xu_ly' ? '' : $k, 'loai' => $f_loai], fn($v) => $v !== ''))) !== '' ? '?' . $qq : '')) ?>"><?= ht_e($nhan) ?> <span class="n"><?= (int)$dem[$k] ?></span></a>
                <?php endforeach; ?>
            </div>
            <div class="adm-toolbar mb-3">
                <form method="get" action="admin_hoan_tien.php">
                    <?php if ($f_tab !== 'can_xu_ly'): ?><input type="hidden" name="tab" value="<?= ht_e($f_tab) ?>"><?php endif; ?>
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?= ht_e($f_q) ?>" maxlength="100" placeholder="Tìm mã đơn, tên khách, số điện thoại, tên dịch vụ..." aria-label="Tìm kiếm"></div>
                    <select class="form-select" name="loai" aria-label="Loại đơn" style="max-width:170px">
                        <option value="">Mọi loại đơn</option>
                        <?php foreach ($HT_LOAI as $k => $v): ?><option value="<?= ht_e($k) ?>"<?= $f_loai === $k ? ' selected' : '' ?>><?= ht_e($v[0]) ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($f_q !== '' || $f_loai !== ''): ?><a class="adm-btn adm-btn-ghost" href="admin_hoan_tien.php<?= $f_tab !== 'can_xu_ly' ? '?tab=' . ht_e($f_tab) : '' ?>">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        <?php endif; ?>

        <?php if (!$rows): ?>
            <div class="adm-empty"><i class="bi bi-cash-coin"></i><strong>Không có mục nào</strong>
                <?= $f_don > 0 ? 'Đơn này không có yêu cầu hủy và không thể khởi tạo (chỉ đơn đã thanh toán, chưa hoàn thành mới hoàn tiền được).' : 'Khi khách gửi yêu cầu hủy đơn đã thanh toán, yêu cầu sẽ hiện ở đây.' ?></div>
        <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Đơn</th><th>Khách hàng</th><th>Dịch vụ</th><th class="col-num">Đã thanh toán</th><th class="col-num">Hoàn</th><th>Lý do / ghi chú</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $tt = (string)$r['trang_thai'];
                    $lo = isset($HT_LOAI[$r['loai']]) ? $r['loai'] : 'tour';
                    $cfg_lo = HOAN_TIEN_LOAI[$lo];
                    [$tn, $tone, $icon] = YC_NHAN[$tt] ?? ($tt === 'chua_co' ? ['Chưa có yêu cầu', 'muted', 'bi-dash-circle'] : [$tt, 'muted', '']);
                    $da_huy = ($r['trang_thai_don'] === 'Đã hủy');
                    $ngay_di = !empty($r['ngay_di']) ? date('d/m/Y', strtotime((string)$r['ngay_di'])) : '—';
                    $du_lieu = ['ma_don' => (int)$r['ma_don'], 'loai' => $lo, 'ma_yc' => (int)$r['ma_yeu_cau'], 'khach' => (string)$r['ten_khach_hang'], 'email' => (string)($r['email'] ?? ''),
                        'da_tt' => (int)$r['so_tien_da_thanh_toan'], 'du_kien' => (int)$r['so_tien_du_kien'], 'pt' => (int)$r['phan_tram_chinh_sach'],
                        'hoan' => (int)($r['so_tien_hoan'] ?? 0), 'pttt' => (string)$r['phuong_thuc_thanh_toan'], 'ly_do' => (string)($r['ly_do'] ?? ''),
                        'ten_chu_tk' => (string)($r['ten_chu_tk_hoan'] ?? ''), 'so_tk' => (string)($r['so_tk_hoan'] ?? ''), 'ngan_hang' => (string)($r['ten_ngan_hang_hoan'] ?? ''),
                        'da_huy' => $da_huy, 'khach_yeu_cau' => ($r['nguon'] === 'khach'), 'nhan' => $cfg_lo['nhan']];
                    $json = ht_e(json_encode($du_lieu, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
                ?>
                    <tr>
                        <td><div class="adm-cell-title">#<?= (int)$r['ma_don'] ?></div><?php if (!empty($r['ma_dat_cho'])): ?><div class="adm-cell-sub"><?= ht_e($r['ma_dat_cho']) ?></div><?php endif; ?>
                            <span class="ht-loai"><i class="bi <?= ht_e($HT_LOAI[$lo][1]) ?>"></i> <?= ht_e($HT_LOAI[$lo][0]) ?></span>
                            <?php if ($da_huy): ?><div class="adm-cell-sub text-danger">Đơn đã hủy</div><?php endif; ?></td>
                        <td><div class="adm-cell-title"><?= ht_e($r['ten_khach_hang']) ?></div><div class="adm-cell-sub"><i class="bi bi-telephone"></i> <?= ht_e($r['so_dien_thoai']) ?></div>
                            <div class="adm-cell-sub"><i class="bi bi-envelope"></i> <?= ht_e($r['email'] ?: 'Chưa có email') ?></div></td>
                        <td><div class="adm-cell-title adm-clamp"><?= ht_e($r['ten_dich_vu']) ?></div><div class="adm-cell-sub"><i class="bi bi-calendar-check"></i> <?= ht_e($cfg_lo['nhan_ngay']) ?>: <?= ht_e($ngay_di) ?></div></td>
                        <td class="col-num"><?= ht_e(ht_tien($r['so_tien_da_thanh_toan'])) ?><div class="adm-cell-sub"><?= ht_e($r['phuong_thuc_thanh_toan']) ?></div></td>
                        <td class="col-num">
                            <?php if ($tt === YC_CHO_DUYET || $tt === 'chua_co'): ?>
                                <div class="adm-cell-sub">Theo chính sách</div><strong><?= ht_e(ht_tien($r['so_tien_du_kien'])) ?></strong><div class="adm-cell-sub"><?= (int)$r['phan_tram_chinh_sach'] ?>%</div>
                            <?php else: ?>
                                <strong class="text-success"><?= ht_e(ht_tien($r['so_tien_hoan'] ?? 0)) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><div class="ht-ly-do">
                            <?php if (!empty($r['ly_do'])): ?><div><?= $r['nguon'] === 'khach' ? 'Khách: ' : '' ?><?= ht_e($r['ly_do']) ?></div><?php endif; ?>
                            <?php if (!empty($r['ghi_chu_quan_tri'])): ?><div class="text-muted">QT: <?= ht_e($r['ghi_chu_quan_tri']) ?></div><?php endif; ?>
                            <?php if (!empty($r['so_tk_hoan']) || !empty($r['ten_chu_tk_hoan']) || !empty($r['ten_ngan_hang_hoan'])): ?>
                                <div class="mt-1 p-2 rounded" style="background:#F1F5F9;border:1px solid #E2E8F0;">
                                    <div class="fw-semibold"><i class="bi bi-bank"></i> <?= ht_e($r['ten_ngan_hang_hoan'] ?? '') ?></div>
                                    <?php if (!empty($r['so_tk_hoan'])): ?><div>Số TK: <strong><?= ht_e($r['so_tk_hoan']) ?></strong></div><?php endif; ?>
                                    <?php if (!empty($r['ten_chu_tk_hoan'])): ?><div>Chủ TK: <?= ht_e($r['ten_chu_tk_hoan']) ?></div><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($tt === YC_DA_HOAN): ?><div class="text-muted"><?= ht_e($r['phuong_thuc_hoan']) ?><?= $r['ma_giao_dich_hoan'] ? ' · ' . ht_e($r['ma_giao_dich_hoan']) : '' ?></div><?php endif; ?>
                            <?php if (!empty($r['ngay_tao'])): ?><div class="adm-cell-sub"><?= ht_e(date('H:i d/m/Y', strtotime((string)$r['ngay_tao']))) ?></div><?php endif; ?>
                        </div></td>
                        <td><?= adm_badge($tone, $tn, $icon) ?></td>
                        <td class="col-actions"><div class="adm-actions" style="flex-wrap:wrap;">
                            <?php if ($tt === YC_CHO_DUYET): ?>
                                <button type="button" class="adm-btn adm-btn-primary ht-nut js-duyet" data-ht="<?= $json ?>"><i class="bi bi-check-lg"></i> Duyệt hủy</button>
                                <button type="button" class="adm-btn adm-btn-ghost ht-nut js-tu-choi" data-ht="<?= $json ?>"><i class="bi bi-x-lg"></i> Từ chối</button>
                            <?php elseif ($tt === YC_CHO_HOAN): ?>
                                <button type="button" class="adm-btn adm-btn-primary ht-nut js-hoan" data-ht="<?= $json ?>"><i class="bi bi-cash-coin"></i> Đã chuyển tiền hoàn</button>
                            <?php elseif ($tt === 'chua_co'): ?>
                                <button type="button" class="adm-btn adm-btn-primary ht-nut js-duyet" data-ht="<?= $json ?>"><i class="bi bi-arrow-counterclockwise"></i> <?= $da_huy ? 'Hoàn tiền' : 'Hủy &amp; hoàn tiền' ?></button>
                            <?php endif; ?>
                            <a class="adm-icon-btn more" href="<?= ht_e(sprintf($HT_LOAI[$lo][2], (int)$r['ma_don'])) ?>" title="Xem đơn" aria-label="Xem đơn #<?= (int)$r['ma_don'] ?>"><i class="bi bi-box-arrow-up-right"></i></a>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span>Hiển thị <?= count($rows) ?> / tổng <?= (int)$total ?> mục</span>
            <?= $f_don > 0 ? '' : adm_pagination($f_page, $total_pages, $filter_params) ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php
/** Các trường ẩn giữ nguyên bộ lọc hiện tại khi gửi form. */
$giu = '<input type="hidden" name="csrf_token" value="' . ht_e($csrf) . '"><input type="hidden" name="tab" value="' . ht_e($f_tab) . '"><input type="hidden" name="q" value="' . ht_e($f_q)
     . '"><input type="hidden" name="don" value="' . (int)$f_don . '"><input type="hidden" name="page" value="' . (int)$f_page . '">';
?>
<!-- Duyệt hủy + quyết định số tiền hoàn -->
<div class="modal fade" id="mDuyet" tabindex="-1" aria-labelledby="mDuyetT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" action="admin_hoan_tien.php" class="modal-content border-0 shadow">
    <?= $giu ?><input type="hidden" name="action" value="duyet_huy"><input type="hidden" name="booking_id" id="d-don"><input type="hidden" name="loai" id="d-loai">
    <div class="modal-header"><h5 class="modal-title fw-bold" id="mDuyetT">Hủy đơn và hoàn tiền</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body">
        <p class="mb-2" id="d-mo-ta"></p>
        <div class="small text-muted mb-2" id="d-ly-do"></div>
        <label class="form-label fw-semibold" for="d-tien">Số tiền hoàn cho khách (₫)</label>
        <input class="form-control mb-1" type="text" inputmode="numeric" name="so_tien_hoan" id="d-tien" required autocomplete="off">
        <div class="d-flex gap-2 mb-3"><button type="button" class="btn btn-sm btn-outline-secondary" id="d-chinh-sach"></button><button type="button" class="btn btn-sm btn-outline-secondary" id="d-du">Hoàn đủ</button><button type="button" class="btn btn-sm btn-outline-secondary" id="d-khong">Không hoàn</button></div>
        <label class="form-label fw-semibold" for="d-ghi-chu">Ghi chú (hiện trong email cho khách, không bắt buộc)</label>
        <textarea class="form-control" name="ghi_chu" id="d-ghi-chu" rows="2" maxlength="500"></textarea>
        <p class="small text-muted mt-3 mb-0">Bấm xác nhận sẽ <strong>hủy đơn</strong> (trả lại chỗ / phòng, hoàn lượt voucher) và <strong>gửi email</strong> cho khách. Việc này không thể hoàn tác.</p>
    </div>
    <div class="modal-footer border-0"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button><button type="submit" class="adm-btn adm-btn-primary">Xác nhận hủy &amp; hoàn tiền</button></div>
</form></div></div>

<!-- Từ chối -->
<div class="modal fade" id="mTuChoi" tabindex="-1" aria-labelledby="mTuChoiT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" action="admin_hoan_tien.php" class="modal-content border-0 shadow">
    <?= $giu ?><input type="hidden" name="action" value="tu_choi_huy"><input type="hidden" name="ma_yeu_cau" id="t-yc">
    <div class="modal-header"><h5 class="modal-title fw-bold" id="mTuChoiT">Từ chối yêu cầu hủy</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body">
        <p class="mb-2" id="t-mo-ta"></p>
        <label class="form-label fw-semibold" for="t-ly-do">Lý do từ chối (gửi cho khách qua email)</label>
        <textarea class="form-control" name="ly_do" id="t-ly-do" rows="3" maxlength="500" required></textarea>
        <p class="small text-muted mt-3 mb-0">Đơn của khách được giữ nguyên.</p>
    </div>
    <div class="modal-footer border-0"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button><button type="submit" class="adm-btn adm-btn-primary">Từ chối yêu cầu</button></div>
</form></div></div>

<!-- Ghi nhận đã chuyển tiền hoàn -->
<div class="modal fade" id="mHoan" tabindex="-1" aria-labelledby="mHoanT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" action="admin_hoan_tien.php" class="modal-content border-0 shadow">
    <?= $giu ?><input type="hidden" name="action" value="da_hoan"><input type="hidden" name="ma_yeu_cau" id="h-yc">
    <div class="modal-header"><h5 class="modal-title fw-bold" id="mHoanT">Ghi nhận đã chuyển tiền hoàn</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body">
        <p class="mb-3" id="h-mo-ta"></p>
        <label class="form-label fw-semibold" for="h-pt">Hình thức đã hoàn</label>
        <select class="form-select mb-3" name="phuong_thuc" id="h-pt" required>
            <?php foreach (HOAN_TIEN_PHUONG_THUC as $p): ?><option value="<?= ht_e($p) ?>"><?= ht_e($p) ?></option><?php endforeach; ?>
        </select>
        <label class="form-label fw-semibold" for="h-gd">Mã giao dịch hoàn (không bắt buộc)</label>
        <input class="form-control" type="text" name="ma_gd" id="h-gd" maxlength="100" autocomplete="off" placeholder="Mã giao dịch ngân hàng / VNPay">
        <p class="small text-muted mt-3 mb-0">Chỉ bấm khi tiền <strong>đã được chuyển thật</strong> cho khách. Đơn sẽ chuyển sang "Hoàn tiền" và khách nhận email xác nhận.</p>
    </div>
    <div class="modal-footer border-0"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button><button type="submit" class="adm-btn adm-btn-primary">Đã hoàn tiền</button></div>
</form></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    function tien(n) { return Number(n).toLocaleString('vi-VN') + ' ₫'; }
    function lay(btn) { try { return JSON.parse(btn.getAttribute('data-ht')); } catch (e) { return null; } }
    function mo(id) { bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show(); }
    function $(id) { return document.getElementById(id); }

    document.querySelectorAll('.js-duyet').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = lay(b); if (!d) { return; }
            $('d-don').value = d.ma_don; $('d-loai').value = d.loai;
            $('mDuyetT').textContent = d.da_huy ? 'Hoàn tiền cho đơn #' + d.ma_don : (d.ma_yc ? 'Duyệt hủy đơn #' + d.ma_don : 'Hủy đơn #' + d.ma_don + ' và hoàn tiền');
            $('d-mo-ta').textContent = d.khach + ' đã thanh toán ' + tien(d.da_tt) + ' (' + d.pttt + ') cho ' + d.nhan + '. Theo chính sách hoàn ' + d.pt + '% = ' + tien(d.du_kien) + '.';
            $('d-ly-do').textContent = d.ly_do ? 'Lý do: ' + d.ly_do : '';
            $('d-tien').value = d.khach_yeu_cau ? d.du_kien : d.da_tt;   // khách yêu cầu: theo chính sách; công ty hủy / đơn đã hủy trước: hoàn đủ
            $('d-chinh-sach').textContent = 'Theo chính sách (' + tien(d.du_kien) + ')';
            $('d-chinh-sach').onclick = function () { $('d-tien').value = d.du_kien; };
            $('d-du').onclick = function () { $('d-tien').value = d.da_tt; };
            $('d-khong').onclick = function () { $('d-tien').value = 0; };
            $('d-ghi-chu').value = '';
            mo('mDuyet');
        });
    });
    document.querySelectorAll('.js-tu-choi').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = lay(b); if (!d) { return; }
            $('t-yc').value = d.ma_yc;
            $('t-mo-ta').textContent = 'Yêu cầu hủy ' + d.nhan + ' đơn #' + d.ma_don + ' của ' + d.khach + (d.ly_do ? ' (lý do khách nêu: ' + d.ly_do + ')' : '') + '.';
            $('t-ly-do').value = '';
            mo('mTuChoi');
        });
    });
    document.querySelectorAll('.js-hoan').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = lay(b); if (!d) { return; }
            $('h-yc').value = d.ma_yc;
            var nh = d.so_tk ? (' · STK ' + d.so_tk + ' (' + d.ten_chu_tk + ' – ' + d.ngan_hang + ')') : '';
            $('h-mo-ta').textContent = 'Chuyển ' + tien(d.hoan) + ' cho ' + d.khach + ' (khách đã thanh toán bằng ' + d.pttt + '; email: ' + (d.email || 'chưa có') + ')' + nh + '.';
            $('h-gd').value = '';
            mo('mHoan');
        });
    });
})();
</script>
</body>
</html>
