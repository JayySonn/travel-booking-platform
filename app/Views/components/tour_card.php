<?php
/**
 * app/Views/components/tour_card.php — Thẻ tour DÙNG CHUNG (viết một lần).
 * Dùng cho: Tour giờ chót, Tour trong nước, Tour liên quan, Wishlist, Kết quả tìm kiếm, trang điểm đến...
 *
 *   $tours = tour_lay($conn, 't.mien = ?', 's', ['Nam'], 't.ma_tour DESC', 8);   // đã nạp thêm lịch khởi hành, giá, đánh giá...
 *   foreach ($tours as $t) { echo '<div class="col">' . tour_card($t) . '</div>'; }
 *   echo tour_card($t, ['bien_the' => 'chip']);    // biến thể 2: hàng chip ngày khởi hành + "Giá từ"
 *
 * Mọi số liệu hiển thị (giá, % giảm, số chỗ còn lại, ngày gần nhất) được TÍNH LẠI Ở SERVER từ CSDL, không nhận từ form.
 */
require_once APP_PATH . '/Repositories/TourRepository.php';
require_once APP_PATH . '/Services/TourSearchService.php';



function tc_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function tc_tien(int $n): string { return number_format($n, 0, ',', '.') . 'đ'; }

/** Biểu tượng + nhãn phương tiện. */
function tc_phuong_tien(?string $pt): array
{
$map = ['xe' => ['bi-bus-front', 'Ô tô'], 'may_bay' => ['bi-airplane', 'Máy bay'], 'tau' => ['bi-train-front', 'Tàu hỏa'], 'xe_may_bay' => ['bi-airplane-engines', 'Xe + Máy bay']];
return $map[$pt ?? 'xe'] ?? $map['xe'];
}

/** Ảnh dự phòng khi ảnh tour lỗi (SVG nội tuyến, không phụ thuộc mạng). */
if (!defined('TC_ANH_DU_PHONG')) {
    define('TC_ANH_DU_PHONG', "data:image/svg+xml;utf8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='640' height='420'%3E%3Crect width='100%25' height='100%25' fill='%23E2E8F0'/%3E%3Ctext x='50%25' y='50%25' fill='%2394A3B8' font-family='Arial' font-size='28' text-anchor='middle'%3EMi%E1%BB%81nT%C3%A2y Travel%3C/text%3E%3C/svg%3E");
}

/**
 * Vẽ một thẻ tour.
 * $o: 'bien_the' => 'chuan' | 'chip'; 'dem_nguoc' => bool (hiện đồng hồ đếm ngược giờ chót); 'yeu_thich' => bool (hiện nút tim).
 */
