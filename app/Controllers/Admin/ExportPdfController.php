<?php
include APP_PATH . '/bootstrap.php';

$is_admin = isset($_SESSION['ma_quan_tri']);
$user_id = $_SESSION['ma_nguoi_dung'] ?? null;

if (!$is_admin && !$user_id) {
    echo "<script>alert('Vui lòng đăng nhập để xem hoặc tải hóa đơn!'); window.location.href=" . json_encode(url_dang_nhap('my_bookings.php')) . ";</script>";
    exit();
}

$loai = (string)($_GET['loai'] ?? 'tour');
if (!in_array($loai, ['tour', 'phong', 've'], true)) {
    die("Loại đơn hàng không hợp lệ!");
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("Mã đơn hàng không hợp lệ!");
}

if ($loai === 'tour') {
    $sql = "SELECT don_dat_tour.*, tours.ten_tour, tours.noi_khoi_hanh, tours.gia as BasePrice, tours.thoi_luong, tours.anh_dai_dien,
                   (SELECT g.ma_so FROM ma_giam_gia g WHERE g.ma_giam_gia = don_dat_tour.ma_giam_gia) AS ma_voucher,
                   (SELECT d.ten_diem FROM diem_khoi_hanh d WHERE d.ma_diem_khoi_hanh = don_dat_tour.ma_diem_khoi_hanh) AS ten_diem_khoi_hanh
            FROM don_dat_tour
            JOIN tours ON don_dat_tour.ma_tour = tours.ma_tour
            WHERE don_dat_tour.ma_don = ?";
    $ten_loai_loi = 'đơn đặt tour';
} elseif ($loai === 'phong') {
    $sql = "SELECT b.*, h.ten_khach_san, h.ma_so AS ma_ks, h.dia_chi AS dia_chi_ks, h.thanh_pho, h.so_dien_thoai_lien_he AS sdt_ks, r.ten_loai_phong
            FROM don_dat_phong b
            LEFT JOIN khach_san h ON h.ma_khach_san = b.ma_khach_san
            LEFT JOIN phong_khach_san r ON r.ma_phong_khach_san = b.ma_phong_khach_san
            WHERE b.ma_don_dat_phong = ?";
    $ten_loai_loi = 'đơn đặt phòng';
} else {
    $sql = "SELECT b.*, sd.ten_san_bay AS sb_di, sd.thanh_pho AS tp_di, sa.ten_san_bay AS sb_den, sa.thanh_pho AS tp_den
            FROM don_ve_may_bay b
            LEFT JOIN san_bay sd ON sd.ma_san_bay = b.san_bay_di
            LEFT JOIN san_bay sa ON sa.ma_san_bay = b.san_bay_den
            WHERE b.ma_don_ve_may_bay = ?";
    $ten_loai_loi = 'đơn vé máy bay';
}

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$row) {
    die("Không tìm thấy thông tin {$ten_loai_loi} #$id!");
}

// Chỉ chủ đơn hoặc quản trị mới xem được (đơn rỗng ma_nguoi_dung chỉ admin xem)
if (!$is_admin && intval($row['ma_nguoi_dung'] ?? 0) !== intval($user_id)) {
    die("Bạn không có quyền truy cập vào hóa đơn này!");
}

$gd = null;
if ($loai !== 'tour') {
    $col_gd = $loai === 'phong' ? 'ma_don_dat_phong' : 'ma_don_ve_may_bay';
    $st_gd = mysqli_prepare($conn, "SELECT ma_don_hang, ma_giao_dich, thoi_gian_thanh_toan, trang_thai FROM thanh_toan WHERE {$col_gd} = ? ORDER BY (trang_thai = 'Paid') DESC, ma_thanh_toan DESC LIMIT 1");
    mysqli_stmt_bind_param($st_gd, "i", $id);
    mysqli_stmt_execute($st_gd);
    $gd = mysqli_fetch_assoc(mysqli_stmt_get_result($st_gd)) ?: null;
    mysqli_stmt_close($st_gd);
}

$hien = function ($v): string {
    return e(trim((string)$v));
};
$tien = fn($n): string => number_format((float)$n, 0, ',', '.');

$cty_ten = trim((string)(cai_dat_lay('ten_website') ?? '')) ?: 'MIỀN TÂY TRAVEL';
$cty_dia_chi = trim((string)(cai_dat_lay('dia_chi') ?? '')) ?: 'Xã Châu Thành, tỉnh Đồng Tháp';
$cty_sdt = trim((string)(cai_dat_lay('so_dien_thoai') ?? '')) ?: '0382 123 805';
$cty_email = trim((string)(cai_dat_lay('email_lien_he') ?? '')) ?: 'contact@mientaytravel.vn';

