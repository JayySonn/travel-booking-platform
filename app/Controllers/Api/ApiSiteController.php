<?php
/**
 * api_site.php — Điểm vào JSON DUY NHẤT cho các thao tác AJAX của giao diện (Giai đoạn 5).
 *
 *   GET  ?a=goi_y&q=can      Gợi ý điểm đến (kèm số tour) + vài tour khớp tên
 *   GET  ?a=thang&diem_den=&xp=   Các tháng khởi hành CÓ tour (theo lịch khởi hành chính thức)
 *   POST a=yeu_thich         Bật/tắt tim (cần đăng nhập)
 *   POST a=gio_them|gio_xoa  Giỏ tour (cần đăng nhập)
 *   POST a=dang_nhap|dang_ky Modal đăng nhập / đăng ký
 *
 * Mọi yêu cầu POST bắt buộc có CSRF (trường csrf_token hoặc header X-CSRF-Token). Mọi truy vấn dùng prepared statement.
 */
include APP_PATH . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$a = (string)($_GET['a'] ?? $_POST['a'] ?? '');
$ip = client_ip();
$uid = (int)($_SESSION['ma_nguoi_dung'] ?? 0);

/** Tìm kiếm LIKE an toàn: escape % _ \ */
function api_like(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

/** Ngày YYYY-MM-DD hợp lệ (đúng lịch) hay không. */
function api_ngay_hop_le(string $s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

try {
    $pdo = pdo();

    /* ───────────── GET: gợi ý điểm đến ───────────── */
    if ($a === 'goi_y' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if (rate_blocked_seconds('api_goi_y', $ip, 120, 60) > 0) { json_response(['ok' => false, 'loi' => 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít giây.'], 429); }
        rate_hit('api_goi_y', $ip);
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q, 'UTF-8') > 60) { $q = mb_substr($q, 0, 60, 'UTF-8'); }
        // Cột so_tour: số tour của điểm đến. Collation unicode_ci không phân biệt dấu nên "can tho" khớp "Cần Thơ".
        // Ô trống: trả tối đa 12 điểm đến nhiều tour nhất (hiện thành bảng "đang HOT" có ảnh); có gõ chữ thì tối đa 10 mục khớp
        $gioi_han = ($q === '') ? 12 : 10;
        $st = $pdo->prepare("SELECT d.ma_diem_den, d.ten_diem_den, d.mien, d.anh_dai_dien, COUNT(t.ma_tour) AS so_tour
                             FROM diem_den d LEFT JOIN tours t ON t.ma_diem_den = d.ma_diem_den
                             WHERE d.trang_thai = 1 AND (? = '' OR d.ten_diem_den LIKE ?)
                             GROUP BY d.ma_diem_den, d.ten_diem_den, d.mien, d.anh_dai_dien
                             ORDER BY so_tour DESC, d.thu_tu ASC, d.ten_diem_den ASC LIMIT " . $gioi_han);
        $st->execute([$q, api_like($q)]);
        $diem = array_map(static function ($r) {
            $anh = trim((string)$r['anh_dai_dien']);
            return ['id' => (int)$r['ma_diem_den'], 'ten' => $r['ten_diem_den'], 'mien' => $r['mien'], 'so_tour' => (int)$r['so_tour'],
                    'anh' => anh_hien_thi($anh)];   // link http(s) hợp lệ hoặc ảnh nội bộ image/...
        }, $st->fetchAll());
        $tour = [];
        if ($q !== '') {
            $st = $pdo->prepare('SELECT ma_tour, ten_tour FROM tours WHERE ten_tour LIKE ? ORDER BY ma_tour DESC LIMIT 5');
            $st->execute([api_like($q)]);
            $tour = array_map(fn($r) => ['id' => (int)$r['ma_tour'], 'ten' => $r['ten_tour']], $st->fetchAll());
        }
        json_response(['ok' => true, 'diem_den' => $diem, 'tour' => $tour]);
    }

    /* ───────────── GET: hạn giữ chỗ của một đơn (đếm ngược lấy từ CSDL, không tin đồng hồ trình duyệt) ───────────── */
    if ($a === 'giu_cho' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($uid <= 0) { json_response(['ok' => false, 'loi' => 'Bạn cần đăng nhập.'], 401); }
        $loai = (string)($_GET['loai'] ?? 'tour');
        $id = (int)($_GET['id'] ?? 0);
        if (!don_cau_hinh($loai) || $id <= 0) { json_response(['ok' => false, 'loi' => 'Tham số không hợp lệ.'], 400); }
        $don = don_tai($loai, $id, $uid);   // chỉ đơn của đúng người đang đăng nhập
        if (!$don) { json_response(['ok' => false, 'loi' => 'Không tìm thấy đơn.'], 404); }
        $giay = giu_cho_giay_con($loai, $id);
        if ($giay !== null && $giay <= 0 && $don['trang_thai'] !== 'Đã hủy' && $don['trang_thai_thanh_toan'] !== 'Đã thanh toán') {
            nha_cho_het_han();   // quá hạn mà chưa được dọn: hủy ngay để giao diện và dữ liệu thống nhất
            $don = don_tai($loai, $id, $uid) ?: $don;
            $giay = giu_cho_giay_con($loai, $id);
        }
        // Khách đã báo chuyển khoản: quá 24 giờ vẫn giữ chỗ trong thời gian ân hạn chờ nhân viên (không coi là hết hạn)
        $cho_xn = ($don['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN);
        $con = $don['trang_thai'] !== 'Đã hủy' && $don['trang_thai_thanh_toan'] !== 'Đã thanh toán'
                && (int)$don['da_nha_cho'] === 0 && ($cho_xn || ($giay !== null && $giay > 0));
        json_response(['ok' => true, 'giay_con' => max(0, (int)$giay), 'con_giu_cho' => $con, 'qua_han_xac_nhan' => ($cho_xn && $con && ($giay === null || $giay <= 0)),
                       'trang_thai' => $don['trang_thai'], 'trang_thai_thanh_toan' => $don['trang_thai_thanh_toan']]);
    }
    /* ───────────── GET: voucher admin vừa tung (khách chưa đăng nhập cũng xem được; đã đăng nhập thì bỏ mã đã lưu/đã dùng) ───────────── */
    if ($a === 'voucher_moi' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if (rate_blocked_seconds('api_voucher_moi', $ip, 120, 60) > 0) { json_response(['ok' => false, 'loi' => 'Bạn thao tác quá nhanh.'], 429); }
        rate_hit('api_voucher_moi', $ip);
        $ds = array_map(static function ($r) {
            return ['ma_so' => $r['ma_so'], 'ten' => $r['ten_ma'], 'giam' => $r['loai_giam'] === 'phan_tram' ? (int)$r['gia_tri'] . '%' : number_format((float)$r['gia_tri'] / 1000, 0, ',', '.') . 'K',   // dạng ngắn cho ô màu cam (giống Ví voucher)
                    'dieu_kien' => (float)$r['don_toi_thieu'] > 0 ? 'Đơn từ ' . number_format((float)$r['don_toi_thieu'], 0, ',', '.') . 'đ' : 'Không yêu cầu đơn tối thiểu',
                    'han' => date('d/m/Y', strtotime((string)$r['ngay_ket_thuc'])), 'con_lai' => (int)$r['con_lai']];
        }, voucher_cong_khai_moi($uid, 3));
        json_response(['ok' => true, 'da_dang_nhap' => $uid > 0, 'voucher' => $ds]);
    }
    /* ───────────── GET: tháng khởi hành có tour ───────────── */
    if ($a === 'thang' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $dd = max(0, (int)($_GET['diem_den'] ?? 0));
        $xp = max(0, (int)($_GET['xp'] ?? 0));
        $st = $pdo->prepare("SELECT DATE_FORMAT(l.ngay_khoi_hanh, '%Y-%m') AS thang, COUNT(DISTINCT l.ma_tour) AS so_tour
                             FROM lich_khoi_hanh l JOIN tours t ON t.ma_tour = l.ma_tour
                             WHERE l.do_quan_tri = 1 AND l.trang_thai = 'hoat_dong' AND l.ngay_khoi_hanh >= CURDATE() AND l.da_dat < l.so_cho
                               AND (? = 0 OR t.ma_diem_den = ?) AND (? = 0 OR t.ma_diem_khoi_hanh = ?)
                             GROUP BY thang ORDER BY thang ASC LIMIT 12");
        $st->execute([$dd, $dd, $xp, $xp]);
        $ds = [];
        foreach ($st->fetchAll() as $r) {
            [$y, $m] = explode('-', $r['thang']);
            $ds[] = ['gia_tri' => $r['thang'], 'nhan' => 'Tháng ' . (int)$m . '/' . $y, 'so_tour' => (int)$r['so_tour']];
        }
        json_response(['ok' => true, 'thang' => $ds]);
    }

    /* ───────────── Từ đây trở xuống: chỉ POST + CSRF ───────────── */
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_response(['ok' => false, 'loi' => 'Yêu cầu không hợp lệ.'], 405); }
    $tok = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_check(is_string($tok) ? $tok : null)) { json_response(['ok' => false, 'loi' => MSG_CSRF_ERROR, 'csrf' => false], 419); }

    if ($a === 'dang_nhap') {
        $r = dang_nhap_nguoi_dung((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''));
        json_response($r + ['loi' => $r['error']], $r['ok'] ? 200 : 422);
    }

    if ($a === 'dang_ky') {
        $mat_khau = (string)($_POST['password'] ?? '');
        $r = dang_ky_nguoi_dung($_POST);
        if ($r['ok']) {
            // Đăng nhập luôn sau khi đăng ký để người dùng thấy ngay quà chào mừng
            dang_nhap_nguoi_dung((string)($_POST['username'] ?? ''), $mat_khau);
        }
        json_response($r + ['loi' => $r['error']], $r['ok'] ? 200 : 422);
    }

    if ($a === 'quen_mat_khau') {
        $r = quen_mat_khau_gui_lien_ket($_POST);
        json_response($r + ['loi' => $r['error']], $r['ok'] ? 200 : 422);
    }

    // Các thao tác dưới đây cần đăng nhập
    if ($uid <= 0) { json_response(['ok' => false, 'can_dang_nhap' => true, 'loi' => 'Vui lòng đăng nhập để sử dụng chức năng này.'], 401); }
    if (rate_blocked_seconds('api_thao_tac', 'u:' . $uid, 90, 60) > 0) { json_response(['ok' => false, 'loi' => 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít giây.'], 429); }
    rate_hit('api_thao_tac', 'u:' . $uid);

    // Lưu mã vào ví (không cần ma_tour)
    if ($a === 'voucher_luu') {
        if (rate_blocked_seconds('api_voucher_luu', 'u:' . $uid, 20, 600) > 0) { json_response(['ok' => false, 'loi' => 'Bạn thử mã quá nhiều lần. Vui lòng thử lại sau ít phút.'], 429); }
        rate_hit('api_voucher_luu', 'u:' . $uid);
        $r = voucher_luu_vao_vi($uid, (string)($_POST['ma_so'] ?? ''));
        json_response($r, $r['ok'] ? 200 : 422);
    }

    $ma_tour = (int)($_POST['ma_tour'] ?? 0);
    if ($ma_tour <= 0) { json_response(['ok' => false, 'loi' => 'Tour không hợp lệ.'], 422); }
    $st = $pdo->prepare('SELECT ma_tour FROM tours WHERE ma_tour = ?');
    $st->execute([$ma_tour]);
    if (!$st->fetchColumn()) { json_response(['ok' => false, 'loi' => 'Tour không tồn tại.'], 404); }

    if ($a === 'yeu_thich') {
        $st = $pdo->prepare('DELETE FROM yeu_thich WHERE ma_nguoi_dung = ? AND ma_tour = ?');
        $st->execute([$uid, $ma_tour]);
        $bat = false;
        if ($st->rowCount() === 0) {
            $pdo->prepare('INSERT IGNORE INTO yeu_thich (ma_nguoi_dung, ma_tour) VALUES (?, ?)')->execute([$uid, $ma_tour]);
            $bat = true;
        }
        $dem = $pdo->prepare('SELECT COUNT(*) FROM yeu_thich WHERE ma_nguoi_dung = ?');
        $dem->execute([$uid]);
        json_response(['ok' => true, 'yeu_thich' => $bat, 'so_luong' => (int)$dem->fetchColumn()]);
    }

    // Xem trước mức giảm của mã (chỉ để hiển thị; lúc đặt tour máy chủ kiểm tra lại từ đầu)
    if ($a === 'voucher_xem') {
        if (rate_blocked_seconds('api_voucher', 'u:' . $uid, 20, 600) > 0) { json_response(['ok' => false, 'loi' => 'Bạn thử mã quá nhiều lần. Vui lòng thử lại sau ít phút.'], 429); }
        rate_hit('api_voucher', 'u:' . $uid);
        $ngay = trim((string)($_POST['ngay'] ?? ''));
        if ($ngay !== '' && !api_ngay_hop_le($ngay)) { json_response(['ok' => false, 'loi' => 'Ngày khởi hành không hợp lệ.'], 422); }
        $sl = max(1, min(1000, (int)($_POST['so_nguoi'] ?? 1)));
        $g = gia_ap_dung($pdo, $ma_tour, $ngay !== '' ? $ngay : null);
        $tong = $g['gia'] * $sl;
        // Đặt tour 4 bước gửi kèm số người lớn / trẻ em / em bé: tính tổng theo % giá của tour (cùng quy tắc với process_booking.php)
        if (isset($_POST['nl'])) {
            $pc = $pdo->prepare('SELECT phan_tram_gia_tre_em, phan_tram_gia_em_be FROM tours WHERE ma_tour = ?');
            $pc->execute([$ma_tour]);
            $pct = $pc->fetch();
            if ($pct) {
                $tong = tinh_tien_don((float)$g['gia'], (int)$pct['phan_tram_gia_tre_em'], (int)$pct['phan_tram_gia_em_be'],
                    max(1, min(100, (int)$_POST['nl'])), max(0, min(100, (int)($_POST['te'] ?? 0))), max(0, min(100, (int)($_POST['eb'] ?? 0))))['tong'];
            }
        }
        $vk = voucher_kiem_tra($pdo, (string)($_POST['voucher_code'] ?? ''), $uid, $tong, false);
        if (!$vk['ok']) { json_response(['ok' => false, 'loi' => $vk['loi']], 422); }
        json_response(['ok' => true, 'ma_so' => $vk['ma_so'], 'giam' => $vk['giam'], 'tong' => $tong, 'phai_tra' => $tong - $vk['giam']]);
    }

    if ($a === 'gio_them' || $a === 'gio_xoa') {
        $ngay = trim((string)($_POST['ngay'] ?? ''));
        if ($ngay !== '' && !api_ngay_hop_le($ngay)) { json_response(['ok' => false, 'loi' => 'Ngày khởi hành không hợp lệ.'], 422); }

        if ($a === 'gio_xoa') {
            $pdo->prepare('DELETE FROM gio_tour WHERE ma_nguoi_dung = ? AND ma_tour = ? AND ((? = "" AND ngay_khoi_hanh IS NULL) OR ngay_khoi_hanh = NULLIF(?, ""))')
                ->execute([$uid, $ma_tour, $ngay, $ngay]);
            json_response(['ok' => true, 'so_luong' => gio_dem($uid)]);
        }

        $ma_lich = null;
        if ($ngay !== '') {
            if ($ngay < date('Y-m-d')) { json_response(['ok' => false, 'loi' => 'Ngày khởi hành phải từ hôm nay trở đi.'], 422); }
            $st = $pdo->prepare("SELECT ma_lich_khoi_hanh FROM lich_khoi_hanh WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND trang_thai = 'hoat_dong' AND da_dat < so_cho LIMIT 1");
            $st->execute([$ma_tour, $ngay]);
            $ma_lich = $st->fetchColumn() ?: null;
            // Tour có lịch cố định thì chỉ nhận đúng các ngày trong lịch
            $st = $pdo->prepare("SELECT COUNT(*) FROM lich_khoi_hanh WHERE ma_tour = ? AND do_quan_tri = 1 AND trang_thai = 'hoat_dong' AND ngay_khoi_hanh >= CURDATE()");
            $st->execute([$ma_tour]);
            if ((int)$st->fetchColumn() > 0 && !$ma_lich) { json_response(['ok' => false, 'loi' => 'Ngày này đã hết chỗ hoặc không có lịch khởi hành.'], 422); }
        }
        $st = $pdo->prepare('SELECT 1 FROM gio_tour WHERE ma_nguoi_dung = ? AND ma_tour = ? AND ((? = "" AND ngay_khoi_hanh IS NULL) OR ngay_khoi_hanh = NULLIF(?, "")) LIMIT 1');
        $st->execute([$uid, $ma_tour, $ngay, $ngay]);
        if ($st->fetchColumn()) { json_response(['ok' => true, 'da_co' => true, 'so_luong' => gio_dem($uid)]); }
        $dem = gio_dem($uid);
        if ($dem >= 20) { json_response(['ok' => false, 'loi' => 'Giỏ tour tối đa 20 mục. Vui lòng xóa bớt trước khi thêm.'], 422); }
        $pdo->prepare('INSERT INTO gio_tour (ma_nguoi_dung, ma_tour, ma_lich_khoi_hanh, ngay_khoi_hanh) VALUES (?, ?, ?, NULLIF(?, ""))')
            ->execute([$uid, $ma_tour, $ma_lich, $ngay]);
        json_response(['ok' => true, 'da_co' => false, 'so_luong' => gio_dem($uid)]);
    }

    json_response(['ok' => false, 'loi' => 'Thao tác không được hỗ trợ.'], 400);
} catch (Throwable $e) {
    error_log('[api_site] ' . $e->getMessage());
    json_response(['ok' => false, 'loi' => MSG_SYSTEM_ERROR], 500);
}
