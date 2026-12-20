<?php
/**
 * app/Core/RateLimiter.php — Giới hạn tần suất / thời gian chờ (chống spam, brute-force).
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Giới hạn tần suất (bảng rate_limits, xem database/migrations) ───────────── */

/**
 * Đếm số lần $action của $identifier trong $windowSeconds giây gần nhất.
 * Nếu bảng chưa tồn tại (chưa chạy migration) => trả 0 và ghi log để website không bị hỏng.
 */
function rate_count(string $action, string $identifier, int $windowSeconds): int
{
    try {
        $st = pdo()->prepare('SELECT COUNT(*) FROM gioi_han_tan_suat WHERE hanh_dong = ? AND dinh_danh = ? AND ngay_tao > (NOW() - INTERVAL ? SECOND)');
        $st->execute([$action, mb_substr($identifier, 0, 190), $windowSeconds]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        error_log('rate_count: ' . $e->getMessage());
        return 0;
    }
}

/** Ghi nhận một lần thực hiện $action (ví dụ đăng nhập sai, gửi liên hệ). */
function rate_hit(string $action, string $identifier): void
{
    try {
        $st = pdo()->prepare('INSERT INTO gioi_han_tan_suat (hanh_dong, dinh_danh, dia_chi_ip, ngay_tao) VALUES (?, ?, ?, NOW())');
        $st->execute([$action, mb_substr($identifier, 0, 190), client_ip()]);
        if (random_int(1, 50) === 1) { // dọn bản ghi cũ (> 2 ngày) thỉnh thoảng
            pdo()->exec('DELETE FROM gioi_han_tan_suat WHERE ngay_tao < (NOW() - INTERVAL 2 DAY)');
        }
    } catch (Throwable $e) {
        error_log('rate_hit: ' . $e->getMessage());
    }
}

/** Xóa bộ đếm của $identifier (ví dụ sau khi đăng nhập thành công). */
function rate_clear(string $action, string $identifier): void
{
    try {
        $st = pdo()->prepare('DELETE FROM gioi_han_tan_suat WHERE hanh_dong = ? AND dinh_danh = ?');
        $st->execute([$action, mb_substr($identifier, 0, 190)]);
    } catch (Throwable $e) {
        error_log('rate_clear: ' . $e->getMessage());
    }
}

/**
 * Còn bao nhiêu giây phải chờ nếu đã vượt $max lần trong $windowSeconds (0 = được phép).
 */
function rate_blocked_seconds(string $action, string $identifier, int $max, int $windowSeconds): int
{
    try {
        $st = pdo()->prepare('SELECT COUNT(*) AS c, MIN(ngay_tao) AS first_at FROM (SELECT ngay_tao FROM gioi_han_tan_suat WHERE hanh_dong = ? AND dinh_danh = ? AND ngay_tao > (NOW() - INTERVAL ? SECOND) ORDER BY ngay_tao DESC LIMIT ?) t');
        $st->bindValue(1, $action);
        $st->bindValue(2, mb_substr($identifier, 0, 190));
        $st->bindValue(3, $windowSeconds, PDO::PARAM_INT);
        $st->bindValue(4, $max, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch();
        if (!$row || (int)$row['c'] < $max) { return 0; }
        $st2 = pdo()->prepare('SELECT GREATEST(0, ? - TIMESTAMPDIFF(SECOND, ?, NOW()))');
        $st2->execute([$windowSeconds, $row['first_at']]);
        return max(1, (int)$st2->fetchColumn());
    } catch (Throwable $e) {
        error_log('rate_blocked_seconds: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Chống spam: một $identifier chỉ được gửi $action lại sau $cooldownSeconds giây.
 * Trả số giây còn phải chờ (0 = được phép). Gọi rate_hit() SAU khi xử lý thành công.
 */
function cooldown_remaining(string $action, string $identifier, int $cooldownSeconds): int
{
    try {
        $st = pdo()->prepare('SELECT TIMESTAMPDIFF(SECOND, MAX(ngay_tao), NOW()) FROM gioi_han_tan_suat WHERE hanh_dong = ? AND dinh_danh = ?');
        $st->execute([$action, mb_substr($identifier, 0, 190)]);
        $elapsed = $st->fetchColumn();
        if ($elapsed === null || $elapsed === false) { return 0; }
        return max(0, $cooldownSeconds - (int)$elapsed);
    } catch (Throwable $e) {
        error_log('cooldown_remaining: ' . $e->getMessage());
        return 0;
    }
}
