<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Kiểm tra quyền Admin (trước mọi đầu ra)
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}

// Trang chỉ đọc: không nhận thao tác ghi nào.
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit('Trang điều hành tour chỉ cho phép xem.');
}

include APP_PATH . '/bootstrap.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

function op_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function op_fetch_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

function op_date($v): string
{
    $ts = $v ? strtotime((string)$v) : false;
    return $ts ? date('d/m/Y', $ts) : '—';
}

$valid_date = function ($s) {
    $s = is_string($s) ? trim($s) : '';
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : '';
};

// --- Bộ lọc ---
$SCOPES = ['upcoming' => 'Sắp khởi hành', 'past' => 'Đã khởi hành', 'all' => 'Tất cả'];
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$scope = isset($_GET['scope']) && is_string($_GET['scope']) && isset($SCOPES[$_GET['scope']]) ? $_GET['scope'] : 'upcoming';
$status_val = isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], ['Chờ xác nhận', 'Đã duyệt'], true) ? $_GET['status'] : '';
$date_from = $valid_date($_GET['date_from'] ?? '');
$date_to = $valid_date($_GET['date_to'] ?? '');

// Đơn đã hủy không phải là khách của đoàn nên không tính vào điều hành.
$where = ["b.trang_thai <> 'Đã hủy'", "b.trang_thai <> 'Chờ thanh toán'", 'b.ngay_khoi_hanh IS NOT NULL'];
$types = '';
$params = [];

if ($scope === 'upcoming') {
    $where[] = 'b.ngay_khoi_hanh >= CURDATE()';
} elseif ($scope === 'past') {
    $where[] = 'b.ngay_khoi_hanh < CURDATE()';
}
if ($q !== '') {
    $where[] = '(t.ten_tour LIKE ? OR t.noi_khoi_hanh LIKE ?)';
    $types .= 'ss';
    array_push($params, '%' . $q . '%', '%' . $q . '%');
}
if ($status_val !== '') {
    $where[] = 'b.trang_thai = ?';
    $types .= 's';
    $params[] = $status_val;
}
if ($date_from !== '') {
    $where[] = 'b.ngay_khoi_hanh >= ?';
    $types .= 's';
    $params[] = $date_from;
}
if ($date_to !== '') {
    $where[] = 'b.ngay_khoi_hanh <= ?';
    $types .= 's';
    $params[] = $date_to;
}
$where_sql = implode(' AND ', $where);

$filter_params = [
    'q' => $q, 'scope' => $scope === 'upcoming' ? '' : $scope, 'status' => $status_val,
    'date_from' => $date_from, 'date_to' => $date_to,
];
$has_filter = count(array_filter($filter_params, function ($v) { return $v !== ''; })) > 0;

$group_sql = "SELECT b.ma_tour, t.ten_tour, t.anh_dai_dien, t.noi_khoi_hanh, b.ngay_khoi_hanh,
        COUNT(b.ma_don) AS Orders, COALESCE(SUM(b.so_nguoi), 0) AS Guests,
        SUM(b.trang_thai = 'Chờ xác nhận') AS PendingOrders, SUM(b.trang_thai = 'Đã duyệt') AS ApprovedOrders
    FROM don_dat_tour b
    JOIN tours t ON b.ma_tour = t.ma_tour
    WHERE $where_sql
    GROUP BY b.ma_tour, t.ten_tour, t.anh_dai_dien, t.noi_khoi_hanh, b.ngay_khoi_hanh";

$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total_groups = 0;
$total_orders = 0;
$total_guests = 0;
$total_pages = 1;
$offset = 0;
$groups = [];
$details = [];
$load_error = '';

try {
    $tot = op_fetch_all(
        $conn,
        "SELECT COUNT(*) AS Groups_, COALESCE(SUM(g.Orders), 0) AS Orders_, COALESCE(SUM(g.Guests), 0) AS Guests_ FROM ($group_sql) g",
        $types,
        $params
    )[0] ?? [];
    $total_groups = (int)($tot['Groups_'] ?? 0);
    $total_orders = (int)($tot['Orders_'] ?? 0);
    $total_guests = (int)($tot['Guests_'] ?? 0);
    $total_pages = max(1, (int)ceil($total_groups / $limit));
    if ($page > $total_pages) {
        $page = $total_pages;
    }
    $offset = ($page - 1) * $limit;

    $dir = $scope === 'past' ? 'DESC' : 'ASC';
    $groups = op_fetch_all(
        $conn,
        "$group_sql ORDER BY b.ngay_khoi_hanh $dir, t.ten_tour ASC LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$limit, $offset])
    );

    // Danh sách khách của từng đoàn trong trang hiện tại.
    foreach ($groups as $i => $g) {
        $dt = ['Đã duyệt', 'Chờ xác nhận'];
        $details[$i] = op_fetch_all(
            $conn,
            "SELECT ma_don, ten_khach_hang, so_dien_thoai, so_nguoi, trang_thai, phuong_thuc_thanh_toan, trang_thai_thanh_toan
             FROM don_dat_tour
             WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND trang_thai <> 'Đã hủy' AND trang_thai <> 'Chờ thanh toán'" . ($status_val !== '' ? ' AND trang_thai = ?' : '') . '
             ORDER BY ma_don DESC',
            $status_val !== '' ? 'iss' : 'is',
            $status_val !== '' ? [(int)$g['ma_tour'], $g['ngay_khoi_hanh'], $status_val] : [(int)$g['ma_tour'], $g['ngay_khoi_hanh']]
        );
    }
} catch (mysqli_sql_exception $e) {
    error_log('admin_tour_operations load error: ' . $e->getMessage());
    $load_error = 'Không tải được dữ liệu điều hành tour. Vui lòng thử lại sau.';
}

// Giao diện: Views/admin/tour_operations.php
require VIEW_PATH . '/admin/tour_operations.php';
