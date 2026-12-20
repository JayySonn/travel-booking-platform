<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sửa tin tức - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Chỉnh sửa bài viết #<?php echo (int)$id; ?></h2><p>Cập nhật nội dung hiển thị ở trang Tin tức của website.</p></div>
        <div class="adm-head-actions"><a class="adm-btn adm-btn-ghost" href="news.php?id=<?php echo (int)$id; ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Xem trên website</a></div>
    </div>

    <div class="adm-card adm-form-card">
        <?php if (!empty($errors['_form'])): ?><div class="adm-alert-error" role="alert"><?php echo adm_edit_news_e($errors['_form']); ?></div><?php endif; ?>
        <form method="post" action="admin_edit_news.php?id=<?php echo (int)$id; ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo adm_edit_news_e($csrf); ?>">
            <div class="adm-form-grid">
                <div class="col-12">
                    <label class="adm-label required" for="f-title">Tiêu đề bài viết</label>
                    <input type="text" id="f-title" name="title" maxlength="255" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_edit_news_e($row['tieu_de']); ?>">
                    <?php if (isset($errors['title'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['title']); ?></div><?php endif; ?>
                </div>
                <div class="col-6">
                    <label class="adm-label required" for="f-cat">Chuyên mục</label>
                    <select id="f-cat" name="category" class="form-select <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>">
                        <?php foreach ($categories as $c): ?><option value="<?php echo adm_edit_news_e($c); ?>" <?php echo ($row['chuyen_muc'] ?? '') === $c ? 'selected' : ''; ?>><?php echo adm_edit_news_e($c); ?></option><?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['category']); ?></div><?php endif; ?>
                </div>
                <div class="col-6">
                    <label class="adm-label" for="f-img">Link ảnh đại diện (URL)</label>
                    <input type="text" id="f-img" name="image_url" class="form-control <?php echo isset($errors['image_url']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_edit_news_e($row['anh_dai_dien'] ?? ''); ?>" placeholder="https://...">
                    <?php if (isset($errors['image_url'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['image_url']); ?></div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="f-src">Link nguồn bài viết (URL báo ngoài) — bỏ trống nếu tự viết nội dung</label>
                    <input type="text" id="f-src" name="source_url" class="form-control <?php echo isset($errors['source_url']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_edit_news_e($row['duong_dan_nguon'] ?? ''); ?>" placeholder="https://...">
                    <?php if (isset($errors['source_url'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['source_url']); ?></div><?php endif; ?>
                </div>
                <?php if ($has_video_col): ?>
                <div class="col-12">
                    <label class="adm-label" for="f-vid">Link video YouTube (tùy chọn)</label>
                    <input type="text" id="f-vid" name="video_url" class="form-control <?php echo isset($errors['video_url']) ? 'is-invalid' : ''; ?>" placeholder="https://www.youtube.com/watch?v=..." value="<?php echo adm_edit_news_e($row['duong_dan_video'] ?? ''); ?>">
                    <?php if (isset($errors['video_url'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['video_url']); ?></div><?php else: ?><div class="adm-help">Chỉ nhận link YouTube. Video hiển thị ở mục “Video khám phá” và trang chi tiết bài viết.</div><?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="adm-label" for="f-desc">Mô tả ngắn</label>
                    <textarea id="f-desc" name="description" rows="3" maxlength="300" class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>"><?php echo adm_edit_news_e($row['mo_ta'] ?? ''); ?></textarea>
                    <div class="adm-help text-end"><span id="dem-desc"><?php echo mb_strlen((string)($row['mo_ta'] ?? ''), 'UTF-8'); ?></span>/300 ký tự</div>
                    <?php if (isset($errors['description'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['description']); ?></div><?php endif; ?>
                </div>
                <?php if ($has_content_col): ?>
                <div class="col-12">
                    <label class="adm-label" for="f-content">Nội dung bài viết (hiển thị ngay trong website)</label>
                    <textarea id="f-content" name="content" rows="18" class="form-control <?php echo isset($errors['content']) ? 'is-invalid' : ''; ?>"><?php echo adm_edit_news_e($row['noi_dung'] ?? ''); ?></textarea>
                    <?php if (isset($errors['content'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['content']); ?></div><?php endif; ?>
                    <div class="adm-help">Dòng trống = tách đoạn. <code>## Tiêu đề mục</code> · <code>### Tiêu đề nhỏ</code> · <code>- mục danh sách</code> · <code>**chữ đậm**</code> · chèn ảnh (đứng riêng một dòng): <code>![Chú thích ảnh](https://link-anh.jpg)</code>. Mã HTML không được thực thi.</div>
                </div>
                <?php endif; ?>
                <?php if ($has_status_col): ?>
                <div class="col-3">
                    <label class="adm-label" for="f-status">Trạng thái</label>
                    <select id="f-status" name="status" class="form-select <?php echo isset($errors['status']) ? 'is-invalid' : ''; ?>">
                        <option value="1" <?php echo (string)($row['trang_thai'] ?? '1') === '1' ? 'selected' : ''; ?>>Đang hiển thị</option>
                        <option value="0" <?php echo (string)($row['trang_thai'] ?? '1') !== '1' ? 'selected' : ''; ?>>Đang ẩn</option>
                    </select>
                    <?php if (isset($errors['status'])): ?><div class="adm-field-error"><?php echo adm_edit_news_e($errors['status']); ?></div><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="admin_news.php">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu thay đổi</button>
            </div>
        </form>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bộ đếm ký tự mô tả ngắn
(function () {
    var ta = document.getElementById('f-desc'), out = document.getElementById('dem-desc');
    if (!ta || !out) { return; }
    function cap() { out.textContent = Array.from(ta.value).length; }
    ta.addEventListener('input', cap); cap();
})();
</script>
</body>
</html>
