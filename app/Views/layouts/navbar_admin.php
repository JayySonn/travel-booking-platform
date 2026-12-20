<?php
/*
 * navbar_admin.php - Khung quản trị dùng chung: THANH MENU NGANG phía trên + thanh tiêu đề/breadcrumb
 * + thông báo (toast) + hộp xác nhận xóa.
 *
 * Cách dùng trong MỌI trang admin (đặt ngay sau thẻ <body>, SAU khi các lệnh header()/redirect đã xử lý):
 *     <?php $adm_title = 'Quản lý Tour'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
 *     <main class="adm-page"> ... </main>
 * Tùy chọn trước khi include:
 *     $adm_title  : tiêu đề trang (mặc định lấy theo tên file)
 *     $adm_crumbs : mảng breadcrumb thêm vào cuối, dạng ['Nhãn' => 'url' hoặc null]
 *
 * Quy ước nút trong bảng (xem assets/css/style.css, khối ADMIN DESIGN SYSTEM):
 *     Thêm  -> <a class="adm-btn adm-btn-add">   đặt ở .adm-page-head (góc phải tiêu đề)
 *     Xem   -> <a class="adm-icon-btn view">     Sửa -> <a class="adm-icon-btn edit">
 *     Xóa   -> <button class="adm-icon-btn delete" data-adm-confirm="..." data-adm-name="...">
 */
$adm_current = basename($_SERVER['SCRIPT_NAME'] ?? '');

// Trang con -> mục menu tương ứng (để tô sáng đúng mục)
$adm_alias = [
    'admin_add_tour.php'     => 'admin_list_tours.php',
    'admin_edit_tour.php'    => 'admin_list_tours.php',
    'admin_tour_images.php'  => 'admin_list_tours.php',
    'admin_edit_news.php'    => 'admin_news.php',
];
$adm_active = $adm_alias[$adm_current] ?? $adm_current;

// Nhóm menu: [nhãn nhóm, icon nhóm, [ [file, icon, nhãn], ... ]]. Chỉ hiện mục có file PHP thực sự tồn tại.
$adm_groups_def = [
    ['Tổng quan', 'bi-speedometer2', [
        ['admin_dashboard.php', 'bi-graph-up-arrow', 'Thống kê'],
    ]],
    ['Bán hàng', 'bi-cart-check', [
        ['admin_bookings.php', 'bi-cart-check', 'Đơn đặt tour'],
        ['admin_payments.php', 'bi-wallet2', 'Lịch sử thanh toán'],
        ['admin_hoan_tien.php', 'bi-arrow-counterclockwise', 'Hủy tour & hoàn tiền'],
        ['admin_tour_operations.php', 'bi-bus-front', 'Điều hành tour'],
    ]],
    ['Sản phẩm', 'bi-geo-alt', [
        ['admin_list_tours.php', 'bi-geo-alt', 'Tour du lịch'],
        ['admin_flashsale.php', 'bi-alarm', 'Tour giờ chót'],
        ['admin_lich_khoi_hanh.php', 'bi-calendar-week', 'Lịch khởi hành'],
        ['admin_danh_muc_tour.php', 'bi-diagram-3', 'Điểm đến & nhóm tour'],
        ['admin_categories.php', 'bi-tags', 'Danh mục tour'],
    ]],
    ['Khuyến mãi', 'bi-ticket-perforated', [
        ['admin_khuyen_mai.php', 'bi-ticket-perforated', 'Banner & mã giảm giá'],
    ]],
    ['Dịch vụ', 'bi-building', [
        ['admin_hotels.php', 'bi-building', 'Khách sạn & phòng'],
        ['admin_hotel_bookings.php', 'bi-door-open', 'Yêu cầu đặt phòng'],
        ['admin_flight_requests.php', 'bi-airplane', 'Yêu cầu vé máy bay'],
    ]],
    ['Nội dung', 'bi-newspaper', [
        ['admin_news.php', 'bi-newspaper', 'Tin tức & cẩm nang'],
        ['admin_reviews.php', 'bi-star-half', 'Bình luận'],
        ['admin_contacts.php', 'bi-inbox', 'Hộp thư liên hệ'],
    ]],
    ['Hệ thống', 'bi-gear', [
        ['admin_nhat_ky.php', 'bi-journal-text', 'Nhật ký hoạt động'],
        ['admin_email.php', 'bi-envelope-at', 'Nhật ký email'],
    ]],
];

