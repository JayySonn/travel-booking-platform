<?php
/**
 * app/Services/BannerService.php — TẦNG NGHIỆP VỤ — banner và liên kết banner.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Banner: nơi banner dẫn đến (dùng chung admin_khuyen_mai.php và index.php) ───────────── */

/** Các loại đích đến cho phép chọn; khóa lưu trong biểu mẫu, URL thật được sinh ở banner_lien_ket_tao(). */
const BANNER_DICH = [
    'trang_chu'   => 'Trang chủ',
    'tat_ca_tour' => 'Danh sách tất cả tour',
    'flash_sale'  => 'Tour giờ chót / Flash Sale',
    'khuyen_mai'  => 'Trang khuyến mãi (tour đang giảm giá)',
    'mien'        => 'Tour theo vùng miền',
    'diem_den'    => 'Tour theo điểm đến',
    'nhom'        => 'Tour theo nhóm (giá tốt, hành hương…)',
    'tour'        => 'Chi tiết một tour',
    'tin_tuc'     => 'Tin tức, cẩm nang du lịch',
    'tuy_chinh'   => 'Đường dẫn tùy chỉnh',
];
const BANNER_MIEN = ['Bắc', 'Trung', 'Nam'];

/**
 * Kiểm tra đường dẫn tùy chỉnh. Hợp lệ khi là địa chỉ http(s) đúng định dạng, hoặc trang PHP CÓ THẬT trong website
 * (không phải trang quản trị / xử lý giao dịch). Trả về đường dẫn đã chuẩn hóa hoặc null.
 */
function banner_url_tuy_chinh(string $u): ?string
{
    $u = trim($u);
    if ($u === '' || strlen($u) > 490 || preg_match('/[\s"\'<>\\\\`]|[\x00-\x1F]/u', $u)) { return null; }
    if (preg_match('#^https?://#i', $u)) {
        $p = filter_var($u, FILTER_VALIDATE_URL) ? parse_url($u) : false;
        return ($p && !empty($p['host'])) ? $u : null;
    }
    if (!preg_match('#^([A-Za-z0-9_\-]+\.php)(\?[A-Za-z0-9_\-.%=&\[\]+]*)?(\#[A-Za-z0-9_\-]*)?$#', $u, $m)) { return null; }
    if (preg_match('#^(admin_|process_|vnpay_|payment_|logout|api_|ajax_|google_|export_|login_admin|edit_booking|test_|list_tours_|chat_ai|db\.php|config|navbar|footer)#i', $m[1])) { return null; }
    return is_file(BASE_PATH . '/' . $m[1]) ? $u : null;
}

/**
 * Sinh URL từ lựa chọn của quản trị viên. Mỗi giá trị đều đối chiếu dữ liệu thật (tour, điểm đến, nhóm có tồn tại).
 * @return string|null URL tương đối/tuyệt đối hợp lệ; null và $loi (tiếng Việt) nếu lựa chọn không hợp lệ.
 */
