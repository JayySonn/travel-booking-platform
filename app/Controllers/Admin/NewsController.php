<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Guard: chưa đăng nhập admin thì chuyển về trang đăng nhập
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}

include APP_PATH . '/bootstrap.php';
// Lưu ý: navbar_admin.php xuất HTML ngay dòng đầu nên KHÔNG được include ở đây;
// nó được include trong <body> bên dưới, sau khi các lệnh header() chuyển hướng đã xử lý xong.

const NEWS_PER_PAGE = 10;
const NEWS_MO_TA_TOI_DA = 300; // mô tả ngắn tối đa 300 ký tự (hiện ở thẻ bài viết trang chủ)
$news_sorts = ['moi' => 'Mới nhất', 'cu' => 'Cũ nhất', 'tieu_de' => 'Tiêu đề A → Z'];
$news_categories = ['Cẩm nang', 'Kinh nghiệm', 'Lễ hội', 'Ẩm thực'];

/** Đọc tham số dạng chuỗi (bỏ qua mảng). */
function adm_news_str(array $src, string $key): string
{
    return (isset($src[$key]) && is_string($src[$key])) ? trim($src[$key]) : '';
}

/** Ảnh: link http/https hợp lệ hoặc đường dẫn ảnh trong thư mục image/; trả về '' nếu không hợp lệ. */
function adm_news_clean_anh(string $u): string
{
    return anh_url_hop_le($u) ? $u : '';
}

/** Chỉ nhận URL http/https hợp lệ (chặn javascript:, data:, ...); trả về '' nếu không hợp lệ. */
function adm_news_clean_url(string $u): string
{
    return ($u !== '' && strlen($u) <= 500 && preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL)) ? $u : '';
}

/** Video chỉ nhận YouTube. */
function adm_news_is_youtube(string $u): bool
{
    $host = preg_replace('/^(www\.|m\.)/', '', strtolower((string)parse_url($u, PHP_URL_HOST)));
    return in_array($host, ['youtube.com', 'youtu.be', 'youtube-nocookie.com'], true);
}

// Các cột bổ sung (VideoURL ở migration cuối web_du_lich.sql) có thể chưa tồn tại ở môi trường khác
$news_cols = [];
$rc = mysqli_query($conn, "SHOW COLUMNS FROM tin_tuc");
if ($rc) {
    while ($c = mysqli_fetch_assoc($rc)) { $news_cols[$c['Field']] = true; }
}
$has_video_col   = isset($news_cols['duong_dan_video']);
$has_content_col = isset($news_cols['noi_dung']);
$has_status_col  = isset($news_cols['trang_thai']);

// --- Bộ lọc (dùng cho danh sách và để quay lại đúng trang sau khi thao tác) ---
$src_filters = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$f_q    = adm_news_str($src_filters, 'q');
$f_cat  = adm_news_str($src_filters, 'cat');
$f_st   = adm_news_str($src_filters, 'st');
if (!in_array($f_st, ['', '1', '0'], true)) { $f_st = ''; }
$f_sx   = adm_news_str($src_filters, 'sx');
if (!isset($news_sorts[$f_sx])) { $f_sx = 'moi'; }
$f_page = max(1, (int)adm_news_str($src_filters, 'page'));
$filter_params = ['q' => $f_q, 'cat' => $f_cat, 'st' => $f_st, 'sx' => ($f_sx === 'moi' ? '' : $f_sx)];
$back_url = 'admin_news.php' . (($qs = http_build_query(array_filter($filter_params + ['page' => $f_page > 1 ? $f_page : ''], function ($v) { return $v !== '' && $v !== null; }))) !== '' ? '?' . $qs : '');

