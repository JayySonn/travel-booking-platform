<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thư viện ảnh - <?php echo htmlspecialchars($tour['ten_tour']); ?> - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .img-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
        .img-grid .adm-card { margin: 0; padding: 0; overflow: hidden; display: flex; flex-direction: column; }
        .img-grid .img-box { display: block; width: 100%; padding: 0; border: 0; background: #E2E8F0; cursor: zoom-in; }
        .img-grid .img-box img { display: block; width: 100%; height: 160px; object-fit: cover; }
        .img-grid .img-meta { padding: .7rem .8rem; display: flex; align-items: center; gap: .6rem; justify-content: space-between; }
        .img-grid .img-url { min-width: 0; font-size: .78rem; color: var(--adm-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .img-grid .img-no { font-weight: 700; font-size: .8rem; color: #0F172A; }
    </style>
</head>
<body>
<?php
$adm_title = 'Thư viện ảnh tour';
$adm_crumbs = ['Ảnh phụ' => null];
include VIEW_PATH . '/layouts/navbar_admin.php';
?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2><?php echo htmlspecialchars($tour['ten_tour']); ?></h2>
            <p>Quản lý ảnh phụ của tour #<?php echo $tour_id; ?> · hiện có <?php echo count($images); ?> ảnh</p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="admin_list_tours.php"><i class="bi bi-arrow-left"></i> Về danh sách tour</a>
            <a class="adm-btn adm-btn-add" href="#image_url" id="btnFocusAdd"><i class="bi bi-plus-lg"></i> Thêm ảnh</a>
        </div>
    </div>

    <div class="adm-card">
        <h3 class="adm-card-title">Thêm ảnh phụ mới</h3>
        <form method="post" action="<?php echo htmlspecialchars($self); ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="action" value="add">
            <label class="adm-label required" for="image_url">Đường dẫn ảnh (URL)</label>
            <div class="d-flex flex-wrap gap-2">
                <input type="text" class="form-control flex-grow-1<?php echo $add_error !== '' ? ' is-invalid' : ''; ?>" style="min-width:240px;flex-basis:360px;" id="image_url" name="image_url" maxlength="500" value="<?php echo htmlspecialchars($add_value); ?>" placeholder="https://... hoặc image/tour/ten-anh.jpg">
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu ảnh</button>
            </div>
            <?php if ($add_error !== ''): ?><div class="adm-field-error"><?php echo htmlspecialchars($add_error); ?></div><?php endif; ?>
            <div class="adm-help">Dán link http:// hoặc https:// (khi lưu, hệ thống tự tải ảnh về thư mục image/ của website), hoặc nhập đường dẫn ảnh đã có sẵn trong image/. Nhấn vào ảnh bên dưới để xem lớn.</div>
        </form>
    </div>

    <?php if (!$images): ?>
        <div class="adm-card">
            <div class="adm-empty">
                <i class="bi bi-images"></i>
                <strong>Tour này chưa có ảnh phụ</strong>
                Hãy dán đường dẫn ảnh vào khung phía trên để thêm.
            </div>
        </div>
    <?php else: ?>
        <div class="img-grid">
            <?php foreach ($images as $i => $img): ?>
                <div class="adm-card">
                    <button type="button" class="img-box" data-src="<?php echo htmlspecialchars($img['duong_dan_anh']); ?>" title="Nhấn để xem lớn" aria-label="Xem ảnh <?php echo $i + 1; ?> kích thước lớn">
                        <img loading="lazy" alt="Ảnh phụ <?php echo $i + 1; ?>" src="<?php echo htmlspecialchars($img['duong_dan_anh']); ?>" onerror="this.onerror=null;this.src='image/khong-co-anh.svg'">
                    </button>
                    <div class="img-meta">
                        <div style="min-width:0">
                            <div class="img-no">Ảnh #<?php echo $i + 1; ?></div>
                            <div class="img-url" title="<?php echo htmlspecialchars($img['duong_dan_anh']); ?>"><?php echo htmlspecialchars($img['duong_dan_anh']); ?></div>
                        </div>
                        <div class="adm-actions">
                            <button type="button" class="adm-icon-btn view js-view-img" data-src="<?php echo htmlspecialchars($img['duong_dan_anh']); ?>" title="Xem ảnh lớn" aria-label="Xem ảnh lớn"><i class="bi bi-eye"></i></button>
                            <form method="post" action="<?php echo htmlspecialchars($self); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$img['ma_anh_tour']; ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa ảnh" aria-label="Xóa ảnh" data-adm-confirm="Bạn có chắc chắn muốn xóa" data-adm-name="Ảnh #<?php echo $i + 1; ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<div class="modal fade" id="imageLightbox" tabindex="-1" aria-label="Xem ảnh lớn" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-header border-0 pb-0 justify-content-end">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body text-center p-0 mt-2">
                <img id="lightboxImg" src="" alt="Ảnh phụ kích thước lớn" class="img-fluid rounded" style="max-height:85vh;object-fit:contain;">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var modalEl = document.getElementById('imageLightbox');
    var modal = new bootstrap.Modal(modalEl);
    document.addEventListener('click', function (e) {
        var t = e.target.closest('.img-box, .js-view-img');
        if (!t) { return; }
        document.getElementById('lightboxImg').src = t.getAttribute('data-src');
        modal.show();
    });
    var btn = document.getElementById('btnFocusAdd');
    if (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var input = document.getElementById('image_url');
            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
            input.focus({ preventScroll: true });
        });
    }
})();
</script>
</body>
</html>
