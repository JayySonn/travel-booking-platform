<?php
/**
 * app/Services/RefundService.php — Khách hủy đơn đã thanh toán → quản trị duyệt hủy → chuyển tiền hoàn → email thông báo.
 * Áp dụng cho 3 loại đơn: 'tour' (don_dat_tour), 'phong' (don_dat_phong), 've' (don_ve_may_bay); mọi hàm nhận tham số $loai (mặc định 'tour').
 * Được nạp từ app/Core + app/Services (app/bootstrap.php nạp security.php), nên mọi trang dùng được.
 *
 * Luồng và trạng thái của bảng yeu_cau_huy_hoan_tien (cột loai + ma_don xác định đơn):
 *   khách gửi yêu cầu (huy_hoan_tien.php)      → cho_duyet      (đơn GIỮ NGUYÊN, chỗ vẫn được giữ) + email "đã nhận yêu cầu"
 *   quản trị duyệt (admin_hoan_tien.php)        → cho_hoan_tien  (đơn thành "Đã hủy", nhả chỗ) + email "đã duyệt hủy, số tiền hoàn"
 *                                               → huy_khong_hoan (đã hủy nhưng theo chính sách không hoàn) + email
 *   quản trị chuyển tiền hoàn rồi ghi nhận      → da_hoan_tien   (đơn "Hoàn tiền", giao dịch Paid → Refunded) + email "đã hoàn tiền"
 *   quản trị từ chối                            → tu_choi        (đơn giữ nguyên) + email kèm lý do
 * Quản trị cũng tự khởi tạo được (nguon = quan_tri) khi công ty hủy dịch vụ, hoặc xử lý đơn đã hủy từ trước mà chưa hoàn tiền.
 * Hệ thống KHÔNG gọi API hoàn tiền của VNPay: quản trị hoàn tiền thật bên ngoài (cổng VNPay / ngân hàng) rồi ghi nhận ở đây.
 */

/** Mốc hoàn tiền mặc định (khớp policy.php): [số ngày tối thiểu trước ngày sử dụng, % hoàn]. Dưới mốc cuối (dưới 3 ngày = 72 giờ) không hoàn. */
const HOAN_TIEN_MOC = [[7, 80], [3, 50]];

/**
 * Cấu hình từng loại đơn. 'cot_ngay' = cột ngày dùng để tính mốc chính sách (ngày khởi hành / nhận phòng / bay);
 * 'trang_thai_huy_duoc' = trạng thái đơn mà khách còn gửi được yêu cầu hủy; 'moc' = mốc hoàn (sửa riêng cho từng loại tại đây).
 * Quản trị luôn chỉnh được số tiền hoàn cuối cùng khi duyệt, nên mốc chỉ là mức gợi ý.
 */
const HOAN_TIEN_LOAI = [
    'tour'  => ['nhan' => 'tour', 'dich_vu' => 'Tour', 'cot_ngay' => 'ngay_khoi_hanh', 'nhan_ngay' => 'Ngày khởi hành',
                'trang_thai_huy_duoc' => ['Chờ xác nhận', 'Đã duyệt'], 'moc' => HOAN_TIEN_MOC],
    'phong' => ['nhan' => 'đặt phòng', 'dich_vu' => 'Khách sạn', 'cot_ngay' => 'ngay_nhan_phong', 'nhan_ngay' => 'Ngày nhận phòng',
                'trang_thai_huy_duoc' => ['Chờ xác nhận', 'Đã xác nhận'], 'moc' => HOAN_TIEN_MOC],
    've'    => ['nhan' => 'vé máy bay', 'dich_vu' => 'Chuyến bay', 'cot_ngay' => 'ngay_di', 'nhan_ngay' => 'Ngày bay',
                'trang_thai_huy_duoc' => ['Chờ xác nhận', 'Đã xác nhận', 'Đã xuất vé'], 'moc' => HOAN_TIEN_MOC],
];

const YC_CHO_DUYET = 'cho_duyet';
const YC_CHO_HOAN = 'cho_hoan_tien';
const YC_DA_HOAN = 'da_hoan_tien';
const YC_KHONG_HOAN = 'huy_khong_hoan';
const YC_TU_CHOI = 'tu_choi';

/** Nhãn hiển thị: trạng thái => [nhãn, tông màu admin_badge, icon]. */
const YC_NHAN = [
    YC_CHO_DUYET   => ['Chờ duyệt hủy', 'warning', 'bi-hourglass-split'],
    YC_CHO_HOAN    => ['Chờ chuyển tiền hoàn', 'info', 'bi-cash-coin'],
    YC_DA_HOAN     => ['Đã hoàn tiền', 'success', 'bi-check-circle-fill'],
    YC_KHONG_HOAN  => ['Đã hủy, không hoàn tiền', 'muted', 'bi-slash-circle'],
    YC_TU_CHOI     => ['Đã từ chối', 'danger', 'bi-x-circle-fill'],
];

/** Các cách quản trị hoàn tiền cho khách (ghi vào phuong_thuc_hoan). */
const HOAN_TIEN_PHUONG_THUC = ['Hoàn qua cổng VNPay', 'Chuyển khoản ngân hàng', 'Tiền mặt tại quầy'];

/** Cấu hình một loại đơn (null nếu loại không hợp lệ). */
function hoan_tien_loai(string $loai): ?array
{
    return HOAN_TIEN_LOAI[$loai] ?? null;
}

