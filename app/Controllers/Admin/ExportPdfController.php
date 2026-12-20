<?php
/**
 * export_pdf.php - Xuất HÓA ĐƠN DỊCH VỤ DU LỊCH (PDF hoặc bản in trên trình duyệt)
 * Miền Tây Travel
 *
 * Bố cục theo mẫu: tiêu đề → thông tin công ty → thông tin khách hàng → bảng chi tiết dịch vụ (có tổng cộng)
 * → hình thức thanh toán (ô tick) → ghi chú → ngày lập và chữ ký người lập hóa đơn.
 * Chỉ chủ đơn hoặc quản trị mới xem được. Ô nào không có dữ liệu thì để trống (không in dòng chấm).
 */

include APP_PATH . '/bootstrap.php';

// Kiểm tra quyền truy cập: Người dùng phải đăng nhập hoặc Admin
$is_admin = isset($_SESSION['ma_quan_tri']);
$user_id = $_SESSION['ma_nguoi_dung'] ?? null;

if (!$is_admin && !$user_id) {
    echo "<script>alert('Vui lòng đăng nhập để xem hoặc tải hóa đơn đặt tour!'); window.location.href=" . json_encode(url_dang_nhap('my_bookings.php')) . ";</script>";
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("Mã đơn hàng không hợp lệ!");
}

// Truy vấn thông tin chi tiết đơn đặt tour với Prepared Statement
$sql = "SELECT don_dat_tour.*, tours.ten_tour, tours.noi_khoi_hanh, tours.gia as BasePrice, tours.thoi_luong, tours.anh_dai_dien,
               (SELECT g.ma_so FROM ma_giam_gia g WHERE g.ma_giam_gia = don_dat_tour.ma_giam_gia) AS ma_voucher,
               (SELECT d.ten_diem FROM diem_khoi_hanh d WHERE d.ma_diem_khoi_hanh = don_dat_tour.ma_diem_khoi_hanh) AS ten_diem_khoi_hanh
        FROM don_dat_tour 
        JOIN tours ON don_dat_tour.ma_tour = tours.ma_tour 
        WHERE don_dat_tour.ma_don = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$row) {
    die("Không tìm thấy thông tin đơn đặt tour #$id!");
}

// Kiểm tra phân quyền: User chỉ được xem vé của chính mình, Admin được xem tất cả
// (đơn không có chủ - ma_nguoi_dung rỗng - cũng chỉ admin được xem, tránh lộ hóa đơn cho người dùng khác)
if (!$is_admin && intval($row['ma_nguoi_dung'] ?? 0) !== intval($user_id)) {
    die("Bạn không có quyền truy cập vào hóa đơn này!");
}

/* ───────────── Chuẩn bị dữ liệu ───────────── */

/** Giá trị hiển thị: có dữ liệu thì in (đã escape), không có thì để trống. */
$hien = function ($v): string {
    return e(trim((string)$v));
};
$tien = fn($n): string => number_format((float)$n, 0, ',', '.');

// Thông tin công ty: lấy từ bảng cai_dat (admin sửa ở admin_cai_dat.php); thiếu thì dùng thông tin mặc định của website
$cty_ten = trim((string)(cai_dat_lay('ten_website') ?? '')) ?: 'MIỀN TÂY TRAVEL';
$cty_dia_chi = trim((string)(cai_dat_lay('dia_chi') ?? '')) ?: 'Xã Châu Thành, tỉnh Đồng Tháp';
$cty_sdt = trim((string)(cai_dat_lay('so_dien_thoai') ?? '')) ?: '0382 123 805';
$cty_email = trim((string)(cai_dat_lay('email_lien_he') ?? '')) ?: 'contact@mientaytravel.vn';

// Thông tin khách hàng (từ đơn)
$khach_ten = $row['ten_khach_hang'] ?? '';
$khach_sdt = $row['so_dien_thoai'] ?? '';
$khach_email = $row['email_lien_he'] ?? '';
$khach_dia_chi = $row['dia_chi_lien_he'] ?? '';

$ngay_di = !empty($row['ngay_khoi_hanh']) ? date('d/m/Y', strtotime($row['ngay_khoi_hanh'])) : '';
$ten_tour = (string)($row['ten_tour'] ?? 'Tour Miền Tây');
$noi_di = trim((string)($row['ten_diem_khoi_hanh'] ?? '')) ?: trim((string)($row['noi_khoi_hanh'] ?? ''));
// Dòng phụ dưới tên tour: ngày khởi hành, nơi khởi hành, thời lượng
$phu_tour = [];
if ($ngay_di !== '') { $phu_tour[] = 'Khởi hành: ' . $ngay_di; }
if ($noi_di !== '') { $phu_tour[] = 'Từ: ' . $noi_di; }
if (trim((string)($row['thoi_luong'] ?? '')) !== '') { $phu_tour[] = 'Thời lượng: ' . trim((string)$row['thoi_luong']); }
$phu_tour = implode(' | ', $phu_tour);