$khach_ten = $row['ten_khach_hang'] ?? '';
$khach_sdt = $row['so_dien_thoai'] ?? '';
$khach_dia_chi = '';
$dong = [];
$co_tom_tat = false;
$cho_bao_gia = false;
$gia_niem_yet = 0;
$giam_khuyen_mai = 0;
$giam_voucher = 0;
$ma_voucher = '';
$tong_tien = (float)($row['tong_tien'] ?? 0);
$qs = $loai === 'tour' ? "id={$id}" : "loai={$loai}&id={$id}";

if ($loai === 'tour') {
    $tieu_de = 'Hóa đơn dịch vụ du lịch';
    $khach_email = $row['email_lien_he'] ?? '';
    $khach_dia_chi = $row['dia_chi_lien_he'] ?? '';
    $ngay_di = !empty($row['ngay_khoi_hanh']) ? date('d/m/Y', strtotime($row['ngay_khoi_hanh'])) : '';
    $ten_tour = (string)($row['ten_tour'] ?? 'Tour Miền Tây');
    $noi_di = trim((string)($row['ten_diem_khoi_hanh'] ?? '')) ?: trim((string)($row['noi_khoi_hanh'] ?? ''));
    $phu_tour = [];
    if ($ngay_di !== '') { $phu_tour[] = 'Khởi hành: ' . $ngay_di; }
    if ($noi_di !== '') { $phu_tour[] = 'Từ: ' . $noi_di; }
    if (trim((string)($row['thoi_luong'] ?? '')) !== '') { $phu_tour[] = 'Thời lượng: ' . trim((string)$row['thoi_luong']); }
    $phu_tour = implode(' | ', $phu_tour);

    $nl = (int)($row['so_nguoi_lon'] ?? 0);
    $te = (int)($row['so_tre_em'] ?? 0);
    $eb = (int)($row['so_em_be'] ?? 0);
    $gia_nl = (int)($row['don_gia_nguoi_lon'] ?? 0);
    $giam_voucher = (int)($row['giam_voucher'] ?? 0);
    $ma_voucher = trim((string)($row['ma_voucher'] ?? ''));
    if (($nl + $te + $eb) > 0 && $gia_nl > 0) {
        if ($nl > 0) { $dong[] = [$ten_tour . ' - Người lớn', $phu_tour, $nl, $gia_nl]; }
        if ($te > 0) { $dong[] = [$ten_tour . ' - Trẻ em (2 - 11 tuổi)', $phu_tour, $te, (int)($row['don_gia_tre_em'] ?? 0)]; }
        if ($eb > 0) { $dong[] = [$ten_tour . ' - Em bé (dưới 2 tuổi, không chiếm chỗ)', $phu_tour, $eb, (int)($row['don_gia_em_be'] ?? 0)]; }
    } else {
        $so = max(1, (int)($row['so_nguoi'] ?? 1));
        $dong[] = [$ten_tour, $phu_tour, $so, (int)round(($tong_tien + $giam_voucher) / $so)];
    }
    if ($giam_voucher > 0) { $dong[] = ['Giảm giá bằng mã voucher' . ($ma_voucher !== '' ? ' ' . $ma_voucher : ''), '', 1, -$giam_voucher]; }

    $gia_niem_yet = (int)($row['tong_tien_goc'] ?? 0);
    $tong_giam = (int)($row['muc_giam_gia'] ?? 0);
    $giam_khuyen_mai = max(0, $tong_giam - $giam_voucher);
    $co_tom_tat = $gia_niem_yet > 0 && $tong_giam > 0;

    $ghi_chu = 'Mã đặt tour #' . $id . (!empty($row['ma_dat_cho']) ? ' - Mã đặt chỗ ' . $row['ma_dat_cho'] : '');
    if (trim((string)($row['ghi_chu_khach'] ?? '')) !== '') { $ghi_chu .= '. ' . trim((string)$row['ghi_chu_khach']); }
    $filename = "HoaDon_MienTayTravel_#{$id}.pdf";
} elseif ($loai === 'phong') {
    $tieu_de = 'Phiếu đặt phòng khách sạn';
    $khach_email = $row['email'] ?? '';
    $ten_dv = trim(($row['ten_khach_san'] ?? 'Khách sạn') . (!empty($row['ten_loai_phong']) ? ' - ' . $row['ten_loai_phong'] : ''));
    $so_dem = max(1, (int)($row['tong_so_dem'] ?? 1));
    $so_phong = max(1, (int)($row['so_phong'] ?? 1));
    $so_khach = max(1, (int)($row['so_khach'] ?? 1));
    $phu = [];
    if (!empty($row['ngay_nhan_phong']) && !empty($row['ngay_tra_phong'])) {
        $phu[] = 'Nhận phòng: ' . date('d/m/Y', strtotime($row['ngay_nhan_phong'])) . ' - Trả phòng: ' . date('d/m/Y', strtotime($row['ngay_tra_phong']));
    }
    $phu[] = "{$so_dem} đêm x {$so_phong} phòng x {$so_khach} khách";
    $dia_chi_ks = trim((string)($row['dia_chi_ks'] ?? ''));
    if ($dia_chi_ks !== '') { $phu[] = 'Địa chỉ: ' . $dia_chi_ks; }
    elseif (!empty($row['thanh_pho'])) { $phu[] = 'Địa điểm: ' . $row['thanh_pho']; }
    if (!empty($row['ma_ks'])) { $phu[] = 'Mã KS: ' . $row['ma_ks']; }

    $sl = max(1, $so_dem * $so_phong);
    $dong[] = [$ten_dv, implode(' | ', $phu), $sl, (int)round($tong_tien / $sl)];

    $ghi_chu = 'Mã đơn phòng #' . $id . (!empty($row['ngay_tao']) ? ' - Đặt lúc ' . date('H:i d/m/Y', strtotime((string)$row['ngay_tao'])) : '');
    if (!empty($row['sdt_ks'])) { $ghi_chu .= ' - SĐT khách sạn: ' . $row['sdt_ks']; }
    if (($row['trang_thai'] ?? '') === 'Đã hủy') {
        $ghi_chu .= '. Đã hủy' . (!empty($row['ngay_huy']) ? ' lúc ' . date('H:i d/m/Y', strtotime((string)$row['ngay_huy'])) : '');
        if (!empty($row['ly_do_huy'])) { $ghi_chu .= ' (' . trim((string)$row['ly_do_huy']) . ')'; }
    }
    if (trim((string)($row['ghi_chu'] ?? '')) !== '') { $ghi_chu .= '. ' . trim((string)$row['ghi_chu']); }
    $filename = "PhieuDatPhong_MienTayTravel_#{$id}.pdf";
} else {
    $tieu_de = 'Phiếu đặt vé máy bay';
    $khach_email = $row['email'] ?? '';
    $hang_ghe_ten = ['ECONOMY' => 'Phổ thông', 'PREMIUM_ECONOMY' => 'Phổ thông đặc biệt', 'BUSINESS' => 'Thương gia'];
    $di = trim(($row['tp_di'] ?? '') . ' (' . ($row['san_bay_di'] ?? '') . ')');
    $den = trim(($row['tp_den'] ?? '') . ' (' . ($row['san_bay_den'] ?? '') . ')');
    $la_khu_hoi = ($row['loai_hanh_trinh'] ?? '') === 'roundtrip';
    $ten_dv = 'Vé máy bay ' . $di . ' → ' . $den . ' (' . ($la_khu_hoi ? 'Khứ hồi' : 'Một chiều') . ')';

    $phu = [];
    if (!empty($row['ngay_di'])) {
        $phu[] = 'Ngày đi: ' . date('d/m/Y', strtotime($row['ngay_di'])) . ($la_khu_hoi && !empty($row['ngay_ve']) ? ' - Ngày về: ' . date('d/m/Y', strtotime($row['ngay_ve'])) : '');
    }
    $phu[] = 'Hạng ghế: ' . ($hang_ghe_ten[$row['hang_ghe'] ?? ''] ?? (string)($row['hang_ghe'] ?? ''));
    $nl = (int)($row['so_nguoi_lon'] ?? 0);
    $te = (int)($row['so_tre_em'] ?? 0);
    $eb = (int)($row['so_em_be'] ?? 0);
    $hk = [];
    if ($nl > 0) { $hk[] = "{$nl} người lớn"; }
    if ($te > 0) { $hk[] = "{$te} trẻ em"; }
    if ($eb > 0) { $hk[] = "{$eb} em bé"; }
    $so_hk = max(1, (int)($row['so_hanh_khach'] ?? ($nl + $te + $eb)));
    $phu[] = "Hành khách: {$so_hk}" . ($hk ? ' (' . implode(', ', $hk) . ')' : '');
    if (!empty($row['sb_di']) && !empty($row['sb_den'])) { $phu[] = $row['sb_di'] . ' → ' . $row['sb_den']; }

    $cho_bao_gia = ($row['trang_thai'] ?? '') === 'Chờ báo giá' && $tong_tien <= 0;
    // Dùng số lượng = 1 gói để không phát sinh dòng bù lẻ khi đơn có cả người lớn, trẻ em, em bé
    $dong[] = [$ten_dv, implode(' | ', $phu), 1, $cho_bao_gia ? 0 : (int)round($tong_tien)];

    $ghi_chu = 'Mã đơn vé #' . $id . (!empty($row['ma_dat_cho']) ? ' - Mã đặt chỗ ' . $row['ma_dat_cho'] : '');
    if (!empty($row['ngay_tao'])) { $ghi_chu .= ' - Đặt lúc ' . date('H:i d/m/Y', strtotime((string)$row['ngay_tao'])); }
    $ghi_chu .= '. Lưu ý: Phiếu ghi nhận đơn theo bảng giá/báo giá; vé điện tử hãng bay được nhân viên xác nhận và gửi sau khi xuất vé.';
    if (($row['trang_thai'] ?? '') === 'Đã hủy') {
        $ghi_chu .= ' Đã hủy' . (!empty($row['ngay_huy']) ? ' lúc ' . date('H:i d/m/Y', strtotime((string)$row['ngay_huy'])) : '');
        if (!empty($row['ly_do_huy'])) { $ghi_chu .= ' (' . trim((string)$row['ly_do_huy']) . ')'; }
        $ghi_chu .= '.';
    }
    if (trim((string)($row['ghi_chu'] ?? '')) !== '') { $ghi_chu .= ' ' . trim((string)$row['ghi_chu']); }
    $ma_ve = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($row['ma_dat_cho'] ?? ''));
    $filename = 'PhieuVeMayBay_MienTayTravel_' . ($ma_ve !== '' ? $ma_ve : "#{$id}") . '.pdf';
}

