<?php
/**
 * app/Services/MailService.php — TẦNG NGHIỆP VỤ — gửi và gửi lại email (PHPMailer).
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ───────────── Gửi email (PHPMailer + SMTP) ───────────── */

/** Cấu hình SMTP hiện hành (ưu tiên .env, sau đó trang Cài đặt). Mật khẩu không bao giờ được in ra giao diện. */
function mail_cau_hinh(): array
{
    $user = (string)env('SMTP_USER', '');
    return [
        'host' => (string)env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => (int)env('SMTP_PORT', 587),
        'user' => $user,
        'pass' => (string)env('SMTP_PASS', ''),
        'from' => (string)env('SMTP_FROM', $user),
        'ten' => (string)(env('SMTP_FROM_NAME', '') ?: cai_dat_lay('smtp_ten_gui') ?: 'MIỀNTÂY TRAVEL'),
        // Chỉ ghi nhật ký khi MAIL_LOG_ONLY=true hoặc chưa có tài khoản SMTP
        'chi_ghi_log' => env_bool('MAIL_LOG_ONLY', true) || $user === '',
    ];
}

/** Gửi thật một dòng nhat_ky_email qua SMTP; cập nhật trạng thái. Không ném lỗi. */
function mail_gui_dong(int $ma_email): array
{
    $pdo = pdo();
    $m = email_nhat_ky_tim($pdo, $ma_email);
    if (!$m) { return ['ok' => false, 'gui_that' => false, 'loi' => 'Không tìm thấy email.']; }
    if ($m['trang_thai'] === 'da_gui') { return ['ok' => true, 'gui_that' => true, 'loi' => '']; }

    $cfg = mail_cau_hinh();
    $loi = '';
    $ok = false;
    $gui_that = !$cfg['chi_ghi_log'];
    if (!$gui_that) {
        // Chế độ ghi nhật ký: đơn/hành động vẫn hoàn tất, email ở trạng thái chờ gửi.
        email_nhat_ky_ghi_loi($pdo, $ma_email, 'Chế độ chỉ ghi nhật ký (MAIL_LOG_ONLY=true hoặc chưa cấu hình SMTP).');
        return ['ok' => true, 'gui_that' => false, 'loi' => ''];
    }
    try {
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            throw new RuntimeException('Chưa cài PHPMailer (chạy: composer require phpmailer/phpmailer).');
        }
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->Port = $cfg['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['user'];
        $mail->Password = $cfg['pass'];
        $mail->SMTPSecure = $cfg['port'] === 465 ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 10;
        $mail->setFrom($cfg['from'] !== '' ? $cfg['from'] : $cfg['user'], $cfg['ten']);
        $mail->addAddress($m['dia_chi_nhan']);
        $mail->isHTML(true);
        $mail->Subject = $m['tieu_de'];
        $mail->Body = (string)$m['noi_dung'];
        $mail->AltBody = trim(html_entity_decode(strip_tags((string)$m['noi_dung']), ENT_QUOTES, 'UTF-8'));
        $mail->send();
        $ok = true;
    } catch (Throwable $e) {
        $loi = mb_substr($e->getMessage(), 0, 500);
        error_log('[mail] ' . $loi);
    }
    email_nhat_ky_ghi_ket_qua($pdo, $ma_email, $ok ? 'da_gui' : 'that_bai', $ok ? null : $loi);
    return ['ok' => $ok, 'gui_that' => true, 'loi' => $loi];
}

/**
 * Gửi email: GHI NHẬT KÝ TRƯỚC, gửi sau. Lỗi gửi không làm hỏng thao tác gọi (đơn đặt tour vẫn thành công) và có thể gửi lại.
 * $luu_noi_dung = false để không lưu nội dung (vd email chứa liên kết bí mật).
 * @return array{ok:bool,ma_email:int,gui_that:bool,loi:string}
 */
function gui_mail(string $den, string $tieu_de, string $noi_dung_html, bool $luu_noi_dung = true): array
{
    $den = trim($den);
    if (!filter_var($den, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Địa chỉ email không hợp lệ.'];
    }
    try {
        $pdo = pdo();
        $ma = email_nhat_ky_them($pdo, mb_substr($den, 0, 200), mb_substr($tieu_de, 0, 300), $noi_dung_html);
        $kq = mail_gui_dong($ma);
        if (!$luu_noi_dung && $kq['ok'] && $kq['gui_that']) {
            email_nhat_ky_xoa_noi_dung($pdo, $ma);
        }
        return ['ok' => $kq['ok'], 'ma_email' => $ma, 'gui_that' => $kq['gui_that'], 'loi' => $kq['loi']];
    } catch (Throwable $e) {
        error_log('[gui_mail] ' . $e->getMessage());
        return ['ok' => false, 'ma_email' => 0, 'gui_that' => false, 'loi' => 'Không ghi được nhật ký email.'];
    }
}

/** Gửi lại một email thất bại/chờ gửi (thử lại 1 lần mỗi lần bấm). */
function gui_lai_mail(int $ma_email): array
{
    try {
        return mail_gui_dong($ma_email);
    } catch (Throwable $e) {
        error_log('[gui_lai_mail] ' . $e->getMessage());
        return ['ok' => false, 'gui_that' => false, 'loi' => 'Lỗi hệ thống khi gửi lại.'];
    }
}
