<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hộp thư liên hệ - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .adm-detail-text { white-space: pre-wrap; overflow-wrap: anywhere; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: .9rem 1rem; min-height: 90px; }
        .modal-footer .adm-btn[hidden] { display: none !important; }
        .adm-row-new td:first-child { box-shadow: inset 3px 0 0 #F59E0B; }
    </style>
</head>
<body>
<?php $adm_title = 'Hộp thư liên hệ'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Hộp thư liên hệ</h2><p>Tin nhắn từ biểu mẫu liên hệ và email đăng ký nhận bản tin của khách.</p></div>
    </div>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="admin_contacts.php">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?php echo adm_con_e($f_q); ?>" placeholder="Tìm tên, email, SĐT, nội dung..." aria-label="Tìm kiếm liên hệ"></div>
                    <select class="form-select" name="st" aria-label="Lọc theo trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <option value="0" <?php echo $f_st === '0' ? 'selected' : ''; ?>>Chưa xử lý</option>
                        <option value="1" <?php echo $f_st === '1' ? 'selected' : ''; ?>>Đã xử lý</option>
                    </select>
                    <select class="form-select" name="type" aria-label="Lọc theo loại">
                        <option value="">Mọi loại</option>
                        <option value="contact" <?php echo $f_type === 'contact' ? 'selected' : ''; ?>>Tin nhắn liên hệ</option>
                        <option value="newsletter" <?php echo $f_type === 'newsletter' ? 'selected' : ''; ?>>Đăng ký bản tin</option>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter): ?><a class="adm-btn adm-btn-ghost" href="admin_contacts.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (!$rows): ?>
            <div class="adm-empty"><i class="bi bi-inbox"></i><strong><?php echo $has_filter ? 'Không có tin nhắn phù hợp' : 'Hộp thư đang trống'; ?></strong>
                <?php echo $has_filter ? 'Thử đổi từ khóa hoặc bỏ bớt bộ lọc.' : 'Tin nhắn liên hệ của khách sẽ xuất hiện ở đây.'; ?></div>
        <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Người gửi</th>
                        <th>Email</th>
                        <th>SĐT</th>
                        <th>Nội dung</th>
                        <th>Ngày gửi</th>
                        <th>Trạng thái</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $done = ((int)$row['trang_thai'] === 1);
                    $message = (string)$row['noi_dung'];
                    $is_news = adm_con_is_newsletter($message);
                    $date = $row['ngay_tao'] ? date('H:i d/m/Y', strtotime((string)$row['ngay_tao'])) : '—';
                    $phone = trim((string)($row['so_dien_thoai'] ?? ''));
                    ?>
                    <tr class="<?php echo $done ? '' : 'adm-row-new'; ?>">
                        <td style="min-width:140px;"><div class="adm-cell-title"><?php echo adm_con_e($row['ho_ten']); ?></div></td>
                        <td style="overflow-wrap:anywhere;"><?php echo adm_con_e($row['email']); ?></td>
                        <td style="white-space:nowrap;"><?php echo $phone !== '' ? adm_con_e($phone) : '<span class="adm-cell-sub">—</span>'; ?></td>
                        <td style="min-width:220px;">
                            <?php if ($is_news): echo adm_badge('primary', 'Đăng ký bản tin', 'bi-envelope-paper'); ?>
                            <?php else: ?><div class="adm-clamp"><?php echo adm_con_e($message); ?></div><?php endif; ?>
                        </td>
                        <td class="adm-cell-sub" style="white-space:nowrap;"><?php echo adm_con_e($date); ?></td>
                        <td><?php echo $done ? adm_badge('success', 'Đã xử lý', 'bi-check2-all') : adm_badge('warning', 'Chưa xử lý', 'bi-envelope-exclamation'); ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <form method="post" action="admin_contacts.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_con_e($csrf); ?>">
                                    <input type="hidden" name="action" value="<?php echo $done ? 'mark_new' : 'mark_done'; ?>">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['ma_lien_he']; ?>">
                                    <input type="hidden" name="q" value="<?php echo adm_con_e($f_q); ?>">
                                    <input type="hidden" name="st" value="<?php echo adm_con_e($f_st); ?>">
                                    <input type="hidden" name="type" value="<?php echo adm_con_e($f_type); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn <?php echo $done ? 'more' : 'ok'; ?>" title="<?php echo $done ? 'Đánh dấu chưa xử lý' : 'Đánh dấu đã xử lý'; ?>" aria-label="<?php echo $done ? 'Đánh dấu chưa xử lý' : 'Đánh dấu đã xử lý'; ?>"><i class="bi <?php echo $done ? 'bi-arrow-counterclockwise' : 'bi-check-lg'; ?>"></i></button>
                                </form>
                                <button type="button" class="adm-icon-btn view js-view-contact" title="Xem chi tiết" aria-label="Xem chi tiết tin nhắn"
                                    data-name="<?php echo adm_con_e($row['ho_ten']); ?>" data-email="<?php echo adm_con_e($row['email']); ?>"
                                    data-phone="<?php echo adm_con_e($phone); ?>" data-date="<?php echo adm_con_e($date); ?>"
                                    data-type="<?php echo $is_news ? 'Đăng ký bản tin' : 'Tin nhắn liên hệ'; ?>"
                                    data-status="<?php echo $done ? 'Đã xử lý' : 'Chưa xử lý'; ?>"
                                    data-message="<?php echo adm_con_e($is_news ? 'Khách đăng ký nhận bản tin & cẩm nang du lịch qua trang Tin tức.' : $message); ?>"><i class="bi bi-eye"></i></button>
                                <form method="post" action="admin_contacts.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo adm_con_e($csrf); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['ma_lien_he']; ?>">
                                    <input type="hidden" name="q" value="<?php echo adm_con_e($f_q); ?>">
                                    <input type="hidden" name="st" value="<?php echo adm_con_e($f_st); ?>">
                                    <input type="hidden" name="type" value="<?php echo adm_con_e($f_type); ?>">
                                    <input type="hidden" name="page" value="<?php echo (int)$f_page; ?>">
                                    <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa tin nhắn" data-adm-confirm="Bạn có chắc chắn muốn xóa tin nhắn của" data-adm-name="<?php echo adm_con_e($row['ho_ten']); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span>Hiển thị <?php echo count($rows); ?> / tổng <?php echo $total; ?> tin nhắn</span>
            <?php echo adm_pagination($f_page, $total_pages, $filter_params); ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<div class="modal fade" id="modalContact" tabindex="-1" aria-labelledby="modalContactTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalContactTitle"><i class="bi bi-envelope-open me-2"></i>Chi tiết tin nhắn</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-3 small">
                    <dt class="col-sm-3 text-muted fw-normal">Người gửi</dt><dd class="col-sm-9 fw-semibold" id="mc-name"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Email</dt><dd class="col-sm-9" id="mc-email" style="overflow-wrap:anywhere;"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Số điện thoại</dt><dd class="col-sm-9" id="mc-phone"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Loại</dt><dd class="col-sm-9" id="mc-type"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Ngày gửi</dt><dd class="col-sm-9" id="mc-date"></dd>
                    <dt class="col-sm-3 text-muted fw-normal">Trạng thái</dt><dd class="col-sm-9" id="mc-status"></dd>
                </dl>
                <div class="adm-detail-text" id="mc-message"></div>
            </div>
            <div class="modal-footer border-0 flex-wrap">
                <a class="adm-btn adm-btn-primary" id="mc-mail" href="#"><i class="bi bi-envelope"></i> Gửi email</a>
                <a class="adm-btn adm-btn-ghost" id="mc-call" href="#"><i class="bi bi-telephone"></i> Gọi điện</a>
                <button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.js-view-contact').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var d = this.dataset;
        ['name', 'email', 'type', 'date', 'status', 'message'].forEach(function (k) {
            document.getElementById('mc-' + k).textContent = d[k];
        });
        document.getElementById('mc-phone').textContent = d.phone || 'Không có';
        var mail = document.getElementById('mc-mail'), call = document.getElementById('mc-call');
        mail.hidden = !d.email;
        mail.href = d.email ? 'mailto:' + encodeURIComponent(d.email).replace(/%40/g, '@') : '#';
        var tel = (d.phone || '').replace(/[^0-9+]/g, '');
        call.hidden = !tel;
        call.href = tel ? 'tel:' + tel : '#';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalContact')).show();
    });
});
</script>
</body>
</html>