function tour_card(array $t, array $o = []): string
{
if (!isset($t['_gia'])) { $t['_gia'] = tour_gia_hien_thi($t); }
$bien_the = ($o['bien_the'] ?? 'chuan') === 'chip' ? 'chip' : 'chuan';
    $id = (int)$t['ma_tour'];
    $url = 'detail.php?id=' . $id;
    $g = $t['_gia'];
[$pt_icon, $pt_ten] = tc_phuong_tien($t['phuong_tien'] ?? 'xe');
    $mien = (string)($t['mien'] ?? '');
    $anh = (string)($t['anh_dai_dien'] ?? '');
    $ngay_dem = '';
if (!empty($t['so_ngay'])) {
    $ngay_dem = (int)$t['so_ngay'] . ' ngày' . (isset($t['so_dem']) && $t['so_dem'] !== null && $t['so_dem'] !== '' ? ' ' . (int)$t['so_dem'] . ' đêm' : '');
    } elseif (!empty($t['thoi_luong'])) {
    $ngay_dem = (string)$t['thoi_luong'];
}
$con_lai = $t['_con_lai'] ?? null;
$fl = $t['_flash'] ?? null;
$yt = array_key_exists('yeu_thich', $o) ? (bool)$o['yeu_thich'] : true;
    $da_yt = !empty($t['_da_yeu_thich']);

ob_start();
?>
<article class="tc tc-bt-<?= $bien_the ?>" data-tour="<?= $id ?>">
    <a class="tc-anh" href="<?= tc_e($url) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= tc_e($anh !== '' ? $anh : TC_ANH_DU_PHONG) ?>" alt="<?= tc_e($t['ten_tour']) ?>" loading="lazy" decoding="async" width="640" height="420"
             data-fb="<?= tc_e(TC_ANH_DU_PHONG) ?>">
        <?php if ($mien !== ''): ?><span class="tc-mien tc-mien-<?= tc_e(strtolower(strtr($mien, ['ắ' => 'a', 'ế' => 'e']))) ?>">Miền <?= tc_e($mien) ?></span><?php endif; ?>
    <?php if (!empty($o['dem_nguoc']) && $fl): ?><span class="tc-dem js-dem-nguoc" data-het="<?= tc_e(date('c', strtotime($fl['ngay_ket_thuc']))) ?>" aria-live="off" title="Thời gian còn lại của ưu đãi"><i class="bi bi-alarm-fill" aria-hidden="true"></i> <span>--:--:--</span></span><?php endif; ?>
        <?php if ($g['giam'] > 0 && !empty($o['nhan_gio_chot'])): ?><span class="tc-giam">-<?= (int)$g['giam'] ?>%<?= !empty($o['nhan_gio_chot']) ? ' GIỜ CHÓT' : '' ?></span><?php endif; ?>
        <?php if (!empty($t['noi_bat'])): ?><span class="tc-nhan"><i class="bi bi-gift-fill" aria-hidden="true"></i> <?= tc_e($t['noi_bat']) ?></span><?php endif; ?>
    </a>
    <?php if ($yt): ?>
    <button type="button" class="tc-tim js-yeu-thich<?= $da_yt ? ' is-on' : '' ?>" data-tour="<?= $id ?>" aria-pressed="<?= $da_yt ? 'true' : 'false' ?>"
            aria-label="<?= $da_yt ? 'Bỏ khỏi' : 'Thêm vào' ?> danh sách yêu thích: <?= tc_e($t['ten_tour']) ?>" title="Yêu thích">
        <i class="bi <?= $da_yt ? 'bi-heart-fill' : 'bi-heart' ?>" aria-hidden="true"></i>
    </button>
    <?php endif; ?>
    <div class="tc-than">
        <h3 class="tc-ten"><a href="<?= tc_e($url) ?>"><?= tc_e($t['ten_tour']) ?></a></h3>
        <ul class="tc-meta">
        <?php if (($t['_xp'] ?? '') !== ''): ?><li title="Điểm khởi hành"><i class="bi bi-geo-alt" aria-hidden="true"></i> <b><?= tc_e($t['_xp']) ?></b></li><?php endif; ?>
            <?php if ($ngay_dem !== ''): ?><li title="Thời gian"><i class="bi bi-calendar3" aria-hidden="true"></i> <b><?= tc_e($ngay_dem) ?></b></li><?php endif; ?>
            <?php if (($t['_tb'] ?? null) !== null): $tc_sao = round((float)$t['_tb'] * 2) / 2; /* làm tròn tới nửa sao */ ?><li class="tc-sao" title="<?= tc_e($t['_tb']) ?>/5 sao, <?= (int)$t['_sl'] ?> đánh giá"><span class="tc-sao-ds" role="img" aria-label="<?= tc_e($t['_tb']) ?> trên 5 sao"><?php for ($tc_i = 1; $tc_i <= 5; $tc_i++): ?><i class="bi <?= $tc_sao >= $tc_i ? 'bi-star-fill' : ($tc_sao >= $tc_i - 0.5 ? 'bi-star-half' : 'bi-star') ?>" aria-hidden="true"></i><?php endfor; ?></span> <span class="tc-sao-sl">(<?= (int)$t['_sl'] ?>)</span></li><?php endif; ?>
        </ul>
        <div class="tc-pt" title="Phương tiện: <?= tc_e($pt_ten) ?>">
            <span class="tc-pt-icon"><i class="bi <?= tc_e($pt_icon) ?>" aria-hidden="true"></i></span>
            <span class="tc-pt-ten"><?= tc_e($pt_ten) ?></span>
        </div>

        <?php if ($bien_the === 'chip' && !empty($t['_dep'])): ?>
            <div class="tc-chips-wrap">
            <button type="button" class="tc-chips-nut tc-chips-truoc" aria-label="Xem các ngày trước đó" hidden><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <div class="tc-chips" role="list" aria-label="Ngày khởi hành">
                    <?php foreach (array_slice($t['_dep'], 0, 8) as $d):
                        $het = ((int)$d['con_lai'] <= 0);
                    $ngay = date('d/m', strtotime($d['ngay_khoi_hanh']));
                ?>
                    <?php if ($het): ?>
                            <span class="tc-chip is-het" role="listitem" title="Đã hết chỗ"><?= tc_e($ngay) ?></span>
                        <?php else: ?>
                            <a class="tc-chip<?= (int)$d['con_lai'] <= 3 ? ' is-it' : '' ?>" role="listitem" href="<?= tc_e($url . '&ngay=' . $d['ngay_khoi_hanh']) ?>#bookingForm"
                               title="<?= tc_e(date('d/m/Y', strtotime($d['ngay_khoi_hanh']))) ?> · còn <?= (int)$d['con_lai'] ?> chỗ"><?= tc_e($ngay) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (count($t['_dep']) > 8): ?><a class="tc-chip tc-chip-them" href="<?= tc_e($url) ?>">+<?= count($t['_dep']) - 8 ?></a><?php endif; ?>
                </div>
                <button type="button" class="tc-chips-nut tc-chips-sau" aria-label="Xem các ngày tiếp theo" hidden><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
        <?php else: ?>
            <div class="tc-ngay">
                <?php if ($t['_gan_nhat']): ?>
                    <span><i class="bi bi-calendar-event" aria-hidden="true"></i> Khởi hành: <strong><?= tc_e(date('d/m/Y', strtotime($t['_gan_nhat']))) ?></strong></span>
                    <span class="tc-cho<?= ($con_lai !== null && $con_lai <= 3) ? ' is-it' : '' ?>"><?= $con_lai === 0 ? 'Hết chỗ' : 'Còn ' . (int)$con_lai . ' chỗ' ?></span>
                <?php else: ?>
                    <span><i class="bi bi-calendar-event" aria-hidden="true"></i> Khởi hành theo yêu cầu</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($fl && (int)$fl['con_suat'] > 0 && (int)$fl['con_suat'] <= 5): ?>
            <div class="tc-suat">Chỉ còn <?= (int)$fl['con_suat'] ?> suất ưu đãi</div>
        <?php endif; ?>

        <?php
        $gia_hien = ($bien_the === 'chip') ? $g['gia_tu'] : $g['gia'];
            $co_tu = ($bien_the === 'chip' || (!empty($t['_dep']) && $g['gia_tu'] < $g['gia']));
        $tiet_kiem = ($g['gia_goc'] && $g['gia_goc'] > $gia_hien) ? (int)($g['gia_goc'] - $gia_hien) : 0;
    ?>
        <div class="tc-gia-hang">
        <div class="tc-gia">
            <?php if ($co_tu): ?><small class="tc-gia-tu">Giá từ:</small><?php endif; ?>
                <?php if ($g['gia_goc']): ?>
                    <div class="tc-gia-cu"><s class="tc-gia-goc"><?= tc_tien($g['gia_goc']) ?></s><?php if ($g['giam'] > 0): ?> <span class="tc-giam-pt">-<?= (int)$g['giam'] ?>%</span><?php endif; ?></div>
            <?php endif; ?>
                <div class="tc-gia-moi"><?= tc_tien($gia_hien) ?></div>
            </div>
        <a class="tc-nut" href="<?= tc_e($url) ?>">Xem chi tiết</a>
    </div>
        <?php if ($tiet_kiem > 0): ?><div class="tc-tiet-kiem">Đã giảm <?= tc_tien($tiet_kiem) ?>/khách</div><?php endif; ?>
</div></article>
<?php
    return (string)ob_get_clean();
}

