<?php
/**
 * Hàm & CSS dùng chung cho 3 trang công khai: hotels.php, hotel_detail.php, flights.php.
 * (hf = hotel & flight). File này chỉ định nghĩa hàm, không xuất gì khi include.
 */
if (defined('HF_COMMON_LOADED')) {
    return;
}
define('HF_COMMON_LOADED', true);

date_default_timezone_set('Asia/Ho_Chi_Minh');
mysqli_report(MYSQLI_REPORT_OFF); // tự xử lý lỗi: log + thông báo thân thiện, không in SQL ra trang

const HF_FALLBACK_IMG = 'image/giao-dien/giao-dien-7c6d614752.jpg';

function hf_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Đọc tham số dạng chuỗi từ mảng (mặc định $_GET); bỏ qua mảng. */
function hf_in(string $key, string $default = '', ?array $src = null): string
{
    $src = $src ?? $_GET;
    if (!isset($src[$key]) || !is_string($src[$key])) {
        return $default;
    }
    $v = trim($src[$key]);
    return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $v) ? '' : $v;
}

/** Số nguyên không âm từ chuỗi; trả về null nếu rỗng/không hợp lệ. */
function hf_int(string $s): ?int
{
    return (preg_match('/^\d{1,9}$/', $s)) ? (int)$s : null;
}

/** Ngày Y-m-d hợp lệ nghiêm ngặt -> DateTimeImmutable (00:00) hoặc null. */
function hf_date(string $s): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
    $err = DateTimeImmutable::getLastErrors();
    if (!$d || ($err && ($err['warning_count'] || $err['error_count'])) || $d->format('Y-m-d') !== $s) {
        return null;
    }
    return $d;
}

function hf_today(): DateTimeImmutable
{
    return new DateTimeImmutable('today');
}

function hf_money($n): string
{
    return number_format((float)$n, 0, ',', '.') . '₫';
}

/** Chuẩn hóa SĐT (bỏ khoảng trắng, chấm, gạch); trả về chuỗi 10 số hợp lệ hoặc '' nếu sai. */
function hf_phone(string $raw): string
{
    $p = preg_replace('/[\s.\-]/', '', $raw);
    return preg_match('/^0(3|5|7|8|9)\d{8}$/', $p) ? $p : '';
}

function hf_len(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

function hf_safe_url($url): string
{
    return anh_hien_thi($url);   // link http(s) hợp lệ hoặc đường dẫn ảnh nội bộ image/...
}

/** Tách danh sách tiện nghi (phân tách bằng , ; hoặc xuống dòng) -> mảng duy nhất, giữ thứ tự. */
function hf_amenities($text): array
{
    $out = [];
    foreach (preg_split('/[,;\n]+/u', (string)$text) as $a) {
        $a = trim($a);
        if ($a !== '' && hf_len($a) <= 60 && !isset($out[mb_strtolower($a, 'UTF-8')])) {
            $out[mb_strtolower($a, 'UTF-8')] = $a;
        }
    }
    return array_values($out);
}

/** Prepared statement -> mảng dòng, hoặc null nếu lỗi (đã log). */
function hf_query(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log('hf prepare lỗi: ' . mysqli_error($conn));
        return null;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('hf execute lỗi: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return null;
    }
    $rows = [];
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/** UserID hợp lệ của khách đang đăng nhập (đã kiểm tra tồn tại trong bảng users) hoặc null. */
function hf_current_user_id(mysqli $conn): ?int
{
    $uid = $_SESSION['ma_nguoi_dung'] ?? null;
    if (!is_numeric($uid) || (int)$uid <= 0) {
        return null;
    }
    $rows = hf_query($conn, 'SELECT ma_nguoi_dung FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1', 'i', [(int)$uid]);
    return ($rows && count($rows) === 1) ? (int)$uid : null;
}

/** Chuỗi sao (bi-star-fill) cho hạng khách sạn. */
function hf_stars(int $n): string
{
    $n = max(0, min(5, $n));
    $h = '<span class="hf-stars" role="img" aria-label="' . $n . ' sao">';
    for ($i = 0; $i < $n; $i++) {
        $h .= '<i class="bi bi-star-fill" aria-hidden="true"></i>';
    }
    return $h . '</span>';
}

/** Phân trang (giữ mọi tham số trong $params). */
function hf_pagination(string $base, int $page, int $pages, array $params): string
{
    if ($pages <= 1) {
        return '';
    }
    $url = static function (int $p) use ($base, $params): string {
        $q = $params;
        if ($p > 1) {
            $q['page'] = $p;
        } else {
            unset($q['page']);
        }
        return hf_e($base . ($q ? '?' . http_build_query($q) : ''));
    };
    $h = '<nav class="hf-pager" aria-label="Phân trang"><ul>';
    $h .= $page > 1
        ? '<li><a href="' . $url($page - 1) . '" rel="prev" aria-label="Trang trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></a></li>'
        : '<li><span class="is-disabled" aria-hidden="true"><i class="bi bi-chevron-left"></i></span></li>';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 1) {
            $h .= $i === $page
                ? '<li><span class="is-current" aria-current="page">' . $i . '</span></li>'
                : '<li><a href="' . $url($i) . '" aria-label="Trang ' . $i . '">' . $i . '</a></li>';
        } elseif (abs($i - $page) === 2) {
            $h .= '<li><span class="is-disabled">…</span></li>';
        }
    }
    $h .= $page < $pages
        ? '<li><a href="' . $url($page + 1) . '" rel="next" aria-label="Trang sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>'
        : '<li><span class="is-disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span></li>';
    return $h . '</ul></nav>';
}

