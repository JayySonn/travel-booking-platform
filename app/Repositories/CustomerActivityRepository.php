<?php
/**
 * app/Repositories/CustomerActivityRepository.php — TẦNG DỮ LIỆU — tour yêu thích, số tour trong giỏ.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────── Yêu thích & giỏ tour ───────── */

/** Danh sách mã tour người dùng đã yêu thích (mảng int). */
function yeu_thich_ids(int $ma_nguoi_dung): array
{
    try {
        $st = pdo()->prepare('SELECT ma_tour FROM yeu_thich WHERE ma_nguoi_dung = ?');
        $st->execute([$ma_nguoi_dung]);
        return array_map('intval', array_column($st->fetchAll(), 'ma_tour'));
    } catch (Throwable $e) { return []; }
}

function gio_dem(int $ma_nguoi_dung): int
{
    try {
        $st = pdo()->prepare('SELECT COUNT(*) FROM gio_tour WHERE ma_nguoi_dung = ?');
        $st->execute([$ma_nguoi_dung]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
