<?php
/**
 * app/Repositories/SettingRepository.php — TẦNG DỮ LIỆU — bảng cai_dat (cài đặt hệ thống).
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/** Đọc toàn bộ cài đặt một lần mỗi request. $lam_moi = true để đọc lại sau khi lưu. */
function cai_dat_tat_ca(bool $lam_moi = false): array
{
    static $cache = null;
    if ($cache !== null && !$lam_moi) {
        return $cache;
    }
    $cache = [];
    $c = $GLOBALS['conn'] ?? null;
    if ($c instanceof mysqli) {
        $rs = @mysqli_query($c, 'SELECT khoa, gia_tri, la_bi_mat FROM cai_dat');
        if ($rs) {
            while ($r = mysqli_fetch_assoc($rs)) {
                $cache[$r['khoa']] = ['gia_tri' => $r['gia_tri'], 'la_bi_mat' => (int)$r['la_bi_mat']];
            }
        }
    }
    return $cache;
}

/** Giá trị một cài đặt (đã giải mã nếu là bí mật); không có/rỗng => null. */
function cai_dat_lay(string $khoa)
{
    $all = cai_dat_tat_ca();
    if (!isset($all[$khoa]) || $all[$khoa]['gia_tri'] === null || $all[$khoa]['gia_tri'] === '') {
        return null;
    }
    return $all[$khoa]['la_bi_mat'] ? giai_ma_bi_mat((string)$all[$khoa]['gia_tri']) : (string)$all[$khoa]['gia_tri'];
}

/** Lưu một cài đặt (khóa phải có sẵn trong bảng). Bí mật được mã hóa. */
function cai_dat_dat(string $khoa, string $gia_tri): bool
{
    $st = pdo()->prepare('SELECT la_bi_mat FROM cai_dat WHERE khoa = ?');
    $st->execute([$khoa]);
    $row = $st->fetch();
    if (!$row) {
        return false;
    }
    $luu = ((int)$row['la_bi_mat'] === 1 && $gia_tri !== '') ? ma_hoa_bi_mat($gia_tri) : $gia_tri;
    pdo()->prepare('UPDATE cai_dat SET gia_tri = ? WHERE khoa = ?')->execute([$luu, $khoa]);
    cai_dat_tat_ca(true);
    return true;
}