/** Chuẩn hóa tham số loại từ người dùng: chỉ nhận tour | phong | ve, còn lại về 'tour'. */
function hoan_tien_loai_hop_le($v): string
{
    return (is_string($v) && isset(HOAN_TIEN_LOAI[$v])) ? $v : 'tour';
}

/**
 * Câu SELECT gộp 3 loại đơn thành một bảng tạm thống nhất để tra cứu / hiển thị:
 * loai, id (khóa đơn), ma_nguoi_dung, ten_khach_hang, so_dien_thoai, phuong_thuc_thanh_toan, trang_thai, trang_thai_thanh_toan, da_nha_cho,
 * ma_dat_cho, ngay_di (ngày khởi hành / nhận phòng / bay), tong_tien, ten_dich_vu, email.
 * Cột chữ được ép về cùng bảng mã so sánh để UNION không lỗi dù các bảng đơn khác collation.
 */
function hoan_tien_sql_don_chung(): string
{
    $c = static function (string $x): string { return "CONVERT($x USING utf8mb4) COLLATE utf8mb4_unicode_ci"; };
    return "SELECT 'tour' AS loai, d.ma_don AS id, d.ma_nguoi_dung, " . $c('d.ten_khach_hang') . " AS ten_khach_hang, " . $c('d.so_dien_thoai') . " AS so_dien_thoai, "
        . $c('d.phuong_thuc_thanh_toan') . " AS phuong_thuc_thanh_toan, " . $c('d.trang_thai') . " AS trang_thai, " . $c('d.trang_thai_thanh_toan') . " AS trang_thai_thanh_toan, d.da_nha_cho, "
        . $c('d.ma_dat_cho') . " AS ma_dat_cho, d.ngay_khoi_hanh AS ngay_di, d.tong_tien, " . $c('t.ten_tour') . " AS ten_dich_vu, " . $c("COALESCE(NULLIF(d.email_lien_he, ''), u.email)") . " AS email
            FROM don_dat_tour d JOIN tours t ON t.ma_tour = d.ma_tour LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = d.ma_nguoi_dung
        UNION ALL
        SELECT 'phong', p.ma_don_dat_phong, p.ma_nguoi_dung, " . $c('p.ten_khach_hang') . ", " . $c('p.so_dien_thoai') . ", " . $c('p.phuong_thuc_thanh_toan') . ", " . $c('p.trang_thai') . ", " . $c('p.trang_thai_thanh_toan') . ", p.da_nha_cho,
               NULL, p.ngay_nhan_phong, p.tong_tien, " . $c("CONCAT(COALESCE(k.ten_khach_san, 'Khách sạn'), COALESCE(CONCAT(' - ', r.ten_loai_phong), ''))") . ", " . $c("COALESCE(NULLIF(p.email, ''), u.email)") . "
            FROM don_dat_phong p LEFT JOIN khach_san k ON k.ma_khach_san = p.ma_khach_san LEFT JOIN phong_khach_san r ON r.ma_phong_khach_san = p.ma_phong_khach_san
                 LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = p.ma_nguoi_dung
        UNION ALL
        SELECT 've', v.ma_don_ve_may_bay, v.ma_nguoi_dung, " . $c('v.ten_khach_hang') . ", " . $c('v.so_dien_thoai') . ", " . $c('v.phuong_thuc_thanh_toan') . ", " . $c('v.trang_thai') . ", " . $c('v.trang_thai_thanh_toan') . ", v.da_nha_cho,
               " . $c('v.ma_dat_cho') . ", v.ngay_di, v.tong_tien, " . $c("CONCAT('Vé máy bay ', COALESCE(sd.thanh_pho, v.san_bay_di), ' → ', COALESCE(sa.thanh_pho, v.san_bay_den))") . ", " . $c("COALESCE(NULLIF(v.email, ''), u.email)") . "
            FROM don_ve_may_bay v LEFT JOIN san_bay sd ON sd.ma_san_bay = v.san_bay_di LEFT JOIN san_bay sa ON sa.ma_san_bay = v.san_bay_den
                 LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = v.ma_nguoi_dung";
}

/** Một đơn ở dạng thống nhất (xem hoan_tien_sql_don_chung); null nếu không có. */
function hoan_tien_don(string $loai, int $id): ?array
{
    try {
        $st = pdo()->prepare('SELECT * FROM (' . hoan_tien_sql_don_chung() . ') x WHERE x.loai = ? AND x.id = ?');
        $st->execute([$loai, $id]);
        return $st->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[hoan_tien_don] ' . $e->getMessage());
        return null;
    }
}

/* ───────────── Tính số tiền theo chính sách ───────────── */

/** Số ngày từ hôm nay tới ngày sử dụng dịch vụ (0 = hôm nay, âm = đã qua); null nếu ngày không hợp lệ. */
function hoan_tien_ngay_con_lai(?string $ngay, ?DateTimeImmutable $bay_gio = null): ?int
{
    $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $d = $ngay ? DateTimeImmutable::createFromFormat('!Y-m-d', substr(trim($ngay), 0, 10), $tz) : false;
    if (!$d) { return null; }
    $hom_nay = ($bay_gio ?? new DateTimeImmutable('now', $tz))->setTimezone($tz)->setTime(0, 0);
    return (int)$hom_nay->diff($d)->format('%r%a');
}