/** Chuyển địa chỉ ảnh thành giá trị an toàn cho url('...') trong CSS inline (chặn ký tự phá chuỗi). */
function banner_css_url(string $url): string
{
    $url = anh_url_css($url);   // ảnh nội bộ (image/...) → đường dẫn từ gốc website, tránh bị hiểu theo thư mục của tệp CSS
return str_replace(["'", '"', '(', ')', ' ', '\\', '<', '>', "\r", "\n"], ['%27', '%22', '%28', '%29', '%20', '%5C', '%3C', '%3E', '', ''], $url);
}
/** Mở trang (DOCTYPE, head, navbar) cho các trang đơn giản của khách: tra cứu booking, ví voucher, yêu thích, giỏ tour. */
function site_dau(string $tieu_de, string $mo_ta = ''): void
{
    global $conn;
    header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= tc_e($tieu_de) ?> - MIỀN TÂY Travel</title>
    <?php if ($mo_ta !== ''): ?><meta name="description" content="<?= tc_e($mo_ta) ?>"><?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php $anh_bn = banner_tour_url($conn); if ($anh_bn !== ''): ?><style>:root { --ds-anh: url('<?= banner_css_url($anh_bn) ?>'); }</style><?php endif; ?>
</head>
<body class="trang-phu">
<?php include VIEW_PATH . '/layouts/navbar.php';
}

