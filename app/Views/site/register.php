<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký - Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/form-validate.css">
    <style>
        body { background-color: #f4f7f6; display: flex; align-items: center; justify-content: center; min-height: 100vh; font-family: 'Lexend', sans-serif; padding: 20px; }
        .register-card { background: #fff; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); width: 100%; max-width: 450px; }
        .text-primary-custom { color: #0d6efd !important; }
        .btn-primary-custom { background-color: #0d6efd; border: none; font-weight: bold; padding: 10px; }
        .btn-primary-custom:hover { background-color: #0b5ed7; }
        .form-control { background-color: #F8FAFC; border: 1px solid transparent; border-radius: 50rem !important; padding: 0.75rem 1.25rem; }
        .form-control:focus { box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25); background-color: #fff; }
        .field-hint { font-size: 0.75rem; color: #6c757d; margin-top: 4px; padding-left: 1.1rem; }
        .field-error { padding-left: 1.1rem; }
    </style>
</head>
<body>

<div class="register-card">
    <h3 class="text-center fw-bold text-primary-custom mb-4 text-uppercase">ĐĂNG KÝ</h3>

    <?php if ($form_error !== ''): ?>
        <div class="form-alert error" role="alert"><?= e($form_error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="form-alert success" role="status"><?= e($success) ?></div>
        <script>setTimeout(function () { window.location.href = 'index.php'; }, 1500);</script>
    <?php endif; ?>

    <form method="POST" action="" id="registerForm" data-validate novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label small fw-bold" for="fullname">Họ và tên <span class="text-danger">*</span></label>
            <input type="text" id="fullname" name="fullname" class="form-control<?= field_class($errors, 'fullname') ?>" required
                   data-v="name" data-label="Họ và tên" value="<?= old('fullname') ?>" maxlength="60" autocomplete="name">
            <?= field_error($errors, 'fullname') ?>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-bold" for="email">Email <span class="text-danger">*</span></label>
            <input type="email" id="email" name="email" class="form-control<?= field_class($errors, 'email') ?>" required
                   data-v="email" data-label="Email" value="<?= old('email') ?>" maxlength="100" autocomplete="email">
            <?= field_error($errors, 'email') ?>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-bold" for="phone">Số điện thoại</label>
            <input type="tel" id="phone" name="phone" class="form-control<?= field_class($errors, 'phone') ?>"
                   data-v="phone" data-label="Số điện thoại" value="<?= old('phone') ?>" maxlength="16" autocomplete="tel" placeholder="Không bắt buộc">
            <?= field_error($errors, 'phone') ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="form-label small fw-bold" for="gioi_tinh">Giới tính</label>
                <select id="gioi_tinh" name="gioi_tinh" class="form-select rounded-pill<?= field_class($errors, 'gioi_tinh') ?>">
                    <option value="">-- Chọn --</option>
                    <?php foreach (['nam' => 'Nam', 'nu' => 'Nữ', 'khac' => 'Khác'] as $gt => $nhan): ?>
                        <option value="<?= $gt ?>"<?= (($_POST['gioi_tinh'] ?? '') === $gt) ? ' selected' : '' ?>><?= $nhan ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'gioi_tinh') ?>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold" for="ngay_sinh">Ngày sinh</label>
                <input type="date" id="ngay_sinh" name="ngay_sinh" class="form-control<?= field_class($errors, 'ngay_sinh') ?>"
                       min="1900-01-01" max="<?= e(date('Y-m-d')) ?>" value="<?= old('ngay_sinh') ?>" autocomplete="bday" required data-label="Ngày sinh">
                <?= field_error($errors, 'ngay_sinh') ?>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-bold" for="username">Tên đăng nhập <span class="text-danger">*</span></label>
            <input type="text" id="username" name="username" class="form-control<?= field_class($errors, 'username') ?>" required
                   data-v="text:3:50" data-label="Tên đăng nhập" value="<?= old('username') ?>" maxlength="50" autocomplete="username"
                   pattern="[A-Za-z0-9_]+" title="Chỉ gồm chữ cái không dấu, số và dấu gạch dưới">
            <div class="field-hint">3–50 ký tự: chữ không dấu, số, dấu _</div>
            <?= field_error($errors, 'username') ?>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-bold" for="password">Mật khẩu <span class="text-danger">*</span></label>
            <input type="password" id="password" name="password" class="form-control<?= field_class($errors, 'password') ?>" required
                   data-v="password" data-label="Mật khẩu" data-strength data-toggle-pw maxlength="72" autocomplete="new-password">
            <div class="field-hint">Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và số</div>
            <?= field_error($errors, 'password') ?>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-bold" for="password_confirm">Nhập lại mật khẩu <span class="text-danger">*</span></label>
            <input type="password" id="password_confirm" name="password_confirm" class="form-control<?= field_class($errors, 'password_confirm') ?>" required
                   data-v="confirm:#password" data-label="Nhập lại mật khẩu" data-toggle-pw maxlength="72" autocomplete="new-password">
            <?= field_error($errors, 'password_confirm') ?>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="agree" name="agree" value="1" required <?= !empty($_POST['agree']) ? 'checked' : '' ?>>
            <label class="form-check-label small" for="agree">Tôi đồng ý với <a href="policy.php?tab=terms" target="_blank" rel="noopener">điều khoản sử dụng</a> và <a href="policy.php?tab=privacy" target="_blank" rel="noopener">chính sách bảo mật</a></label>
            <?= field_error($errors, 'agree') ?>
        </div>

        <button type="submit" class="btn btn-primary-custom w-100 rounded-pill mb-3 text-white">ĐĂNG KÝ</button>

        <div class="text-center small">
            Đã có tài khoản? <a href="index.php?dang_nhap=1" class="text-primary-custom text-decoration-none fw-bold">Đăng nhập ngay</a>
        </div>
    </form>
</div>

<script src="assets/js/form-validate.js"></script>
</body>
</html>