// Chi tiết dịch vụ: mỗi nhóm khách (người lớn / trẻ em / em bé) một dòng với đơn giá đã chốt lúc đặt.
// Mỗi dòng: [tên dịch vụ, dòng phụ, số lượng, đơn giá]
$dong = [];
$nl = (int)($row['so_nguoi_lon'] ?? 0); $te = (int)($row['so_tre_em'] ?? 0); $eb = (int)($row['so_em_be'] ?? 0);
$gia_nl = (int)($row['don_gia_nguoi_lon'] ?? 0);
$tong_tien = (float)($row['tong_tien'] ?? 0);
$giam_voucher = (int)($row['giam_voucher'] ?? 0);
$ma_voucher = trim((string)($row['ma_voucher'] ?? ''));
if (($nl + $te + $eb) > 0 && $gia_nl > 0) {
    if ($nl > 0) { $dong[] = [$ten_tour . ' - Người lớn', $phu_tour, $nl, $gia_nl]; }
    if ($te > 0) { $dong[] = [$ten_tour . ' - Trẻ em (2 - 11 tuổi)', $phu_tour, $te, (int)($row['don_gia_tre_em'] ?? 0)]; }
    if ($eb > 0) { $dong[] = [$ten_tour . ' - Em bé (dưới 2 tuổi, không chiếm chỗ)', $phu_tour, $eb, (int)($row['don_gia_em_be'] ?? 0)]; }
} else {
    // Đơn cũ chưa tách nhóm tuổi: một dòng với đơn giá bình quân
    $so = max(1, (int)($row['so_nguoi'] ?? 1));
    $dong[] = [$ten_tour, $phu_tour, $so, (int)round(($tong_tien + $giam_voucher) / $so)];
}
if ($giam_voucher > 0) { $dong[] = ['Giảm giá bằng mã voucher' . ($ma_voucher !== '' ? ' ' . $ma_voucher : ''), '', 1, -$giam_voucher]; }

// Tóm tắt giảm giá: giá niêm yết → khuyến mãi của tour (đã trừ sẵn vào đơn giá) → voucher → số tiền phải trả
$gia_niem_yet = (int)($row['tong_tien_goc'] ?? 0);
$tong_giam = (int)($row['muc_giam_gia'] ?? 0);
$giam_khuyen_mai = max(0, $tong_giam - $giam_voucher);
$co_tom_tat = $gia_niem_yet > 0 && $tong_giam > 0;
// Nếu còn chênh lệch giữa các dòng và tổng tiền đơn (giảm giá khác...) thì thêm một dòng điều chỉnh để bảng luôn cộng đúng
$tong_dong = 0; foreach ($dong as $d) { $tong_dong += $d[2] * $d[3]; }
$chenh = (int)round($tong_tien - $tong_dong);
if ($chenh !== 0) { $dong[] = [$chenh < 0 ? 'Giảm giá khác' : 'Phụ thu / điều chỉnh', '', 1, $chenh]; }

// Hình thức thanh toán: ô tick theo phương thức khách đã chọn (VNPay thanh toán bằng thẻ / QR nên tick ở "Thẻ tín dụng")
$pt = mb_strtolower(trim((string)($row['phuong_thuc_thanh_toan'] ?? '')), 'UTF-8');
$chon = ['tien_mat' => $pt === 'tiền mặt', 'chuyen_khoan' => $pt === 'chuyển khoản', 'the' => (strpos($pt, 'vnpay') !== false || strpos($pt, 'thẻ') !== false)];
$tt_thanh_toan = (string)($row['trang_thai_thanh_toan'] ?? '');
$tt_nhan = $tt_thanh_toan === 'Đã thanh toán' ? 'Đã thanh toán' : ($tt_thanh_toan === 'Hoàn tiền' ? 'Đã hoàn tiền' : 'Chưa thanh toán');
$o_tick = fn(bool $b): string => '<span class="o-tick">' . ($b ? 'X' : '&nbsp;') . '</span>';

// Ghi chú: mã đơn / mã đặt chỗ để đối chiếu, kèm ghi chú của khách (nếu có)
$ghi_chu = 'Mã đặt tour #' . $id . (!empty($row['ma_dat_cho']) ? ' - Mã đặt chỗ ' . $row['ma_dat_cho'] : '');
if (trim((string)($row['ghi_chu_khach'] ?? '')) !== '') { $ghi_chu .= '. ' . trim((string)$row['ghi_chu_khach']); }