/** Đóng trang: chân trang (bản tin, footer, modal, site.js) + Bootstrap JS. */
function site_cuoi(): void
{
    global $conn;
    include VIEW_PATH . '/layouts/footer.php';
    ?><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}

/** Trạng thái rỗng thân thiện, dùng chung cho các danh sách thẻ tour. */
function tour_rong(string $tieu_de = 'Chưa có tour phù hợp', string $mo_ta = 'Hãy thử bỏ bớt bộ lọc hoặc xem các tour khác của chúng tôi.', string $url = 'list_tours.php', string $nhan = 'Xem tất cả tour'): string
{
    return '<div class="tc-rong" role="status"><i class="bi bi-compass" aria-hidden="true"></i><h3>' . tc_e($tieu_de) . '</h3><p>' . tc_e($mo_ta)
        . '</p><a class="tc-nut" href="' . tc_e($url) . '">' . tc_e($nhan) . '</a></div>';
}

/** Khung chờ (skeleton) khi tải danh sách. */
function tour_skeleton(int $so = 6): string
{
$h = '';
for ($i = 0; $i < $so; $i++) {
        $h .= '<div class="col"><div class="tc tc-skel" aria-hidden="true"><div class="tc-anh"></div><div class="tc-than"><div class="sk sk-w80"></div><div class="sk sk-w60"></div><div class="sk sk-w40"></div><div class="sk sk-w70"></div></div></div></div>';
    }
    return $h;
}

/**
 * Hộp tìm kiếm: Điểm đến (gợi ý + số tour) · Điểm khởi hành · Tháng khởi hành (chỉ tháng có tour) · chip mức giá.
 * Gửi GET tới $action (mặc định list_tours.php). $v: giá trị đang chọn (thường là $_GET).
 */