function banner_lien_ket_tao(string $loai, string $gia_tri, ?string &$loi = null): ?string
{
    $loi = null;
    $gia_tri = trim($gia_tri);
    switch ($loai) {
        case 'trang_chu':   return 'index.php';
        case 'tat_ca_tour': return 'list_tours.php';
        case 'flash_sale':  return 'index.php#flash-sale-section';
        case 'khuyen_mai':  return 'list_tours.php?khuyen_mai=1';
        case 'tin_tuc':     return 'news.php';
        case 'mien':
            if (!in_array($gia_tri, BANNER_MIEN, true)) { $loi = 'Vui lòng chọn vùng miền.'; return null; }
            return 'list_tours.php?mien=' . rawurlencode($gia_tri);
        case 'diem_den':
        case 'tour':
        case 'nhom':
            $bang = ['diem_den' => ['diem_den', 'ma_diem_den', 'điểm đến'], 'tour' => ['tours', 'ma_tour', 'tour'], 'nhom' => ['nhom_tour', 'ma_ngan', 'nhóm tour']][$loai];
            if ($gia_tri === '' || ($loai !== 'nhom' && !ctype_digit($gia_tri)) || ($loai === 'nhom' && !preg_match('/^[a-z0-9-]{1,40}$/', $gia_tri))) { $loi = 'Vui lòng chọn ' . $bang[2] . '.'; return null; }
            $dk = ($loai === 'diem_den' || $loai === 'nhom') ? ' AND trang_thai = 1' : '';
            $st = pdo()->prepare("SELECT 1 FROM {$bang[0]} WHERE {$bang[1]} = ?{$dk} LIMIT 1");
            $st->execute([$gia_tri]);
            if (!$st->fetchColumn()) { $loi = 'Không tìm thấy ' . $bang[2] . ' đã chọn (có thể đã bị xóa hoặc tắt). Vui lòng chọn lại.'; return null; }
            return $loai === 'diem_den' ? 'list_tours.php?diem_den=' . (int)$gia_tri
                 : ($loai === 'tour' ? 'detail.php?id=' . (int)$gia_tri : 'list_tours.php?nhom=' . $gia_tri);
        case 'tuy_chinh':
            $u = banner_url_tuy_chinh($gia_tri);
            if ($u === null) { $loi = 'Đường dẫn không hợp lệ. Nhập địa chỉ http(s):// đầy đủ hoặc tên trang có thật trong website (ví dụ news.php, list_tours.php?mien=Nam).'; return null; }
            return $u;
    }
    $loi = 'Vui lòng chọn nơi banner dẫn đến.';
    return null;
}

/** Ngược lại của banner_lien_ket_tao(): nhận biết loại đích từ URL đã lưu (banner cũ vẫn hiện đúng lựa chọn). */
function banner_lien_ket_phan_tich(?string $url): array
{
    $url = trim((string)$url);
    if ($url === '') { return ['loai' => '', 'gia_tri' => '']; }
    $co_dinh = ['index.php' => 'trang_chu', 'list_tours.php' => 'tat_ca_tour', 'index.php#flash-sale-section' => 'flash_sale', 'list_tours.php?khuyen_mai=1' => 'khuyen_mai', 'news.php' => 'tin_tuc'];
    if (isset($co_dinh[$url])) { return ['loai' => $co_dinh[$url], 'gia_tri' => '']; }
    if (preg_match('#^list_tours\.php\?mien=([^&\#]+)$#', $url, $m) && in_array(rawurldecode($m[1]), BANNER_MIEN, true)) { return ['loai' => 'mien', 'gia_tri' => rawurldecode($m[1])]; }
    if (preg_match('#^list_tours\.php\?diem_den=(\d+)$#', $url, $m)) { return ['loai' => 'diem_den', 'gia_tri' => $m[1]]; }
    if (preg_match('#^list_tours\.php\?nhom=([a-z0-9-]{1,40})$#', $url, $m)) { return ['loai' => 'nhom', 'gia_tri' => $m[1]]; }
    if (preg_match('#^detail\.php\?id=(\d+)$#', $url, $m)) { return ['loai' => 'tour', 'gia_tri' => $m[1]]; }
    return ['loai' => 'tuy_chinh', 'gia_tri' => $url];
}

/** URL an toàn để in ra nút/thẻ banner; chuỗi rỗng nếu liên kết đã lưu không còn hợp lệ (khi đó KHÔNG hiện liên kết/nút). */
function banner_lien_ket_hop_le(?string $url): string
{
    $url = trim((string)$url);
    if ($url === '') { return ''; }
    $p = banner_lien_ket_phan_tich($url);
    if ($p['loai'] === '') { return ''; }
    if ($p['loai'] === 'mien') { return 'list_tours.php?mien=' . rawurlencode($p['gia_tri']); }   // chuẩn hóa mã hóa URL (banner cũ có thể lưu chữ có dấu)
    if ($p['loai'] !== 'tuy_chinh') { return $url; }
    return banner_url_tuy_chinh($url) ?? '';
}