/** % hoàn theo số ngày còn lại trước ngày sử dụng dịch vụ, theo mốc của loại đơn. */
function hoan_tien_phan_tram(?int $ngay_con_lai, string $loai = 'tour'): int
{
    if ($ngay_con_lai === null || $ngay_con_lai < 0) { return 0; }
    foreach ((HOAN_TIEN_LOAI[$loai]['moc'] ?? HOAN_TIEN_MOC) as [$ngay, $pt]) {
        if ($ngay_con_lai >= $ngay) { return $pt; }
    }
    return 0;
}

/** Số tiền khách đã thanh toán cho đơn (tổng giao dịch Paid; chưa có thì lấy tổng tiền đơn). */
function hoan_tien_da_thanh_toan(PDO $pdo, string $loai, int $id, float $tong_tien): int
{
    $cf = don_cau_hinh($loai);
    if (!$cf) { return (int)round($tong_tien); }
    $st = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM thanh_toan WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'");
    $st->execute([$id]);
    $paid = (float)$st->fetchColumn();
    return (int)round($paid > 0 ? $paid : $tong_tien);
}

/**
 * Số tiền hoàn dự kiến theo chính sách cho một đơn.
 * @return array{ngay_con_lai:?int,phan_tram:int,da_thanh_toan:int,so_tien:int}
 */
function hoan_tien_du_kien(string $loai, int $id, ?string $ngay, float $tong_tien): array
{
    $con = hoan_tien_ngay_con_lai($ngay);
    $pt = hoan_tien_phan_tram($con, $loai);
    $da_tt = hoan_tien_da_thanh_toan(pdo(), $loai, $id, $tong_tien);
    return ['ngay_con_lai' => $con, 'phan_tram' => $pt, 'da_thanh_toan' => $da_tt, 'so_tien' => (int)round($da_tt * $pt / 100)];
}

/* ───────────── Truy vấn yêu cầu ───────────── */

/** Yêu cầu MỚI NHẤT của từng đơn của một khách: ['loai:ma_don' => dòng yêu cầu], ví dụ 'tour:12', 'phong:3', 've:7'. */
function yeu_cau_huy_cua_nguoi_dung(int $ma_nguoi_dung): array
{
    $kq = [];
    try {
        $st = pdo()->prepare('SELECT * FROM yeu_cau_huy_hoan_tien WHERE ma_nguoi_dung = ? ORDER BY ma_yeu_cau ASC');
        $st->execute([$ma_nguoi_dung]);
        foreach ($st->fetchAll() as $r) { $kq[$r['loai'] . ':' . (int)$r['ma_don']] = $r; }   // dòng sau ghi đè dòng trước nên còn lại bản mới nhất
    } catch (Throwable $e) {
        error_log('[yeu_cau_huy_cua_nguoi_dung] ' . $e->getMessage());
    }
    return $kq;
}

/** Yêu cầu mới nhất của một đơn (null nếu chưa có). */
function yeu_cau_huy_cua_don(string $loai, int $ma_don): ?array
{
    try {
        $st = pdo()->prepare('SELECT * FROM yeu_cau_huy_hoan_tien WHERE loai = ? AND ma_don = ? ORDER BY ma_yeu_cau DESC LIMIT 1');
        $st->execute([$loai, $ma_don]);
        return $st->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[yeu_cau_huy_cua_don] ' . $e->getMessage());
        return null;
    }
}

/**
 * Khách có được gửi yêu cầu hủy đơn này không (dùng để hiện nút; hàm gửi vẫn kiểm tra lại trong transaction).
 * Điều kiện: đơn chưa hủy, đã thanh toán, chưa tới ngày sử dụng, chưa có yêu cầu đang xử lý.
 * $don là dòng của bảng đơn (có cột ngày riêng của loại) hoặc dòng của hoan_tien_sql_don_chung (cột ngay_di).
 */
function yeu_cau_huy_gui_duoc(string $loai, array $don, ?array $yeu_cau_moi_nhat): bool
{
    $cfg = hoan_tien_loai($loai);
    if (!$cfg) { return false; }
    if (($don['trang_thai_thanh_toan'] ?? '') !== 'Đã thanh toán') { return false; }
    if (!in_array($don['trang_thai'] ?? '', $cfg['trang_thai_huy_duoc'], true) || (int)($don['da_nha_cho'] ?? 0) === 1) { return false; }
    if ($yeu_cau_moi_nhat && in_array($yeu_cau_moi_nhat['trang_thai'], [YC_CHO_DUYET, YC_CHO_HOAN], true)) { return false; }
    $ngay = hoan_tien_ngay_con_lai($don[$cfg['cot_ngay']] ?? ($don['ngay_di'] ?? null));
    return $ngay !== null && $ngay >= 0;
}

/* ───────────── Khách gửi yêu cầu ───────────── */

/**
 * Khách gửi yêu cầu hủy đơn đã thanh toán. KHÔNG hủy đơn: chỉ ghi yêu cầu (đơn và chỗ giữ nguyên) để quản trị duyệt.
 * Trong một transaction sau khi khóa đơn nên hai lần bấm cùng lúc chỉ tạo một yêu cầu.
 * $ten_chu_tk / $so_tk / $ten_ngan_hang: tài khoản nhận hoàn tiền của khách (chỉ lưu khi đơn KHÔNG thanh toán qua VNPay).
 * @return array{ma:string,ma_yeu_cau:int,du_kien:array,mail:?array} ma: ok | khong_thay | chua_thanh_toan | da_huy | da_co | qua_han | loi
 */
