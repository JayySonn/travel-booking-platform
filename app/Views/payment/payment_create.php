
<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Thanh toán - Miền Tây Travel</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
    >

    <style>

        body {
            background-color: #f4f7f9;
            font-family: Arial, sans-serif;
        }

        .payment-card {
            max-width: 650px;
            margin: 50px auto;
            background: #ffffff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .qr-image {
            width: 350px;
            max-width: 100%;
        }

        .amount {
            color: #dc3545;
            font-size: 30px;
            font-weight: bold;
        }

        .giu-cho-box {
            background: #FFF7ED;
            border: 1px solid #FDBA74;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #9A3412;
        }

        .giu-cho-dem strong {
            font-variant-numeric: tabular-nums;
            font-size: 1.25rem;
            color: #EA580C;
        }

        .giu-cho-dem.sap-het strong { color: #DC2626; }

        .bank-info {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
        }

    </style>

</head>

<body>

<div class="container pt-4"><?php if ($loai === 'tour'): ?><?= dat_tour_thanh_buoc(3) ?><?php endif; ?></div>

<div class="payment-card" style="margin-top:10px;" data-khung-giu-cho>

    <h3 class="text-center fw-bold mb-4">
        <i class="bi bi-credit-card text-primary"></i>
        Thanh toán đơn hàng
    </h3>

    <div class="text-center mb-4">

        <div class="text-muted">
            Mã đơn hàng
        </div>

        <div class="fw-bold fs-5">
            <?= htmlspecialchars($order_code) ?>
        </div>

        <div class="amount mt-2">
            <?= number_format($amount, 0, ',', '.') ?>đ
        </div>

    </div>

    <?php if ($giay_giu_cho !== null && $giay_giu_cho > 0): ?>
    <div class="giu-cho-box">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span><i class="bi bi-clock-history me-1"></i><strong>Hạn giữ chỗ:</strong> <?= htmlspecialchars($han_giu_cho_hien) ?></span>
            <span class="giu-cho-dem" data-giu-cho data-loai="<?= htmlspecialchars($loai) ?>" data-id="<?= (int)$booking_id ?>" data-giay="<?= (int)$giay_giu_cho ?>">Còn <strong data-dem><?= sprintf('%s%02d:%02d', $giay_giu_cho >= 3600 ? intdiv($giay_giu_cho, 3600) . ':' : '', intdiv($giay_giu_cho % 3600, 60), $giay_giu_cho % 60) ?></strong></span>
        </div>
        <?php if ($da_bao_luc): ?>
        <div class="small mt-1"><span class="badge text-bg-warning">Chờ xác nhận thanh toán</span> Bạn đã báo chuyển khoản. Chỗ được giữ tối đa đến giờ trên để nhân viên đối chiếu tiền.</div>
        <?php else: ?>
        <div class="small mt-1 text-muted">Chưa xác nhận đã chuyển khoản: chỗ chỉ được giữ 30 phút. Sau khi chuyển, bấm “Tôi đã chuyển khoản” để được giữ tối đa 24 giờ.</div>
        <?php endif; ?>
    </div>
    <?php elseif ($cho_xac_nhan): ?>
    <div class="giu-cho-box"><i class="bi bi-hourglass-split me-1"></i>Đã quá 24 giờ nhân viên chưa xác nhận khoản chuyển khoản của bạn. Chỗ vẫn được giữ thêm một thời gian; cần gấp vui lòng gọi hotline.</div>
    <?php endif; ?>

    <div class="text-center mb-4">

        <img
            src="<?= htmlspecialchars($qr_url) ?>"
            alt="QR thanh toán"
            class="qr-image"
        >

    </div>

    <div class="bank-info">

        <h5 class="fw-bold mb-3">
            Thông tin nhận tiền
        </h5>

        <p class="mb-2">
            <strong>Ngân hàng:</strong>
            <?= htmlspecialchars($account['ten_ngan_hang']) ?>
        </p>

        <p class="mb-2">
            <strong>Số tài khoản:</strong>
            <?= htmlspecialchars($account['so_tai_khoan']) ?>
        </p>

        <p class="mb-2">
            <strong>Chủ tài khoản:</strong>
            <?= htmlspecialchars($account['ten_chu_tai_khoan']) ?>
        </p>

        <p class="mb-0">
            <strong>Nội dung chuyển khoản:</strong>

            <span class="text-primary fw-bold">
                <?= htmlspecialchars($order_code) ?>
            </span>
        </p>

    </div>

    <div class="alert alert-warning mt-4">

        <i class="bi bi-info-circle me-1"></i>

        Vui lòng chuyển đúng số tiền và đúng nội dung chuyển khoản.

    </div>

    <?php if ($ly_do_tu_choi !== null): ?>
    <div class="alert alert-danger mt-3"><strong>Thanh toán không hợp lệ.</strong> <?= htmlspecialchars($ly_do_tu_choi) ?> Vui lòng chuyển khoản lại đúng số tiền, đúng nội dung rồi bấm “Tôi đã chuyển khoản”.</div>
    <?php endif; ?>
    <?php if ($cho_xac_nhan): ?>
    <div class="alert alert-info mt-3">
        Bạn đã báo chuyển khoản lúc <?= htmlspecialchars(date('H:i d/m/Y', strtotime($da_bao_luc))) ?>. Nhân viên sẽ xác nhận khi nhận được tiền.
    </div>
    <a href="<?= htmlspecialchars($sau_khi_bao) ?>" class="btn btn-primary w-100 rounded-pill">Xem đơn đã đặt</a>
    <?php else: ?>
    <p class="small text-muted mt-3">Đơn chuyển sang chờ xác nhận sau khi nhân viên xác nhận đã nhận tiền.</p>
    <form method="post" action="" class="js-hanh-dong-tt">
        <?= csrf_field() ?>
        <input type="text" name="chung_minh" maxlength="100" class="form-control mb-2" placeholder="Mã giao dịch ngân hàng / ghi chú chứng minh (không bắt buộc)" autocomplete="off">
        <button type="submit" name="da_chuyen_khoan" value="1" class="btn btn-primary w-100 rounded-pill">Tôi đã chuyển khoản</button>
    </form>
    <?php endif; ?>
    <?php if ($cho_xac_nhan): ?>
    <a href="my_bookings.php" class="btn btn-outline-secondary w-100 rounded-pill mt-2">Xem đơn của tôi</a>
    <?php
    // Đã báo chuyển khoản nhưng không muốn đặt nữa: vẫn hủy được. Đơn hủy ngay, chỗ trả lại; khoản đã báo được giữ lại để nhân viên đối chiếu
    // và hoàn tiền nếu đã nhận được (xử lý tại my_bookings.php, cùng quy tắc với trang "Đơn của tôi").
    $hoi_huy_ck = 'Bạn đã báo chuyển khoản cho đơn #' . (int)$booking_id . '. Vẫn hủy đơn này? Chỗ sẽ được trả lại ngay. Nếu bạn ĐÃ chuyển tiền, nhân viên sẽ đối chiếu và hoàn lại cho bạn; nếu CHƯA chuyển thì vui lòng đừng chuyển nữa.'; ?>
    <form method="post" action="my_bookings.php" class="js-hanh-dong-tt" onsubmit="return confirm(<?= htmlspecialchars(json_encode($hoi_huy_ck, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>);">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int)$booking_id ?>">
        <?php if ($loai !== 'tour'): ?><input type="hidden" name="loai" value="<?= htmlspecialchars($loai) ?>"><?php endif; ?>
        <button type="submit" name="<?= $loai === 'tour' ? 'cancel_booking' : 'cancel_dich_vu' ?>" value="1" class="btn btn-outline-danger w-100 rounded-pill mt-2">Không đặt nữa, hủy đơn</button>
    </form>
    <?php else: ?>
    <form method="post" action="" class="js-hanh-dong-tt" onsubmit="return confirm('Hủy thanh toán? Chỗ đã giữ sẽ được trả lại.');">
        <?= csrf_field() ?>
        <button type="submit" name="huy_thanh_toan" value="1" class="btn btn-outline-secondary w-100 rounded-pill mt-2">Hủy thanh toán</button>
    </form>
    <?php endif; ?>

</div>

<script src="assets/js/giu-cho.js" defer></script>
</body>
</html>