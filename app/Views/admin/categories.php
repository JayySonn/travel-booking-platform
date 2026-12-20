<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh mục tour - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .cat-desc { max-width: 420px; }
    </style>
</head>
<body>
<?php $adm_title = 'Danh mục tour'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Danh mục du lịch</h2>
            <p>Phân loại tour theo loại hình. Chỉ xóa được danh mục chưa có tour nào.</p>
        </div>
        <div class="adm-head-actions">
            <button type="button" class="adm-btn adm-btn-add" id="btnAddCat"><i class="bi bi-plus-lg"></i> Thêm danh mục</button>
        </div>
    </div>

    <?php if ($db_error): ?>
        <div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Không tải được danh sách danh mục. Vui lòng thử lại sau.</div>
    <?php endif; ?>

    <div class="adm-card p-0">
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên danh mục</th>
                        <th>Mô tả</th>
                        <th class="col-num">Số tour</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$cats): ?>
                    <tr><td colspan="5"><div class="adm-empty"><i class="bi bi-tags"></i><strong>Chưa có danh mục nào</strong>Bấm "Thêm danh mục" để tạo danh mục đầu tiên.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($cats as $c):
                    $cid = (int)$c['ma_danh_muc'];
                    $n = (int)$c['TourCount'];
                ?>
                    <tr>
                        <td class="text-muted">#<?php echo $cid; ?></td>
                        <td><span class="adm-cell-title"><?php echo htmlspecialchars($c['ten_danh_muc']); ?></span></td>
                        <td class="cat-desc"><?php if (trim((string)$c['mo_ta']) !== ''): ?><span class="adm-clamp"><?php echo htmlspecialchars($c['mo_ta']); ?></span><?php else: ?><span class="adm-cell-sub">—</span><?php endif; ?></td>
                        <td class="col-num"><?php echo $n > 0 ? adm_badge('primary', $n . ' tour', 'bi-geo-alt') : adm_badge('muted', '0 tour'); ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <a class="adm-icon-btn view" href="admin_list_tours.php?category=<?php echo $cid; ?>" title="Xem các tour thuộc danh mục" aria-label="Xem tour của danh mục"><i class="bi bi-eye"></i></a>
                                <button type="button" class="adm-icon-btn edit js-edit-cat" title="Sửa" aria-label="Sửa danh mục"
                                        data-id="<?php echo $cid; ?>"
                                        data-name="<?php echo htmlspecialchars($c['ten_danh_muc']); ?>"
                                        data-desc="<?php echo htmlspecialchars((string)$c['mo_ta']); ?>"><i class="bi bi-pencil-square"></i></button>
                                <form method="post" action="admin_categories.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $cid; ?>">
                                    <button type="submit" class="adm-icon-btn delete" title="<?php echo $n > 0 ? 'Đang có ' . $n . ' tour, chưa thể xóa' : 'Xóa'; ?>" aria-label="Xóa danh mục" data-adm-confirm="Bạn có chắc chắn muốn xóa danh mục" data-adm-name="<?php echo htmlspecialchars($c['ten_danh_muc']); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot"><span>Tổng <?php echo count($cats); ?> danh mục</span></div>
    </div>
</main>

<!-- Hộp thêm / sửa danh mục -->
<div class="modal fade" id="catModal" tabindex="-1" aria-labelledby="catModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;">
            <form method="post" action="admin_categories.php" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="catModalTitle">Thêm danh mục</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <?php if (isset($errors['_form'])): ?><div class="adm-alert-error"><?php echo htmlspecialchars($errors['_form']); ?></div><?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="action" id="catAction" value="create">
                    <input type="hidden" name="id" id="catId" value="0">
                    <div class="mb-3">
                        <label class="adm-label required" for="catName">Tên danh mục</label>
                        <input type="text" class="form-control<?php echo isset($errors['name']) ? ' is-invalid' : ''; ?>" id="catName" name="cat_name" maxlength="100" value="<?php echo htmlspecialchars($form['name']); ?>" placeholder="Ví dụ: Du lịch hành hương">
                        <?php if (isset($errors['name'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['name']); ?></div><?php endif; ?>
                    </div>
                    <div class="mb-1">
                        <label class="adm-label" for="catDesc">Mô tả</label>
                        <textarea class="form-control<?php echo isset($errors['desc']) ? ' is-invalid' : ''; ?>" id="catDesc" name="cat_desc" rows="3" maxlength="1000" placeholder="Mô tả ngắn (không bắt buộc)"><?php echo htmlspecialchars($form['desc']); ?></textarea>
                        <?php if (isset($errors['desc'])): ?><div class="adm-field-error"><?php echo htmlspecialchars($errors['desc']); ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var modalEl = document.getElementById('catModal');
    var modal = new bootstrap.Modal(modalEl);
    var title = document.getElementById('catModalTitle');
    var action = document.getElementById('catAction');
    var idEl = document.getElementById('catId');
    var nameEl = document.getElementById('catName');
    var descEl = document.getElementById('catDesc');

    function clearErrors() {
        modalEl.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); });
        modalEl.querySelectorAll('.adm-field-error, .adm-alert-error').forEach(function (e) { e.remove(); });
    }
    function openAdd() {
        clearErrors();
        title.textContent = 'Thêm danh mục'; action.value = 'create'; idEl.value = '0';
        nameEl.value = ''; descEl.value = ''; modal.show();
    }
    function openEdit(btn) {
        clearErrors();
        title.textContent = 'Sửa danh mục'; action.value = 'update'; idEl.value = btn.getAttribute('data-id');
        nameEl.value = btn.getAttribute('data-name') || ''; descEl.value = btn.getAttribute('data-desc') || ''; modal.show();
    }
    document.getElementById('btnAddCat').addEventListener('click', openAdd);
    document.querySelectorAll('.js-edit-cat').forEach(function (b) { b.addEventListener('click', function () { openEdit(b); }); });
    modalEl.addEventListener('shown.bs.modal', function () { nameEl.focus(); });

    var st = <?php echo json_encode($modal_state); ?>;
    if (st.open) {
        title.textContent = st.mode === 'update' ? 'Sửa danh mục' : 'Thêm danh mục';
        action.value = st.mode; idEl.value = st.id;
        modal.show();
    }
})();
</script>
</body>
</html>
