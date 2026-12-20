<?php
/**
 * app/Core/http.php — Tiện ích HTTP: escape e(), IP máy khách, chuyển hướng an toàn, phản hồi JSON, hằng thông báo lỗi chung.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Escape đầu ra (chống XSS) ───────────── */

/** Escape HTML cho mọi dữ liệu in ra trang: <?= e($row['TourName']) ?> */
if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/* ───────────── Tiện ích yêu cầu ───────────── */

/** IP máy khách. Chỉ tin REMOTE_ADDR (X-Forwarded-For có thể bị giả mạo). */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Chuyển hướng nội bộ an toàn: chỉ cho phép file *.php trong cùng thư mục (chống open redirect). */
function safe_redirect_target(?string $target, string $default = 'index.php'): string
{
    $target = trim((string)$target);
    if ($target !== '' && preg_match('/^[A-Za-z0-9_\-]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $target)) {
        return $target;
    }
    return $default;
}

/** Trả JSON và dừng (dùng cho API/AJAX). */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Địa chỉ mở hộp thoại đăng nhập: trang chủ tự bật hộp thoại (footer.php + site.js), đăng nhập xong quay lại $quayLai.
 * Chỉ nhận file *.php nội bộ (safe_redirect_target) nên không bị lợi dụng chuyển hướng ra ngoài.
 */
function url_dang_nhap(string $quayLai = ''): string
{
    $dich = safe_redirect_target($quayLai, '');
    return 'index.php?dang_nhap=1' . ($dich === '' ? '' : '&redirect=' . rawurlencode($dich));
}

/** Thông điệp lỗi chung cho người dùng (không lộ chi tiết kỹ thuật). */
const MSG_SYSTEM_ERROR = 'Hệ thống đang bận, vui lòng thử lại sau ít phút.';
const MSG_CSRF_ERROR = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
