<?php
/**
 * admin_hoan_tien_export.php — Xuất CSV danh sách yêu cầu đang "Chờ chuyển tiền hoàn"
 * để quản trị chuyển khoản hoàn tiền hàng loạt. Chỉ Admin đăng nhập mới truy cập được.
 * Dữ liệu: bảng yeu_cau_huy_hoan_tien trang_thai = 'cho_hoan_tien' + thông tin đơn (gộp 3 loại).
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// ── BẢO VỆ PHÂN QUYỀN: CHỈ ADMIN MỚI ĐƯỢC PHÉP TRUY CẬP ──
if (!isset($_SESSION['ma_quan_tri'])) {
    http_response_code(403);
    exit('Bạn chưa đăng nhập trang Quản trị.');
}

include APP_PATH . '/bootstrap.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Lọc theo loại đơn (rỗng = tất cả)
$loai = (isset($_GET['loai']) && is_string($_GET['loai']) && isset(HOAN_TIEN_LOAI[$_GET['loai']])) ? $_GET['loai'] : '';
$ten_loai = ['tour' => 'Tour', 'phong' => 'Khách sạn', 've' => 'Vé máy bay'];

$X = '(' . hoan_tien_sql_don_chung() . ') x';
$sql = "SELECT y.ma_yeu_cau, y.loai, y.ma_don, y.so_tien_hoan, y.ten_chu_tk_hoan, y.so_tk_hoan, y.ten_ngan_hang_hoan, y.duyet_luc,
               x.ten_khach_hang, x.so_dien_thoai, x.email, x.ma_dat_cho, x.phuong_thuc_thanh_toan, x.ten_dich_vu
        FROM yeu_cau_huy_hoan_tien y
        JOIN $X ON x.loai = y.loai AND x.id = y.ma_don
        WHERE y.trang_thai = 'cho_hoan_tien'"
    . ($loai !== '' ? ' AND y.loai = ?' : '')
    . ' ORDER BY y.loai ASC, y.ma_yeu_cau ASC';

try {
    $st = pdo()->prepare($sql);
    $st->execute($loai !== '' ? [$loai] : []);
    $rows = $st->fetchAll();
} catch (Throwable $e) {
    error_log('[admin_hoan_tien_export] ' . $e->getMessage());
    http_response_code(500);
    exit('Không tải được dữ liệu để xuất. Vui lòng thử lại sau.');
}

/** Chống công thức Excel/CSV nguy hiểm (=, +, -, @). */
function hoan_tien_csv_an_toan($v): string
{
    $s = trim((string)$v);
    if ($s !== '' && in_array(substr($s, 0, 1), ['=', '+', '-', '@', '|', '%'], true)) {
        $s = "'" . $s;
    }
    return $s;
}

$filename = 'HoanTien_ChoChuyenKhoan_' . ($loai !== '' ? $loai . '_' : '') . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM để Excel nhận đúng tiếng Việt UTF-8

fputcsv($out, ['STT', 'Loại đơn', 'Mã đơn', 'Mã đặt chỗ', 'Khách hàng', 'Số điện thoại', 'Email', 'Ngân hàng', 'Số tài khoản', 'Chủ tài khoản', 'Số tiền hoàn (VNĐ)', 'Hình thức thanh toán gốc', 'Ngày duyệt']);

$tong = 0;
$stt = 1;
foreach ($rows as $r) {
    $so_tien = (int)($r['so_tien_hoan'] ?? 0);
    $tong += $so_tien;
    fputcsv($out, [
        $stt++,
        $ten_loai[$r['loai']] ?? 'Tour',
        (int)$r['ma_don'],
        hoan_tien_csv_an_toan($r['ma_dat_cho'] ?? ''),
        hoan_tien_csv_an_toan($r['ten_khach_hang'] ?? ''),
        hoan_tien_csv_an_toan($r['so_dien_thoai'] ?? ''),
        hoan_tien_csv_an_toan($r['email'] ?? ''),
        hoan_tien_csv_an_toan($r['ten_ngan_hang_hoan'] ?? ''),
        hoan_tien_csv_an_toan($r['so_tk_hoan'] ?? ''),
        hoan_tien_csv_an_toan($r['ten_chu_tk_hoan'] ?? ''),
        $so_tien,
        hoan_tien_csv_an_toan($r['phuong_thuc_thanh_toan'] ?? ''),
        !empty($r['duyet_luc']) ? date('d/m/Y H:i', strtotime((string)$r['duyet_luc'])) : '',
    ]);
}
fputcsv($out, []);
fputcsv($out, ['', '', '', '', '', '', '', '', '', 'TỔNG CỘNG', $tong]);
fclose($out);
exit;
