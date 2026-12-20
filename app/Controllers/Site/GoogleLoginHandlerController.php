<?php
/**
 * google_login_handler.php — Đăng nhập bằng Google (Google Identity Services).
 *
 * BẢO MẬT: id_token PHẢI được xác minh với Google (chữ ký, aud, iss, exp, email_verified).
 * Bản cũ chỉ giải mã base64 phần payload mà không xác minh chữ ký => kẻ tấn công tự tạo token để đăng nhập vào
 * tài khoản của bất kỳ email nào. Bản này gọi endpoint tokeninfo chính thức của Google (kết nối TLS có xác minh chứng chỉ).
 */
include APP_PATH . '/bootstrap.php';

/** Yêu cầu từ hộp thoại đăng nhập/đăng ký (fetch) thì trả JSON; gửi form thường thì chuyển hướng về hộp thoại đăng nhập. */
$google_ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

/** Báo lỗi: AJAX => JSON để hiện ngay trong hộp thoại; form thường => lưu thông báo vào phiên rồi quay về trang đăng nhập. */
function google_fail(string $message): void
{
    global $google_ajax;
    if ($google_ajax) {
        json_response(['ok' => false, 'loi' => $message], 422);
    }
    $_SESSION['login_notice'] = $message;
    header('Location: ' . url_dang_nhap());
    exit;
}

/** Xác minh id_token với Google; trả payload hợp lệ hoặc null. */
function google_verify_token(string $idToken): ?array
{
    $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $body = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_errno($ch);
    curl_close($ch);
    if ($err !== 0 || $http !== 200 || !is_string($body)) {
        if ($err !== 0) { error_log('google tokeninfo curl errno ' . $err); }
        return null;
    }
    $p = json_decode($body, true);
    if (!is_array($p)) { return null; }
    $issOk = in_array($p['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true);
    $audOk = isset($p['aud']) && hash_equals(google_client_id(), (string)$p['aud']);
    $expOk = isset($p['exp']) && (int)$p['exp'] > time();
    $verified = ($p['email_verified'] ?? '') === 'true' || ($p['email_verified'] ?? false) === true;
    if (!$issOk || !$audOk || !$expOk || !$verified || empty($p['email']) || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    return $p;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($google_ajax) { json_response(['ok' => false, 'loi' => 'Yêu cầu không hợp lệ.'], 405); }
    header('Location: ' . url_dang_nhap());
    exit;
}

$ip = client_ip();
$csrf = $_POST['csrf_token'] ?? '';
// Chấp nhận token riêng của phiên Google hoặc token chung của phiên (hộp thoại đăng nhập/đăng ký)
$csrf_rieng = is_string($csrf) && !empty($_SESSION['google_login_csrf']) && hash_equals($_SESSION['google_login_csrf'], $csrf);
if (!$csrf_rieng && !csrf_check(is_string($csrf) ? $csrf : null)) {
    google_fail(MSG_CSRF_ERROR);
}
if (rate_blocked_seconds('google_login', 'ip:' . $ip, 10, 900) > 0) {
    google_fail('Bạn thao tác quá nhiều lần. Vui lòng thử lại sau ít phút.');
}
rate_hit('google_login', 'ip:' . $ip);

$credential = $_POST['credential'] ?? '';
if (!is_string($credential) || strlen($credential) > 4096 || !preg_match('/^[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+$/', $credential)) {
    google_fail('Không xác thực được tài khoản Google. Vui lòng thử lại.');
}

$payload = google_verify_token($credential);
if ($payload === null) {
    google_fail('Không xác thực được tài khoản Google. Vui lòng thử lại.');
}

$email = mb_strtolower((string)$payload['email'], 'UTF-8');
if (mb_strlen($email, 'UTF-8') > 100) {
    google_fail('Email Google quá dài, không thể đăng ký.');
}
// Họ tên từ Google: bỏ ký tự lạ, tối đa 50 ký tự
$gname = trim(preg_replace('/[^\p{L} ]+/u', '', (string)($payload['name'] ?? '')) ?? '');
$gname = mb_substr(preg_replace('/\s+/u', ' ', $gname) ?? '', 0, 50, 'UTF-8');

try {
    $pdo = pdo();
    $st = $pdo->prepare('SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten FROM nguoi_dung WHERE email = ? ORDER BY ma_nguoi_dung ASC LIMIT 1');
    $st->execute([$email]);
    $user = $st->fetch();
    $tai_khoan_moi = false;

    if (!$user) {
        $tai_khoan_moi = true;
        // Tạo tên đăng nhập duy nhất từ phần đầu email
        $base = preg_replace('/[^a-z0-9_]/', '', strtolower(strstr($email, '@', true) ?: 'user'));
        $base = substr($base !== '' ? $base : 'user', 0, 40);
        $username = '';
        for ($i = 0; $i < 5; $i++) {
            $candidate = $base . random_int(100, 99999);
            $chk = $pdo->prepare('SELECT 1 FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1');
            $chk->execute([$candidate]);
            if (!$chk->fetchColumn()) { $username = $candidate; break; }
        }
        if ($username === '') { google_fail(MSG_SYSTEM_ERROR); }
        $fullName = $gname !== '' ? $gname : $username;
        $pdo->prepare('INSERT INTO nguoi_dung (ten_dang_nhap, ho_ten, email, mat_khau) VALUES (?, ?, ?, ?)')
            ->execute([$username, $fullName, $email, hash_password(bin2hex(random_bytes(24)))]);
        $user = ['ma_nguoi_dung' => (int)$pdo->lastInsertId(), 'ten_dang_nhap' => $username, 'ho_ten' => $fullName];
        tang_voucher_chao_mung((int)$user['ma_nguoi_dung']);   // thành viên mới nhận voucher WELCOME
    }

    session_regenerate_id(true); // chống Session Fixation
    $_SESSION['ma_nguoi_dung'] = (int)$user['ma_nguoi_dung'];
    $_SESSION['user'] = $user['ten_dang_nhap'];
    $_SESSION['user_name'] = !empty($user['ho_ten']) ? $user['ho_ten'] : $user['ten_dang_nhap'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['google_login_csrf']);
    if ($google_ajax) {
        json_response(['ok' => true, 'moi' => $tai_khoan_moi]);
    }
    header('Location: index.php');
    exit;
} catch (Throwable $e) {
    error_log('google_login_handler.php: ' . $e->getMessage());
    google_fail(MSG_SYSTEM_ERROR);
}
