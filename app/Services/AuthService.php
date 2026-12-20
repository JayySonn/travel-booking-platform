<?php
/**
 * app/Services/AuthService.php — TẦNG NGHIỆP VỤ — đăng nhập, đăng ký, quên mật khẩu, quà chào mừng.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */




/* ═══════════════════════════════════════════════════════════════
 * GIAI ĐOẠN 5 – TÀI KHOẢN, VOUCHER, MÃ TRA CỨU, YÊU THÍCH / GIỎ TOUR
 * Dùng chung cho trang đăng nhập/đăng ký VÀ modal (AJAX) để hai nơi luôn cùng quy tắc bảo mật.
 * ═══════════════════════════════════════════════════════════════ */

/**
 * Đăng nhập khách hàng. Quy tắc: tối đa 5 lần sai / 15 phút / tài khoản (và 30 lần / IP), thông báo lỗi chung,
 * session_regenerate_id khi thành công. Gọi SAU khi đã kiểm tra CSRF.
 * @return array{ok:bool,error:string,errors:array<string,string>}
 */
function dang_nhap_nguoi_dung(string $login, string $password): array
{
    $MAX = 5; $WINDOW = 15 * 60;
    $ip = client_ip();
    $login = trim($login);
    $key = 'u:' . mb_strtolower($login, 'UTF-8');
    if ($login === '' || mb_strlen($login, 'UTF-8') > 100) {
        return ['ok' => false, 'error' => '', 'errors' => ['username' => 'Vui lòng nhập tên đăng nhập hoặc email (tối đa 100 ký tự).']];
    }
    if ($password === '' || strlen($password) > VRules::PASSWORD_MAX) {
        return ['ok' => false, 'error' => '', 'errors' => ['password' => 'Vui lòng nhập mật khẩu.']];
    }
    $wait = max(rate_blocked_seconds('login_user_fail', $key, $MAX, $WINDOW), rate_blocked_seconds('login_user_fail', 'ip:' . $ip, $MAX * 6, $WINDOW));
    if ($wait > 0) {
        return ['ok' => false, 'error' => 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ' . ceil($wait / 60) . ' phút.', 'errors' => []];
    }
    try {
        $row = nguoi_dung_tim_de_dang_nhap($login);
        if ($row && password_verify($password, $row['mat_khau'])) {
            rate_clear('login_user_fail', $key);
            if (password_needs_rehash($row['mat_khau'], PASSWORD_DEFAULT)) {
                nguoi_dung_doi_mat_khau($row['ma_nguoi_dung'], hash_password($password));
            }
            session_regenerate_id(true);
            $_SESSION['user'] = $row['ten_dang_nhap'];
            $_SESSION['ma_nguoi_dung'] = (int)$row['ma_nguoi_dung'];
            $_SESSION['user_name'] = !empty($row['ho_ten']) ? $row['ho_ten'] : $row['ten_dang_nhap'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            return ['ok' => true, 'error' => '', 'errors' => []];
        }
        rate_hit('login_user_fail', $key);
        rate_hit('login_user_fail', 'ip:' . $ip);
        $left = $MAX - rate_count('login_user_fail', $key, $WINDOW);
        return ['ok' => false, 'errors' => [], 'error' => 'Tên đăng nhập/email hoặc mật khẩu không chính xác.'
            . ($left > 0 ? ' Bạn còn ' . $left . ' lần thử.' : ' Tài khoản tạm khóa 15 phút do nhập sai nhiều lần.')];
    } catch (Throwable $e) {
        error_log('[dang_nhap] ' . $e->getMessage());
        return ['ok' => false, 'error' => MSG_SYSTEM_ERROR, 'errors' => []];
    }
}

/**
 * Đăng ký khách hàng (kiểm tra bằng Validator; PDO; giới hạn 5 lượt / giờ / IP). Gọi SAU khi đã kiểm tra CSRF.
 * Tặng voucher WELCOME cho tài khoản mới. @return array{ok:bool,error:string,errors:array<string,string>,ma_nguoi_dung:int}
 */
function dang_ky_nguoi_dung(array $post): array
{
    $ip = client_ip();
    $fail = fn(array $errors, string $error = '') => ['ok' => false, 'error' => $error, 'errors' => $errors, 'ma_nguoi_dung' => 0];
    if (($wait = rate_blocked_seconds('register', 'ip:' . $ip, 5, 3600)) > 0) {
        return $fail([], 'Bạn đã đăng ký quá nhiều lần. Vui lòng thử lại sau ' . ceil($wait / 60) . ' phút.');
    }
    $v = new Validator($post);
    $v->name('fullname', 'Họ và tên');
    $v->email('email', 'Email');
    $v->phone('phone', 'Số điện thoại', false);
    $username = trim((string)($post['username'] ?? ''));
    if ($username === '') { $v->addError('username', 'Tên đăng nhập không được để trống.'); }
    elseif (mb_strlen($username, 'UTF-8') < 3 || mb_strlen($username, 'UTF-8') > 50) { $v->addError('username', 'Tên đăng nhập phải từ 3 đến 50 ký tự.'); }
    elseif (!preg_match('/^[A-Za-z0-9_]+$/', $username)) { $v->addError('username', 'Tên đăng nhập chỉ gồm chữ cái không dấu, số và dấu gạch dưới.'); }
    $v->password('password', 'password_confirm', 'Mật khẩu');
    $v->choice('gioi_tinh', 'Giới tính', ['nam', 'nu', 'khac'], false);   // không bắt buộc
    if ($v->date('ngay_sinh', 'Ngày sinh', '1900-01-01', true) && (string)$v->value('ngay_sinh') !== '') {
        $ns = Validator::parseDate((string)$v->value('ngay_sinh'));
        $tuoi = $ns ? (int)$ns->diff(new DateTimeImmutable('today'))->y : 0;
        if ($ns && $ns > new DateTimeImmutable('today')) { $v->addError('ngay_sinh', 'Ngày sinh không được ở tương lai.'); }
        elseif ($tuoi < 18) { $v->addError('ngay_sinh', 'Bạn cần đủ 18 tuổi trở lên để tạo tài khoản.'); }
    }
    if (empty($post['agree'])) { $v->addError('agree', 'Vui lòng đồng ý với điều khoản sử dụng.'); }
    if ($v->fails()) { return $fail($v->errors()); }

    try {
        $pdo = pdo();
        foreach (nguoi_dung_tim_trung($pdo, $username, $v->value('email')) as $row) {
            if (strcasecmp($row['ten_dang_nhap'], $username) === 0) { $v->addError('username', 'Tên đăng nhập đã được sử dụng.'); }
            if (strcasecmp((string)$row['email'], $v->value('email')) === 0) { $v->addError('email', 'Email đã được sử dụng cho một tài khoản khác.'); }
        }
        if ($v->fails()) { return $fail($v->errors()); }
        $phone = $v->value('phone') !== '' ? $v->value('phone') : null;
        $uid = nguoi_dung_tao($pdo, [$v->value('fullname'), $v->value('email'), $phone, $username, hash_password($v->value('password')), ($v->value('gioi_tinh') ?: null), ($v->value('ngay_sinh') ?: null)]);
        rate_hit('register', 'ip:' . $ip);
        tang_voucher_chao_mung($uid);
        return ['ok' => true, 'error' => '', 'errors' => [], 'ma_nguoi_dung' => $uid];
    } catch (PDOException $e) {
        error_log('[dang_ky] ' . $e->getMessage());
        return $fail([], $e->getCode() === '23000' ? 'Tên đăng nhập đã được sử dụng.' : MSG_SYSTEM_ERROR);
    }
}

/* ───────── Voucher ───────── */

/** Tặng mã WELCOME (giảm 100.000đ, hạn 30 ngày kể từ lúc nhận, mỗi tài khoản đúng 1 lần). Trả true nếu vừa tặng. */
function tang_voucher_chao_mung(int $ma_nguoi_dung): bool
{
    try {
        $moi = voucher_tang_chao_mung($ma_nguoi_dung);
        if ($moi) { $_SESSION['hien_qua_chao_mung'] = 1; }
        return $moi;
    } catch (Throwable $e) {
        error_log('[voucher_chao_mung] ' . $e->getMessage());
        return false;
    }
}

/**
 * Yêu cầu khôi phục mật khẩu qua email. Dùng chung cho hộp thoại "Quên mật khẩu" (api_site.php) và trang forgot_password.php;
 * nơi gọi tự kiểm tra CSRF.
 *  - Luôn trả kết quả CHUNG (không cho biết email có tồn tại hay không); giới hạn tần suất theo email và IP.
 *  - Token ngẫu nhiên 256-bit; CSDL chỉ lưu bản băm SHA-256; hiệu lực 30 phút, dùng một lần.
 * @return array{ok:bool,error:string,errors:array<string,string>}
 */
function quen_mat_khau_gui_lien_ket(array $post): array
{
    $ip = client_ip();
    $v = new Validator($post);
    $v->email('email', 'Email');
    if ($v->fails()) { return ['ok' => false, 'error' => '', 'errors' => $v->errors()]; }
    $email = $v->value('email');
    $wait = max(
        rate_blocked_seconds('forgot', 'e:' . $email, 3, 900),
        rate_blocked_seconds('forgot', 'ip:' . $ip, 10, 900)
    );
    if ($wait > 0) {
        return ['ok' => false, 'error' => 'Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau ' . ceil($wait / 60) . ' phút.', 'errors' => []];
    }
    rate_hit('forgot', 'e:' . $email);
    rate_hit('forgot', 'ip:' . $ip);
    try {
        $user = nguoi_dung_tim_theo_email($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires = date('Y-m-d H:i:s', time() + 1800);
            // Áp dụng cho mọi tài khoản dùng chung email này (dữ liệu cũ có email trùng)
            nguoi_dung_dat_ma_dat_lai($tokenHash, $expires, $email);

            // Liên kết dùng APP_URL (không viết cứng localhost; đổi sang URL ngrok trong .env khi cần)
            $link = app_url('reset_password.php?token=' . $token);

            // Ghi nhật ký email trước, gửi sau. Nội dung có liên kết bí mật nên KHÔNG lưu vào nhật ký sau khi gửi thật.
            $kq_mail = gui_mail(
                $email,
                'Yêu cầu khôi phục mật khẩu - Miền Tây Travel',
                'Chào <b>' . e($user['ho_ten']) . '</b>,<br><br>Chúng tôi nhận được yêu cầu khôi phục mật khẩu cho tài khoản của bạn.<br>'
                . 'Nhấn vào liên kết dưới đây để đặt lại mật khẩu (hiệu lực 30 phút, dùng một lần):<br><br>'
                . '<a href="' . e($link) . '" style="padding:10px 20px;background:#FF6B00;color:#fff;text-decoration:none;border-radius:8px;">ĐẶT LẠI MẬT KHẨU</a><br><br>'
                . 'Nếu bạn không yêu cầu, vui lòng bỏ qua email này.',
                false
            );
            if (!$kq_mail['ok'] || !$kq_mail['gui_that']) {
                // Chưa gửi thật (chế độ ghi nhật ký/SMTP lỗi): liên kết nằm trong nhật ký email của quản trị. KHÔNG hiển thị cho người dùng.
                error_log('[quen_mat_khau] Email đặt lại mật khẩu cho ' . $email . ' chưa được gửi thật (xem Nhật ký email trong trang quản trị).');
            }
        }
        return ['ok' => true, 'error' => '', 'errors' => []];   // luôn báo giống nhau dù email có tồn tại hay không
    } catch (Throwable $e) {
        error_log('[quen_mat_khau] ' . $e->getMessage());
        return ['ok' => false, 'error' => MSG_SYSTEM_ERROR, 'errors' => []];
    }
}
