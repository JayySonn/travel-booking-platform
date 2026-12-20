<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Tour giờ chót - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .fs-info { display: flex; align-items: center; gap: .6rem; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E3A8A; border-radius: 10px; padding: .65rem .9rem; font-size: .86rem; margin-bottom: 1rem; }
        .fs-tour-cell { min-width: 220px; max-width: 340px; }
        .fs-time-cell > div { white-space: nowrap; }
    </style>
</head>
<body>
<?php $adm_title = 'Tour giờ chót'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Danh sách tour giờ chót</h2>
            <p>Giá ưu đãi có thời hạn và số suất giới hạn cho từng tour</p>
        </div>
        <div class="adm-head-actions">
            <button type="button" class="adm-btn adm-btn-add" id="btnAddFs"><i class="bi bi-plus-lg"></i> Thêm tour giờ chót</button>
        </div>
    </div>

    <div class="fs-info"><i class="bi bi-alarm"></i><span>Thời gian máy chủ hiện tại: <strong><?php echo date('d/m/Y H:i:s', $now_ts); ?></strong>. Khi thêm mới, thời gian kết thúc phải sau thời điểm này.</span></div>

    <?php if ($db_error): ?>
        <div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Không tải được dữ liệu. Vui lòng thử lại sau.</div>
    <?php endif; ?>

    <div class="adm-card p-0">
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tour</th>
                        <th>Miền</th>
                        <th class="col-num">Giá ưu đãi</th>
                        <th>Thời gian</th>
                        <th class="col-num">Đã bán / Số suất</th>
                        <th>Trạng thái</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="8"><div class="adm-empty"><i class="bi bi-alarm"></i><strong>Chưa có tour giờ chót nào</strong>Bấm "Thêm tour giờ chót" để tạo chương trình ưu đãi đầu tiên.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row):
                    $fid = (int)$row['ma_gio_chot'];
                    $s_ts = strtotime($row['ngay_bat_dau']);
                    $e_ts = strtotime($row['ngay_ket_thuc']);
                    $sold = (int)$row['da_ban'];
                    $quota = (int)$row['so_suat'];

                    if ($row['trang_thai'] === 'Paused') { $badge = adm_badge('muted', 'Tạm dừng', 'bi-pause-circle'); }
                    elseif ($e_ts <= $now_ts) { $badge = adm_badge('danger', 'Đã hết hạn', 'bi-x-circle'); }
                    elseif ($sold >= $quota) { $badge = adm_badge('warning', 'Đã hết suất', 'bi-bag-x'); }
                    elseif ($s_ts > $now_ts) { $badge = adm_badge('info', 'Sắp diễn ra', 'bi-hourglass-split'); }
                    else { $badge = adm_badge('success', 'Đang diễn ra', 'bi-lightning-charge'); }

                    $reg = $row['mien'] ?? '';
                    if ($reg === 'Bắc') { $reg_badge = adm_badge('primary', 'Miền Bắc'); }
                    elseif ($reg === 'Trung') { $reg_badge = adm_badge('warning', 'Miền Trung'); }
                    elseif ($reg === 'Nam') { $reg_badge = adm_badge('success', 'Miền Nam'); }
                    else { $reg_badge = adm_badge('muted', 'Chưa rõ'); }

                    $orig = (float)$row['OriginalPrice'];
                    $pct = ($orig > 0) ? round((1 - ((float)$row['gia_khuyen_mai'] / $orig)) * 100) : 0;
                ?>
                    <tr>
                        <td class="text-muted">#<?php echo $fid; ?></td>
                        <td class="fs-tour-cell">
                            <div class="adm-cell-title"><?php echo htmlspecialchars($row['ten_tour']); ?></div>
                            <div class="adm-cell-sub"><s>Giá gốc <?php echo number_format($orig, 0, ',', '.'); ?>đ</s></div>
                        </td>
                        <td><?php echo $reg_badge; ?></td>
                        <td class="col-num">
                            <strong class="text-danger"><?php echo number_format((float)$row['gia_khuyen_mai'], 0, ',', '.'); ?>đ</strong>
                            <?php if ($pct > 0): ?><div class="adm-cell-sub">Giảm <?php echo (int)$pct; ?>%</div><?php endif; ?>
                        </td>
                        <td class="fs-time-cell">
                            <div class="adm-cell-sub">Từ: <strong class="text-dark"><?php echo date('d/m/Y H:i', $s_ts); ?></strong></div>
                            <div class="adm-cell-sub">Đến: <strong class="text-dark"><?php echo date('d/m/Y H:i', $e_ts); ?></strong></div>
                        </td>
                        <td class="col-num"><?php echo $sold; ?> / <?php echo $quota; ?></td>
                        <td><?php echo $badge; ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <form method="post" action="admin_flashsale.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $fid; ?>">
                                    <input type="hidden" name="ret_page" value="<?php echo $page; ?>">
                                    <?php if ($row['trang_thai'] === 'Active'): ?>
                                        <button type="submit" class="adm-icon-btn more" title="Tạm dừng" aria-label="Tạm dừng"><i class="bi bi-pause-fill"></i></button>
                                    <?php else: ?>
                                        <button type="submit" class="adm-icon-btn ok" title="Bật lại" aria-label="Bật lại"><i class="bi bi-play-fill"></i></button>
                                    <?php endif; ?>
                                </form>
                                <a class="adm-icon-btn view" href="detail.php?id=<?php echo (int)$row['ma_tour']; ?>" target="_blank" rel="noopener" title="Xem tour trên website (tab mới)" aria-label="Xem tour"><i class="bi bi-eye"></i></a>
                                <button type="button" class="adm-icon-btn edit js-edit-fs" title="Sửa" aria-label="Sửa"
                                        data-id="<?php echo $fid; ?>"
                                        data-tour="<?php echo (int)$row['ma_tour']; ?>"
                                        data-price="<?php echo (int)round((float)$row['gia_khuyen_mai']); ?>"
                                        data-quota="<?php echo $quota; ?>"
                                        data-sold="<?php echo $sold; ?>"
                                        data-start="<?php echo date('Y-m-d\TH:i', $s_ts); ?>"
                                        data-end="<?php echo date('Y-m-d\TH:i', $e_ts); ?>"><i class="bi bi-pencil-square"></i></button>
                                <form method="post" action="admin_flashsale.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $fid; ?>">
                                    <input type="hidden" name="ret_page" value="<?php echo $page; ?>">
                                    <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa" data-adm-confirm="Bạn có chắc chắn muốn xóa tour giờ chót của" data-adm-name="<?php echo htmlspecialchars($row['ten_tour']); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span><?php echo $total > 0 ? 'Hiển thị ' . ($offset + 1) . '–' . ($offset + count($rows)) . ' / tổng ' . $total . ' chương trình' : 'Tổng 0 chương trình'; ?></span>
            <?php echo adm_pagination($page, $total_pages, []); ?>
        </div>
    </div>
