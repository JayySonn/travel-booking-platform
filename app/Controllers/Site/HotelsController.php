<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}
include APP_PATH . '/bootstrap.php';
require_once APP_PATH . '/Helpers/hotel_flight.php';

// ── Tham số & kiểm tra hợp lệ (lỗi hiển thị cạnh trường, không bỏ URL) ─────────────
$errors = [];
$today = hf_today();

$destination = hf_in('destination');
if (hf_len($destination) > 100) {
    $destination = mb_substr($destination, 0, 100, 'UTF-8');
}
$checkin_raw  = hf_in('checkin');
$checkout_raw = hf_in('checkout');
$guests_raw   = hf_in('guests');
$rooms_raw    = hf_in('rooms');
$stars_raw    = hf_in('stars');
$minp_raw     = hf_in('min_price');
$maxp_raw     = hf_in('max_price');
$sort         = hf_in('sort');
if (!in_array($sort, ['price_asc', 'price_desc', 'stars_desc'], true)) {
    $sort = '';
}

// Ngày nhận / trả phòng
$checkin = $checkout = null;
$nights = 0;
if ($checkin_raw !== '' || $checkout_raw !== '') {
    if ($checkin_raw === '') {
        $errors['checkin'] = 'Vui lòng chọn ngày nhận phòng.';
    } elseif (!($checkin = hf_date($checkin_raw))) {
        $errors['checkin'] = 'Ngày nhận phòng không hợp lệ.';
    } elseif ($checkin < $today) {
        $errors['checkin'] = 'Ngày nhận phòng không được trước hôm nay.';
        $checkin = null;
    }
    if ($checkout_raw === '') {
        $errors['checkout'] = 'Vui lòng chọn ngày trả phòng.';
    } elseif (!($checkout = hf_date($checkout_raw))) {
        $errors['checkout'] = 'Ngày trả phòng không hợp lệ.';
    }
    if ($checkin && $checkout) {
        $nights = (int)$checkin->diff($checkout)->format('%r%a');
        if ($nights < 1) {
            $errors['checkout'] = 'Ngày trả phòng phải sau ngày nhận phòng.';
        } elseif ($nights > 30) {
            $errors['checkout'] = 'Thời gian lưu trú tối đa 30 đêm.';
        }
    }
    if (isset($errors['checkin']) || isset($errors['checkout'])) {
        $checkin = $checkout = null;
        $nights = 0;
    }
}
$dates_ok = ($checkin && $checkout && $nights >= 1);

// Số phòng / số khách
$rooms = 1;
if ($rooms_raw !== '') {
    $r = hf_int($rooms_raw);
    if ($r === null || $r < 1 || $r > 10) {
        $errors['rooms'] = 'Số phòng từ 1 đến 10.';
    } else {
        $rooms = $r;
    }
}
$guests = 2;
$guests_given = false;
if ($guests_raw !== '') {
    $g = hf_int($guests_raw);
    if ($g === null || $g < 1 || $g > 60) {
        $errors['guests'] = 'Số khách từ 1 đến 60.';
    } else {
        $guests = $g;
        $guests_given = true;
    }
}

// Hạng sao, khoảng giá
$stars = null;
if ($stars_raw !== '') {
    $s = hf_int($stars_raw);
    if ($s === null || $s < 1 || $s > 5) {
        $errors['stars'] = 'Hạng sao từ 1 đến 5.';
    } else {
        $stars = $s;
    }
}
$min_price = $max_price = null;
if ($minp_raw !== '') {
    $v = hf_int($minp_raw);
    if ($v === null || $v > 100000000) {
        $errors['min_price'] = 'Giá tối thiểu không hợp lệ.';
    } else {
        $min_price = $v;
    }
}
if ($maxp_raw !== '') {
    $v = hf_int($maxp_raw);
    if ($v === null || $v > 100000000) {
        $errors['max_price'] = 'Giá tối đa không hợp lệ.';
    } else {
        $max_price = $v;
    }
}
if ($min_price !== null && $max_price !== null && $min_price > $max_price) {
    $errors['max_price'] = 'Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.';
    $min_price = $max_price = null;
}