function yeu_cau_huy_gui(int $ma_don, int $ma_nguoi_dung, string $ly_do, string $loai = 'tour', string $ten_chu_tk = '', string $so_tk = '', string $ten_ngan_hang = ''): array
{
    $kq = ['ma' => 'loi', 'ma_yeu_cau' => 0, 'du_kien' => [], 'mail' => null];
    $cf = don_cau_hinh($loai);
    $cfg = hoan_tien_loai($loai);
    if (!$cf || !$cfg || $ma_don <= 0 || $ma_nguoi_dung <= 0) { $kq['ma'] = 'khong_thay'; return $kq; }
    $ly_do = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ly_do), 0, 500, 'UTF-8'));
    $ten_chu_tk = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ten_chu_tk), 0, 100, 'UTF-8'));
    $so_tk = trim(mb_substr(preg_replace('/[^0-9A-Za-z .-]+/u', '', $so_tk), 0, 50, 'UTF-8'));
    $ten_ngan_hang = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ten_ngan_hang), 0, 100, 'UTF-8'));
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, da_nha_cho, phuong_thuc_thanh_toan, {$cfg['cot_ngay']} AS ngay, tong_tien FROM {$cf['bang']} WHERE {$cf['khoa']} = ? AND ma_nguoi_dung = ? FOR UPDATE");
        $st->execute([$ma_don, $ma_nguoi_dung]);
        $don = $st->fetch();
        if (!$don) { $pdo->rollBack(); $kq['ma'] = 'khong_thay'; return $kq; }
        if (($don['phuong_thuc_thanh_toan'] ?? '') === 'VNPay') { $ten_chu_tk = $so_tk = $ten_ngan_hang = ''; }   // VNPay hoàn về phương thức ban đầu
        if ($don['trang_thai'] === 'Đã hủy' || (int)$don['da_nha_cho'] === 1) { $pdo->rollBack(); $kq['ma'] = 'da_huy'; return $kq; }
        if ($don['trang_thai_thanh_toan'] !== 'Đã thanh toán' || !in_array($don['trang_thai'], $cfg['trang_thai_huy_duoc'], true)) { $pdo->rollBack(); $kq['ma'] = 'chua_thanh_toan'; return $kq; }
        $dang_xu_ly = $pdo->prepare("SELECT COUNT(*) FROM yeu_cau_huy_hoan_tien WHERE loai = ? AND ma_don = ? AND trang_thai IN ('cho_duyet','cho_hoan_tien')");
        $dang_xu_ly->execute([$loai, $ma_don]);
        if ((int)$dang_xu_ly->fetchColumn() > 0) { $pdo->rollBack(); $kq['ma'] = 'da_co'; return $kq; }
        $dk = hoan_tien_du_kien($loai, $ma_don, $don['ngay'], (float)$don['tong_tien']);
        if ($dk['ngay_con_lai'] === null || $dk['ngay_con_lai'] < 0) { $pdo->rollBack(); $kq['ma'] = 'qua_han'; return $kq; }

        $pdo->prepare("INSERT INTO yeu_cau_huy_hoan_tien (loai, ma_don, ma_nguoi_dung, nguon, ly_do, ngay_khoi_hanh, so_tien_da_thanh_toan, phan_tram_chinh_sach, so_tien_du_kien, trang_thai,
                                                          ten_chu_tk_hoan, so_tk_hoan, ten_ngan_hang_hoan)
                       VALUES (?, ?, ?, 'khach', ?, ?, ?, ?, ?, 'cho_duyet', ?, ?, ?)")
            ->execute([$loai, $ma_don, $ma_nguoi_dung, $ly_do !== '' ? $ly_do : null, $don['ngay'], $dk['da_thanh_toan'], $dk['phan_tram'], $dk['so_tien'],
                       $ten_chu_tk !== '' ? $ten_chu_tk : null, $so_tk !== '' ? $so_tk : null, $ten_ngan_hang !== '' ? $ten_ngan_hang : null]);
        $kq['ma_yeu_cau'] = (int)$pdo->lastInsertId();
        $pdo->commit();
        $kq['ma'] = 'ok';
        $kq['du_kien'] = $dk;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[yeu_cau_huy_gui] ' . $e->getMessage());
        $kq['ma'] = 'loi';
        return $kq;
    }
    $kq['mail'] = hoan_tien_gui_email($kq['ma_yeu_cau'], 'da_nhan');   // lỗi gửi mail không làm hỏng yêu cầu đã ghi
    return $kq;
}

/* ───────────── Quản trị xử lý ───────────── */

/**
 * Quản trị DUYỆT HỦY và quyết định số tiền hoàn. Dùng cho: yêu cầu của khách (cho_duyet), công ty tự hủy đơn đã thanh toán,
 * hoặc đơn đã hủy từ trước mà chưa hoàn tiền. Hủy đơn (nhả chỗ, hoàn voucher với đơn tour) rồi ghi quyết định; làm lại được nếu đơn đã hủy mà chưa ghi quyết định.
 * Số tiền hoàn > 0 → cho_hoan_tien (chờ quản trị chuyển tiền thật); = 0 → huy_khong_hoan. Gửi email cho khách.
 * @return array{ma:string,ma_yeu_cau:int,so_tien:int,mail:?array} ma: ok | khong_thay | chua_thanh_toan | da_xu_ly | so_tien_sai | khong_huy_duoc | loi
 */
