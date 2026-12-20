<?php
/**
 * admin_hoan_tien.php — Hủy đơn đã thanh toán và hoàn tiền (quản trị) cho tour, khách sạn và vé máy bay.
 *   • Yêu cầu hủy của khách (cho_duyet): Duyệt hủy + chọn số tiền hoàn, hoặc Từ chối kèm lý do.
 *   • Đơn đã duyệt hủy (cho_hoan_tien): quản trị chuyển tiền hoàn thật (VNPay / ngân hàng / tiền mặt) rồi bấm "Đã chuyển tiền hoàn".
 *   • Công ty tự hủy dịch vụ đã thanh toán, hoặc đơn đã hủy từ trước mà chưa hoàn tiền: mở bằng ?don=<mã đơn>&loai=tour|phong|ve hoặc tab "Đơn hủy chưa hoàn".
 * Mỗi bước gửi email cho khách. Logic nằm ở app/Services/RefundService.php; trang này chỉ nhận form (POST + CSRF) và hiển thị.
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_admin();
date_default_timezone_set('Asia/Ho_Chi_Minh');

const HT_PER_PAGE = 15;
/** Các tab lọc: mã => [nhãn, điều kiện trạng thái yêu cầu (null = đặc biệt)]. */
$HT_TAB = [
    'can_xu_ly' => ['Cần xử lý', [YC_CHO_DUYET, YC_CHO_HOAN]],
    YC_CHO_DUYET => ['Chờ duyệt hủy', [YC_CHO_DUYET]],
    YC_CHO_HOAN => ['Chờ chuyển tiền hoàn', [YC_CHO_HOAN]],
    YC_DA_HOAN => ['Đã hoàn tiền', [YC_DA_HOAN]],
    YC_KHONG_HOAN => ['Hủy, không hoàn', [YC_KHONG_HOAN]],
    YC_TU_CHOI => ['Đã từ chối', [YC_TU_CHOI]],
    'don_huy' => ['Đơn hủy chưa hoàn', null],
    'tat_ca' => ['Tất cả', []],
];
/** Tên hiển thị + trang xem đơn của từng loại. */
$HT_LOAI = [
    'tour' => ['Tour', 'bi-geo-alt', 'admin_bookings.php?id=%d'],
    'phong' => ['Khách sạn', 'bi-building', 'admin_hotel_bookings.php?view=%d'],
    've' => ['Vé máy bay', 'bi-airplane', 'admin_flight_requests.php?view=%d'],
];
function ht_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function ht_tien($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; }
function ht_str(array $src, string $key): string { return (isset($src[$key]) && is_string($src[$key])) ? trim($src[$key]) : ''; }
/** Dòng "chưa có yêu cầu" dựng từ một đơn (dạng hoan_tien_sql_don_chung) để quản trị tự khởi tạo hủy + hoàn tiền. */
function ht_dong_ao(array $x): array
{
    $dk = hoan_tien_du_kien((string)$x['loai'], (int)$x['id'], $x['ngay_di'], (float)$x['tong_tien']);
    return ['ma_yeu_cau' => 0, 'loai' => $x['loai'], 'ma_don' => (int)$x['id'], 'trang_thai' => 'chua_co', 'nguon' => 'quan_tri', 'ly_do' => null,
        'ten_khach_hang' => $x['ten_khach_hang'], 'so_dien_thoai' => $x['so_dien_thoai'], 'phuong_thuc_thanh_toan' => $x['phuong_thuc_thanh_toan'],
        'trang_thai_don' => $x['trang_thai'], 'trang_thai_thanh_toan' => $x['trang_thai_thanh_toan'], 'ma_dat_cho' => $x['ma_dat_cho'], 'ngay_di' => $x['ngay_di'],
        'tong_tien' => $x['tong_tien'], 'ten_dich_vu' => $x['ten_dich_vu'], 'email' => $x['email'], 'ngay_khoi_hanh' => $x['ngay_di'],
        'so_tien_da_thanh_toan' => $dk['da_thanh_toan'], 'phan_tram_chinh_sach' => $dk['phan_tram'], 'so_tien_du_kien' => $dk['so_tien'], 'so_tien_hoan' => null,
        'ghi_chu_quan_tri' => null, 'phuong_thuc_hoan' => null, 'ma_giao_dich_hoan' => null,
        'ten_chu_tk_hoan' => null, 'so_tk_hoan' => null, 'ten_ngan_hang_hoan' => null, 'ngay_tao' => null];
}

