<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa tour: <?php echo htmlspecialchars((string)$tour['ten_tour']); ?> - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/form-validate.css">
</head>
<body>
<?php $adm_title = 'Chỉnh sửa tour'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Tour #<?php echo $id; ?></h2>
            <p>Đang sửa: <strong><?php echo htmlspecialchars((string)$tour['ten_tour']); ?></strong></p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="admin_tour_images.php?tour_id=<?php echo $id; ?>"><i class="bi bi-images"></i> Ảnh phụ</a>
            <a class="adm-btn adm-btn-ghost" href="detail.php?id=<?php echo $id; ?>" target="_blank" rel="noopener"><i class="bi bi-eye"></i> Xem trên website</a>
            <a class="adm-btn adm-btn-ghost" href="admin_list_tours.php"><i class="bi bi-arrow-left"></i> Về danh sách tour</a>
        </div>
    </div>

    <div class="adm-card adm-form-card">
        <?php if (isset($errors['_form'])): ?><div class="adm-alert-error"><?php echo htmlspecialchars($errors['_form']); ?></div><?php endif; ?>
        <?php if ($errors && !isset($errors['_form'])): ?><div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Vui lòng kiểm tra lại các ô được đánh dấu đỏ.</div><?php endif; ?>
        <form method="post" action="admin_edit_tour.php?id=<?php echo $id; ?>" data-validate novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="adm-form-grid">
                <div class="col-12">
                    <label class="adm-label required" for="tour_name">Tên tour</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'tour_name'); ?>" id="tour_name" name="tour_name" maxlength="250" data-v="text:5:250" data-label="Tên tour" required value="<?php echo htmlspecialchars($f['tour_name']); ?>">
                    <?php echo adm_err($errors, 'tour_name'); ?>
                </div>

                <div class="col-6">
                    <label class="adm-label required" for="category_id">Danh mục loại hình</label>
                    <select class="form-select<?php echo adm_inv($errors, 'category_id'); ?>" id="category_id" name="category_id" data-label="Danh mục" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?php echo (int)$c['ma_danh_muc']; ?>" <?php echo (int)$f['category_id'] === (int)$c['ma_danh_muc'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['ten_danh_muc']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php echo adm_err($errors, 'category_id'); ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="tour-price-input">Giá tour (VNĐ)</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'price'); ?>" id="tour-price-input" name="price" data-v="money:1:100000000" data-label="Giá tour" required inputmode="numeric" autocomplete="off" value="<?php echo htmlspecialchars($f['price']); ?>" placeholder="3.500.000">
                    <?php echo adm_err($errors, 'price'); ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="max_people">Số khách tối đa</label>
                    <input type="number" class="form-control<?php echo adm_inv($errors, 'max_people'); ?>" id="max_people" name="max_people" data-v="int:1:1000" data-label="Số khách tối đa" required min="1" max="1000" value="<?php echo htmlspecialchars($f['max_people']); ?>">
                    <?php echo adm_err($errors, 'max_people'); ?>
                </div>

                <div class="col-3">
                    <label class="adm-label" for="duration">Thời lượng</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'duration'); ?>" id="duration" name="duration" maxlength="50" value="<?php echo htmlspecialchars($f['duration']); ?>" placeholder="3 ngày 2 đêm">
                    <?php echo adm_err($errors, 'duration'); ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="region">Vùng miền</label>
                    <select class="form-select<?php echo adm_inv($errors, 'region'); ?>" id="region" name="region" data-label="Vùng miền" required>
                        <option value="">-- Chọn vùng miền --</option>
                        <option value="Bắc" <?php echo $f['region'] === 'Bắc' ? 'selected' : ''; ?>>Miền Bắc</option>
                        <option value="Trung" <?php echo $f['region'] === 'Trung' ? 'selected' : ''; ?>>Miền Trung</option>
                        <option value="Nam" <?php echo $f['region'] === 'Nam' ? 'selected' : ''; ?>>Miền Nam</option>
                    </select>
                    <?php echo adm_err($errors, 'region'); ?>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="departure_schedule">Ngày khởi hành</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'departure_schedule'); ?>" id="departure_schedule" name="departure_schedule" maxlength="10" value="<?php echo htmlspecialchars($f['departure_schedule']); ?>" placeholder="dd/mm/yyyy">
                    <?php echo adm_err($errors, 'departure_schedule'); ?>
                    <?php $edit_tid = (int)($_GET['id'] ?? $_POST['id'] ?? 0); ?>
                    <div class="adm-help">dd/mm/yyyy. Chỉ dùng khi tour chưa có lịch chính thức.<?php if ($edit_tid > 0): ?> <a href="admin_lich_khoi_hanh.php?tour=<?php echo $edit_tid; ?>">Quản lý nhiều chuyến</a>.<?php endif; ?></div>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="departure_location">Nơi xuất phát</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'departure_location'); ?>" id="departure_location" name="departure_location" maxlength="255" value="<?php echo htmlspecialchars($f['departure_location']); ?>" placeholder="TP.HCM">
                    <?php echo adm_err($errors, 'departure_location'); ?>
                </div>

                <div class="col-6">
                    <label class="adm-label" for="destination">Điểm đến</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'destination'); ?>" id="destination" name="destination" maxlength="100" value="<?php echo htmlspecialchars($f['destination']); ?>" placeholder="Ví dụ: Phú Quốc">
                    <?php echo adm_err($errors, 'destination'); ?>
                    <div class="adm-help">Dùng cho bộ lọc điểm đến trên trang chủ.</div>
                </div>
                <div class="col-6">
                    <label class="adm-label" for="image_url">Đường dẫn ảnh đại diện (URL)</label>
                    <input type="text" class="form-control<?php echo adm_inv($errors, 'image_url'); ?>" id="image_url" name="image_url" data-v="anh" data-label="Link ảnh" maxlength="500" value="<?php echo htmlspecialchars($f['image_url']); ?>" placeholder="https://... hoặc image/tour/ten-anh.jpg">
                    <?php echo adm_err($errors, 'image_url'); ?>
                    <div class="adm-help">Dán link ảnh: khi lưu, hệ thống tự tải ảnh về thư mục image/ của website (không lo link bị mất).</div>
                </div>

                <?php echo tour_form_mo_rong_html(pdo(), $f, $errors); ?>
                <div class="col-12">
                    <label class="adm-label" for="description">Lịch trình &amp; mô tả chi tiết</label>
                    <textarea class="form-control" id="description" name="description" rows="7"><?php echo htmlspecialchars($f['description']); ?></textarea>
                </div>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="admin_list_tours.php">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu thay đổi</button>
            </div>
        </form>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/form-validate.js?v=<?php echo (int)@filemtime(BASE_PATH . '/assets/js/form-validate.js'); ?>"></script>
<script>
// Tự động thêm dấu chấm phân cách hàng nghìn cho ô giá
(function () {
    var el = document.getElementById('tour-price-input');
    if (!el) { return; }
    function fmt(v) { var d = v.replace(/\D/g, ''); return d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : ''; }
    el.addEventListener('input', function () {
        var digitsBefore = this.value.slice(0, this.selectionStart || 0).replace(/\D/g, '').length;
        var out = fmt(this.value); this.value = out;
        var pos = 0, n = 0;
        while (pos < out.length && n < digitsBefore) { if (/\d/.test(out[pos])) { n++; } pos++; }
        this.setSelectionRange(pos, pos);
    });
    if (el.value) { el.value = fmt(el.value); }
})();
</script>
</body>
</html>
