<?php
/**
 * app/Services/ImageService.php — Ảnh lưu trong thư mục image/ của website (không phụ thuộc link của trang khác).
 * Được nạp từ app/Core + app/Services (app/bootstrap.php nạp security.php), nên mọi trang dùng được.
 *
 *   anh_la_noi_bo($u)        Đường dẫn ảnh nội bộ hợp lệ, dạng image/<nhóm>/<tên>.jpg (không cho ".." hay ký tự lạ).
 *   anh_url_hop_le($u)       Chấp nhận cả link http(s) hợp lệ lẫn đường dẫn nội bộ (dùng khi kiểm tra ô nhập ảnh của quản trị).
 *   anh_noi_bo_hoa($url, $nhom)   Quản trị dán link ảnh → tự tải về image/<nhóm>/ và trả đường dẫn nội bộ; tải lỗi thì trả lại link cũ.
 *   anh_tai_mot($url)        Tải một ảnh (có chặn mạng nội bộ, giới hạn dung lượng, kiểm tra đúng là ảnh). Dùng cả cho cong_cu/tai_anh_ve.php.
 */

const ANH_THU_MUC = 'image';
const ANH_TOI_DA_BYTE = 15 * 1024 * 1024;

/** Thư mục gốc của website (nơi chứa thư mục image/), dùng dấu / và không có dấu / cuối. */
function anh_thu_muc_goc(): string
{
    return str_replace('\\', '/', BASE_PATH);
}

/** Đường dẫn ảnh nội bộ hợp lệ: image/<các thư mục con>/<tên>.(jpg|jpeg|png|gif|webp|avif|svg). */
function anh_la_noi_bo($u): bool
{
    $u = trim((string)$u);
    return $u !== '' && strlen($u) <= 300 && strpos($u, '..') === false
        && preg_match('~^' . ANH_THU_MUC . '/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(?:jpe?g|png|gif|webp|avif|svg)$~i', $u) === 1;
}

/** Link http(s) hợp lệ (tối đa 500 ký tự) hoặc đường dẫn ảnh nội bộ. */
function anh_url_hop_le($u): bool
{
    $u = trim((string)$u);
    if (anh_la_noi_bo($u)) { return true; }
    return $u !== '' && strlen($u) <= 500 && preg_match('#^https?://#i', $u) === 1 && filter_var($u, FILTER_VALIDATE_URL) !== false;
}

/** Địa chỉ ảnh để in ra trang: đường dẫn nội bộ hoặc link http(s) hợp lệ, còn lại là chuỗi rỗng. */
function anh_hien_thi($u): string
{
    $u = trim((string)$u);
    return anh_url_hop_le($u) ? $u : '';
}

/** Đường dẫn URL của thư mục gốc website (vd "" khi website nằm ở gốc tên miền, "/web_du_lich" khi nằm trong thư mục con). Không có dấu / cuối. */
function anh_goc_url(): string
{
    static $goc_url = null;
    if ($goc_url !== null) { return $goc_url; }
    $goc = anh_thu_muc_goc();
    $dr = str_replace('\\', '/', rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
    if ($dr !== '' && strncasecmp($goc, $dr, strlen($dr)) === 0 && (strlen($goc) === strlen($dr) || $goc[strlen($dr)] === '/')) {
        $duong = substr($goc, strlen($dr));                       // website nằm trong thư mục gốc của máy chủ (cả khi là thư mục con)
    } else {
        $duong = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));   // dự phòng: các trang đều nằm ngay thư mục gốc website
    }
    $duong = trim($duong, '/');
    return $goc_url = ($duong === '' || $duong === '.') ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $duong)));
}

/**
 * Địa chỉ ảnh để đặt trong biến CSS dạng style="--ten: url('...')".
 * Đường dẫn tương đối trong biến CSS được trình duyệt hiểu theo vị trí của TỆP CSS dùng biến (assets/css/style.css),
 * nên "image/..." sẽ bị tìm sai ở assets/css/image/... → ảnh nền biến mất. Vì vậy ảnh nội bộ được đổi thành đường dẫn từ gốc website.
 * Link http(s) giữ nguyên. Kết quả chưa lọc ký tự phá chuỗi CSS: vẫn phải qua banner_css_url() hoặc e() như trước.
 */
function anh_url_css($u): string
{
    $u = trim((string)$u);
    return anh_la_noi_bo($u) ? anh_goc_url() . '/' . $u : $u;
}

/** Chỉ cho tải từ http(s) tới địa chỉ công cộng (chặn localhost / mạng nội bộ). */
function anh_url_cho_phep(string $u): bool
{
    $p = parse_url($u);
    if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) { return false; }
    $ip = filter_var($p['host'], FILTER_VALIDATE_IP) ? $p['host'] : gethostbyname($p['host']);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) { return false; }
    return (bool)filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}

/** Ghép địa chỉ chuyển hướng (có thể là đường dẫn tương đối) với địa chỉ gốc. */
function anh_ghep_url(string $goc, string $dich): string
{
    if (preg_match('#^https?://#i', $dich)) { return $dich; }
    $p = parse_url($goc);
    $co_so = ($p['scheme'] ?? 'http') . '://' . ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
    if (strpos($dich, '//') === 0) { return ($p['scheme'] ?? 'http') . ':' . $dich; }
    if (isset($dich[0]) && $dich[0] === '/') { return $co_so . $dich; }
    return $co_so . rtrim(dirname($p['path'] ?? '/'), '/') . '/' . $dich;
}

