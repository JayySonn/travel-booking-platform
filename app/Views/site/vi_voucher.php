<?php
site_dau('Ví voucher', 'Các mã giảm giá của bạn tại Miền Tây Travel.'); ?>
<section class="ds-hero tc-hero-nho"><div class="container"><h1>Ví voucher</h1><p class="mb-0 opacity-75">Chọn mã khi đặt tour, mức giảm được tính lại ở máy chủ.</p></div></section>
<div class="container tc-trang">
    <?php if ($thong_bao): ?>
        <div class="vc-tb <?= e($thong_bao[0]) ?>" role="status"><?= e($thong_bao[1]) ?></div>
    <?php endif; ?>

    <div class="vc-nhap">
        <h2><i class="bi bi-ticket-perforated"></i> Nhập mã voucher</h2>
        <p>Có mã giảm giá? Nhập vào đây để lưu vào ví, sau đó chọn mã khi đặt tour.</p>
        <form method="post" action="vi_voucher.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="luu_ma" value="1">
            <input type="text" name="ma_so" maxlength="20" autocomplete="off" placeholder="Ví dụ: VIPTRAVEL" aria-label="Mã voucher" required>
            <button type="submit">Lưu vào ví</button>
        </form>
    </div>

    <?php if ($phat_hanh): ?>
        <h2 class="vc-tieu-de">Đang phát hành (<?= count($phat_hanh) ?>)</h2>
        <div class="vc-luoi mb-4"><?php foreach ($phat_hanh as $r) { the_voucher_phat_hanh($r); } ?></div>
    <?php endif; ?>

    <?php if (!$ds): ?>
        <?= tour_rong('Ví voucher đang trống', 'Nhập mã ở trên hoặc lưu các mã đang phát hành. Thành viên mới nhận mã WELCOME ngay khi đăng ký.', 'list_tours.php', 'Xem tour') ?>
    <?php else: ?>
        <?php if ($dung_duoc): ?>
            <h2 class="vc-tieu-de">Có thể dùng (<?= count($dung_duoc) ?>)</h2>
            <div class="vc-luoi"><?php foreach ($dung_duoc as $r) { the_voucher($r); } ?></div>
        <?php endif; ?>
        <?php if ($khong): ?>
            <h2 class="vc-tieu-de mt-4">Đã dùng hoặc hết hạn</h2>
            <div class="vc-luoi"><?php foreach ($khong as $r) { the_voucher($r); } ?></div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php site_cuoi(); ?>
