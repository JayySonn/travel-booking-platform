<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả thanh toán - Miền Tây Travel</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

<div class="container py-5">
    <?php if (($kq['loai'] ?? 'tour') === 'tour'): ?><?= dat_tour_thanh_buoc($is_success ? 4 : 3) ?><?php endif; ?>
    <div class="card border-0 shadow-sm rounded-4 mx-auto p-4" style="max-width:650px;">

        <?php if ($is_success): ?>
            <div class="text-center">
                <div class="display-3 text-success mb-3">✓</div>
                <h2 class="fw-bold text-success">Thanh toán thành công</h2>
                <p class="text-muted">Đơn hàng của bạn đã được VNPAY xác nhận.</p>
            </div>
        <?php elseif ($loi_he_thong): ?>
            <div class="text-center">
                <div class="display-3 text-warning mb-3">!</div>
                <h2 class="fw-bold text-warning">Chưa ghi nhận được kết quả</h2>
                <p class="text-muted">Hệ thống đang bận. Vui lòng mở Giỏ hàng để kiểm tra trạng thái thanh toán của đơn trước khi thanh toán lại.</p>
            </div>
        <?php elseif (!$signature_valid): ?>
            <div class="text-center">
                <div class="display-3 text-danger mb-3">!</div>
                <h2 class="fw-bold text-danger">Dữ liệu thanh toán không hợp lệ</h2>
                <p class="text-muted">Không thể xác thực chữ ký hoặc số tiền giao dịch.</p>
            </div>
        <?php elseif ($da_xoa_don_tam): ?>
            <div class="text-center">
                <div class="display-3 text-secondary mb-3">✕</div>
                <h2 class="fw-bold">Bạn đã hủy thanh toán</h2>
                <p class="text-muted">Yêu cầu giữ chỗ đã được hủy và chỗ đã được trả lại. Bạn có thể đặt lại bất cứ lúc nào.</p>
            </div>
        <?php else: ?>
            <div class="text-center">
                <div class="display-3 text-warning mb-3">!</div>
                <h2 class="fw-bold text-warning">Thanh toán chưa thành công</h2>
                <p class="text-muted">VNPAY trả về mã giao dịch: <?= htmlspecialchars($code) ?></p>
            </div>
        <?php endif; ?>

        <hr>

        <div class="small">
            <p><strong>Mã giao dịch:</strong> <?= htmlspecialchars($txn_ref ?: 'Không có') ?></p>
            <p><strong>Số tiền:</strong> <?= number_format(max(0, $vnp_amount), 0, ',', '.') ?>đ</p>
            <p><strong>Mã giao dịch VNPAY:</strong> <?= htmlspecialchars($vnp_transaction_no ?: 'Không có') ?></p>
            <p><strong>Ngân hàng:</strong> <?= htmlspecialchars($vnp_bank_code ?: 'Không có') ?></p>
        </div>

        <div class="d-grid gap-2 mt-4">
            <?php if ($signature_valid && $payment && !$is_success && !$da_xoa_don_tam): ?>
                <a href="vnpay_create.php?booking_id=<?= (int)$payment['ma_don'] ?>&amp;loai=<?= htmlspecialchars($payment['loai']) ?>" class="btn btn-danger rounded-pill">Thanh toán lại</a>
            <?php endif; ?>
            <?php if ($la_don_tam && !$da_xoa_don_tam && !$is_success): ?>
                <form method="post" action="" class="d-grid">
                    <?= csrf_field() ?>
                    <button type="submit" name="khong_thanh_toan_nua" value="1" class="btn btn-outline-secondary rounded-pill">Không thanh toán nữa</button>
                </form>
            <?php elseif (!$da_xoa_don_tam): ?>
                <a href="my_bookings.php" class="btn btn-primary rounded-pill">
                    Xem đơn hàng của tôi
                </a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-outline-secondary rounded-pill">
                Về trang chủ
            </a>
        </div>

    </div>
</div>

</body>
</html>
