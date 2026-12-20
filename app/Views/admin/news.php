<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tin tức &amp; cẩm nang - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php
if ($show_form) { $adm_title = 'Thêm tin tức'; $adm_crumbs = ['Tin tức' => 'admin_news.php']; }
include VIEW_PATH . '/layouts/navbar_admin.php';
?>
<main class="adm-page">
<?php if ($show_form): ?>
    <div class="adm-page-head">
        <div><h2>Thêm tin tức / link báo ngoài</h2><p>Bài viết mới sẽ hiển thị ngay trên trang Tin tức của website.</p></div>
    </div>
    <div class="adm-card adm-form-card">
        <?php if (!empty($add_errors['_form'])): ?><div class="adm-alert-error" role="alert"><?php echo adm_news_e($add_errors['_form']); ?></div><?php endif; ?>
        <form method="post" action="admin_news.php?action=add" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo adm_news_e($csrf); ?>">
            <input type="hidden" name="action" value="add">
            <div class="adm-form-grid">
                <div class="col-6">
                    <label class="adm-label required" for="f-title">Tiêu đề bài viết</label>
                    <input type="text" id="f-title" name="title" maxlength="255" class="form-control <?php echo isset($add_errors['title']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_news_e($add_old['title']); ?>" placeholder="Ví dụ: Top 5 đặc sản Tiền Giang">
                    <?php if (isset($add_errors['title'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['title']); ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="f-cat">Chuyên mục</label>
                    <select id="f-cat" name="category" class="form-select <?php echo isset($add_errors['category']) ? 'is-invalid' : ''; ?>">
                        <?php foreach ($news_categories as $c): ?><option value="<?php echo adm_news_e($c); ?>" <?php echo $add_old['category'] === $c ? 'selected' : ''; ?>><?php echo adm_news_e($c); ?></option><?php endforeach; ?>
                    </select>
                    <?php if (isset($add_errors['category'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['category']); ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="f-img">Link ảnh đại diện</label>
                    <input type="text" id="f-img" name="image_url" class="form-control <?php echo isset($add_errors['image_url']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_news_e($add_old['image_url']); ?>" placeholder="https://...">
                    <?php if (isset($add_errors['image_url'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['image_url']); ?></div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="f-src">Link báo gốc (nguồn) — bỏ trống nếu bạn tự viết nội dung bên dưới</label>
                    <input type="text" id="f-src" name="source_url" class="form-control <?php echo isset($add_errors['source_url']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_news_e($add_old['source_url']); ?>" placeholder="Dán link từ VnExpress, Tuổi Trẻ... vào đây">
                    <?php if (isset($add_errors['source_url'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['source_url']); ?></div><?php endif; ?>
                </div>
                <?php if ($has_video_col): ?>
                <div class="col-12">
                    <label class="adm-label" for="f-vid">Link video YouTube (tùy chọn)</label>
                    <input type="text" id="f-vid" name="video_url" class="form-control <?php echo isset($add_errors['video_url']) ? 'is-invalid' : ''; ?>" value="<?php echo adm_news_e($add_old['video_url']); ?>" placeholder="https://www.youtube.com/watch?v=...">
                    <?php if (isset($add_errors['video_url'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['video_url']); ?></div><?php else: ?><div class="adm-help">Chỉ nhận link YouTube. Video hiển thị ở mục “Video khám phá” và trang chi tiết bài viết.</div><?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="adm-label" for="f-desc">Mô tả ngắn</label>
                    <textarea id="f-desc" name="description" rows="2" maxlength="<?php echo NEWS_MO_TA_TOI_DA; ?>" data-dem="#dem-desc" class="form-control <?php echo isset($add_errors['description']) ? 'is-invalid' : ''; ?>"><?php echo adm_news_e($add_old['description']); ?></textarea>
                    <div class="adm-help text-end"><span id="dem-desc"><?php echo mb_strlen($add_old['description'], 'UTF-8'); ?></span>/<?php echo NEWS_MO_TA_TOI_DA; ?> ký tự</div>
                    <?php if (isset($add_errors['description'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['description']); ?></div><?php endif; ?>
                </div>
                <?php if ($has_content_col): ?>
                <div class="col-12">
                    <label class="adm-label" for="f-content">Nội dung bài viết (hiển thị ngay trong website)</label>
                    <textarea id="f-content" name="content" rows="14" class="form-control <?php echo isset($add_errors['content']) ? 'is-invalid' : ''; ?>"><?php echo adm_news_e($add_old['content']); ?></textarea>
                    <?php if (isset($add_errors['content'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['content']); ?></div><?php endif; ?>
                    <div class="adm-help">Dòng trống = tách đoạn. <code>## Tiêu đề mục</code> · <code>### Tiêu đề nhỏ</code> · <code>- mục danh sách</code> · <code>**chữ đậm**</code> · chèn ảnh (đứng riêng một dòng): <code>![Chú thích ảnh](https://link-anh.jpg)</code>. Mã HTML không được thực thi.</div>
                </div>
                <?php endif; ?>
                <?php if ($has_status_col): ?>
                <div class="col-3">
                    <label class="adm-label" for="f-status">Trạng thái</label>
                    <select id="f-status" name="status" class="form-select <?php echo isset($add_errors['status']) ? 'is-invalid' : ''; ?>">
                        <option value="1" <?php echo $add_old['status'] === '1' ? 'selected' : ''; ?>>Hiển thị ngay</option>
                        <option value="0" <?php echo $add_old['status'] === '0' ? 'selected' : ''; ?>>Lưu nháp (ẩn)</option>
                    </select>
                    <?php if (isset($add_errors['status'])): ?><div class="adm-field-error"><?php echo adm_news_e($add_errors['status']); ?></div><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="admin_news.php">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Đăng tin</button>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="adm-page-head">
        <div><h2>Tin tức &amp; cẩm nang</h2><p>Quản lý bài viết, link báo ngoài và video hiển thị ở trang Tin tức.</p></div>
        <div class="adm-head-actions"><a class="adm-btn adm-btn-add" href="admin_news.php?action=add"><i class="bi bi-plus-lg"></i> Thêm tin</a></div>
    </div>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="admin_news.php">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?php echo adm_news_e($f_q); ?>" placeholder="Tìm theo tiêu đề..." aria-label="Tìm theo tiêu đề"></div>
                    <select class="form-select" name="cat" aria-label="Lọc theo chuyên mục">
                        <option value="">Tất cả chuyên mục</option>
                        <?php foreach ($cat_options as $c): ?><option value="<?php echo adm_news_e($c); ?>" <?php echo $f_cat === $c ? 'selected' : ''; ?>><?php echo adm_news_e($c); ?></option><?php endforeach; ?>
                    </select>
                    <?php if ($has_status_col): ?>
                    <select class="form-select" name="st" aria-label="Lọc theo trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <option value="1" <?php echo $f_st === '1' ? 'selected' : ''; ?>>Đang hiển thị</option>
                        <option value="0" <?php echo $f_st === '0' ? 'selected' : ''; ?>>Đang ẩn</option>
                    </select>
                    <?php endif; ?>
                    <select class="form-select" name="sx" aria-label="Sắp xếp">
                        <?php foreach ($news_sorts as $k => $lb): ?><option value="<?php echo adm_news_e($k); ?>" <?php echo $f_sx === $k ? 'selected' : ''; ?>><?php echo adm_news_e($lb); ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($f_q !== '' || $f_cat !== '' || $f_st !== '' || $f_sx !== 'moi'): ?><a class="adm-btn adm-btn-ghost" href="admin_news.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (!$rows): ?>
            <div class="adm-empty"><i class="bi bi-newspaper"></i><strong><?php echo ($f_q !== '' || $f_cat !== '' || $f_st !== '') ? 'Không tìm thấy bài viết phù hợp' : 'Chưa có tin tức nào'; ?></strong>
                <?php echo ($f_q !== '' || $f_cat !== '' || $f_st !== '') ? 'Thử đổi từ khóa hoặc bỏ bớt bộ lọc.' : 'Bấm “Thêm tin” để đăng bài viết đầu tiên.'; ?></div>
        <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Ảnh</th>
                        <th>Tiêu đề</th>
                        <th>Chuyên mục</th>
                        <th>Ngày đăng</th>
                        <th>Video</th>
                        <th>Trạng thái</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $visible = ((int)$row['trang_thai'] === 1);
                    $img = adm_news_clean_anh((string)$row['anh_dai_dien']);
                    $src = adm_news_clean_url((string)$row['duong_dan_nguon']);
                    $host = $src !== '' ? preg_replace('/^www\./', '', (string)parse_url($src, PHP_URL_HOST)) : '';
                    ?>
                    <tr>
                        <td><img class="adm-thumb" src="<?php echo $img !== '' ? adm_news_e($img) : 'image/khong-co-anh.svg'; ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='image/khong-co-anh.svg';"></td>
                        <td style="min-width:240px;">
                            <div class="adm-cell-title adm-clamp"><?php echo adm_news_e($row['tieu_de']); ?></div>
                            <?php if ($src !== ''): ?><a class="adm-cell-sub text-decoration-none" href="<?php echo adm_news_e($src); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> <?php echo adm_news_e($host !== '' ? $host : 'Xem nguồn'); ?></a>
                            <?php else: ?><span class="adm-cell-sub">Không có link nguồn</span><?php endif; ?>
                        </td>
                        <td><?php echo $row['chuyen_muc'] !== null && $row['chuyen_muc'] !== '' ? adm_badge('info', (string)$row['chuyen_muc']) : '<span class="adm-cell-sub">—</span>'; ?></td>
                        <td><?php echo $row['ngay_dang'] ? adm_news_e(date('d/m/Y', strtotime((string)$row['ngay_dang']))) : '—'; ?></td>
                        <td><?php echo !empty($row['duong_dan_video']) ? adm_badge('primary', 'Có video', 'bi-play-circle') : adm_badge('muted', 'Không'); ?></td>
                        <td><?php echo $visible ? adm_badge('success', 'Đang hiển thị', 'bi-eye') : adm_badge('muted', 'Đang ẩn', 'bi-eye-slash'); ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <?php if ($has_status_col): ?>
                                <form method="post" action="admin_news.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_news_e($csrf); ?>">
                                    <input type="hidden" name="action" value="set_status">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['ma_tin']; ?>">
                                    <input type="hidden" name="value" value="<?php echo $visible ? '0' : '1'; ?>">
                                    <input type="hidden" name="q" value="<?php echo adm_news_e($f_q); ?>">
                                    <input type="hidden" name="cat" value="<?php echo adm_news_e($f_cat); ?>">
                                    <input type="hidden" name="st" value="<?php echo adm_news_e($f_st); ?>">
                                    <input type="hidden" name="sx" value="<?php echo adm_news_e($f_sx === 'moi' ? '' : $f_sx); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn <?php echo $visible ? 'more' : 'ok'; ?>" title="<?php echo $visible ? 'Ẩn khỏi website' : 'Hiển thị trên website'; ?>" aria-label="<?php echo $visible ? 'Ẩn bài viết' : 'Hiển thị bài viết'; ?>"><i class="bi <?php echo $visible ? 'bi-eye-slash' : 'bi-eye'; ?>"></i></button>
                                </form>
                                <?php endif; ?>
                                <a class="adm-icon-btn view" href="news.php?id=<?php echo (int)$row['ma_tin']; ?>" target="_blank" rel="noopener" title="Xem trên website" aria-label="Xem trên website"><i class="bi bi-box-arrow-up-right"></i></a>
                                <a class="adm-icon-btn edit" href="admin_edit_news.php?id=<?php echo (int)$row['ma_tin']; ?>" title="Sửa" aria-label="Sửa bài viết"><i class="bi bi-pencil-square"></i></a>
                                <form method="post" action="admin_news.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_news_e($csrf); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['ma_tin']; ?>">
                                    <input type="hidden" name="q" value="<?php echo adm_news_e($f_q); ?>">
                                    <input type="hidden" name="cat" value="<?php echo adm_news_e($f_cat); ?>">
                                    <input type="hidden" name="st" value="<?php echo adm_news_e($f_st); ?>">
                                    <input type="hidden" name="sx" value="<?php echo adm_news_e($f_sx === 'moi' ? '' : $f_sx); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa bài viết" data-adm-confirm="Bạn có chắc chắn muốn xóa bài viết" data-adm-name="<?php echo adm_news_e($row['tieu_de']); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span>Hiển thị <?php echo count($rows); ?> / tổng <?php echo $total; ?> bài viết</span>
            <?php echo adm_pagination($f_page, $total_pages, $filter_params); ?>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bộ đếm ký tự cho ô có data-dem
document.querySelectorAll('textarea[data-dem]').forEach(function (ta) {
    var out = document.querySelector(ta.getAttribute('data-dem'));
    function cap() { if (out) { out.textContent = Array.from(ta.value).length; } }
    ta.addEventListener('input', cap); cap();
});
</script>
</body>
</html>
