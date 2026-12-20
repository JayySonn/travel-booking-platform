<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chỉnh sửa đơn hàng - Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/form-validate.css">
    <style>
        body { background-color: #F8FAFC; font-family: 'Inter', sans-serif; }
        .edit-card { 
            border: 1px solid #E2E8F0; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0, 40, 77, 0.08); 
            background: #FFFFFF;
        }
        .form-label { font-weight: 600; color: #334155; }
        .form-control { border-radius: 10px; border: 1.5px solid #CBD5E1; padding: 10px 14px; }
        .form-control:focus { border-color: #0284C7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15); }
    </style>
</head>
<body>
    <?php include VIEW_PATH . '/layouts/navbar.php'; ?>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card edit-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold mb-2">ĐƠN HÀNG #<?php echo (int)$booking_id; ?></span>
                        <h3 class="fw-bold text-dark mb-1">Điều chỉnh thông tin đặt tour</h3>
                        <p class="text-muted small">Tour: <strong class="text-primary"><?php echo e($data['ten_tour']); ?></strong></p>
                    </div>

                    <?php if ($form_error !== ''): ?>
                        <div class="form-alert error" role="alert"><?php echo e($form_error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="edit_booking.php?id=<?php echo (int)$booking_id; ?>" data-validate novalidate>
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <label class="form-label small" for="customer_name">Họ và tên người đặt: <span class="text-danger">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" class="form-control<?php echo field_class($errors, 'customer_name'); ?>" value="<?php echo e($view['customer_name']); ?>" maxlength="50" data-v="name" data-label="Họ tên" required>
                            <?php echo field_error($errors, 'customer_name'); ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small" for="customer_phone">Số điện thoại: <span class="text-danger">*</span></label>
                            <input type="tel" id="customer_phone" name="customer_phone" class="form-control<?php echo field_class($errors, 'customer_phone'); ?>" value="<?php echo e($view['customer_phone']); ?>" maxlength="15" data-v="phone" data-label="Số điện thoại" required>
                            <?php echo field_error($errors, 'customer_phone'); ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small" for="departure_date">Ngày khởi hành dự kiến: <span class="text-danger">*</span></label>
                            <input type="date" id="departure_date" name="departure_date" class="form-control<?php echo field_class($errors, 'departure_date'); ?>" value="<?php echo e($view['departure_date']); ?>" min="<?php echo date('Y-m-d'); ?>" data-v="date:today" data-label="Ngày khởi hành" required>
                            <?php echo field_error($errors, 'departure_date'); ?>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-4">
                                <label class="form-label small" for="adults">Người lớn <span class="text-danger">*</span></label>
                                <input type="number" id="adults" name="adults" class="form-control<?php echo field_class($errors, 'adults'); ?>" value="<?php echo e($view['adults']); ?>" min="1" max="<?php echo $limit; ?>" data-v="int:1:<?php echo $limit; ?>" data-label="Số người lớn" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small" for="children">Trẻ em (<?php echo (int)(cai_dat_lay('tuoi_tre_em_tu') ?? 2); ?>–<?php echo (int)(cai_dat_lay('tuoi_tre_em_den') ?? 11); ?> tuổi)</label>
                                <input type="number" id="children" name="children" class="form-control<?php echo field_class($errors, 'children'); ?>" value="<?php echo e($view['children']); ?>" min="0" max="<?php echo $limit; ?>" data-v="int:0:<?php echo $limit; ?>" data-label="Số trẻ em">
                            </div>
                            <div class="col-4">
                                <label class="form-label small" for="infants">Em bé (&lt;<?php echo (int)(cai_dat_lay('tuoi_tre_em_tu') ?? 2); ?> tuổi)</label>
                                <input type="number" id="infants" name="infants" class="form-control<?php echo field_class($errors, 'infants'); ?>" value="<?php echo e($view['infants']); ?>" min="0" max="<?php echo $limit; ?>" data-v="int:0:<?php echo $limit; ?>" data-label="Số em bé">
                            </div>
                            <div class="col-12">
                                <small class="text-muted fst-italic">Sức chứa tối đa của tour: <?php echo $limit; ?> khách (người lớn + trẻ em; em bé không chiếm chỗ, mỗi em bé cần một người lớn đi cùng).</small>
                                <?php echo field_error($errors, 'adults'); ?><?php echo field_error($errors, 'children'); ?><?php echo field_error($errors, 'infants'); ?>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="btnUpdate" class="btn btn-primary rounded-pill fw-bold py-2" style="background:#00558F; border-color:#00558F;">
                                <i class="bi bi-check-lg me-1"></i> Lưu thay đổi
                            </button>
                            <a href="my_bookings.php" class="btn btn-light rounded-pill py-2 border text-muted">
                                Quay lại danh sách
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include VIEW_PATH . '/layouts/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/form-validate.js"></script>
</body>
</html>
