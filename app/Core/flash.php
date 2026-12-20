<?php
/**
 * app/Core/flash.php — Thông báo flash (hiện một lần sau khi chuyển hướng) cho khu vực quản trị.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */

if (!function_exists('flash_set')) {
    function flash_set(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['adm_flash'][] = ['type' => $type, 'message' => $message];
        }
    }

    function flash_pop(): array
    {
        $items = $_SESSION['adm_flash'] ?? [];
        unset($_SESSION['adm_flash']);
        return is_array($items) ? $items : [];
    }
}