// Tiêu đề mặc định theo file
$adm_titles = [
    'admin_dashboard.php' => 'Thống kê tổng quan', 'admin_bookings.php' => 'Đơn đặt tour', 'admin_payments.php' => 'Lịch sử thanh toán', 'admin_hoan_tien.php' => 'Hủy tour & hoàn tiền',
    'admin_tour_operations.php' => 'Điều hành tour', 'admin_hotel_bookings.php' => 'Yêu cầu đặt phòng', 'admin_flight_requests.php' => 'Yêu cầu vé máy bay',
    'admin_list_tours.php' => 'Tour du lịch', 'admin_add_tour.php' => 'Thêm tour mới', 'admin_edit_tour.php' => 'Chỉnh sửa tour',
    'admin_tour_images.php' => 'Thư viện ảnh tour', 'admin_flashsale.php' => 'Tour giờ chót', 'admin_categories.php' => 'Danh mục tour', 'admin_lich_khoi_hanh.php' => 'Lịch khởi hành', 'admin_danh_muc_tour.php' => 'Điểm đến & nhóm tour', 'admin_khuyen_mai.php' => 'Banner & mã giảm giá',
    'admin_hotels.php' => 'Khách sạn & phòng', 'admin_news.php' => 'Tin tức & cẩm nang', 'admin_edit_news.php' => 'Chỉnh sửa tin tức',
    'admin_reviews.php' => 'Bình luận', 'admin_contacts.php' => 'Hộp thư liên hệ',
    'admin_nhat_ky.php' => 'Nhật ký hoạt động', 'admin_email.php' => 'Nhật ký email',
];
if (!isset($adm_title) || $adm_title === '') {
    $adm_title = $adm_titles[$adm_current] ?? 'Quản trị';
}

// Số lượng việc cần xử lý (chỉ đọc; bỏ qua nếu không có kết nối hoặc chưa có bảng)
$adm_badges = [];
// Số việc cần xử lý của từng mục (dùng chung với admin_dem_viec.php, nơi cập nhật huy hiệu định kỳ không cần tải lại trang)
require_once APP_PATH . '/Services/AdminBadgeService.php';
if (isset($conn) && $conn instanceof mysqli) {
    foreach (adm_dem_viec($conn) as $file => $so_viec) {
        if ($so_viec > 0) { $adm_badges[$file] = $so_viec; }
    }
}

// Lọc mục theo file tồn tại, tính nhóm đang active + tổng huy hiệu của nhóm
$adm_groups = [];
$adm_group = ''; $adm_group_label = ''; $adm_group_url = '';
foreach ($adm_groups_def as $g) {
    $items = [];
    foreach ($g[2] as $it) {
        if (!is_file(BASE_PATH . '/' . $it[0])) { continue; }
        $items[] = $it;
    }
    if (!$items) { continue; }
    $active = false; $sum = 0;
    foreach ($items as $it) {
        if ($it[0] === $adm_active) { $active = true; $adm_group = $g[0]; $adm_group_label = $it[2]; $adm_group_url = $it[0]; }
        $sum += $adm_badges[$it[0]] ?? 0;
    }
    $adm_groups[] = ['label' => $g[0], 'icon' => $g[1], 'items' => $items, 'active' => $active, 'count' => $sum];
}

// Thông báo flash + tham số ?msg= cũ của các trang
$adm_toasts = function_exists('flash_pop') ? flash_pop() : [];
$adm_legacy = [
    'success' => ['success', 'Thao tác thành công.'], 'added' => ['success', 'Đã thêm mới thành công.'],
    'updated' => ['success', 'Đã cập nhật thành công.'], 'deleted' => ['success', 'Đã xóa thành công.'],
    'error'   => ['danger', 'Thao tác không thành công. Vui lòng thử lại.'],
];
if (isset($_GET['msg']) && is_string($_GET['msg']) && isset($adm_legacy[$_GET['msg']])) {
    $adm_toasts[] = ['type' => $adm_legacy[$_GET['msg']][0], 'message' => $adm_legacy[$_GET['msg']][1]];
}

