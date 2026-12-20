<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($adm_title) ?> - Quản trị Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hotel-stars { color: #F59E0B; letter-spacing: 1px; white-space: nowrap; }
        .adm-chip { display: inline-block; padding: .12rem .5rem; margin: 0 .25rem .25rem 0; border-radius: 999px; background: #EEF2F7; color: #334155; font-size: .74rem; }
        .hotel-hero { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 12px; border: 1px solid var(--adm-border); background: #E2E8F0; }
        .hotel-hero-empty { display: flex; align-items: center; justify-content: center; color: #94A3B8; font-size: 2.5rem; }
        .hotel-info dt { color: var(--adm-muted); font-weight: 600; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
        .hotel-info dd { margin-bottom: .8rem; overflow-wrap: anywhere; }
        .hotel-section-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: 1rem 1rem 0; }
        .hotel-section-head h3 { font-size: 1rem; font-weight: 700; margin: 0; }
        .hotel-room-thumb { width: 72px; height: 48px; object-fit: cover; border-radius: 8px; border: 1px solid var(--adm-border); background: #E2E8F0; }
        .adm-thumb-empty { display: inline-flex; align-items: center; justify-content: center; color: #94A3B8; }
        .hotel-preview { max-width: 220px; max-height: 140px; border-radius: 10px; border: 1px solid var(--adm-border); margin-top: .5rem; display: block; }
        .adm-stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .adm-btn.adm-btn-outline-danger { background: #fff; color: #B91C1C; border-color: #FECACA; }
        .adm-btn.adm-btn-outline-danger:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
    </style>
</head>
<body>
<?php include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">

<?php if ($view === 'list'): ?>
    <div class="adm-page-head">
        <div>
            <h2>Danh sách khách sạn</h2>
            <p>Quản lý khách sạn và các loại phòng hiển thị trên website. Giá phòng chỉ mang tính tham khảo.</p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-add" href="<?= h($SELF) ?>?action=add"><i class="bi bi-plus-lg"></i> Thêm khách sạn</a>
        </div>
    </div>

    <div class="adm-stat-grid">
        <div class="adm-stat"><span class="adm-stat-icon"><i class="bi bi-building"></i></span><div><div class="adm-stat-value"><?= $stats_total ?></div><div class="adm-stat-label">Tổng khách sạn</div></div></div>
        <div class="adm-stat"><span class="adm-stat-icon" style="background:#DCFCE7;color:#166534"><i class="bi bi-check-circle"></i></span><div><div class="adm-stat-value"><?= $stats_active ?></div><div class="adm-stat-label">Đang hoạt động</div></div></div>
        <div class="adm-stat"><span class="adm-stat-icon" style="background:#FEF3C7;color:#92400E"><i class="bi bi-door-open"></i></span><div><div class="adm-stat-value"><?= $stats_rooms ?></div><div class="adm-stat-label">Tổng loại phòng</div></div></div>
    </div>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="<?= h($SELF) ?>">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?= h($params['q'] ?? '') ?>" placeholder="Tìm tên, mã, thành phố, địa chỉ…" aria-label="Từ khóa"></div>
                    <select class="form-select" name="region" aria-label="Miền">
                        <option value="">Tất cả miền</option>
                        <?php foreach ($REGIONS as $rg): ?><option value="<?= h($rg) ?>" <?= (($params['region'] ?? '') === $rg) ? 'selected' : '' ?>>Miền <?= h($rg) ?></option><?php endforeach; ?>
                    </select>
                    <select class="form-select" name="star" aria-label="Hạng sao">
                        <option value="">Tất cả hạng sao</option>
                        <?php for ($s = 5; $s >= 1; $s--): ?><option value="<?= $s ?>" <?= (($params['star'] ?? '') === (string)$s) ? 'selected' : '' ?>><?= $s ?> sao</option><?php endfor; ?>
                    </select>
                    <select class="form-select" name="status" aria-label="Trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <?php foreach ($HOTEL_STATUS as $k => $st): ?><option value="<?= h($k) ?>" <?= (($params['status'] ?? '') === $k) ? 'selected' : '' ?>><?= h($st[1]) ?></option><?php endforeach; ?>
                    </select>
                    <button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button>
                    <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>">Xóa lọc</a>
                </form>
            </div>
        </div>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr>
                    <th>Ảnh</th><th>Khách sạn</th><th>Thành phố / Miền</th><th>Hạng sao</th><th class="col-num">Số phòng</th><th class="col-num">Giá từ / đêm</th><th>Trạng thái</th><th class="col-actions">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$list_rows): ?>
                    <tr><td colspan="8"><div class="adm-empty"><i class="bi bi-inbox"></i><strong>Chưa có khách sạn phù hợp</strong>Thử bỏ bớt bộ lọc hoặc thêm khách sạn mới.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list_rows as $r):
                    $img = safe_url($r['anh_dai_dien']);
                    $stt = $HOTEL_STATUS[$r['trang_thai']] ?? ['muted', (string)$r['trang_thai'], 'bi-dash-circle']; ?>
                    <tr>
                        <td><?php if ($img): ?><img class="adm-thumb" src="<?= h($img) ?>" alt="Ảnh <?= h($r['ten_khach_san']) ?>" loading="lazy"><?php else: ?><span class="adm-thumb adm-thumb-empty" aria-label="Chưa có ảnh"><i class="bi bi-image"></i></span><?php endif; ?></td>
                        <td><div class="adm-cell-title"><a class="text-decoration-none text-reset" href="<?= h($SELF) ?>?hotel_id=<?= (int)$r['ma_khach_san'] ?>"><?= h($r['ten_khach_san']) ?></a></div><div class="adm-cell-sub"><?= h($r['ma_so']) ?></div></td>
                        <td><div><?= h($r['thanh_pho']) ?></div><div class="adm-cell-sub">Miền <?= h($r['mien']) ?></div></td>
                        <td><span class="hotel-stars" aria-label="<?= (int)$r['so_sao'] ?> sao"><?= str_repeat('★', (int)$r['so_sao']) ?></span></td>
                        <td class="col-num"><?= (int)$r['room_cnt'] ?></td>
                        <td class="col-num"><?= $r['min_price'] !== null ? h(money($r['min_price'])) : '<span class="text-muted">—</span>' ?></td>
                        <td><?= adm_badge($stt[0], $stt[1], $stt[2]) ?></td>
                        <td class="col-actions"><div class="adm-actions">
                            <a class="adm-icon-btn view" title="Xem chi tiết &amp; quản lý phòng" aria-label="Xem <?= h($r['ten_khach_san']) ?>" href="<?= h($SELF) ?>?hotel_id=<?= (int)$r['ma_khach_san'] ?>"><i class="bi bi-eye"></i></a>
                            <a class="adm-icon-btn edit" title="Sửa" aria-label="Sửa <?= h($r['ten_khach_san']) ?>" href="<?= h($SELF) ?>?action=edit&amp;id=<?= (int)$r['ma_khach_san'] ?>"><i class="bi bi-pencil-square"></i></a>
                            <form method="post" action="<?= h($SELF) ?>">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="do" value="hotel_delete">
                                <input type="hidden" name="id" value="<?= (int)$r['ma_khach_san'] ?>">
                                <input type="hidden" name="back" value="<?= h(http_build_query($params)) ?>">
                                <input type="hidden" name="back_page" value="<?= $page ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa" aria-label="Xóa <?= h($r['ten_khach_san']) ?>" data-adm-confirm="Xóa khách sạn này cùng toàn bộ loại phòng của nó? Nếu đã có yêu cầu đặt phòng, hệ thống chỉ chuyển sang Ngừng hoạt động. Bạn có chắc chắn muốn xóa" data-adm-name="<?= h($r['ten_khach_san']) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span><?= $total ? 'Hiển thị ' . (($page - 1) * $PER_PAGE + 1) . '–' . (($page - 1) * $PER_PAGE + count($list_rows)) . ' / tổng ' . $total . ' khách sạn' : 'Không có kết quả' ?></span>
            <?= adm_pagination($page, $total_pages, $params) ?>
        </div>
    </div>

<?php elseif ($view === 'hotel_form'):
    $is_edit = (bool)$view_hotel;
    $val = $form_old ?? ($is_edit ? $view_hotel : ['ma_so' => '', 'ten_khach_san' => '', 'dia_chi' => '', 'thanh_pho' => '', 'mien' => '', 'so_sao' => '4', 'mo_ta' => '', 'so_dien_thoai_lien_he' => '', 'email_lien_he' => '', 'anh_dai_dien' => '', 'trang_thai' => 'Active']);
    $fe = $form_errors;
    $img_prev = safe_url($val['anh_dai_dien'] ?? ''); ?>
    <div class="adm-page-head">
        <div><h2><?= $is_edit ? 'Sửa khách sạn' : 'Thêm khách sạn mới' ?></h2><p>Các trường có dấu * là bắt buộc.</p></div>
        <div class="adm-head-actions"><a class="adm-btn adm-btn-ghost" href="<?= h($is_edit ? $SELF . '?hotel_id=' . (int)$view_hotel['ma_khach_san'] : $SELF) ?>"><i class="bi bi-arrow-left"></i> Quay lại</a></div>
    </div>
    <div class="adm-card adm-form-card">
        <?php if ($fe): ?><div class="adm-alert-error" role="alert"><i class="bi bi-exclamation-triangle"></i> Vui lòng kiểm tra lại <?= count($fe) ?> trường chưa hợp lệ bên dưới.</div><?php endif; ?>
        <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="do" value="hotel_save">
            <input type="hidden" name="id" value="<?= $is_edit ? (int)$view_hotel['ma_khach_san'] : 0 ?>">
            <div class="adm-form-grid">
                <div class="col-12">
                    <label class="adm-label required" for="HotelName">Tên khách sạn</label>
                    <input class="form-control <?= isset($fe['ten_khach_san']) ? 'is-invalid' : '' ?>" id="HotelName" name="HotelName" maxlength="255" value="<?= h($val['ten_khach_san']) ?>" required>
                    <?php if (isset($fe['ten_khach_san'])): ?><div class="adm-field-error"><?= h($fe['ten_khach_san']) ?></div><?php endif; ?>
                </div>
                <div class="col-4">
                    <label class="adm-label" for="HotelCode">Mã khách sạn</label>
                    <input class="form-control <?= isset($fe['ma_so']) ? 'is-invalid' : '' ?>" id="HotelCode" name="HotelCode" maxlength="50" value="<?= h($val['ma_so']) ?>" placeholder="<?= $is_edit ? '' : 'Để trống để tự sinh (HT-XX-NN)' ?>">
                    <?php if (isset($fe['ma_so'])): ?><div class="adm-field-error"><?= h($fe['ma_so']) ?></div><?php endif; ?>
                    <div class="adm-help"><?= $is_edit ? 'Mã duy nhất. Đổi mã có thể ảnh hưởng liên kết dùng mã này.' : 'Mã duy nhất, ví dụ HT-CT-06. Để trống hệ thống sẽ tự sinh.' ?></div>
                </div>
                <div class="col-4">
                    <label class="adm-label required" for="City">Thành phố / Tỉnh</label>
                    <input class="form-control <?= isset($fe['thanh_pho']) ? 'is-invalid' : '' ?>" id="City" name="City" maxlength="100" value="<?= h($val['thanh_pho']) ?>" required>
                    <?php if (isset($fe['thanh_pho'])): ?><div class="adm-field-error"><?= h($fe['thanh_pho']) ?></div><?php endif; ?>
                </div>
                <div class="col-4">
                    <label class="adm-label required" for="Region">Miền</label>
                    <select class="form-select <?= isset($fe['mien']) ? 'is-invalid' : '' ?>" id="Region" name="Region" required>
                        <option value="">— Chọn miền —</option>
                        <?php foreach ($REGIONS as $rg): ?><option value="<?= h($rg) ?>" <?= ($val['mien'] === $rg) ? 'selected' : '' ?>>Miền <?= h($rg) ?></option><?php endforeach; ?>
                    </select>
                    <?php if (isset($fe['mien'])): ?><div class="adm-field-error"><?= h($fe['mien']) ?></div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="adm-label required" for="Address">Địa chỉ</label>
                    <input class="form-control <?= isset($fe['dia_chi']) ? 'is-invalid' : '' ?>" id="Address" name="Address" maxlength="255" value="<?= h($val['dia_chi']) ?>" required>
                    <?php if (isset($fe['dia_chi'])): ?><div class="adm-field-error"><?= h($fe['dia_chi']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="StarRating">Hạng sao</label>
                    <select class="form-select <?= isset($fe['so_sao']) ? 'is-invalid' : '' ?>" id="StarRating" name="StarRating" required>
                        <?php for ($s = 1; $s <= 5; $s++): ?><option value="<?= $s ?>" <?= ((string)$val['so_sao'] === (string)$s) ? 'selected' : '' ?>><?= $s ?> sao</option><?php endfor; ?>
                    </select>
                    <?php if (isset($fe['so_sao'])): ?><div class="adm-field-error"><?= h($fe['so_sao']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="ContactPhone">Điện thoại liên hệ</label>
                    <input class="form-control <?= isset($fe['so_dien_thoai_lien_he']) ? 'is-invalid' : '' ?>" id="ContactPhone" name="ContactPhone" maxlength="50" inputmode="tel" value="<?= h($val['so_dien_thoai_lien_he']) ?>">
                    <?php if (isset($fe['so_dien_thoai_lien_he'])): ?><div class="adm-field-error"><?= h($fe['so_dien_thoai_lien_he']) ?></div><?php endif; ?>
                </div>
                <div class="col-6">
                    <label class="adm-label" for="ContactEmail">Email liên hệ</label>
                    <input class="form-control <?= isset($fe['email_lien_he']) ? 'is-invalid' : '' ?>" id="ContactEmail" name="ContactEmail" type="email" maxlength="100" value="<?= h($val['email_lien_he']) ?>">
                    <?php if (isset($fe['email_lien_he'])): ?><div class="adm-field-error"><?= h($fe['email_lien_he']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="Status">Trạng thái</label>
                    <select class="form-select <?= isset($fe['trang_thai']) ? 'is-invalid' : '' ?>" id="Status" name="Status">
                        <?php foreach ($HOTEL_STATUS as $k => $st): ?><option value="<?= h($k) ?>" <?= ($val['trang_thai'] === $k) ? 'selected' : '' ?>><?= h($st[1]) ?></option><?php endforeach; ?>
                    </select>
                    <?php if (isset($fe['trang_thai'])): ?><div class="adm-field-error"><?= h($fe['trang_thai']) ?></div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="ImageURL">Link ảnh đại diện</label>
                    <input class="form-control <?= isset($fe['anh_dai_dien']) ? 'is-invalid' : '' ?>" id="ImageURL" name="ImageURL" maxlength="500" inputmode="url" placeholder="https://…" value="<?= h($val['anh_dai_dien']) ?>">
                    <?php if (isset($fe['anh_dai_dien'])): ?><div class="adm-field-error"><?= h($fe['anh_dai_dien']) ?></div><?php endif; ?>
                    <div class="adm-help">Dán link ảnh: khi lưu, hệ thống tự tải ảnh về thư mục image/ của website.</div>
                    <?php if ($img_prev && !isset($fe['anh_dai_dien'])): ?><img class="hotel-preview" src="<?= h($img_prev) ?>" alt="Xem trước ảnh đại diện"><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="Description">Mô tả</label>
                    <textarea class="form-control <?= isset($fe['mo_ta']) ? 'is-invalid' : '' ?>" id="Description" name="Description" rows="5" maxlength="5000"><?= h($val['mo_ta']) ?></textarea>
                    <?php if (isset($fe['mo_ta'])): ?><div class="adm-field-error"><?= h($fe['mo_ta']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="<?= h($is_edit ? $SELF . '?hotel_id=' . (int)$view_hotel['ma_khach_san'] : $SELF) ?>">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> <?= $is_edit ? 'Lưu thay đổi' : 'Thêm khách sạn' ?></button>
            </div>
        </form>
    </div>

<?php elseif ($view === 'room_form'):
    $is_edit = (bool)$view_room;
    if ($form_old !== null) { $val = $form_old; }
    elseif ($is_edit) { $val = $view_room; $val['gia_moi_dem'] = (string)(int)$view_room['gia_moi_dem']; }
    else { $val = ['ten_loai_phong' => '', 'ma_loai_phong' => '', 'suc_chua_nguoi_lon' => '2', 'suc_chua_tre_em' => '1', 'gia_moi_dem' => '', 'tien_nghi' => '', 'mo_ta' => '', 'anh_dai_dien' => '', 'trang_thai' => 'Available']; }
    $fe = $form_errors; ?>
    <div class="adm-page-head">
        <div><h2><?= $is_edit ? 'Sửa phòng' : 'Thêm phòng mới' ?></h2><p>Khách sạn: <strong><?= h($view_hotel['ten_khach_san']) ?></strong> (<?= h($view_hotel['ma_so']) ?>)</p></div>
        <div class="adm-head-actions"><a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>?hotel_id=<?= (int)$view_id ?>"><i class="bi bi-arrow-left"></i> Quay lại khách sạn</a></div>
    </div>
    <div class="adm-card adm-form-card">
        <?php if ($fe): ?><div class="adm-alert-error" role="alert"><i class="bi bi-exclamation-triangle"></i> Vui lòng kiểm tra lại <?= count($fe) ?> trường chưa hợp lệ bên dưới.</div><?php endif; ?>
        <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="do" value="room_save">
            <input type="hidden" name="hotel_id" value="<?= (int)$view_id ?>">
            <input type="hidden" name="room_id" value="<?= $is_edit ? (int)$view_room['ma_phong_khach_san'] : 0 ?>">
            <div class="adm-form-grid">
                <div class="col-6">
                    <label class="adm-label required" for="RoomTypeName">Loại phòng</label>
                    <input class="form-control <?= isset($fe['ten_loai_phong']) ? 'is-invalid' : '' ?>" id="RoomTypeName" name="RoomTypeName" maxlength="150" value="<?= h($val['ten_loai_phong']) ?>" required>
                    <?php if (isset($fe['ten_loai_phong'])): ?><div class="adm-field-error"><?= h($fe['ten_loai_phong']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="RoomTypeCode">Mã loại phòng</label>
                    <input class="form-control <?= isset($fe['ma_loai_phong']) ? 'is-invalid' : '' ?>" id="RoomTypeCode" name="RoomTypeCode" maxlength="50" value="<?= h($val['ma_loai_phong']) ?>" required>
                    <?php if (isset($fe['ma_loai_phong'])): ?><div class="adm-field-error"><?= h($fe['ma_loai_phong']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="Status">Trạng thái</label>
                    <select class="form-select <?= isset($fe['trang_thai']) ? 'is-invalid' : '' ?>" id="Status" name="Status">
                        <?php foreach ($ROOM_STATUS as $k => $st): ?><option value="<?= h($k) ?>" <?= ($val['trang_thai'] === $k) ? 'selected' : '' ?>><?= h($st[1]) ?></option><?php endforeach; ?>
                    </select>
                    <?php if (isset($fe['trang_thai'])): ?><div class="adm-field-error"><?= h($fe['trang_thai']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="CapacityAdults">Người lớn tối đa</label>
                    <input class="form-control <?= isset($fe['suc_chua_nguoi_lon']) ? 'is-invalid' : '' ?>" id="CapacityAdults" name="CapacityAdults" type="number" min="1" max="20" value="<?= h($val['suc_chua_nguoi_lon']) ?>" required>
                    <?php if (isset($fe['suc_chua_nguoi_lon'])): ?><div class="adm-field-error"><?= h($fe['suc_chua_nguoi_lon']) ?></div><?php endif; ?>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="CapacityChildren">Trẻ em tối đa</label>
                    <input class="form-control <?= isset($fe['suc_chua_tre_em']) ? 'is-invalid' : '' ?>" id="CapacityChildren" name="CapacityChildren" type="number" min="0" max="20" value="<?= h($val['suc_chua_tre_em']) ?>" required>
                    <?php if (isset($fe['suc_chua_tre_em'])): ?><div class="adm-field-error"><?= h($fe['suc_chua_tre_em']) ?></div><?php endif; ?>
                </div>
                <div class="col-6">
                    <label class="adm-label required" for="PricePerNight">Giá / đêm (₫)</label>
                    <input class="form-control <?= isset($fe['gia_moi_dem']) ? 'is-invalid' : '' ?>" id="PricePerNight" name="PricePerNight" inputmode="numeric" placeholder="Ví dụ 1450000" value="<?= h($val['gia_moi_dem']) ?>" required>
                    <?php if (isset($fe['gia_moi_dem'])): ?><div class="adm-field-error"><?= h($fe['gia_moi_dem']) ?></div><?php endif; ?>
                    <div class="adm-help">Giá niêm yết tham khảo, không phải xác nhận còn phòng.</div>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="Amenities">Tiện nghi</label>
                    <textarea class="form-control <?= isset($fe['tien_nghi']) ? 'is-invalid' : '' ?>" id="Amenities" name="Amenities" rows="3"><?= h($val['tien_nghi']) ?></textarea>
                    <?php if (isset($fe['tien_nghi'])): ?><div class="adm-field-error"><?= h($fe['tien_nghi']) ?></div><?php endif; ?>
                    <div class="adm-help">Liệt kê cách nhau bằng dấu phẩy, ví dụ: Wifi miễn phí, Ăn sáng buffet, Hồ bơi.</div>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="Description">Mô tả</label>
                    <textarea class="form-control <?= isset($fe['mo_ta']) ? 'is-invalid' : '' ?>" id="Description" name="Description" rows="3" maxlength="3000"><?= h($val['mo_ta']) ?></textarea>
                    <?php if (isset($fe['mo_ta'])): ?><div class="adm-field-error"><?= h($fe['mo_ta']) ?></div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="adm-label" for="ImageURL">Link ảnh phòng</label>
                    <input class="form-control <?= isset($fe['anh_dai_dien']) ? 'is-invalid' : '' ?>" id="ImageURL" name="ImageURL" maxlength="500" inputmode="url" placeholder="https://…" value="<?= h($val['anh_dai_dien']) ?>">
                    <?php if (isset($fe['anh_dai_dien'])): ?><div class="adm-field-error"><?= h($fe['anh_dai_dien']) ?></div><?php endif; ?>
                    <div class="adm-help">Dán link ảnh: khi lưu, hệ thống tự tải ảnh về thư mục image/ của website.</div>
                </div>
            </div>
            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>?hotel_id=<?= (int)$view_id ?>">Hủy</a>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> <?= $is_edit ? 'Lưu thay đổi' : 'Thêm phòng' ?></button>
            </div>
        </form>
    </div>

<?php else: /* detail */
    $hs = $HOTEL_STATUS[$view_hotel['trang_thai']] ?? ['muted', (string)$view_hotel['trang_thai'], 'bi-dash-circle'];
    $img = safe_url($view_hotel['anh_dai_dien']); ?>
    <div class="adm-page-head">
        <div><h2><?= h($view_hotel['ten_khach_san']) ?></h2><p><?= h($view_hotel['ma_so']) ?> · <?= h($view_hotel['thanh_pho']) ?>, Miền <?= h($view_hotel['mien']) ?></p></div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>"><i class="bi bi-arrow-left"></i> Danh sách</a>
            <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>?action=edit&amp;id=<?= (int)$view_id ?>"><i class="bi bi-pencil-square"></i> Sửa khách sạn</a>
            <form method="post" action="<?= h($SELF) ?>" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="do" value="hotel_delete">
                <input type="hidden" name="id" value="<?= (int)$view_id ?>">
                <input type="hidden" name="from" value="detail">
                <button type="submit" class="adm-btn adm-btn-outline-danger" data-adm-confirm="Xóa khách sạn này cùng toàn bộ loại phòng của nó? Nếu đã có yêu cầu đặt phòng, hệ thống chỉ chuyển sang Ngừng hoạt động. Bạn có chắc chắn muốn xóa" data-adm-name="<?= h($view_hotel['ten_khach_san']) ?>"><i class="bi bi-trash"></i> Xóa</button>
            </form>
            <a class="adm-btn adm-btn-add" href="<?= h($SELF) ?>?hotel_id=<?= (int)$view_id ?>&amp;room=add"><i class="bi bi-plus-lg"></i> Thêm phòng</a>
        </div>
    </div>

    <div class="adm-card">
        <div class="row g-4">
            <div class="col-md-4 col-lg-3">
                <?php if ($img): ?><img class="hotel-hero" src="<?= h($img) ?>" alt="Ảnh <?= h($view_hotel['ten_khach_san']) ?>"><?php else: ?><div class="hotel-hero hotel-hero-empty"><i class="bi bi-image"></i></div><?php endif; ?>
            </div>
            <div class="col-md-8 col-lg-9">
                <dl class="hotel-info row mb-0">
                    <div class="col-sm-6 col-lg-3"><dt>Hạng sao</dt><dd><span class="hotel-stars" aria-label="<?= (int)$view_hotel['so_sao'] ?> sao"><?= str_repeat('★', (int)$view_hotel['so_sao']) ?></span></dd></div>
                    <div class="col-sm-6 col-lg-3"><dt>Trạng thái</dt><dd><?= adm_badge($hs[0], $hs[1], $hs[2]) ?></dd></div>
                    <div class="col-sm-6 col-lg-3"><dt>Điện thoại</dt><dd><?= $view_hotel['so_dien_thoai_lien_he'] ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $view_hotel['so_dien_thoai_lien_he'])) . '">' . h($view_hotel['so_dien_thoai_lien_he']) . '</a>' : '—' ?></dd></div>
                    <div class="col-sm-6 col-lg-3"><dt>Email</dt><dd><?= $view_hotel['email_lien_he'] ? '<a href="mailto:' . h($view_hotel['email_lien_he']) . '">' . h($view_hotel['email_lien_he']) . '</a>' : '—' ?></dd></div>
                    <div class="col-12"><dt>Địa chỉ</dt><dd><?= h($view_hotel['dia_chi']) ?>, <?= h($view_hotel['thanh_pho']) ?></dd></div>
                    <div class="col-12"><dt>Mô tả</dt><dd><?= $view_hotel['mo_ta'] ? nl2br(h($view_hotel['mo_ta'])) : '—' ?></dd></div>
                    <div class="col-sm-6"><dt>Yêu cầu đặt phòng</dt><dd><?= $booking_count ?> yêu cầu<?php if ($booking_count > 0): ?> · <a href="admin_hotel_bookings.php?hotel_id=<?= (int)$view_id ?>">Xem danh sách</a><?php endif; ?></dd></div>
                    <div class="col-sm-6"><dt>Cập nhật lần cuối</dt><dd><?= h($view_hotel['ngay_cap_nhat'] ? date('d/m/Y H:i', strtotime($view_hotel['ngay_cap_nhat'])) : '—') ?></dd></div>
                </dl>
            </div>
        </div>
    </div>

    <div class="adm-card p-0">
        <div class="hotel-section-head">
            <h3><i class="bi bi-door-open"></i> Loại phòng (<?= count($rooms) ?>)</h3>
            <a class="adm-btn adm-btn-add adm-btn-sm" href="<?= h($SELF) ?>?hotel_id=<?= (int)$view_id ?>&amp;room=add"><i class="bi bi-plus-lg"></i> Thêm phòng</a>
        </div>
        <div class="adm-table-wrap mt-3">
            <table class="adm-table">
                <thead><tr><th>Ảnh</th><th>Loại phòng</th><th>Sức chứa</th><th class="col-num">Giá / đêm</th><th>Tiện nghi</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead>
                <tbody>
                <?php if (!$rooms): ?>
                    <tr><td colspan="7"><div class="adm-empty"><i class="bi bi-inbox"></i><strong>Khách sạn chưa có loại phòng nào</strong>Nhấn “Thêm phòng” để tạo loại phòng đầu tiên.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($rooms as $rm):
                    $rs = $ROOM_STATUS[$rm['trang_thai']] ?? ['muted', (string)$rm['trang_thai'], 'bi-dash-circle'];
                    $rimg = safe_url($rm['anh_dai_dien']);
                    $am = norm_amenities((string)$rm['tien_nghi']); ?>
                    <tr>
                        <td><?php if ($rimg): ?><img class="hotel-room-thumb" src="<?= h($rimg) ?>" alt="Ảnh <?= h($rm['ten_loai_phong']) ?>" loading="lazy"><?php else: ?><span class="hotel-room-thumb adm-thumb-empty"><i class="bi bi-image"></i></span><?php endif; ?></td>
                        <td><div class="adm-cell-title"><?= h($rm['ten_loai_phong']) ?></div><div class="adm-cell-sub"><?= h($rm['ma_loai_phong']) ?></div><?php if ($rm['mo_ta']): ?><div class="adm-cell-sub adm-clamp"><?= h($rm['mo_ta']) ?></div><?php endif; ?></td>
                        <td><?= (int)$rm['suc_chua_nguoi_lon'] ?> người lớn<div class="adm-cell-sub"><?= (int)$rm['suc_chua_tre_em'] ?> trẻ em</div></td>
                        <td class="col-num"><?= h(money($rm['gia_moi_dem'])) ?></td>
                        <td style="min-width:200px"><?php foreach (array_slice($am, 0, 6) as $a): ?><span class="adm-chip"><?= h($a) ?></span><?php endforeach; ?><?php if (count($am) > 6): ?><span class="adm-chip">+<?= count($am) - 6 ?></span><?php endif; ?><?php if (!$am): ?><span class="text-muted">—</span><?php endif; ?></td>
                        <td><?= adm_badge($rs[0], $rs[1], $rs[2]) ?></td>
                        <td class="col-actions"><div class="adm-actions">
                            <a class="adm-icon-btn edit" title="Sửa phòng" aria-label="Sửa phòng <?= h($rm['ten_loai_phong']) ?>" href="<?= h($SELF) ?>?hotel_id=<?= (int)$view_id ?>&amp;room=<?= (int)$rm['ma_phong_khach_san'] ?>"><i class="bi bi-pencil-square"></i></a>
                            <form method="post" action="<?= h($SELF) ?>">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="do" value="room_delete">
                                <input type="hidden" name="hotel_id" value="<?= (int)$view_id ?>">
                                <input type="hidden" name="room_id" value="<?= (int)$rm['ma_phong_khach_san'] ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa phòng" aria-label="Xóa phòng <?= h($rm['ten_loai_phong']) ?>" data-adm-confirm="<?= (int)$rm['bk_cnt'] > 0 ? 'Phòng này đã có ' . (int)$rm['bk_cnt'] . ' yêu cầu đặt phòng nên sẽ chỉ được chuyển sang Đã đóng. Bạn có chắc chắn muốn xóa' : 'Bạn có chắc chắn muốn xóa phòng' ?>" data-adm-name="<?= h($rm['ten_loai_phong']) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot"><span>Giá phòng chỉ mang tính tham khảo; còn phòng hay không do nhân viên xác nhận với khách sạn.</span></div>
    </div>
<?php endif; ?>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
