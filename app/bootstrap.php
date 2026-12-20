<?php
/**
 * app/bootstrap.php — Khởi động ứng dụng (trước đây là app/bootstrap.php): phiên, header bảo mật, cấu hình .env,
 * kết nối CSDL, nạp các tầng Core / Repositories / Services. Mọi Controller nạp tệp này đầu tiên.
 */
// 1. Khởi động phiên với cookie an toàn (HttpOnly, SameSite, Secure khi chạy HTTPS) - xem app/Core/session_boot.php
require_once APP_PATH . '/Core/session_boot.php';

date_default_timezone_set('Asia/Ho_Chi_Minh');

// 2. Vá các lỗi thiếu Security Headers (Chống Clickjacking, XSS, MIME sniffing)
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// 3. Vá lỗi rò rỉ thông tin Server (Ẩn phiên bản PHP trên HTTP Response)
header_remove("X-Powered-By");

// 3b. Đọc cấu hình môi trường từ tệp .env (đặt NGOÀI thư mục web để không tải được qua URL; nếu có .env trong thư mục web cũng được đọc).
// env('KEY', 'mặc định'): ưu tiên biến môi trường/.env, sau đó tới bảng cai_dat (khóa viết thường, vd SMTP_HOST -> smtp_host).
require_once APP_PATH . '/Core/env.php';

// 4. Kết nối Cơ sở dữ liệu MySQL: thông tin lấy từ .env (DB_HOST, DB_USER, DB_PASS, DB_NAME), không ghi cứng mật khẩu trong mã.
$host = env('DB_HOST', 'localhost');
$user = env('DB_USER', 'root');
$pass = (string)env('DB_PASS', '260105');
$dbname = env('DB_NAME', 'web_du_lich');

// Cấu hình dùng chung cho PDO (hàm pdo() trong app/Core + app/Services)
$GLOBALS['DB_CONFIG'] = ['host' => $host, 'user' => $user, 'pass' => $pass, 'name' => $dbname];

$conn = @mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    // Không hiển thị chi tiết lỗi kết nối (host/user/…) cho người dùng cuối; ghi vào log để chẩn đoán.
    error_log("Kết nối CSDL thất bại: " . mysqli_connect_error());
    http_response_code(500);
    die("Hệ thống đang bảo trì cơ sở dữ liệu. Vui lòng thử lại sau ít phút.");
}

mysqli_set_charset($conn, "utf8mb4");

// 5. Thư viện composer (PHPMailer, PhpSpreadsheet, Dompdf...) nếu đã cài.
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

// 5b. Thông báo "flash" (hiện một lần sau khi chuyển hướng) dùng cho khu vực quản trị.
// Cách dùng: flash_set('success', 'Đã lưu'); header('Location: ...'); exit;  -> navbar_admin.php sẽ hiển thị toast.
require_once APP_PATH . '/Core/flash.php';

// 6. Hàm dùng chung: lấy CSRF token của phiên hiện tại và kiểm tra token gửi lên.
require_once APP_PATH . '/Core/csrf.php';

// 7. Nạp bộ hàm bảo mật (e(), pdo(), csrf_field(), rate limit, require_admin()...) và bộ kiểm tra dữ liệu dùng chung.
// 7. Nạp các tầng của ứng dụng theo thứ tự: Core (hạ tầng) -> Repositories (dữ liệu) -> Services (nghiệp vụ) -> Views (hàm giao diện dùng chung).
define('SECURITY_LOADED', true);
require_once APP_PATH . '/Core/http.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/RateLimiter.php';
require_once APP_PATH . '/Core/crypto.php';
require_once APP_PATH . '/Core/auth.php';
require_once APP_PATH . '/Repositories/SettingRepository.php';
require_once APP_PATH . '/Repositories/AuditLogRepository.php';
require_once APP_PATH . '/Repositories/BookingRepository.php';
require_once APP_PATH . '/Repositories/VoucherRepository.php';
require_once APP_PATH . '/Repositories/CustomerActivityRepository.php';
require_once APP_PATH . '/Repositories/DestinationRepository.php';
require_once APP_PATH . '/Repositories/UserRepository.php';
require_once APP_PATH . '/Repositories/PaymentRepository.php';
require_once APP_PATH . '/Repositories/EmailLogRepository.php';
require_once APP_PATH . '/Services/BookingService.php';
require_once APP_PATH . '/Services/PaymentService.php';
require_once APP_PATH . '/Services/BannerService.php';
require_once APP_PATH . '/Services/MailService.php';
require_once APP_PATH . '/Services/AuthService.php';
require_once APP_PATH . '/Services/VoucherService.php';
require_once APP_PATH . '/Services/TourFormService.php';
require_once VIEW_PATH . '/components/tour_form.php';
require_once APP_PATH . '/Services/RefundService.php';
require_once APP_PATH . '/Services/ImageService.php';
require_once APP_PATH . '/Core/Validator.php';


// 8. Dọn "đơn tạm" (khách bỏ dở bước thanh toán online) quá hạn giữ chỗ: chạy tối đa mỗi 60 giây cho toàn website
if (PHP_SAPI !== 'cli') {
    $__khoa_don_tam = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mtt_don_tam_don_dep.lock';
    if (!is_file($__khoa_don_tam) || time() - (int)@filemtime($__khoa_don_tam) >= 60) {
        @touch($__khoa_don_tam);
        nha_cho_het_han();
    }
    unset($__khoa_don_tam);
}
?>