$adm_user = htmlspecialchars((string)($_SESSION['admin_user'] ?? 'Quản trị viên'), ENT_QUOTES, 'UTF-8');

/** Phân trang chuẩn cho admin. $params = các tham số lọc cần giữ lại trên URL (không gồm page). */
if (!function_exists('adm_pagination')) {
    function adm_pagination(int $page, int $total_pages, array $params = []): string
    {
        if ($total_pages <= 1) { return ''; }
        $url = function (int $p) use ($params) {
            $q = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
            if ($p > 1) { $q['page'] = $p; }
            return '?' . http_build_query($q);
        };
        $from = max(1, $page - 2); $to = min($total_pages, $page + 2);
        $h = '<nav aria-label="Phân trang"><ul class="pagination adm-pagination mb-0">';
        $h .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . htmlspecialchars($url(max(1, $page - 1))) . '" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a></li>';
        if ($from > 1) { $h .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($url(1)) . '">1</a></li>'; if ($from > 2) { $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>'; } }
        for ($i = $from; $i <= $to; $i++) {
            $h .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="' . htmlspecialchars($url($i)) . '"' . ($i === $page ? ' aria-current="page"' : '') . '>' . $i . '</a></li>';
        }
        if ($to < $total_pages) { if ($to < $total_pages - 1) { $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>'; } $h .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($url($total_pages)) . '">' . $total_pages . '</a></li>'; }
        $h .= '<li class="page-item' . ($page >= $total_pages ? ' disabled' : '') . '"><a class="page-link" href="' . htmlspecialchars($url(min($total_pages, $page + 1))) . '" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a></li>';
        return $h . '</ul></nav>';
    }
}

/** Nhãn trạng thái chuẩn: adm_badge('success'|'warning'|'danger'|'info'|'muted'|'primary', 'Nội dung', 'bi-icon'). */
if (!function_exists('adm_badge')) {
    function adm_badge(string $tone, string $text, string $icon = ''): string
    {
        $tones = ['success', 'warning', 'danger', 'info', 'muted', 'primary'];
        $tone = in_array($tone, $tones, true) ? $tone : 'muted';
        return '<span class="adm-badge adm-badge-' . $tone . '">' . ($icon !== '' ? '<i class="bi ' . htmlspecialchars($icon) . '"></i>' : '') . htmlspecialchars($text) . '</span>';
    }
}
?>
<script>document.body.classList.add('adm-body');</script>

<header class="adm-header">
    <div class="adm-header-inner">
        <a class="adm-brand" href="admin_dashboard.php" aria-label="Trang quản trị Miền Tây Travel">
            <span class="adm-brand-logo"><img src="image/giao-dien/giao-dien-6469dbfb8a.png" width="34" height="34" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><i class="bi bi-compass-fill" hidden></i></span>
            <span class="adm-brand-text"><strong>MIỀNTÂY <em>TRAVEL</em></strong><small>Admin Panel</small></span>
        </a>

        <button type="button" class="adm-burger" id="admBurger" aria-label="Mở menu quản trị" aria-controls="admNav" aria-expanded="false"><i class="bi bi-list"></i></button>

        <nav class="adm-nav" id="admNav" aria-label="Menu quản trị">
            <ul class="adm-nav-list">
                <?php foreach ($adm_groups as $gi => $g):
                    $single = (count($g['items']) === 1);
                    $gid = 'admDd' . $gi; ?>
                    <?php if ($single): $it = $g['items'][0]; ?>
                        <li class="adm-nav-item">
                            <a class="adm-nav-link<?php echo $g['active'] ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($it[0]); ?>"<?php echo $g['active'] ? ' aria-current="page"' : ''; ?>>
                                <i class="bi <?php echo htmlspecialchars($g['icon']); ?>"></i><span><?php echo htmlspecialchars($g['label']); ?></span>
                                <?php if (!empty($g['count'])): ?><span class="adm-count" title="Cần xử lý"><?php echo (int)$g['count']; ?></span><?php endif; ?>
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="adm-nav-item has-dd">
                            <button type="button" class="adm-nav-link adm-nav-toggle<?php echo $g['active'] ? ' active' : ''; ?>" aria-expanded="false" aria-controls="<?php echo $gid; ?>">
                                <i class="bi <?php echo htmlspecialchars($g['icon']); ?>"></i><span><?php echo htmlspecialchars($g['label']); ?></span>
                                <?php if (!empty($g['count'])): ?><span class="adm-count" title="Cần xử lý"><?php echo (int)$g['count']; ?></span><?php endif; ?>
                                <i class="bi bi-chevron-down adm-caret" aria-hidden="true"></i>
                            </button>
                            <ul class="adm-dropdown" id="<?php echo $gid; ?>">
                                <?php foreach ($g['items'] as $it): $is_active = ($it[0] === $adm_active); ?>
                                    <li><a class="adm-dd-link<?php echo $is_active ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($it[0]); ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
                                        <i class="bi <?php echo htmlspecialchars($it[1]); ?>"></i><span><?php echo htmlspecialchars($it[2]); ?></span>
                                        <?php if (!empty($adm_badges[$it[0]])): ?><span class="adm-count" title="Cần xử lý"><?php echo (int)$adm_badges[$it[0]]; ?></span><?php endif; ?>
                                    </a></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="adm-header-right">
            <a class="adm-hdr-link" href="index.php" target="_blank" rel="noopener" title="Xem website"><i class="bi bi-globe2"></i><span>Xem website</span></a>
            <div class="adm-nav-item adm-user-menu has-dd">
                <button type="button" class="adm-user-btn adm-nav-toggle" aria-expanded="false" aria-controls="admUserDd" aria-label="Tài khoản <?php echo $adm_user; ?>">
                    <span class="adm-user-avatar"><i class="bi bi-person-fill"></i></span>
                    <span class="adm-user-name"><?php echo $adm_user; ?></span>
                    <i class="bi bi-chevron-down adm-caret" aria-hidden="true"></i>
                </button>
                <ul class="adm-dropdown align-right" id="admUserDd">
                    <li class="adm-dd-head"><strong><?php echo $adm_user; ?></strong><small>Quản trị viên</small></li>
                    <li><a class="adm-dd-link" href="index.php" target="_blank" rel="noopener"><i class="bi bi-globe2"></i><span>Xem website</span></a></li>
                    <li><a class="adm-dd-link adm-dd-danger" href="logout.php?to=admin" data-adm-confirm="Bạn muốn đăng xuất khỏi trang quản trị?" data-adm-title="Đăng xuất" data-adm-ok="Đăng xuất" data-adm-tone="primary"><i class="bi bi-box-arrow-left"></i><span>Đăng xuất</span></a></li>
                </ul>
            </div>
        </div>
    </div>
</header>

<?php if (empty($adm_hide_pagebar)): ?>
<div class="adm-pagebar">
    <nav aria-label="Breadcrumb"><ol class="adm-crumbs">
        <li><a href="admin_dashboard.php">Admin</a></li>
        <?php if ($adm_group !== '' && $adm_active !== 'admin_dashboard.php'): ?><li><?php echo htmlspecialchars($adm_group); ?></li>
            <?php if ($adm_current !== $adm_active): ?><li><a href="<?php echo htmlspecialchars($adm_group_url); ?>"><?php echo htmlspecialchars($adm_group_label); ?></a></li><?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($adm_crumbs) && is_array($adm_crumbs)): foreach ($adm_crumbs as $label => $link): ?>
            <li><?php if ($link): ?><a href="<?php echo htmlspecialchars($link); ?>"><?php echo htmlspecialchars($label); ?></a><?php else: echo htmlspecialchars($label); endif; ?></li>
        <?php endforeach; endif; ?>
        <li aria-current="page"><?php echo htmlspecialchars($adm_title); ?></li>
    </ol></nav>
    <h1 class="adm-pagebar-h1"><?php echo htmlspecialchars($adm_title); ?></h1>
</div>
<?php endif; ?>

<div class="adm-toast-wrap" id="admToasts" role="status" aria-live="polite"></div>

<div class="adm-confirm" id="admConfirm" hidden>
    <div class="adm-confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="admConfirmTitle" aria-describedby="admConfirmMsg">
        <div class="adm-confirm-icon" id="admConfirmIcon"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <h2 class="adm-confirm-title" id="admConfirmTitle">Xác nhận xóa</h2>
        <p class="adm-confirm-msg" id="admConfirmMsg"></p>
        <div class="adm-confirm-actions">
            <button type="button" class="adm-btn adm-btn-ghost" id="admConfirmCancel">Hủy</button>
            <button type="button" class="adm-btn adm-btn-danger" id="admConfirmOk"><i class="bi bi-trash"></i> Xóa</button>
        </div>
    </div>
</div>

<script>
(function () {
    var body = document.body;
    var burger = document.getElementById('admBurger');
    var nav = document.getElementById('admNav');
    var DESKTOP = window.matchMedia('(min-width: 1400px)');

    // ── Menu ngang: dropdown mở bằng chuột (click/hover) và bàn phím ──
    var menus = Array.prototype.slice.call(document.querySelectorAll('.adm-header .has-dd'));
    var hoverTimer = null;

    function toggleOf(item) { return item.querySelector(':scope > .adm-nav-toggle'); }
    function ddOf(item) { return item.querySelector(':scope > .adm-dropdown'); }
    function placeDropdown(item) {
        var dd = ddOf(item); if (!dd || !DESKTOP.matches) { return; }
        dd.classList.remove('align-right');
        var r = dd.getBoundingClientRect();
        if (r.right > window.innerWidth - 8) { dd.classList.add('align-right'); }
        else if (item.classList.contains('adm-user-menu')) { dd.classList.add('align-right'); }
    }
    function setOpen(item, open) {
        item.classList.toggle('open', open);
        var t = toggleOf(item); if (t) { t.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        if (open) { placeDropdown(item); }
    }
    function closeAll(except) { menus.forEach(function (m) { if (m !== except) { setOpen(m, false); } }); }
    function focusables(item) { return Array.prototype.slice.call(item.querySelectorAll('.adm-dropdown a')); }

    menus.forEach(function (item) {
        var t = toggleOf(item);
        t.addEventListener('click', function (e) {
            e.stopPropagation();
            var willOpen = !item.classList.contains('open');
            closeAll(item); setOpen(item, willOpen);
        });
        t.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault(); e.stopPropagation(); closeAll(item); setOpen(item, true);
                var f = focusables(item); if (f.length) { (e.key === 'ArrowUp' ? f[f.length - 1] : f[0]).focus(); }
            } else if (e.key === 'Escape') { setOpen(item, false); }
        });
        item.addEventListener('keydown', function (e) {
            var f = focusables(item); var idx = f.indexOf(document.activeElement);
            if (idx < 0) { return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); f[(idx + 1) % f.length].focus(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); f[(idx - 1 + f.length) % f.length].focus(); }
            else if (e.key === 'Home') { e.preventDefault(); f[0].focus(); }
            else if (e.key === 'End') { e.preventDefault(); f[f.length - 1].focus(); }
            else if (e.key === 'Escape') { e.preventDefault(); setOpen(item, false); t.focus(); }
        });
        item.addEventListener('focusout', function (e) {
            if (e.relatedTarget && !item.contains(e.relatedTarget)) { setOpen(item, false); }
        });
        // Rê chuột (chỉ thiết bị có hover + màn hình desktop)
        item.addEventListener('mouseenter', function () {
            if (!DESKTOP.matches || !window.matchMedia('(hover: hover)').matches) { return; }
            clearTimeout(hoverTimer); closeAll(item); setOpen(item, true);
        });
        item.addEventListener('mouseleave', function () {
            if (!DESKTOP.matches || !window.matchMedia('(hover: hover)').matches) { return; }
            hoverTimer = setTimeout(function () { if (!item.contains(document.activeElement) || !item.matches(':focus-within')) { setOpen(item, false); } }, 160);
        });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.adm-header .has-dd')) { closeAll(null); }
        else if (e.target.closest('.adm-dropdown a')) { closeAll(null); closeMobile(); }
    });

    // ── Hamburger (màn hình hẹp) ──
    function closeMobile() { body.classList.remove('adm-nav-open'); if (burger) { burger.setAttribute('aria-expanded', 'false'); } }
    if (burger) {
        burger.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = !body.classList.contains('adm-nav-open');
            body.classList.toggle('adm-nav-open', open); burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            closeAll(null);
        });
    }
    document.addEventListener('click', function (e) {
        if (body.classList.contains('adm-nav-open') && !e.target.closest('.adm-header')) { closeMobile(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeAll(null); closeMobile(); } });
    window.addEventListener('resize', function () { if (DESKTOP.matches) { closeMobile(); } closeAll(null); });
    // Nhóm đang chứa trang hiện tại tự mở sẵn trong menu di động
    var activeToggle = document.querySelector('.adm-nav-toggle.active');
    if (activeToggle) { activeToggle.parentNode.setAttribute('data-has-active', '1'); }

    // ── Toast ──
    var wrap = document.getElementById('admToasts');
    var icons = { success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    window.admToast = function (type, message) {
        if (!wrap) { return; }
        type = icons[type] ? type : 'info';
        var el = document.createElement('div');
        el.className = 'adm-toast adm-toast-' + type;
        var i = document.createElement('i'); i.className = 'bi ' + icons[type];
        var s = document.createElement('span'); s.textContent = message;
        var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Đóng thông báo'); b.innerHTML = '&times;';
        b.addEventListener('click', function () { el.remove(); });
        el.appendChild(i); el.appendChild(s); el.appendChild(b);
        wrap.appendChild(el);
        setTimeout(function () { el.classList.add('hide'); setTimeout(function () { el.remove(); }, 400); }, type === 'danger' ? 8000 : 4500);
    };
    var initial = <?php echo json_encode($adm_toasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    initial.forEach(function (t) { window.admToast(t.type, t.message); });

    // ── Huy hiệu "cần xử lý": tự cập nhật định kỳ, có khách đặt / báo chuyển khoản mới thì hiện thông báo ở mục tương ứng ──
    var NHAN_VIEC = <?php echo json_encode(adm_dem_viec_nhan(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var dem_cu = <?php echo json_encode((object)$adm_badges, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var trang_nay = (location.pathname.split('/').pop() || '');
    var dang_tai = false, timer_dem = null;

    function veHuyHieu(el_cha, so, truoc_caret) {
        var c = el_cha.querySelector(':scope > .adm-count');
        if (so > 0) {
            if (!c) {
                c = document.createElement('span'); c.className = 'adm-count'; c.title = 'Cần xử lý';
                var caret = truoc_caret ? el_cha.querySelector(':scope > .adm-caret') : null;
                el_cha.insertBefore(c, caret);
            }
            c.textContent = String(so);
        } else if (c) { c.remove(); }
    }
    function capNhatHuyHieu(dem) {
        Array.prototype.forEach.call(document.querySelectorAll('.adm-dropdown a.adm-dd-link'), function (a) {
            var tep = a.getAttribute('href');
            if (Object.prototype.hasOwnProperty.call(dem, tep)) { veHuyHieu(a, dem[tep] | 0, false); }
        });
        // Huy hiệu của nhóm = tổng các mục trong nhóm
        Array.prototype.forEach.call(document.querySelectorAll('.adm-nav-item.has-dd'), function (item) {
            var nut = item.querySelector(':scope > .adm-nav-toggle');
            if (!nut || nut.classList.contains('adm-user-btn')) { return; }
            var tong = 0;
            Array.prototype.forEach.call(item.querySelectorAll('.adm-dropdown .adm-count'), function (c) { tong += parseInt(c.textContent, 10) || 0; });
            veHuyHieu(nut, tong, true);
        });
    }
    function kiemTraViecMoi() {
        if (dang_tai || document.hidden || typeof fetch !== 'function') { return; }
        dang_tai = true;
        fetch('admin_dem_viec.php', { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (r.status === 401) { clearInterval(timer_dem); return null; }   // hết phiên đăng nhập: dừng hỏi
                return r.ok ? r.json() : null;
            })
            .then(function (j) {
                if (!j || !j.ok || !j.dem) { return; }
                Object.keys(j.dem).forEach(function (tep) {
                    var moi = j.dem[tep] | 0, cu = dem_cu[tep] | 0;
                    if (moi > cu && NHAN_VIEC[tep]) {
                        window.admToast('warning', 'Có ' + (moi - cu) + ' ' + NHAN_VIEC[tep] + '.' + (tep === trang_nay ? ' Tải lại trang để xem.' : ''));
                    }
                });
                dem_cu = j.dem;
                capNhatHuyHieu(j.dem);
            })
            .catch(function () { /* mất mạng tạm thời: thử lại lượt sau */ })
            .then(function () { dang_tai = false; });
    }
    timer_dem = setInterval(kiemTraViecMoi, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { kiemTraViecMoi(); } });

    // ── Hộp xác nhận (xóa / hành động nguy hiểm) ──
    var box = document.getElementById('admConfirm');
    var okBtn = document.getElementById('admConfirmOk');
    var cancelBtn = document.getElementById('admConfirmCancel');
    var msgEl = document.getElementById('admConfirmMsg');
    var titleEl = document.getElementById('admConfirmTitle');
    var iconEl = document.getElementById('admConfirmIcon');
    var pending = null, lastFocus = null;

    function openConfirm(trigger) {
        pending = trigger; lastFocus = document.activeElement;
        var name = trigger.getAttribute('data-adm-name');
        var text = trigger.getAttribute('data-adm-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
        msgEl.textContent = '';
        msgEl.appendChild(document.createTextNode(text));
        if (name) { var strong = document.createElement('strong'); strong.textContent = ' “' + name + '”'; msgEl.appendChild(strong); msgEl.appendChild(document.createTextNode('?')); }
        var tone = trigger.getAttribute('data-adm-tone') || 'danger';
        titleEl.textContent = trigger.getAttribute('data-adm-title') || 'Xác nhận xóa';
        okBtn.className = 'adm-btn ' + (tone === 'primary' ? 'adm-btn-primary' : 'adm-btn-danger');
        okBtn.innerHTML = '<i class="bi ' + (tone === 'primary' ? 'bi-check2' : 'bi-trash') + '"></i> ';
        okBtn.appendChild(document.createTextNode(trigger.getAttribute('data-adm-ok') || 'Xóa'));
        iconEl.className = 'adm-confirm-icon' + (tone === 'primary' ? ' is-primary' : '');
        box.hidden = false; body.classList.add('adm-modal-open');
        cancelBtn.focus();
    }
    function closeConfirm() { box.hidden = true; body.classList.remove('adm-modal-open'); pending = null; if (lastFocus && lastFocus.focus) { lastFocus.focus(); } }
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-adm-confirm]');
        if (!t || t.getAttribute('data-adm-bypass') === '1') { return; }
        e.preventDefault();
        openConfirm(t);
    });
    cancelBtn.addEventListener('click', closeConfirm);
    box.addEventListener('click', function (e) { if (e.target === box) { closeConfirm(); } });
    document.addEventListener('keydown', function (e) {
        if (box.hidden) { return; }
        if (e.key === 'Escape') { closeConfirm(); }
        if (e.key === 'Tab') { // giữ focus trong hộp thoại
            var f = [cancelBtn, okBtn], idx = f.indexOf(document.activeElement);
            e.preventDefault(); f[(idx + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
        }
    });
    okBtn.addEventListener('click', function () {
        var t = pending; if (!t) { return; }
        t.setAttribute('data-adm-bypass', '1'); box.hidden = true; body.classList.remove('adm-modal-open'); pending = null;
        if (t.form) { if (t.form.requestSubmit) { t.form.requestSubmit(t); } else { t.click(); } }
        else if (t.tagName === 'A' && t.href) { window.location.href = t.href; }
        else { t.click(); }
    });

    // ── Chống gửi form trùng + trạng thái đang xử lý ──
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!(f instanceof HTMLFormElement) || f.hasAttribute('data-adm-nolock')) { return; }
        if (f.getAttribute('data-adm-submitting') === '1') { e.preventDefault(); return; }
        f.setAttribute('data-adm-submitting', '1');
        var btn = e.submitter || f.querySelector('[type=submit]');
        if (btn && btn.classList) { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }
    }, true);
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-adm-submitting]').forEach(function (f) { f.removeAttribute('data-adm-submitting'); });
        document.querySelectorAll('.is-loading').forEach(function (b) { b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); });
    });
})();
</script>
