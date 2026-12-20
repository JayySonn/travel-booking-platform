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
// Lưu ý: navbar_admin.php xuất HTML ngay dòng đầu nên được include trong <body>, sau khi mọi header() đã xử lý.

/** Đọc tham số POST dạng chuỗi (bỏ qua mảng). */
function adm_edit_news_str(string $key): string
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : '';
}

/** Chỉ nhận URL http/https hợp lệ; trả về '' nếu không hợp lệ. */
function admin_news_clean_url($url): string
{
    $url = trim((string)$url);
    if ($url === '' || strlen($url) > 500 || !preg_match('#^https?://#i', $url)) {
        return '';
    }
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
}

/** Video chỉ chấp nhận YouTube (youtube.com / youtu.be / youtube-nocookie.com). */
function admin_news_is_youtube($url): bool
{
    $p = parse_url($url);
    if (!$p || empty($p['host'])) {
        return false;
    }
    $host = preg_replace('/^(www\.|m\.)/', '', strtolower($p['host']));
    return in_array($host, ['youtube.com', 'youtu.be', 'youtube-nocookie.com'], true);
}

function adm_edit_news_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// 1. LẤY BÀI VIẾT CẦN SỬA
$id = (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])) ? (int)$_GET['id'] : 0;
$row = null;
if ($id > 0) {
    $stmt_sel = mysqli_prepare($conn, "SELECT * FROM tin_tuc WHERE ma_tin = ?");
    mysqli_stmt_bind_param($stmt_sel, "i", $id);
    mysqli_stmt_execute($stmt_sel);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_sel));
    mysqli_stmt_close($stmt_sel);
}
if (!$row) {
    flash_set('danger', 'Không tìm thấy bài viết cần sửa.');
    header('Location: admin_news.php');
    exit();
}

// Cột bổ sung có thể chưa tồn tại ở môi trường khác (VideoURL: migration cuối web_du_lich.sql)
$cols = [];
$rc = mysqli_query($conn, "SHOW COLUMNS FROM tin_tuc");
if ($rc) {
    while ($c = mysqli_fetch_assoc($rc)) { $cols[$c['Field']] = true; }
}
$has_video_col   = isset($cols['duong_dan_video']);
$has_content_col = isset($cols['noi_dung']);
$has_status_col  = isset($cols['trang_thai']);

$categories = ['Cẩm nang', 'Kinh nghiệm', 'Lễ hội', 'Ẩm thực'];
if (!empty($row['chuyen_muc']) && !in_array($row['chuyen_muc'], $categories, true)) {
    $categories[] = $row['chuyen_muc']; // giữ chuyên mục cũ đang có để không bị đổi ngầm
}

$errors = [];
$csrf = csrf_token();

