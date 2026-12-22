<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
include APP_PATH . '/bootstrap.php';

// Chỉ chấp nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['reply' => 'Phương thức không hợp lệ. Chỉ chấp nhận POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Lấy tin nhắn người dùng (hỗ trợ cả JSON body và POST form data)
$rawBody = file_get_contents('php://input');
$dataInput = !empty($rawBody) ? json_decode($rawBody, true) : null;
$userMessage = '';

if (is_array($dataInput) && isset($dataInput['message'])) {
    $userMessage = trim((string)$dataInput['message']);
} elseif (isset($_POST['message'])) {
    $userMessage = trim((string)$_POST['message']);
}

// Giới hạn tần suất theo phiên (tối đa 20 tin / 60 giây) để chống lạm dụng truy vấn DB và API
$now_ts = time();
$_SESSION['chat_rate'] = array_values(array_filter($_SESSION['chat_rate'] ?? [], function ($t) use ($now_ts) {
    return ($now_ts - (int)$t) < 60;
}));
if (count($_SESSION['chat_rate']) >= 20) {
    http_response_code(429);
    echo json_encode(['reply' => 'Bạn gửi hơi nhanh. Vui lòng đợi một chút rồi hỏi tiếp nhé!', 'mode' => 'database'], JSON_UNESCAPED_UNICODE);
    exit;
}
$_SESSION['chat_rate'][] = $now_ts;

