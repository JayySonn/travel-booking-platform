<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Đặt lại mật khẩu - Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="mtt-xt-trang">
    <main class="mtt-modal mtt-xt-khung">
        <div class="modal-content">
            <div class="mtt-modal-dau">
                <h1>Tạo mật khẩu mới</h1>
                <p>Chọn mật khẩu mạnh mà bạn chưa dùng ở nơi khác</p>
            </div>
            <div class="modal-body">
                <?php if ($form_error !== ''): ?><div class="mtt-loi-chung" role="alert"><?= e($form_error) ?></div><?php endif; ?>

                <?php if ($done): ?>
                    <div class="mtt-ok-chung" role="status">Đổi mật khẩu thành công! Đang mở hộp thoại đăng nhập...</div>
                    <script>setTimeout(function () { window.location.href = 'index.php?dang_nhap=1'; }, 2500);</script>
                    <a href="index.php?dang_nhap=1" class="mtt-nut-chinh d-flex align-items-center justify-content-center text-decoration-none">Đăng nhập ngay</a>
                <?php elseif (!$valid_token && $form_error === ''): ?>
                    <div class="mtt-loi-chung" role="alert">Liên kết không hợp lệ hoặc đã quá hạn 30 phút.</div>
                    <a href="forgot_password.php" class="mtt-nut-chinh d-flex align-items-center justify-content-center text-decoration-none">Gửi lại yêu cầu</a>
                <?php endif; ?>

                <?php if ($valid_token): ?>
                <form action="reset_password.php?token=<?= e($token) ?>" method="POST" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="new_password">Mật khẩu mới</label>
                        <div class="mtt-mat-khau">
                            <input type="password" id="new_password" name="new_password" class="form-control<?= field_class($errors, 'new_password') ?>" required maxlength="<?= (int)VRules::PASSWORD_MAX ?>" autocomplete="new-password">
                            <button type="button" data-hien-mat-khau="new_password" aria-label="Hiện hoặc ẩn mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        <?= field_error($errors, 'new_password') ?>
                        <div class="form-text">Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và số.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm_password">Nhập lại mật khẩu mới</label>
                        <div class="mtt-mat-khau">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control<?= field_class($errors, 'confirm_password') ?>" required maxlength="<?= (int)VRules::PASSWORD_MAX ?>" autocomplete="new-password">
                            <button type="button" data-hien-mat-khau="confirm_password" aria-label="Hiện hoặc ẩn mật khẩu nhập lại" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        <?= field_error($errors, 'confirm_password') ?>
                    </div>
                    <button type="submit" name="btnReset" class="mtt-nut-chinh">Xác nhận đổi mật khẩu</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <a href="index.php" class="mtt-xt-ve-trang-chu"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về trang chủ</a>
    </main>
    <script>
    // Nút mắt hiện/ẩn mật khẩu (trang này không nạp site.js)
    document.querySelectorAll('[data-hien-mat-khau]').forEach(function (b) {
        b.addEventListener('click', function () {
            var inp = document.getElementById(b.getAttribute('data-hien-mat-khau'));
            if (!inp) { return; }
            var an = inp.type === 'password';
            inp.type = an ? 'text' : 'password';
            b.setAttribute('aria-pressed', an ? 'true' : 'false');
            var i = b.querySelector('i');
            if (i) { i.className = an ? 'bi bi-eye-slash' : 'bi bi-eye'; }
        });
    });
    </script>
</body>
</html>