// 2. XỬ LÝ LƯU (CSRF + validate + prepared statement)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = adm_edit_news_str('title');
    $category    = adm_edit_news_str('category');
    $image_raw   = adm_edit_news_str('image_url');
    $source_raw  = adm_edit_news_str('source_url');
    $video_raw   = adm_edit_news_str('video_url');
    $description = adm_edit_news_str('description');
    $content     = adm_edit_news_str('content');
    $status_raw  = adm_edit_news_str('status');

    $image_url  = anh_url_hop_le($image_raw) ? $image_raw : '';
    $source_url = admin_news_clean_url($source_raw);
    $video_url  = admin_news_clean_url($video_raw);

    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang.';
    } else {
        if ($title === '' || mb_strlen($title, 'UTF-8') > 255) {
            $errors['title'] = 'Tiêu đề là bắt buộc và tối đa 255 ký tự.';
        }
        if (!in_array($category, $categories, true)) {
            $errors['category'] = 'Vui lòng chọn chuyên mục hợp lệ.';
        }
        if ($image_raw !== '' && $image_url === '') {
            $errors['image_url'] = 'Link ảnh phải là URL http:// hoặc https:// hợp lệ, hoặc đường dẫn ảnh trong thư mục image/.';
        }
        if ($source_raw !== '' && $source_url === '') {
            $errors['source_url'] = 'Link nguồn phải là URL bắt đầu bằng http:// hoặc https://.';
        }
        if ($video_raw !== '' && ($video_url === '' || !admin_news_is_youtube($video_url))) {
            $errors['video_url'] = 'Link video chỉ chấp nhận YouTube (youtube.com, youtu.be).';
        }
        if (mb_strlen($description, 'UTF-8') > 300) {
            $errors['description'] = 'Mô tả ngắn tối đa 300 ký tự.';
        }
        if ($source_raw === '' && $content === '' && !$has_content_col) {
            $errors['source_url'] = 'Cần có link báo gốc hoặc nội dung bài viết.';
        } elseif ($source_raw === '' && $content === '') {
            $errors['content'] = 'Hãy nhập nội dung bài viết hoặc dán link báo gốc.';
        }
        if (!in_array($status_raw, ['0', '1'], true)) {
            $errors['status'] = 'Trạng thái không hợp lệ.';
        }
        if ($errors) {
            $errors['_form'] = 'Vui lòng kiểm tra lại các trường được đánh dấu bên dưới.';
        }
    }

    if (!$errors) {
        $image_url = anh_noi_bo_hoa($image_url, 'tin-tuc');   // dán link ngoài thì tự tải ảnh về thư mục image/
        $set = ['tieu_de = ?', 'chuyen_muc = ?', 'anh_dai_dien = ?', 'duong_dan_nguon = ?', 'mo_ta = ?'];
        $vals = [$title, $category, $image_url, $source_url, $description];
        if ($has_status_col)  { $set[] = 'trang_thai = ?'; $vals[] = (int)$status_raw; }
        if ($has_video_col)   { $set[] = 'duong_dan_video = ?'; $vals[] = ($video_url === '' ? null : $video_url); }
        if ($has_content_col) { $set[] = 'noi_dung = ?';  $vals[] = $content; }
        $vals[] = $id;
        try {
            $stmt_up = mysqli_prepare($conn, 'UPDATE tin_tuc SET ' . implode(', ', $set) . ' WHERE ma_tin = ?');
            // Kiểu tham số theo từng cột: trang_thai là số nguyên, còn lại là chuỗi; tham số cuối là ma_tin
            $kieu = '';
            foreach ($set as $s) { $kieu .= (strpos($s, 'trang_thai') === 0) ? 'i' : 's'; }
            mysqli_stmt_bind_param($stmt_up, $kieu . 'i', ...$vals);
            mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);
            ghi_nhat_ky('sua_bai_viet', 'tin_tuc', $id,
                ['tieu_de' => $row['tieu_de'], 'trang_thai' => $row['trang_thai'] ?? null],
                ['tieu_de' => $title, 'trang_thai' => $has_status_col ? (int)$status_raw : null]);
            flash_set('success', 'Đã cập nhật bài viết “' . $title . '”.');
            header('Location: admin_news.php');
            exit();
        } catch (mysqli_sql_exception $e) {
            error_log('admin_edit_news lỗi lưu: ' . $e->getMessage());
            $errors['_form'] = 'Không thể lưu bài viết lúc này. Vui lòng thử lại.';
        }
    }
    // Giữ lại dữ liệu vừa nhập để hiển thị lại form
    $row = array_merge($row, [
        'tieu_de' => $title, 'chuyen_muc' => $category, 'anh_dai_dien' => $image_raw, 'duong_dan_nguon' => $source_raw,
        'duong_dan_video' => $video_raw, 'mo_ta' => $description, 'noi_dung' => $content,
    ]);
}
$adm_title = 'Chỉnh sửa tin tức';
$adm_crumbs = null;

// Giao diện: Views/admin/edit_news.php
require VIEW_PATH . '/admin/edit_news.php';
