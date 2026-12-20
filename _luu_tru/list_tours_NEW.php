<?php
include 'db.php';
header('Content-Type: text/html; charset=UTF-8');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display to user
ini_set('log_errors', 1);

// Sanitize inputs
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$price_min = isset($_GET['price_min']) ? intval($_GET['price_min']) : 0;
$price_max = isset($_GET['price_max']) ? intval($_GET['price_max']) : 80000000;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'best_match';
$departure = isset($_GET['departure']) ? mysqli_real_escape_string($conn, $_GET['departure']) : '';
$destination = isset($_GET['destination']) ? mysqli_real_escape_string($conn, $_GET['destination']) : '';
$month = isset($_GET['month']) ? intval($_GET['month']) : 0;
$transport_raw = isset($_GET['transport']) ? $_GET['transport'] : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Parse transport methods
$transport_methods = !empty($transport_raw) ? explode(',', $transport_raw) : [];

// Build WHERE conditions
$conditions = ['1=1'];

if (!empty($search)) {
    $conditions[] = "ten_tour LIKE '%$search%'";
}

if ($price_min > 0 || $price_max < 80000000) {
    $conditions[] = "gia BETWEEN $price_min AND $price_max";
}

if (!empty($departure)) {
    $conditions[] = "noi_khoi_hanh = '$departure'";
}

if (!empty($destination)) {
    $conditions[] = "mien = '$destination'";
}

if ($month > 0) {
    $month_str = str_pad($month, 2, '0', STR_PAD_LEFT);
    $conditions[] = "(lich_khoi_hanh_cu LIKE '%/$month_str/%' OR lich_khoi_hanh_cu LIKE '%/$month/%' OR lich_khoi_hanh_cu = 'Theo yêu cầu' OR lich_khoi_hanh_cu IS NULL OR lich_khoi_hanh_cu = '')";
}

// Transport method filtering
if (!empty($transport_methods)) {
    $transport_conditions = [];
    foreach ($transport_methods as $method) {
        $method = trim($method);
        if ($method === 'bus') {
            $transport_conditions[] = "(thoi_luong REGEXP 'xe|bus|ô tô' OR mo_ta REGEXP 'xe|bus|ô tô')";
        } elseif ($method === 'airplane') {
            $transport_conditions[] = "(thoi_luong REGEXP 'máy bay|bay|airplane|flight' OR mo_ta REGEXP 'máy bay|bay|airplane|flight')";
        }
    }
    if (!empty($transport_conditions)) {
        $conditions[] = '(' . implode(' OR ', $transport_conditions) . ')';
    }
}

$where_clause = implode(' AND ', $conditions);

// Build ORDER BY clause
$order_by = 'ma_tour DESC';
switch ($sort) {
    case 'price_asc':
        $order_by = 'gia ASC, ma_tour DESC';
        break;
    case 'price_desc':
        $order_by = 'gia DESC, ma_tour DESC';
        break;
    case 'newest':
        $order_by = 'ma_tour DESC';
        break;
    case 'best_match':
        $order_by = 'booking_count DESC, ma_tour DESC';
        break;
}

// Pagination
$tours_per_page = 12;
$offset = ($page - 1) * $tours_per_page;

// Get total count
$sql_count = "SELECT COUNT(*) as total FROM Tours WHERE $where_clause";
$res_count = mysqli_query($conn, $sql_count);

if (!$res_count) {
    echo '<div class="alert alert-danger">Lỗi truy vấn: ' . mysqli_error($conn) . '</div>';
    exit;
}

$row_count = mysqli_fetch_assoc($res_count);
$total_tours = $row_count['total'];
$total_pages = ceil($total_tours / $tours_per_page);

// Build main query
if ($sort === 'best_match') {
    $sql = "SELECT t.*, COALESCE(SUM(b.so_nguoi), 0) as booking_count
             FROM Tours t
             LEFT JOIN don_dat_tour b ON t.ma_tour = b.ma_tour AND b.trang_thai != N'Đã hủy'
             WHERE $where_clause
             GROUP BY t.ma_tour
             ORDER BY $order_by
             LIMIT $offset, $tours_per_page";
} else {
    $sql = "SELECT * FROM Tours WHERE $where_clause ORDER BY $order_by LIMIT $offset, $tours_per_page";
}

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<div class="alert alert-danger">Lỗi truy vấn tours: ' . mysqli_error($conn) . '</div>';
    exit;
}

// Output result count
echo '<span id="result-count-display">';
if ($total_tours == 0) {
    echo '<span class="count">0</span> tour';
} elseif ($total_tours == 1) {
    echo '<span class="count">1</span> tour';
} else {
    echo '<span class="count">' . number_format($total_tours) . '</span> tour';
}
echo '</span>';

// Output tour cards
echo '<div id="tour-cards-container" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">';

