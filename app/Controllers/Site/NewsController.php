<?php 
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}
include APP_PATH . '/bootstrap.php'; 

// Trang này tự xử lý lỗi truy vấn (hiển thị trạng thái lỗi thân thiện + ghi log) thay vì để PHP in ra câu SQL.
mysqli_report(MYSQLI_REPORT_OFF);

// CSRF Token dùng chung (hàm csrf_token() nằm trong app/bootstrap.php)
csrf_token();

// ══════════════════════════════════════════════════════════════
// HÀM HỖ TRỢ (prefix news_ để không xung đột với file khác)
// ══════════════════════════════════════════════════════════════

/** Escape HTML an toàn cho mọi dữ liệu xuất ra trang. */
function news_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Đọc tham số GET dạng chuỗi (bỏ qua mảng để tránh lỗi "Array to string"). */
function news_get(string $key, string $default = ''): string
{
    return (isset($_GET[$key]) && is_string($_GET[$key])) ? $_GET[$key] : $default;
}

/** Chỉ chấp nhận URL http/https hợp lệ (chặn javascript:, data:, ...). Trả về chuỗi rỗng nếu không hợp lệ. */
function news_safe_url($url): string
{
    $url = trim((string)$url);
    if (anh_la_noi_bo($url)) {
        return $url;   // ảnh lưu trong thư mục image/ của website
    }
    if ($url === '' || strlen($url) > 500) {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        return '';
    }
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
}

/** Địa chỉ đầy đủ cho thẻ og:image / dữ liệu có cấu trúc (mạng xã hội cần địa chỉ tuyệt đối): ảnh nội bộ được ghép với địa chỉ website. */
function news_og_url(string $u): string
{
    global $site_base;
    return ($u !== '' && !preg_match('#^https?://#i', $u)) ? $site_base . '/' . ltrim($u, '/') : $u;
}

/** Mã hóa các ký tự có thể phá vỡ cú pháp url('...') trong thuộc tính style. */
function news_css_url(string $url): string
{
    return str_replace(
        ["'", '"', '(', ')', '\\', ' ', "\n", "\r", '<', '>'],
        ['%27', '%22', '%28', '%29', '%5C', '%20', '', '', '%3C', '%3E'],
        $url
    );
}

/**
 * Chuẩn hóa nguồn video: CHỈ chấp nhận YouTube (youtube.com, youtu.be, youtube-nocookie.com).
 * Trả về ID 11 ký tự hoặc null. Không bao giờ chèn URL do người dùng nhập trực tiếp vào iframe.
 */
function news_youtube_id($url): ?string
{
    $url = trim((string)$url);
    if ($url === '' || strlen($url) > 500) {
        return null;
    }
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) {
        return $url;
    }
    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) {
        return null;
    }
    if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }
    $host = preg_replace('/^(www\.|m\.)/', '', strtolower($parts['host']));
    $path = $parts['path'] ?? '';
    $id = null;

    if ($host === 'youtu.be') {
        $segments = explode('/', ltrim($path, '/'));
        $id = $segments[0] ?? null;
    } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
        if ($path === '/watch') {
            parse_str($parts['query'] ?? '', $q);
            $id = (isset($q['v']) && is_string($q['v'])) ? $q['v'] : null;
        } elseif (preg_match('#^/(embed|shorts|live|v)/([^/?\#]+)#', $path, $m)) {
            $id = $m[2];
        }
    }

    return (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) ? $id : null;
}

/** Cắt đoạn mô tả ngắn từ văn bản thuần. */
function news_excerpt($text, int $len = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    if (mb_strlen($text, 'UTF-8') <= $len) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $len - 1, 'UTF-8')) . '…';
}

/**
 * Nội dung bài viết -> HTML an toàn. Mọi ký tự đều được escape trước, chỉ nhận cú pháp đơn giản sau:
 *   ## Tiêu đề mục        (h2)        ### Tiêu đề nhỏ   (h3)
 *   - mục danh sách       (ul/li)     **chữ đậm**       (strong)
 *   ![Chú thích](https://link-anh)    (ảnh đứng riêng một dòng, có chú thích)
 * Dòng trống = tách đoạn. HTML người dùng gõ vào không bao giờ được thực thi.
 */
