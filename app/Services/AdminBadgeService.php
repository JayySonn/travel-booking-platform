<?php
/**
 * app/Services/AdminBadgeService.php — Số việc "cần xử lý" của từng mục trong menu quản trị.
 * Dùng chung cho: huy hiệu đỏ khi tải trang (navbar_admin.php) và cập nhật định kỳ không cần tải lại trang (admin_dem_viec.php).
 * Chỉ đọc dữ liệu; một câu truy vấn lỗi (chưa có bảng...) chỉ làm mục đó về 0, không ảnh hưởng mục khác.
 */

/**
 * Các mục menu có huy hiệu: tệp => [nội dung thông báo khi có việc mới, câu SQL đếm].
 * Chỉ chứa câu SQL cố định, không ghép dữ liệu người dùng.
 */
function adm_dem_viec_dinh_nghia(): array
{
    return [
        'admin_bookings.php'        => ['đơn đặt tour mới chờ xác nhận',               "SELECT COUNT(*) FROM don_dat_tour WHERE trang_thai = 'Chờ xác nhận'"],
        // Giao dịch chuyển khoản khách đã bấm "Tôi đã chuyển khoản" mà quản trị chưa đối chiếu (đơn tour, khách sạn hoặc vé máy bay)
        'admin_payments.php'        => ['thanh toán chuyển khoản chờ xác nhận',        "SELECT COUNT(*) FROM thanh_toan WHERE trang_thai = 'Pending' AND khach_bao_chuyen_luc IS NOT NULL"],
        'admin_hoan_tien.php'       => ['yêu cầu hủy / hoàn tiền cần xử lý',           "SELECT COUNT(*) FROM yeu_cau_huy_hoan_tien WHERE trang_thai IN ('cho_duyet', 'cho_hoan_tien')"],
        'admin_hotel_bookings.php'  => ['yêu cầu đặt phòng mới chờ xác nhận',          "SELECT COUNT(*) FROM don_dat_phong WHERE trang_thai = 'Chờ xác nhận'"],
        'admin_flight_requests.php' => ['yêu cầu vé máy bay mới cần xử lý',            "SELECT COUNT(*) FROM don_ve_may_bay WHERE trang_thai IN ('Chờ báo giá', 'Chờ xác nhận')"],
        'admin_reviews.php'         => ['bình luận mới chờ duyệt',                     "SELECT COUNT(*) FROM danh_gia WHERE trang_thai = 0"],
        'admin_contacts.php'        => ['tin nhắn liên hệ mới',                        "SELECT COUNT(*) FROM lien_he WHERE trang_thai = 0"],
    ];
}

/** Số việc của từng mục menu: tệp => số nguyên (>= 0). Mục có tệp PHP không tồn tại thì bỏ qua. */
function adm_dem_viec(mysqli $conn): array
{
    $kq = [];
    foreach (adm_dem_viec_dinh_nghia() as $tep => [$nhan, $sql]) {
        if (!is_file(BASE_PATH . '/' . $tep)) { continue; }
        $kq[$tep] = 0;
        try {
            $rs = @mysqli_query($conn, $sql);
            if ($rs) { $d = mysqli_fetch_row($rs); $kq[$tep] = $d ? max(0, (int)$d[0]) : 0; }
        } catch (Throwable $e) { /* chỉ là huy hiệu hiển thị: bỏ qua */ }
    }
    return $kq;
}

/** Nội dung thông báo theo từng tệp (đưa cho JavaScript hiện toast khi số việc tăng). */
function adm_dem_viec_nhan(): array
{
    $kq = [];
    foreach (adm_dem_viec_dinh_nghia() as $tep => [$nhan, $sql]) { $kq[$tep] = $nhan; }
    return $kq;
}
