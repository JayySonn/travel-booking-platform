<?php
site_dau('Tour yêu thích', 'Các tour bạn đã lưu tại Miền Tây Travel.');
?>
<section class="ds-hero tc-hero-nho"><div class="container"><h1>Tour yêu thích</h1><p class="mb-0 opacity-75">Bấm lại vào biểu tượng trái tim để bỏ tour khỏi danh sách.</p></div></section>
<div class="container tc-trang">
    <?php if (!$tours): ?>
        <?= tour_rong('Bạn chưa lưu tour nào', 'Bấm vào biểu tượng trái tim trên thẻ tour để lưu lại và xem sau.', 'list_tours.php', 'Khám phá tour') ?>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4">
            <?php foreach ($tours as $t): ?><div class="col" data-wishlist-item><?= tour_card($t, ['bien_the' => 'chip']) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php site_cuoi(); ?>