function yeu_cau_huy_duyet(int $ma_don, int $ma_quan_tri, int $so_tien_hoan, string $ghi_chu = '', string $loai = 'tour'): array
{
    $kq = ['ma' => 'loi', 'ma_yeu_cau' => 0, 'so_tien' => $so_tien_hoan, 'mail' => null];
    $cf = don_cau_hinh($loai);
    $cfg = hoan_tien_loai($loai);
    if (!$cf || !$cfg) { $kq['ma'] = 'khong_thay'; return $kq; }
    $ghi_chu = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ghi_chu), 0, 500, 'UTF-8'));
    $pdo = pdo();
    try {
        $st = $pdo->prepare("SELECT trang_thai, trang_thai_thanh_toan, tong_tien FROM {$cf['bang']} WHERE {$cf['khoa']} = ?");
        $st->execute([$ma_don]);
        $don = $st->fetch();
        if (!$don) { $kq['ma'] = 'khong_thay'; return $kq; }
        if ($don['trang_thai_thanh_toan'] !== 'Đã thanh toán') { $kq['ma'] = ($don['trang_thai_thanh_toan'] === 'Hoàn tiền') ? 'da_xu_ly' : 'chua_thanh_toan'; return $kq; }
        if ($don['trang_thai'] === 'Hoàn thành') { $kq['ma'] = 'khong_huy_duoc'; return $kq; }   // dịch vụ đã sử dụng xong
        // Kiểm tra số tiền TRƯỚC khi hủy đơn: nhập sai thì không được để đơn bị hủy rồi mới báo lỗi
        if ($so_tien_hoan < 0 || $so_tien_hoan > hoan_tien_da_thanh_toan($pdo, $loai, $ma_don, (float)$don['tong_tien'])) { $kq['ma'] = 'so_tien_sai'; return $kq; }

        // Bước 1: hủy đơn + nhả chỗ (giao dịch riêng của huy_don / huy_don_dich_vu, an toàn khi gọi lại: đơn đã hủy thì bỏ qua)
        if ($don['trang_thai'] !== 'Đã hủy') {
            $co_yc = yeu_cau_huy_cua_don($loai, $ma_don);
            $ly_do_huy = ($co_yc && $co_yc['nguon'] === 'khach' && $co_yc['trang_thai'] === YC_CHO_DUYET) ? 'Khách yêu cầu hủy, quản trị đã duyệt (hoàn tiền)' : 'Quản trị hủy đơn (hoàn tiền)';
            $da_huy = $loai === 'tour' ? huy_don($ma_don, $ly_do_huy, $ma_quan_tri) : huy_don_dich_vu($loai, $ma_don, $ly_do_huy);
            if (!$da_huy) {
                $chk = $pdo->prepare("SELECT trang_thai FROM {$cf['bang']} WHERE {$cf['khoa']} = ?");
                $chk->execute([$ma_don]);
                if ($chk->fetchColumn() !== 'Đã hủy') { $kq['ma'] = 'loi'; return $kq; }
            }
        }

        // Bước 2: ghi quyết định hoàn tiền trong một transaction (khóa đơn rồi mới đọc yêu cầu)
        $pdo->beginTransaction();
        $lock = $pdo->prepare("SELECT trang_thai_thanh_toan, tong_tien, {$cfg['cot_ngay']} AS ngay, ma_nguoi_dung FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $lock->execute([$ma_don]);
        $d = $lock->fetch();
        if (!$d || $d['trang_thai_thanh_toan'] !== 'Đã thanh toán') { $pdo->rollBack(); $kq['ma'] = 'da_xu_ly'; return $kq; }
        $da_tt = hoan_tien_da_thanh_toan($pdo, $loai, $ma_don, (float)$d['tong_tien']);
        if ($so_tien_hoan < 0 || $so_tien_hoan > $da_tt) { $pdo->rollBack(); $kq['ma'] = 'so_tien_sai'; return $kq; }

        $y = $pdo->prepare("SELECT ma_yeu_cau, trang_thai FROM yeu_cau_huy_hoan_tien WHERE loai = ? AND ma_don = ? AND trang_thai IN ('cho_duyet','cho_hoan_tien') ORDER BY ma_yeu_cau DESC LIMIT 1 FOR UPDATE");
        $y->execute([$loai, $ma_don]);
        $yc = $y->fetch();
        if ($yc && $yc['trang_thai'] === YC_CHO_HOAN) { $pdo->rollBack(); $kq['ma'] = 'da_xu_ly'; return $kq; }

        $moi = $so_tien_hoan > 0 ? YC_CHO_HOAN : YC_KHONG_HOAN;
        if ($yc) {
            $ma_yc = (int)$yc['ma_yeu_cau'];
            $pdo->prepare('UPDATE yeu_cau_huy_hoan_tien SET trang_thai = ?, so_tien_hoan = ?, ghi_chu_quan_tri = ?, ma_quan_tri_duyet = ?, duyet_luc = NOW() WHERE ma_yeu_cau = ?')
                ->execute([$moi, $so_tien_hoan, $ghi_chu !== '' ? $ghi_chu : null, $ma_quan_tri, $ma_yc]);
        } else {
            $dk = hoan_tien_du_kien($loai, $ma_don, $d['ngay'], (float)$d['tong_tien']);
            $pdo->prepare("INSERT INTO yeu_cau_huy_hoan_tien (loai, ma_don, ma_nguoi_dung, nguon, ly_do, ngay_khoi_hanh, so_tien_da_thanh_toan, phan_tram_chinh_sach, so_tien_du_kien,
                                                              trang_thai, so_tien_hoan, ghi_chu_quan_tri, ma_quan_tri_duyet, duyet_luc)
                           VALUES (?, ?, ?, 'quan_tri', 'Quản trị hủy đơn', ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
                ->execute([$loai, $ma_don, $d['ma_nguoi_dung'], $d['ngay'], $da_tt, $dk['phan_tram'], $dk['so_tien'], $moi, $so_tien_hoan, $ghi_chu !== '' ? $ghi_chu : null, $ma_quan_tri]);
            $ma_yc = (int)$pdo->lastInsertId();
        }
        $pdo->commit();
        $kq['ma'] = 'ok';
        $kq['ma_yeu_cau'] = $ma_yc;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[yeu_cau_huy_duyet] ' . $e->getMessage());
        $kq['ma'] = 'loi';
        return $kq;
    }
    $kq['mail'] = hoan_tien_gui_email($kq['ma_yeu_cau'], 'duyet');
    return $kq;
}

/**
 * Quản trị TỪ CHỐI yêu cầu hủy của khách (bắt buộc ghi lý do để báo cho khách). Đơn giữ nguyên.
 * @return array{ma:string,mail:?array} ma: ok | thieu_ly_do | da_xu_ly | loi
 */
function yeu_cau_huy_tu_choi(int $ma_yeu_cau, int $ma_quan_tri, string $ly_do): array
{
    $kq = ['ma' => 'loi', 'mail' => null];
    $ly_do = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ly_do), 0, 500, 'UTF-8'));
    if ($ly_do === '') { $kq['ma'] = 'thieu_ly_do'; return $kq; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT trang_thai FROM yeu_cau_huy_hoan_tien WHERE ma_yeu_cau = ? FOR UPDATE');
        $st->execute([$ma_yeu_cau]);
        $tt = $st->fetchColumn();
        if ($tt !== YC_CHO_DUYET) { $pdo->rollBack(); $kq['ma'] = 'da_xu_ly'; return $kq; }
        $pdo->prepare("UPDATE yeu_cau_huy_hoan_tien SET trang_thai = 'tu_choi', ghi_chu_quan_tri = ?, ma_quan_tri_duyet = ?, duyet_luc = NOW() WHERE ma_yeu_cau = ?")
            ->execute([$ly_do, $ma_quan_tri, $ma_yeu_cau]);
        $pdo->commit();
        $kq['ma'] = 'ok';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[yeu_cau_huy_tu_choi] ' . $e->getMessage());
        return $kq;
    }
    $kq['mail'] = hoan_tien_gui_email($ma_yeu_cau, 'tu_choi');
    return $kq;
}

