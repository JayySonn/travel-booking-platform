<?php
/**
 * app/Repositories/AuditLogRepository.php — TẦNG DỮ LIỆU — nhật ký hoạt động quản trị.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Nhật ký hoạt động quản trị (chỉ thêm, không sửa/xóa) ───────────── */

/** Bỏ các khóa nhạy cảm (mật khẩu, bí mật) trước khi ghi nhật ký. */
function nhat_ky_loc_bi_mat($data)
{
    if (!is_array($data)) { return $data; }
    $out = [];
    foreach ($data as $k => $v) {
        if (is_string($k) && preg_match('/pass|mat_khau|bi_mat|secret|token|ma_dat_lai|app_key|smtp_pass/i', $k)) {
            $out[$k] = '***';
        } else {
            $out[$k] = nhat_ky_loc_bi_mat($v);
        }
    }
    return $out;
}

/**
 * Ghi một dòng vào nhat_ky_quan_tri. Không bao giờ ném lỗi (nhật ký lỗi không được làm hỏng thao tác chính).
 * Ví dụ: ghi_nhat_ky('sua_tour', 'tour', 12, $truoc, $sau);
 */
function ghi_nhat_ky(string $hanh_dong, ?string $loai = null, ?int $ma_doi_tuong = null, $du_lieu_cu = null, $du_lieu_moi = null): void
{
    try {
        $cu = $du_lieu_cu === null ? null : json_encode(nhat_ky_loc_bi_mat($du_lieu_cu), JSON_UNESCAPED_UNICODE);
        $moi = $du_lieu_moi === null ? null : json_encode(nhat_ky_loc_bi_mat($du_lieu_moi), JSON_UNESCAPED_UNICODE);
        pdo()->prepare('INSERT INTO nhat_ky_quan_tri (ma_quan_tri, hanh_dong, loai_doi_tuong, ma_doi_tuong, du_lieu_cu, du_lieu_moi, dia_chi_ip, trinh_duyet) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                isset($_SESSION['ma_quan_tri']) ? (int)$_SESSION['ma_quan_tri'] : null,
                mb_substr($hanh_dong, 0, 100), $loai, $ma_doi_tuong, $cu, $moi,
                client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            ]);
    } catch (Throwable $e) {
        error_log('[nhat_ky] ' . $e->getMessage());
    }
}