function news_render_content($text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", trim((string)$text));
    if ($text === '') {
        return '';
    }
    // Định dạng chữ trong một dòng: escape trước, rồi mới đổi **đậm** (không cho phép thẻ HTML nào khác)
    $inline = static function (string $s): string {
        return preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', news_e($s));
    };
    $html = '';
    $para = [];
    $list = [];
    $flush = static function () use (&$html, &$para, &$list, $inline): void {
        if ($para) {
            $html .= '<p>' . implode('<br>', array_map($inline, $para)) . '</p>';
            $para = [];
        }
        if ($list) {
            $html .= '<ul>' . implode('', array_map(static function ($li) use ($inline) { return '<li>' . $inline($li) . '</li>'; }, $list)) . '</ul>';
            $list = [];
        }
    };
    foreach (explode("\n", $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            $flush();
            continue;
        }
        if (preg_match('/^(#{2,3})\s+(.+)$/u', $line, $m)) {
            $flush();
            $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
            $html .= '<' . $tag . '>' . $inline($m[2]) . '</' . $tag . '>';
        } elseif (preg_match('/^!\[(.*?)\]\((\S+?)\)$/u', $line, $m) && news_safe_url($m[2]) !== '') {
            $flush();
            $cap = trim($m[1]);
            $html .= '<figure class="news-figure"><img src="' . news_e(news_safe_url($m[2])) . '" alt="' . news_e($cap) . '" loading="lazy" onerror="this.closest(\'figure\').style.display=\'none\'">'
                . ($cap !== '' ? '<figcaption>' . news_e($cap) . '</figcaption>' : '') . '</figure>';
        } elseif (preg_match('/^[-*]\s+(.+)$/u', $line, $m)) {
            if ($para) { $flush(); }
            $list[] = $m[1];
        } else {
            if ($list) { $flush(); }
            $para[] = $line;
        }
    }
    $flush();
    return $html;
}

/** Tên miền hiển thị của link nguồn (vd: vnexpress.net). */
function news_source_host($url): string
{
    $safe = news_safe_url($url);
    if ($safe === '') {
        return '';
    }
    $host = parse_url($safe, PHP_URL_HOST);
    return $host ? preg_replace('/^www\./i', '', strtolower($host)) : '';
}

/** Chạy truy vấn có tham số, trả về mảng dòng; trả về null nếu lỗi (đã ghi log). */
function news_query(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log('news.php prepare lỗi: ' . mysqli_error($conn));
        return null;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('news.php execute lỗi: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return null;
    }
    $rows = [];
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

// Địa chỉ gốc của site (dùng cho canonical / Open Graph / link chia sẻ). Host được kiểm tra định dạng để tránh giả mạo header.
$host_hdr = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host_hdr)) {
    $host_hdr = 'localhost';
}
$scheme_hdr = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$site_base = $scheme_hdr . '://' . $host_hdr . $base_dir;

// Cột VideoURL là cột bổ sung (xem migration cuối web_du_lich.sql). Nếu chưa chạy migration thì trang vẫn hoạt động, chỉ không có video.
$has_video_col = false;
$rc = mysqli_query($conn, "SHOW COLUMNS FROM tin_tuc LIKE 'duong_dan_video'");
if ($rc && mysqli_num_rows($rc) > 0) {
    $has_video_col = true;
}

