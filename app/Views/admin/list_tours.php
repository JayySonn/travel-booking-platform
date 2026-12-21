<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Tour du lịch - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .tour-name-cell { min-width: 220px; max-width: 360px; }
        .tour-depart-cell { min-width: 190px; }
        .tour-depart-cell > div { white-space: nowrap; }
    </style>
</head>
<body>
<?php $adm_title = 'Tour du lịch'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Danh sách tour</h2>
            <p>Quản lý các tour đang hiển thị trên website</p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-add" href="admin_add_tour.php"><i class="bi bi-plus-lg"></i> Thêm tour mới</a>
        </div>
    </div>

    <?php if ($db_error): ?>
        <div class="adm-alert-error"><i class="bi bi-exclamation-triangle-fill me-1"></i> Không tải được danh sách tour. Vui lòng thử lại sau.</div>
    <?php endif; ?>

    <div class="adm-card p-0">
        <div class="p-3 pb-0">
            <div class="adm-toolbar">
                <form method="get" action="admin_list_tours.php">
                    <div class="adm-search">
                        <i class="bi bi-search"></i>
                        <input class="form-control" type="search" name="search" maxlength="100" placeholder="Tìm theo tên tour..." value="<?php echo htmlspecialchars($search); ?>" aria-label="Tìm theo tên tour">
                    </div>
                    <select class="form-select" name="region" aria-label="Lọc theo miền">
                        <option value="">Tất cả miền</option>
                        <option value="Bắc" <?php echo $filter_region === 'Bắc' ? 'selected' : ''; ?>>Miền Bắc</option>
                        <option value="Trung" <?php echo $filter_region === 'Trung' ? 'selected' : ''; ?>>Miền Trung</option>
                        <option value="Nam" <?php echo $filter_region === 'Nam' ? 'selected' : ''; ?>>Miền Nam</option>
                    </select>
                    <select class="form-select" name="category" aria-label="Lọc theo danh mục">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?php echo (int)$c['ma_danh_muc']; ?>" <?php echo $filter_cat === (int)$c['ma_danh_muc'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['ten_danh_muc']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter): ?><a class="adm-btn adm-btn-ghost" href="admin_list_tours.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Ảnh</th>
                        <th>Tên tour</th>
                        <th>Vùng miền</th>
                        <th class="col-num">Giá</th>
                        <th>Thông tin khởi hành</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="6">
                        <div class="adm-empty">
                            <i class="bi bi-inbox"></i>
                            <strong><?php echo $has_filter ? 'Không có tour phù hợp' : 'Chưa có tour nào'; ?></strong>
                            <?php echo $has_filter ? 'Thử đổi từ khóa hoặc bỏ bớt bộ lọc.' : 'Bấm "Thêm tour mới" để tạo tour đầu tiên.'; ?>
                        </div>
                    </td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row):
                 $lich_count = (int)($row['LichChinhCount'] ?? 0);
                    $lich_gan_nhat = !empty($row['LichGanNhat']) ? date('d/m/Y', strtotime((string)$row['LichGanNhat'])) : '';
                    // Kiểm tra quá hạn (chỉ áp dụng khi tour chưa có lịch chính thức sắp tới)
                    $schedule = trim((string)($row['lich_khoi_hanh_cu'] ?? ''));
                    $is_expired = false;
                    if ($lich_count === 0 && $schedule !== '') {
                        $d = DateTime::createFromFormat('!d/m/Y', $schedule);
                        if ($d && $d->format('d/m/Y') === $schedule && $d < $today) { $is_expired = true; }
                    }
                    $lich_text = $lich_count > 0
                        ? ($lich_count > 1 ? $lich_count . ' chuyến (gần nhất ' . $lich_gan_nhat . ')' : '1 chuyến (' . $lich_gan_nhat . ')')
                        : ($schedule !== '' ? $schedule : 'Theo yêu cầu');
                    $reg = $row['mien'] ?? '';
                    if ($reg === 'Bắc') { $reg_badge = adm_badge('primary', 'Miền Bắc', 'bi-geo-alt'); }
                    elseif ($reg === 'Trung') { $reg_badge = adm_badge('warning', 'Miền Trung', 'bi-geo-alt'); }
                    elseif ($reg === 'Nam') { $reg_badge = adm_badge('success', 'Miền Nam', 'bi-geo-alt'); }
                    else { $reg_badge = adm_badge('muted', 'Chưa gán'); }
                    $img = trim((string)($row['anh_dai_dien'] ?? ''));
                    $tid = (int)$row['ma_tour'];
                ?>
                    <tr>
                        <td>
                            <img class="adm-thumb" loading="lazy" alt="Ảnh tour" src="<?php echo $img !== '' ? htmlspecialchars($img) : 'image/khong-co-anh.svg'; ?>" onerror="this.onerror=null;this.src='image/khong-co-anh.svg'">
                        </td>
                        <td class="tour-name-cell">
                            <div class="adm-cell-title"><?php echo htmlspecialchars($row['ten_tour']); ?></div>
                            <div class="adm-cell-sub">
                                #<?php echo $tid; ?>
                                <?php if (!empty($row['ten_danh_muc'])): ?> · <?php echo htmlspecialchars($row['ten_danh_muc']); ?><?php endif; ?>
                                <?php if ((int)$row['BookingCount'] > 0): ?> · <?php echo (int)$row['BookingCount']; ?> đơn đặt<?php endif; ?>
                            </div>
                            <?php if ($is_expired): ?><div class="mt-1"><?php echo adm_badge('danger', 'Đã quá ngày khởi hành', 'bi-exclamation-triangle-fill'); ?></div><?php endif; ?>
                        </td>
                        <td><?php echo $reg_badge; ?></td>
                        <td class="col-num"><strong class="text-danger"><?php echo number_format((float)$row['gia'], 0, ',', '.'); ?>đ</strong></td>
                        <td class="tour-depart-cell">
                            <div class="adm-cell-sub"><i class="bi bi-clock"></i> <?php echo htmlspecialchars((string)($row['thoi_luong'] ?? '')) ?: 'Chưa cập nhật'; ?></div>
                            <div class="<?php echo $is_expired ? 'text-danger' : 'text-primary'; ?> fw-semibold small"><i class="bi bi-calendar-event"></i> <?php echo htmlspecialchars($lich_text); ?></div>
                            <div class="adm-cell-sub"><i class="bi bi-geo-alt"></i> <?php echo !empty($row['noi_khoi_hanh']) ? htmlspecialchars($row['noi_khoi_hanh']) : 'Chưa cập nhật'; ?></div>
                        </td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <a class="adm-icon-btn more" href="admin_tour_images.php?tour_id=<?php echo $tid; ?>" title="Quản lý ảnh phụ" aria-label="Quản lý ảnh phụ"><i class="bi bi-images"></i></a>
                                <a class="adm-icon-btn more" href="admin_lich_khoi_hanh.php?tour=<?php echo $tid; ?>" title="Lịch khởi hành (nhiều chuyến)" aria-label="Lịch khởi hành"><i class="bi bi-calendar-week"></i></a>
                                <a class="adm-icon-btn view" href="detail.php?id=<?php echo $tid; ?>" target="_blank" rel="noopener" title="Xem trang chi tiết (tab mới)" aria-label="Xem tour"><i class="bi bi-eye"></i></a>
                                <a class="adm-icon-btn edit" href="admin_edit_tour.php?id=<?php echo $tid; ?>" title="Sửa" aria-label="Sửa tour"><i class="bi bi-pencil-square"></i></a>
                                <form method="post" action="admin_list_tours.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $tid; ?>">
                                    <?php foreach (['search' => $search, 'region' => $filter_region, 'category' => $filter_cat > 0 ? (string)$filter_cat : '', 'page' => $page > 1 ? (string)$page : ''] as $k => $v): if ($v === '') { continue; } ?>
                                        <input type="hidden" name="ret_<?php echo $k; ?>" value="<?php echo htmlspecialchars($v); ?>">
                                    <?php endforeach; ?>
                                    <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa tour" data-adm-confirm="Bạn có chắc chắn muốn xóa tour" data-adm-name="<?php echo htmlspecialchars($row['ten_tour']); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="adm-table-foot">
            <span>
                <?php if ($total_records > 0): ?>
                    Hiển thị <?php echo $offset + 1; ?>–<?php echo $offset + count($rows); ?> / tổng <?php echo $total_records; ?> tour
                <?php else: ?>
                    Tổng 0 tour
                <?php endif; ?>
            </span>
            <?php echo adm_pagination($page, $total_pages, $params_keep); ?>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