// Tiện nghi (tách từ cột Amenities của phòng; chỉ các nhóm từ khóa phổ biến)
$amenity_groups = [
    'wifi'      => ['Wifi', 'bi-wifi', ['wifi']],
    'pool'      => ['Hồ bơi', 'bi-water', ['hồ bơi', 'bể bơi']],
    'breakfast' => ['Ăn sáng', 'bi-cup-hot', ['ăn sáng', 'buffet']],
    'gym'       => ['Phòng gym', 'bi-heart-pulse', ['gym']],
    'ac'        => ['Điều hòa', 'bi-snow', ['điều hòa']],
];
$amen_sel = [];
if (isset($_GET['amenity']) && is_array($_GET['amenity'])) {
    foreach ($_GET['amenity'] as $a) {
        if (is_string($a) && isset($amenity_groups[$a]) && !in_array($a, $amen_sel, true)) {
            $amen_sel[] = $a;
        }
    }
}

$page = max(1, min(1000, (int)(hf_int(hf_in('page', '1')) ?? 1)));
$per_page = 6;

// ── Truy vấn ────────────────────────────────────────────────────────────────────
$room_sql = '';
$room_types = '';
$room_params = [];
if ($guests_given) {
    $room_sql .= ' AND (COALESCE(r.suc_chua_nguoi_lon,0) + COALESCE(r.suc_chua_tre_em,0)) * ? >= ?';
    $room_types .= 'ii';
    array_push($room_params, $rooms, $guests);
}
if ($min_price !== null) {
    $room_sql .= ' AND r.gia_moi_dem >= ?';
    $room_types .= 'i';
    $room_params[] = $min_price;
}
if ($max_price !== null) {
    $room_sql .= ' AND r.gia_moi_dem <= ?';
    $room_types .= 'i';
    $room_params[] = $max_price;
}

$hotel_sql = '';
$hotel_types = '';
$hotel_params = [];
if ($destination !== '') {
    $like = '%' . addcslashes($destination, '\\%_') . '%';
    $hotel_sql .= ' AND (h.thanh_pho LIKE ? OR h.ten_khach_san LIKE ? OR h.dia_chi LIKE ?)';
    $hotel_types .= 'sss';
    array_push($hotel_params, $like, $like, $like);
}
if ($stars !== null) {
    $hotel_sql .= ' AND h.so_sao = ?';
    $hotel_types .= 'i';
    $hotel_params[] = $stars;
}
foreach ($amen_sel as $key) {
    $conds = [];
    foreach ($amenity_groups[$key][2] as $kw) {
        $conds[] = 'ra.tien_nghi LIKE ?';
        $hotel_types .= 's';
        $hotel_params[] = '%' . addcslashes($kw, '\\%_') . '%';
    }
    $hotel_sql .= " AND EXISTS (SELECT 1 FROM phong_khach_san ra WHERE ra.ma_khach_san = h.ma_khach_san AND ra.trang_thai = 'Available' AND (" . implode(' OR ', $conds) . '))';
}

$from_sql = "FROM khach_san h JOIN phong_khach_san r ON r.ma_khach_san = h.ma_khach_san AND r.trang_thai = 'Available'{$room_sql} WHERE h.trang_thai = 'Active'{$hotel_sql} GROUP BY h.ma_khach_san";
$all_types = $room_types . $hotel_types;
$all_params = array_merge($room_params, $hotel_params);

$load_error = false;
$total = 0;
$hotels = [];
$cnt = hf_query($conn, "SELECT COUNT(*) AS c FROM (SELECT h.ma_khach_san {$from_sql}) t", $all_types, $all_params);
if ($cnt === null) {
    $load_error = true;
} else {
    $total = (int)($cnt[0]['c'] ?? 0);
}
$total_pages = (int)ceil($total / $per_page);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}
$order = [
    'price_asc'  => 'min_price ASC, h.so_sao DESC, h.ma_khach_san ASC',
    'price_desc' => 'min_price DESC, h.so_sao DESC, h.ma_khach_san ASC',
    'stars_desc' => 'h.so_sao DESC, min_price ASC, h.ma_khach_san ASC',
    ''           => 'h.ma_khach_san ASC',
][$sort];
if (!$load_error && $total > 0) {
    $lp = $all_params;
    $lp[] = $per_page;
    $lp[] = ($page - 1) * $per_page;
    $hotels = hf_query(
        $conn,
        "SELECT h.ma_khach_san, h.ten_khach_san, h.dia_chi, h.thanh_pho, h.so_sao, h.anh_dai_dien,
                MIN(r.gia_moi_dem) AS min_price, COUNT(r.ma_phong_khach_san) AS room_count,
                GROUP_CONCAT(r.tien_nghi SEPARATOR ',') AS amen
         {$from_sql} ORDER BY {$order} LIMIT ? OFFSET ?",
        $all_types . 'ii',
        $lp
    );
    if ($hotels === null) {
        $load_error = true;
        $hotels = [];
    }
}