/**
 * Quản trị ghi nhận ĐÃ CHUYỂN TIỀN HOÀN cho khách (sau khi hoàn thật qua VNPay / ngân hàng / tiền mặt). Một transaction:
 * yêu cầu → da_hoan_tien (kèm phương thức, mã giao dịch hoàn, người ghi, thời điểm), giao dịch Paid của đơn → Refunded, đơn → "Hoàn tiền".
 * @return array{ma:string,mail:?array} ma: ok | thieu_thong_tin | da_xu_ly | loi
 */
function yeu_cau_huy_ghi_nhan_hoan(int $ma_yeu_cau, int $ma_quan_tri, string $phuong_thuc, string $ma_giao_dich): array
{
    $kq = ['ma' => 'loi', 'mail' => null];
    $phuong_thuc = trim($phuong_thuc);
    $ma_giao_dich = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $ma_giao_dich), 0, 100, 'UTF-8'));
    if (!in_array($phuong_thuc, HOAN_TIEN_PHUONG_THUC, true)) { $kq['ma'] = 'thieu_thong_tin'; return $kq; }
    $pdo = pdo();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT loai, ma_don, trang_thai FROM yeu_cau_huy_hoan_tien WHERE ma_yeu_cau = ? FOR UPDATE');
        $st->execute([$ma_yeu_cau]);
        $yc = $st->fetch();
        $cf = $yc ? don_cau_hinh((string)$yc['loai']) : null;
        if (!$yc || !$cf || $yc['trang_thai'] !== YC_CHO_HOAN) { $pdo->rollBack(); $kq['ma'] = 'da_xu_ly'; return $kq; }
        $ma_don = (int)$yc['ma_don'];
        $don = $pdo->prepare("SELECT trang_thai_thanh_toan FROM {$cf['bang']} WHERE {$cf['khoa']} = ? FOR UPDATE");
        $don->execute([$ma_don]);
        if ($don->fetchColumn() !== 'Đã thanh toán') { $pdo->rollBack(); $kq['ma'] = 'da_xu_ly'; return $kq; }

        $pdo->prepare("UPDATE thanh_toan SET trang_thai = 'Refunded', ngay_cap_nhat = NOW() WHERE {$cf['cot_tt']} = ? AND trang_thai = 'Paid'")->execute([$ma_don]);
        $pdo->prepare("UPDATE {$cf['bang']} SET trang_thai_thanh_toan = 'Hoàn tiền' WHERE {$cf['khoa']} = ?")->execute([$ma_don]);
        $pdo->prepare("UPDATE yeu_cau_huy_hoan_tien SET trang_thai = 'da_hoan_tien', phuong_thuc_hoan = ?, ma_giao_dich_hoan = ?, ma_quan_tri_hoan = ?, hoan_luc = NOW() WHERE ma_yeu_cau = ?")
            ->execute([$phuong_thuc, $ma_giao_dich !== '' ? $ma_giao_dich : null, $ma_quan_tri, $ma_yeu_cau]);
        $pdo->commit();
        $kq['ma'] = 'ok';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[yeu_cau_huy_ghi_nhan_hoan] ' . $e->getMessage());
        return $kq;
    }
    $kq['mail'] = hoan_tien_gui_email($ma_yeu_cau, 'da_hoan');
    return $kq;
}

