<?php
/**
 * app/Core/env.php — Đọc cấu hình môi trường (.env, biến môi trường, bảng cai_dat): env(), app_url(), env_bool().
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */

if (!function_exists('env')) {
    function env_nap(): void
    {
        static $da_nap = false;
        if ($da_nap) { return; }
        $da_nap = true;
        foreach ([dirname(BASE_PATH) . '/.env', BASE_PATH . '/.env'] as $file) {
            if (!is_file($file)) { continue; }
            // Đọc từng dòng KEY=VALUE (bỏ dòng trống, dòng chú thích bắt đầu bằng # hoặc ;) - không phụ thuộc cú pháp INI nên
            // một dòng chú thích có dấu ngoặc cũng không làm hỏng cả tệp.
            $kv = [];
            foreach ((array)@file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $dong) {
                $dong = trim($dong);
                if ($dong === '' || $dong[0] === '#' || $dong[0] === ';' || strpos($dong, '=') === false) { continue; }
                [$ten, $gia] = explode('=', $dong, 2);
                $ten = trim($ten);
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $ten)) { $kv[$ten] = $gia; }
            }
            foreach ($kv as $k => $v) {
                $v = trim((string)$v);
                if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) { $v = substr($v, 1, -1); }
                if (!isset($_ENV[$k]) || $_ENV[$k] === '') { $_ENV[$k] = $v; }
            }
        }
    }

    function env(string $key, $default = null)
    {
        env_nap();
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') { return $_ENV[$key]; }
        $v = getenv($key);
        if ($v !== false && $v !== '') { return $v; }
        // Dự phòng: bảng cai_dat (chỉ khi đã có kết nối CSDL)
        if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli && function_exists('cai_dat_lay')) {
            $db = cai_dat_lay(strtolower($key));
            if ($db !== null && $db !== '') { return $db; }
        }
        return $default;
    }

    /** URL gốc của website theo APP_URL (không viết cứng localhost; đổi sang URL ngrok trong .env khi cần). */
    function app_url(string $path = ''): string
    {
        $base = (string)env('APP_URL', '');
        if ($base === '') {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
            $base = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        return rtrim($base, '/') . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }
}

/** Giá trị boolean của biến môi trường/cài đặt (true/1/yes/on). */
function env_bool(string $key, bool $mac_dinh = false): bool
{
    $v = env($key, null);
    if ($v === null) { return $mac_dinh; }
    return in_array(strtolower(trim((string)$v)), ['1', 'true', 'yes', 'on'], true);
}
