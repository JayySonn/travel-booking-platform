-- ============================================================================
-- Migration: Thông tin tài khoản ngân hàng nhận hoàn tiền
-- Ngày: 2026-12-05
-- Tác động: CHỈ THÊM MỚI 3 cột nullable vào bảng yeu_cau_huy_hoan_tien.
--           Không sửa/xóa dữ liệu hiện có; đơn cũ có giá trị NULL (tương thích ngược).
-- Chạy lại nhiều lần không lỗi. Tương thích MySQL 8 và MariaDB 10.4.
--
-- Sao lưu trước khi chạy:   mysqldump -u root -p web_du_lich > backup_web_du_lich.sql
-- Khôi phục nếu cần:        mysql -u root -p web_du_lich < backup_web_du_lich.sql
-- ============================================================================

SET NAMES utf8mb4;

-- Khách thanh toán KHÔNG qua VNPay nhập tài khoản ngân hàng để quản trị chuyển khoản hoàn tiền.
-- Đơn thanh toán VNPay được hoàn về phương thức ban đầu nên ba cột này để NULL.
SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yeu_cau_huy_hoan_tien' AND COLUMN_NAME = 'ten_chu_tk_hoan');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE yeu_cau_huy_hoan_tien ADD COLUMN ten_chu_tk_hoan VARCHAR(100) NULL COMMENT ''Ten chu tai khoan nhan hoan tien'' AFTER ma_giao_dich_hoan', 'SELECT 1');
PREPARE s_yc_ten_tk FROM @lenh;
EXECUTE s_yc_ten_tk;
DEALLOCATE PREPARE s_yc_ten_tk;

SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yeu_cau_huy_hoan_tien' AND COLUMN_NAME = 'so_tk_hoan');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE yeu_cau_huy_hoan_tien ADD COLUMN so_tk_hoan VARCHAR(50) NULL COMMENT ''So tai khoan nhan hoan tien'' AFTER ten_chu_tk_hoan', 'SELECT 1');
PREPARE s_yc_so_tk FROM @lenh;
EXECUTE s_yc_so_tk;
DEALLOCATE PREPARE s_yc_so_tk;

SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yeu_cau_huy_hoan_tien' AND COLUMN_NAME = 'ten_ngan_hang_hoan');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE yeu_cau_huy_hoan_tien ADD COLUMN ten_ngan_hang_hoan VARCHAR(100) NULL COMMENT ''Ngan hang nhan hoan tien'' AFTER so_tk_hoan', 'SELECT 1');
PREPARE s_yc_ngan_hang FROM @lenh;
EXECUTE s_yc_ngan_hang;
DEALLOCATE PREPARE s_yc_ngan_hang;
