<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quên mật khẩu - Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="mtt-xt-trang">
    <main class="mtt-modal mtt-xt-khung">
        <div class="modal-content">
            <div class="mtt-modal-dau">
                <h1>Quên mật khẩu</h1>
                <p>Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu</p>
            </div>
            <div class="modal-body">
                <?php if ($form_error !== ''): ?><div class="mtt-loi-chung" role="alert"><?= e($form_error) ?></div><?php endif; ?>
                <?php if ($done): ?>
                    <div class="mtt-ok-chung" role="status">Nếu email này đã đăng ký, chúng tôi đã gửi liên kết đặt lại mật khẩu (hiệu lực 30 phút). Vui lòng kiểm tra hộp thư, kể cả mục thư rác.</div>
                <?php else: ?>
                <form action="" method="POST" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email đã đăng ký</label>
                        <input type="email" id="email" name="email" class="form-control<?= field_class($errors, 'email') ?>" required maxlength="100" autocomplete="email" value="<?= old('email') ?>">
                        <?= field_error($errors, 'email') ?>
                    </div>
                    <button type="submit" name="btnForgot" class="mtt-nut-chinh">Gửi liên kết đặt lại</button>
                </form>
                <?php endif; ?>
                <p class="text-center mt-3 mb-0 small"><a href="index.php?dang_nhap=1" class="fw-bold">Quay lại đăng nhập</a></p>
            </div>
        </div>
        <a href="index.php" class="mtt-xt-ve-trang-chu"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về trang chủ</a>
    </main>
</body>
</html>
