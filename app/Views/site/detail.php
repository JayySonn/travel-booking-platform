<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo $buoc > 0 ? 'Đặt tour: ' : 'Chi tiết: '; echo htmlspecialchars($tour['ten_tour']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #F8FAFC; font-family: 'Lexend', sans-serif; }
        .tour-img { width: 100%; height: 500px; object-fit: cover; border-radius: 20px; }
        .price-tag { color: #ff4757; font-size: 35px; font-weight: 800; }
        .sticky-form { position: sticky; top: 100px; }
        .review-card { border-left: 5px solid #0d6efd; background: #fff; margin-bottom: 15px; border-radius: 15px !important; }
        .btn-quantity { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 10px !important; }
        input[readonly] { background-color: #f1f3f5 !important; cursor: not-allowed; }
        .payment-info-box {
            border: 1px solid #dce7f5;
            background: #f7fbff;
        }
        .payment-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            background: #eaf3ff;
            color: #0d6efd;
        }
        .vnpay-box {
            border: 1px solid #d8e4f4;
            background: linear-gradient(135deg, #f8fbff, #eef6ff);
        }
        .vnpay-logo {
            font-weight: 900;
            letter-spacing: .5px;
            color: #d71920;
        }
        .gallery-img { height: 100px; object-fit: cover; cursor: pointer; transition: 0.3s; border-radius: 10px; }
        .gallery-img:hover { opacity: 0.8; transform: scale(1.02); }
    </style>
    <link rel="stylesheet" href="assets/css/form-validate.css">
</head>
<body>
<?php include VIEW_PATH . '/layouts/navbar.php'; ?>

<?php if ($buoc > 0):
    $thu_vn = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
    $ten_tour_ngan = mb_strimwidth((string)$tour['ten_tour'], 0, 60, '…', 'UTF-8');
    $anh_tt = ($buoc === 4 && $don) ? (string)($don['anh_tour'] ?? '') : (string)($tour['anh_dai_dien'] ?? '');
    $ngay_tt_hien = $tt_ngay !== '' ? date('d/m/Y', strtotime($tt_ngay)) : '';
    $lk_buoc = $buoc === 3 ? [1 => $url_buoc(1, $tt_ngay), 2 => $url_buoc(2, $tt_ngay)] : [1 => $url_buoc(1, $tt_ngay)];
    /** Phần đầu cột "Tóm tắt tour đang chọn" (ảnh, tên, mã tour, thời gian, khởi hành, nơi khởi hành, chỗ còn nhận). */
    $tom_tat_dau = function (string $ngay_hien, ?int $cho_con, bool $co_doi_ngay) use ($tour, $id, $anh_tt, $url_buoc, $tt_ngay) { ?>
        <div class="dt-tt-dau">Tóm tắt tour đang chọn</div>
        <div class="dt-tt-than">
            <img class="dt-tt-anh" src="<?php echo e($anh_tt !== '' ? $anh_tt : TC_ANH_DU_PHONG); ?>" alt="<?php echo e($tour['ten_tour']); ?>" data-fb="<?php echo e(TC_ANH_DU_PHONG); ?>">
            <div class="dt-tt-ten"><?php echo e($tour['ten_tour']); ?></div>
            <table class="dt-tt-bang">
                <tr><td>Mã tour</td><td>#<?php echo (int)$id; ?></td></tr>
                <?php if (!empty($tour['thoi_luong'])): ?><tr><td>Thời gian</td><td><?php echo e($tour['thoi_luong']); ?></td></tr><?php endif; ?>
                <tr><td>Khởi hành</td><td><span id="tt-ngay"><?php echo e($ngay_hien !== '' ? $ngay_hien : 'Chưa chọn'); ?></span><?php if ($co_doi_ngay): ?><a href="<?php echo e($url_buoc(1, $tt_ngay)); ?>">Đổi ngày</a><?php endif; ?></td></tr>
                <?php if (!empty($tour['noi_khoi_hanh'])): ?><tr><td>Nơi khởi hành</td><td><?php echo e($tour['noi_khoi_hanh']); ?></td></tr><?php endif; ?>
                <?php if ($cho_con !== null): ?><tr><td>Còn nhận</td><td class="<?php echo $cho_con > 0 ? 'text-success' : 'text-danger'; ?>"><span id="tt-cho"><?php echo (int)$cho_con; ?></span> chỗ</td></tr><?php endif; ?>
            </table>
        </div>
    <?php };
    /** Một dòng tiền trong cột tóm tắt. */
    $dong_tien = function (string $nhan, string $tien, string $cls = '', string $id_dong = '') { ?>
        <div class="dt-tt-dong <?php echo e($cls); ?>"<?php echo $id_dong !== '' ? ' id="' . e($id_dong) . '"' : ''; ?>><span><?php echo e($nhan); ?></span><span><?php echo e($tien); ?></span></div>
    <?php }; ?>
<main class="dt-trang">
    <div class="container">
        <nav class="dt-crumb" aria-label="Breadcrumb"><a href="index.php">Trang chủ</a> / <a href="detail.php?id=<?php echo (int)$id; ?>"><?php echo e($ten_tour_ngan); ?></a> / <b>Đặt tour</b></nav>
        <?php echo dat_tour_thanh_buoc($buoc, $buoc === 4 ? [] : $lk_buoc); ?>

        <?php if (!empty($bk_err['_form'])): ?><div class="dt-loi" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo e($bk_err['_form']); ?></div><?php endif; ?>

        <?php if ($buoc >= 2 && $uid_ct <= 0): /* Bước 2–4 cần đăng nhập */ ?>
            <div class="dt-khoi text-center" style="max-width:560px;margin:0 auto;">
                <i class="bi bi-person-lock" style="font-size:2.6rem;color:var(--mau-navy)" aria-hidden="true"></i>
                <h2 class="justify-content-center mt-2">Đăng nhập để tiếp tục đặt tour</h2>
                <p class="text-muted">Đơn đặt tour gắn với tài khoản của bạn để bạn theo dõi, thanh toán và nhận ưu đãi.</p>
                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    <a class="dt-nut" style="width:auto;padding-left:28px;padding-right:28px" href="index.php?dang_nhap=1" data-mo-dang-nhap data-quay-lai="<?php echo e($url_hien_tai); ?>">Đăng nhập</a>
                    <a class="dt-nut-phu" style="width:auto;margin:0;padding-left:28px;padding-right:28px" href="register.php" data-mo-dang-ky>Tạo tài khoản</a>
                </div>
            </div>

        <?php elseif ($buoc === 1): /* ───────────── BƯỚC 1: CHỌN NGÀY ───────────── */ ?>
            <form id="formNgay" method="GET" action="detail.php" novalidate>
                <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="buoc" value="2">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="dt-khoi">
                            <h2><span class="dt-so">1</span> Chọn ngày khởi hành</h2>
                            <?php if (!empty($bk_err['departure_date'])): ?><div class="dt-loi" role="alert"><?php echo e($bk_err['departure_date']); ?></div><?php endif; ?>
                            <?php if ($is_expired): ?>
                                <div class="dt-loi" role="alert"><i class="bi bi-calendar-x me-1"></i> Tour này đã qua ngày khởi hành nên không còn nhận đặt.</div>
                            <?php elseif ($co_lich): ?>
                                <div class="dt-ngay-luoi" role="radiogroup" aria-label="Ngày khởi hành">
                                    <?php foreach ($deps as $k => $d): $het = $d['con_lai'] <= 0; $ts = strtotime($k); ?>
                                        <div class="dt-ngay">
                                            <input type="radio" name="ngay" id="ng-<?php echo e($k); ?>" value="<?php echo e($k); ?>" data-hien="<?php echo e(date('d/m/Y', $ts)); ?>" data-gia="<?php echo (int)$d['gia']; ?>" data-goc="<?php echo (int)$d['goc']; ?>" data-max="<?php echo (int)$d['max']; ?>"<?php echo $k === $tt_ngay ? ' checked' : ''; ?><?php echo $het ? ' disabled' : ''; ?>>
                                            <label for="ng-<?php echo e($k); ?>">
                                                <span class="thu"><?php echo e($thu_vn[(int)date('w', $ts)]); ?></span>
                                                <span class="ng"><?php echo e(date('d/m/Y', $ts)); ?></span>
                                                <span class="gia"><?php echo number_format($d['gia'], 0, ',', '.'); ?>đ<?php if ($d['goc'] > $d['gia']): ?><s><?php echo number_format($d['goc'], 0, ',', '.'); ?>đ</s><?php endif; ?></span>
                                                <span class="cho<?php echo (!$het && $d['max'] <= 3) ? ' it' : ''; ?>"><?php echo $het ? 'Hết chỗ' : 'Còn ' . (int)$d['max'] . ' chỗ'; ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Tour chỉ khởi hành vào các ngày trong danh sách. Giá hiển thị là giá cho một người lớn.</p>
                            <?php elseif ($is_fixed_date): ?>
                                <div class="dt-ngay-luoi"><div class="dt-ngay"><input type="radio" name="ngay" id="ng-co-dinh" value="<?php echo e($fixed_date_value); ?>" data-hien="<?php echo e(date('d/m/Y', strtotime($fixed_date_value))); ?>" data-gia="<?php echo (int)$gia_ap; ?>" data-goc="<?php echo (int)$goc_ap; ?>" data-max="<?php echo (int)$tt_cho; ?>" checked>
                                    <label for="ng-co-dinh"><span class="thu"><?php echo e($thu_vn[(int)date('w', strtotime($fixed_date_value))]); ?></span><span class="ng"><?php echo e(date('d/m/Y', strtotime($fixed_date_value))); ?></span><span class="gia"><?php echo number_format($gia_ap, 0, ',', '.'); ?>đ</span><span class="cho"><?php echo $tt_cho > 0 ? 'Còn ' . (int)$tt_cho . ' chỗ' : 'Hết chỗ'; ?></span></label></div></div>
                                <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Tour khởi hành cố định vào ngày này.</p>
                            <?php else: ?>
                                <label class="dt-nhan" for="ngay-tu-do">Ngày khởi hành mong muốn <em>*</em></label>
                                <input class="dt-o" style="max-width:260px" type="date" id="ngay-tu-do" name="ngay" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($tt_ngay); ?>" required>
                                <p class="small text-muted mt-2 mb-0"><i class="bi bi-info-circle"></i> Lịch dự kiến: <?php echo e($schedule !== '' ? $schedule : 'liên hệ để được tư vấn'); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($tt_ngay !== '' && ($goi_y_khach_san_url || $goi_y_ve_may_bay_url)): ?>
                            <div class="dt-khoi mt-3">
                                <h2>Gợi ý thêm cho chuyến đi</h2>
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php if ($goi_y_khach_san_url): ?>
                                        <a id="goi-y-ks" data-so-dem="<?php echo (int)$goi_y_so_dem; ?>" class="dt-nut-phu" style="width:auto;margin:0;padding-left:20px;padding-right:20px" href="<?php echo e($goi_y_khach_san_url); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-building me-1"></i> Khách sạn tại <?php echo e($tour['diem_den'] ?? ''); ?></a>
                                    <?php endif; ?>
                                    <?php if ($goi_y_ve_may_bay_url): ?>
                                        <a id="goi-y-vmb" class="dt-nut-phu" style="width:auto;margin:0;padding-left:20px;padding-right:20px" href="<?php echo e($goi_y_ve_may_bay_url); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-airplane me-1"></i> Vé máy bay đến <?php echo e($tour['diem_den'] ?? ''); ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-4">
                        <div class="dt-tom-tat">
                            <?php $tom_tat_dau($ngay_tt_hien, $tt_ngay !== '' ? $tt_cho : null, false); ?>
                            <div class="dt-tt-dong"><span>Giá người lớn</span><span id="tt-gia"><?php echo number_format($gia_ap, 0, ',', '.'); ?>đ</span></div>
                            <div class="dt-tt-chan">
                                <?php if ($is_expired || $tt_ngay === '' && $co_lich || ($tt_ngay !== '' && $tt_cho <= 0)): ?>
                                    <button type="button" class="dt-nut" disabled><?php echo $is_expired ? 'Đã hết hạn khởi hành' : 'Không còn chỗ'; ?></button>
                                <?php else: ?>
                                    <button type="submit" class="dt-nut">Tiếp tục <i class="bi bi-arrow-right"></i></button>
                                <?php endif; ?>
                                <a class="dt-nut-phu" href="detail.php?id=<?php echo (int)$id; ?>">Xem lại thông tin tour</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        <?php elseif ($buoc === 2): /* ───────────── BƯỚC 2: NHẬP THÔNG TIN ───────────── */
            $gtri = function (string $khoa, string $luu_khoa, string $ho_so_khoa = '') use ($bk_old, $luu, $ho_so): string {
                if (isset($bk_old[$khoa])) { return (string)$bk_old[$khoa]; }
                if ($luu && isset($luu[$luu_khoa])) { return (string)$luu[$luu_khoa]; }
                return $ho_so_khoa !== '' ? (string)($ho_so[$ho_so_khoa] ?? '') : '';
            };
            $v_nl = max(1, (int)($gtri('adults', 'nl') ?: 1)); $v_te = (int)$gtri('children', 'te'); $v_eb = (int)$gtri('infants', 'eb');
            $v_vc = $gtri('voucher_code', 'voucher');
            $tinh2 = tinh_tien_don((float)$gia_ap, $pct_tre, $pct_eb, $v_nl, $v_te, $v_eb); ?>
            <form action="process_booking.php" method="POST" id="bookingForm" data-validate novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="tour_id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="departure_date" value="<?php echo e($tt_ngay); ?>">
                <input type="hidden" name="btnBuoc2" value="1">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="dt-luu-y" role="note"><i class="bi bi-info-circle-fill"></i> Thông tin này dùng để xác nhận đơn và liên hệ khi lịch khởi hành có thay đổi. Chỗ chỉ được giữ sau khi bạn xác nhận ở bước thanh toán; với thanh toán trực tuyến, chỗ được giữ <?php echo (int)GIU_CHO_PHUT; ?> phút.</div>

                        <div class="dt-khoi">
                            <h2><span class="dt-so">1</span> Thông tin liên hệ</h2>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="dt-nhan" for="bk_name">Họ tên <em>*</em></label>
                                    <input type="text" id="bk_name" name="customer_name" maxlength="50" data-v="name" data-label="Họ tên" class="dt-o<?php echo field_class($bk_err, 'customer_name'); ?>" value="<?php echo e($gtri('customer_name', 'ten', 'ho_ten') ?: ($_SESSION['user_name'] ?? '')); ?>" autocomplete="name" required>
                                    <?php echo field_error($bk_err, 'customer_name'); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="dt-nhan" for="bk_email">Email <em>*</em></label>
                                    <input type="email" id="bk_email" name="customer_email" maxlength="100" data-v="email" data-label="Email" class="dt-o<?php echo field_class($bk_err, 'customer_email'); ?>" value="<?php echo e($gtri('customer_email', 'email', 'email')); ?>" autocomplete="email" required>
                                    <?php echo field_error($bk_err, 'customer_email'); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="dt-nhan" for="bk_phone">Số điện thoại <em>*</em></label>
                                    <input type="tel" id="bk_phone" name="customer_phone" maxlength="15" data-v="phone" data-label="Số điện thoại" class="dt-o<?php echo field_class($bk_err, 'customer_phone'); ?>" placeholder="VD: 0912345678" value="<?php echo e($gtri('customer_phone', 'sdt', 'so_dien_thoai')); ?>" autocomplete="tel" required>
                                    <?php echo field_error($bk_err, 'customer_phone'); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="dt-nhan" for="bk_addr">Địa chỉ</label>
                                    <input type="text" id="bk_addr" name="customer_address" maxlength="255" class="dt-o<?php echo field_class($bk_err, 'customer_address'); ?>" placeholder="Địa chỉ (không bắt buộc)" value="<?php echo e($gtri('customer_address', 'dia_chi')); ?>" autocomplete="street-address">
                                    <?php echo field_error($bk_err, 'customer_address'); ?>
                                </div>
                                <div class="col-12">
                                    <label class="dt-nhan" for="bk_note">Ghi chú</label>
                                    <textarea id="bk_note" name="customer_note" maxlength="500" class="dt-o<?php echo field_class($bk_err, 'customer_note'); ?>" placeholder="Ghi chú thêm (yêu cầu đặc biệt, dị ứng thực phẩm…)"><?php echo e($gtri('customer_note', 'ghi_chu')); ?></textarea>
                                    <?php echo field_error($bk_err, 'customer_note'); ?>
                                </div>
                            </div>
                        </div>

                        <div class="dt-khoi">
                            <h2><span class="dt-so">2</span> Số lượng khách</h2>
                            <div class="dt-khach">
                                <div class="dt-khach-o">
                                    <div><strong>Người lớn</strong><br><small>Từ <?php echo $tuoi_tre_den + 1; ?> tuổi trở lên</small></div>
                                    <div class="dt-dem"><button type="button" data-doi="dt-nl" data-buoc="-1" aria-label="Giảm người lớn">−</button><input type="number" id="dt-nl" name="adults" value="<?php echo $v_nl; ?>" min="1" max="100" readonly aria-label="Số người lớn"><button type="button" data-doi="dt-nl" data-buoc="1" aria-label="Tăng người lớn">+</button></div>
                                </div>
                                <div class="dt-khach-o">
                                    <div><strong>Trẻ em</strong><br><small>Từ <?php echo $tuoi_tre_tu; ?> đến <?php echo $tuoi_tre_den; ?> tuổi · giá <?php echo $pct_tre; ?>% giá người lớn</small></div>
                                    <div class="dt-dem"><button type="button" data-doi="dt-te" data-buoc="-1" aria-label="Giảm trẻ em">−</button><input type="number" id="dt-te" name="children" value="<?php echo $v_te; ?>" min="0" max="100" readonly aria-label="Số trẻ em"><button type="button" data-doi="dt-te" data-buoc="1" aria-label="Tăng trẻ em">+</button></div>
                                </div>
                                <div class="dt-khach-o">
                                    <div><strong>Em bé</strong><br><small>Dưới <?php echo $tuoi_tre_tu; ?> tuổi · <?php echo $pct_eb > 0 ? 'giá ' . $pct_eb . '% giá người lớn' : 'miễn phí, không chiếm chỗ'; ?></small></div>
                                    <div class="dt-dem"><button type="button" data-doi="dt-eb" data-buoc="-1" aria-label="Giảm em bé">−</button><input type="number" id="dt-eb" name="infants" value="<?php echo $v_eb; ?>" min="0" max="100" readonly aria-label="Số em bé"><button type="button" data-doi="dt-eb" data-buoc="1" aria-label="Tăng em bé">+</button></div>
                                </div>
                            </div>
                            <?php echo field_error($bk_err, 'adults'); ?><?php echo field_error($bk_err, 'children'); ?><?php echo field_error($bk_err, 'infants'); ?>
                            <div id="dt-khach-msg" class="field-error" role="alert" hidden></div>
                            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Mỗi em bé cần đi cùng ít nhất một người lớn. Chỗ chiếm = người lớn + trẻ em (còn <strong><?php echo (int)$tt_cho; ?></strong> chỗ ngày này).</p>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="dt-tom-tat" data-gia="<?php echo (int)$gia_ap; ?>" data-pct-tre="<?php echo $pct_tre; ?>" data-pct-eb="<?php echo $pct_eb; ?>" data-max="<?php echo (int)$tt_cho; ?>" data-tour="<?php echo (int)$id; ?>" data-ngay="<?php echo e($tt_ngay); ?>">
                            <?php $tom_tat_dau($ngay_tt_hien, $tt_cho, true); ?>
                            <div class="dt-tt-dong" id="dong-nl"><span>Người lớn × <b id="so-nl"><?php echo $v_nl; ?></b></span><span id="tien-nl"><?php echo number_format($tinh2['don_gia_nguoi_lon'] * $v_nl, 0, ',', '.'); ?>đ</span></div>
                            <div class="dt-tt-dong" id="dong-te"<?php echo $v_te > 0 ? '' : ' hidden'; ?>><span>Trẻ em × <b id="so-te"><?php echo $v_te; ?></b></span><span id="tien-te"><?php echo number_format($tinh2['don_gia_tre_em'] * $v_te, 0, ',', '.'); ?>đ</span></div>
                            <div class="dt-tt-dong" id="dong-eb"<?php echo $v_eb > 0 ? '' : ' hidden'; ?>><span>Em bé × <b id="so-eb"><?php echo $v_eb; ?></b></span><span id="tien-eb"><?php echo number_format($tinh2['don_gia_em_be'] * $v_eb, 0, ',', '.'); ?>đ</span></div>
                            <div class="dt-tt-voucher">
                                <div class="fw-bold small mb-2"><i class="bi bi-ticket-perforated"></i> Mã giảm giá / Voucher</div>
                                <div class="input-group">
                                    <input type="text" id="voucher_code" name="voucher_code" class="form-control<?php echo field_class($bk_err, 'voucher_code'); ?>" maxlength="20" autocomplete="off" placeholder="Nhập mã (nếu có)" value="<?php echo e($v_vc); ?>">
                                    <button type="button" class="btn btn-outline-primary" id="btn-voucher">Áp dụng</button>
                                </div>
                                <?php echo field_error($bk_err, 'voucher_code'); ?>
                                <div id="voucher-kq" class="small mt-1" role="status" aria-live="polite"></div>
                                <?php if ($vi_vc): ?>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <?php foreach ($vi_vc as $vv): ?>
                                            <button type="button" class="btn btn-sm btn-outline-warning rounded-pill js-chon-voucher" data-ma="<?php echo e($vv['ma_so']); ?>" title="<?php echo e($vv['ten_ma']); ?>"><?php echo e($vv['ma_so']); ?> · <?php echo $vv['loai_giam'] === 'phan_tram' ? (int)$vv['gia_tri'] . '%' : number_format((float)$vv['gia_tri'], 0, ',', '.') . 'đ'; ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="dt-tt-dong giam" id="dong-giam" hidden><span>Giảm giá</span><span id="tien-giam">-0đ</span></div>
                            <div class="dt-tong"><span>Tổng cộng</span><strong id="dt-tong-tien"><?php echo number_format($tinh2['tong'], 0, ',', '.'); ?>đ</strong></div>
                            <div class="dt-tt-chan">
                                <button type="submit" class="dt-nut">Tiếp tục thanh toán <i class="bi bi-arrow-right"></i></button>
                                <a class="dt-nut-phu" href="<?php echo e($url_buoc(1, $tt_ngay)); ?>"><i class="bi bi-arrow-left"></i> Quay lại chọn ngày</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        <?php elseif ($buoc === 3 && $luu): /* ───────────── BƯỚC 3: THANH TOÁN ───────────── */
            $nl3 = (int)$luu['nl']; $te3 = (int)$luu['te']; $eb3 = (int)$luu['eb'];
            $tinh3 = tinh_tien_don((float)$gia_ap, $pct_tre, $pct_eb, $nl3, $te3, $eb3);
            $giam3 = ($vk_xem && $vk_xem['ok']) ? (int)$vk_xem['giam'] : 0;
            $phai_tra3 = max(0, $tinh3['tong'] - $giam3);
            $pt_mo_ta = [
                'Tiền mặt' => ['bi-building', 'Thanh toán tại văn phòng', 'Đơn được ghi nhận ngay. Bạn thanh toán trực tiếp tại văn phòng Miền Tây Travel; nhân viên sẽ liên hệ xác nhận.'],
                'VNPay' => ['bi-credit-card-2-front', 'Thanh toán qua VNPAY', 'Chuyển sang cổng VNPAY để chọn ngân hàng / thẻ và xác thực. Chỗ được giữ ' . (int)GIU_CHO_PHUT . ' phút.'],
                'Chuyển khoản' => ['bi-qr-code', 'Chuyển khoản ngân hàng (quét QR)', 'Hiện mã QR và thông tin tài khoản. Nhân viên xác nhận sau khi nhận được tiền. Chỗ được giữ ' . (int)GIU_CHO_PHUT . ' phút.'],
            ];
            $pt_chon = (string)($bk_old['payment_method'] ?? 'Tiền mặt'); if (empty($pt_kha_dung[$pt_chon])) { $pt_chon = 'Tiền mặt'; } ?>
            <form action="process_booking.php" method="POST" id="formThanhToan" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="tour_id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="departure_date" value="<?php echo e($tt_ngay); ?>">
                <input type="hidden" name="btnBooking" value="1">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="dt-khoi">
                            <h2><span class="dt-so">1</span> Thông tin đặt tour <a class="ms-auto small text-decoration-none text-capitalize" style="color:var(--mau-cam)" href="<?php echo e($url_buoc(2, $tt_ngay)); ?>"><i class="bi bi-pencil"></i> Sửa</a></h2>
                            <dl class="dt-thong-tin">
                                <dt>Họ tên</dt><dd><?php echo e($luu['ten']); ?></dd>
                                <dt>Email</dt><dd><?php echo e($luu['email']); ?></dd>
                                <dt>Số điện thoại</dt><dd><?php echo e($luu['sdt']); ?></dd>
                                <?php if ($luu['dia_chi'] !== ''): ?><dt>Địa chỉ</dt><dd><?php echo e($luu['dia_chi']); ?></dd><?php endif; ?>
                                <dt>Ngày khởi hành</dt><dd><?php echo e($thu_vn[(int)date('w', strtotime($tt_ngay))] . ', ' . $ngay_tt_hien); ?></dd>
                                <dt>Số khách</dt><dd><?php echo $nl3; ?> người lớn<?php echo $te3 ? ', ' . $te3 . ' trẻ em' : ''; ?><?php echo $eb3 ? ', ' . $eb3 . ' em bé' : ''; ?></dd>
                                <?php if ($luu['ghi_chu'] !== ''): ?><dt>Ghi chú</dt><dd><?php echo nl2br(e($luu['ghi_chu'])); ?></dd><?php endif; ?>
                            </dl>
                        </div>
                        <div class="dt-khoi">
                            <h2><span class="dt-so">2</span> Phương thức thanh toán</h2>
                            <?php echo field_error($bk_err, 'payment_method'); ?>
                            <div class="dt-pt-luoi" role="radiogroup" aria-label="Phương thức thanh toán">
                                <?php foreach ($pt_mo_ta as $ten_pt => [$ic, $tieu, $mota]): if (empty($pt_kha_dung[$ten_pt])) { continue; } ?>
                                    <div class="dt-pt">
                                        <input type="radio" name="payment_method" id="pt-<?php echo e(md5($ten_pt)); ?>" value="<?php echo e($ten_pt); ?>"<?php echo $ten_pt === $pt_chon ? ' checked' : ''; ?>>
                                        <label for="pt-<?php echo e(md5($ten_pt)); ?>"><span class="dt-pt-icon"><i class="bi <?php echo e($ic); ?>" aria-hidden="true"></i></span><span><strong><?php echo e($tieu); ?></strong><small><?php echo e($mota); ?></small></span></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-check"></i> Bạn không bao giờ phải nhập mật khẩu ngân hàng hay mã OTP trên website Miền Tây Travel.</p>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="dt-tom-tat">
                            <?php $tom_tat_dau($ngay_tt_hien, $tt_cho, true); ?>
                            <?php $dong_tien('Người lớn × ' . $nl3, tc_tien($tinh3['don_gia_nguoi_lon'] * $nl3)); ?>
                            <?php if ($te3): $dong_tien('Trẻ em × ' . $te3, tc_tien($tinh3['don_gia_tre_em'] * $te3)); endif; ?>
                            <?php if ($eb3): $dong_tien('Em bé × ' . $eb3, tc_tien($tinh3['don_gia_em_be'] * $eb3)); endif; ?>
                            <?php if ($luu['voucher'] !== ''): ?>
                                <?php if ($vk_xem && $vk_xem['ok']): $dong_tien('Mã ' . $vk_xem['ma_so'], '-' . tc_tien($giam3), 'giam'); ?>
                                <?php else: ?><div class="dt-tt-dong" style="color:#c62828"><span>Mã <?php echo e($luu['voucher']); ?> không dùng được: <?php echo e($vk_xem['loi'] ?? 'không hợp lệ'); ?></span></div><?php endif; ?>
                            <?php endif; ?>
                            <div class="dt-tong"><span>Tổng cộng</span><strong><?php echo e(tc_tien($phai_tra3)); ?></strong></div>
                            <div class="dt-tt-chan">
                                <button type="submit" class="dt-nut">Xác nhận đặt tour <i class="bi bi-check2-circle"></i></button>
                                <a class="dt-nut-phu" href="<?php echo e($url_buoc(2, $tt_ngay)); ?>"><i class="bi bi-arrow-left"></i> Quay lại nhập thông tin</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        <?php elseif ($buoc === 4 && $don): /* ───────────── BƯỚC 4: HOÀN TẤT ───────────── */
            $da_tra = ($don['trang_thai_thanh_toan'] === 'Đã thanh toán');
            $huy = ($don['trang_thai'] === 'Đã hủy');
            // Khách đã bấm "Tôi đã chuyển khoản" nhưng quản trị chưa đối chiếu tiền
            $bao_ck = (!$huy && $don['trang_thai_thanh_toan'] === TT_TT_CHO_XAC_NHAN) ? (khach_bao_chuyen_luc('tour', (int)$don['ma_don']) ?? '1') : null;
            $tt_khong_hop_le = (!$huy && $don['trang_thai_thanh_toan'] === TT_TT_KHONG_HOP_LE);
            $online = in_array($don['phuong_thuc_thanh_toan'], ['VNPay', 'Chuyển khoản'], true);
            $tieu_de4 = $huy ? 'Đơn đã bị hủy' : ($da_tra ? 'Đặt tour & thanh toán thành công' : ($tt_khong_hop_le ? 'Thanh toán chưa hợp lệ' : ($bao_ck ? 'Đã ghi nhận chuyển khoản của bạn' : 'Đã ghi nhận đơn đặt tour')));
            $mo_ta4 = $huy ? 'Đơn này không còn hiệu lực. Bạn có thể đặt lại tour bất cứ lúc nào.'
                : ($da_tra ? 'Cảm ơn bạn! Thanh toán đã được ghi nhận, nhân viên sẽ liên hệ xác nhận chi tiết chuyến đi.'
                : ($tt_khong_hop_le ? 'Nhân viên chưa xác nhận được khoản chuyển khoản của bạn. Vui lòng chuyển khoản lại đúng số tiền, đúng nội dung trong thời gian giữ chỗ.' : ($bao_ck ? 'Nhân viên sẽ đối chiếu và xác nhận khi tiền về tài khoản. Bạn không cần chuyển lại.' : ($online ? 'Đơn đang chờ thanh toán. Hoàn tất thanh toán trong thời gian giữ chỗ để đơn được xác nhận.' : 'Vui lòng thanh toán tại văn phòng Miền Tây Travel. Nhân viên sẽ liên hệ xác nhận với bạn.')))); ?>
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="dt-khoi dt-xong">
                        <div class="dt-xong-dau<?php echo ($da_tra || $huy) ? '' : ' cho'; ?>"><i class="bi <?php echo $huy ? 'bi-x-circle' : ($da_tra ? 'bi-check-lg' : 'bi-hourglass-split'); ?>" aria-hidden="true"></i></div>
                        <h2><?php echo e($tieu_de4); ?></h2>
                        <p class="text-muted mb-1"><?php echo e($mo_ta4); ?></p>
                        <?php if ($thong_bao_don !== ''): ?><p class="small text-success fw-bold mb-1"><?php echo e($thong_bao_don); ?></p><?php endif; ?>
                        <?php if (!empty($don['ma_dat_cho'])): ?><div class="small text-muted mt-3">Mã đặt chỗ (dùng để tra cứu đơn)</div><div class="dt-ma"><?php echo e($don['ma_dat_cho']); ?></div><?php endif; ?>
                        <dl class="dt-thong-tin">
                            <dt>Tour</dt><dd><?php echo e($don['ten_tour']); ?></dd>
                            <dt>Ngày khởi hành</dt><dd><?php echo e($don['ngay_khoi_hanh'] ? date('d/m/Y', strtotime($don['ngay_khoi_hanh'])) : '—'); ?></dd>
                            <dt>Số khách</dt><dd><?php echo (int)$don['so_nguoi_lon']; ?> người lớn<?php echo (int)$don['so_tre_em'] ? ', ' . (int)$don['so_tre_em'] . ' trẻ em' : ''; ?><?php echo (int)$don['so_em_be'] ? ', ' . (int)$don['so_em_be'] . ' em bé' : ''; ?></dd>
                            <dt>Người đặt</dt><dd><?php echo e($don['ten_khach_hang']); ?> · <?php echo e($don['so_dien_thoai']); ?></dd>
                            <dt>Tổng tiền</dt><dd style="color:var(--mau-cam);font-size:1.15rem"><?php echo e(tc_tien((int)round((float)$don['tong_tien']))); ?></dd>
                            <dt>Thanh toán</dt><dd><?php echo e($don['phuong_thuc_thanh_toan']); ?> · <?php echo e(nhan_thanh_toan($don['trang_thai_thanh_toan'], $don['trang_thai'])); ?></dd>
                            <dt>Trạng thái đơn</dt><dd><?php echo e($don['trang_thai']); ?></dd>
                        </dl>
                        <div class="dt-nut-hang">
                            <?php if (!$huy && !$da_tra && $don['phuong_thuc_thanh_toan'] === 'VNPay'): ?><a class="dt-nut" href="vnpay_create.php?booking_id=<?php echo (int)$don['ma_don']; ?>">Thanh toán ngay</a>
                            <?php elseif (!$huy && !$da_tra && $don['phuong_thuc_thanh_toan'] === 'Chuyển khoản'): ?><a class="dt-nut" href="payment_create.php?booking_id=<?php echo (int)$don['ma_don']; ?>"><?php echo $tt_khong_hop_le ? 'Thanh toán lại' : 'Xem thông tin chuyển khoản'; ?></a><?php endif; ?>
                            <a class="<?php echo (!$huy && !$da_tra && $online) ? 'dt-nut-phu' : 'dt-nut'; ?>" href="my_bookings.php">Xem đơn của tôi</a>
                            <?php if (!$huy): ?><a class="dt-nut-phu" href="export_pdf.php?id=<?php echo (int)$don['ma_don']; ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> Tải phiếu xác nhận</a><?php endif; ?>
                            <?php
                            // Khách vừa đặt mà không muốn đặt nữa: hủy được ngay khi chưa được xác nhận đã nhận tiền (cả khi đã báo chuyển khoản, khi đó
                            // khoản đã báo được giữ lại để nhân viên đối chiếu và hoàn tiền). Xử lý tại my_bookings.php (cùng quy tắc với "Đơn của tôi").
                            $huy_duoc4 = !$huy && !$da_tra && (int)$don['da_nha_cho'] === 0
                                && in_array($don['trang_thai'], ['Chờ xác nhận', 'Chờ thanh toán'], true)
                                && in_array($don['trang_thai_thanh_toan'], ['Chưa thanh toán', TT_TT_KHONG_HOP_LE, TT_TT_CHO_XAC_NHAN], true);
                            if ($huy_duoc4):
                                $hoi_huy4 = $bao_ck
                                    ? 'Bạn đã báo chuyển khoản cho đơn tour #' . (int)$don['ma_don'] . '. Vẫn hủy đơn này? Chỗ sẽ được trả lại ngay. Nếu bạn ĐÃ chuyển tiền, nhân viên sẽ đối chiếu và hoàn lại cho bạn; nếu CHƯA chuyển thì vui lòng đừng chuyển nữa.'
                                    : 'Bạn có chắc chắn muốn hủy đơn tour #' . (int)$don['ma_don'] . ' không? Chỗ đang giữ sẽ được trả lại; bạn cần đặt lại nếu vẫn muốn đi.'; ?>
                            <form method="post" action="my_bookings.php" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="booking_id" value="<?php echo (int)$don['ma_don']; ?>">
                                <button type="submit" name="cancel_booking" value="1" class="dt-nut-phu" style="color:#DC2626;border-color:#FCA5A5"
                                        onclick="return confirm(<?php echo e(json_encode($hoi_huy4, JSON_UNESCAPED_UNICODE)); ?>);"><i class="bi bi-x-circle"></i> Hủy đơn này</button>
                            </form>
                            <?php endif; ?>
                            <a class="dt-nut-phu" href="index.php">Về trang chủ</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php else: ?>

    <div class="container mt-5 mb-5">
        <a href="index.php" class="btn btn-white shadow-sm mb-4 rounded-pill px-4 bg-white">
            <i class="bi bi-arrow-left"></i> Quay lại trang chủ
        </a>
        
        <div class="row">
            <div class="col-lg-8">
                <div class="bg-white p-4 shadow-sm rounded-4 mb-4 border-0">
                    <?php
                    // TỔNG HỢP DANH SÁCH ẢNH CỦA TOUR (ẢNH CHÍNH + ALBUM ẢNH PHỤ TỪ DATABASE)
                    $gallery_images = [];
                    if (!empty($tour['anh_dai_dien'])) {
                        $gallery_images[] = $tour['anh_dai_dien'];
                    }
                    $st_imgs = mysqli_prepare($conn, "SELECT * FROM anh_tour WHERE ma_tour = ? ORDER BY ma_anh_tour ASC");
                    mysqli_stmt_bind_param($st_imgs, 'i', $id);
                    mysqli_stmt_execute($st_imgs);
                    $res_extra_imgs = mysqli_stmt_get_result($st_imgs);
                    if ($res_extra_imgs) {
                        while ($ex_img = mysqli_fetch_assoc($res_extra_imgs)) {
                            if (!empty($ex_img['duong_dan_anh']) && !in_array($ex_img['duong_dan_anh'], $gallery_images)) {
                                $gallery_images[] = $ex_img['duong_dan_anh'];
                            }
                        }
                    }
                    $total_images = count($gallery_images);
                    ?>

                    <div class="detail-gallery-container mb-4" id="detailGallery" data-total="<?php echo $total_images; ?>">
                        <div class="detail-main-stage position-relative overflow-hidden mb-3" id="detailMainStage">
                            <div class="detail-slides-track h-100 w-100 position-relative">
                                <?php foreach ($gallery_images as $idx => $img_url): ?>
                                    <div class="detail-slide <?php echo $idx === 0 ? 'active' : ''; ?>" data-slide-index="<?php echo $idx; ?>">
                                        <img src="<?php echo htmlspecialchars($img_url); ?>" 
                                             alt="<?php echo htmlspecialchars($tour['ten_tour']); ?> - Ảnh <?php echo $idx + 1; ?>" 
                                             class="detail-slide-img" 
                                             loading="<?php echo $idx === 0 ? 'eager' : 'lazy'; ?>"
                                             onclick="showImageModal(this.src)" 
                                             title="Nhấn để phóng to ảnh"
                                             onerror="this.onerror=null; this.src='image/giao-dien/giao-dien-70c3a27d84.webp';">
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if ($total_images > 1): ?>
                                <button type="button" class="detail-gallery-nav prev-btn" id="galleryPrevBtn" aria-label="Ảnh trước" title="Ảnh trước">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <button type="button" class="detail-gallery-nav next-btn" id="galleryNextBtn" aria-label="Ảnh tiếp theo" title="Ảnh tiếp theo">
                                    <i class="bi bi-chevron-right"></i>
                                </button>

                                <div class="detail-pause-badge" id="detailPauseBadge">
                                    <i class="bi bi-pause-fill me-1"></i> Tạm dừng tự chuyển
                                </div>

                                <div class="detail-counter-badge">
                                    <i class="bi bi-images me-1"></i> <span id="galleryCurrentNum">1</span> / <?php echo $total_images; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($total_images > 1): ?>
                            <div class="detail-thumbs-wrapper">
                                <div class="d-flex flex-wrap gap-2" id="detailThumbTrack">
                                    <?php foreach ($gallery_images as $idx => $img_url): ?>
                                        <div class="detail-thumb-item <?php echo $idx === 0 ? 'active' : ''; ?>" data-thumb-index="<?php echo $idx; ?>" role="button" tabindex="0" title="Xem ảnh <?php echo $idx + 1; ?>">
                                            <img src="<?php echo htmlspecialchars($img_url); ?>" 
                                                 alt="Thumbnail <?php echo $idx + 1; ?>" 
                                                 class="detail-thumb-img"
                                                 onerror="this.onerror=null; this.src='image/giao-dien/giao-dien-140775a256.webp';">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <h1 class="fw-bold mb-3 mt-2"><?php echo htmlspecialchars($tour['ten_tour']); ?></h1>
                    
                    <div class="d-flex flex-wrap gap-4 mb-4 text-muted border-bottom pb-3">
                        <span><i class="bi bi-clock text-primary me-1"></i> <?php echo htmlspecialchars($tour['thoi_luong']); ?></span>
                       <span><i class="bi bi-calendar-check text-primary me-1"></i>
                            Lịch: <?php
                                if ($co_lich) {
                                    $so_chuyen = count($deps);
                                    $ngay_hien = $ngay_chon !== '' ? date('d/m/Y', strtotime($ngay_chon)) : date('d/m/Y', strtotime((string)array_key_first($deps)));
                                    echo htmlspecialchars($so_chuyen > 1 ? "$so_chuyen ngày (gần nhất $ngay_hien)" : $ngay_hien);
                                } else {
                                    echo !empty($tour['lich_khoi_hanh_cu']) ? htmlspecialchars($tour['lich_khoi_hanh_cu']) : 'Liên hệ';
                                }
                            ?>
                        </span>
                        <span>
                            <i class="bi bi-geo-alt-fill text-primary"></i> 
                            <strong>Khởi hành:</strong> <?php echo htmlspecialchars($tour['noi_khoi_hanh']); ?>
                        </span>
                    </div>
                    
                    <h4 class="fw-bold mb-3 text-dark"><i class="bi bi-journal-text me-2"></i>Lịch trình trải nghiệm</h4>
                    <div class="lh-lg text-secondary mb-5" style="text-align: justify;">
                        <?php echo nl2br(htmlspecialchars($tour['mo_ta'])); ?>
                    </div>
                </div>

                <div class="bg-white p-4 shadow-sm rounded-4 border-0">
                    <h4 class="fw-bold mb-4 text-primary"><i class="bi bi-chat-left-heart me-2 text-danger"></i>Đánh giá từ khách hàng</h4>
                    
                    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'review_sent'): ?>
                        <div class="alert alert-success rounded-pill fw-bold small text-center mb-4">
                            <i class="bi bi-check-circle-fill me-1"></i> Cảm ơn bạn! Đánh giá đã được gửi và đang chờ Admin duyệt.
                        </div>
                    <?php endif; ?>

                    <?php if(isset($_SESSION['ma_nguoi_dung'])): ?>
                        <?php
                        // Lỗi/giá trị cũ do process_review.php lưu lại khi dữ liệu không hợp lệ
                        $rv_err = $_SESSION['review_errors'] ?? [];
                        $rv_old = $_SESSION['review_old'] ?? ['rating' => '5', 'comment' => ''];
                        unset($_SESSION['review_errors'], $_SESSION['review_old']);
                        $rv_rating = (string)($rv_old['rating'] ?? '5');
                        ?>
                        <form action="process_review.php" method="POST" id="reviewForm" class="mb-5 p-4 border-0 rounded-4 bg-light shadow-sm" data-validate novalidate>
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="tour_id" value="<?php echo (int)$id; ?>">
                            <div class="mb-3">
                                <label class="form-label fw-bold small" for="rv_rating">Xếp hạng của bạn:</label>
                                <select name="rating" id="rv_rating" class="form-select border-0 shadow-sm rounded-3 w-50">
                                    <option value="5" <?php echo $rv_rating === '5' ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ Tuyệt vời</option>
                                    <option value="4" <?php echo $rv_rating === '4' ? 'selected' : ''; ?>>⭐⭐⭐⭐ Rất tốt</option>
                                    <option value="3" <?php echo $rv_rating === '3' ? 'selected' : ''; ?>>⭐⭐⭐ Bình thường</option>
                                    <option value="2" <?php echo $rv_rating === '2' ? 'selected' : ''; ?>>⭐⭐ Kém</option>
                                    <option value="1" <?php echo $rv_rating === '1' ? 'selected' : ''; ?>>⭐ Rất tệ</option>
                                </select>
                                <?php echo field_error($rv_err, 'rating'); ?>
                            </div>
                            <div class="mb-3">
                                <textarea name="comment" id="rv_comment" class="form-control border-0 shadow-sm rounded-4<?php echo field_class($rv_err, 'comment'); ?>" rows="3" maxlength="1000" data-v="text:10:1000" data-label="Nội dung đánh giá" data-counter="1000" placeholder="Chia sẻ trải nghiệm của bạn (từ 10 đến 1000 ký tự)..." required><?php echo e($rv_old['comment'] ?? ''); ?></textarea>
                                <?php echo field_error($rv_err, 'comment'); ?>
                            </div>
                            <button type="submit" name="btnReview" class="btn btn-primary px-5 rounded-pill fw-bold">Gửi đánh giá</button>
                            <small class="d-block mt-2 text-muted fst-italic">Bình luận của bạn sẽ được hiển thị sau khi Admin duyệt.</small>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning rounded-pill text-center small mb-4">
                            Vui lòng <a href="<?= e(url_dang_nhap($url_hien_tai)) ?>" data-mo-dang-nhap data-quay-lai="<?= e($url_hien_tai) ?>" class="fw-bold">đăng nhập</a> để đánh giá tour này.
                        </div>
                    <?php endif; ?>

                    <div class="review-list">
                        <?php
                        // Chỉ lấy các bình luận có Status = 1 (Đã duyệt)
                        $st_rev = mysqli_prepare($conn, "SELECT danh_gia.*, nguoi_dung.ho_ten FROM danh_gia 
                                       JOIN nguoi_dung ON danh_gia.ma_nguoi_dung = nguoi_dung.ma_nguoi_dung 
                                       WHERE danh_gia.ma_tour = ? AND danh_gia.trang_thai = 1 ORDER BY ngay_tao DESC");
                        mysqli_stmt_bind_param($st_rev, 'i', $id);
                        mysqli_stmt_execute($st_rev);
                        $res_review = mysqli_stmt_get_result($st_rev);
                        
                        if($res_review && mysqli_num_rows($res_review) > 0) {
                            while($rev = mysqli_fetch_assoc($res_review)) {
                                ?>
                                <div class='card review-card border-0 shadow-sm p-4 mb-3'>
                                    <div class='d-flex justify-content-between align-items-center mb-2'>
                                        <strong><?php echo htmlspecialchars($rev['ho_ten']); ?></strong>
                                        <span class='text-warning small'><?php echo str_repeat("⭐", $rev['so_sao']); ?></span>
                                    </div>
                                    <p class='mb-1 text-secondary small'><?php echo htmlspecialchars($rev['noi_dung']); ?></p>
                                    <div class='text-end small text-muted'><?php echo date('d/m/Y', strtotime($rev['ngay_tao'])); ?></div>
                                </div>
                                <?php
                            }
                        } else { 
                            echo "<p class='text-center py-4 text-muted'>Chưa có đánh giá nào cho tour này.</p>"; 
                        }
                        ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="sticky-form">
                    <div class="card shadow border-0 rounded-4 overflow-hidden">
                        <div class="card-header bg-danger text-white text-center py-3">
                            <h5 class="fw-bold mb-0 text-uppercase">Đặt Tour Ngay</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <?php if (!empty($tour['is_flash_sale'])): ?>
                                    <div class="mb-2">
                                        <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1">
                                            <i class="bi bi-alarm-fill me-1"></i> TOUR GIỜ CHÓT
                                        </span>
                                        
                                        <div class="text-danger small fw-bold">
                                            Còn <?php echo max(0, (int)$tour['FlashQuota'] - (int)$tour['FlashSold']); ?> suất ưu đãi
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div id="gia-goc-dong" class="text-muted small text-decoration-line-through"<?php echo isset($tour['OriginalPrice']) ? '' : ' hidden'; ?>>Giá gốc: <span><?php echo isset($tour['OriginalPrice']) ? number_format($tour['OriginalPrice'], 0, ',', '.') . 'đ' : ''; ?></span></div>
                                <p class="price-tag mb-0" id="display-total"><?php echo number_format($tour['gia'], 0, ',', '.'); ?>đ</p>
                                <span class="badge bg-light text-dark border small rounded-pill">Giá cho <span id="people-count">1</span> khách</span>
                            </div>
                            
                            <?php if (!empty($bk_err['_form'])): ?>
                                <div class="form-alert error" role="alert"><?php echo e($bk_err['_form']); ?></div>
                            <?php endif; ?>
                            <form action="detail.php" method="GET" id="bookingForm" novalidate>
                                <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                                <input type="hidden" name="buoc" value="2">

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted" for="bk_date">Ngày khởi hành:</label>
                                    <?php if ($co_lich): ?>
                                        <select id="bk_date" name="ngay" class="form-select rounded-3 border-0 bg-light py-2">
                                            <?php foreach ($deps as $k => $d): ?>
                                                <option value="<?php echo e($k); ?>" data-gia="<?php echo (int)$d['gia']; ?>" data-goc="<?php echo (int)$d['goc']; ?>" data-max="<?php echo (int)$d['max']; ?>"<?php echo $k === $ngay_chon ? ' selected' : ''; ?><?php echo $d['con_lai'] <= 0 ? ' disabled' : ''; ?>>
                                                    <?php echo e(date('d/m/Y', strtotime($k))); ?> · <?php echo $d['con_lai'] > 0 ? 'còn ' . (int)$d['con_lai'] . ' chỗ' : 'hết chỗ'; ?> · <?php echo number_format($d['gia'], 0, ',', '.'); ?>đ
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-primary fw-bold" style="font-size: 0.7rem;">* Tour chỉ khởi hành vào các ngày trong danh sách trên</small>
                                    <?php elseif ($is_fixed_date): ?>
                                        <input type="date" id="bk_date" class="form-control rounded-3 border-0 py-2" value="<?php echo $fixed_date_value; ?>" readonly>
                                        <input type="hidden" name="ngay" value="<?php echo $fixed_date_value; ?>">
                                        <?php if ($is_expired): ?>
                                            <small class="text-danger fw-bold d-block mt-1" style="font-size: 0.8rem;"><i class="bi bi-exclamation-triangle-fill"></i> Tour này đã qua ngày khởi hành!</small>
                                        <?php else: ?>
                                            <small class="text-primary fw-bold" style="font-size: 0.7rem;">* Tour khởi hành cố định ngày <?php echo e($schedule); ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <input type="date" id="bk_date" name="ngay" class="form-control rounded-3 border-0 bg-light py-2" required min="<?php echo date('Y-m-d'); ?>">
                                        <small class="text-muted fst-italic" style="font-size: 0.7rem;">* Lịch dự kiến: <?php echo e($schedule); ?></small>
                                    <?php endif; ?>
                                </div>

                                <p class="small text-muted mb-3"><i class="bi bi-people"></i> Còn <strong id="con-cho-nhan"><?php echo (int)$max_allowed; ?></strong> chỗ. Chọn số khách ở bước tiếp theo.</p>

                                <div class="d-grid mt-3">
                                    <?php if($is_expired): ?>
                                        <button type="button" class="btn btn-secondary btn-lg fw-bold rounded-pill py-3" disabled>
                                            <i class="bi bi-calendar-x me-2"></i>ĐÃ HẾT HẠN KHỞI HÀNH
                                        </button>
                                    <?php elseif($is_sold_out): ?>
                                        <button type="button" class="btn btn-secondary btn-lg fw-bold rounded-pill py-3" disabled>
                                            <i class="bi bi-people me-2"></i>ĐÃ HẾT CHỖ
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-danger btn-lg fw-bold rounded-pill shadow-sm py-3">ĐẶT TOUR NGAY <i class="bi bi-arrow-right ms-1"></i></button>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2 mt-3">
                                    <button type="button" class="btn btn-outline-primary rounded-pill flex-fill js-gio-them" id="btn-gio" data-tour="<?php echo (int)$id; ?>" data-ngay="<?php echo e($ngay_chon); ?>"><i class="bi bi-cart-plus"></i> Thêm vào giỏ</button>
                                    <button type="button" class="btn btn-outline-danger rounded-pill js-yeu-thich<?php echo $da_tim ? ' is-on' : ''; ?>" data-tour="<?php echo (int)$id; ?>" aria-pressed="<?php echo $da_tim ? 'true' : 'false'; ?>" aria-label="Yêu thích"><i class="bi <?php echo $da_tim ? 'bi-heart-fill' : 'bi-heart'; ?>"></i></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="imageLightbox" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-header border-0 pb-0 justify-content-end">
                    <button type="button" class="btn btn-dark border border-2 border-white rounded-circle shadow d-flex align-items-center justify-content-center p-0" data-bs-dismiss="modal" style="width: 25px; height: 25px; transition: 0.3s;">
                        <i class="bi bi-x-lg text-white fs-5"></i>
                    </button>
                </div>
                <div class="modal-body text-center p-0 mt-2">
                    <img id="lightboxImg" src="" class="img-fluid shadow-lg rounded" style="max-height: 85vh; object-fit: contain; background-color: rgba(0,0,0,0.7);">
                </div>
            </div>
        </div>
    </div>

    <?php if ($lien_quan): ?>
    <section class="container mb-5" aria-labelledby="lq-tieu-de">
        <h2 id="lq-tieu-de" class="fw-bold fs-4 mb-4" style="color:#1a3c6e;">Tour liên quan</h2>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4">
            <?php foreach ($lien_quan as $lq): ?><div class="col"><?php echo tour_card($lq, ['bien_the' => 'chip']); ?></div><?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php endif; ?>
    <?php include VIEW_PATH . '/layouts/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/form-validate.js"></script>
    <script>
        function dinhDangTien(n) { return Math.round(n).toLocaleString('vi-VN') + 'đ'; }

        // Trang giới thiệu tour: đổi ngày khởi hành thì cập nhật giá, số chỗ còn lại và nút "Thêm vào giỏ"
        (function () {
            var sel = document.getElementById('bk_date');
            if (!sel || sel.tagName !== 'SELECT') { return; }
            function dongBo() {
                var o = sel.selectedOptions[0];
                if (!o) { return; }
                var nhan = document.getElementById('con-cho-nhan'); if (nhan) { nhan.textContent = parseInt(o.dataset.max, 10) || 0; }
                var g = parseInt(o.dataset.gia, 10), goc = parseInt(o.dataset.goc, 10);
                var gt = document.getElementById('display-total'); if (gt) { gt.textContent = dinhDangTien(g); }
                var gd = document.getElementById('gia-goc-dong');
                if (gd) { gd.hidden = !(goc > g); var sp = gd.querySelector('span'); if (sp) { sp.textContent = dinhDangTien(goc); } }
                var gio = document.getElementById('btn-gio'); if (gio) { gio.setAttribute('data-ngay', o.value); }
            }
            sel.addEventListener('change', dongBo);
            dongBo();
        })();
        function showImageModal(src) {
            document.getElementById('lightboxImg').src = src;
            var myModal = new bootstrap.Modal(document.getElementById('imageLightbox'));
            myModal.show();
        }

        // =========================================================================
        // BỘ ĐIỀU KHIỂN THƯ VIỆN ẢNH TỰ ĐỘNG CHUYỂN MƯỢT MÀ (DETAIL TOUR GALLERY)
        // =========================================================================
        (function() {
            const galleryEl = document.getElementById('detailGallery');
            if (!galleryEl) return;

            const slides = Array.from(galleryEl.querySelectorAll('.detail-slide'));
            const thumbs = Array.from(galleryEl.querySelectorAll('.detail-thumb-item'));
            const counterNum = document.getElementById('galleryCurrentNum');
            const stage = document.getElementById('detailMainStage');
            const prevBtn = document.getElementById('galleryPrevBtn');
            const nextBtn = document.getElementById('galleryNextBtn');
            const total = slides.length;

            if (total <= 1) return;

            let currentIndex = 0;
            let slideTimer = null;
            let isPaused = false;
            const INTERVAL_MS = 4000; // Tự động chuyển sau 4 giây

            function goToSlide(targetIndex, resetTimer = true) {
                if (targetIndex === currentIndex && slides[currentIndex].classList.contains('active')) {
                    return;
                }

                // Xoay vòng liền mạch từ cuối về đầu hoặc từ đầu về cuối
                targetIndex = (targetIndex + total) % total;

                // Cập nhật hiển thị Slide chính với hiệu ứng crossfade
                slides.forEach((s, i) => {
                    if (i === targetIndex) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });

                // Cập nhật trạng thái Thumbnail được chọn
                thumbs.forEach((th, i) => {
                    if (i === targetIndex) {
                        th.classList.add('active');
                    } else {
                        th.classList.remove('active');
                    }
                });

                // Cập nhật số thứ tự ảnh
                if (counterNum) {
                    counterNum.textContent = targetIndex + 1;
                }

                currentIndex = targetIndex;

                if (resetTimer) {
                    startTimer();
                }
            }

            function nextSlide() {
                goToSlide(currentIndex + 1, false);
            }

            function prevSlide() {
                goToSlide(currentIndex - 1, true);
            }

            function startTimer() {
                stopTimer();
                slideTimer = setInterval(function() {
                    if (!isPaused) {
                        nextSlide();
                    }
                }, INTERVAL_MS);
            }

            function stopTimer() {
                if (slideTimer) {
                    clearInterval(slideTimer);
                    slideTimer = null;
                }
            }

            // Tạm dừng khi rê chuột vào khung ảnh lớn hoặc thumbnails
            if (stage) {
                stage.addEventListener('mouseenter', function() {
                    isPaused = true;
                });
                stage.addEventListener('mouseleave', function() {
                    isPaused = false;
                });
            }

            const thumbTrack = document.getElementById('detailThumbTrack');
            if (thumbTrack) {
                thumbTrack.addEventListener('mouseenter', function() {
                    isPaused = true;
                });
                thumbTrack.addEventListener('mouseleave', function() {
                    isPaused = false;
                });
            }

            // Nút chuyển ảnh Trước / Sau
            if (prevBtn) {
                prevBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    prevSlide();
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    goToSlide(currentIndex + 1, true);
                });
            }

            // Nhấn ảnh thu nhỏ để chuyển ảnh chính
            thumbs.forEach(thumb => {
                const handleSelect = function(e) {
                    e.preventDefault();
                    const idx = parseInt(thumb.getAttribute('data-thumb-index'), 10);
                    goToSlide(idx, true);
                };
                thumb.addEventListener('click', handleSelect);
                thumb.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        handleSelect(e);
                    }
                });
            });

            // Hỗ trợ vuốt ngang trên thiết bị di động (Touch swipe)
            let touchStartX = 0;
            let touchStartY = 0;
            let touchEndX = 0;
            let touchEndY = 0;

            if (stage) {
                stage.addEventListener('touchstart', function(e) {
                    if (e.touches && e.touches.length === 1) {
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                        isPaused = true;
                    }
                }, { passive: true });

                stage.addEventListener('touchend', function(e) {
                    if (e.changedTouches && e.changedTouches.length === 1) {
                        touchEndX = e.changedTouches[0].clientX;
                        touchEndY = e.changedTouches[0].clientY;
                        isPaused = false;

                        const diffX = touchEndX - touchStartX;
                        const diffY = touchEndY - touchStartY;

                        // Ngưỡng vuốt ngang 40px và vượt trội so với chuyển động dọc
                        if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
                            if (diffX < 0) {
                                goToSlide(currentIndex + 1, true); // Vuốt trái -> Sang ảnh sau
                            } else {
                                goToSlide(currentIndex - 1, true); // Vuốt phải -> Về ảnh trước
                            }
                        }
                    }
                }, { passive: true });
            }

            // Đồng bộ tạm dừng khi mở modal phóng to ảnh
            const imageLightbox = document.getElementById('imageLightbox');
            if (imageLightbox) {
                imageLightbox.addEventListener('show.bs.modal', function() {
                    stopTimer();
                });
                imageLightbox.addEventListener('hidden.bs.modal', function() {
                    startTimer();
                });
            }

            // Hỗ trợ phím mũi tên trái/phải bàn phím
            document.addEventListener('keydown', function(e) {
                const tag = (e.target.tagName || '').toLowerCase();
                if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

                if (e.key === 'ArrowLeft') {
                    prevSlide();
                } else if (e.key === 'ArrowRight') {
                    goToSlide(currentIndex + 1, true);
                }
            });

            // Tạm dừng timer khi tab trình duyệt bị ẩn (tiết kiệm tài nguyên)
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    stopTimer();
                } else {
                    startTimer();
                }
            });

            // Bắt đầu trình chiếu tự động
            startTimer();
        })();
    </script>
    if (/^\d{4}-\d{2}-\d{2}$/.test(r.value)) {
                    var ks = document.getElementById('goi-y-ks');
                    if (ks) {
                        var p = r.value.split('-'), sd = parseInt(ks.dataset.soDem, 10) || 1;
                        var co = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2] + sd)).toISOString().slice(0, 10);
                        var uk = new URL(ks.href);
                        uk.searchParams.set('checkin', r.value);
                        uk.searchParams.set('checkout', co);
                        ks.href = uk.toString();
                    }
                    var vmb = document.getElementById('goi-y-vmb');
                    if (vmb) {
                        var uv = new URL(vmb.href);
                        uv.searchParams.set('depart', r.value);
                        vmb.href = uv.toString();
                    }
                }
    <?php if ($buoc === 1): ?>
    <script>
        // Bước 1: chọn ngày khác thì cập nhật ngày, giá và số chỗ trong cột tóm tắt
        (function () {
            var radios = document.querySelectorAll('#formNgay input[type=radio][name=ngay]');
            if (!radios.length) { return; }
            function dongBo() {
                var r = document.querySelector('#formNgay input[name=ngay]:checked');
                if (!r) { return; }
                var f = function (n) { return Math.round(n).toLocaleString('vi-VN') + 'đ'; };
                var a = document.getElementById('tt-ngay'); if (a) { a.textContent = r.dataset.hien; }
                var b = document.getElementById('tt-gia'); if (b) { b.textContent = f(parseInt(r.dataset.gia, 10)); }
                var c = document.getElementById('tt-cho'); if (c) { c.textContent = parseInt(r.dataset.max, 10) || 0; }
            }
            Array.prototype.forEach.call(radios, function (r) { r.addEventListener('change', dongBo); });
            dongBo();
        })();
    </script>
    <?php elseif ($buoc === 2 && $uid_ct > 0): ?>
    <script>
        // Bước 2: tăng/giảm số khách, tính tiền tức thì (chỉ để xem; máy chủ tính lại khi xác nhận) và xem trước mã giảm giá
        (function () {
            var box = document.querySelector('.dt-tom-tat[data-gia]');
            if (!box) { return; }
            var gia = parseInt(box.dataset.gia, 10), pTre = parseInt(box.dataset.pctTre, 10), pEb = parseInt(box.dataset.pctEb, 10), toiDa = parseInt(box.dataset.max, 10) || 0;
            var nl = document.getElementById('dt-nl'), te = document.getElementById('dt-te'), eb = document.getElementById('dt-eb');
            var msg = document.getElementById('dt-khach-msg');
            var giamVoucher = 0;
            var f = function (n) { return Math.round(n).toLocaleString('vi-VN') + 'đ'; };
            var so = function (el) { var n = parseInt(el.value, 10); return isNaN(n) ? 0 : n; };
            function baoLoi(t) { if (!msg) { return; } msg.textContent = t || ''; msg.hidden = !t; }
            function capNhat() {
                var a = so(nl), c = so(te), b = so(eb);
                var gTre = Math.round(gia * pTre / 100), gEb = Math.round(gia * pEb / 100);
                var tong = gia * a + gTre * c + gEb * b;
                document.getElementById('so-nl').textContent = a; document.getElementById('tien-nl').textContent = f(gia * a);
                document.getElementById('so-te').textContent = c; document.getElementById('tien-te').textContent = f(gTre * c);
                document.getElementById('so-eb').textContent = b; document.getElementById('tien-eb').textContent = f(gEb * b);
                document.getElementById('dong-te').hidden = c === 0;
                document.getElementById('dong-eb').hidden = b === 0;
                var giam = Math.min(giamVoucher, tong);
                document.getElementById('dong-giam').hidden = !(giam > 0);
                document.getElementById('tien-giam').textContent = '-' + f(giam);
                document.getElementById('dt-tong-tien').textContent = f(Math.max(0, tong - giam));
                var cho = document.getElementById('tt-cho'); if (cho) { cho.textContent = Math.max(0, toiDa - a - c); }
                Array.prototype.forEach.call(document.querySelectorAll('[data-doi]'), function (bt) {
                    var el = document.getElementById(bt.dataset.doi), d = parseInt(bt.dataset.buoc, 10), v = so(el);
                    var min = el === nl ? 1 : 0;
                    bt.disabled = (d < 0 && v <= min) || (d > 0 && ((el === eb && b >= a) || (el !== eb && a + c >= toiDa)));
                });
            }
            Array.prototype.forEach.call(document.querySelectorAll('[data-doi]'), function (bt) {
                bt.addEventListener('click', function () {
                    var el = document.getElementById(bt.dataset.doi), d = parseInt(bt.dataset.buoc, 10), v = so(el) + d;
                    var a = so(nl), c = so(te);
                    baoLoi('');
                    if (el === nl && v < 1) { return; }
                    if (v < 0) { return; }
                    if (el !== eb && d > 0 && a + c + 1 > toiDa) { baoLoi('Ngày này chỉ còn ' + toiDa + ' chỗ (người lớn + trẻ em).'); return; }
                    if (el === eb && d > 0 && v > a) { baoLoi('Mỗi em bé cần đi cùng ít nhất một người lớn.'); return; }
                    if (el === nl && d < 0 && so(eb) > v) { baoLoi('Hãy giảm số em bé trước (mỗi em bé cần một người lớn đi cùng).'); return; }
                    el.value = v; capNhat();
                    if (giamVoucher > 0 || document.getElementById('voucher_code').value.trim() !== '') { kiemTra(false); }
                });
            });
            function kiemTra(hienLoi) {
                var inp = document.getElementById('voucher_code'), kq = document.getElementById('voucher-kq');
                var ma = inp.value.trim().toUpperCase(); inp.value = ma;
                if (ma === '') { giamVoucher = 0; kq.textContent = ''; capNhat(); return; }
                var boot = document.getElementById('mtt-boot'), fd = new FormData();
                fd.set('a', 'voucher_xem'); fd.set('csrf_token', boot ? boot.getAttribute('data-csrf') : '');
                fd.set('ma_tour', box.dataset.tour); fd.set('ngay', box.dataset.ngay); fd.set('voucher_code', ma);
                fd.set('nl', so(nl)); fd.set('te', so(te)); fd.set('eb', so(eb)); fd.set('so_nguoi', so(nl) + so(te));
                fetch('api_site.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (j.ok) { giamVoucher = j.giam; kq.className = 'small mt-1 text-success'; kq.textContent = 'Áp dụng được mã ' + j.ma_so + ': giảm ' + f(j.giam) + '.'; }
                        else { giamVoucher = 0; kq.className = 'small mt-1 text-danger'; kq.textContent = (j.loi || 'Không dùng được mã này.') + (hienLoi ? '' : ' (mã sẽ không được áp dụng)'); }
                        capNhat();
                    })
                    .catch(function () { kq.className = 'small mt-1 text-danger'; kq.textContent = 'Không kiểm tra được mã lúc này.'; });
            }
            document.getElementById('btn-voucher').addEventListener('click', function () { kiemTra(true); });
            Array.prototype.forEach.call(document.querySelectorAll('.js-chon-voucher'), function (x) {
                x.addEventListener('click', function () { document.getElementById('voucher_code').value = x.getAttribute('data-ma'); kiemTra(true); });
            });
            capNhat();
            if (document.getElementById('voucher_code').value.trim() !== '') { kiemTra(false); }
        })();
    </script>
    <?php endif; ?>
</body>
</html>