if (!$cho_bao_gia) {
    $tong_dong = 0;
    foreach ($dong as $d) { $tong_dong += $d[2] * $d[3]; }
    $chenh = (int)round($tong_tien - $tong_dong);
    if ($chenh !== 0) { $dong[] = [$chenh < 0 ? 'Giảm giá khác' : 'Phụ thu / điều chỉnh', '', 1, $chenh]; }
}

$pt = mb_strtolower(trim((string)($row['phuong_thuc_thanh_toan'] ?? '')), 'UTF-8');
$chon = ['tien_mat' => $pt === 'tiền mặt', 'chuyen_khoan' => $pt === 'chuyển khoản', 'the' => (strpos($pt, 'vnpay') !== false || strpos($pt, 'thẻ') !== false)];
$tt_thanh_toan = (string)($row['trang_thai_thanh_toan'] ?? '');
$tt_nhan = $tt_thanh_toan === 'Hoàn tiền' ? 'Đã hoàn tiền' : ($tt_thanh_toan !== '' ? $tt_thanh_toan : 'Chưa thanh toán');
$o_tick = fn(bool $b): string => '<span class="o-tick">' . ($b ? 'X' : '&nbsp;') . '</span>';

$format = ($_GET['format'] ?? 'pdf') === 'html' ? 'html' : 'pdf';

