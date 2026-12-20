<?php
/**
 * vi_voucher.php — Ví voucher của khách: các mã đã được tặng (ví dụ WELCOME giảm 100.000đ khi đăng ký) hoặc đã lưu, hạn dùng và trạng thái.
 * Khách lưu thêm mã bằng cách nhập mã ở ô "Nhập mã voucher" hoặc bấm "Lưu vào ví" ở các mã admin đang phát hành.
 * Voucher chỉ được áp dụng khi đặt tour (máy chủ kiểm tra lại toàn bộ điều kiện trong process_booking.php).
 */
include APP_PATH . '/bootstrap.php';
require_once VIEW_PATH . '/components/tour_card.php';
yeu_cau_dang_nhap('vi_voucher.php');

$uid = (int)$_SESSION['ma_nguoi_dung'];

// Lưu mã vào ví (nhập tay hoặc bấm nút ở mã đang phát hành). Xử lý xong chuyển hướng để tải lại trang không gửi lại biểu mẫu.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['luu_ma'])) {
    if (!csrf_ok()) {
        $_SESSION['vi_thong_bao'] = ['loi', MSG_CSRF_ERROR];
    } elseif (rate_blocked_seconds('api_voucher_luu', 'u:' . $uid, 20, 600) > 0) {
        $_SESSION['vi_thong_bao'] = ['loi', 'Bạn thử mã quá nhiều lần. Vui lòng thử lại sau ít phút.'];
    } else {
        rate_hit('api_voucher_luu', 'u:' . $uid);
        $kq = voucher_luu_vao_vi($uid, (string)($_POST['ma_so'] ?? ''));
        $_SESSION['vi_thong_bao'] = $kq['ok']
            ? ['ok', $kq['da_co'] ? 'Mã ' . $kq['ma_so'] . ' đã có trong ví của bạn.' : 'Đã lưu mã ' . $kq['ma_so'] . ' (' . $kq['ten'] . ') vào ví voucher.']
            : ['loi', $kq['loi']];
    }
    header('Location: vi_voucher.php');
    exit();
}
$thong_bao = $_SESSION['vi_thong_bao'] ?? null;
unset($_SESSION['vi_thong_bao']);

$ds = voucher_trong_vi($uid);
$dung_duoc = array_values(array_filter($ds, fn($r) => $r['dung_duoc']));
$khong = array_values(array_filter($ds, fn($r) => !$r['dung_duoc']));
$phat_hanh = voucher_cong_khai_moi($uid, 20);   // mã admin đang phát hành mà khách chưa lưu;

// --- Hàm cục bộ của trang (nâng lên từ phần giao diện để gọi được trước khi nạp View) ---

/** Một thẻ voucher. */
function the_voucher(array $r): void { ?>
    <article class="vc<?= $r['dung_duoc'] ? '' : ' is-het' ?>">
        <div class="vc-giam">
            <strong><?= $r['loai_giam'] === 'phan_tram' ? (int)$r['gia_tri'] . '%' : number_format((float)$r['gia_tri'] / 1000, 0, ',', '.') . 'K' ?></strong>
            <span>GIẢM</span>
        </div>
        <div class="vc-than">
            <h3><?= e($r['ten_ma']) ?></h3>
            <p class="vc-ma">Mã: <code><?= e($r['ma_so']) ?></code></p>
            <p class="vc-dk">
                <?= (float)$r['don_toi_thieu'] > 0 ? 'Đơn từ ' . number_format((float)$r['don_toi_thieu'], 0, ',', '.') . 'đ · ' : 'Không yêu cầu đơn tối thiểu · ' ?>
                <?php $han = $r['han_dung'] ?: $r['ngay_ket_thuc']; ?>
                Hạn dùng: <?= e(date('d/m/Y', strtotime($han))) ?>
            </p>
        </div>
        <div class="vc-nut">
            <?php if ($r['dung_duoc']): ?>
                <a class="tc-nut" href="list_tours.php">Dùng ngay</a>
            <?php else: ?>
                <span class="vc-het"><?= e($r['ly_do']) ?></span>
            <?php endif; ?>
        </div>
    </article>
<?php }

/** Thẻ mã đang phát hành (chưa lưu): có nút "Lưu vào ví". */
function the_voucher_phat_hanh(array $r): void { ?>
    <article class="vc">
        <div class="vc-giam">
            <strong><?= $r['loai_giam'] === 'phan_tram' ? (int)$r['gia_tri'] . '%' : number_format((float)$r['gia_tri'] / 1000, 0, ',', '.') . 'K' ?></strong>
            <span>GIẢM</span>
        </div>
        <div class="vc-than">
            <h3><?= e($r['ten_ma']) ?></h3>
            <p class="vc-ma">Mã: <code><?= e($r['ma_so']) ?></code></p>
            <p class="vc-dk">
                <?= (float)$r['don_toi_thieu'] > 0 ? 'Đơn từ ' . number_format((float)$r['don_toi_thieu'], 0, ',', '.') . 'đ · ' : 'Không yêu cầu đơn tối thiểu · ' ?>
                Hạn dùng: <?= e(date('d/m/Y', strtotime($r['ngay_ket_thuc']))) ?> · Còn <?= (int)$r['con_lai'] ?> lượt
            </p>
        </div>
        <div class="vc-nut">
            <form method="post" action="vi_voucher.php">
                <?= csrf_field() ?>
                <input type="hidden" name="luu_ma" value="1">
                <input type="hidden" name="ma_so" value="<?= e($r['ma_so']) ?>">
                <button type="submit" class="vc-luu">Lưu vào ví</button>
            </form>
        </div>
    </article>
<?php }

// Giao diện: Views/site/vi_voucher.php
require VIEW_PATH . '/site/vi_voucher.php';
