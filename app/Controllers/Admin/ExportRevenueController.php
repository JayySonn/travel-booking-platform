<?php
/**
 * export_revenue.php – Xuất báo cáo doanh thu theo khoảng ngày
 * Bảo vệ: Chỉ Admin đăng nhập mới được truy cập
 * Định dạng xuất: File Excel (.xlsx) chuẩn Office Open XML sử dụng PhpSpreadsheet (fallback OpenXML ZIP)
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

// ── 1. LẤY VÀ VALIDATE THAM SỐ KHOẢNG NGÀY ──
$start_raw = trim($_GET['start_date'] ?? '');
$end_raw   = trim($_GET['end_date']   ?? '');

function is_valid_date(string $d): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
    [$y, $m, $day] = explode('-', $d);
    return checkdate((int)$m, (int)$day, (int)$y);
}

if (!is_valid_date($start_raw) || !is_valid_date($end_raw)) {
    http_response_code(400);
    exit('Ngày bắt đầu hoặc ngày kết thúc không đúng định dạng (YYYY-MM-DD).');
}

if ($start_raw > $end_raw) {
    http_response_code(400);
    exit('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
}

// Giới hạn 366 ngày mỗi lần xuất để file không quá nặng
if ((strtotime($end_raw) - strtotime($start_raw)) / 86400 > 365) {
    http_response_code(400);
    exit('Khoảng ngày tối đa là 366 ngày. Vui lòng chọn khoảng ngắn hơn hoặc xuất làm nhiều lần.');
}

$start_date = $start_raw;
$end_date   = $end_raw;

// ── 2. TRUY VẤN DỮ LIỆU THANH TOÁN XÁC MINH THÀNH CÔNG ──
// Chỉ tính PaymentStatus = 'Paid'
// Lọc theo giờ Việt Nam qua DATE(PaidAt, CreatedAt)
$sql = "
    SELECT
        p.ma_thanh_toan,
        p.ma_don_hang,
        COALESCE(p.ma_don, p.ma_don_dat_phong, p.ma_don_ve_may_bay) AS ma_don,
        CASE WHEN p.ma_don_dat_phong IS NOT NULL THEN 'phong' WHEN p.ma_don_ve_may_bay IS NOT NULL THEN 've' ELSE 'tour' END AS loai,
        COALESCE(u.ho_ten, b.ten_khach_hang, bp.ten_khach_hang, bv.ten_khach_hang, 'Khách lẻ') AS ten_khach_hang,
        COALESCE(u.email, '') AS email,
        COALESCE(b.so_dien_thoai, bp.so_dien_thoai, bv.so_dien_thoai, '') AS so_dien_thoai,
        pm.ten_phuong_thuc AS phuong_thuc_thanh_toan,
        COALESCE(p.ma_giao_dich, p.ma_giao_dich_doi_tac, '') AS ma_giao_dich,
        COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao) AS thoi_gian_thanh_toan,
        p.so_tien,
        p.trang_thai
    FROM thanh_toan p
    LEFT JOIN don_dat_tour b ON p.ma_don = b.ma_don
    LEFT JOIN don_dat_phong bp ON p.ma_don_dat_phong = bp.ma_don_dat_phong
    LEFT JOIN don_ve_may_bay bv ON p.ma_don_ve_may_bay = bv.ma_don_ve_may_bay
    LEFT JOIN nguoi_dung    u ON u.ma_nguoi_dung = COALESCE(b.ma_nguoi_dung, bp.ma_nguoi_dung, bv.ma_nguoi_dung)
    LEFT JOIN phuong_thuc_thanh_toan pm ON p.ma_phuong_thuc_thanh_toan = pm.ma_phuong_thuc_thanh_toan
    WHERE p.trang_thai = 'Paid'
      AND COALESCE(b.trang_thai, bp.trang_thai, bv.trang_thai, '') <> 'Đã hủy'
      AND DATE(COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao)) >= ?
      AND DATE(COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao)) <= ?
    ORDER BY COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao) ASC
";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    http_response_code(500);
    error_log('[export_revenue] ' . mysqli_error($conn));
    exit('Hệ thống đang bận, vui lòng thử lại sau ít phút.');
}
mysqli_stmt_bind_param($stmt, 'ss', $start_date, $end_date);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$rows = [];
$total_amount = 0.0;
$distinct_bookings = [];

while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
    $total_amount += (float)$row['so_tien'];
    if (!empty($row['ma_don'])) {
        $distinct_bookings[($row['loai'] ?? 'tour') . ':' . $row['ma_don']] = true;   // cùng số mã ở 3 loại đơn không được gộp
    }
}
mysqli_stmt_close($stmt);

$total_transactions = count($rows);
$total_successful_bookings = count($distinct_bookings);

// Giao dịch Paid nhưng đơn đã hủy: không tính vào doanh thu, chỉ ghi chú để nhân viên hoàn tiền cho khách
$da_huy = ['so' => 0, 'tien' => 0.0];
$sql_huy = "
    SELECT COUNT(*) AS so, COALESCE(SUM(p.so_tien), 0) AS tien
    FROM thanh_toan p
    LEFT JOIN don_dat_tour b ON p.ma_don = b.ma_don
    LEFT JOIN don_dat_phong bp ON p.ma_don_dat_phong = bp.ma_don_dat_phong
    LEFT JOIN don_ve_may_bay bv ON p.ma_don_ve_may_bay = bv.ma_don_ve_may_bay
    WHERE p.trang_thai = 'Paid'
      AND COALESCE(b.trang_thai, bp.trang_thai, bv.trang_thai, '') = 'Đã hủy'
      AND DATE(COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao)) >= ?
      AND DATE(COALESCE(p.thoi_gian_thanh_toan, p.ngay_tao)) <= ?
";
$st_huy = mysqli_prepare($conn, $sql_huy);
if ($st_huy) {
    mysqli_stmt_bind_param($st_huy, 'ss', $start_date, $end_date);
    mysqli_stmt_execute($st_huy);
    $r_huy = mysqli_fetch_assoc(mysqli_stmt_get_result($st_huy));
    if ($r_huy) { $da_huy = ['so' => (int)$r_huy['so'], 'tien' => (float)$r_huy['tien']]; }
    mysqli_stmt_close($st_huy);
}

// Tổng theo dịch vụ và theo ngày (dùng cho cả xem trước lẫn file Excel)
$ten_loai = ['tour' => 'Tour', 'phong' => 'Khách sạn', 've' => 'Vé máy bay'];
$theo_loai = ['tour' => ['so' => 0, 'tien' => 0.0], 'phong' => ['so' => 0, 'tien' => 0.0], 've' => ['so' => 0, 'tien' => 0.0]];
$theo_ngay = [];
for ($t = strtotime($start_date); $t <= strtotime($end_date); $t += 86400) { $theo_ngay[date('Y-m-d', $t)] = ['so' => 0, 'tien' => 0.0]; }
foreach ($rows as $it) {
    $lk = isset($theo_loai[$it['loai']]) ? $it['loai'] : 'tour';
    $theo_loai[$lk]['so']++;
    $theo_loai[$lk]['tien'] += (float)$it['so_tien'];
    $nk = date('Y-m-d', strtotime((string)$it['thoi_gian_thanh_toan']));
    if (!isset($theo_ngay[$nk])) { $theo_ngay[$nk] = ['so' => 0, 'tien' => 0.0]; }
    $theo_ngay[$nk]['so']++;
    $theo_ngay[$nk]['tien'] += (float)$it['so_tien'];
}

// Xem trước: trang quản trị hỏi nhanh "khoảng này có bao nhiêu giao dịch, bao nhiêu tiền" trước khi tải file
if (isset($_GET['xem_truoc'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => true,
        'so_giao_dich' => $total_transactions,
        'so_don' => $total_successful_bookings,
        'tong_tien' => $total_amount,
        'theo_loai' => $theo_loai,
        'da_huy' => $da_huy,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
$export_time = date('d/m/Y H:i:s');
$filename_start = date('dmY', strtotime($start_date));
$filename_end   = date('dmY', strtotime($end_date));
$filename       = "BaoCaoDoanhThu_{$filename_start}_{$filename_end}.xlsx";

// Chống công thức Excel nguy hiểm (=, +, -, @)
function clean_excel_text(?string $str): string {
    $s = trim((string)$str);
    if ($s !== '' && in_array(substr($s, 0, 1), ['=', '+', '-', '@', '|', '%'])) {
        $s = "'" . $s;
    }
    return $s;
}

// ── 3. XUẤT EXCEL BẰNG PHPSPREADSHEET NẾU CÓ SẴN ──
$autoload_file = BASE_PATH . '/vendor/autoload.php';
if (file_exists($autoload_file)) {
    require_once $autoload_file;
}

if (class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Báo Cáo Doanh Thu');

    // Cài đặt font chung
    $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

    // Tiêu đề lớn
    $sheet->setCellValue('A1', 'BÁO CÁO DOANH THU – MIỀN TÂY TRAVEL');
    $sheet->mergeCells('A1:K1');
    $sheet->getStyle('A1')->getFont()->setSize(16)->setBold(true)->getColor()->setRGB('00284D');
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    // Thông tin báo cáo
    $sheet->setCellValue('A2', 'Khoảng thời gian: ' . date('d/m/Y', strtotime($start_date)) . ' – ' . date('d/m/Y', strtotime($end_date)));
    $sheet->mergeCells('A2:K2');
    $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('475569');
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $sheet->setCellValue('A3', 'Thời điểm xuất báo cáo: ' . $export_time);
    $sheet->mergeCells('A3:K3');
    $sheet->getStyle('A3')->getFont()->setSize(10)->getColor()->setRGB('64748B');
    $sheet->getStyle('A3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    if ($da_huy['so'] > 0) {
        $sheet->setCellValue('A4', 'Lưu ý: không tính ' . $da_huy['so'] . ' giao dịch của đơn đã hủy (tổng ' . number_format($da_huy['tien'], 0, ',', '.') . ' ₫ đã thu, cần hoàn tiền cho khách).');
        $sheet->mergeCells('A4:K4');
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setBold(true)->getColor()->setRGB('C2410C');
        $sheet->getStyle('A4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    }

    // Thẻ tổng kết
    $sheet->setCellValue('A5', 'Tổng doanh thu đã thanh toán:');
    $sheet->setCellValue('C5', $total_amount);
    $sheet->getStyle('A5')->getFont()->setBold(true);
    $sheet->getStyle('C5')->getFont()->setBold(true)->getColor()->setRGB('059669');
    $sheet->getStyle('C5')->getNumberFormat()->setFormatCode('#,##0 "₫"');

    $sheet->setCellValue('A6', 'Tổng số giao dịch thành công:');
    $sheet->setCellValue('C6', $total_transactions);
    $sheet->getStyle('A6')->getFont()->setBold(true);
    $sheet->getStyle('C6')->getFont()->setBold(true);

    $sheet->setCellValue('E6', 'Số đơn đã thanh toán:');
    $sheet->setCellValue('G6', $total_successful_bookings);
    $sheet->getStyle('E6')->getFont()->setBold(true);
    $sheet->getStyle('G6')->getFont()->setBold(true);

    // Doanh thu theo từng dịch vụ
    $sheet->setCellValue('A7', 'Doanh thu theo dịch vụ:');
    $sheet->getStyle('A7')->getFont()->setBold(true);
    $o_dv = [['C', 'Tour', 'tour'], ['E', 'Khách sạn', 'phong'], ['G', 'Vé máy bay', 've']];
    foreach ($o_dv as [$cot, $nhan, $k]) {
        $cot_tien = chr(ord($cot) + 1);
        $sheet->setCellValue("{$cot}7", $nhan . ' (' . $theo_loai[$k]['so'] . ' GD):');
        $sheet->setCellValue("{$cot_tien}7", $theo_loai[$k]['tien']);
        $sheet->getStyle("{$cot}7")->getFont()->setBold(true);
        $sheet->getStyle("{$cot_tien}7")->getNumberFormat()->setFormatCode('#,##0 "₫"');
    }

    // Header bảng chi tiết (Hàng 9)
    $headers = [
        'A9' => 'STT',
        'B9' => 'Mã Đơn Hàng',
        'C9' => 'Loại Dịch Vụ',
        'D9' => 'Mã Đơn',
        'E9' => 'Khách Hàng',
        'F9' => 'Số Điện Thoại',
        'G9' => 'Phương Thức TT',
        'H9' => 'Mã Giao Dịch Cổng',
        'I9' => 'Ngày Giờ Thanh Toán',
        'J9' => 'Số Tiền (VNĐ)',
        'K9' => 'Trạng Thái'
    ];
    foreach ($headers as $cell => $text) {
        $sheet->setCellValue($cell, $text);
    }

    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '00284D']],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            'wrapText'   => true
        ]
    ];
    $sheet->getStyle('A9:K9')->applyFromArray($headerStyle);
    $sheet->getRowDimension(9)->setRowHeight(28);

    // Đổ dữ liệu hàng chi tiết
    $rowIdx = 10;
    $stt = 1;
    $giua = \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER;
    foreach ($rows as $item) {
        $sheet->setCellValue("A{$rowIdx}", $stt++);
        $sheet->setCellValueExplicit("B{$rowIdx}", clean_excel_text($item['ma_don_hang']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue("C{$rowIdx}", $ten_loai[$item['loai']] ?? 'Tour');
        $sheet->setCellValue("D{$rowIdx}", (int)$item['ma_don']);
        $sheet->setCellValue("E{$rowIdx}", clean_excel_text($item['ten_khach_hang']));
        $sheet->setCellValueExplicit("F{$rowIdx}", clean_excel_text($item['so_dien_thoai']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue("G{$rowIdx}", clean_excel_text($item['phuong_thuc_thanh_toan'] ?? ''));
        $sheet->setCellValueExplicit("H{$rowIdx}", clean_excel_text($item['ma_giao_dich']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $paidDt = !empty($item['thoi_gian_thanh_toan']) ? date('d/m/Y H:i', strtotime($item['thoi_gian_thanh_toan'])) : '';
        $sheet->setCellValue("I{$rowIdx}", $paidDt);
        $sheet->setCellValue("J{$rowIdx}", (float)$item['so_tien']);
        $sheet->setCellValue("K{$rowIdx}", 'Đã thanh toán');

        foreach (['A', 'C', 'D', 'F', 'G', 'I', 'K'] as $c) {
            $sheet->getStyle("{$c}{$rowIdx}")->getAlignment()->setHorizontal($giua);
        }
        $sheet->getStyle("J{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("K{$rowIdx}")->getFont()->getColor()->setRGB('059669');
        $rowIdx++;
    }

    // Hàng tổng kết cuối bảng (có dữ liệu thì cộng bằng công thức, không có thì ghi 0)
    $sheet->setCellValue("A{$rowIdx}", 'TỔNG CỘNG DOANH THU:');
    $sheet->mergeCells("A{$rowIdx}:I{$rowIdx}");
    $sheet->setCellValue("J{$rowIdx}", $rowIdx > 10 ? "=SUM(J10:J" . ($rowIdx - 1) . ")" : 0);
    $sheet->getStyle("A{$rowIdx}:K{$rowIdx}")->applyFromArray([
        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '00284D']],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]
    ]);
    $sheet->getStyle("J{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0 "₫"');
    if ($rowIdx === 10) {
        $sheet->setCellValue('A10', 'Không có giao dịch thanh toán thành công trong khoảng ngày này.');
        $sheet->mergeCells('A10:K10');
        $sheet->getStyle('A10')->getAlignment()->setHorizontal($giua);
        $sheet->getStyle('A10')->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        $rowIdx = 11;
        $sheet->setCellValue("A{$rowIdx}", 'TỔNG CỘNG DOANH THU:');
        $sheet->mergeCells("A{$rowIdx}:I{$rowIdx}");
        $sheet->setCellValue("J{$rowIdx}", 0);
        $sheet->getStyle("A{$rowIdx}:K{$rowIdx}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '00284D']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]
        ]);
        $sheet->getStyle("J{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0 "₫"');
    }

    // Kẻ viền bảng, cố định hàng tiêu đề, bộ lọc
    $sheet->getStyle("A9:K{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
    $sheet->freezePane('A10');
    if ($total_transactions > 0) { $sheet->setAutoFilter('A9:K' . ($rowIdx - 1)); }
    foreach (range('A', 'K') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Sheet 2: doanh thu theo từng ngày trong khoảng đã chọn (đủ mọi ngày, kể cả ngày không có giao dịch)
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('Theo ngày');
    $sheet2->setCellValue('A1', 'DOANH THU THEO NGÀY');
    $sheet2->mergeCells('A1:D1');
    $sheet2->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('00284D');
    $sheet2->setCellValue('A2', 'Khoảng thời gian: ' . date('d/m/Y', strtotime($start_date)) . ' – ' . date('d/m/Y', strtotime($end_date)));
    $sheet2->mergeCells('A2:D2');
    $sheet2->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('475569');
    foreach (['A4' => 'Ngày', 'B4' => 'Thứ', 'C4' => 'Số giao dịch', 'D4' => 'Doanh thu (VNĐ)'] as $cell => $text) {
        $sheet2->setCellValue($cell, $text);
    }
    $sheet2->getStyle('A4:D4')->applyFromArray($headerStyle);
    $thu = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
    $r2 = 5;
    foreach ($theo_ngay as $ngay => $v) {
        $sheet2->setCellValue("A{$r2}", date('d/m/Y', strtotime($ngay)));
        $sheet2->setCellValue("B{$r2}", $thu[(int)date('w', strtotime($ngay))]);
        $sheet2->setCellValue("C{$r2}", $v['so']);
        $sheet2->setCellValue("D{$r2}", $v['tien']);
        $sheet2->getStyle("D{$r2}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet2->getStyle("A{$r2}:C{$r2}")->getAlignment()->setHorizontal($giua);
        if ($v['so'] === 0) { $sheet2->getStyle("A{$r2}:D{$r2}")->getFont()->getColor()->setRGB('94A3B8'); }
        $r2++;
    }
    $sheet2->setCellValue("A{$r2}", 'TỔNG CỘNG');
    $sheet2->mergeCells("A{$r2}:B{$r2}");
    $sheet2->setCellValue("C{$r2}", "=SUM(C5:C" . ($r2 - 1) . ")");
    $sheet2->setCellValue("D{$r2}", "=SUM(D5:D" . ($r2 - 1) . ")");
    $sheet2->getStyle("A{$r2}:D{$r2}")->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => '00284D']],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
    ]);
    $sheet2->getStyle("D{$r2}")->getNumberFormat()->setFormatCode('#,##0 "₫"');
    $sheet2->getStyle("A{$r2}:D{$r2}")->getAlignment()->setHorizontal($giua);
    $sheet2->getStyle("A4:D{$r2}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
    $sheet2->freezePane('A5');
    foreach (range('A', 'D') as $col) { $sheet2->getColumnDimension($col)->setAutoSize(true); }
    $spreadsheet->setActiveSheetIndex(0);
    // Gửi file XLSX về browser
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
    header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// ── 4. FALLBACK: TẠO FILE XLSX NGUYÊN BẢN BẰNG ZIPARCHIVE + SPREADSHEETML ──
function xe(string $s): string {
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$rows_xml = '';
$rows_xml .= "<row r=\"1\"><c r=\"A1\" t=\"inlineStr\"><is><t>BÁO CÁO DOANH THU – MIỀN TÂY TRAVEL</t></is></c></row>";
$rows_xml .= "<row r=\"2\"><c r=\"A2\" t=\"inlineStr\"><is><t>Khoảng thời gian: " . xe(date('d/m/Y', strtotime($start_date))) . " – " . xe(date('d/m/Y', strtotime($end_date))) . "</t></is></c></row>";
$rows_xml .= "<row r=\"3\"><c r=\"A3\" t=\"inlineStr\"><is><t>Thời điểm xuất: " . xe($export_time) . "</t></is></c></row>";
$rows_xml .= "<row r=\"4\"></row>";
$rows_xml .= "<row r=\"5\"><c r=\"A5\" t=\"inlineStr\"><is><t>Tổng doanh thu (Paid):</t></is></c><c r=\"B5\" t=\"inlineStr\"><is><t>" . xe(number_format($total_amount, 0, ',', '.')) . " VNĐ</t></is></c></row>";
$rows_xml .= "<row r=\"6\"><c r=\"A6\" t=\"inlineStr\"><is><t>Số giao dịch thành công:</t></is></c><c r=\"B6\"><v>" . (int)$total_transactions . "</v></c></row>";
$rows_xml .= "<row r=\"7\"></row>";

$headers = ['STT','Mã đơn hàng','Mã đơn','Khách hàng','SĐT','Phương thức TT','Mã giao dịch','Ngày giờ TT','Số tiền (VNĐ)','Trạng thái'];
$cols    = ['A','B','C','D','E','F','G','H','I','J'];
$rows_xml .= "<row r=\"8\">";
foreach ($headers as $i => $h) {
    $rows_xml .= "<c r=\"{$cols[$i]}8\" t=\"inlineStr\"><is><t>" . xe($h) . "</t></is></c>";
}
$rows_xml .= "</row>";

$r = 9;
$stt = 1;
foreach ($rows as $row) {
    $rows_xml .= "<row r=\"{$r}\">";
    $rows_xml .= "<c r=\"A{$r}\"><v>{$stt}</v></c>";
    $rows_xml .= "<c r=\"B{$r}\" t=\"inlineStr\"><is><t>" . xe(clean_excel_text($row['ma_don_hang'] ?? '')) . "</t></is></c>";
    $rows_xml .= "<c r=\"C{$r}\"><v>" . (int)($row['ma_don'] ?? 0) . "</v></c>";
    $rows_xml .= "<c r=\"D{$r}\" t=\"inlineStr\"><is><t>" . xe(clean_excel_text($row['ten_khach_hang'] ?? '')) . "</t></is></c>";
    $rows_xml .= "<c r=\"E{$r}\" t=\"inlineStr\"><is><t>" . xe(clean_excel_text($row['so_dien_thoai'] ?? '')) . "</t></is></c>";
    $rows_xml .= "<c r=\"F{$r}\" t=\"inlineStr\"><is><t>" . xe(clean_excel_text($row['phuong_thuc_thanh_toan'] ?? '')) . "</t></is></c>";
    $rows_xml .= "<c r=\"G{$r}\" t=\"inlineStr\"><is><t>" . xe(clean_excel_text($row['ma_giao_dich'] ?? '')) . "</t></is></c>";
    $rows_xml .= "<c r=\"H{$r}\" t=\"inlineStr\"><is><t>" . xe(!empty($row['thoi_gian_thanh_toan']) ? date('d/m/Y H:i', strtotime($row['thoi_gian_thanh_toan'])) : '') . "</t></is></c>";
    $rows_xml .= "<c r=\"I{$r}\"><v>" . (float)($row['so_tien'] ?? 0) . "</v></c>";
    $rows_xml .= "<c r=\"J{$r}\" t=\"inlineStr\"><is><t>Paid</t></is></c>";
    $rows_xml .= "</row>";
    $r++;
    $stt++;
}

$rows_xml .= "<row r=\"{$r}\">";
$rows_xml .= "<c r=\"H{$r}\" t=\"inlineStr\"><is><t>TỔNG CỘNG</t></is></c>";
$rows_xml .= "<c r=\"I{$r}\"><v>{$total_amount}</v></c>";
$rows_xml .= "</row>";

$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

$workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Doanh Thu" sheetId="1" r:id="rId1"/></sheets>
</workbook>';

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>
  <fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>
</styleSheet>';

$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>' . $rows_xml . '</sheetData>
</worksheet>';

$zip_file = tempnam(sys_get_temp_dir(), 'xlsx_');
$zip = new ZipArchive();
if ($zip->open($zip_file, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    exit('Không thể tạo file Excel.');
}

$zip->addFromString('[Content_Types].xml',        $content_types);
$zip->addFromString('_rels/.rels',                $rels);
$zip->addFromString('xl/workbook.xml',            $workbook);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbook_rels);
$zip->addFromString('xl/styles.xml',              $styles);
$zip->addFromString('xl/worksheets/sheet1.xml',   $sheet);
$zip->close();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
header('Content-Length: ' . filesize($zip_file));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($zip_file);
unlink($zip_file);
exit;