/** In phần <head> + CSS dùng chung (gọi trước khi mở <body>). */
function hf_head(string $title, string $desc, bool $noindex = false): void
{
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= hf_e($title) ?></title>
    <meta name="description" content="<?= hf_e($desc) ?>">
    <?php if ($noindex): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hf-page{--hf-navy:#1a3c6e;--hf-blue:#00558F;--hf-orange:#FF6B00;--hf-line:#E2E8F0;background:#F8FAFC;color:#475569;overflow-x:clip;min-height:70vh}
        .hf-skip{position:absolute;left:-9999px;top:8px;z-index:3000;background:#fff;color:var(--hf-navy,#1a3c6e);padding:8px 14px;border-radius:8px;font-weight:600}
        .hf-skip:focus{left:8px}
        .hf-page a:focus-visible,.hf-page button:focus-visible,.hf-page input:focus-visible,.hf-page select:focus-visible,.hf-page textarea:focus-visible,.hf-skip:focus-visible{outline:3px solid #0284C7;outline-offset:2px}
        .hf-hero{background:linear-gradient(135deg,rgba(0,27,52,.58) 0%,rgba(26,60,110,.32) 60%,rgba(0,64,113,.18) 100%),var(--hf-anh,none) center/cover no-repeat,#1a3c6e;color:#fff;padding:52px 0 84px;position:relative;overflow:hidden}
        .hf-hero::after{content:'';position:absolute;right:-120px;top:-160px;width:460px;height:460px;border-radius:50%;background:radial-gradient(circle,rgba(255,134,46,.22),rgba(0,40,77,0) 70%);pointer-events:none}
        .hf-hero .container{position:relative;z-index:1}
        .hf-eyebrow{display:inline-flex;align-items:center;gap:8px;padding:5px 14px;border-radius:50px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.22);color:#FED7AA;font-size:.78rem;font-weight:600;letter-spacing:.5px;text-transform:uppercase;margin-bottom:14px}
        .hf-hero h1{font-family:'Lexend',sans-serif;font-weight:800;font-size:2.25rem;line-height:1.25;color:#fff;margin-bottom:10px}
        .hf-hero h1 span{color:var(--hf-orange)}
        .hf-hero p{color:rgba(255,255,255,.88);max-width:640px;margin:0;font-size:1.02rem}
        .hf-card{background:#fff;border:1px solid var(--hf-line);border-radius:18px;box-shadow:0 10px 30px rgba(0,40,77,.07)}
        .hf-search{margin-top:-52px;position:relative;z-index:5;padding:20px 22px}
        .hf-label{display:block;font-size:.8rem;font-weight:700;color:#1E293B;margin-bottom:5px}
        .hf-page .form-control,.hf-page .form-select{border-radius:10px;border:1.5px solid #CBD5E1;min-height:46px;font-size:.95rem;color:#0F172A}
        .hf-page .form-control:focus,.hf-page .form-select:focus{border-color:#0284C7;box-shadow:0 0 0 3px rgba(2,132,199,.2)}
        .hf-page .form-control.is-invalid,.hf-page .form-select.is-invalid{border-color:#DC2626;background-image:none}
        .hf-err{color:#B91C1C;font-size:.8rem;font-weight:600;margin-top:4px;display:flex;gap:5px;align-items:flex-start}
        .hf-help{color:#64748B;font-size:.78rem;margin-top:4px}
        .hf-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:46px;padding:0 22px;border-radius:50px;border:0;font-weight:700;font-size:.95rem;text-decoration:none;cursor:pointer;transition:transform .15s ease,box-shadow .15s ease,background-color .15s ease}
        .hf-btn-orange{background:var(--hf-orange);color:#1a3c6e}
        .hf-btn-orange:hover{background:#FF9A4F;color:#1a3c6e;transform:translateY(-1px);box-shadow:0 6px 16px rgba(255,134,46,.4)}
        .hf-btn-blue{background:var(--hf-blue);color:#fff}
        .hf-btn-blue:hover{background:#003F6B;color:#fff;transform:translateY(-1px)}
        .hf-btn-ghost{background:#fff;color:var(--hf-blue);border:1.5px solid var(--hf-blue)}
        .hf-btn-ghost:hover{background:#E0F2FE;color:#003F6B}
        .hf-btn[disabled]{opacity:.65;cursor:not-allowed;transform:none;box-shadow:none}
        .hf-stars{color:#F59E0B;font-size:.82rem;letter-spacing:1px;white-space:nowrap}
        .hf-chip{display:inline-flex;align-items:center;gap:5px;background:#F1F5F9;color:#334155;border-radius:50px;padding:3px 10px;font-size:.76rem;font-weight:500}
        .hf-chip i{color:var(--hf-blue)}
        .hf-note{display:flex;gap:10px;align-items:flex-start;border-radius:12px;padding:12px 14px;font-size:.88rem;line-height:1.5}
        .hf-note i{font-size:1.1rem;margin-top:1px}
        .hf-note-info{background:#E0F2FE;color:#0C4A6E;border:1px solid #BAE6FD}
        .hf-note-warn{background:#FFF7ED;color:#7C2D12;border:1px solid #FED7AA}
        .hf-note-err{background:#FEF2F2;color:#7F1D1D;border:1px solid #FECACA}
        .hf-note-ok{background:#ECFDF5;color:#064E3B;border:1px solid #A7F3D0}
        .hf-empty{text-align:center;padding:48px 20px;background:#fff;border:1px dashed #CBD5E1;border-radius:18px}
        .hf-empty i{font-size:2.6rem;color:#94A3B8}
        .hf-empty h2{font-size:1.25rem;margin:10px 0 6px;color:#0F172A}
        .hf-pager ul{list-style:none;display:flex;gap:6px;justify-content:center;padding:0;margin:28px 0 0;flex-wrap:wrap}
        .hf-pager a,.hf-pager span{display:inline-flex;align-items:center;justify-content:center;min-width:42px;height:42px;padding:0 10px;border-radius:10px;border:1px solid var(--hf-line);background:#fff;color:#1E293B;font-weight:600;text-decoration:none}
        .hf-pager a:hover{border-color:var(--hf-blue);color:var(--hf-blue)}
        .hf-pager .is-current{background:var(--hf-blue);border-color:var(--hf-blue);color:#fff}
        .hf-pager .is-disabled{color:#94A3B8;background:#F1F5F9}
        .hf-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
        .hf-section{padding:34px 0 64px}
        .hf-sec-title{font-family:'Lexend',sans-serif;font-size:1.3rem;font-weight:700;color:#0F172A;margin:0 0 4px}
        @media (max-width:575.98px){
            .hf-hero{padding:34px 0 72px}.hf-hero h1{font-size:1.65rem}.hf-search{padding:16px;margin-top:-44px}
            .hf-btn{width:100%}
        }
        @media (prefers-reduced-motion:reduce){
            .hf-page *,.hf-page *::before,.hf-page *::after{transition:none!important;animation:none!important;scroll-behavior:auto!important}
            .hf-btn:hover{transform:none}
        }
    </style>
<?php
}
