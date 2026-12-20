<?php
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
nha_cho_het_han(); // nhả chỗ các đơn thanh toán online quá hạn giữ chỗ

// Kiểm tra nếu chưa đăng nhập thì bắt buộc về trang đăng nhập
if (!isset($_SESSION['ma_nguoi_dung'])) {
    header('Location: ' . url_dang_nhap('my_bookings.php'));
    exit();
}

$user_id = (int)$_SESSION['ma_nguoi_dung'];

// --- 1. TẠO CSRF TOKEN BẢO MẬT ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Sau khi lệnh hủy của khách bị từ chối: đọc lại đơn (đúng chủ) để chọn thông báo phù hợp.
 * booking_paid = đã được xác minh thanh toán nên không hủy; cancelled_before = đơn đã hủy/hết hạn từ trước; booking_locked = còn lại.
 */
function mb_ly_do_khong_huy_duoc(string $loai, int $id, int $uid): string
{
    $dh = don_tai($loai, $id, $uid);
    if (!$dh) { return 'booking_locked'; }
    $cf = don_cau_hinh($loai);
    if ((string)$dh['trang_thai_thanh_toan'] === 'Đã thanh toán' || thanh_toan_dem_paid(pdo(), $cf['cot_tt'], $id) > 0) { return 'booking_paid'; }
    if ((string)$dh['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN) { return 'booking_cho_xn'; }
    if ((string)$dh['trang_thai'] === 'Đã hủy') { return 'cancelled_before'; }
    return 'booking_locked';
}

/**
 * Dòng "Giữ chỗ đến ... · còn mm:ss" của một đơn. Số giây còn lại lấy từ CSDL (cột giay_con = TIMESTAMPDIFF(NOW(), han_giu_cho));
 * assets/js/giu-cho.js đếm tiếp và đồng bộ lại với máy chủ, hết hạn thì ẩn nút thanh toán/hủy.
 * $tien_to rỗng: chỉ in giờ hết hạn + đếm ngược (dùng trong mục Tiến trình).
 */
function mb_giu_cho_html(array $row, string $loai, string $tien_to = 'Giữ chỗ đến', string $lop = 'mb-hold'): string
{
    if (empty($row['han_giu_cho'])) { return ''; }
    $giay = isset($row['giay_con']) ? (int)$row['giay_con'] : (strtotime((string)$row['han_giu_cho']) - time());
    $giay = max(0, $giay);
    if ($giay <= 0 && ($row['trang_thai_thanh_toan'] ?? '') === TT_TT_CHO_XAC_NHAN) {
        // Khách đã báo chuyển khoản, quá 24 giờ nhân viên chưa xác nhận: chỗ vẫn được giữ trong thời gian ân hạn, không đếm ngược nữa
        return '<span class="' . e($lop) . ' da-qua-han-xn"><i class="bi bi-hourglass-split me-1"></i>Đã quá 24 giờ nhân viên chưa xác nhận. Chỗ của bạn vẫn được giữ, cần gấp vui lòng gọi hotline.</span>';
    }
    $gio = sprintf('%s%02d:%02d', $giay >= 3600 ? intdiv($giay, 3600) . ':' : '', intdiv($giay % 3600, 60), $giay % 60);
    return '<span class="' . e($lop) . '" data-giu-cho data-loai="' . e($loai) . '" data-id="' . (int)$row['ma_don'] . '" data-giay="' . $giay . '">'
         . ($tien_to !== '' ? '<i class="bi bi-clock me-1"></i>' . e($tien_to) . ' ' : '')
         . e(date('H:i d/m/Y', strtotime((string)$row['han_giu_cho']))) . ' · còn <strong class="mb-dem" data-dem>' . e($gio) . '</strong></span>';
}

// --- 2. XỬ LÝ KHÁCH HÀNG YÊU CẦU HỦY ĐƠN TỰ ĐỘNG ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    // Kiểm tra token bảo mật
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("<script>alert('Lỗi bảo mật!'); window.location.href='my_bookings.php';</script>");
    }

    $booking_id = intval($_POST['booking_id']);
    
    // Chỉ cho phép hủy những đơn của chính user này và đang ở trạng thái 'Chờ xác nhận'.
    // huy_don() hủy đơn + hoàn chỗ về lịch khởi hành đúng một lần (transaction + FOR UPDATE) + hủy giao dịch đang chờ.
    $pay_hien_tai = don_tour_trang_thai_tt_cua_khach($booking_id, $user_id);
    if ($pay_hien_tai === 'Đã thanh toán') {
        header("Location: my_bookings.php?msg=booking_paid");
        exit();
    }
    // Chế độ chỉ-hủy-nếu-chưa-thanh-toán: kiểm tra lại LẦN NỮA bên trong transaction sau khi khóa đơn (chống đua với VNPay vừa báo thành công).
    // Tham số cuối = cho hủy cả khi khách đã báo chuyển khoản (chưa được xác nhận đã nhận tiền); khi đó khoản đã báo được giữ lại để đối chiếu.
    if ($pay_hien_tai !== false && huy_don($booking_id, 'Khách tự hủy yêu cầu', null, true, true)) {
        header('Location: my_bookings.php?msg=' . ($pay_hien_tai === TT_TT_CHO_XAC_NHAN ? 'cancelled_bao' : 'cancelled') . '&tt=huy');
        exit();
    }
    // Không hủy được: đọc lại để báo đúng lý do (đã thanh toán / đã hết hạn hoặc đã hủy / bị khóa)
    header('Location: my_bookings.php?msg=' . mb_ly_do_khong_huy_duoc('tour', $booking_id, $user_id));
    exit();
}