// ── XỬ LÝ ĐĂNG KÝ NHẬN BẢN TIN QUA EMAIL (NEWSLETTER SUBSCRIPTION) ──
$subscribe_result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (
    (isset($_POST['action']) && $_POST['action'] === 'subscribe_newsletter') ||
    isset($_POST['btnSubscribeNews'])
)) {
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
               || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

    $email = trim((string)($_POST['email'] ?? ($_POST['subscribe_email'] ?? '')));
    $csrf = $_POST['csrf_token'] ?? '';

    $res_status = '';
    $res_message = '';
    $email_sent = false;
    $newsletter_marker = 'Đăng ký nhận cẩm nang du lịch (Bản tin Miền Tây Travel từ news.php)';

    if (!csrf_check(is_string($csrf) ? $csrf : null)) {
        // 1. Kiểm tra CSRF Token
        $res_status = 'error';
        $res_message = 'Phiên làm việc đã hết hạn. Vui lòng làm mới trang và thử lại!';
    } elseif (!empty($_SESSION['news_sub_last']) && (time() - (int)$_SESSION['news_sub_last']) < 8) {
        // 2. Giới hạn tần suất gửi (chống spam)
        $res_status = 'error';
        $res_message = 'Bạn thao tác hơi nhanh. Vui lòng đợi vài giây rồi thử lại!';
    } elseif ($email === '') {
        $res_status = 'invalid_email';
        $res_message = 'Vui lòng nhập địa chỉ email của bạn!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $res_status = 'invalid_email';
        $res_message = 'Địa chỉ email không hợp lệ. Vui lòng nhập đúng định dạng (ví dụ: hoten@gmail.com)!';
    } else {
        $_SESSION['news_sub_last'] = time();

        // 3. Email đã đăng ký bản tin trước đó chưa (lưu trong bảng contacts hiện có)
        $exists = news_query(
            $conn,
            "SELECT ma_lien_he FROM lien_he WHERE email = ? AND noi_dung = ? LIMIT 1",
            'ss',
            [$email, $newsletter_marker]
        );

        if ($exists === null) {
            $res_status = 'error';
            $res_message = 'Hệ thống đang gặp lỗi kết nối cơ sở dữ liệu. Vui lòng thử lại sau!';
        } elseif (count($exists) > 0) {
            $res_status = 'already_subscribed';
            $res_message = 'Địa chỉ email ' . news_e($email) . ' đã được đăng ký nhận bản tin trước đó!';
        } else {
            // 4. Lưu email
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO lien_he (ho_ten, email, so_dien_thoai, noi_dung, trang_thai, ngay_tao) VALUES (?, ?, NULL, ?, 0, NOW())");
            $saved = false;
            if ($stmt_insert) {
                $fullName = 'Độc giả Bản Tin';
                mysqli_stmt_bind_param($stmt_insert, "sss", $fullName, $email, $newsletter_marker);
                $saved = mysqli_stmt_execute($stmt_insert);
                if (!$saved) {
                    error_log('news.php lưu bản tin lỗi: ' . mysqli_stmt_error($stmt_insert));
                }
                mysqli_stmt_close($stmt_insert);
            }

            if (!$saved) {
                $res_status = 'error';
                $res_message = 'Hệ thống đang gặp sự cố khi lưu thông tin. Vui lòng thử lại sau ít phút!';
            } else {
                // Đổi CSRF token mới để chống gửi lặp
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // 5. Email xác nhận qua gui_mail(): ghi nhật ký trước, gửi sau; lỗi gửi không ảnh hưởng việc lưu đăng ký.
                $news_link = news_e(app_url('news.php'));
                $kq_mail = gui_mail(
                    $email,
                    'Xác nhận đăng ký nhận bản tin & cẩm nang du lịch - Miền Tây Travel',
                    '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:auto;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden">'
                    . '<div style="background:#1a3c6e;color:#fff;padding:24px;text-align:center"><h2 style="margin:0">MIỀN TÂY TRAVEL</h2></div>'
                    . '<div style="padding:24px;color:#334155;line-height:1.6">'
                    . '<p>Xin chào Quý khách,</p>'
                    . '<p>Bạn đã đăng ký nhận bản tin của <strong>Miền Tây Travel</strong> với email <strong>' . news_e($email) . '</strong>.</p>'
                    . '<p>Chúng tôi sẽ gửi các bài viết cẩm nang du lịch và thông tin tour mới khi có cập nhật.</p>'
                    . '<p><a href="' . $news_link . '" style="display:inline-block;background:#FF6B00;color:#fff;padding:10px 22px;border-radius:30px;text-decoration:none;font-weight:bold">Xem tin tức du lịch</a></p>'
                    . '<p style="font-size:13px;color:#64748b">Cần hỗ trợ? Gọi hotline <strong>0382 123 805</strong>.</p>'
                    . '</div></div>'
                );
                $email_sent = $kq_mail['ok'] && $kq_mail['gui_that'];
                if ($email_sent) {
                    $res_status = 'success';
                    $res_message = 'Đăng ký thành công! Email xác nhận đã được gửi đến ' . news_e($email) . '. Vui lòng kiểm tra hộp thư!';
                } else {
                    $res_status = 'partial_success';
                    $res_message = 'Đã lưu địa chỉ ' . news_e($email) . ' vào danh sách nhận bản tin. Hiện hệ thống chưa gửi được email xác nhận (dịch vụ gửi thư chưa sẵn sàng), nhưng đăng ký của bạn vẫn được ghi nhận.';
                }
            }
        }
    }

    // Nếu gửi bằng AJAX, trả về JSON ngay lập tức
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => $res_status,
            'message' => $res_message,
            'email_sent' => $email_sent,
            'csrf_token' => $_SESSION['csrf_token']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $subscribe_result = [
        'status' => $res_status,
        'message' => $res_message,
        'email_sent' => $email_sent
    ];
}

