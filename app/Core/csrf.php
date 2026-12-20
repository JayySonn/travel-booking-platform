<?php
/**
 * app/Core/csrf.php — Chống CSRF: tạo / kiểm tra token, csrf_field(), csrf_ok().
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function csrf_check(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}

/* ───────────── CSRF ───────────── */

/** Ô input ẩn chứa CSRF token: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Kiểm tra CSRF cho yêu cầu POST hiện tại. Sai/thiếu token => trả false (trang tự quyết định hiển thị lỗi).
 * Không đổi token sau mỗi lần kiểm tra để form mở ở nhiều tab vẫn dùng được.
 */
function csrf_ok(): bool
{
    return csrf_check(isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null);
}
