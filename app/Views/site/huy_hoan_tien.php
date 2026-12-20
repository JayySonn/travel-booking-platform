<?php
site_dau($tieu_de_trang, 'Gửi yêu cầu hủy đơn đã thanh toán.');
?>
<section class="ds-hero tc-hero-nho"><div class="container"><h1><?= e($tieu_de_trang) ?></h1><p class="mb-0 opacity-75">Đơn #<?= (int)$ma_don ?> · <?= e($don['ten_dich_vu']) ?></p></div></section>
<div class="container tc-trang" style="max-width:820px;">
    <a href="<?= e($url_don) ?>" class="d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Quay lại đơn của tôi</a>

    <?php if ($loi !== ''): ?><div class="alert alert-danger" role="alert"><?= e($loi) ?></div><?php endif; ?>

    <div class="card mb-3"><div class="card-body">
        <h2 class="h5 mb-3">Thông tin đơn</h2>
        <dl class="row mb-0">
            <dt class="col-sm-4 fw-normal text-muted"><?= e($cfg['dich_vu']) ?></dt><dd class="col-sm-8"><?= e($don['ten_dich_vu']) ?></dd>
            <dt class="col-sm-4 fw-normal text-muted"><?= e($cfg['nhan_ngay']) ?></dt><dd class="col-sm-8"><?= e($ngay_di ?: 'Chưa có') ?><?php if ($du_kien['ngay_con_lai'] !== null && $du_kien['ngay_con_lai'] >= 0): ?> (còn <?= (int)$du_kien['ngay_con_lai'] ?> ngày)<?php endif; ?></dd>
            <dt class="col-sm-4 fw-normal text-muted">Đã thanh toán</dt><dd class="col-sm-8"><strong><?= e($tien($du_kien['da_thanh_toan'])) ?></strong> (<?= e($don['phuong_thuc_thanh_toan'] ?: 'Tiền mặt') ?>)</dd>
        </dl>
    </div></div>

    <?php if ($yc): $nhan = YC_NHAN[$yc['trang_thai']] ?? [$yc['trang_thai'], 'muted', '']; ?>
        <div class="card mb-3"><div class="card-body">
            <h2 class="h5 mb-2">Yêu cầu hủy của bạn</h2>
            <p class="mb-1"><strong><?= e($nhan[0]) ?></strong> · gửi lúc <?= e(date('H:i d/m/Y', strtotime((string)$yc['ngay_tao']))) ?></p>
            <?php if ($yc['trang_thai'] === YC_CHO_DUYET): ?><p class="mb-0 text-muted">Hoàn dự kiến <?= e($tien($yc['so_tien_du_kien'])) ?> (<?= (int)$yc['phan_tram_chinh_sach'] ?>%). Nhân viên sẽ phản hồi qua email trong 1–2 ngày làm việc.</p>
            <?php elseif ($yc['trang_thai'] === YC_CHO_HOAN): ?><p class="mb-0 text-muted">Đã duyệt hủy. Số tiền hoàn <strong><?= e($tien($yc['so_tien_hoan'])) ?></strong> sẽ được chuyển trong 5–7 ngày làm việc.</p>
            <?php elseif ($yc['trang_thai'] === YC_DA_HOAN): ?><p class="mb-0 text-muted">Đã hoàn <strong><?= e($tien($yc['so_tien_hoan'])) ?></strong> (<?= e($yc['phuong_thuc_hoan']) ?><?= $yc['ma_giao_dich_hoan'] ? ', mã giao dịch ' . e($yc['ma_giao_dich_hoan']) : '' ?>).</p>
            <?php elseif ($yc['trang_thai'] === YC_KHONG_HOAN): ?><p class="mb-0 text-muted">Đơn đã hủy. Theo chính sách, trường hợp này không được hoàn tiền.</p>
            <?php elseif ($yc['trang_thai'] === YC_TU_CHOI): ?><p class="mb-0 text-muted">Yêu cầu chưa được chấp nhận. Lý do: <?= e($yc['ghi_chu_quan_tri']) ?></p><?php endif; ?>
        </div></div>
    <?php endif; ?>

    <?php if ($gui_duoc): ?>
        <div class="card mb-3"><div class="card-body">
            <h2 class="h5 mb-3">Chính sách hoàn tiền</h2>
            <table class="table table-sm mb-3">
                <thead><tr><th>Thời điểm hủy</th><th class="text-end">Hoàn</th></tr></thead>
                <tbody>
                    <?php
                    $dang_o = $du_kien['phan_tram'];
                    $moc = $cfg['moc'];   // [[ngày tối thiểu, %], ...] từ cao xuống thấp
                    $dong = [];
                    foreach ($moc as $i => [$ngay_min, $pt_moc]) {
                        $tren = $i > 0 ? $moc[$i - 1][0] : null;
                        $dong[] = [$tren === null ? 'Trước ngày sử dụng từ ' . $ngay_min . ' ngày trở lên' : 'Trước ngày sử dụng từ ' . $ngay_min . ' đến ' . ($tren - 1) . ' ngày', $pt_moc];
                    }
                    $dong[] = ['Dưới ' . end($moc)[0] . ' ngày (' . (end($moc)[0] * 24) . ' giờ) trước ngày sử dụng', 0];
                    foreach ($dong as [$mo_ta, $pt]): $la = ($pt === $dang_o); ?>
                        <tr<?= $la ? ' class="table-warning fw-semibold"' : '' ?>><td><?= e($mo_ta) ?><?= $la ? ' ← trường hợp của bạn' : '' ?></td><td class="text-end"><?= $pt ?>%</td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="mb-0">Nếu hủy hôm nay, bạn dự kiến được hoàn <strong class="fs-5 text-success"><?= e($tien($du_kien['so_tien'])) ?></strong> (<?= (int)$du_kien['phan_tram'] ?>% của <?= e($tien($du_kien['da_thanh_toan'])) ?>). Số tiền chính thức do nhân viên xác nhận khi duyệt<?= $loai === 've' ? ' (vé máy bay còn phụ thuộc điều kiện của hãng bay)' : '' ?>.</p>
        </div></div>

        <form method="post" action="huy_hoan_tien.php" class="card"><div class="card-body">
            <?= csrf_field() ?>
            <input type="hidden" name="don" value="<?= (int)$ma_don ?>">
            <input type="hidden" name="loai" value="<?= e($loai) ?>">
            <label for="ly_do" class="form-label fw-semibold">Lý do hủy</label>
            <textarea class="form-control mb-3" id="ly_do" name="ly_do" rows="3" maxlength="500" required placeholder="Ví dụ: Gia đình có việc đột xuất, không đi được"><?= e($ly_do) ?></textarea>
            <?php if ($la_vnpay): ?>
                <div class="alert alert-info py-2 mb-3"><i class="bi bi-info-circle"></i> Đơn thanh toán qua VNPay sẽ được hoàn về phương thức thanh toán ban đầu. Bạn không cần nhập tài khoản ngân hàng.</div>
            <?php else: ?>
                <fieldset class="mb-3">
                    <legend class="form-label fw-semibold fs-6">Tài khoản nhận hoàn tiền</legend>
                    <p class="text-muted small mb-2">Đơn này không thanh toán qua VNPay, vui lòng cung cấp tài khoản ngân hàng để chúng tôi chuyển khoản hoàn tiền.</p>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label for="ten_chu_tk_hoan" class="form-label">Tên chủ tài khoản</label>
                            <input class="form-control" type="text" id="ten_chu_tk_hoan" name="ten_chu_tk_hoan" maxlength="100" required value="<?= e($ten_chu_tk) ?>" placeholder="Ví dụ: NGUYEN VAN A">
                        </div>
                        <div class="col-md-6">
                            <label for="so_tk_hoan" class="form-label">Số tài khoản</label>
                            <input class="form-control" type="text" inputmode="numeric" id="so_tk_hoan" name="so_tk_hoan" maxlength="50" required value="<?= e($so_tk) ?>" placeholder="Chỉ nhập chữ số">
                        </div>
                        <div class="col-12">
                            <label for="ten_ngan_hang_hoan" class="form-label">Ngân hàng</label>
                            <input class="form-control" type="text" id="ten_ngan_hang_hoan" name="ten_ngan_hang_hoan" maxlength="100" required value="<?= e($ten_ngan_hang) ?>" placeholder="Ví dụ: Vietcombank - Chi nhánh Cần Thơ">
                        </div>
                    </div>
                </fieldset>
            <?php endif; ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="dong_y" name="dong_y" value="1" required>
                <label class="form-check-label" for="dong_y">Tôi đã đọc chính sách và đồng ý nhận số tiền hoàn theo chính sách. Sau khi nhân viên duyệt, đơn sẽ bị hủy và không thể khôi phục.</label>
            </div>
            <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> Gửi yêu cầu hủy <?= e($cfg['nhan']) ?></button>
            <a href="<?= e($url_don) ?>" class="btn btn-outline-secondary ms-2">Giữ lại đơn</a>
        </div></form>
    <?php elseif (!$yc): ?>
        <div class="alert alert-warning" role="alert">
            Đơn này hiện không gửi được yêu cầu hủy tại đây (chỉ đơn đã thanh toán, chưa đến ngày sử dụng và chưa bị hủy).<?= $hotline !== '' ? ' Cần hỗ trợ, vui lòng gọi ' . e($hotline) . '.' : '' ?>
        </div>
    <?php endif; ?>
</div>
<?php site_cuoi(); ?>