ob_start();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title><?= e($tieu_de) ?> #<?= $id ?> - <?= e($cty_ten) ?></title>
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
        <a href="export_pdf.php?<?= e($qs) ?>&amp;format=pdf" class="nut" style="background:#10B981;">Tải file PDF</a>
        <a href="my_bookings.php" class="nut" style="background:#64748B;">Quay lại</a>
    </div>
<?php endif; ?>
<div class="trang">
    <h1><?= e($tieu_de) ?></h1>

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
            <td class="phai"><?= $cho_bao_gia ? '—' : ($don_gia < 0 ? '-' . $tien(-$don_gia) : $tien($don_gia)) ?></td>
            <td class="phai"><?php if ($cho_bao_gia) { echo 'Chờ báo giá'; } else { $tt = $sl * $don_gia; echo $tt < 0 ? '-' . $tien(-$tt) : $tien($tt); } ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="tong">
            <td colspan="2" class="giua">Tổng cộng</td>
            <td></td>
            <td></td>
            <td class="phai"><?= $cho_bao_gia ? 'Chờ báo giá' : $tien($tong_tien) ?></td>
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
    <?php if ($loai !== 'tour'): ?>
    <div class="tt-dong">Trạng thái đơn: <b><?= e((string)($row['trang_thai'] ?? '')) ?></b></div>
    <?php if (!empty($gd['ma_don_hang']) || !empty($gd['ma_giao_dich'])): ?>
    <div class="tt-dong">Mã giao dịch: <b><?= e($gd['ma_giao_dich'] ?: $gd['ma_don_hang']) ?></b><?php if (!empty($gd['thoi_gian_thanh_toan'])): ?> (lúc <?= e(date('H:i d/m/Y', strtotime((string)$gd['thoi_gian_thanh_toan']))) ?>)<?php endif; ?></div>
    <?php endif; ?>
    <?php endif; ?>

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

            $dompdf->stream($filename, ["Attachment" => 0]);
            exit();
        } catch (\Throwable $e) {
            header("Location: export_pdf.php?{$qs}&format=html");
            exit();
        }
    }
}

echo $html_content;
exit();