$src = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$f_tab = ht_str($src, 'tab'); if (!isset($HT_TAB[$f_tab])) { $f_tab = 'can_xu_ly'; }
$f_q = mb_substr(ht_str($src, 'q'), 0, 100, 'UTF-8');
$f_loai = isset($HT_LOAI[ht_str($src, 'loai')]) ? ht_str($src, 'loai') : '';   // lọc theo loại đơn (rỗng = tất cả); với ?don=… là loại của đơn đó
$f_don = max(0, (int)ht_str($src, 'don'));
$f_page = max(1, (int)ht_str($src, 'page'));
$back_qs = http_build_query(array_filter(['tab' => $f_tab === 'can_xu_ly' ? '' : $f_tab, 'q' => $f_q, 'loai' => $f_loai, 'don' => $f_don ?: '', 'page' => $f_page > 1 ? $f_page : ''], fn($v) => $v !== '' && $v !== null));
$back_url = 'admin_hoan_tien.php' . ($back_qs !== '' ? '?' . $back_qs : '');
$ma_qt = (int)$_SESSION['ma_quan_tri'];

/* ───────────── Thao tác (POST + CSRF) ───────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = ht_str($_POST, 'action');
    if (!csrf_ok()) {
        flash_set('danger', MSG_CSRF_ERROR);
    } elseif ($action === 'duyet_huy') {
        $ma_don = (int)ht_str($_POST, 'booking_id');
        $loai_don = hoan_tien_loai_hop_le($_POST['loai'] ?? 'tour');
        $so_tien = (int)preg_replace('/\D+/', '', ht_str($_POST, 'so_tien_hoan'));
        $kq = yeu_cau_huy_duyet($ma_don, $ma_qt, $so_tien, ht_str($_POST, 'ghi_chu'), $loai_don);
        if ($kq['ma'] === 'ok') {
            ghi_nhat_ky('duyet_huy_hoan_tien', 'don_' . $loai_don, $ma_don, null, ['so_tien_hoan' => $so_tien, 'ma_yeu_cau' => $kq['ma_yeu_cau']]);
            flash_set('success', 'Đã hủy đơn #' . $ma_don . ($so_tien > 0 ? ' và ghi nhận hoàn ' . ht_tien($so_tien) . '. Hãy chuyển tiền cho khách rồi bấm "Đã chuyển tiền hoàn".' : ' (không hoàn tiền theo quyết định).') . hoan_tien_ghi_chu_mail($kq['mail']));
        } else {
            flash_set('danger', [
                'khong_thay' => 'Không tìm thấy đơn #' . $ma_don . '.',
                'chua_thanh_toan' => 'Đơn #' . $ma_don . ' chưa ở trạng thái "Đã thanh toán" nên không có tiền để hoàn.',
                'da_xu_ly' => 'Đơn #' . $ma_don . ' đã được xử lý hoàn tiền trước đó. Danh sách đã được tải lại.',
                'so_tien_sai' => 'Số tiền hoàn phải từ 0 đến số tiền khách đã thanh toán.',
                'khong_huy_duoc' => 'Đơn #' . $ma_don . ' đã hoàn thành (dịch vụ đã sử dụng) nên không hủy / hoàn tiền tại đây được.',
            ][$kq['ma']] ?? 'Không xử lý được do lỗi hệ thống. Đơn được giữ nguyên.');
        }
    } elseif ($action === 'tu_choi_huy') {
        $ma_yc = (int)ht_str($_POST, 'ma_yeu_cau');
        $kq = yeu_cau_huy_tu_choi($ma_yc, $ma_qt, ht_str($_POST, 'ly_do'));
        if ($kq['ma'] === 'ok') {
            ghi_nhat_ky('tu_choi_huy_don', 'yeu_cau_huy', $ma_yc, null, ['ly_do' => ht_str($_POST, 'ly_do')]);
            flash_set('success', 'Đã từ chối yêu cầu hủy #' . $ma_yc . '. Đơn của khách được giữ nguyên.' . hoan_tien_ghi_chu_mail($kq['mail']));
        } else {
            flash_set($kq['ma'] === 'loi' ? 'danger' : 'warning', ['thieu_ly_do' => 'Vui lòng nhập lý do từ chối để báo cho khách.', 'da_xu_ly' => 'Yêu cầu #' . $ma_yc . ' không còn ở trạng thái chờ duyệt (đã được xử lý). Danh sách đã được tải lại.'][$kq['ma']] ?? 'Không xử lý được do lỗi hệ thống.');
        }
    } elseif ($action === 'da_hoan') {
        $ma_yc = (int)ht_str($_POST, 'ma_yeu_cau');
        $kq = yeu_cau_huy_ghi_nhan_hoan($ma_yc, $ma_qt, ht_str($_POST, 'phuong_thuc'), ht_str($_POST, 'ma_gd'));
        if ($kq['ma'] === 'ok') {
            ghi_nhat_ky('hoan_tien', 'yeu_cau_huy', $ma_yc, ['trang_thai_thanh_toan' => 'Đã thanh toán'], ['trang_thai_thanh_toan' => 'Hoàn tiền', 'phuong_thuc' => ht_str($_POST, 'phuong_thuc')]);
            flash_set('success', 'Đã ghi nhận hoàn tiền cho yêu cầu #' . $ma_yc . '.' . hoan_tien_ghi_chu_mail($kq['mail']));
        } else {
            flash_set($kq['ma'] === 'loi' ? 'danger' : 'warning', ['thieu_thong_tin' => 'Vui lòng chọn hình thức hoàn tiền.', 'da_xu_ly' => 'Yêu cầu #' . $ma_yc . ' không còn ở trạng thái chờ chuyển tiền (đã được xử lý). Danh sách đã được tải lại.'][$kq['ma']] ?? 'Không xử lý được do lỗi hệ thống.');
        }
    } else {
        flash_set('danger', 'Yêu cầu không hợp lệ.');
    }
    header('Location: ' . $back_url);
    exit();
}

/* ───────────── Đọc dữ liệu ───────────── */
$X = '(' . hoan_tien_sql_don_chung() . ') x';   // bảng gộp 3 loại đơn
$cot_x = 'x.ten_khach_hang, x.so_dien_thoai, x.phuong_thuc_thanh_toan, x.trang_thai AS trang_thai_don, x.trang_thai_thanh_toan, x.ma_dat_cho, x.ngay_di, x.tong_tien, x.ten_dich_vu, x.email';
$rows = []; $total = 0; $total_pages = 1; $loi_db = false; $tong_cho_hoan = 0;
$dem = array_fill_keys(array_keys($HT_TAB), 0);
try {
    $pdo = pdo();
    $st = $pdo->prepare('SELECT trang_thai, COUNT(*) FROM yeu_cau_huy_hoan_tien' . ($f_loai !== '' ? ' WHERE loai = ?' : '') . ' GROUP BY trang_thai');
    $st->execute($f_loai !== '' ? [$f_loai] : []);
    foreach ($st->fetchAll(PDO::FETCH_NUM) as [$tt, $n]) {
        $dem[$tt] = (int)$n; $dem['tat_ca'] += (int)$n;
        if (in_array($tt, [YC_CHO_DUYET, YC_CHO_HOAN], true)) { $dem['can_xu_ly'] += (int)$n; }
    }
    $sql_don_huy = "FROM $X WHERE x.trang_thai = 'Đã hủy' AND x.trang_thai_thanh_toan = 'Đã thanh toán'
                      AND NOT EXISTS (SELECT 1 FROM yeu_cau_huy_hoan_tien y WHERE y.loai = x.loai AND y.ma_don = x.id AND y.trang_thai IN ('cho_hoan_tien','huy_khong_hoan'))"
                  . ($f_loai !== '' ? ' AND x.loai = ?' : '');
    $th_loai = $f_loai !== '' ? [$f_loai] : [];
    $st = $pdo->prepare('SELECT COUNT(*) ' . $sql_don_huy);
    $st->execute($th_loai);
    $dem['don_huy'] = (int)$st->fetchColumn();

    $st = $pdo->prepare('SELECT COALESCE(SUM(so_tien_hoan), 0) FROM yeu_cau_huy_hoan_tien WHERE trang_thai = ?' . ($f_loai !== '' ? ' AND loai = ?' : ''));
    $st->execute(array_merge([YC_CHO_HOAN], $th_loai));
    $tong_cho_hoan = (int)$st->fetchColumn();

    $like = $f_q !== '' ? '%' . addcslashes($f_q, '\\%_') . '%' : '';
    $tham_q = $f_q !== '' ? [$like, $like, $like, ltrim($f_q, '#')] : [];

    if ($f_don > 0) {
        // Xem một đơn: mọi yêu cầu của đơn đó + dòng "chưa có yêu cầu" nếu quản trị có thể tự khởi tạo
        $loai_don = $f_loai !== '' ? $f_loai : 'tour';
        $st = $pdo->prepare("SELECT y.*, $cot_x FROM yeu_cau_huy_hoan_tien y JOIN $X ON x.loai = y.loai AND x.id = y.ma_don WHERE y.loai = ? AND y.ma_don = ? ORDER BY y.ma_yeu_cau DESC");
        $st->execute([$loai_don, $f_don]);
        $rows = $st->fetchAll();
        $dang_xu_ly = (bool)array_filter($rows, fn($r) => in_array($r['trang_thai'], [YC_CHO_DUYET, YC_CHO_HOAN], true));
        $x = hoan_tien_don($loai_don, $f_don);
        if ($x && !$dang_xu_ly && $x['trang_thai_thanh_toan'] === 'Đã thanh toán' && $x['trang_thai'] !== 'Hoàn thành') { array_unshift($rows, ht_dong_ao($x)); }
        $total = count($rows);
    } elseif ($f_tab === 'don_huy') {
        $loc_q = $f_q !== '' ? ' AND (x.ten_khach_hang LIKE ? OR x.so_dien_thoai LIKE ? OR x.ten_dich_vu LIKE ? OR CAST(x.id AS CHAR) = ?)' : '';
        $st = $pdo->prepare('SELECT COUNT(*) ' . $sql_don_huy . $loc_q);
        $st->execute(array_merge($th_loai, $tham_q));
        $total = (int)$st->fetchColumn();
        $total_pages = max(1, (int)ceil($total / HT_PER_PAGE));
        $f_page = min($f_page, $total_pages);
        $st = $pdo->prepare('SELECT x.* ' . $sql_don_huy . $loc_q . ' ORDER BY x.id DESC LIMIT ' . HT_PER_PAGE . ' OFFSET ' . (($f_page - 1) * HT_PER_PAGE));
        $st->execute(array_merge($th_loai, $tham_q));
        foreach ($st->fetchAll() as $x) { $rows[] = ht_dong_ao($x); }
    } else {
        $dk_tt = $HT_TAB[$f_tab][1];
        $where = 'WHERE 1=1' . ($dk_tt ? ' AND y.trang_thai IN (' . implode(',', array_fill(0, count($dk_tt), '?')) . ')' : '')
               . ($f_loai !== '' ? ' AND y.loai = ?' : '')
               . ($f_q !== '' ? ' AND (x.ten_khach_hang LIKE ? OR x.so_dien_thoai LIKE ? OR x.ten_dich_vu LIKE ? OR CAST(y.ma_don AS CHAR) = ?)' : '');
        $tham = array_merge($dk_tt ?: [], $th_loai, $tham_q);
        $st = $pdo->prepare("SELECT COUNT(*) FROM yeu_cau_huy_hoan_tien y JOIN $X ON x.loai = y.loai AND x.id = y.ma_don $where");
        $st->execute($tham);
        $total = (int)$st->fetchColumn();
        $total_pages = max(1, (int)ceil($total / HT_PER_PAGE));
        $f_page = min($f_page, $total_pages);
        $st = $pdo->prepare("SELECT y.*, $cot_x FROM yeu_cau_huy_hoan_tien y JOIN $X ON x.loai = y.loai AND x.id = y.ma_don $where
                             ORDER BY FIELD(y.trang_thai, 'cho_duyet', 'cho_hoan_tien') = 0, FIELD(y.trang_thai, 'cho_duyet', 'cho_hoan_tien'), y.ma_yeu_cau DESC
                             LIMIT " . HT_PER_PAGE . ' OFFSET ' . (($f_page - 1) * HT_PER_PAGE));
        $st->execute($tham);
        $rows = $st->fetchAll();
    }
} catch (Throwable $ex) {
    error_log('[admin_hoan_tien] ' . $ex->getMessage());
    $loi_db = true;
}
$cfg = mail_cau_hinh();
$csrf = csrf_token();
$filter_params = ['tab' => $f_tab === 'can_xu_ly' ? '' : $f_tab, 'q' => $f_q, 'loai' => $f_loai];

// Giao diện: Views/admin/hoan_tien.php
require VIEW_PATH . '/admin/hoan_tien.php';
