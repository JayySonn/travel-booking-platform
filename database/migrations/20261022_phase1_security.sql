-- ============================================================================
-- Migration Giai đoạn 1: Bảo mật & ràng buộc dữ liệu
-- Ngày: 2026-10-22
-- Tác động: CHỈ THÊM MỚI (CREATE TABLE IF NOT EXISTS). Không sửa/xóa dữ liệu hiện có.
-- Chạy lại nhiều lần không lỗi. Tương thích MySQL 8 và MariaDB 10.4.
--
-- Sao lưu trước khi chạy:   mysqldump -u root -p web_du_lich > backup_web_du_lich.sql
-- Khôi phục nếu cần:        mysql -u root -p web_du_lich < backup_web_du_lich.sql
-- Hoàn tác riêng migration: DROP TABLE rate_limits;   (bảng chỉ chứa bộ đếm tạm, không có dữ liệu nghiệp vụ)
-- ============================================================================

SET NAMES utf8mb4;

-- LƯU Ý THỨ TỰ: file này chạy TRƯỚC khối "GIAI DOAN 2A / BUOC 0.5" trong web_du_lich.sql.
-- Khối đó đổi tên bảng này thành `gioi_han_tan_suat` (cột: ma_gioi_han, hanh_dong, dinh_danh, dia_chi_ip, ngay_tao).
-- KHÔNG chạy lại file này sau khi đã đổi tên (sẽ tạo thêm một bảng rate_limits thừa không được mã nào dùng).

-- Bảng đếm tần suất dùng chung:
--  • Action     : 'login_user_fail', 'login_admin_fail', 'contact', 'review', 'newsletter', 'booking', 'forgot' ...
--  • Identifier : định danh bị giới hạn (tên đăng nhập/email/IP/UserID ...)
--  • Mỗi lần "vi phạm" hoặc "thực hiện" thêm 1 dòng; mã PHP đếm trong cửa sổ thời gian rồi tự dọn dòng cũ (> 2 ngày).
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `ID` bigint(20) NOT NULL AUTO_INCREMENT,
  `Action` varchar(40) NOT NULL,
  `Identifier` varchar(190) NOT NULL,
  `Ip` varchar(45) DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `IDX_rate_lookup` (`Action`, `Identifier`, `CreatedAt`),
  KEY `IDX_rate_created` (`CreatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