// Tùy chọn xem bản in HTML trực tiếp trên trình duyệt
$format = $_GET['format'] ?? 'pdf';

/* ───────────── Mẫu HTML dùng chung cho PDF và bản in ───────────── */
ob_start();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Hóa đơn dịch vụ du lịch #<?= $id ?> - <?= e($cty_ten) ?></title>
    <style>
        @page { margin: 22mm 20mm 20mm 20mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Serif", "Times New Roman", serif; font-size: 12px; color: #000; line-height: 1.55; margin: 0; }
        .trang { max-width: 720px; margin: 0 auto; }
        h1 { font-size: 16px; text-align: center; text-transform: uppercase; margin: 0 0 22px 0; }
        h2 { font-size: 13px; text-transform: uppercase; margin: 16px 0 6px 0; }
        table { border-collapse: collapse; }
        .dong-tt { width: 100%; margin: 0 0 4px 0; }
        .dong-tt td { padding: 2px 0; vertical-align: bottom; }
        .dong-tt td.nhan { white-space: nowrap; padding-right: 8px; }
        .dong-tt td.gia-tri { width: 100%; }
        .dong-tt td.thut { padding-left: 18px; }
        .bang { width: 100%; margin-top: 4px; }
        .bang th, .bang td { border: 1px solid #000; padding: 7px 6px; font-size: 11.5px; }
        .bang th { text-align: center; font-weight: bold; }
        .bang td.giua { text-align: center; }
        .bang td.phai { text-align: right; white-space: nowrap; }
        .bang .phu { font-size: 10px; color: #333; margin-top: 2px; }
        .tom-tat { margin: 8px 0 0 auto; font-size: 11.5px; }
        .tom-tat td { padding: 3px 0 3px 18px; }
        .tom-tat td.phai { text-align: right; white-space: nowrap; }
        .tom-tat tr.cuoi td { font-weight: bold; border-top: 1px solid #000; }
        .bang tr.tong td { font-weight: bold; padding-top: 10px; padding-bottom: 10px; }
        .o-tick { display: inline-block; width: 12px; height: 12px; border: 1px solid #000; text-align: center; font-size: 10px; line-height: 11px; font-weight: bold; margin-right: 8px; vertical-align: middle; }
        .tt-dong { margin: 6px 0 6px 24px; }
        .ky { margin-top: 16px; text-align: right; }
        .ky .chu-ky { display: inline-block; text-align: center; min-width: 200px; margin-right: 6px; }
        .ky .khoang-ky { height: 70px; }
        .no-print { text-align: center; margin: 0 0 20px 0; font-family: Arial, sans-serif; }
        .nut { background: #00558F; color: #fff; padding: 9px 18px; font-size: 14px; font-weight: bold; border-radius: 6px; margin: 0 5px; text-decoration: none; display: inline-block; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
<?php if ($format === 'html'): ?>
    <div class="no-print">
        <a href="javascript:window.print()" class="nut">In hóa đơn</a>
        <a href="export_pdf.php?id=<?= $id ?>&amp;format=pdf" class="nut" style="background:#10B981;">Tải file PDF</a>
        <a href="my_bookings.php" class="nut" style="background:#64748B;">Quay lại</a>
    </div>
<?php endif; ?>
<div class="trang">
    <h1>Hóa đơn dịch vụ du lịch</h1>

    <h2>Công ty: <?= e($cty_ten) ?></h2>
    <table class="dong-tt"><tr><td class="nhan">Địa chỉ:</td><td class="gia-tri"><?= $hien($cty_dia_chi) ?></td></tr></table>
    <table class="dong-tt"><tr>
        <td class="nhan">Số điện thoại:</td><td class="gia-tri" style="width:40%;"><?= $hien($cty_sdt) ?></td>
        <td class="nhan thut">Email:</td><td class="gia-tri"><?= $hien($cty_email) ?></td>
    </tr></table>
    <table class="dong-tt"><tr><td class="nhan">Mã số thuế:</td><td class="gia-tri">&nbsp;</td></tr></table>

    <h2>Thông tin khách hàng</h2>
    <table class="dong-tt"><tr><td class="nhan">- Họ và tên:</td><td class="gia-tri"><?= $hien($khach_ten) ?></td></tr></table>
    <table class="dong-tt"><tr>
        <td class="nhan">- Số điện thoại:</td><td class="gia-tri" style="width:38%;"><?= $hien($khach_sdt) ?></td>
        <td class="nhan thut">Email:</td><td class="gia-tri"><?= $hien($khach_email) ?></td>
    </tr></table>
    <table class="dong-tt"><tr><td class="nhan">- Địa chỉ:</td><td class="gia-tri"><?= $hien($khach_dia_chi) ?></td></tr></table>

    <h2>Chi tiết dịch vụ</h2>
    <table class="bang">
        <tr>
            <th style="width:8%;">STT</th>
            <th>Dịch vụ</th>
            <th style="width:11%;">Số lượng</th>
            <th style="width:17%;">Đơn giá (VNĐ)</th>
            <th style="width:19%;">Thành tiền (VNĐ)</th>
        </tr>
        <?php foreach ($dong as $i => [$ten_dv, $phu_dv, $sl, $don_gia]): ?>
        <tr>
            <td class="giua"><?= $i + 1 ?></td>
            <td><?= e($ten_dv) ?><?php if ($phu_dv !== ''): ?><div class="phu"><?= e($phu_dv) ?></div><?php endif; ?></td>
            <td class="giua"><?= (int)$sl ?></td>
            <td class="phai"><?= $don_gia < 0 ? '-' . $tien(-$don_gia) : $tien($don_gia) ?></td>
            <td class="phai"><?php $tt = $sl * $don_gia; echo $tt < 0 ? '-' . $tien(-$tt) : $tien($tt); ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="tong">
            <td colspan="2" class="giua">Tổng cộng</td>
            <td></td>
            <td></td>
            <td class="phai"><?= $tien($tong_tien) ?></td>
        </tr>
    </table>

    <?php if ($co_tom_tat): ?>
    <table class="tom-tat">
        <tr><td>Giá niêm yết (chưa giảm)</td><td class="phai"><?= $tien($gia_niem_yet) ?></td></tr>
        <?php if ($giam_khuyen_mai > 0): ?><tr><td>Khuyến mãi của tour (đã trừ vào đơn giá)</td><td class="phai">-<?= $tien($giam_khuyen_mai) ?></td></tr><?php endif; ?>
        <?php if ($giam_voucher > 0): ?><tr><td>Voucher<?= $ma_voucher !== '' ? ' ' . e($ma_voucher) : '' ?></td><td class="phai">-<?= $tien($giam_voucher) ?></td></tr><?php endif; ?>
        <tr class="cuoi"><td>Số tiền phải thanh toán</td><td class="phai"><?= $tien($tong_tien) ?></td></tr>
    </table>
    <?php endif; ?>

    <h2 style="margin-top:18px;">Hình thức thanh toán:</h2>
    <div class="tt-dong"><?= $o_tick($chon['tien_mat']) ?>Tiền mặt</div>
    <div class="tt-dong"><?= $o_tick($chon['chuyen_khoan']) ?>Chuyển khoản</div>
    <div class="tt-dong"><?= $o_tick($chon['the']) ?>Thẻ tín dụng<?= strpos($pt, 'vnpay') !== false ? ' (qua cổng VNPay)' : '' ?></div>
    <div class="tt-dong">Tình trạng thanh toán: <b><?= e($tt_nhan) ?></b></div>

    <h2>Ghi chú khác (nếu có):</h2>
    <div><?= e($ghi_chu) ?></div>

    <div class="ky">
        <div class="chu-ky">
            <div>Ngày lập hóa đơn: <?= date('d') ?> / <?= date('m') ?> / <?= date('Y') ?></div>
            <div style="margin-top:10px;"><b>Người lập hóa đơn</b></div>
            <div>(Ký, ghi rõ họ tên)</div>
            <div class="khoang-ky"></div>
        </div>
    </div>
</div>
</body>
</html>
<?php
$html_content = (string)ob_get_clean();

if ($format === 'html') {
    echo $html_content;
    exit();
}

// Xuất file PDF bằng Dompdf
$autoload_path = BASE_PATH . '/vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
    
    if (class_exists('Dompdf\Dompdf')) {
        try {
            $options = new Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('defaultFont', 'DejaVu Serif');
            
            $dompdf = new Dompdf\Dompdf($options);
            $dompdf->loadHtml($html_content, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            // Stream file PDF trực tiếp cho người dùng tải về
            $filename = "HoaDon_MienTayTravel_#{$id}.pdf";
            $dompdf->stream($filename, ["Attachment" => 0]); // 0: Mở xem trực tiếp trên tab mới, hỗ trợ in / lưu
            exit();
        } catch (\Throwable $e) {
            // Nếu có lỗi Dompdf, tự động chuyển về trang in HTML sắc nét
            header("Location: export_pdf.php?id={$id}&format=html");
            exit();
        }
    }
}

// Fallback nếu thư viện PDF chưa nạp được: hiển thị giao diện HTML hỗ trợ lệnh in
echo $html_content;
exit();