function tim_kiem_form(mysqli $conn, array $v = [], string $action = 'list_tours.php', string $id = 'ts'): string
{
    $q = trim((string)($v['q'] ?? ''));
$dd = max(0, (int)($v['diem_den'] ?? 0));
$xp = max(0, (int)($v['xp'] ?? 0));
    $thang = preg_match('/^\d{4}-\d{2}$/', (string)($v['thang'] ?? '')) ? (string)$v['thang'] : '';
$gia = array_key_exists((string)($v['gia'] ?? ''), tim_kiem_muc_gia()) ? (string)$v['gia'] : '';
$ten_dd = $q;
if ($dd > 0) {
        $r = tour_q($conn, 'SELECT ten_diem_den FROM diem_den WHERE ma_diem_den = ?', 'i', [$dd]);
    $ten_dd = $r[0]['ten_diem_den'] ?? '';
    if ($ten_dd === '') { $dd = 0; $ten_dd = $q; }
    }
    $ds_xp = tour_q($conn, 'SELECT d.ma_diem_khoi_hanh, d.ten_diem FROM diem_khoi_hanh d WHERE EXISTS (SELECT 1 FROM tours t WHERE t.ma_diem_khoi_hanh = d.ma_diem_khoi_hanh) ORDER BY d.ten_diem');
    // Chỉ liệt kê các tháng có lịch khởi hành chính thức còn chỗ
    $ds_thang = tour_q($conn, "SELECT DATE_FORMAT(l.ngay_khoi_hanh, '%Y-%m') AS thang, COUNT(DISTINCT l.ma_tour) AS so_tour
                               FROM lich_khoi_hanh l JOIN tours t ON t.ma_tour = l.ma_tour
                               WHERE l.do_quan_tri = 1 AND l.trang_thai = 'hoat_dong' AND l.ngay_khoi_hanh >= CURDATE() AND l.da_dat < l.so_cho
                               AND (? = 0 OR t.ma_diem_den = ?) AND (? = 0 OR t.ma_diem_khoi_hanh = ?)
                               GROUP BY thang ORDER BY thang LIMIT 12", 'iiii', [$dd, $dd, $xp, $xp]);

    ob_start();
    ?>
<form class="ts-hop js-tim-tour" action="<?= tc_e($action) ?>" method="get" role="search" aria-label="Tìm tour du lịch">
<div class="ts-luoi">
    <div class="ts-o ts-o-dd">
            <label for="<?= tc_e($id) ?>-dd"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Điểm đến</label>
            <input type="text" id="<?= tc_e($id) ?>-dd" name="q" class="ts-diem-den" value="<?= tc_e($ten_dd) ?>" maxlength="60" autocomplete="off"
                   placeholder="Bạn muốn đi đâu?" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="<?= tc_e($id) ?>-gy">
            <input type="hidden" name="diem_den" value="<?= $dd > 0 ? $dd : '' ?>">
            <ul class="ts-goi-y" id="<?= tc_e($id) ?>-gy" role="listbox" hidden></ul>
        </div>
        <div class="ts-o">
            <label for="<?= tc_e($id) ?>-xp"><i class="bi bi-pin-map-fill" aria-hidden="true"></i> Điểm khởi hành</label>
            <select id="<?= tc_e($id) ?>-xp" name="xp">
                <option value="">Tất cả điểm khởi hành</option>
                <?php foreach ($ds_xp as $r): ?>
                    <option value="<?= (int)$r['ma_diem_khoi_hanh'] ?>"<?= $xp === (int)$r['ma_diem_khoi_hanh'] ? ' selected' : '' ?>><?= tc_e($r['ten_diem']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ts-o">
            <label for="<?= tc_e($id) ?>-thang"><i class="bi bi-calendar-event-fill" aria-hidden="true"></i> Tháng khởi hành</label>
            <select id="<?= tc_e($id) ?>-thang" name="thang">
                <option value=""><?= $ds_thang ? 'Tất cả các tháng' : 'Chưa có lịch khởi hành cố định' ?></option>
                <?php foreach ($ds_thang as $r): [$y, $m] = explode('-', $r['thang']); ?>
                    <option value="<?= tc_e($r['thang']) ?>"<?= $thang === $r['thang'] ? ' selected' : '' ?>>Tháng <?= (int)$m ?>/<?= tc_e($y) ?> (<?= (int)$r['so_tour'] ?> tour)</option>
                <?php endforeach; ?>
            </select>
    </div>
        <button type="submit" class="ts-nut"><i class="bi bi-search" aria-hidden="true"></i> Tìm tour</button>
    </div>
<fieldset class="ts-gia">
        <legend>Ngân sách</legend>
        <?php foreach (tim_kiem_muc_gia() as $val => $nhan): ?>
            <label class="ts-chip-gia"><input type="radio" name="gia" value="<?= tc_e($val) ?>"<?= $gia === $val ? ' checked' : '' ?>><span><?= tc_e($nhan) ?></span></label>
    <?php endforeach; ?>
        <?php if ($gia !== ''): ?><button type="button" class="ts-bo-gia" onclick="this.form.querySelectorAll('input[name=gia]').forEach(function(r){r.checked=false;});this.hidden=true;">Bỏ chọn</button><?php endif; ?>
    </fieldset>
</form>
<?php
    return (string)ob_get_clean();
}

/** HTML vùng kết quả: số lượng, chip bộ lọc, lưới thẻ tour, phân trang hoặc trạng thái rỗng. */
function tour_loc_html(mysqli $conn, array $f, array $kq, string $trang_url = 'list_tours.php'): string
{
    $chips = tour_loc_nhan($conn, $f);
    ob_start();
    ?>
<div class="kq-dau" aria-live="polite">
<p class="kq-dem"><?php if ($kq['tong'] > 0): ?>Tìm thấy <strong><?= (int)$kq['tong'] ?></strong> tour phù hợp<?php else: ?>Không tìm thấy tour nào<?php endif; ?></p>
    <?php if ($chips): ?>
        <div class="kq-chips">
            <?php foreach ($chips as $c): ?>
                <a class="kq-chip" href="<?= tc_e($trang_url . ($c['qs'] !== '' ? '?' . $c['qs'] : '')) ?>" title="Bỏ bộ lọc này"><?= tc_e($c['nhan']) ?> <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">Bỏ bộ lọc</span></a>
        <?php endforeach; ?>
            <a class="kq-xoa" href="<?= tc_e($trang_url) ?>">Xóa tất cả</a>
        </div>
    <?php endif; ?>
</div>
<?php if ($kq['tours']): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 kq-luoi">
        <?php foreach ($kq['tours'] as $t): ?><div class="col"><?= tour_card($t) ?></div><?php endforeach; ?>
    </div>
    <?php if ($kq['tong_trang'] > 1): ?>
        <nav class="kq-trang" aria-label="Phân trang kết quả">
            <ul class="pagination justify-content-center">
                <?php
                $cur = $kq['trang']; $last = $kq['tong_trang'];
                $link = fn(int $n) => $trang_url . '?' . tour_loc_qs($f, ['page' => $n]);
                ?>
                <li class="page-item<?= $cur <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= tc_e($link(max(1, $cur - 1))) ?>" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a></li>
                <?php for ($i = 1; $i <= $last; $i++): if ($i === 1 || $i === $last || abs($i - $cur) <= 2): ?>
                <li class="page-item<?= $i === $cur ? ' active' : '' ?>"><a class="page-link" href="<?= tc_e($link($i)) ?>"<?= $i === $cur ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
                <?php elseif (abs($i - $cur) === 3): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; endfor; ?>
                <li class="page-item<?= $cur >= $last ? ' disabled' : '' ?>"><a class="page-link" href="<?= tc_e($link(min($last, $cur + 1))) ?>" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a></li>
            </ul>
        </nav>
<?php endif; ?>
<?php else: ?>
    <?= tour_rong('Chưa có tour phù hợp với lựa chọn của bạn', 'Hãy thử bỏ bớt bộ lọc, đổi tháng khởi hành hoặc chọn điểm đến khác. Chúng tôi cũng có thể tư vấn lịch trình riêng cho bạn.', $trang_url, 'Xóa bộ lọc') ?>
    <?php $goi_y = tour_lay($conn, '1=1', '', [], 't.ma_tour DESC', 3); if ($goi_y): ?>
        <h3 class="kq-goi-y">Có thể bạn quan tâm</h3>
        <div class="row row-cols-1 row-cols-md-3 g-4"><?php foreach ($goi_y as $t): ?><div class="col"><?= tour_card($t) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
<?php endif; ?>
<?php
    return (string)ob_get_clean();
}if (!function_exists('dat_tour_thanh_buoc')) {
    function dat_tour_thanh_buoc(int $hien_tai, array $lien_ket = []): string
    {
    $buoc = [1 => ['Chọn ngày', 'bi-calendar-check'], 2 => ['Nhập thông tin', 'bi-journal-text'], 3 => ['Thanh toán', 'bi-credit-card'], 4 => ['Hoàn tất', 'bi-check2-circle']];
    $h = '<ol class="dt-buoc" aria-label="Các bước đặt tour">';
        foreach ($buoc as $i => [$ten, $icon]) {
            $cls = $i < $hien_tai ? 'is-xong' : ($i === $hien_tai ? 'is-dang' : '');
            $noi = '<span class="dt-buoc-tron"><i class="bi ' . ($i < $hien_tai ? 'bi-check-lg' : $icon) . '" aria-hidden="true"></i></span><span class="dt-buoc-ten">' . tc_e($ten) . '</span>';
            $noi = (isset($lien_ket[$i]) && $i < $hien_tai)
                ? '<a href="' . tc_e($lien_ket[$i]) . '" title="Quay lại bước ' . $i . '">' . $noi . '</a>'
                : '<span class="dt-buoc-nd">' . $noi . '</span>';
        $h .= '<li class="dt-buoc-o ' . $cls . '"' . ($i === $hien_tai ? ' aria-current="step"' : '') . '>' . $noi . '</li>';
    }
        return $h . '</ol>';
    }
}