$csrf = csrf_token();
$add_errors = [];
$add_old = ['title' => '', 'category' => 'Cẩm nang', 'image_url' => '', 'source_url' => '', 'video_url' => '', 'description' => '', 'content' => '', 'status' => '1'];
$show_form = (adm_news_str($_GET, 'action') === 'add');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = adm_news_str($_POST, 'action');
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
        header('Location: ' . $back_url);
        exit();
    }

    // ── Thêm tin ──
    if ($action === 'add') {
        $show_form = true;
        foreach ($add_old as $k => $_) { $add_old[$k] = adm_news_str($_POST, $k); }
        $img = adm_news_clean_anh($add_old['image_url']);
        $src = adm_news_clean_url($add_old['source_url']);
        $vid = adm_news_clean_url($add_old['video_url']);

        if ($add_old['title'] === '' || mb_strlen($add_old['title'], 'UTF-8') > 255) {
            $add_errors['title'] = 'Tiêu đề là bắt buộc và tối đa 255 ký tự.';
        }
        if (!in_array($add_old['category'], $news_categories, true)) {
            $add_errors['category'] = 'Vui lòng chọn chuyên mục hợp lệ.';
        }
        if ($add_old['image_url'] !== '' && $img === '') {
            $add_errors['image_url'] = 'Link ảnh phải là URL http:// hoặc https:// hợp lệ, hoặc đường dẫn ảnh trong thư mục image/.';
        }
        // Bài tự viết (có nội dung) không cần link báo gốc; bài chỉ dẫn link báo thì bắt buộc có link
        if ($add_old['source_url'] !== '' && $src === '') {
            $add_errors['source_url'] = 'Link báo gốc phải là URL bắt đầu bằng http:// hoặc https://.';
        } elseif ($add_old['source_url'] === '' && $add_old['content'] === '') {
            $add_errors['content'] = 'Hãy nhập nội dung bài viết hoặc dán link báo gốc.';
        }
        if (!in_array($add_old['status'], ['0', '1'], true)) {
            $add_errors['status'] = 'Trạng thái không hợp lệ.';
        }
        if ($add_old['video_url'] !== '' && ($vid === '' || !adm_news_is_youtube($vid))) {
            $add_errors['video_url'] = 'Link video chỉ chấp nhận YouTube (youtube.com, youtu.be).';
        }
        if (mb_strlen($add_old['description'], 'UTF-8') > NEWS_MO_TA_TOI_DA) {
            $add_errors['description'] = 'Mô tả ngắn tối đa ' . NEWS_MO_TA_TOI_DA . ' ký tự.';
        }

        if (!$add_errors) {
            $img = anh_noi_bo_hoa($img, 'tin-tuc');   // dán link ngoài thì tự tải ảnh về thư mục image/
            $cols = ['tieu_de', 'mo_ta', 'anh_dai_dien', 'duong_dan_nguon', 'chuyen_muc', 'ngay_dang'];
            $vals = [$add_old['title'], $add_old['description'], $img, $src, $add_old['category'], date('Y-m-d')];
            if ($has_video_col)   { $cols[] = 'duong_dan_video'; $vals[] = ($vid === '' ? null : $vid); }
            if ($has_content_col) { $cols[] = 'noi_dung';  $vals[] = ($add_old['content'] === '' ? null : $add_old['content']); }
            if ($has_status_col)  { $cols[] = 'trang_thai';   $vals[] = ($add_old['status'] === '0' ? 0 : 1); }
            $sql = 'INSERT INTO tin_tuc (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
            try {
                $stmt = mysqli_prepare($conn, $sql);
                $types = '';
                foreach ($cols as $c) { $types .= ($c === 'trang_thai') ? 'i' : 's'; }
                mysqli_stmt_bind_param($stmt, $types, ...$vals);
                mysqli_stmt_execute($stmt);
                $ok = mysqli_stmt_affected_rows($stmt) === 1;
                $new_id = (int)mysqli_stmt_insert_id($stmt);
                mysqli_stmt_close($stmt);
                if ($ok) {
                    ghi_nhat_ky('them_bai_viet', 'tin_tuc', $new_id, null, ['tieu_de' => $add_old['title'], 'trang_thai' => ($add_old['status'] === '0' ? 0 : 1)]);
                    flash_set('success', 'Đã đăng tin “' . $add_old['title'] . '”.');
                    header('Location: admin_news.php');
                    exit();
                }
                $add_errors['_form'] = 'Không thể lưu tin tức lúc này. Vui lòng thử lại.';
            } catch (mysqli_sql_exception $e) {
                error_log('admin_news lỗi thêm tin: ' . $e->getMessage());
                $add_errors['_form'] = 'Không thể lưu tin tức lúc này. Vui lòng thử lại.';
            }
        } else {
            $add_errors['_form'] = 'Vui lòng kiểm tra lại các trường được đánh dấu bên dưới.';
        }
    }
    // ── Ẩn / Hiện ──
    elseif ($action === 'set_status' && $has_status_col) {
        $id = (int)adm_news_str($_POST, 'id');
        $new = adm_news_str($_POST, 'value') === '1' ? 1 : 0;
        try {
            $stmt = mysqli_prepare($conn, 'SELECT tieu_de FROM tin_tuc WHERE ma_tin = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$found) {
                flash_set('danger', 'Không tìm thấy bài viết.');
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE tin_tuc SET trang_thai = ? WHERE ma_tin = ?');
                mysqli_stmt_bind_param($stmt, 'ii', $new, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                ghi_nhat_ky($new === 1 ? 'hien_bai_viet' : 'an_bai_viet', 'tin_tuc', $id, null, ['tieu_de' => $found['tieu_de'], 'trang_thai' => $new]);
                flash_set('success', ($new === 1 ? 'Đã hiển thị bài viết “' : 'Đã ẩn bài viết “') . $found['tieu_de'] . '”' . ($new === 1 ? ' trên website.' : ' khỏi website.'));
            }
        } catch (mysqli_sql_exception $e) {
            error_log('admin_news lỗi đổi trạng thái: ' . $e->getMessage());
            flash_set('danger', 'Không thể đổi trạng thái lúc này. Vui lòng thử lại.');
        }
        header('Location: ' . $back_url);
        exit();
    }
    // ── Xóa ──
    elseif ($action === 'delete') {
        $id = (int)adm_news_str($_POST, 'id');
        try {
            $stmt = mysqli_prepare($conn, 'SELECT tieu_de FROM tin_tuc WHERE ma_tin = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$found) {
                flash_set('danger', 'Không tìm thấy bài viết cần xóa.');
            } else {
                $stmt = mysqli_prepare($conn, 'DELETE FROM tin_tuc WHERE ma_tin = ?');
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $deleted = mysqli_stmt_affected_rows($stmt) === 1;
                mysqli_stmt_close($stmt);
                if ($deleted) { ghi_nhat_ky('xoa_bai_viet', 'tin_tuc', $id, ['tieu_de' => $found['tieu_de']], null); }
                flash_set($deleted ? 'success' : 'danger', $deleted ? 'Đã xóa bài viết “' . $found['tieu_de'] . '”.' : 'Không thể xóa bài viết lúc này.');
            }
        } catch (mysqli_sql_exception $e) {
            error_log('admin_news lỗi xóa: ' . $e->getMessage());
            flash_set('danger', 'Không thể xóa bài viết vì đang được liên kết với dữ liệu khác.');
        }
        header('Location: ' . $back_url);
        exit();
    } else {
        flash_set('danger', 'Yêu cầu không hợp lệ.');
        header('Location: ' . $back_url);
        exit();
    }
}