</main>

<!-- Hộp thêm / sửa -->
<div class="modal fade" id="fsModal" tabindex="-1" aria-labelledby="fsModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;">
            <form method="post" action="admin_flashsale.php" id="fsForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="fsModalTitle">Thêm tour giờ chót</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <?php if (isset($errors['_form'])): ?><div class="adm-alert-error"><?php echo htmlspecialchars($errors['_form']); ?></div><?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="action" id="fsAction" value="create">
                    <input type="hidden" name="id" id="fsId" value="0">
                    <input type="hidden" name="ret_page" value="<?php echo $page; ?>">

                    <div class="mb-3">
                        <label class="adm-label required" for="fsTour">Tour áp dụng</label>
                        <select class="form-select<?php echo isset($errors['tour_id']) ? ' is-invalid' : ''; ?>" id="fsTour" name="tour_id">
                            <option value="" data-price="0">-- Chọn tour --</option>
                            <?php foreach ($tours_arr as $t):
                                $reg_prefix = !empty($t['mien']) ? '[Miền ' . $t['mien'] . '] ' : ''; ?>
                                <option value="<?php echo (int)$t['ma_tour']; ?>" data-price="<?php echo (int)round((float)$t['gia']); ?>" <?php echo (string)$form['tour_id'] === (string)$t['ma_tour'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($reg_prefix . $t['ten_tour']); ?> (<?php echo number_format((float)$t['gia'], 0, ',', '.'); ?>đ)</option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['tour_id'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['tour_id']); ?></div><?php endif; ?>
                        <div class="adm-help d-none" id="fsTourLock">Tour này đã có khách đặt theo giá giờ chót nên không thể đổi sang tour khác.</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-7">
                            <label class="adm-label required" for="fsPrice">Giá ưu đãi (VNĐ)</label>
                            <input type="text" class="form-control<?php echo isset($errors['discount_price']) ? ' is-invalid' : ''; ?>" id="fsPrice" name="discount_price" inputmode="numeric" autocomplete="off" value="<?php echo htmlspecialchars($form['discount_price']); ?>" placeholder="2.500.000">
                            <?php if (isset($errors['discount_price'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['discount_price']); ?></div><?php endif; ?>
                            <div class="adm-help" id="fsPct">Phải thấp hơn giá gốc của tour.</div>
                        </div>
                        <div class="col-sm-5">
                            <label class="adm-label required" for="fsQuota">Số suất</label>
                            <input type="number" class="form-control<?php echo isset($errors['quota']) ? ' is-invalid' : ''; ?>" id="fsQuota" name="quota" min="1" value="<?php echo htmlspecialchars($form['quota']); ?>">
                            <?php if (isset($errors['quota'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['quota']); ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="adm-label required" for="fsStart">Bắt đầu</label>
                            <input type="datetime-local" class="form-control<?php echo isset($errors['sale_start']) ? ' is-invalid' : ''; ?>" id="fsStart" name="sale_start" value="<?php echo htmlspecialchars($form['sale_start']); ?>">
                            <?php if (isset($errors['sale_start'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['sale_start']); ?></div><?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="adm-label required" for="fsEnd">Kết thúc</label>
                            <input type="datetime-local" class="form-control<?php echo isset($errors['sale_end']) ? ' is-invalid' : ''; ?>" id="fsEnd" name="sale_end" value="<?php echo htmlspecialchars($form['sale_end']); ?>">
                            <?php if (isset($errors['sale_end'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['sale_end']); ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var modalEl = document.getElementById('fsModal');
    var modal = new bootstrap.Modal(modalEl);
    var $ = function (id) { return document.getElementById(id); };
    var title = $('fsModalTitle'), action = $('fsAction'), idEl = $('fsId'), tour = $('fsTour'),
        price = $('fsPrice'), quota = $('fsQuota'), start = $('fsStart'), end = $('fsEnd'), pct = $('fsPct'), lock = $('fsTourLock');
    var nowStr = <?php echo json_encode(date('Y-m-d\TH:i', $now_ts)); ?>;
    var minEnd = <?php echo json_encode($min_end); ?>;

    function fmt(v) { var d = String(v).replace(/\D/g, ''); return d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : ''; }
    function clearErrors() {
        modalEl.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); });
        modalEl.querySelectorAll('.adm-field-error, .adm-alert-error').forEach(function (e) { e.remove(); });
    }
    function updatePct() {
        var base = parseInt(tour.options[tour.selectedIndex].getAttribute('data-price') || '0', 10);
        var val = parseInt(String(price.value).replace(/\D/g, '') || '0', 10);
        pct.classList.remove('text-danger');
        if (!base) { pct.textContent = 'Phải thấp hơn giá gốc của tour (mức giảm từ 1% đến 90%).'; return; }
        if (!val) { pct.textContent = 'Giá gốc của tour: ' + fmt(base) + 'đ. Giá ưu đãi phải thấp hơn.'; return; }
        if (val >= base) { pct.textContent = 'Giá ưu đãi phải thấp hơn giá gốc (' + fmt(base) + 'đ).'; pct.classList.add('text-danger'); return; }
        var off = (1 - val / base) * 100;
        if (off < 1 || off > 90) { pct.textContent = 'Mức giảm hiện là ' + off.toFixed(1) + '%, phải nằm trong khoảng 1% đến 90%.'; pct.classList.add('text-danger'); return; }
        pct.textContent = 'Giá gốc ' + fmt(base) + 'đ · giảm khoảng ' + Math.round(off) + '%.';
    }
    function setMode(mode, sold) {
        title.textContent = mode === 'update' ? 'Sửa tour giờ chót' : 'Thêm tour giờ chót';
        action.value = mode;
        var locked = mode === 'update' && sold > 0;
        tour.classList.toggle('pe-none', locked); tour.style.background = locked ? '#F1F5F9' : '';
        tour.tabIndex = locked ? -1 : 0;
        lock.classList.toggle('d-none', !locked);
        end.min = mode === 'create' ? minEnd : '';
        updatePct();
    }
    function openAdd() {
        clearErrors(); idEl.value = '0'; tour.value = ''; price.value = ''; quota.value = '';
        start.value = nowStr; end.value = ''; setMode('create', 0); modal.show();
    }
    function openEdit(b) {
        clearErrors(); idEl.value = b.getAttribute('data-id'); tour.value = b.getAttribute('data-tour');
        price.value = fmt(b.getAttribute('data-price')); quota.value = b.getAttribute('data-quota');
        start.value = b.getAttribute('data-start'); end.value = b.getAttribute('data-end');
        setMode('update', parseInt(b.getAttribute('data-sold') || '0', 10)); modal.show();
    }
    $('btnAddFs').addEventListener('click', openAdd);
    document.querySelectorAll('.js-edit-fs').forEach(function (b) { b.addEventListener('click', function () { openEdit(b); }); });
    price.addEventListener('input', function () { this.value = fmt(this.value); updatePct(); });
    tour.addEventListener('change', updatePct);
    modalEl.addEventListener('shown.bs.modal', function () { if (!tour.classList.contains('pe-none')) { tour.focus(); } else { price.focus(); } });

    // Kiểm tra nhanh phía trình duyệt (server vẫn kiểm tra lại toàn bộ)
    function fieldMsg(el, msg) {
        var b = el.parentNode.querySelector('.js-fs-err');
        if (!msg) { if (b) b.remove(); el.classList.remove('is-invalid'); return true; }
        if (!b) { b = document.createElement('div'); b.className = 'adm-field-error js-fs-err'; b.setAttribute('role', 'alert'); el.parentNode.appendChild(b); }
        b.textContent = msg; el.classList.add('is-invalid'); return false;
    }
    $('fsForm').addEventListener('submit', function (ev) {
        var base = parseInt(tour.options[tour.selectedIndex].getAttribute('data-price') || '0', 10);
        var val = parseInt(String(price.value).replace(/\D/g, '') || '0', 10);
        var ok = true, first = null;
        function chk(el, msg) { if (!fieldMsg(el, msg)) { ok = false; if (!first) first = el; } }
        chk(tour, tour.value ? '' : 'Vui lòng chọn một tour.');
        var off = base ? (1 - val / base) * 100 : 0;
        chk(price, !val ? 'Giá ưu đãi không được để trống.' : (base && (off < 1 || off > 90) ? 'Mức giảm phải từ 1% đến 90% so với giá gốc.' : ''));
        var q = parseInt(quota.value, 10);
        chk(quota, (!q || q < 1) ? 'Số suất phải là số nguyên từ 1 trở lên.' : '');
        chk(start, start.value ? '' : 'Vui lòng chọn thời gian bắt đầu.');
        chk(end, !end.value ? 'Vui lòng chọn thời gian kết thúc.' : (start.value && end.value <= start.value ? 'Thời gian kết thúc phải sau thời gian bắt đầu.' : ''));
        if (!ok) { ev.preventDefault(); first.focus(); }
    });

    var st = <?php echo json_encode($modal_state); ?>;
    if (st.open) {
        idEl.value = st.id; setMode(st.mode, st.sold);
        if (price.value) { price.value = fmt(price.value); updatePct(); }
        modal.show();
    }
})();
</script>
</body>
</html>
