<?php
/**
 * app/Core/Database.php — Kết nối PDO dùng chung: pdo().
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── PDO (prepared statements) ───────────── */

/**
 * Kết nối PDO dùng chung (tạo lười, một lần cho mỗi request). Cùng thông tin kết nối với $conn (mysqli) trong app/bootstrap.php.
 * Lỗi SQL => PDOException (đã bật ERRMODE_EXCEPTION); KHÔNG in thông điệp lỗi cho người dùng, chỉ ghi log.
 */
function pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = $GLOBALS['DB_CONFIG'] ?? null;
    if (!$cfg) {
        throw new RuntimeException('Chưa có cấu hình CSDL.');
    }
    try {
        $pdo = new PDO(
            'mysql:host=' . $cfg['host'] . ';dbname=' . $cfg['name'] . ';charset=utf8mb4',
            $cfg['user'],
            $cfg['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,   // dùng prepared statement thật của MySQL
            ]
        );
    } catch (PDOException $e) {
        error_log('PDO connect lỗi: ' . $e->getMessage());
        throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
    }
    return $pdo;
}
