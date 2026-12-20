<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khuyến mãi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .b-xt { display: flex; gap: .9rem; align-items: stretch; border: 1px dashed #CBD5E1; border-radius: 12px; padding: .7rem; background: #F8FAFC; }
        .b-xt-anh { flex: 0 0 150px; height: 94px; border-radius: 10px; overflow: hidden; background: #E2E8F0; display: flex; align-items: center; justify-content: center; color: #94A3B8; font-size: .8rem; }
        .b-xt-anh img { width: 100%; height: 100%; object-fit: cover; }
        .b-xt-chu { display: flex; flex-direction: column; gap: .15rem; min-width: 0; justify-content: center; }
        .b-xt-chu strong { color: #0F172A; overflow-wrap: anywhere; } .b-xt-chu > span { color: #475569; font-size: .88rem; overflow-wrap: anywhere; }
        .b-xt-chu em { font-style: normal; font-weight: 700; color: #EA580C; font-size: .88rem; }
        .b-xt-chu small { color: #64748B; } .b-xt-chu code { color: #00558F; word-break: break-all; }
        @media (max-width: 575.98px) { .b-xt { flex-direction: column; } .b-xt-anh { flex-basis: auto; height: 130px; } }
    </style>
</head>
<body>
<?php $adm_title = 'Banner & mã giảm giá'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">
    <div class="adm-page-head">
        <div><h2>Khuyến mãi</h2><p>Banner "Deal hot" ở trang chủ và mã giảm giá áp dụng khi đặt tour.</p></div>
        <div class="adm-head-actions">
            <?php if ($tab === 'banner'): ?><button type="button" class="adm-btn adm-btn-add" id="btnThemBanner"><i class="bi bi-plus-lg"></i> Thêm banner</button>
            <?php else: ?><button type="button" class="adm-btn adm-btn-add" id="btnThemVoucher"><i class="bi bi-plus-lg"></i> Thêm mã giảm giá</button><?php endif; ?>
        </div>
    </div>
    <?php if (isset($errors['_form'])): ?><div class="adm-alert-error"><?= e($errors['_form']) ?></div><?php endif; ?>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link<?= $tab === 'banner' ? ' active' : '' ?>" href="admin_khuyen_mai.php?tab=banner">Banner Deal hot (<?= count($banner) ?>)</a></li>
        <li class="nav-item"><a class="nav-link<?= $tab === 'voucher' ? ' active' : '' ?>" href="admin_khuyen_mai.php?tab=voucher">Mã giảm giá (<?= count($voucher) ?>)</a></li>
    </ul>

    <?php if ($tab === 'banner'): ?>
    <div class="adm-card p-0"><div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Ảnh</th><th>Tiêu đề</th><th>Thời gian hiển thị</th><th class="col-num">Thứ tự</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$banner): ?><tr><td colspan="6"><div class="adm-empty"><i class="bi bi-images"></i><strong>Chưa có banner</strong>Trang chủ sẽ ẩn khối Deal hot khi không có banner nào đang hiển thị.</div></td></tr><?php endif; ?>
        <?php foreach ($banner as $b):
            [$nd_dich, $ok_dich] = $nhan_dich($b['duong_dan']); $url_dich = $ok_dich ? banner_lien_ket_hop_le($b['duong_dan']) : '';
            $hieu_luc = (int)$b['trang_thai'] === 1 && (!$b['ngay_bat_dau'] || $b['ngay_bat_dau'] <= date('Y-m-d H:i:s')) && (!$b['ngay_ket_thuc'] || $b['ngay_ket_thuc'] > date('Y-m-d H:i:s')); ?>
            <tr>
                <td><img src="<?= e($b['anh']) ?>" alt="" width="96" height="48" style="object-fit:cover;border-radius:8px;"></td>
                <td><span class="adm-cell-title"><?= e($b['tieu_de']) ?></span><br><span class="adm-cell-sub"><i class="bi bi-link-45deg"></i> Dẫn đến: <?= e($nd_dich) ?></span><?php if (!$ok_dich): ?> <?= adm_badge('danger', 'Liên kết lỗi', 'bi-exclamation-triangle') ?><?php elseif ($url_dich !== ''): ?> <a class="small" href="<?= e($url_dich) ?>" target="_blank" rel="noopener">Mở thử</a><?php endif; ?></td>
                <td class="small"><?= $b['ngay_bat_dau'] ? e(date('d/m/Y H:i', strtotime($b['ngay_bat_dau']))) : 'Ngay' ?> → <?= $b['ngay_ket_thuc'] ? e(date('d/m/Y H:i', strtotime($b['ngay_ket_thuc']))) : 'Không giới hạn' ?></td>
                <td class="col-num"><?= (int)$b['thu_tu'] ?></td>
                <td><?= $hieu_luc ? adm_badge('success', 'Đang hiển thị') : ((int)$b['trang_thai'] === 1 ? adm_badge('warning', 'Ngoài thời gian') : adm_badge('muted', 'Đã tắt')) ?></td>
                <td class="col-actions"><div class="adm-actions">
                    <button type="button" class="adm-icon-btn edit js-sua-banner" aria-label="Sửa banner" title="Sửa"
                        data-b='<?= e(json_encode(['id' => (int)$b['ma_banner'], 'tieu_de' => $b['tieu_de'], 'phu_de' => $b['phu_de'], 'anh' => $b['anh'], 'duong_dan' => $b['duong_dan'], 'dich' => banner_lien_ket_phan_tich($b['duong_dan']), 'nhan_nut' => $b['nhan_nut'], 'thu_tu' => (int)$b['thu_tu'], 'bd' => $dt_local($b['ngay_bat_dau']), 'kt' => $dt_local($b['ngay_ket_thuc']), 'tt' => (int)$b['trang_thai']], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil-square"></i></button>
                    <form method="post" action="admin_khuyen_mai.php?tab=banner"><?= csrf_field() ?><input type="hidden" name="action" value="banner_xoa"><input type="hidden" name="id" value="<?= (int)$b['ma_banner'] ?>">
                        <button type="submit" class="adm-icon-btn delete" aria-label="Xóa banner" title="Xóa" data-adm-confirm="Bạn có chắc chắn muốn xóa banner" data-adm-name="<?= e($b['tieu_de']) ?>"><i class="bi bi-trash"></i></button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></div>

    <div class="modal fade" id="bannerModal" tabindex="-1" aria-labelledby="bannerTieuDe" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="post" action="admin_khuyen_mai.php?tab=banner" style="border-radius:16px;" novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="banner_luu"><input type="hidden" name="id" id="b-id" value="<?= $o('id', '0') ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="bannerTieuDe">Thêm banner</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-12"><label class="adm-label required" for="b-tieu-de">Tiêu đề</label><input class="form-control<?= isset($errors['tieu_de']) ? ' is-invalid' : '' ?>" id="b-tieu-de" name="tieu_de" maxlength="150" value="<?= $o('tieu_de') ?>" required><?= $loi('tieu_de') ?></div>
                <div class="col-12"><label class="adm-label" for="b-phu-de">Phụ đề</label><input class="form-control<?= isset($errors['phu_de']) ? ' is-invalid' : '' ?>" id="b-phu-de" name="phu_de" maxlength="255" value="<?= $o('phu_de') ?>"><?= $loi('phu_de') ?></div>
                <div class="col-12"><label class="adm-label required" for="b-anh">Ảnh banner (dán link, tự tải về thư mục image/)</label><input class="form-control<?= isset($errors['anh']) ? ' is-invalid' : '' ?>" id="b-anh" name="anh" maxlength="500" value="<?= $o('anh') ?>" placeholder="https://..." required><?= $loi('anh') ?></div>
                <div class="col-md-8">
                    <label class="adm-label required" for="b-dich">Khi bấm banner, chuyển đến</label>
                    <select class="form-select<?= isset($errors['loai_dich']) ? ' is-invalid' : '' ?>" id="b-dich" name="loai_dich" required>
                        <option value="">— Chọn nơi banner dẫn đến —</option>
                        <?php foreach (BANNER_DICH as $k => $nhan): ?><option value="<?= e($k) ?>"<?= (($old['loai_dich'] ?? '') === $k) ? ' selected' : '' ?>><?= e($nhan) ?></option><?php endforeach; ?>
                    </select><?= $loi('loai_dich') ?>
                    <div class="mt-2 b-dich-con" data-loai="mien" hidden>
                        <select class="form-select<?= isset($errors['dich_mien']) ? ' is-invalid' : '' ?>" id="b-dich-mien" name="dich_mien" aria-label="Vùng miền">
                            <option value="">— Chọn vùng miền —</option>
                            <?php foreach (BANNER_MIEN as $m): ?><option value="<?= e($m) ?>"<?= (($old['dich_mien'] ?? '') === $m) ? ' selected' : '' ?>>Miền <?= e($m) ?></option><?php endforeach; ?>
                        </select><?= $loi('dich_mien') ?>
                    </div>
                    <div class="mt-2 b-dich-con" data-loai="diem_den" hidden>
                        <select class="form-select<?= isset($errors['dich_diem_den']) ? ' is-invalid' : '' ?>" id="b-dich-diem-den" name="dich_diem_den" aria-label="Điểm đến">
                            <option value="">— Chọn điểm đến —</option>
                            <?php foreach ($ds_diem_den as $r): ?><option value="<?= (int)$r['ma_diem_den'] ?>"<?= ((string)($old['dich_diem_den'] ?? '') === (string)$r['ma_diem_den']) ? ' selected' : '' ?>><?= e($r['ten_diem_den']) ?> (Miền <?= e($r['mien']) ?>)</option><?php endforeach; ?>
                        </select><?= $loi('dich_diem_den') ?>
                    </div>
                    <div class="mt-2 b-dich-con" data-loai="nhom" hidden>
                        <select class="form-select<?= isset($errors['dich_nhom']) ? ' is-invalid' : '' ?>" id="b-dich-nhom" name="dich_nhom" aria-label="Nhóm tour">
                            <option value="">— Chọn nhóm tour —</option>
                            <?php foreach ($ds_nhom as $r): ?><option value="<?= e($r['ma_ngan']) ?>"<?= (($old['dich_nhom'] ?? '') === $r['ma_ngan']) ? ' selected' : '' ?>><?= e($r['ten_nhom']) ?></option><?php endforeach; ?>
                        </select><?= $loi('dich_nhom') ?>
                    </div>
                    <div class="mt-2 b-dich-con" data-loai="tour" hidden>
                        <select class="form-select<?= isset($errors['dich_tour']) ? ' is-invalid' : '' ?>" id="b-dich-tour" name="dich_tour" aria-label="Tour">
                            <option value="">— Chọn tour —</option>
                            <?php foreach ($ds_tour as $r): ?><option value="<?= (int)$r['ma_tour'] ?>"<?= ((string)($old['dich_tour'] ?? '') === (string)$r['ma_tour']) ? ' selected' : '' ?>><?= e($r['ten_tour']) ?></option><?php endforeach; ?>
                        </select><?= $loi('dich_tour') ?>
                    </div>
                    <div class="mt-2 b-dich-con" data-loai="tuy_chinh" hidden>
                        <input class="form-control<?= isset($errors['dich_tuy_chinh']) ? ' is-invalid' : '' ?>" id="b-dich-tuy-chinh" name="dich_tuy_chinh" maxlength="490" value="<?= $o('dich_tuy_chinh') ?>" placeholder="https://... hoặc tên trang, ví dụ news.php" aria-label="Đường dẫn tùy chỉnh"><?= $loi('dich_tuy_chinh') ?>
                    </div>
                    <div class="adm-help" id="b-goi-y"></div>
                </div>
                <div class="col-md-4"><label class="adm-label" for="b-nut">Chữ trên nút</label><input class="form-control" id="b-nut" name="nhan_nut" maxlength="60" value="<?= $o('nhan_nut') ?>"><?= $loi('nhan_nut') ?></div>
                <div class="col-md-4"><label class="adm-label" for="b-bd">Bắt đầu</label><input type="datetime-local" class="form-control<?= isset($errors['ngay_bat_dau']) ? ' is-invalid' : '' ?>" id="b-bd" name="ngay_bat_dau" value="<?= $o('ngay_bat_dau') ?>"><?= $loi('ngay_bat_dau') ?></div>
                <div class="col-md-4"><label class="adm-label" for="b-kt">Kết thúc</label><input type="datetime-local" class="form-control<?= isset($errors['ngay_ket_thuc']) ? ' is-invalid' : '' ?>" id="b-kt" name="ngay_ket_thuc" value="<?= $o('ngay_ket_thuc') ?>"><?= $loi('ngay_ket_thuc') ?></div>
                <div class="col-md-2"><label class="adm-label" for="b-thu-tu">Thứ tự</label><input type="number" class="form-control" id="b-thu-tu" name="thu_tu" min="0" max="999" value="<?= $o('thu_tu', '0') ?>"><?= $loi('thu_tu') ?></div>
                <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="b-tt" name="trang_thai" value="1"<?= (!$old || !empty($old['trang_thai'])) ? ' checked' : '' ?>><label class="form-check-label" for="b-tt">Hiển thị</label></div></div>

                <div class="col-12">
                    <div class="adm-label mb-1">Xem trước</div>
                    <div class="b-xt" id="b-xt">
                        <div class="b-xt-anh"><img id="b-xt-anh" alt="" hidden><span id="b-xt-anh-trong">Chưa có ảnh</span></div>
                        <div class="b-xt-chu">
                            <strong id="b-xt-tieu-de">Tiêu đề banner</strong>
                            <span id="b-xt-phu-de"></span>
                            <em id="b-xt-nut" hidden></em>
                            <small>Dẫn đến: <code id="b-xt-url">chưa chọn</code> <a id="b-xt-mo" href="#" target="_blank" rel="noopener" hidden>Mở thử</a></small>
                        </div>
                    </div>
                </div>
            </div></div>
            <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button><button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu</button></div>
        </form></div></div>

    <?php else: ?>
    <div class="adm-card p-0"><div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Mã</th><th>Chương trình</th><th>Giảm</th><th>Đơn tối thiểu</th><th>Hiệu lực</th><th class="col-num">Đã dùng</th><th>Trạng thái</th><th class="col-actions">Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($voucher as $r): $con = (int)$r['trang_thai'] === 1 && $r['ngay_bat_dau'] <= date('Y-m-d H:i:s') && $r['ngay_ket_thuc'] > date('Y-m-d H:i:s') && (int)$r['da_dung'] < (int)$r['so_luong']; ?>
            <tr>
                <td><code class="fw-bold"><?= e($r['ma_so']) ?></code></td>
                <td><span class="adm-cell-title"><?= e($r['ten_ma']) ?></span><?php if ($r['ma_so'] === 'WELCOME'): ?><br><span class="adm-cell-sub">Tự tặng khi đăng ký (<?= (int)$r['so_phieu'] ?> người đã nhận)</span><?php elseif ((int)$r['cong_khai'] === 1): ?><br><span class="adm-cell-sub"><i class="bi bi-megaphone-fill"></i> Công khai · <?= (int)$r['so_phieu'] ?> khách đã lưu vào ví</span><?php endif; ?></td>
                <td><?= $r['loai_giam'] === 'phan_tram' ? (int)$r['gia_tri'] . '%' : number_format((float)$r['gia_tri'], 0, ',', '.') . 'đ' ?></td>
                <td><?= (float)$r['don_toi_thieu'] > 0 ? number_format((float)$r['don_toi_thieu'], 0, ',', '.') . 'đ' : '—' ?></td>
                <td class="small"><?= e(date('d/m/Y', strtotime($r['ngay_bat_dau']))) ?> → <?= e(date('d/m/Y', strtotime($r['ngay_ket_thuc']))) ?></td>
                <td class="col-num"><?= (int)$r['da_dung'] ?> / <?= (int)$r['so_luong'] ?></td>
                <td><?= $con ? adm_badge('success', 'Đang chạy') : ((int)$r['trang_thai'] === 1 ? adm_badge('warning', 'Hết hạn / hết lượt') : adm_badge('muted', 'Đã tắt')) ?></td>
                <td class="col-actions"><div class="adm-actions">
                    <button type="button" class="adm-icon-btn edit js-sua-voucher" aria-label="Sửa mã" title="Sửa"
                        data-v='<?= e(json_encode(['id' => (int)$r['ma_giam_gia'], 'ma_so' => $r['ma_so'], 'ten_ma' => $r['ten_ma'], 'loai_giam' => $r['loai_giam'], 'gia_tri' => (int)$r['gia_tri'], 'don_toi_thieu' => (int)$r['don_toi_thieu'], 'so_luong' => (int)$r['so_luong'], 'da_dung' => (int)$r['da_dung'], 'bd' => $dt_local($r['ngay_bat_dau']), 'kt' => $dt_local($r['ngay_ket_thuc']), 'tt' => (int)$r['trang_thai'], 'ck' => (int)$r['cong_khai']], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil-square"></i></button>
                    <form method="post" action="admin_khuyen_mai.php?tab=voucher"><?= csrf_field() ?><input type="hidden" name="action" value="voucher_xoa"><input type="hidden" name="id" value="<?= (int)$r['ma_giam_gia'] ?>">
                        <button type="submit" class="adm-icon-btn delete" aria-label="Xóa mã" title="Xóa" data-adm-confirm="Bạn có chắc chắn muốn xóa mã giảm giá" data-adm-name="<?= e($r['ma_so']) ?>"><i class="bi bi-trash"></i></button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></div>

    <div class="modal fade" id="voucherModal" tabindex="-1" aria-labelledby="voucherTieuDe" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="post" action="admin_khuyen_mai.php?tab=voucher" style="border-radius:16px;" novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="voucher_luu"><input type="hidden" name="id" id="v-id" value="<?= $o('id', '0') ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="voucherTieuDe">Thêm mã giảm giá</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-md-4"><label class="adm-label required" for="v-ma">Mã (chữ HOA + số)</label><input class="form-control text-uppercase<?= isset($errors['ma_so']) ? ' is-invalid' : '' ?>" id="v-ma" name="ma_so" maxlength="20" value="<?= $o('ma_so') ?>" autocomplete="off" required><?= $loi('ma_so') ?></div>
                <div class="col-md-8"><label class="adm-label required" for="v-ten">Tên chương trình</label><input class="form-control<?= isset($errors['ten_ma']) ? ' is-invalid' : '' ?>" id="v-ten" name="ten_ma" maxlength="100" value="<?= $o('ten_ma') ?>" required><?= $loi('ten_ma') ?></div>
                <div class="col-md-4"><label class="adm-label required" for="v-loai">Loại giảm</label><select class="form-select" id="v-loai" name="loai_giam"><option value="so_tien"<?= ($old['loai_giam'] ?? 'so_tien') === 'so_tien' ? ' selected' : '' ?>>Số tiền cố định (đ)</option><option value="phan_tram"<?= ($old['loai_giam'] ?? '') === 'phan_tram' ? ' selected' : '' ?>>Phần trăm (%)</option></select><?= $loi('loai_giam') ?></div>
                <div class="col-md-4"><label class="adm-label required" for="v-gt">Giá trị giảm</label><input type="number" class="form-control<?= isset($errors['gia_tri']) ? ' is-invalid' : '' ?>" id="v-gt" name="gia_tri" min="1" value="<?= $o('gia_tri') ?>" required><?= $loi('gia_tri') ?></div>
                <div class="col-md-4"><label class="adm-label" for="v-min">Đơn tối thiểu (đ)</label><input type="number" class="form-control<?= isset($errors['don_toi_thieu']) ? ' is-invalid' : '' ?>" id="v-min" name="don_toi_thieu" min="0" value="<?= $o('don_toi_thieu', '0') ?>"><?= $loi('don_toi_thieu') ?></div>
                <div class="col-md-4"><label class="adm-label required" for="v-sl">Số lượng mã</label><input type="number" class="form-control<?= isset($errors['so_luong']) ? ' is-invalid' : '' ?>" id="v-sl" name="so_luong" min="1" max="1000000" value="<?= $o('so_luong', '100') ?>" required><?= $loi('so_luong') ?></div>
                <div class="col-md-4"><label class="adm-label required" for="v-bd">Bắt đầu</label><input type="datetime-local" class="form-control<?= isset($errors['ngay_bat_dau']) ? ' is-invalid' : '' ?>" id="v-bd" name="ngay_bat_dau" value="<?= $o('ngay_bat_dau', date('Y-m-d\T00:00')) ?>" required><?= $loi('ngay_bat_dau') ?></div>
                <div class="col-md-4"><label class="adm-label required" for="v-kt">Kết thúc</label><input type="datetime-local" class="form-control<?= isset($errors['ngay_ket_thuc']) ? ' is-invalid' : '' ?>" id="v-kt" name="ngay_ket_thuc" value="<?= $o('ngay_ket_thuc', date('Y-m-d\T23:59', strtotime('+30 days'))) ?>" required><?= $loi('ngay_ket_thuc') ?></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="v-ck" name="cong_khai" value="1"<?= (!$old || !empty($old['cong_khai'])) ? ' checked' : '' ?>><label class="form-check-label" for="v-ck">Công khai: hiện thông báo mời khách lưu mã vào ví khi vào website (mã vẫn nhập tay được dù không công khai)</label></div></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="v-tt" name="trang_thai" value="1"<?= (!$old || !empty($old['trang_thai'])) ? ' checked' : '' ?>><label class="form-check-label" for="v-tt">Đang bật</label></div></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Hủy</button><button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu</button></div>
        </form></div></div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    function g(id) { return document.getElementById(id); }
    function xoaLoi(m) { m.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); }); m.querySelectorAll('.adm-field-error').forEach(function (x) { x.remove(); }); }
    var bm = g('bannerModal');
    if (bm) {
        var mb = new bootstrap.Modal(bm);
        var dich = g('b-dich');
        var subs = { mien: 'b-dich-mien', diem_den: 'b-dich-diem-den', nhom: 'b-dich-nhom', tour: 'b-dich-tour', tuy_chinh: 'b-dich-tuy-chinh' };
        var goiY = {
            flash_sale: 'Banner này được thay bằng các thẻ tour giờ chót còn hạn ở trang chủ; hết ưu đãi thì tự ẩn.',
            tuy_chinh: 'Chỉ dùng khi cần. Nhập địa chỉ http(s):// đầy đủ hoặc tên trang có thật trong website (vd. news.php, list_tours.php?mien=Nam).',
            tour: 'Banner mở trang chi tiết của đúng tour đã chọn.'
        };
        /* Địa chỉ hiển thị trong phần xem trước (giống quy tắc máy chủ; máy chủ vẫn kiểm tra lại khi lưu) */
        function urlDich() {
            var l = dich.value, v = function (id) { return g(id).value.trim(); };
            if (l === 'trang_chu') { return 'index.php'; }
            if (l === 'tat_ca_tour') { return 'list_tours.php'; }
            if (l === 'flash_sale') { return 'index.php#flash-sale-section'; }
            if (l === 'khuyen_mai') { return 'list_tours.php?khuyen_mai=1'; }
            if (l === 'tin_tuc') { return 'news.php'; }
            if (l === 'mien') { return v(subs.mien) ? 'list_tours.php?mien=' + encodeURIComponent(v(subs.mien)) : ''; }
            if (l === 'diem_den') { return v(subs.diem_den) ? 'list_tours.php?diem_den=' + v(subs.diem_den) : ''; }
            if (l === 'nhom') { return v(subs.nhom) ? 'list_tours.php?nhom=' + v(subs.nhom) : ''; }
            if (l === 'tour') { return v(subs.tour) ? 'detail.php?id=' + v(subs.tour) : ''; }
            if (l === 'tuy_chinh') { return v(subs.tuy_chinh); }
            return '';
        }
        function capNhat() {
            bm.querySelectorAll('.b-dich-con').forEach(function (x) { x.hidden = x.getAttribute('data-loai') !== dich.value; });
            g('b-goi-y').textContent = goiY[dich.value] || '';
            var anh = g('b-anh').value.trim(), im = g('b-xt-anh');
            if (/^(https?:\/\/|image\/)/i.test(anh)) { im.src = anh; im.hidden = false; g('b-xt-anh-trong').hidden = true; } else { im.hidden = true; g('b-xt-anh-trong').hidden = false; }
            g('b-xt-tieu-de').textContent = g('b-tieu-de').value.trim() || 'Tiêu đề banner';
            g('b-xt-phu-de').textContent = g('b-phu-de').value.trim();
            var nut = g('b-nut').value.trim(); g('b-xt-nut').textContent = nut ? nut + ' →' : ''; g('b-xt-nut').hidden = !nut;
            var u = urlDich(); g('b-xt-url').textContent = u || 'chưa chọn';
            var mo = g('b-xt-mo'); mo.hidden = !u; if (u) { mo.href = u; }
        }
        g('b-xt-anh').addEventListener('error', function () { this.hidden = true; g('b-xt-anh-trong').hidden = false; });
        ['b-tieu-de', 'b-phu-de', 'b-anh', 'b-nut'].forEach(function (i) { g(i).addEventListener('input', capNhat); });
        dich.addEventListener('change', capNhat);
        Object.keys(subs).forEach(function (k) { g(subs[k]).addEventListener('input', capNhat); g(subs[k]).addEventListener('change', capNhat); });
        function datDich(l, gt) {
            dich.value = l || '';
            Object.keys(subs).forEach(function (k) { g(subs[k]).value = (k === l) ? (gt || '') : ''; });
            capNhat();
        }
        g('btnThemBanner').addEventListener('click', function () {
            xoaLoi(bm); g('bannerTieuDe').textContent = 'Thêm banner'; g('b-id').value = '0';
            ['b-tieu-de', 'b-phu-de', 'b-anh', 'b-nut', 'b-bd', 'b-kt'].forEach(function (i) { g(i).value = ''; });
            g('b-thu-tu').value = '0'; g('b-tt').checked = true; datDich('', ''); mb.show();
        });
        document.querySelectorAll('.js-sua-banner').forEach(function (b) {
            b.addEventListener('click', function () {
                var d = JSON.parse(b.getAttribute('data-b')); xoaLoi(bm);
                g('bannerTieuDe').textContent = 'Sửa banner'; g('b-id').value = d.id; g('b-tieu-de').value = d.tieu_de || ''; g('b-phu-de').value = d.phu_de || '';
                g('b-anh').value = d.anh || ''; g('b-nut').value = d.nhan_nut || ''; g('b-bd').value = d.bd || ''; g('b-kt').value = d.kt || '';
                g('b-thu-tu').value = d.thu_tu; g('b-tt').checked = d.tt === 1;
                datDich(d.dich ? d.dich.loai : '', d.dich ? d.dich.gia_tri : ''); mb.show();
            });
        });
        capNhat();
        <?php if ($mo_modal === 'banner'): ?>g('bannerTieuDe').textContent = g('b-id').value !== '0' ? 'Sửa banner' : 'Thêm banner'; capNhat(); mb.show();<?php endif; ?>
    }
    var vm = g('voucherModal');
    if (vm) {
        var mv = new bootstrap.Modal(vm);
        function khoaMa(khoa) { g('v-ma').readOnly = khoa; }
        g('btnThemVoucher').addEventListener('click', function () {
            xoaLoi(vm); g('voucherTieuDe').textContent = 'Thêm mã giảm giá'; g('v-id').value = '0'; khoaMa(false);
            g('v-ma').value = ''; g('v-ten').value = ''; g('v-loai').value = 'so_tien'; g('v-gt').value = ''; g('v-min').value = '0'; g('v-sl').value = '100'; g('v-sl').min = '1'; g('v-tt').checked = true; g('v-ck').checked = true; mv.show();
        });
        document.querySelectorAll('.js-sua-voucher').forEach(function (b) {
            b.addEventListener('click', function () {
                var d = JSON.parse(b.getAttribute('data-v')); xoaLoi(vm);
                g('voucherTieuDe').textContent = 'Sửa mã ' + d.ma_so; g('v-id').value = d.id; khoaMa(true);
                g('v-ma').value = d.ma_so; g('v-ten').value = d.ten_ma; g('v-loai').value = d.loai_giam; g('v-gt').value = d.gia_tri; g('v-min').value = d.don_toi_thieu;
                g('v-sl').value = d.so_luong; g('v-sl').min = Math.max(1, d.da_dung); g('v-bd').value = d.bd; g('v-kt').value = d.kt; g('v-tt').checked = d.tt === 1; g('v-ck').checked = d.ck === 1; mv.show();
            });
        });
        g('v-ma').addEventListener('input', function () { this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
        <?php if ($mo_modal === 'voucher'): ?>g('voucherTieuDe').textContent = g('v-id').value !== '0' ? 'Sửa mã giảm giá' : 'Thêm mã giảm giá'; khoaMa(g('v-id').value !== '0'); mv.show();<?php endif; ?>
    }
})();
</script>
</body>
</html>
