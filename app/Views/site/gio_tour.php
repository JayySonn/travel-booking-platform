<?php
site_dau('Giỏ tour', 'Các tour bạn đã thêm vào giỏ tại Miền Tây Travel.');
?>
<section class="ds-hero tc-hero-nho"><div class="container"><h1>Giỏ tour</h1><p class="mb-0 opacity-75">Mỗi tour được đặt riêng theo ngày khởi hành và số chỗ còn lại.</p></div></section>
<div class="container tc-trang">
    <?php if (!$muc): ?>
        <?= tour_rong('Giỏ tour đang trống', 'Thêm tour vào giỏ ở trang chi tiết để so sánh và đặt sau.', 'list_tours.php', 'Khám phá tour') ?>
    <?php else: ?>
        <ul class="gio-ds">
            <?php foreach ($muc as $m): ?>
                <li class="gio-muc" data-gio-item>
                    <a class="gio-anh" href="detail.php?id=<?= (int)$m['ma_tour'] ?>"><img src="<?= e($m['anh_dai_dien'] ?: TC_ANH_DU_PHONG) ?>" alt="" loading="lazy" width="160" height="110" data-fb="<?= e(TC_ANH_DU_PHONG) ?>"></a>
                    <div class="gio-than">
                        <h2><a href="detail.php?id=<?= (int)$m['ma_tour'] ?>"><?= e($m['ten_tour']) ?></a></h2>
                        <p class="gio-meta">
                            <?php if ($m['ngay_khoi_hanh'] === null): ?>Chưa chọn ngày khởi hành
                            <?php elseif ($m['het_han']): ?><span class="text-danger">Ngày <?= e(date('d/m/Y', strtotime($m['ngay_khoi_hanh']))) ?> đã qua, vui lòng chọn ngày khác</span>
                            <?php else: ?>Khởi hành <strong><?= e(date('d/m/Y', strtotime($m['ngay_khoi_hanh']))) ?></strong><?php endif; ?>
                            · <?= e($m['thoi_luong']) ?>
                        </p>
                        <p class="gio-gia"><?php if ($m['gia_goc'] > $m['gia']): ?><s><?= tc_tien($m['gia_goc']) ?></s> <?php endif; ?><strong><?= tc_tien($m['gia']) ?></strong> / khách</p>
                    </div>
                    <div class="gio-nut">
                        <a class="tc-nut" href="detail.php?id=<?= (int)$m['ma_tour'] ?><?= ($m['ngay_khoi_hanh'] && !$m['het_han']) ? '&amp;ngay=' . e($m['ngay_khoi_hanh']) . '#bookingForm' : '' ?>">Đặt tour</a>
                        <button type="button" class="gio-xoa js-gio-xoa" data-tour="<?= (int)$m['ma_tour'] ?>" data-ngay="<?= e((string)$m['ngay_khoi_hanh']) ?>" aria-label="Xóa <?= e($m['ten_tour']) ?> khỏi giỏ"><i class="bi bi-trash" aria-hidden="true"></i> Xóa</button>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="gio-tong">Giá tham khảo cho 1 khách mỗi tour: <strong><?= tc_tien($tong) ?></strong></p>
    <?php endif; ?>
</div>
<?php site_cuoi(); ?>