// --- 2b. KHÁCH TỰ HỦY ĐƠN KHÁCH SẠN / VÉ MÁY BAY (chỉ đơn của chính mình, còn chờ xác nhận và chưa thanh toán) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_dich_vu'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
        die("<script>alert('Lỗi bảo mật!'); window.location.href='my_bookings.php';</script>");
    }
    $loai_huy = (isset($_POST['loai']) && is_string($_POST['loai']) && in_array($_POST['loai'], ['phong', 've'], true)) ? $_POST['loai'] : '';
    $id_huy = (int)($_POST['booking_id'] ?? 0);
    $dh = $loai_huy !== '' ? don_tai($loai_huy, $id_huy, $user_id) : null;   // don_tai chỉ trả đơn thuộc đúng người dùng này
    if (!$dh) {
        header('Location: my_bookings.php?msg=booking_locked');
        exit();
    }
    if (($dh['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán') {
        header('Location: my_bookings.php?msg=booking_paid');
        exit();
    }
    if (in_array($dh['trang_thai'], ['Chờ thanh toán', 'Chờ xác nhận', 'Chờ báo giá'], true) && huy_don_dich_vu($loai_huy, $id_huy, 'Khách tự hủy yêu cầu', true, true)) {
        header('Location: my_bookings.php?msg=' . (($dh['trang_thai_thanh_toan'] ?? '') === TT_TT_CHO_XAC_NHAN ? 'cancelled_bao' : 'cancelled') . '&tt=huy');
        exit();
    }
    header('Location: my_bookings.php?msg=' . mb_ly_do_khong_huy_duoc($loai_huy, $id_huy, $user_id));
    exit();
}

/** Lý do hủy hiển thị cho khách: lý do nội bộ "khách hủy sau khi báo chuyển khoản" đổi thành câu giải thích việc tiền sẽ được xử lý ra sao. */
function mb_ly_do_huy_hien_thi($ly_do): string
{
    $ly_do = (string)$ly_do;
    return $ly_do === LY_DO_HUY_SAU_BAO ? 'Bạn đã hủy khi đã báo chuyển khoản; nhân viên sẽ đối chiếu tài khoản và hoàn lại tiền nếu đã nhận được' : $ly_do;
}

/**
 * Câu hỏi xác nhận khi khách bấm hủy, ở dạng chuỗi JavaScript đã escape để đặt vào onclick="return confirm(...)".
 * $ten: "đơn tour" | "đơn đặt phòng" | "đơn vé máy bay". Đã báo chuyển khoản thì nói rõ chuyện tiền sẽ được xử lý thế nào.
 */
function mb_cau_xac_nhan_huy(string $muc, bool $cho_xn, string $ten, int $ma_don): string
{
    if ($cho_xn) {
        $s = 'Bạn đã báo chuyển khoản cho ' . $ten . ' #' . $ma_don . '. Vẫn hủy đơn này? Chỗ sẽ được trả lại ngay. Nếu bạn ĐÃ chuyển tiền, nhân viên sẽ đối chiếu và hoàn lại cho bạn; nếu CHƯA chuyển thì vui lòng đừng chuyển nữa.';
    } elseif ($muc === 'tt') {
        $s = 'Hủy yêu cầu giữ chỗ #' . $ma_don . '? Chỗ đang giữ sẽ được trả lại và giao dịch chưa thanh toán sẽ bị hủy. Bạn cần đặt lại nếu vẫn muốn dùng dịch vụ.';
    } else {
        $s = 'Bạn có chắc chắn muốn hủy ' . $ten . ' #' . $ma_don . ' không? Thao tác này không thể hoàn tác.';
    }
    return e(json_encode($s, JSON_UNESCAPED_UNICODE));
}

/**
 * Hành động khả dụng của một đơn tour (dùng chung cho thẻ trong danh sách và trang chi tiết đơn).
 * Thanh toán trực tuyến chỉ khi: đơn chưa hủy, chưa thanh toán, chưa nhả chỗ và còn hạn giữ chỗ;
 * điều kiện này độc lập với việc admin đã xác nhận đơn hay chưa. Sửa/hủy chỉ khi còn chờ xác nhận và chưa thanh toán.
 * $loai: tour | phong | ve. Đơn khách sạn/vé máy bay chỉ hủy được (không có chức năng sửa); vé chưa có giá (chờ báo giá) chưa thanh toán được.
 * @return array{duoc_tt:bool,nut_tt:?array,vnpay_chua:bool,sua_huy:bool,huy_duoc:bool,cho_xn:bool}
 */
function mb_hanh_dong(array $row, bool $vnpay_san_sang, string $loai = 'tour'): array
{
    $muc = $row['_muc'] ?? 'khac';
    $pt = trim((string)($row['phuong_thuc_thanh_toan'] ?? '')) ?: 'Tiền mặt';
    $pay = $row['trang_thai_thanh_toan'] ?? 'Chưa thanh toán';
    $ma_don = (int)$row['ma_don'];
    $con_han = empty($row['han_giu_cho']) || (isset($row['giay_con']) ? (int)$row['giay_con'] > 0 : strtotime((string)$row['han_giu_cho']) > time());
    $co_gia = $loai !== 've' || (float)($row['tong_tien'] ?? 0) > 0;
    $hau = $loai === 'tour' ? '' : '&loai=' . $loai;
    // Chưa thanh toán / bị từ chối xác nhận (được thanh toán lại) khác với đang CHỜ xác nhận (khách đã báo chuyển khoản, chờ nhân viên)
    $chua_thu = in_array($pay, ['Chưa thanh toán', TT_TT_KHONG_HOP_LE], true);
    $cho_xn = ($pay === TT_TT_CHO_XAC_NHAN);
    $duoc_tt = in_array($muc, ['tt', 'cho', 'duyet'], true) && $chua_thu
               && (int)($row['da_nha_cho'] ?? 0) === 0 && $con_han && $co_gia;
    $nut = null;
    $vnpay_chua = false;
    if ($duoc_tt) {
        if ($pt === 'VNPay') {
            if ($vnpay_san_sang) {
                $nut = ['vnpay_create.php?booking_id=' . $ma_don . $hau, 'Thanh toán VNPay', 'bi-credit-card-2-front'];
            } else {
                $vnpay_chua = true;
            }
        } elseif ($pt === 'Chuyển khoản' || $pt === 'BANK_TRANSFER') {
            $nut = ['payment_create.php?booking_id=' . $ma_don . $hau, $pay === TT_TT_KHONG_HOP_LE ? 'Thanh toán lại' : 'Thanh toán chuyển khoản', 'bi-bank'];
        }
    } elseif ($cho_xn && in_array($muc, ['cho', 'duyet'], true) && (int)($row['da_nha_cho'] ?? 0) === 0 && in_array($pt, ['Chuyển khoản', 'BANK_TRANSFER'], true)) {
        $nut = ['payment_create.php?booking_id=' . $ma_don . $hau, 'Xem thông tin chuyển khoản', 'bi-bank'];   // chỉ xem, không gửi lại
    }
    // Khách luôn hủy được trước khi nhân viên xác nhận đã nhận tiền. Đã báo chuyển khoản (cho_xn) vẫn hủy được: đơn hủy ngay, khoản đã báo
    // được giữ lại cho nhân viên đối chiếu và hoàn tiền nếu tiền đã về (xem huy_don / LY_DO_HUY_SAU_BAO).
    return ['duoc_tt' => $duoc_tt, 'nut_tt' => $nut, 'vnpay_chua' => $vnpay_chua, 'sua_huy' => ($loai === 'tour' && $muc === 'cho' && $pay === 'Chưa thanh toán'),
            'huy_duoc' => (($muc === 'cho' || $muc === 'tt') && ($chua_thu || $cho_xn)), 'cho_xn' => $cho_xn];
}

/**
 * Trạng thái yêu cầu hủy + hoàn tiền của một đơn tour và nút "Yêu cầu hủy & hoàn tiền" (chỉ đơn đã thanh toán, chưa đi, chưa có yêu cầu đang xử lý).
 * Logic và số liệu nằm ở app/Services/RefundService.php; hàm này chỉ dựng HTML (đã escape).
 */
function mb_hoan_tien_html(array $row, ?array $yc, string $loai = 'tour'): string
{
    $tien = static function ($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; };
    $h = '';
    if ($yc) {
        $t = (string)$yc['trang_thai'];
        if ($t === YC_CHO_DUYET) {
            $h = 'Bạn đã gửi yêu cầu hủy lúc ' . date('H:i d/m/Y', strtotime((string)$yc['ngay_tao'])) . '. Dự kiến hoàn ' . $tien($yc['so_tien_du_kien']) . ' (' . (int)$yc['phan_tram_chinh_sach'] . '%). Nhân viên sẽ phản hồi qua email trong 1–2 ngày làm việc.';
        } elseif ($t === YC_CHO_HOAN) {
            $h = 'Yêu cầu hủy đã được duyệt. Số tiền hoàn ' . $tien($yc['so_tien_hoan']) . ' sẽ được chuyển trong 5–7 ngày làm việc, chúng tôi sẽ email cho bạn khi đã hoàn.';
        } elseif ($t === YC_DA_HOAN) {
            $h = 'Đã hoàn ' . $tien($yc['so_tien_hoan']) . ' cho bạn (' . $yc['phuong_thuc_hoan'] . ($yc['ma_giao_dich_hoan'] ? ', mã giao dịch ' . $yc['ma_giao_dich_hoan'] : '') . ').';
        } elseif ($t === YC_KHONG_HOAN) {
            $h = 'Đơn đã được hủy theo yêu cầu. Theo chính sách, trường hợp này không được hoàn tiền.';
        } elseif ($t === YC_TU_CHOI) {
            $h = 'Yêu cầu hủy chưa được chấp nhận. Lý do: ' . $yc['ghi_chu_quan_tri'];
        }
        if ($h !== '') { $h = '<span class="mb-note"><i class="bi bi-arrow-counterclockwise me-1"></i>' . e($h) . '</span>'; }
    }
    if (yeu_cau_huy_gui_duoc($loai, $row, $yc)) {
        $h .= '<a href="huy_hoan_tien.php?don=' . (int)$row['ma_don'] . ($loai === 'tour' ? '' : '&amp;loai=' . $loai) . '" class="mb-btn mb-btn-del"><i class="bi bi-x-circle"></i> Yêu cầu hủy &amp; hoàn tiền</a>';
    }
    return $h;
}

// --- 3. LẤY DANH SÁCH ĐƠN CỦA KHÁCH NÀY ---
// Chỉ lấy đơn của chính người đang đăng nhập (ma_nguoi_dung). Mọi bộ đếm ở dưới đều tính từ CHÍNH mảng này,
// nên số trên các mục luôn khớp với danh sách thật.
$mb_don_tour = don_tour_cua_khach_ds($conn, $user_id);

require_once APP_PATH . '/Services/VnpayService.php';
$vnpay_san_sang = function_exists('vnpay_is_configured') && vnpay_is_configured();
$mb_hotline = trim((string)(cai_dat_lay('hotline_trong_nuoc') ?: cai_dat_lay('so_dien_thoai')));
$mb_yc = yeu_cau_huy_cua_nguoi_dung($user_id);   // yêu cầu hủy + hoàn tiền mới nhất của từng đơn tour (app/Services/RefundService.php)

// 4 mục trạng thái: mã mục => [nhãn khách nhìn thấy, giá trị cột trang_thai trong DB, biểu tượng].
// DB lưu 'Đã duyệt' nhưng khách thấy nhãn 'Đã xác nhận' (không đổi enum). Trạng thái thanh toán KHÔNG tham gia phân mục.
$mb_muc = [
    'all'   => ['Tất cả',       null,           'bi-list-ul'],
    'tt'    => ['Chờ thanh toán', 'Chờ thanh toán', 'bi-credit-card'],
    'cho'   => ['Chờ xác nhận', 'Chờ xác nhận', 'bi-hourglass-split'],
    'duyet' => ['Đã xác nhận',  'Đã duyệt',     'bi-patch-check'],
    'huy'   => ['Đã hủy',       'Đã hủy',       'bi-x-circle'],
];
$mb_muc_theo_db = [];
foreach ($mb_muc as $k => $m) {
    if ($m[1] !== null) { $mb_muc_theo_db[$m[1]] = $k; }
}
$mb_dem = ['all' => 0, 'tt' => 0, 'cho' => 0, 'duyet' => 0, 'huy' => 0];
$mb_chon = (isset($_GET['tt']) && is_string($_GET['tt']) && isset($mb_muc[$_GET['tt']])) ? $_GET['tt'] : 'all';

$bookings = [];
// Cách tính (mỗi đơn đúng một lần, lấy từ don_dat_tour.tong_tien, không cộng theo số bản ghi giao dịch):
//   Tổng giá trị = đơn chưa hủy = đã thanh toán + chưa thanh toán + hoàn tiền.
//   Cột trang_thai_thanh_toan chỉ được ghi 'Đã thanh toán' khi VNPay xác nhận hợp lệ (app/Services/VnpayService.php) hoặc quản trị
//   xác nhận đã thu tiền (admin_bookings.php), nên chỉ số ở đây chính là tiền đã được xác minh.
$tong_gia_tri = 0.0; // tổng tiền các đơn chưa hủy
$da_thanh_toan = 0.0; // trong đó đã thanh toán
$chua_thanh_toan = 0.0; // trong đó chưa thanh toán
$da_hoan_tien = 0.0; // trong đó ở trạng thái hoàn tiền (không tính là chưa thanh toán)

foreach ($mb_don_tour as $row) {
    $row['_muc'] = $mb_muc_theo_db[$row['trang_thai'] ?? ''] ?? 'khac';
    $bookings[] = $row;
    $mb_dem['all']++;
    if (isset($mb_dem[$row['_muc']])) { $mb_dem[$row['_muc']]++; }
    if (!in_array($row['_muc'], ['huy', 'tt'], true)) {   // yêu cầu chờ thanh toán chưa phải đơn chính thức, không tính vào tổng quan
        $gia = (float)$row['tong_tien'];
        $tong_gia_tri += $gia;
        if (($row['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán') {
            $da_thanh_toan += $gia;
        } elseif (($row['trang_thai_thanh_toan'] ?? '') === 'Hoàn tiền') {
            $da_hoan_tien += $gia;
        } else {
            $chua_thanh_toan += $gia;
        }
    }
}

// --- 3b. ĐƠN KHÁCH SẠN VÀ VÉ MÁY BAY CỦA CHÍNH NGƯỜI NÀY ---
// Gộp chung vào $bookings (cột _loai = tour | phong | ve) để thẻ đơn, 4 mục trạng thái và bảng tổng quan tính từ cùng một mảng.
// Trạng thái DB của hai loại này khác đơn tour nên được quy về 4 mục: Chờ xác nhận / Đã xác nhận / Đã hủy.
$mb_muc_dv = [
    'Chờ thanh toán' => 'tt', 'Chờ xác nhận' => 'cho', 'Chờ báo giá' => 'cho',
    'Đã xác nhận' => 'duyet', 'Đã xuất vé' => 'duyet', 'Hoàn thành' => 'duyet',
    'Đã hủy' => 'huy',
];
$mb_dich_vu = [];
try {
    foreach (don_phong_cua_khach_ds($conn, $user_id) as $r) { $r['_loai'] = 'phong'; $mb_dich_vu[] = $r; }

    foreach (don_ve_cua_khach_ds($conn, $user_id) as $r) { $r['_loai'] = 've'; $mb_dich_vu[] = $r; }
} catch (Throwable $e_dv) {
    error_log('[my_bookings đơn phòng/vé] ' . $e_dv->getMessage());
}
foreach ($mb_dich_vu as $row) {
    $row['_muc'] = $mb_muc_dv[$row['trang_thai'] ?? ''] ?? 'khac';
    $bookings[] = $row;
    $mb_dem['all']++;
    if (isset($mb_dem[$row['_muc']])) { $mb_dem[$row['_muc']]++; }
    if (!in_array($row['_muc'], ['huy', 'tt'], true) && $row['tong_tien'] !== null) {   // vé chờ báo giá chưa có giá nên chưa tính vào tiền
        $gia = (float)$row['tong_tien'];
        $tong_gia_tri += $gia;
        if (($row['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán') {
            $da_thanh_toan += $gia;
        } elseif (($row['trang_thai_thanh_toan'] ?? '') === 'Hoàn tiền') {
            $da_hoan_tien += $gia;
        } else {
            $chua_thanh_toan += $gia;
        }
    }
}
unset($row);
// Mới đặt lên trước, xen lẫn ba loại đơn (cùng thời điểm thì mã đơn lớn hơn lên trước)
usort($bookings, static function (array $a, array $b): int {
    return [(string)($b['ngay_dat'] ?? ''), (int)$b['ma_don']] <=> [(string)($a['ngay_dat'] ?? ''), (int)$a['ma_don']];
});
$total_count = $mb_dem['all'];

// --- 4. CHI TIẾT MỘT ĐƠN (?don=ID) ---
// Chỉ tìm trong danh sách đơn của chính người dùng ở trên (đã giới hạn theo ma_nguoi_dung), nên không xem được đơn của người khác.
$ct = null;
$ct_gd = [];
$ct_voucher = '';
if (isset($_GET['don'])) {
    $ct_id = (int)$_GET['don'];
    foreach ($bookings as $b_row) {
        if (($b_row['_loai'] ?? 'tour') === 'tour' && (int)$b_row['ma_don'] === $ct_id) { $ct = $b_row; break; }   // trang chi tiết hiện chỉ dành cho đơn tour
    }
    if ($ct === null) {
        header('Location: my_bookings.php?msg=khong_thay');
        exit();
    }
    try {
        // Lịch sử giao dịch thật của đơn (VNPay, chuyển khoản, xác nhận thu tiền tại quầy)
        $ct_gd = thanh_toan_lich_su_cua_don($conn, $ct_id);
        if (!empty($ct['ma_giam_gia'])) {
            $ma_vc = (int)$ct['ma_giam_gia'];
            $ct_voucher = voucher_ma_so_theo_id($conn, $ma_vc);
        }
    } catch (Throwable $e_ct) {
        error_log('[my_bookings chi tiết] ' . $e_ct->getMessage());
    }
}

// Giao diện: Views/site/my_bookings.php
require VIEW_PATH . '/site/my_bookings.php';
