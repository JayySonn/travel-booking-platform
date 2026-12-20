<?php
/*
 * admin_dashboard.php - Trang tổng quan quản trị (tối giản).
 *
 * Quy ước số liệu (đối chiếu trực tiếp với CSDL, không số cố định):
 *  - Doanh thu đã thu = tổng giao dịch thanh_toan 'Paid' (VNPay đã xác minh hoặc nhân viên xác nhận đã thu tiền), mỗi đơn
 *    chỉ tính MỘT giao dịch thành công đầu tiên, bỏ giao dịch của đơn đã hủy (khoản đó là tiền cần hoàn, không phải doanh thu).
 *    Thời điểm tính = thời điểm thanh toán thành công (giờ Việt Nam).
 *  - Tiền cần thu = tong_tien các đơn còn hiệu lực (chưa hủy), trạng thái thanh toán chưa ghi nhận tiền (Chưa thanh toán / Chờ xác nhận thanh toán / Thanh toán không hợp lệ) và chưa có giao dịch 'Paid'.
 *  - Đơn chờ xử lý: tour/khách sạn 'Chờ xác nhận'; vé máy bay 'Chờ báo giá' (chưa có giá) + 'Chờ xác nhận' (đã có giá).
 *  - Trạng thái đơn và trạng thái thanh toán là hai thông tin riêng; duyệt đơn không làm đổi doanh thu.
 */
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

include APP_PATH . '/bootstrap.php';

// Bắt buộc đăng nhập quản trị (chưa đăng nhập -> chuyển về login_admin.php)
require_admin();

/** Một hàng kết quả; lỗi/thiếu bảng thì trả mảng rỗng để trang vẫn hiển thị được. */
function dash_row(mysqli $conn, string $sql): array
{
    try {
        $rs = mysqli_query($conn, $sql);
        return $rs ? (mysqli_fetch_assoc($rs) ?: []) : [];
    } catch (Throwable $e) {
        error_log('[admin_dashboard] ' . $e->getMessage());
        return [];
    }
}

function dash_rows(mysqli $conn, string $sql): array
{
    try {
        $rs = mysqli_query($conn, $sql);
        return $rs ? mysqli_fetch_all($rs, MYSQLI_ASSOC) : [];
    } catch (Throwable $e) {
        error_log('[admin_dashboard] ' . $e->getMessage());
        return [];
    }
}

function dash_money($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; }
function dash_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* Mốc thời gian theo giờ Việt Nam (app/bootstrap.php đặt Asia/Ho_Chi_Minh; MySQL chạy cùng múi giờ máy chủ) */
$dau_thang = date('Y-m-01 00:00:00');
$ngay_dau_bieu_do = date('Y-m-d', strtotime('-13 days'));

/*
 * Giao dịch tính vào doanh thu: 'Paid', đơn chưa hủy, mỗi đơn đúng một giao dịch (giao dịch Paid đầu tiên),
 * nên một đơn có nhiều lần thử thanh toán hoặc nhiều thông báo vẫn chỉ cộng một lần.
 */
