<?php
/**
 * app/Repositories/PaymentRepository.php — TẦNG DỮ LIỆU — giao dịch và cấu hình thanh toán.
 */

/** Đã cấu hình tài khoản nhận chuyển khoản mặc định (đang bật) chưa. */
function tai_khoan_chuyen_khoan_mac_dinh_co(mysqli $conn): bool
{
    $rs_tk = mysqli_query($conn, "SELECT 1 FROM tai_khoan_thanh_toan pa JOIN phuong_thuc_thanh_toan pm ON pa.ma_phuong_thuc_thanh_toan = pm.ma_phuong_thuc_thanh_toan
                                          WHERE pm.ma_so = 'BANK_TRANSFER' AND pm.trang_thai = 1 AND pa.trang_thai = 1 AND pa.mac_dinh = 1 LIMIT 1");
    return $rs_tk && mysqli_num_rows($rs_tk) > 0;
}

/** Lịch sử giao dịch của một đơn tour (VNPay, chuyển khoản, thu tiền tại quầy), mới nhất trước. @return array<int,array> */
function thanh_toan_lich_su_cua_don(mysqli $conn, int $ct_id): array
{
    $st_gd = $conn->prepare("SELECT p.ma_don_hang, p.so_tien, p.trang_thai, p.thoi_gian_thanh_toan, p.ngay_tao, p.noi_dung_giao_dich, p.khach_bao_chuyen_luc, p.ma_quan_tri_xu_ly, pm.ma_so AS pt_ma
                                 FROM thanh_toan p LEFT JOIN phuong_thuc_thanh_toan pm ON pm.ma_phuong_thuc_thanh_toan = p.ma_phuong_thuc_thanh_toan
                                 WHERE p.ma_don = ? ORDER BY p.ma_thanh_toan DESC");
    $st_gd->bind_param('i', $ct_id);
    $st_gd->execute();
    $rows = $st_gd->get_result()->fetch_all(MYSQLI_ASSOC);
    $st_gd->close();
    return $rows;
}
