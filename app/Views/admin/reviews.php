<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bình luận - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .adm-stars { color: #F59E0B; white-space: nowrap; font-size: .9rem; }
        .adm-stars .bi-star { color: #CBD5E1; }
        .adm-detail-text { white-space: pre-wrap; overflow-wrap: anywhere; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: .9rem 1rem; min-height: 90px; }
    </style>
</head>
<body>
<?php $adm_title = 'Bình luận'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Kiểm duyệt bình luận</h2><p>Bình luận do khách gửi từ trang chi tiết tour. Chỉ bình luận đã duyệt mới hiển thị trên website.</p></div>
    </div>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="admin_reviews.php">
                    <select class="form-select" name="st" aria-label="Lọc theo trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <option value="0" <?php echo $f_st === '0' ? 'selected' : ''; ?>>Chờ duyệt</option>
                        <option value="1" <?php echo $f_st === '1' ? 'selected' : ''; ?>>Đã hiển thị</option>
                    </select>
                    <select class="form-select" name="tour" aria-label="Lọc theo tour" style="max-width:280px;">
                        <option value="">Tất cả tour</option>
                        <?php foreach ($tour_options as $t): ?><option value="<?php echo (int)$t['ma_tour']; ?>" <?php echo $f_tour === (string)$t['ma_tour'] ? 'selected' : ''; ?>><?php echo adm_rev_e($t['ten_tour']); ?></option><?php endforeach; ?>
                    </select>
                    <select class="form-select" name="star" aria-label="Lọc theo số sao">
                        <option value="">Mọi số sao</option>
                        <?php for ($s = 5; $s >= 1; $s--): ?><option value="<?php echo $s; ?>" <?php echo $f_star === (string)$s ? 'selected' : ''; ?>><?php echo $s; ?> sao</option><?php endfor; ?>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter): ?><a class="adm-btn adm-btn-ghost" href="admin_reviews.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (!$rows): ?>
            <div class="adm-empty"><i class="bi bi-chat-square-text"></i><strong><?php echo $has_filter ? 'Không có bình luận phù hợp' : 'Chưa có bình luận nào'; ?></strong>
                <?php echo $has_filter ? 'Thử bỏ bớt bộ lọc.' : 'Bình luận của khách sẽ xuất hiện ở đây để bạn kiểm duyệt.'; ?></div>
        <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Tour</th>
                        <th>Người dùng</th>
                        <th>Đánh giá</th>
                        <th>Nội dung</th>
                        <th>Ngày gửi</th>
                        <th>Trạng thái</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $approved = ((int)$row['trang_thai'] === 1);
                    $user = $row['ho_ten'] !== null && $row['ho_ten'] !== '' ? $row['ho_ten'] : 'Khách (đã xóa tài khoản)';
                    $tour = $row['ten_tour'] !== null ? $row['ten_tour'] : 'Tour đã xóa';
                    $date = $row['ngay_tao'] ? date('H:i d/m/Y', strtotime((string)$row['ngay_tao'])) : '—';
                    $comment = (string)($row['noi_dung'] ?? '');
                    ?>
                    <tr>
                        <td style="min-width:180px;"><div class="adm-cell-title adm-clamp"><?php echo adm_rev_e($tour); ?></div></td>
                        <td><?php echo adm_rev_e($user); ?></td>
                        <td><?php echo adm_rev_stars((int)$row['so_sao']); ?></td>
                        <td style="min-width:220px;"><div class="adm-clamp"><?php echo $comment !== '' ? adm_rev_e($comment) : '<span class="adm-cell-sub">(Không có nội dung)</span>'; ?></div></td>
                        <td class="adm-cell-sub" style="white-space:nowrap;"><?php echo adm_rev_e($date); ?></td>
                        <td><?php echo $approved ? adm_badge('success', 'Đã hiển thị', 'bi-check-circle') : adm_badge('warning', 'Chờ duyệt', 'bi-hourglass-split'); ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <form method="post" action="admin_reviews.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_rev_e($csrf); ?>">
                                    <input type="hidden" name="action" value="<?php echo $approved ? 'hide' : 'approve'; ?>">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['ma_danh_gia']; ?>">
                                    <input type="hidden" name="st" value="<?php echo adm_rev_e($f_st); ?>">
                                    <input type="hidden" name="tour" value="<?php echo adm_rev_e($f_tour); ?>">
                                    <input type="hidden" name="star" value="<?php echo adm_rev_e($f_star); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn <?php echo $approved ? 'more' : 'ok'; ?>" title="<?php echo $approved ? 'Ẩn khỏi website' : 'Duyệt hiển thị'; ?>" aria-label="<?php echo $approved ? 'Ẩn bình luận' : 'Duyệt bình luận'; ?>"><i class="bi <?php echo $approved ? 'bi-eye-slash' : 'bi-check-lg'; ?>"></i></button>
                                </form>
                                <button type="button" class="adm-icon-btn view js-view-review" title="Xem đầy đủ" aria-label="Xem đầy đủ nội dung"
                                    data-user="<?php echo adm_rev_e($user); ?>" data-tour="<?php echo adm_rev_e($tour); ?>"
                                    data-rating="<?php echo (int)$row['so_sao']; ?>" data-date="<?php echo adm_rev_e($date); ?>"
                                    data-status="<?php echo $approved ? 'Đã hiển thị' : 'Chờ duyệt'; ?>" data-comment="<?php echo adm_rev_e($comment); ?>"><i class="bi bi-eye"></i></button>
                                <form method="post" action="admin_reviews.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_rev_e($csrf); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['ma_danh_gia']; ?>">
                                    <input type="hidden" name="st" value="<?php echo adm_rev_e($f_st); ?>">
                                    <input type="hidden" name="tour" value="<?php echo adm_rev_e($f_tour); ?>">
                                    <input type="hidden" name="star" value="<?php echo adm_rev_e($f_star); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa bình luận" data-adm-confirm="Bạn có chắc chắn muốn xóa bình luận của" data-adm-name="<?php echo adm_rev_e($user); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span>Hiển thị <?php echo count($rows); ?> / tổng <?php echo $total; ?> bình luận</span>
            <?php echo adm_pagination($f_page, $total_pages, $filter_params); ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<div class="modal fade" id="modalReview" tabindex="-1" aria-labelledby="modalReviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalReviewTitle"><i class="bi bi-chat-square-text me-2"></i>Nội dung bình luận</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-3 small">
                    <dt class="col-4 text-muted fw-normal">Tour</dt><dd class="col-8 fw-semibold" id="mr-tour"></dd>
                    <dt class="col-4 text-muted fw-normal">Người dùng</dt><dd class="col-8" id="mr-user"></dd>
                    <dt class="col-4 text-muted fw-normal">Đánh giá</dt><dd class="col-8" id="mr-rating"></dd>
                    <dt class="col-4 text-muted fw-normal">Ngày gửi</dt><dd class="col-8" id="mr-date"></dd>
                    <dt class="col-4 text-muted fw-normal">Trạng thái</dt><dd class="col-8" id="mr-status"></dd>
                </dl>
                <div class="adm-detail-text" id="mr-comment"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.js-view-review').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var d = this.dataset, n = Math.max(0, Math.min(5, parseInt(d.rating, 10) || 0));
        document.getElementById('mr-tour').textContent = d.tour;
        document.getElementById('mr-user').textContent = d.user;
        document.getElementById('mr-rating').textContent = '★'.repeat(n) + '☆'.repeat(5 - n) + '  (' + n + '/5)';
        document.getElementById('mr-date').textContent = d.date;
        document.getElementById('mr-status').textContent = d.status;
        document.getElementById('mr-comment').textContent = d.comment || '(Không có nội dung)';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReview')).show();
    });
});
</script>
</body>
</html>
