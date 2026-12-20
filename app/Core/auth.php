<?php
/**
 * app/Core/auth.php — Bảo vệ truy cập: yêu cầu đăng nhập khách / quản trị, băm mật khẩu, Google client id.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Kiểm tra quyền ───────────── */

/**
 * Bắt buộc đăng nhập quản trị. Gọi ở đầu MỌI trang admin / API admin, TRƯỚC khi xuất bất kỳ nội dung nào.
 *  - Trang HTML: chuyển về login_admin.php
 *  - API (JSON) : trả 401
 * Tham số $permission dành cho phân quyền RBAC ở Giai đoạn 2 (hiện chỉ kiểm tra đã đăng nhập admin).
 */
function require_admin(bool $asJson = false, ?string $permission = null): void
{
    if (session_status() === PHP_SESSION_NONE) {
        require_once APP_PATH . '/Core/session_boot.php';
    }
    if (!empty($_SESSION['ma_quan_tri'])) {
        return;
    }
    if ($asJson) {
        json_response(['ok' => false, 'message' => 'Bạn cần đăng nhập quản trị.'], 401);
    }
    header('Location: login_admin.php');
    exit;
}

/** Bắt buộc khách đăng nhập (người dùng thường). */
function require_user(string $redirectBack = ''): void
{
    if (session_status() === PHP_SESSION_NONE) {
        require_once APP_PATH . '/Core/session_boot.php';
    }
    if (!empty($_SESSION['ma_nguoi_dung'])) {
        return;
    }
    header('Location: ' . url_dang_nhap($redirectBack));
    exit;
}

/** Mật khẩu: băm bằng password_hash (bcrypt/argon theo PHP). */
function hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

/** Client ID của Google Identity Services (giá trị công khai, không phải khóa bí mật). Có thể đổi bằng GOOGLE_CLIENT_ID trong .env. */
function google_client_id(): string
{
    return (string)env('GOOGLE_CLIENT_ID', '564772374968-t4knfo6heucsmv84pno2vfk7lcfovq13.apps.googleusercontent.com');
}


/* ═══════════════════════════════════════════════════════════════
 * GIAI ĐOẠN 2A – XÁC THỰC, CÀI ĐẶT, NHẬT KÝ, ĐƠN ĐẶT TOUR, EMAIL
 * Chỉ có 2 loại tài khoản: quản trị (admin) và người dùng.
 * ═══════════════════════════════════════════════════════════════ */

/* ───────────── Xác thực (tên tiếng Việt) ───────────── */

/** Bắt buộc người dùng đã đăng nhập ($_SESSION['ma_nguoi_dung']); chưa đăng nhập -> trang đăng nhập. */
function yeu_cau_dang_nhap(string $quay_lai = ''): void
{
    require_user($quay_lai);
}

/** Bắt buộc quản trị đã đăng nhập ($_SESSION['ma_quan_tri']); $json = true cho API (trả 401). */
function yeu_cau_quan_tri(bool $json = false): void
{
    require_admin($json);
}