// --- Danh sách tin tức (có lọc + phân trang) ---
$total = 0; $rows = []; $total_pages = 1; $cat_options = $news_categories;
if (!$show_form) {
    $rcat = mysqli_query($conn, "SELECT DISTINCT chuyen_muc FROM tin_tuc WHERE chuyen_muc IS NOT NULL AND chuyen_muc <> '' ORDER BY chuyen_muc");
    if ($rcat) { while ($c = mysqli_fetch_row($rcat)) { if (!in_array($c[0], $cat_options, true)) { $cat_options[] = $c[0]; } } }

    $where = []; $types = ''; $params = [];
    if ($f_q !== '') {
        $where[] = 'tieu_de LIKE ?'; $types .= 's';
        $params[] = '%' . addcslashes($f_q, '\\%_') . '%';
    }
    if ($f_cat !== '') { $where[] = 'chuyen_muc = ?'; $types .= 's'; $params[] = $f_cat; }
    if ($f_st !== '' && $has_status_col) {
        $where[] = $f_st === '1' ? 'trang_thai = 1' : '(trang_thai IS NULL OR trang_thai <> 1)';
    }
    $where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM tin_tuc' . $where_sql);
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
    mysqli_stmt_execute($stmt);
    $total = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
    mysqli_stmt_close($stmt);

    $total_pages = max(1, (int)ceil($total / NEWS_PER_PAGE));
    $f_page = min($f_page, $total_pages);
    $offset = ($f_page - 1) * NEWS_PER_PAGE;
    $select = 'ma_tin, tieu_de, chuyen_muc, anh_dai_dien, duong_dan_nguon, ngay_dang'
        . ($has_video_col ? ', duong_dan_video' : ", '' AS duong_dan_video")
        . ($has_status_col ? ', trang_thai' : ', 1 AS trang_thai');
    $order_sql = ['moi' => 'ngay_dang DESC, ma_tin DESC', 'cu' => 'ngay_dang ASC, ma_tin ASC', 'tieu_de' => 'tieu_de ASC, ma_tin DESC'][$f_sx];
    $stmt = mysqli_prepare($conn, "SELECT $select FROM tin_tuc$where_sql ORDER BY $order_sql LIMIT " . NEWS_PER_PAGE . " OFFSET $offset");
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}

function adm_news_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Giao diện: Views/admin/news.php
require VIEW_PATH . '/admin/news.php';
