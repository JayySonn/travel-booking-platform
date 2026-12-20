<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tổng quan - Quản trị Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        .dsh-kpis { display: grid; gap: 1rem; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 1.25rem; }
        .dsh-kpi { background: #fff; border: 1px solid var(--adm-border); border-radius: var(--adm-radius); padding: 1.15rem 1.3rem; min-width: 0; }
        .dsh-kpi .l { color: var(--adm-muted); font-size: .84rem; font-weight: 600; }
        .dsh-kpi .v { font-size: 1.65rem; font-weight: 800; color: #0F172A; line-height: 1.2; margin: .25rem 0; overflow-wrap: anywhere; }
        .dsh-kpi .v.blue { color: #00558F; } .dsh-kpi .v.orange { color: #EA580C; }
        .dsh-kpi .s { color: var(--adm-muted); font-size: .8rem; }
        .dsh-card { background: #fff; border: 1px solid var(--adm-border); border-radius: var(--adm-radius); padding: 1.15rem 1.3rem; margin-bottom: 1.25rem; min-width: 0; }
        .dsh-card > h3 { display: flex; align-items: baseline; justify-content: space-between; gap: .6rem; font-size: 1rem; font-weight: 800; margin: 0 0 .9rem; color: #0F172A; }
        .dsh-card > h3 small { font-weight: 500; color: var(--adm-muted); font-size: .78rem; }
        .dsh-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        .dsh-table th { text-align: right; color: var(--adm-muted); font-size: .76rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; padding: .6rem .7rem; border-bottom: 1px solid var(--adm-border); white-space: nowrap; }
        .dsh-table th:first-child, .dsh-table td:first-child { text-align: left; }
        .dsh-table td { text-align: right; padding: .75rem .7rem; border-bottom: 1px solid #F1F5F9; font-variant-numeric: tabular-nums; }
        .dsh-table td:first-child { font-weight: 700; } .dsh-table td:first-child a { color: #0F172A; text-decoration: none; }
        .dsh-table td:first-child a:hover { color: #00558F; text-decoration: underline; }
        .dsh-table tbody tr:last-child td { border-bottom: 0; }
        .dsh-table td.z { color: #CBD5E1; } .dsh-table td.cho-hl { color: #B45309; font-weight: 700; }
        .dsh-note { margin: .8rem 0 0; color: var(--adm-muted); font-size: .8rem; }
        .dsh-cols { display: grid; gap: 1.25rem; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); align-items: stretch; }
        .dsh-cols .dsh-card { margin-bottom: 0; display: flex; flex-direction: column; }
        .dsh-chart { position: relative; height: 280px; }
        .dsh-trong { flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; color: var(--adm-muted); padding: 2rem 1rem; min-height: 200px; }
        .dsh-viec { list-style: none; margin: 0; padding: 0; }
        .dsh-viec li + li { border-top: 1px solid #F1F5F9; }
        .dsh-viec a { display: flex; align-items: center; gap: .85rem; padding: .7rem .2rem; text-decoration: none; color: var(--adm-text); }
        .dsh-viec a:hover .t { color: #00558F; }
        .dsh-viec .n { min-width: 2.2rem; text-align: center; padding: .2rem .5rem; border-radius: 8px; background: #FFF3E8; color: #C2410C; font-weight: 800; font-size: .92rem; }
        .dsh-viec .t { flex: 1; font-size: .9rem; } .dsh-viec .go { color: #94A3B8; }
        @media (max-width: 1199.98px) { .dsh-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .dsh-cols { grid-template-columns: 1fr; } .dsh-cols .dsh-card { margin-bottom: 0; } .dsh-cols { gap: 1rem; } }
        @media (max-width: 575.98px) { .dsh-kpis { grid-template-columns: 1fr; } .dsh-kpi .v { font-size: 1.45rem; } .dsh-table-wrap { overflow-x: auto; } .dsh-table { min-width: 620px; } }
        /* Hộp chọn khoảng ngày xuất báo cáo doanh thu */
        .xdt .modal-header { border-bottom: 0; padding: 1.1rem 1.4rem .2rem; }
        .xdt .modal-title { font-size: 1.15rem; font-weight: 800; color: #1a3c6e; display: flex; align-items: center; gap: .5rem; }
        .xdt .modal-title .bi { color: #16A34A; font-size: 1.3rem; }
        .xdt .modal-body { padding: .6rem 1.4rem 1rem; }
        .xdt .modal-footer { border-top: 1px solid #E2E8F0; padding: .8rem 1.4rem; gap: .5rem; }
        .xdt-mota { color: #64748B; font-size: .88rem; margin: 0 0 .9rem; }
        .xdt-nhan { font-size: .78rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .4px; margin: 0 0 .4rem; }
        .xdt-nhanh { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1rem; }
        .xdt-nhanh button { border: 1px solid #CBD5E1; background: #fff; color: #334155; border-radius: 999px; padding: .3rem .8rem; font-size: .84rem; font-weight: 600; cursor: pointer; transition: all .15s; }
        .xdt-nhanh button:hover { border-color: #0284C7; color: #0284C7; }
        .xdt-nhanh button.is-on { background: #0284C7; border-color: #0284C7; color: #fff; }
        .xdt label.form-label { font-size: .85rem; font-weight: 600; color: #334155; margin-bottom: .25rem; }
        .xdt .form-control { border-radius: 10px; border: 1.5px solid #CBD5E1; }
        .xdt .form-control:focus { border-color: #0284C7; box-shadow: 0 0 0 3px rgba(2, 132, 199, .18); }
        .xdt-loi { margin-top: .9rem; background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; border-radius: 10px; padding: .55rem .8rem; font-size: .86rem; }
        .xdt-xem { margin-top: .9rem; background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 12px; padding: .7rem .9rem; font-size: .88rem; color: #0C4A6E; }
        .xdt-xem[hidden], .xdt-loi[hidden] { display: none; }
        .xdt-xem .xdt-so { font-size: 1.05rem; font-weight: 800; }
        .xdt-xem .xdt-chi-tiet { display: flex; flex-wrap: wrap; gap: .2rem 1rem; margin-top: .3rem; font-size: .82rem; color: #075985; }
        .xdt-xem.is-trong { background: #FFFBEB; border-color: #FDE68A; color: #92400E; }
    </style>
</head>
<body>
<?php include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">

    <div class="adm-page-head">
        <div>
            <h2>Tổng quan</h2>
            <p>Xin chào, <?= dash_e($ten_qt) ?>. Dữ liệu cập nhật lúc <?= dash_e(date('H:i d/m/Y')) ?>.</p>
        </div>
        <div class="adm-head-actions">
            <button type="button" class="adm-btn adm-btn-ghost" data-bs-toggle="modal" data-bs-target="#modalXuatDt"><i class="bi bi-file-earmark-excel"></i> Xuất báo cáo doanh thu</button>
            <a class="adm-btn adm-btn-primary" href="admin_bookings.php">Xem đơn đặt tour</a>
        </div>
    </div>

    <div class="dsh-kpis">
        <div class="dsh-kpi">
            <div class="l">Doanh thu đã thu</div>
            <div class="v blue"><?= dash_e(dash_money($dt['tong'] ?? 0)) ?></div>
            <div class="s">Tháng này: <?= dash_e(dash_money($dt['thang_nay'] ?? 0)) ?></div>
        </div>
        <div class="dsh-kpi">
            <div class="l">Tổng số đơn</div>
            <div class="v"><?= (int)$tong_don ?></div>
            <div class="s">Tour, khách sạn và vé máy bay</div>
        </div>
        <div class="dsh-kpi">
            <div class="l">Đơn chờ xử lý</div>
            <div class="v"><?= (int)$tong_cho ?></div>
            <div class="s">Đang chờ xác nhận hoặc báo giá</div>
        </div>
        <div class="dsh-kpi">
            <div class="l">Tiền cần thu</div>
            <div class="v orange"><?= dash_e(dash_money($tong_can_thu)) ?></div>
            <div class="s">Đơn còn hiệu lực, chưa thanh toán</div>
        </div>
    </div>

    <section class="dsh-card" aria-label="Thống kê theo dịch vụ">
        <h3>Theo dịch vụ <small>Đã thanh toán và chưa thanh toán không tính đơn đã hủy</small></h3>
        <div class="dsh-table-wrap">
            <table class="dsh-table">
                <thead><tr><th>Dịch vụ</th><th>Tổng đơn</th><th>Chờ xử lý</th><th>Đã xác nhận</th><th>Đã hủy</th><th>Đã thanh toán</th><th>Chưa thanh toán</th></tr></thead>
                <tbody>
                <?php foreach ($dich_vu as $d): $r = $d['row']; ?>
                    <tr>
                        <td><a href="<?= dash_e($d['link']) ?>"><?= dash_e($d['ten']) ?></a></td>
                        <?php foreach (['tong' => '', 'cho' => 'cho-hl', 'da_xn' => '', 'huy' => '', 'da_tt' => '', 'chua_tt' => ''] as $k => $cls):
                            $so = (int)($r[$k] ?? 0); ?>
                            <td class="<?= $so === 0 ? 'z' : dash_e($cls) ?>"><?= $so ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="dsh-note">Tour: “Đã xác nhận” là trạng thái “Đã duyệt” trong hệ thống. Vé máy bay: “Chờ xử lý” gồm <?= (int)($ve['cho_bao_gia'] ?? 0) ?> yêu cầu chờ báo giá và <?= (int)($ve['cho_xn'] ?? 0) ?> đơn đã có giá chờ xác nhận.</p>
    </section>

    <div class="dsh-cols">
        <section class="dsh-card" aria-label="Doanh thu 14 ngày">
            <h3>Doanh thu 14 ngày gần nhất <small>Theo ngày thanh toán thành công</small></h3>
            <?php if ($chart_co_du_lieu): ?>
                <div class="dsh-chart"><canvas id="chartDoanhThu" role="img" aria-label="Biểu đồ doanh thu 14 ngày gần nhất"></canvas></div>
            <?php else: ?>
                <div class="dsh-trong">Chưa có giao dịch thanh toán thành công trong 14 ngày gần nhất.</div>
            <?php endif; ?>
        </section>

        <section class="dsh-card" aria-label="Việc cần xử lý">
            <h3>Việc cần xử lý <small><?= count($viec) ?> mục</small></h3>
            <?php if ($viec): ?>
                <ul class="dsh-viec">
                    <?php foreach ($viec as [$so, $nd, $url]): ?>
                        <li><a href="<?= dash_e($url) ?>"><span class="n"><?= (int)$so ?></span><span class="t"><?= dash_e($nd) ?></span><i class="bi bi-chevron-right go" aria-hidden="true"></i></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="dsh-trong">Không có việc cần xử lý.</div>
            <?php endif; ?>
        </section>
    </div>

</main>

<?php if ($chart_co_du_lieu): ?>
<script>
(function () {
    if (typeof Chart === 'undefined') { return; }
    var el = document.getElementById('chartDoanhThu');
    if (!el) { return; }
    var tien = function (v) { return new Intl.NumberFormat('vi-VN').format(v) + ' ₫'; };
    new Chart(el.getContext('2d'), {
        type: 'bar',
        data: { labels: <?= json_encode($chart_nhan, JSON_UNESCAPED_UNICODE) ?>, datasets: [{ label: 'Doanh thu', data: <?= json_encode($chart_gia_tri) ?>, backgroundColor: '#0284C7', borderRadius: 5, maxBarThickness: 30 }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return tien(c.parsed.y); } } } },
            scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return v >= 1000000 ? (v / 1000000) + ' tr' : (v >= 1000 ? (v / 1000) + 'k' : v); } } }, x: { grid: { display: false } } }
        }
    });
})();
</script>
<?php endif; ?>
<div class="modal fade xdt" id="modalXuatDt" tabindex="-1" aria-labelledby="tieuDeXuatDt" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:0;border-radius:18px;overflow:hidden">
            <form id="formXuatDt" action="export_revenue.php" method="get" data-hom-nay="<?= dash_e((new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d')) ?>" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title" id="tieuDeXuatDt"><i class="bi bi-file-earmark-excel-fill"></i> Xuất báo cáo doanh thu</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <p class="xdt-mota">Chọn khoảng ngày thanh toán cần báo cáo. File Excel gồm danh sách giao dịch đã thu tiền (tour, khách sạn, vé máy bay) và bảng doanh thu theo từng ngày.</p>
                    <div class="xdt-nhan">Chọn nhanh</div>
                    <div class="xdt-nhanh" role="group" aria-label="Chọn nhanh khoảng ngày">
                        <button type="button" data-khoang="hom_nay">Hôm nay</button>
                        <button type="button" data-khoang="7_ngay">7 ngày qua</button>
                        <button type="button" data-khoang="30_ngay">30 ngày qua</button>
                        <button type="button" data-khoang="thang_nay">Tháng này</button>
                        <button type="button" data-khoang="thang_truoc">Tháng trước</button>
                        <button type="button" data-khoang="nam_nay">Năm nay</button>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label" for="xdtTu">Từ ngày</label>
                            <input class="form-control" type="date" id="xdtTu" name="start_date" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="xdtDen">Đến ngày</label>
                            <input class="form-control" type="date" id="xdtDen" name="end_date" required>
                        </div>
                    </div>
                    <div class="xdt-loi" id="xdtLoi" role="alert" hidden></div>
                    <div class="xdt-xem" id="xdtXem" aria-live="polite" hidden></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="adm-btn adm-btn-primary" id="xdtNut"><i class="bi bi-download"></i> Tải file Excel</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var f = document.getElementById('formXuatDt');
    if (!f) { return; }
    var tu = document.getElementById('xdtTu'), den = document.getElementById('xdtDen');
    var loi = document.getElementById('xdtLoi'), xem = document.getElementById('xdtXem'), nut = document.getElementById('xdtNut');
    var homNay = f.getAttribute('data-hom-nay');                 // ngày hiện tại theo giờ Việt Nam do máy chủ cấp
    tu.max = homNay; den.max = homNay;
    function ngay(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
    function chuoi(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    function cong(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }
    function tien(v) { return new Intl.NumberFormat('vi-VN').format(Math.round(v)) + ' ₫'; }
    var khoang = {
        hom_nay: function (t) { return [t, t]; },
        '7_ngay': function (t) { return [cong(t, -6), t]; },
        '30_ngay': function (t) { return [cong(t, -29), t]; },
        thang_nay: function (t) { return [new Date(t.getFullYear(), t.getMonth(), 1), t]; },
        thang_truoc: function (t) { return [new Date(t.getFullYear(), t.getMonth() - 1, 1), new Date(t.getFullYear(), t.getMonth(), 0)]; },
        nam_nay: function (t) { return [new Date(t.getFullYear(), 0, 1), t]; }
    };
    var nutNhanh = Array.prototype.slice.call(f.querySelectorAll('[data-khoang]'));
    function danhDau() {
        var t = ngay(homNay);
        var daBat = false;   // hai nút có thể trùng khoảng (vd 30 ngày qua = tháng này): chỉ tô nút đầu tiên
        nutNhanh.forEach(function (b) {
            var r = khoang[b.getAttribute('data-khoang')](t);
            var trung = !daBat && chuoi(r[0]) === tu.value && chuoi(r[1]) === den.value;
            if (trung) { daBat = true; }
            b.classList.toggle('is-on', trung);
        });
    }
    function kiemTra() {
        if (!tu.value || !den.value) { return 'Vui lòng chọn đủ ngày bắt đầu và ngày kết thúc.'; }
        if (tu.value > den.value) { return 'Ngày bắt đầu không được lớn hơn ngày kết thúc.'; }
        if (den.value > homNay) { return 'Ngày kết thúc không được ở tương lai.'; }
        if ((ngay(den.value) - ngay(tu.value)) / 86400000 > 365) { return 'Khoảng ngày tối đa là 366 ngày. Vui lòng chọn khoảng ngắn hơn.'; }
        return '';
    }
    var hen = null, so = 0;
    function capNhat() {
        danhDau();
        var m = kiemTra();
        loi.hidden = !m; loi.textContent = m; nut.disabled = !!m;
        if (m) { xem.hidden = true; return; }
        xem.hidden = false; xem.className = 'xdt-xem'; xem.textContent = 'Đang kiểm tra dữ liệu...';
        clearTimeout(hen);
        var luot = ++so;
        hen = setTimeout(function () {
            fetch('export_revenue.php?xem_truoc=1&start_date=' + encodeURIComponent(tu.value) + '&end_date=' + encodeURIComponent(den.value), { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
                .then(function (j) {
                    if (luot !== so) { return; }
                    xem.textContent = '';
                    if (!j.so_giao_dich) {
                        xem.className = 'xdt-xem is-trong';
                        xem.textContent = 'Không có giao dịch thanh toán thành công trong khoảng ngày này. File tải về sẽ chỉ có phần tiêu đề.';
                        return;
                    }
                    var a = document.createElement('div'); a.className = 'xdt-so';
                    a.textContent = j.so_giao_dich + ' giao dịch · ' + tien(j.tong_tien);
                    var b = document.createElement('div'); b.className = 'xdt-chi-tiet';
                    [['Tour', 'tour'], ['Khách sạn', 'phong'], ['Vé máy bay', 've']].forEach(function (x) {
                        var o = j.theo_loai[x[1]] || { so: 0, tien: 0 };
                        var s = document.createElement('span'); s.textContent = x[0] + ': ' + tien(o.tien) + ' (' + o.so + ')';
                        b.appendChild(s);
                    });
                    xem.appendChild(a); xem.appendChild(b);
                    if (j.da_huy && j.da_huy.so > 0) {
                        var c = document.createElement('div'); c.className = 'xdt-chi-tiet';
                        c.textContent = 'Không tính ' + j.da_huy.so + ' giao dịch của đơn đã hủy (' + tien(j.da_huy.tien) + ', cần hoàn tiền).';
                        xem.appendChild(c);
                    }
                })
                .catch(function () { if (luot === so) { xem.className = 'xdt-xem'; xem.textContent = 'Không xem trước được số liệu, nhưng vẫn có thể tải file.'; } });
        }, 250);
    }
    nutNhanh.forEach(function (b) {
        b.addEventListener('click', function () {
            var r = khoang[b.getAttribute('data-khoang')](ngay(homNay));
            tu.value = chuoi(r[0]); den.value = chuoi(r[1]);
            capNhat();
        });
    });
    tu.addEventListener('change', capNhat);
    den.addEventListener('change', capNhat);
    f.addEventListener('submit', function (e) {
        if (kiemTra()) { e.preventDefault(); capNhat(); return; }
        var hop = document.getElementById('modalXuatDt');
        setTimeout(function () { if (window.bootstrap) { bootstrap.Modal.getOrCreateInstance(hop).hide(); } }, 700);   // file tải xuống, đóng hộp
    });
    document.getElementById('modalXuatDt').addEventListener('show.bs.modal', function () {
        if (!tu.value || !den.value) {   // mặc định: từ đầu tháng đến hôm nay
            var r = khoang.thang_nay(ngay(homNay));
            tu.value = chuoi(r[0]); den.value = chuoi(r[1]);
        }
        capNhat();
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
