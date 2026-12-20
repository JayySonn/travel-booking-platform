<?php
/**
 * app/Core/crypto.php — Mã hóa / giải mã bí mật lưu trong CSDL (khóa lấy từ .env).
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Cài đặt hệ thống (bảng cai_dat) ───────────── */

/** Khóa mã hóa 32 byte lấy từ APP_KEY trong .env (dùng cho các cài đặt bí mật như mật khẩu SMTP). */
function ma_hoa_khoa(): string
{
    if (function_exists('env_nap')) { env_nap(); }   // đảm bảo đã nạp tệp .env
    $k = (string)($_ENV['APP_KEY'] ?? getenv('APP_KEY') ?: '');
    if ($k === '') {
        throw new RuntimeException('Thiếu APP_KEY trong .env nên không thể lưu cài đặt bí mật.');
    }
    return hash('sha256', $k, true);
}

/** Mã hóa AES-256-GCM, kết quả dạng "enc:" + base64(iv|tag|dữ liệu). */
function ma_hoa_bi_mat(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', ma_hoa_khoa(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) {
        throw new RuntimeException('Không mã hóa được dữ liệu.');
    }
    return 'enc:' . base64_encode($iv . $tag . $ct);
}

function giai_ma_bi_mat(string $stored): string
{
    if (strpos($stored, 'enc:') !== 0) {
        return $stored;
    }
    $raw = base64_decode(substr($stored, 4), true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    try {
        $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', ma_hoa_khoa(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    } catch (Throwable $e) {
        return '';
    }
    return $out === false ? '' : $out;
}