if (empty($userMessage)) {
    echo json_encode(['reply' => 'Chào bạn! Mình là Trợ lý AI của Miền Tây Travel. Bạn cần mình tư vấn lịch trình hoặc kiểm tra tour du lịch nào không?'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($userMessage, 'UTF-8') > 1000) {
    echo json_encode(['reply' => 'Câu hỏi hơi dài (tối đa 1000 ký tự). Bạn hãy rút gọn câu hỏi để mình hỗ trợ nhanh nhất nhé!'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ══════════════════════════════════════════════════════════════
// 1. CÁC HÀM TRÍCH XUẤT Ý ĐỊNH & THỰC THỂ (INTENT & ENTITY EXTRACTION)
// ══════════════════════════════════════════════════════════════

/**
 * Bóc tách ngân sách tối đa từ câu hỏi tiếng Việt
 * Hỗ trợ các định dạng: 500k, 500 nghìn, 500 ngàn, 500.000đ, 1tr5, 1.5 triệu, 2 củ, 2tr, 10 triệu...
 */
function parseUserBudget($msg) {
    $msgLower = mb_strtolower($msg, 'UTF-8');

    // 1. Dạng số lẻ triệu: 1tr5, 2tr5, 1.5 triệu, 1,5tr, 1.5tr
    if (preg_match('/(\d+)\s*(?:tr|triệu|củ)\s*(\d+)/ui', $msgLower, $m)) {
        $million = (int)$m[1];
        $fraction = (int)$m[2];
        if ($fraction < 10) $fraction *= 100000;
        else if ($fraction < 100) $fraction *= 10000;
        else $fraction *= 1000;
        return $million * 1000000 + $fraction;
    }
    if (preg_match('/(\d+[.,]\d+)\s*(?:tr|triệu|củ)/ui', $msgLower, $m)) {
        $val = (float)str_replace(',', '.', $m[1]);
        return (int)round($val * 1000000);
    }

    // 2. Dạng số nguyên triệu: 1tr, 2 triệu, 10 củ, 3tr
    if (preg_match('/(\d+)\s*(?:tr|triệu|củ)/ui', $msgLower, $m)) {
        return (int)$m[1] * 1000000;
    }

    // 3. Dạng nghìn/ngàn/k: 500k, 800 nghìn, 900 ngàn, 500 k
    if (preg_match('/(\d+)\s*(?:k|nghìn|ngàn)/ui', $msgLower, $m)) {
        return (int)$m[1] * 1000;
    }

    // 4. Dạng số đầy đủ có dấu chấm/phẩy: 500.000, 500,000, 1.000.000
    if (preg_match('/(\d{1,3}(?:[.,]\d{3})+)\s*(?:đ|vnđ|vnd|đồng)?/ui', $msgLower, $m)) {
        $clean = preg_replace('/[.,]/', '', $m[1]);
        return (int)$clean;
    }

    // 5. Dạng số trần sau từ chỉ ngân sách: dưới 500000, < 500000, không quá 500000
    if (preg_match('/(?:dưới|<|không quá|tối đa|tầm|khoảng)\s*(\d{5,9})\s*(?:đ|vnđ|vnd|đồng)?/ui', $msgLower, $m)) {
        return (int)$m[1];
    }

    return null;
}

/**
 * Bóc tách điểm đến/địa danh từ câu hỏi
 */
function parseUserDestination($msg) {
    $msgLower = mb_strtolower($msg, 'UTF-8');
    $keywords = [
        'cà mau', 'an giang', 'cần thơ', 'bạc liêu', 'sóc trăng', 
        'tiền giang', 'mỹ tho', 'bến tre', 'đồng tháp', 'vĩnh long', 
        'châu đốc', 'phú quốc', 'ninh bình', 'hạ long', 'hà giang', 
        'mộc châu', 'đà lạt', 'quy nhơn', 'lý sơn', 'phú quý', 
        'sapa', 'huế', 'nha trang', 'miền tây', 'hà nội', 'hồ chí minh', 'sài gòn'
    ];

    foreach ($keywords as $kw) {
        if (mb_strpos($msgLower, $kw) !== false) {
            return $kw;
        }
    }
    return null;
}

// ══════════════════════════════════════════════════════════════
// 2. TRUY VẤN DỮ LIỆU TOUR & GIÁ THỰC TẾ TỪ DATABASE
// ══════════════════════════════════════════════════════════════

/**
 * Lấy danh sách tour theo điều kiện ngân sách, điểm đến, ưu đãi
 * Sử dụng Prepared Statement và tính toán giá bán thực tế hiện hành (sau Flash Sale còn hiệu lực)
 */
function getToursByCondition($conn, $filters = []) {
    $now = date('Y-m-d H:i:s');
    
    // Subquery tìm flash sale giảm giá sâu nhất đang còn hiệu lực cho mỗi tour
    $sql = "
        SELECT 
            t.ma_tour, 
            t.ten_tour, 
            t.gia AS OriginalPrice, 
            t.thoi_luong, 
            t.noi_khoi_hanh, 
            t.lich_khoi_hanh_cu,
            t.mo_ta,
            fs.gia_khuyen_mai,
            fs.ngay_ket_thuc,
            fs.so_suat,
            fs.da_ban,
            COALESCE(fs.gia_khuyen_mai, t.gia) AS EffectivePrice,
            CASE WHEN fs.gia_khuyen_mai IS NOT NULL THEN 1 ELSE 0 END AS IsFlashSale
        FROM tours t
        LEFT JOIN (
            SELECT fs1.*
            FROM tour_gio_chot fs1
            INNER JOIN (
                SELECT ma_tour, MIN(gia_khuyen_mai) AS MinDiscount
                FROM tour_gio_chot
                WHERE trang_thai = 'Active' 
                  AND ngay_bat_dau <= '$now' 
                  AND ngay_ket_thuc > '$now' 
                  AND da_ban < so_suat
                GROUP BY ma_tour
            ) fs_min ON fs1.ma_tour = fs_min.ma_tour AND fs1.gia_khuyen_mai = fs_min.MinDiscount
            WHERE fs1.trang_thai = 'Active' 
              AND fs1.ngay_bat_dau <= '$now' 
              AND fs1.ngay_ket_thuc > '$now' 
              AND fs1.da_ban < fs1.so_suat
        ) fs ON t.ma_tour = fs.ma_tour
        WHERE 1=1
    ";

    $where = [];
    $types = "";
    $bindVals = [];

    // Lọc theo ngân sách tối đa
    if (!empty($filters['max_price'])) {
        $where[] = "COALESCE(fs.gia_khuyen_mai, t.gia) <= ?";
        $types .= "d";
        $bindVals[] = (float)$filters['max_price'];
    }

    // Lọc theo địa danh
    if (!empty($filters['destination'])) {
        $where[] = "(t.ten_tour LIKE ? OR t.mo_ta LIKE ? OR t.noi_khoi_hanh LIKE ?)";
        $types .= "sss";
        $kw = "%" . $filters['destination'] . "%";
        $bindVals[] = $kw;
        $bindVals[] = $kw;
        $bindVals[] = $kw;
    }

    // Lọc chỉ tour flash sale / giảm giá
    if (!empty($filters['only_flash_sale'])) {
        $where[] = "fs.gia_khuyen_mai IS NOT NULL";
    }

    if (!empty($where)) {
        $sql .= " AND " . implode(" AND ", $where);
    }

    if (!empty($filters['order_by_price_asc'])) {
        $sql .= " ORDER BY EffectivePrice ASC";
    } else {
        $sql .= " ORDER BY EffectivePrice ASC, t.ma_tour DESC";
    }

    $limit = !empty($filters['limit']) ? (int)$filters['limit'] : 4;
    $sql .= " LIMIT $limit";

    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($bindVals)) {
        mysqli_stmt_bind_param($stmt, $types, ...$bindVals);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $tours = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $tours[] = $row;
    }
    mysqli_stmt_close($stmt);

    return $tours;
}

/**
 * Lấy mức giá tour thấp nhất hiện tại trong toàn bộ hệ thống
 */
function getMinTourPriceInSystem($conn) {
    $now = date('Y-m-d H:i:s');
    $sql = "
        SELECT MIN(COALESCE(fs.gia_khuyen_mai, t.gia)) AS MinPrice
        FROM tours t
        LEFT JOIN tour_gio_chot fs ON t.ma_tour = fs.ma_tour 
            AND fs.trang_thai = 'Active' 
            AND fs.ngay_bat_dau <= '$now' 
            AND fs.ngay_ket_thuc > '$now' 
            AND fs.da_ban < fs.so_suat
    ";
    $res = mysqli_query($conn, $sql);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return (float)$row['MinPrice'];
    }
    return 999999;
}

// ══════════════════════════════════════════════════════════════
// 3. SINH CÂU TRẢ LỜI CHUẨN XÁC DỰA TRÊN DATABASE
// ══════════════════════════════════════════════════════════════

function processTourChatResponse($conn, $userMsg) {
    $msgLower = mb_strtolower($userMsg, 'UTF-8');

    // 1. Hỏi thông tin liên hệ / hotline / văn phòng
    if (preg_match('/(liên hệ|hotline|số điện thoại|sđt|địa chỉ|ở đâu|công ty|văn phòng|trụ sở)/ui', $msgLower)) {
        return "🏢 **Thông tin liên hệ chính thức Miền Tây Travel:**\n"
            . "• **Địa chỉ:** Xã Châu Thành, tỉnh Đồng Tháp\n"
            . "• **Hotline hỗ trợ:** 0382 123 805 (bấm để gọi trực tiếp)\n"
            . "• Bạn có thể gửi yêu cầu trực tuyến tại trang [Liên Hệ](contact.php) để được nhân viên tư vấn chi tiết!";
    }

    // 2. Hỏi về Khách sạn / Vé máy bay (dữ liệu khách sạn lấy từ bảng hotels/hotel_rooms; KHÔNG bịa tình trạng phòng/giá chuyến bay)
    if (preg_match('/(khách sạn|hotel|phòng nghỉ|resort|homestay)/ui', $msgLower)) {
        $dest = parseUserDestination($userMsg);
        $sqlH = "SELECT h.ten_khach_san, h.thanh_pho, h.so_sao, MIN(hr.gia_moi_dem) AS MinPrice
                 FROM khach_san h
                 JOIN phong_khach_san hr ON hr.ma_khach_san = h.ma_khach_san AND hr.trang_thai = 'Available'
                 WHERE h.trang_thai = 'Active'";
        $typesH = '';
        $bindH = [];
        if ($dest) {
            $sqlH .= " AND (h.thanh_pho LIKE ? OR h.dia_chi LIKE ?)";
            $typesH = 'ss';
            $bindH = ['%' . $dest . '%', '%' . $dest . '%'];
        }
        $sqlH .= " GROUP BY h.ma_khach_san, h.ten_khach_san, h.thanh_pho, h.so_sao ORDER BY MinPrice ASC LIMIT 4";
        $hotels = [];
        $stH = mysqli_prepare($conn, $sqlH);
        if ($stH) {
            if ($typesH !== '') { mysqli_stmt_bind_param($stH, $typesH, ...$bindH); }
            if (mysqli_stmt_execute($stH)) {
                $rsH = mysqli_stmt_get_result($stH);
                while ($rsH && ($rowH = mysqli_fetch_assoc($rsH))) { $hotels[] = $rowH; }
            }
            mysqli_stmt_close($stH);
        }
        if (!empty($hotels)) {
            $reply = "🏨 **Khách sạn đối tác trong hệ thống" . ($dest ? " tại " . mb_convert_case($dest, MB_CASE_TITLE, "UTF-8") : "") . "** (giá/đêm là giá tham khảo thấp nhất, chưa phải xác nhận còn phòng):\n\n";
            foreach ($hotels as $h) {
                $reply .= "• **" . htmlspecialchars($h['ten_khach_san']) . "** (" . (int)$h['so_sao'] . "★, " . htmlspecialchars($h['thanh_pho']) . ") — từ **" . number_format((float)$h['MinPrice'], 0, ',', '.') . "đ**/đêm\n";
            }
            $reply .= "\nBạn chọn ngày nhận/trả phòng ở tab **Khách sạn** trên [Trang chủ](index.php?tab=hotel) để xem giá theo số đêm. Tình trạng phòng thực tế do nhân viên xác nhận qua Hotline **0382 123 805**.";
            return $reply;
        }
        return "🏨 Hiện chưa có khách sạn" . ($dest ? " tại **" . mb_convert_case($dest, MB_CASE_TITLE, "UTF-8") . "**" : "") . " trong hệ thống. Bạn có thể xem tab **Khách sạn** ở [Trang chủ](index.php?tab=hotel) hoặc gọi Hotline **0382 123 805** để được hỗ trợ.";
    }
    if (preg_match('/(vé máy bay|chuyến bay|hàng không|flight|sân bay)/ui', $msgLower)) {
        return "✈️ Website **chưa kết nối hệ thống của hãng bay**, nên mình không có giá hay số chỗ còn trống theo thời gian thực và **không thể xuất vé**.\n"
            . "Bạn có thể nhập chặng bay ở tab **Vé máy bay** trên [Trang chủ](index.php?tab=flight) rồi gửi yêu cầu tư vấn qua trang Liên hệ; nhân viên sẽ báo giá và xác nhận lại. Yêu cầu tư vấn đó chưa phải là vé đã đặt hay đã xuất.\n"
            . "Cần hỗ trợ nhanh: Hotline **0382 123 805**.";
    }

    // 3. Quy trình đặt tour và thanh toán
    if (preg_match('/(đặt tour|thanh toán|vnpay|cách đặt|hướng dẫn đặt|chuyển khoản|tiền mặt)/ui', $msgLower)) {
        return "📝 **Quy trình đặt tour tại Miền Tây Travel:**\n"
            . "1. Chọn tour bạn yêu thích và bấm **[Xem chi tiết]**.\n"
            . "2. Chọn ngày khởi hành và số lượng khách tham gia.\n"
            . "3. Chọn phương thức: **Thanh toán tại văn phòng** hoặc **VNPay (ATM/QR/Visa)**.\n"
            . "4. Bấm **Xác nhận đặt tour**. Quý khách có thể theo dõi tình trạng đơn tại mục [Đơn hàng của tôi](my_bookings.php)!";
    }

    // Bóc tách ý định: Ngân sách & Điểm đến
    $budget = parseUserBudget($userMsg);
    $dest = parseUserDestination($userMsg);
    $destTitle = $dest ? mb_convert_case($dest, MB_CASE_TITLE, "UTF-8") : null;
    $isCheapest = preg_match('/(rẻ nhất|thấp nhất|tiết kiệm nhất|chi phí thấp|rẻ hơn|giá rẻ)/ui', $msgLower);
    $isFlashSale = preg_match('/(giờ chót|flash sale|giảm giá|khuyến mãi|ưu đãi|sale|đang giảm|deal)/ui', $msgLower);
    $isWeekendOrSchedule = preg_match('/(cuối tuần|thứ 7|chủ nhật|lịch khởi hành|ngày khởi hành|khi nào đi|tuần này|tháng)/ui', $msgLower);

    // TRƯỜNG HỢP 4: Khách hỏi về Tour Giờ Chót / Flash Sale / Giảm giá
    if ($isFlashSale) {
        $tours = getToursByCondition($conn, ['only_flash_sale' => true, 'limit' => 4]);
        if (!empty($tours)) {
            $reply = "🔥 **Các tour đang có chương trình GIẢM GIÁ / FLASH SALE còn hiệu lực:**\n\n";
            foreach ($tours as $t) {
                $left = max(0, (int)$t['so_suat'] - (int)$t['da_ban']);
                $discountPercent = round((1 - $t['EffectivePrice'] / $t['OriginalPrice']) * 100);
                $reply .= "• **" . htmlspecialchars($t['ten_tour']) . "**\n";
                $reply .= "  - Giá ưu đãi: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách *(Giá gốc: " . number_format($t['OriginalPrice'], 0, ',', '.') . "đ, Giảm {$discountPercent}%)*\n";
                $reply .= "  - Thời lượng: " . ($t['thoi_luong'] ?: 'Theo lịch') . " | Khởi hành: " . ($t['noi_khoi_hanh'] ?: 'Miền Tây') . "\n";
                $reply .= "  - Còn lại: **{$left} suất** ưu đãi\n";
                $reply .= "  - 👉 [Xem chi tiết và đặt chỗ ngay](detail.php?id={$t['ma_tour']})\n\n";
            }
            $reply .= "Quý khách bấm vào liên kết để xem chi tiết và giữ chỗ với giá ưu đãi nhé!";
            return $reply;
        } else {
            $minPrice = getMinTourPriceInSystem($conn);
            return "Hiện tại chưa có chương trình Tour Giờ Chót hoặc Flash Sale nào đang mở. Mức giá tour tốt nhất hiện nay tại Miền Tây Travel chỉ từ **" . number_format($minPrice, 0, ',', '.') . "đ** / khách. Quý khách có thể xem danh sách tour giá tốt hoặc liên hệ Hotline **0382 123 805** để nhận ưu đãi mới nhất nhé!";
        }
    }

    // TRƯỜNG HỢP 5: Khách hỏi về Ngân sách cụ thể (VD: "Có tour nào dưới 500k không?", "Tour Cà Mau dưới 2 triệu")
    if ($budget !== null) {
        $filterParams = [
            'max_price' => $budget,
            'limit' => 4
        ];
        if ($dest) {
            $filterParams['destination'] = $dest;
        }

        $tours = getToursByCondition($conn, $filterParams);

        if (!empty($tours)) {
            // Có tour phù hợp với ngân sách
            $prefix = $dest ? "đến **{$destTitle}** " : "";
            $reply = "Dưới đây là các tour {$prefix}có mức giá dưới **" . number_format($budget, 0, ',', '.') . "đ** / khách:\n\n";
            foreach ($tours as $t) {
                $reply .= "• **" . htmlspecialchars($t['ten_tour']) . "**\n";
                if ($t['IsFlashSale']) {
                    $reply .= "  - Giá bán: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách *(Đang Flash Sale! Giá gốc: " . number_format($t['OriginalPrice'], 0, ',', '.') . "đ)*\n";
                } else {
                    $reply .= "  - Giá bán: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách\n";
                }
                $reply .= "  - Thời lượng: " . ($t['thoi_luong'] ?: 'Theo lịch trình') . " | Khởi hành: " . ($t['noi_khoi_hanh'] ?: 'Miền Tây') . "\n";
                $reply .= "  - 👉 [Xem chi tiết tour](detail.php?id={$t['ma_tour']})\n\n";
            }
            $reply .= "Bạn bấm vào tour để xem chi tiết lịch trình và đặt vé nhé!";
            return $reply;
        } else {
            // KHÔNG CÓ TOUR NÀO THỎA MÃN NGÂN SÁCH -> Trả lời trung thực, không bịa tour, không đề xuất tour vượt ngân sách như thể phù hợp!
            if ($dest) {
                // Kiểm tra xem điểm đến đó có tour nào với giá khác không
                $destTours = getToursByCondition($conn, ['destination' => $dest, 'limit' => 3]);
                if (!empty($destTours)) {
                    $minDestPrice = $destTours[0]['EffectivePrice'];
                    $reply = "Rất tiếc, hiện tại Miền Tây Travel **chưa có tour đi {$destTitle} với mức giá dưới " . number_format($budget, 0, ',', '.') . "đ**.\n\n";
                    $reply .= "Các hành trình đi **{$destTitle}** hiện có mức giá từ **" . number_format($minDestPrice, 0, ',', '.') . "đ** / khách:\n";
                    foreach ($destTours as $dt) {
                        $reply .= "• **" . htmlspecialchars($dt['ten_tour']) . "** — Giá: **" . number_format($dt['EffectivePrice'], 0, ',', '.') . "đ** (" . ($dt['thoi_luong'] ?: 'Theo lịch') . ") 👉 [Xem tour](detail.php?id={$dt['ma_tour']})\n";
                    }
                    $reply .= "\nBạn có muốn tham khảo các tour này không hoặc liên hệ Hotline **0382 123 805** để được thiết kế lịch trình riêng theo ngân sách nhé!";
                    return $reply;
                } else {
                    return "Rất tiếc, hiện tại hệ thống chưa có tour đến **{$destTitle}** với mức giá dưới **" . number_format($budget, 0, ',', '.') . "đ** (hiện chưa có tour cố định tới điểm này). Bạn vui lòng liên hệ Hotline **0382 123 805** để được nhân viên hỗ trợ thiết kế chuyến đi riêng nhé!";
                }
            } else {
                // Không có tour nào dưới ngân sách trên toàn hệ thống
                $minPrice = getMinTourPriceInSystem($conn);
                $cheapestTours = getToursByCondition($conn, ['order_by_price_asc' => true, 'limit' => 2]);
                $reply = "Rất tiếc, hiện tại Miền Tây Travel **chưa có tour nào có mức giá dưới " . number_format($budget, 0, ',', '.') . "đ** / khách.\n\n";
                $reply .= "Mức giá tour tiết kiệm nhất hiện có tại hệ thống là từ **" . number_format($minPrice, 0, ',', '.') . "đ** / khách:\n";
                foreach ($cheapestTours as $ct) {
                    $reply .= "• **" . htmlspecialchars($ct['ten_tour']) . "** — Giá: **" . number_format($ct['EffectivePrice'], 0, ',', '.') . "đ** (" . ($ct['thoi_luong'] ?: '1 ngày') . ") 👉 [Xem tour](detail.php?id={$ct['ma_tour']})\n";
                }
                $reply .= "\nBạn có muốn tham khảo các tour giá tốt này không, hoặc liên hệ Hotline **0382 123 805** để được tư vấn gói phù hợp nhất nhé!";
                return $reply;
            }
        }
    }

    // TRƯỜNG HỢP 6: Khách hỏi "Tour nào rẻ nhất?" / "Giá rẻ"
    if ($isCheapest) {
        $filterParams = ['order_by_price_asc' => true, 'limit' => 3];
        if ($dest) $filterParams['destination'] = $dest;
        $tours = getToursByCondition($conn, $filterParams);
        if (!empty($tours)) {
            $prefix = $dest ? "đi **{$destTitle}** " : "";
            $reply = "💰 **Top tour {$prefix}có mức giá tốt nhất hiện tại:**\n\n";
            foreach ($tours as $t) {
                $reply .= "• **" . htmlspecialchars($t['ten_tour']) . "**\n";
                if ($t['IsFlashSale']) {
                    $reply .= "  - Giá ưu đãi: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách *(Đang giảm giá từ " . number_format($t['OriginalPrice'], 0, ',', '.') . "đ)*\n";
                } else {
                    $reply .= "  - Giá bán: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách\n";
                }
                $reply .= "  - Thời lượng: " . ($t['thoi_luong'] ?: 'Trong ngày') . " | Khởi hành từ: " . ($t['noi_khoi_hanh'] ?: 'Miền Tây') . "\n";
                $reply .= "  - 👉 [Xem chi tiết và đặt chỗ](detail.php?id={$t['ma_tour']})\n\n";
            }
            $reply .= "Bạn bấm vào liên kết để xem chi tiết lịch trình và đặt chỗ nhé!";
            return $reply;
        }
    }

    // TRƯỜNG HỢP 7: Khách hỏi tour theo Điểm đến cụ thể (không kèm ngân sách)
    if ($dest) {
        $tours = getToursByCondition($conn, ['destination' => $dest, 'limit' => 4]);
        if (!empty($tours)) {
            $reply = "🏝️ **Các hành trình đi {$destTitle} hiện có tại Miền Tây Travel:**\n\n";
            foreach ($tours as $t) {
                $reply .= "• **" . htmlspecialchars($t['ten_tour']) . "**\n";
                if ($t['IsFlashSale']) {
                    $reply .= "  - Giá ưu đãi: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách *(Đang Flash Sale! Giá gốc: " . number_format($t['OriginalPrice'], 0, ',', '.') . "đ)*\n";
                } else {
                    $reply .= "  - Giá: **" . number_format($t['EffectivePrice'], 0, ',', '.') . "đ** / khách\n";
                }
                $reply .= "  - Thời lượng: " . ($t['thoi_luong'] ?: 'Theo lịch') . " | Khởi hành: " . ($t['noi_khoi_hanh'] ?: 'Miền Tây') . "\n";
                $reply .= "  - 👉 [Xem chi tiết tour](detail.php?id={$t['ma_tour']})\n\n";
            }
            $reply .= "Bạn bấm vào tour để xem chi tiết lịch trình hoặc liên hệ Hotline **0382 123 805** để được tư vấn thêm!";
            return $reply;
        } else {
            return "Dạ hiện tại hệ thống chưa có tour cố định đến **{$destTitle}**. Quý khách có thể liên hệ Hotline **0382 123 805** để được nhân viên hỗ trợ thiết kế tour riêng theo yêu cầu của đoàn nhé!";
        }
    }

    // TRƯỜNG HỢP 8: Khách hỏi về Lịch khởi hành / Tour cuối tuần
    if ($isWeekendOrSchedule) {
       $sql_lkh = "SELECT t.ma_tour, t.ten_tour, t.gia, t.thoi_luong, t.lich_khoi_hanh_cu, t.noi_khoi_hanh,
                           l_agg.so_chuyen AS LichConCho,
                           l_agg.gan_nhat AS LichGanNhat
                    FROM tours t
                    LEFT JOIN (
                        SELECT ma_tour, COUNT(*) AS so_chuyen, MIN(ngay_khoi_hanh) AS gan_nhat
                        FROM lich_khoi_hanh
                        WHERE do_quan_tri = 1 AND trang_thai = 'hoat_dong' AND ngay_khoi_hanh >= CURDATE() AND da_dat < so_cho
                        GROUP BY ma_tour
                    ) l_agg ON l_agg.ma_tour = t.ma_tour
                    WHERE l_agg.so_chuyen > 0
                       OR (
                           NOT EXISTS (
                               SELECT 1 FROM lich_khoi_hanh lx
                               WHERE lx.ma_tour = t.ma_tour AND lx.do_quan_tri = 1 AND lx.trang_thai = 'hoat_dong' AND lx.ngay_khoi_hanh >= CURDATE()
                           )
                           AND t.lich_khoi_hanh_cu IS NOT NULL AND t.lich_khoi_hanh_cu != ''
                       )
                    ORDER BY (l_agg.gan_nhat IS NULL) ASC, l_agg.gan_nhat ASC, t.ma_tour DESC
                    LIMIT 3";
        $res = mysqli_query($conn, $sql_lkh);
        $reply = "📅 **Lịch khởi hành tour tại Miền Tây Travel:**\n\n";
        if ($res && mysqli_num_rows($res) > 0) {
            while ($row = mysqli_fetch_assoc($res)) {
                $reply .= "• **" . htmlspecialchars($row['ten_tour']) . "**\n";
                $lich_con = (int)($row['LichConCho'] ?? 0);
                $lich_txt = $lich_con > 0
                    ? ($lich_con > 1 ? $lich_con . ' chuyến còn chỗ (gần nhất ' . date('d/m/Y', strtotime((string)$row['LichGanNhat'])) . ')' : date('d/m/Y', strtotime((string)$row['LichGanNhat'])))
                    : (string)$row['lich_khoi_hanh_cu'];
                $reply .= "  - Khởi hành: **" . htmlspecialchars($lich_txt) . "** (Từ " . ($row['noi_khoi_hanh'] ?: 'Miền Tây') . ")\n";
                $reply .= "  - Thời lượng: " . ($row['thoi_luong'] ?: 'Theo lịch') . " | Giá: **" . number_format($row['gia'], 0, ',', '.') . "đ**\n";
                $reply .= "  - 👉 [Xem chi tiết](detail.php?id={$row['ma_tour']})\n\n";
            }
        }
        $reply .= "Các tour khác khởi hành định kỳ theo tuần hoặc khởi hành linh hoạt theo yêu cầu cho đoàn từ 4 khách. Bạn liên hệ Hotline **0382 123 805** để giữ chỗ ngày khởi hành gần nhất nhé!";
        return $reply;
    }

    // TRƯỜNG HỢP 9: Câu hỏi chung / Chưa rõ yêu cầu
    return "Bạn có thể hỏi mình cụ thể hơn để mình tìm chính xác tour cho bạn nhé:\n\n"
        . "• **Theo ngân sách:** *\"Có tour nào dưới 1 triệu không?\"*, *\"Tour dưới 2 triệu\"*\n"
        . "• **Theo điểm đến:** *\"Tour Cần Thơ\"*, *\"Tour Phú Quốc\"*, *\"Tour Cà Mau\"*\n"
        . "• **Ưu đãi & Giá rẻ:** *\"Tour nào rẻ nhất?\"*, *\"Tour đang giảm giá\"*\n"
        . "• **Hoặc liên hệ Hotline:** **0382 123 805** (Văn phòng: Xã Châu Thành, tỉnh Đồng Tháp).";
}

// ══════════════════════════════════════════════════════════════
// 4. KẾT HỢP VỚI GEMINI AI (NẾU CÓ CẤU HÌNH API KEY)
// ══════════════════════════════════════════════════════════════

$apiKey = trim((string)(getenv('GEMINI_API_KEY') ?: ''));
$useApi = (!empty($apiKey) && strlen($apiKey) > 20);

if ($useApi) {
    // Trích xuất ngân sách và điểm đến trước khi gọi AI
    $budget = parseUserBudget($userMessage);
    $dest = parseUserDestination($userMessage);

    // Lọc tour theo đúng yêu cầu khách từ Database làm Ground Truth
    $filterParams = [];
    if ($budget !== null) $filterParams['max_price'] = $budget;
    if ($dest !== null) $filterParams['destination'] = $dest;
    $filterParams['limit'] = 6;

    $matchedTours = getToursByCondition($conn, $filterParams);
    $minSystemPrice = getMinTourPriceInSystem($conn);

    $dbContext = "THÔNG TIN TRUY VẤN TỪ HỆ THỐNG DATABASE MIỀN TÂY TRAVEL:\n";
    $dbContext .= "- Ngân sách khách hỏi: " . ($budget !== null ? number_format($budget) . " VNĐ" : "Không giới hạn") . "\n";
    $dbContext .= "- Điểm đến khách hỏi: " . ($dest !== null ? mb_convert_case($dest, MB_CASE_TITLE, 'UTF-8') : "Toàn hệ thống") . "\n";
    $dbContext .= "- Giá tour thấp nhất hiện có trong toàn hệ thống: " . number_format($minSystemPrice) . " VNĐ\n";
    
    if (!empty($matchedTours)) {
        $dbContext .= "- KẾT QUẢ TÌM THẤY TỪ DATABASE (" . count($matchedTours) . " tour thỏa mãn):\n";
        foreach ($matchedTours as $t) {
            $isFs = $t['IsFlashSale'] ? " (Đang Flash Sale! Giá gốc: " . number_format($t['OriginalPrice']) . "đ)" : "";
            $dbContext .= "  + ID: {$t['ma_tour']} | Tên: {$t['ten_tour']} | Giá bán thực tế: " . number_format($t['EffectivePrice']) . "đ{$isFs} | Thời lượng: {$t['thoi_luong']} | Khởi hành: {$t['noi_khoi_hanh']} | Link: detail.php?id={$t['ma_tour']}\n";
        }
    } else {
        $dbContext .= "- KẾT QUẢ TÌM THẤY TỪ DATABASE: KHÔNG CÓ TOUR NÀO THỎA MÃN ĐIỀU KIỆN NÀY.\n";
        if ($dest) {
            // Lấy các tour của điểm đến đó để AI biết giá thực tế của điểm đến đó
            $altTours = getToursByCondition($conn, ['destination' => $dest, 'limit' => 3]);
            if (!empty($altTours)) {
                $dbContext .= "- CÁC TOUR CỦA ĐIỂM ĐẾN {$dest} HIỆN CÓ MỨC GIÁ THỰC TẾ CAO HƠN:\n";
                foreach ($altTours as $at) {
                    $dbContext .= "  + {$at['ten_tour']} | Giá thực tế: " . number_format($at['EffectivePrice']) . "đ | Link: detail.php?id={$at['ma_tour']}\n";
                }
            }
        }
    }

    $prompt = "Bạn là Trợ lý du lịch AI của Miền Tây Travel (Hotline: 0382 123 805, Đ/C: Xã Châu Thành, tỉnh Đồng Tháp).\n"
        . $dbContext . "\n"
        . "QUY TẮC BẮT BUỘC:\n"
        . "1. Dữ liệu trên là Nguồn Sự Thật duy nhất. TUYỆT ĐỐI KHÔNG tự bịa tour, không tự hạ giá hoặc dùng dữ liệu ngoài database.\n"
        . "2. NẾU kết quả từ database là KHÔNG CÓ TOUR NÀO thỏa mãn ngân sách của khách: BẮT BUỘC phải thông báo trung thực là hiện chưa có tour nào dưới mức giá đó. TUYỆT ĐỐI KHÔNG được liệt kê các tour vượt ngân sách như thể chúng đáp ứng yêu cầu! Nêu rõ mức giá thấp nhất hiện có hoặc hỏi khách có muốn xem tour với mức giá thực tế đó không.\n"
        . "3. Nếu có tour thỏa mãn, hiển thị: Tên tour, Giá bán thực tế, Thời lượng, Khởi hành và link xem chi tiết [Xem chi tiết tour](detail.php?id=...).\n"
        . "4. Trả lời trực tiếp vào câu hỏi, ngắn gọn, thân thiện, không chào hỏi dài dòng lê thê.\n"
        . "Khách hỏi: " . $userMessage;

    // Tên mô hình lấy từ biến môi trường GEMINI_MODEL (mặc định giữ giá trị cũ); chỉ cho phép ký tự an toàn trong URL.
    $model = preg_replace('/[^A-Za-z0-9._-]/', '', (string)(getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash'));
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

    $payload = [
        "contents" => [["parts" => [["text" => $prompt]]]]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // luôn xác minh chứng chỉ TLS khi gọi API bên ngoài
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if (!$err && $httpCode === 200 && !empty($response)) {
        $result = json_decode($response, true);
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $reply = trim($result['candidates'][0]['content']['parts'][0]['text']);
            echo json_encode(['reply' => $reply, 'mode' => 'ai'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

// ══════════════════════════════════════════════════════════════
// 5. TRẢ VỀ CÂU TRẢ LỜI CHUẨN XÁC TỪ DATABASE (MẶC ĐỊNH HOẶC FALLBACK)
// ══════════════════════════════════════════════════════════════

$finalReply = processTourChatResponse($conn, $userMessage);
// mode = 'database': câu trả lời được tạo từ truy vấn dữ liệu thật, không phải mô hình AI sinh văn bản
echo json_encode(['reply' => $finalReply, 'mode' => 'database'], JSON_UNESCAPED_UNICODE);
exit;