// Gợi ý điểm đến (thành phố có khách sạn Active)
$cities = hf_query($conn, "SELECT DISTINCT thanh_pho FROM khach_san WHERE trang_thai = 'Active' AND thanh_pho <> '' ORDER BY thanh_pho") ?? [];
// Gợi ý khi gõ ô địa điểm: khu vực (kèm số khách sạn) và tên khách sạn
$goi_y = [];
foreach (hf_query($conn, "SELECT thanh_pho, COUNT(*) AS so FROM khach_san WHERE trang_thai = 'Active' AND thanh_pho <> '' GROUP BY thanh_pho ORDER BY so DESC, thanh_pho") ?? [] as $row) {
    $goi_y[] = ['loai' => 'khu_vuc', 'ten' => $row['thanh_pho'], 'so' => (int)$row['so']];
}
foreach (hf_query($conn, "SELECT ten_khach_san, thanh_pho FROM khach_san WHERE trang_thai = 'Active' ORDER BY so_sao DESC, ten_khach_san") ?? [] as $row) {
    $goi_y[] = ['loai' => 'khach_san', 'ten' => $row['ten_khach_san'], 'tp' => $row['thanh_pho']];
}

// Tham số giữ lại trong URL (phân trang, đổi sắp xếp, link chi tiết)
$keep = [];
foreach (['destination' => $destination, 'checkin' => $checkin_raw, 'checkout' => $checkout_raw, 'guests' => $guests_raw,
          'rooms' => $rooms_raw, 'stars' => $stars_raw, 'min_price' => $minp_raw, 'max_price' => $maxp_raw, 'sort' => $sort] as $k => $v) {
    if ($v !== '') {
        $keep[$k] = $v;
    }
}
if ($amen_sel) {
    $keep['amenity'] = $amen_sel;
}
// Trang vào mặc định (không tìm kiếm, không lọc): tab điểm đến + dải khách sạn. Bộ lọc chỉ hiện ở chế độ danh sách
// (sau khi tìm kiếm, hoặc bấm "Xem các địa điểm khác" / "Xem thêm các chỗ nghỉ").
$xem_tat_ca = (hf_in('xem') === 'tat_ca');
if ($xem_tat_ca) {
    $keep['xem'] = 'tat_ca';
}
$landing = (!$keep && !$errors && $page === 1);
$landing_cities = [];
if ($landing && !$load_error) {
    $ds = hf_query($conn, "SELECT h.ma_khach_san, h.ten_khach_san, h.dia_chi, h.thanh_pho, h.so_sao, h.anh_dai_dien, MIN(r.gia_moi_dem) AS min_price
        FROM khach_san h JOIN phong_khach_san r ON r.ma_khach_san = h.ma_khach_san AND r.trang_thai = 'Available'
        WHERE h.trang_thai = 'Active' AND h.thanh_pho <> ''
        GROUP BY h.ma_khach_san ORDER BY h.so_sao DESC, h.ma_khach_san ASC") ?? [];
    foreach ($ds as $row) {
        $landing_cities[$row['thanh_pho']][] = $row;
    }
    // Điểm đến nhiều khách sạn lên trước, bằng nhau thì theo tên
    uksort($landing_cities, static function ($a, $b) use ($landing_cities) {
        return [count($landing_cities[$b]), $a] <=> [count($landing_cities[$a]), $b];
    });
}
$detail_q = ['rooms' => $rooms, 'guests' => $guests];
if ($dates_ok) {
    $detail_q = ['checkin' => $checkin->format('Y-m-d'), 'checkout' => $checkout->format('Y-m-d')] + $detail_q;
}
$has_filter = ($destination !== '' || $stars !== null || $min_price !== null || $max_price !== null || $amen_sel || $dates_ok || $guests_given && ($guests !== 2 || $rooms !== 1));

$field = static function (string $name) use ($errors): string {
    return isset($errors[$name]) ? ' is-invalid' : '';
};
$err = static function (string $name) use ($errors): string {
    return isset($errors[$name])
        ? '<div class="hf-err" id="err-' . $name . '" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>' . hf_e($errors[$name]) . '</span></div>'
        : '';
};
$aria = static function (string $name) use ($errors): string {
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
};

hf_head(
    ($destination !== '' ? 'Khách sạn tại ' . $destination : 'Khách sạn & nơi lưu trú') . ' - MIỀNTÂY TRAVEL',
    'Tìm khách sạn, resort tại Miền Tây và các điểm đến khác. Đặt phòng và thanh toán trực tuyến.',
    !empty($errors) || $destination !== ''
);

// Giao diện: Views/site/hotels.php
require VIEW_PATH . '/site/hotels.php';
