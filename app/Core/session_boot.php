<?php
/**
 * app/Core/session_boot.php — Khởi động phiên với cookie an toàn (dùng chung cho mọi trang).
 * Các trang gọi session_start() trước app/bootstrap.php chỉ cần require file này để cookie luôn HttpOnly + SameSite.
 */
if (session_status() === PHP_SESSION_NONE) {
    // Cookie phiên chỉ gửi qua HTTPS khi website đang chạy HTTPS (kể cả sau proxy như ngrok); chạy http://localhost vẫn bình thường.
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    ini_set('session.use_strict_mode', '1');   // từ chối ID phiên do client tự đặt
    ini_set('session.use_only_cookies', '1');  // không nhận ID phiên qua URL
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $is_https,
        'httponly' => true, // Chặn JavaScript đọc cookie
        'samesite' => 'Lax' // Giảm rủi ro CSRF xuyên trang
    ]);
    session_start();
}