/**
 * Tải một ảnh. Tự theo chuyển hướng nhưng kiểm tra từng chặng (không để chuyển hướng vào mạng nội bộ).
 * @return array{ok:bool,du_lieu?:string,mime?:string,ext?:string,loi?:string}
 */
function anh_tai_mot(string $url, int $timeout = 40): array
{
    $hien_tai = $url;
    for ($lan = 0; $lan <= 5; $lan++) {
        if (!anh_url_cho_phep($hien_tai)) { return ['ok' => false, 'loi' => 'địa chỉ không hợp lệ hoặc là mạng nội bộ']; }
        $du_lieu = ''; $qua_lon = false; $vi_tri = '';
        $ch = curl_init($hien_tai);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
            CURLOPT_HTTPHEADER => ['Accept: image/jpeg,image/png,image/webp,image/gif;q=0.9,image/*;q=0.5'], CURLOPT_ENCODING => '',   // không xin AVIF: trình duyệt cũ / PDF không đọc được
            CURLOPT_HEADERFUNCTION => function ($ch, $dong) use (&$vi_tri) {
                if (stripos($dong, 'location:') === 0) { $vi_tri = trim(substr($dong, 9)); }
                return strlen($dong);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $khoi) use (&$du_lieu, &$qua_lon) {
                $du_lieu .= $khoi;
                if (strlen($du_lieu) > ANH_TOI_DA_BYTE) { $qua_lon = true; return 0; }   // dừng khi vượt giới hạn
                return strlen($khoi);
            },
        ]);
        $cainfo = ini_get('curl.cainfo') ?: (ini_get('openssl.cafile') ?: '');
        if ($cainfo === '') { foreach (['D:/App/laragon/laragon/etc/ssl/cacert.pem', 'C:/laragon/etc/ssl/cacert.pem'] as $c) { if (is_file($c)) { curl_setopt($ch, CURLOPT_CAINFO, $c); break; } } }
        curl_exec($ch);
        $ma = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $loi = curl_error($ch);
        curl_close($ch);
        if ($qua_lon) { return ['ok' => false, 'loi' => 'ảnh quá lớn (trên ' . (ANH_TOI_DA_BYTE / 1048576) . ' MB)']; }
        if ($ma >= 300 && $ma < 400 && $vi_tri !== '') { $hien_tai = anh_ghep_url($hien_tai, $vi_tri); continue; }
        if ($ma < 200 || $ma >= 300) { return ['ok' => false, 'loi' => $ma > 0 ? "HTTP $ma" : ($loi ?: 'không kết nối được')]; }
        if ($du_lieu === '') { return ['ok' => false, 'loi' => 'dữ liệu rỗng']; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($du_lieu);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif'][$mime] ?? null;
        if ($ext === null) { return ['ok' => false, 'loi' => 'không phải ảnh được hỗ trợ (' . $mime . ')']; }
        if (@getimagesizefromstring($du_lieu) === false) { return ['ok' => false, 'loi' => 'tệp ảnh bị hỏng']; }
        return ['ok' => true, 'du_lieu' => $du_lieu, 'mime' => $mime, 'ext' => $ext];
    }
    return ['ok' => false, 'loi' => 'chuyển hướng quá nhiều lần'];
}

/** Tên tệp ảnh nội bộ ứng với một link (cùng link thì cùng tên nên không tải trùng). Chưa có phần mở rộng. */
function anh_ten_tep(string $url, string $nhom): string
{
    return ANH_THU_MUC . '/' . $nhom . '/' . $nhom . '-' . substr(sha1($url), 0, 10);
}

/**
 * Quản trị dán link ảnh → tải về image/<nhóm>/ và trả đường dẫn nội bộ (lưu đường dẫn này vào CSDL).
 * Không phải link http(s) (rỗng, đã là đường dẫn nội bộ...) thì giữ nguyên. Tải lỗi thì giữ nguyên link cũ (vẫn hiển thị được) và ghi nhật ký lỗi.
 */
function anh_noi_bo_hoa(?string $url, string $nhom = 'khac'): string
{
    $url = trim((string)$url);
    if ($url === '' || anh_la_noi_bo($url) || !preg_match('#^https?://#i', $url)) { return $url; }
    $nhom = preg_replace('/[^a-z0-9-]/', '', strtolower($nhom)) ?: 'khac';
    $goc = anh_thu_muc_goc();
    $co_san = glob($goc . '/' . anh_ten_tep($url, $nhom) . '.*');
    if ($co_san) { return ltrim(substr(str_replace('\\', '/', $co_san[0]), strlen($goc)), '/'); }
    $kq = anh_tai_mot($url, 25);
    if (!$kq['ok']) { error_log('[anh_noi_bo_hoa] không tải được ' . $url . ': ' . $kq['loi']); return $url; }
    $tuong_doi = anh_ten_tep($url, $nhom) . '.' . $kq['ext'];
    $thu_muc = $goc . '/' . dirname($tuong_doi);
    if (!is_dir($thu_muc) && !@mkdir($thu_muc, 0777, true) && !is_dir($thu_muc)) { error_log('[anh_noi_bo_hoa] không tạo được thư mục ' . $thu_muc); return $url; }
    if (@file_put_contents($goc . '/' . $tuong_doi, $kq['du_lieu']) === false) { error_log('[anh_noi_bo_hoa] không ghi được ' . $tuong_doi); return $url; }
    return $tuong_doi;
}