/* ───────────── Email thông báo cho khách ───────────── */

/** Số tiền dạng "1.234.000 ₫". */
function hoan_tien_tien($v): string
{
    return number_format((float)$v, 0, ',', '.') . ' ₫';
}

/**
 * Gửi email thông báo cho khách về một yêu cầu. $loai_mail: da_nhan | duyet | da_hoan | tu_choi.
 * Địa chỉ nhận: email liên hệ khi đặt (hoặc email của đơn), nếu trống thì email tài khoản. Ghi nhật ký email trước, gửi sau (gui_mail), lỗi không ném ra.
 * @return array{ok:bool,ma_email:int,gui_that:bool,loi:string}
 */
function hoan_tien_gui_email(int $ma_yeu_cau, string $loai_mail): array
{
    try {
        $st = pdo()->prepare('SELECT y.*, x.ten_khach_hang, x.ma_dat_cho, x.phuong_thuc_thanh_toan, x.ten_dich_vu, x.email AS email_nhan
                              FROM yeu_cau_huy_hoan_tien y
                              JOIN (' . hoan_tien_sql_don_chung() . ') x ON x.loai = y.loai AND x.id = y.ma_don
                              WHERE y.ma_yeu_cau = ?');
        $st->execute([$ma_yeu_cau]);
        $r = $st->fetch();
        if (!$r) { return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Không tìm thấy yêu cầu.']; }
        if (trim((string)$r['email_nhan']) === '') { return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Đơn không có email khách.']; }
        $cfg = hoan_tien_loai((string)$r['loai']);
        if (!$cfg) { return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Loại đơn không hợp lệ.']; }

        $hotline = trim((string)(cai_dat_lay('hotline_trong_nuoc') ?: cai_dat_lay('so_dien_thoai') ?: ''));
        $ma = (int)$r['ma_don'];
        $nhan = $cfg['nhan'];   // "tour" | "đặt phòng" | "vé máy bay"
        $ten = e($r['ten_khach_hang'] ?: 'Quý khách');
        $dich_vu = e($r['ten_dich_vu']);
        $ngay_di = $r['ngay_khoi_hanh'] ? date('d/m/Y', strtotime((string)$r['ngay_khoi_hanh'])) : '';
        $o = "<td style='padding:3px 14px 3px 0;color:#64748B;'>";
        $tt_don = "<table style='border-collapse:collapse;margin:12px 0;font-size:14px;'>"
            . "<tr>{$o}Mã đơn</td><td><strong>#{$ma}</strong>" . ($r['ma_dat_cho'] ? ' (' . e($r['ma_dat_cho']) . ')' : '') . '</td></tr>'
            . "<tr>{$o}" . e($cfg['dich_vu']) . "</td><td>{$dich_vu}</td></tr>"
            . ($ngay_di !== '' ? "<tr>{$o}" . e($cfg['nhan_ngay']) . '</td><td>' . e($ngay_di) . '</td></tr>' : '')
            . "<tr>{$o}Đã thanh toán</td><td>" . e(hoan_tien_tien($r['so_tien_da_thanh_toan'])) . '</td></tr>';
        $lien_ket = $r['loai'] === 'tour' ? 'my_bookings.php?don=' . $ma : 'my_bookings.php';
        $link = "<p><a href='" . e(app_url($lien_ket)) . "' style='display:inline-block;padding:10px 20px;background:#00558F;color:#fff;text-decoration:none;border-radius:8px;'>Xem đơn của tôi</a></p>";
        $lien_he = $hotline !== '' ? '<p>Cần hỗ trợ, vui lòng gọi <strong>' . e($hotline) . '</strong>.</p>' : '';
        $khung = fn(string $mau, string $tieu_de, string $than) => "<div style='font-family:Arial,sans-serif;max-width:560px;border:1px solid #eee;padding:22px;border-radius:12px;line-height:1.55;'>"
            . "<h2 style='color:{$mau};margin:0 0 10px;'>" . e($tieu_de) . "</h2><p>Chào {$ten},</p>" . $than . $link . $lien_he
            . "<p style='color:#94A3B8;font-size:12px;'>MIỀN TÂY TRAVEL</p></div>";

        switch ($loai_mail) {
            case 'da_nhan':
                $tieu_de = 'Đã nhận yêu cầu hủy ' . $nhan . ' - Đơn #' . $ma;
                $pt = (int)$r['phan_tram_chinh_sach'];
                $noi = $khung('#00558F', 'Chúng tôi đã nhận yêu cầu hủy ' . $nhan,
                    '<p>Yêu cầu hủy ' . e($nhan) . ' của bạn đã được ghi nhận. Nhân viên sẽ xem xét và phản hồi trong 1–2 ngày làm việc. Trong thời gian này đơn của bạn vẫn được giữ nguyên.</p>' . $tt_don
                    . "<tr>{$o}Hoàn tiền dự kiến</td><td><strong>" . e(hoan_tien_tien($r['so_tien_du_kien'])) . '</strong> (' . $pt . '% theo chính sách hủy)</td></tr></table>'
                    . '<p style="font-size:13px;color:#64748B;">Số tiền chính thức sẽ được xác nhận khi yêu cầu được duyệt.</p>');
                break;
            case 'duyet':
                if ((int)$r['so_tien_hoan'] > 0) {
                    $tieu_de = 'Yêu cầu hủy ' . $nhan . ' đã được duyệt - Đơn #' . $ma;
                    $noi = $khung('#198754', 'Đơn của bạn đã được hủy',
                        '<p>Chúng tôi đã duyệt hủy đơn và sẽ hoàn tiền cho bạn.</p>' . $tt_don
                        . "<tr>{$o}Số tiền hoàn</td><td><strong style='color:#198754;'>" . e(hoan_tien_tien($r['so_tien_hoan'])) . '</strong></td></tr></table>'
                        . '<p>Tiền sẽ được hoàn trong <strong>5–7 ngày làm việc</strong> (đơn thanh toán VNPay hoàn về phương thức bạn đã dùng). Chúng tôi sẽ gửi email khi đã chuyển tiền.</p>');
                } else {
                    $tieu_de = 'Đơn đã được hủy - Đơn #' . $ma;
                    $noi = $khung('#B45309', 'Đơn của bạn đã được hủy',
                        '<p>Chúng tôi đã hủy đơn theo yêu cầu. Theo chính sách hủy, trường hợp này <strong>không được hoàn tiền</strong>.</p>' . $tt_don . '</table>');
                }
                if (trim((string)$r['ghi_chu_quan_tri']) !== '') { $noi = str_replace($link, '<p><em>Ghi chú: ' . e($r['ghi_chu_quan_tri']) . '</em></p>' . $link, $noi); }
                break;
            case 'da_hoan':
                $tieu_de = 'Đã hoàn tiền - Đơn #' . $ma;
                $noi = $khung('#198754', 'Chúng tôi đã hoàn tiền cho bạn',
                    '<p>Khoản hoàn tiền cho đơn bị hủy đã được chuyển.</p>' . $tt_don
                    . "<tr>{$o}Số tiền đã hoàn</td><td><strong style='color:#198754;'>" . e(hoan_tien_tien($r['so_tien_hoan'])) . '</strong></td></tr>'
                    . "<tr>{$o}Hình thức</td><td>" . e($r['phuong_thuc_hoan']) . '</td></tr>'
                    . ($r['ma_giao_dich_hoan'] ? "<tr>{$o}Mã giao dịch</td><td>" . e($r['ma_giao_dich_hoan']) . '</td></tr>' : '')
                    . '</table><p>Thời gian tiền về tài khoản tùy ngân hàng, thường trong 1–3 ngày làm việc. Cảm ơn bạn đã tin tưởng Miền Tây Travel.</p>');
                break;
            case 'tu_choi':
                $tieu_de = 'Yêu cầu hủy ' . $nhan . ' chưa được chấp nhận - Đơn #' . $ma;
                $noi = $khung('#B91C1C', 'Yêu cầu hủy ' . $nhan . ' chưa được chấp nhận',
                    '<p>Rất tiếc, chúng tôi chưa thể chấp nhận yêu cầu hủy của bạn. Đơn vẫn có hiệu lực.</p>' . $tt_don . '</table>'
                    . '<p><strong>Lý do:</strong> ' . e($r['ghi_chu_quan_tri']) . '</p>');
                break;
            default:
                return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Loại email không hợp lệ.'];
        }
        return gui_mail((string)$r['email_nhan'], $tieu_de, $noi);
    } catch (Throwable $e) {
        error_log('[hoan_tien_gui_email] ' . $e->getMessage());
        return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Lỗi hệ thống khi soạn email.'];
    }
}

/** Câu thông báo về kết quả gửi email (nối vào thông báo thao tác của quản trị). */
function hoan_tien_ghi_chu_mail(?array $mail): string
{
    if (!$mail) { return ''; }
    if (!$mail['ok']) { return ' Email thông báo chưa gửi được (' . ($mail['loi'] ?: 'lỗi không rõ') . '); xem và gửi lại ở trang Nhật ký email.'; }
    if (!$mail['gui_that']) { return ' Email thông báo đã được ghi vào nhật ký (chế độ chưa gửi thật).'; }
    return ' Đã gửi email thông báo cho khách.';
}