$cte_thu = "WITH thu AS (
    SELECT p.so_tien, COALESCE(p.thoi_gian_thanh_toan, p.ngay_cap_nhat, p.ngay_tao) AS luc
    FROM thanh_toan p JOIN don_dat_tour o ON o.ma_don = p.ma_don
    WHERE p.trang_thai = 'Paid' AND o.trang_thai <> 'Đã hủy'
      AND p.ma_thanh_toan = (SELECT MIN(x.ma_thanh_toan) FROM thanh_toan x WHERE x.ma_don = p.ma_don AND x.trang_thai = 'Paid')
    UNION ALL
    SELECT p.so_tien, COALESCE(p.thoi_gian_thanh_toan, p.ngay_cap_nhat, p.ngay_tao)
    FROM thanh_toan p JOIN don_dat_phong o ON o.ma_don_dat_phong = p.ma_don_dat_phong
    WHERE p.trang_thai = 'Paid' AND o.trang_thai <> 'Đã hủy'
      AND p.ma_thanh_toan = (SELECT MIN(x.ma_thanh_toan) FROM thanh_toan x WHERE x.ma_don_dat_phong = p.ma_don_dat_phong AND x.trang_thai = 'Paid')
    UNION ALL
    SELECT p.so_tien, COALESCE(p.thoi_gian_thanh_toan, p.ngay_cap_nhat, p.ngay_tao)
    FROM thanh_toan p JOIN don_ve_may_bay o ON o.ma_don_ve_may_bay = p.ma_don_ve_may_bay
    WHERE p.trang_thai = 'Paid' AND o.trang_thai <> 'Đã hủy'
      AND p.ma_thanh_toan = (SELECT MIN(x.ma_thanh_toan) FROM thanh_toan x WHERE x.ma_don_ve_may_bay = p.ma_don_ve_may_bay AND x.trang_thai = 'Paid')
)";
$dt = dash_row($conn, $cte_thu . " SELECT COALESCE(SUM(so_tien), 0) AS tong,
        COALESCE(SUM(CASE WHEN luc >= '" . $dau_thang . "' THEN so_tien END), 0) AS thang_nay FROM thu");

$theo_ngay = [];
foreach (dash_rows($conn, $cte_thu . " SELECT DATE(luc) AS d, SUM(so_tien) AS s FROM thu WHERE luc >= '" . $ngay_dau_bieu_do . " 00:00:00' GROUP BY DATE(luc)") as $r) {
    $theo_ngay[$r['d']] = (float)$r['s'];
}
$chart_nhan = []; $chart_gia_tri = []; $chart_co_du_lieu = false;
for ($i = 13; $i >= 0; $i--) {
    $ngay = date('Y-m-d', strtotime("-$i days"));
    $chart_nhan[] = date('d/m', strtotime($ngay));
    $v = (float)($theo_ngay[$ngay] ?? 0);
    $chart_gia_tri[] = $v;
    if ($v > 0) { $chart_co_du_lieu = true; }
}

/* ── Thống kê theo dịch vụ ── mỗi truy vấn đếm trực tiếp trên bảng đơn (không JOIN nên không đếm trùng) */
$paid_ledger = "EXISTS (SELECT 1 FROM thanh_toan x WHERE x.%s = o.%s AND x.trang_thai = 'Paid')";
$dich_vu = [
    'tour' => [
        'ten' => 'Đặt tour', 'link' => 'admin_bookings.php',
        'row' => dash_row($conn, "SELECT COUNT(*) AS tong,
                COALESCE(SUM(o.trang_thai = 'Chờ xác nhận'), 0) AS cho,
                COALESCE(SUM(o.trang_thai = 'Đã duyệt'), 0) AS da_xn,
                COALESCE(SUM(o.trang_thai = 'Đã hủy'), 0) AS huy,
                COALESCE(SUM(o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan = 'Đã thanh toán'), 0) AS da_tt,
                COALESCE(SUM(o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan IN ('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ')), 0) AS chua_tt,
                COALESCE(SUM(CASE WHEN o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan IN ('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ') AND NOT " . sprintf($paid_ledger, 'ma_don', 'ma_don') . " THEN o.tong_tien END), 0) AS can_thu,
                COALESCE(SUM(o.trang_thai = 'Đã hủy' AND o.trang_thai_thanh_toan = 'Đã thanh toán'
                    AND NOT EXISTS (SELECT 1 FROM yeu_cau_huy_hoan_tien y WHERE y.ma_don = o.ma_don AND y.trang_thai IN ('cho_hoan_tien', 'huy_khong_hoan'))), 0) AS can_hoan
            FROM don_dat_tour o WHERE o.trang_thai <> 'Chờ thanh toán'"),
    ],
    'phong' => [
        'ten' => 'Khách sạn', 'link' => 'admin_hotel_bookings.php',
        'row' => dash_row($conn, "SELECT COUNT(*) AS tong,
                COALESCE(SUM(o.trang_thai = 'Chờ xác nhận'), 0) AS cho,
                COALESCE(SUM(o.trang_thai IN ('Đã xác nhận', 'Hoàn thành')), 0) AS da_xn,
                COALESCE(SUM(o.trang_thai = 'Đã hủy'), 0) AS huy,
                COALESCE(SUM(o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan = 'Đã thanh toán'), 0) AS da_tt,
                COALESCE(SUM(o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan IN ('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ')), 0) AS chua_tt,
                COALESCE(SUM(CASE WHEN o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan IN ('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ') AND NOT " . sprintf($paid_ledger, 'ma_don_dat_phong', 'ma_don_dat_phong') . " THEN o.tong_tien END), 0) AS can_thu,
                COALESCE(SUM(o.trang_thai = 'Đã hủy' AND o.trang_thai_thanh_toan = 'Đã thanh toán'
                    AND NOT EXISTS (SELECT 1 FROM yeu_cau_huy_hoan_tien y WHERE y.loai = 'phong' AND y.ma_don = o.ma_don_dat_phong AND y.trang_thai IN ('cho_hoan_tien', 'huy_khong_hoan'))), 0) AS can_hoan
            FROM don_dat_phong o WHERE o.trang_thai <> 'Chờ thanh toán'"),
    ],
    've' => [
        'ten' => 'Vé máy bay', 'link' => 'admin_flight_requests.php',
        'row' => dash_row($conn, "SELECT COUNT(*) AS tong,
                COALESCE(SUM(o.trang_thai IN ('Chờ báo giá', 'Chờ xác nhận')), 0) AS cho,
                COALESCE(SUM(o.trang_thai = 'Chờ báo giá'), 0) AS cho_bao_gia,
                COALESCE(SUM(o.trang_thai = 'Chờ xác nhận'), 0) AS cho_xn,
                COALESCE(SUM(o.trang_thai IN ('Đã xác nhận', 'Đã xuất vé')), 0) AS da_xn,
                COALESCE(SUM(o.trang_thai = 'Đã hủy'), 0) AS huy,
                COALESCE(SUM(o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan = 'Đã thanh toán'), 0) AS da_tt,
                COALESCE(SUM(o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan IN ('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ')), 0) AS chua_tt,
                COALESCE(SUM(CASE WHEN o.trang_thai <> 'Đã hủy' AND o.trang_thai_thanh_toan IN ('Chưa thanh toán','Chờ xác nhận thanh toán','Thanh toán không hợp lệ') AND COALESCE(o.tong_tien, 0) > 0 AND NOT " . sprintf($paid_ledger, 'ma_don_ve_may_bay', 'ma_don_ve_may_bay') . " THEN o.tong_tien END), 0) AS can_thu,
                COALESCE(SUM(o.trang_thai = 'Đã hủy' AND o.trang_thai_thanh_toan = 'Đã thanh toán'
                    AND NOT EXISTS (SELECT 1 FROM yeu_cau_huy_hoan_tien y WHERE y.loai = 've' AND y.ma_don = o.ma_don_ve_may_bay AND y.trang_thai IN ('cho_hoan_tien', 'huy_khong_hoan'))), 0) AS can_hoan
            FROM don_ve_may_bay o WHERE o.trang_thai <> 'Chờ thanh toán'"),
    ],
];
$tong_don = $tong_cho = $tong_can_thu = $tong_can_hoan = 0;
foreach ($dich_vu as $d) {
    $tong_don += (int)($d['row']['tong'] ?? 0);
    $tong_cho += (int)($d['row']['cho'] ?? 0);
    $tong_can_thu += (float)($d['row']['can_thu'] ?? 0);
    $tong_can_hoan += (int)($d['row']['can_hoan'] ?? 0);
}
$ve = $dich_vu['ve']['row'];

/* ── Việc cần xử lý: chỉ hiện mục có số liệu thật ── */
$gd_ghi_chu = dash_row($conn, "SELECT COUNT(*) AS c FROM thanh_toan WHERE trang_thai = 'Paid' AND ly_do_loi IS NOT NULL AND ly_do_loi <> ''");
$lien_he = dash_row($conn, "SELECT COUNT(*) AS c FROM lien_he WHERE trang_thai = 0");
$danh_gia = dash_row($conn, "SELECT COUNT(*) AS c FROM danh_gia WHERE trang_thai = 0");
$tt_qs = rawurlencode('Chờ xác nhận');
$viec = [];
$them = function (int $so, string $nd, string $url) use (&$viec) { if ($so > 0) { $viec[] = [$so, $nd, $url]; } };
// Khách đã báo chuyển khoản: cần đối chiếu tiền trước hạn giữ chỗ (đặt lên đầu danh sách việc cần xử lý)
$cx_tk = cho_xac_nhan_thong_ke();
foreach ([['tour', 'đơn tour', 'admin_bookings.php?pay=cho_xn'], ['phong', 'đơn khách sạn', 'admin_hotel_bookings.php'], ['ve', 'đơn vé máy bay', 'admin_flight_requests.php']] as [$k_cx, $ten_cx, $url_cx]) {
    $them($cx_tk[$k_cx]['tong'], $ten_cx . ' khách đã báo chuyển khoản, chờ xác nhận thanh toán' . ($cx_tk[$k_cx]['qua_han'] > 0 ? ' (' . $cx_tk[$k_cx]['qua_han'] . ' đơn đã quá 24 giờ)' : ''), $url_cx);
}
// Khách yêu cầu hủy tour đã thanh toán (chờ duyệt) và đơn đã duyệt hủy đang chờ chuyển tiền hoàn
$yc_dem = dash_row($conn, "SELECT COALESCE(SUM(trang_thai = 'cho_duyet'), 0) AS cho_duyet, COALESCE(SUM(trang_thai = 'cho_hoan_tien'), 0) AS cho_hoan FROM yeu_cau_huy_hoan_tien");
$them((int)($yc_dem['cho_duyet'] ?? 0), 'yêu cầu hủy tour của khách chờ duyệt', 'admin_hoan_tien.php?tab=' . YC_CHO_DUYET);
$them((int)($yc_dem['cho_hoan'] ?? 0), 'đơn đã duyệt hủy, chờ chuyển tiền hoàn cho khách', 'admin_hoan_tien.php?tab=' . YC_CHO_HOAN);
$them((int)($dich_vu['tour']['row']['cho'] ?? 0), 'đơn tour chờ xác nhận', 'admin_bookings.php?status=' . $tt_qs);
$them((int)($dich_vu['phong']['row']['cho'] ?? 0), 'đơn đặt phòng chờ xác nhận', 'admin_hotel_bookings.php?status=' . $tt_qs);
$them((int)($ve['cho_bao_gia'] ?? 0), 'yêu cầu vé máy bay chờ báo giá', 'admin_flight_requests.php?status=' . rawurlencode('Chờ báo giá'));
$them((int)($ve['cho_xn'] ?? 0), 'đơn vé máy bay chờ xác nhận', 'admin_flight_requests.php?status=' . $tt_qs);
$them($tong_can_hoan, 'đơn (tour, khách sạn, vé máy bay) đã hủy, khách đã thanh toán nhưng chưa xử lý hoàn tiền', 'admin_hoan_tien.php?tab=don_huy');
$them((int)($gd_ghi_chu['c'] ?? 0), 'giao dịch thành công có ghi chú cần đối soát', 'admin_payments.php?status=Paid');
$them((int)($danh_gia['c'] ?? 0), 'bình luận chờ duyệt', 'admin_reviews.php');
$them((int)($lien_he['c'] ?? 0), 'liên hệ chưa đọc', 'admin_contacts.php');

$adm_title = 'Tổng quan';
$adm_hide_pagebar = true;   // trang tự có tiêu đề "Tổng quan", ẩn thanh đường dẫn/tiêu đề trùng lặp
$ten_qt = (string)($_SESSION['admin_user'] ?? 'Quản trị viên');

// Giao diện: Views/admin/dashboard.php
require VIEW_PATH . '/admin/dashboard.php';