// ══════════════════════════════════════════════════════════════
// CHẾ ĐỘ HIỂN THỊ: CHI TIẾT BÀI VIẾT (?id=) hoặc DANH SÁCH
// ══════════════════════════════════════════════════════════════
$video_col = $has_video_col ? 'duong_dan_video' : 'NULL AS duong_dan_video';
$is_detail = isset($_GET['id']);
$load_error = false;

$article = null;
$related_news = [];
$article_video_id = null;

$search = '';
$category = 'all';
$page = 1;
$total_items = 0;
$total_pages = 0;
$categories_list = [];
$total_all_news = 0;
$featured_list = [];
$news_rows = [];
$video_items = [];

if ($is_detail) {
    // ── CHI TIẾT BÀI VIẾT ──
    $news_id = ctype_digit(news_get('id')) ? (int)news_get('id') : 0;
    if ($news_id > 0) {
        $rows = news_query(
            $conn,
            "SELECT ma_tin, tieu_de, mo_ta, noi_dung, anh_dai_dien, duong_dan_nguon, {$video_col}, chuyen_muc, ngay_dang FROM tin_tuc WHERE ma_tin = ? AND trang_thai = 1 LIMIT 1",
            'i',
            [$news_id]
        );
        if ($rows === null) {
            $load_error = true;
        } elseif (count($rows) > 0) {
            $article = $rows[0];
        }
    }

    if ($article) {
        $article_video_id = news_youtube_id($article['duong_dan_video'] ?? '');
        // Bài liên quan: ưu tiên cùng chuyên mục, sau đó theo ngày đăng mới nhất
        $related_news = news_query(
            $conn,
            "SELECT ma_tin, tieu_de, mo_ta, anh_dai_dien, chuyen_muc, ngay_dang FROM tin_tuc WHERE trang_thai = 1 AND ma_tin <> ? ORDER BY (chuyen_muc = ?) DESC, ngay_dang DESC, ma_tin DESC LIMIT 3",
            'is',
            [(int)$article['ma_tin'], (string)$article['chuyen_muc']]
        ) ?? [];
    } else {
        http_response_code(404);
    }

    if ($article) {
        $page_title = $article['tieu_de'] . ' - Cẩm nang du lịch MIỀNTÂY TRAVEL';
        $meta_desc = news_excerpt(!empty($article['mo_ta']) ? $article['mo_ta'] : ($article['noi_dung'] ?? ''), 160);
        $canonical = $site_base . '/news.php?id=' . (int)$article['ma_tin'];
        $og_image = news_safe_url($article['anh_dai_dien'] ?? '');
        $og_type = 'article';
    } else {
        $page_title = 'Không tìm thấy bài viết - MIỀNTÂY TRAVEL';
        $meta_desc = 'Bài viết bạn tìm không tồn tại hoặc đã được gỡ.';
        $canonical = $site_base . '/news.php';
        $og_image = '';
        $og_type = 'website';
    }
} else {
    // ── DANH SÁCH TIN TỨC ──
    $search = trim(news_get('search'));
    if (mb_strlen($search, 'UTF-8') > 100) {
        $search = mb_substr($search, 0, 100, 'UTF-8');
    }
    $category = trim(news_get('category', 'all'));
    if ($category === '') {
        $category = 'all';
    }
    $page = max(1, (int)news_get('page', '1'));

    // Danh mục có thật trong database
    $cats = news_query($conn, "SELECT chuyen_muc, COUNT(*) AS total FROM tin_tuc WHERE trang_thai = 1 AND chuyen_muc IS NOT NULL AND chuyen_muc <> '' GROUP BY chuyen_muc ORDER BY total DESC, chuyen_muc ASC");
    if ($cats === null) {
        $load_error = true;
    } else {
        $categories_list = $cats;
        foreach ($cats as $c_row) {
            $total_all_news += (int)$c_row['total'];
        }
    }

    // Bài NỔI BẬT: quy tắc rõ ràng = 3 bài mới đăng gần nhất có ảnh; chỉ hiện khi không lọc/tìm kiếm và kho bài đủ lớn (>= 5)
    $filtering = ($search !== '' || $category !== 'all');
    $exclude_sql = '';
    if (!$filtering && $total_all_news >= 5) {
        $featured_list = news_query(
            $conn,
            "SELECT ma_tin, tieu_de, mo_ta, anh_dai_dien, duong_dan_nguon, {$video_col}, chuyen_muc, ngay_dang FROM tin_tuc WHERE trang_thai = 1 AND anh_dai_dien IS NOT NULL AND anh_dai_dien <> '' ORDER BY ngay_dang DESC, ma_tin DESC LIMIT 3"
        ) ?? [];
        if (count($featured_list) > 0) {
            $ids = array_map(static function ($r) { return (int)$r['ma_tin']; }, $featured_list);
            $exclude_sql = ' AND ma_tin NOT IN (' . implode(',', $ids) . ')'; // chỉ chứa số nguyên lấy từ DB
        }
    }

    // Điều kiện lọc (tham số hóa, escape ký tự đặc biệt của LIKE)
    $where = ['trang_thai = 1'];
    $types = '';
    $params = [];
    if ($search !== '') {
        $like = '%' . addcslashes($search, '\\%_') . '%';
        $where[] = '(tieu_de LIKE ? OR mo_ta LIKE ? OR chuyen_muc LIKE ?)';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    if ($category !== 'all') {
        $where[] = 'chuyen_muc = ?';
        $types .= 's';
        $params[] = $category;
    }
    $where_sql = implode(' AND ', $where) . $exclude_sql;

    $limit = 6;
    $cnt = news_query($conn, "SELECT COUNT(*) AS total FROM tin_tuc WHERE $where_sql", $types, $params);
    if ($cnt === null) {
        $load_error = true;
    } else {
        $total_items = (int)($cnt[0]['total'] ?? 0);
    }
    $total_pages = (int)ceil($total_items / $limit);
    if ($total_pages > 0 && $page > $total_pages) {
        $page = $total_pages;
    }
    $offset = ($page - 1) * $limit;

    $list_params = $params;
    $list_params[] = $limit;
    $list_params[] = $offset;
    $news_rows = news_query(
        $conn,
        "SELECT ma_tin, tieu_de, mo_ta, anh_dai_dien, duong_dan_nguon, {$video_col}, chuyen_muc, ngay_dang FROM tin_tuc WHERE $where_sql ORDER BY ngay_dang DESC, ma_tin DESC LIMIT ? OFFSET ?",
        $types . 'ii',
        $list_params
    );
    if ($news_rows === null) {
        $load_error = true;
        $news_rows = [];
    }

    // Video khám phá: chỉ lấy bài có VideoURL là link YouTube hợp lệ
    if ($has_video_col && $search === '') {
        $vrows = news_query(
            $conn,
            "SELECT ma_tin, tieu_de, mo_ta, anh_dai_dien, duong_dan_video, chuyen_muc, ngay_dang FROM tin_tuc WHERE trang_thai = 1 AND duong_dan_video IS NOT NULL AND duong_dan_video <> '' ORDER BY ngay_dang DESC, ma_tin DESC LIMIT 12"
        ) ?? [];
        foreach ($vrows as $v) {
            $vid = news_youtube_id($v['duong_dan_video']);
            if ($vid !== null) {
                $v['video_id'] = $vid;
                $video_items[] = $v;
                if (count($video_items) >= 6) {
                    break;
                }
            }
        }
    }

    $page_title = 'Cẩm nang du lịch & Tin tức - MIỀNTÂY TRAVEL';
    $meta_desc = 'Cẩm nang du lịch, kinh nghiệm, lễ hội và ẩm thực được tuyển chọn bởi Miền Tây Travel.';
    if ($search !== '') {
        $page_title = 'Tìm kiếm "' . $search . '" - Tin tức du lịch MIỀNTÂY TRAVEL';
    } elseif ($category !== 'all') {
        $page_title = 'Chuyên mục ' . $category . ' - Tin tức du lịch MIỀNTÂY TRAVEL';
    }
    // Canonical: trang tìm kiếm không đưa vào chỉ mục để tránh nội dung trùng lặp
    $canon_q = [];
    if ($category !== 'all') { $canon_q['category'] = $category; }
    if ($page > 1) { $canon_q['page'] = $page; }
    $canonical = $site_base . '/news.php' . ($canon_q ? '?' . http_build_query($canon_q) : '');
    $og_image = !empty($featured_list) ? news_safe_url($featured_list[0]['anh_dai_dien'] ?? '') : '';
    $og_type = 'website';
}
$noindex = ($is_detail && !$article) || (!$is_detail && $search !== '');

// Ảnh dự phòng khi ảnh gốc lỗi / bị chặn
$news_fallback_img = 'image/giao-dien/giao-dien-7c6d614752.jpg';

// Giao diện: Views/site/news.php
require VIEW_PATH . '/site/news.php';