if (mysqli_num_rows($result) > 0) {
    while ($tour = mysqli_fetch_assoc($result)) {
        $tour_id = $tour['ma_tour'];
        
        // Calculate availability
        $sql_booked = "SELECT SUM(so_nguoi) as booked FROM don_dat_tour WHERE ma_tour = $tour_id AND trang_thai != N'Đã hủy'";
        $res_booked = mysqli_query($conn, $sql_booked);
        $row_booked = mysqli_fetch_assoc($res_booked);
        $booked = $row_booked['booked'] ? $row_booked['booked'] : 0;
        $max_people = $tour['so_cho_toi_da'] ? $tour['so_cho_toi_da'] : 10;
        $remaining = $max_people - $booked;
        
        // Availability badge
        $availability_badge = '';
        if ($remaining <= 0) {
            $availability_badge = '<span class="badge bg-danger">Hết chỗ</span>';
        } elseif ($remaining <= 5) {
            $availability_badge = '<span class="badge bg-warning text-dark">Còn ' . $remaining . ' chỗ</span>';
        } else {
            $availability_badge = '<span class="badge bg-success">Còn chỗ</span>';
        }
        ?>
        <div class="col">
            <div class="card-tour-premium">
                <div class="card-img-wrapper">
                    <span class="badge-top-left tiet-kiem">Tiết kiệm</span>
                    <img src="<?php echo htmlspecialchars($tour['anh_dai_dien']); ?>" alt="<?php echo htmlspecialchars($tour['ten_tour']); ?>" style="width: 100%; height: 220px; object-fit: cover;">
                    <div class="card-img-overlay-bottom"></div>
                    <span class="rating-badge">ESG: 84 | LEI: 70</span>
                    <a href="detail.php?id=<?php echo $tour_id; ?>" class="btn-quick-view">
                        <i class="bi bi-eye"></i> Xem chi tiết
                    </a>
                </div>
                
                <div class="card-info-overlap">
                    <a href="detail.php?id=<?php echo $tour_id; ?>">
                        <h5 class="tour-title"><?php echo htmlspecialchars($tour['ten_tour']); ?></h5>
                    </a>
                    
                    <div class="tour-meta-grid">
                        <div class="tour-meta-item">
                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($tour['noi_khoi_hanh'] ?: 'TP.HCM'); ?>
                        </div>
                        <div class="tour-meta-item">
                            <i class="bi bi-clock"></i> <?php echo htmlspecialchars($tour['thoi_luong']); ?>
                        </div>
                    </div>
                    
                    <div class="departure-dates">
                        <?php if (!empty($tour['lich_khoi_hanh_cu'])): ?>
                            <span class="date-pill"><?php echo htmlspecialchars($tour['lich_khoi_hanh_cu']); ?></span>
                        <?php else: ?>
                            <span class="date-pill">Theo yêu cầu</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-2">
                        <?php echo $availability_badge; ?>
                    </div>
                    
                    <div class="card-footer-flex">
                        <div class="pb-2">
                            <div class="price-label">Giá từ:</div>
                            <div class="price-value"><?php echo number_format($tour['gia']); ?>đ</div>
                        </div>
                        <a href="detail.php?id=<?php echo $tour_id; ?>" class="btn-book-corner">Xem chi tiết</a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
} else {
    echo '<div class="col-12 text-center py-5">
            <img src="https://cdn-icons-png.flaticon.com/512/6134/6134065.png" width="80" class="mb-3 opacity-25">
            <p class="fs-5 text-muted">Không tìm thấy tour nào phù hợp với yêu cầu của bạn.</p>
          </div>';
}

echo '</div>';

// Output pagination
if ($total_pages > 1) {
    echo '<ul class="pagination justify-content-center" id="pagination-container">';
    
    // Previous button
    if ($page > 1) {
        echo '<li class="page-item"><a class="page-link" data-page="' . ($page - 1) . '" href="#">&laquo;</a></li>';
    } else {
        echo '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }
    
    // Page numbers
    $start_page = max(1, $page - 2);
    $end_page = min($total_pages, $page + 2);
    
    if ($start_page > 1) {
        echo '<li class="page-item"><a class="page-link" data-page="1" href="#">1</a></li>';
        if ($start_page > 2) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $page) {
            echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            echo '<li class="page-item"><a class="page-link" data-page="' . $i . '" href="#">' . $i . '</a></li>';
        }
    }
    
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" data-page="' . $total_pages . '" href="#">' . $total_pages . '</a></li>';
    }
    
    // Next button
    if ($page < $total_pages) {
        echo '<li class="page-item"><a class="page-link" data-page="' . ($page + 1) . '" href="#">&raquo;</a></li>';
    } else {
        echo '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }
    
    echo '</ul>';
} else {
    echo '<ul class="pagination justify-content-center" id="pagination-container"></ul>';
}
?>
