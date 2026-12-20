<?php
/**
 * process_review.php — Nhận đánh giá tour từ khách đã đăng nhập.
 * Bảo vệ: POST + CSRF, bắt buộc đăng nhập, kiểm tra dữ liệu bằng Validator,
 * chống spam (chờ 60 giây giữa 2 lần, tối đa 5 đánh giá/ngày, 1 đánh giá chờ duyệt/tour),
 * dùng PDO prepared statement, đánh giá mới luôn ở trạng thái chờ duyệt (Status = 0).
 */
include APP_PATH . '/bootstrap.php';

const REVIEW_COMMENT_MIN = 10;
const REVIEW_COMMENT_MAX = 1000;
const REVIEW_COOLDOWN = 60;       // giây giữa hai lần gửi
const REVIEW_DAILY_LIMIT = 5;     // số đánh giá tối đa mỗi ngày / người dùng

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['btnReview'])) {
    header('Location: index.php');
    exit();
}

if (!isset($_SESSION['ma_nguoi_dung'])) {
    $_SESSION['login_notice'] = 'Vui lòng đăng nhập để gửi đánh giá.';
    header('Location: ' . url_dang_nhap('detail.php?id=' . (int)($_POST['tour_id'] ?? 0)));
    exit();
}

$user_id = (int)$_SESSION['ma_nguoi_dung'];
$tour_id = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
if ($tour_id <= 0) {
    header('Location: index.php');
    exit();
}
$back = 'detail.php?id=' . $tour_id;

/** Lưu lỗi vào session rồi quay lại trang chi tiết (hiện lỗi inline, không dùng alert). */
function review_back(string $back, array $errors, array $old): void
{
    $_SESSION['review_errors'] = $errors;
    $_SESSION['review_old'] = $old;
    header('Location: ' . $back . '#reviewForm');
    exit();
}

$old = [
    'rating'  => isset($_POST['rating']) && is_string($_POST['rating']) ? $_POST['rating'] : '5',
    'comment' => isset($_POST['comment']) && is_string($_POST['comment']) ? $_POST['comment'] : '',
];

if (!csrf_ok()) {
    review_back($back, ['comment' => MSG_CSRF_ERROR], $old);
}

$v = new Validator($_POST);
$v->intRange('rating', 'Xếp hạng', 1, 5);
$v->text('comment', 'Nội dung đánh giá', REVIEW_COMMENT_MIN, REVIEW_COMMENT_MAX);
if ($v->fails()) {
    review_back($back, $v->errors(), $old);
}

try {
    $pdo = pdo();

    // Tour phải tồn tại
        $st = $pdo->prepare('SELECT 1 FROM tours WHERE ma_tour = ?');
    $st->execute([$tour_id]);
    if (!$st->fetchColumn()) {
        header('Location: index.php');
        exit();
    }

    // Chống spam: chờ giữa 2 lần gửi
    $wait = cooldown_remaining('review_user', (string)$user_id, REVIEW_COOLDOWN);
    if ($wait > 0) {
        review_back($back, ['comment' => 'Bạn vừa gửi đánh giá. Vui lòng chờ ' . $wait . ' giây rồi gửi lại.'], $old);
    }

    // Tối đa N đánh giá mỗi ngày
    if (rate_count('review_user', (string)$user_id, 86400) >= REVIEW_DAILY_LIMIT) {
        review_back($back, ['comment' => 'Bạn đã đạt giới hạn ' . REVIEW_DAILY_LIMIT . ' đánh giá trong ngày. Vui lòng quay lại sau.'], $old);
    }

    // Mỗi người chỉ có 1 đánh giá đang chờ duyệt cho mỗi tour
    $st = $pdo->prepare('SELECT 1 FROM danh_gia WHERE ma_tour = ? AND ma_nguoi_dung = ? AND trang_thai = 0 LIMIT 1');
    $st->execute([$tour_id, $user_id]);
    if ($st->fetchColumn()) {
        review_back($back, ['comment' => 'Đánh giá trước của bạn cho tour này đang chờ duyệt. Vui lòng đợi quản trị viên xử lý.'], $old);
    }

    $st = $pdo->prepare('INSERT INTO danh_gia (ma_tour, ma_nguoi_dung, so_sao, noi_dung, trang_thai, ngay_tao) VALUES (?, ?, ?, ?, 0, NOW())');
    $st->execute([$tour_id, $user_id, $v->value('rating'), $v->value('comment')]);
    rate_hit('review_user', (string)$user_id);
} catch (Throwable $ex) {
    error_log('[review] ' . $ex->getMessage());
    review_back($back, ['comment' => MSG_SYSTEM_ERROR], $old);
}

unset($_SESSION['review_errors'], $_SESSION['review_old']);
header('Location: ' . $back . '&msg=review_sent#reviewForm');
exit();
