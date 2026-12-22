-- Migration: noi Tour -> Diem den -> San bay gan nhat & bo sung 5 khach san mau
ALTER TABLE diem_den
  ADD COLUMN ma_san_bay_gan_nhat CHAR(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  ADD KEY idx_diem_den_san_bay (ma_san_bay_gan_nhat),
  ADD CONSTRAINT fk_diem_den_san_bay
    FOREIGN KEY (ma_san_bay_gan_nhat) REFERENCES san_bay (ma_san_bay)
    ON DELETE SET NULL;

UPDATE diem_den SET ma_san_bay_gan_nhat = 'PQC' WHERE ten_diem_den = 'Phú Quốc';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'CXR' WHERE ten_diem_den = 'Nha Trang';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'DLI' WHERE ten_diem_den = 'Đà Lạt';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'HUI' WHERE ten_diem_den = 'Huế';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'UIH' WHERE ten_diem_den = 'Quy Nhơn';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'HPH' WHERE ten_diem_den = 'Hạ Long';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'VCL' WHERE ten_diem_den = 'Lý Sơn';
UPDATE diem_den SET ma_san_bay_gan_nhat = 'HAN' WHERE ten_diem_den IN ('Sapa', 'Hà Giang', 'Mộc Châu', 'Ninh Bình');
UPDATE diem_den SET ma_san_bay_gan_nhat = 'VCA' WHERE ten_diem_den IN ('Cần Thơ', 'An Giang', 'Cà Mau');
-- Phú Quý giu NULL (chua co san bay gan) -> frontend tu an nut ve may bay

INSERT IGNORE INTO khach_san
  (ma_so, ten_khach_san, dia_chi, thanh_pho, mien, so_sao, mo_ta, trang_thai, nguon_du_lieu)
VALUES
  ('HT-SP-06', 'Sapa Jade Hill Resort & Spa', 'Đường Mường Hoa, TT. Sa Pa', 'Sapa', 'Bắc', 4, 'Resort view thung lũng Mường Hoa.', 'Active', 'TESTING'),
  ('HT-DL-07', 'Dalat Wonder Resort', 'Đường Trần Hưng Đạo, TP. Đà Lạt', 'Đà Lạt', 'Trung', 4, 'View rừng thông, gần trung tâm.', 'Active', 'TESTING'),
  ('HT-PQ-08', 'Phu Quoc Ocean Pearl', 'Bãi Trường, TP. Phú Quốc', 'Phú Quốc', 'Nam', 4, 'Gần bãi biển, hồ bơi vô cực.', 'Active', 'TESTING'),
  ('HT-HL-09', 'Ha Long Bay View Hotel', 'Bãi Cháy, TP. Hạ Long', 'Hạ Long', 'Bắc', 4, 'View vịnh Hạ Long.', 'Active', 'TESTING'),
  ('HT-QN-10', 'Quy Nhon Beach Hotel', 'Đường An Dương Vương, TP. Quy Nhơn', 'Quy Nhơn', 'Trung', 3, 'Gần biển, trung tâm thành phố.', 'Active', 'TESTING');

SELECT ma_diem_den, ten_diem_den, ma_san_bay_gan_nhat FROM diem_den ORDER BY ma_diem_den;
SELECT ma_khach_san, ma_so, thanh_pho, nguon_du_lieu FROM khach_san ORDER BY ma_khach_san;
INSERT INTO phong_khach_san
  (ma_khach_san, ma_loai_phong, ten_loai_phong, suc_chua_nguoi_lon, suc_chua_tre_em, gia_moi_dem, tien_nghi, trang_thai, nguon_du_lieu, so_luong_phong)
SELECT h.ma_khach_san, v.ma_loai, v.ten_loai, 4, 2, v.gia, v.tien_nghi, 'Available', 'TESTING', 5
FROM (
  SELECT 'HT-SP-06' AS ma_so, 'STD-SP' AS ma_loai, 'Phòng Deluxe Hướng Thung Lũng' AS ten_loai, 1800000.00 AS gia, 'Wifi miễn phí, Điều hòa, Ban công' AS tien_nghi
  UNION ALL SELECT 'HT-DL-07', 'STD-DL', 'Phòng Villa Rừng Thông', 2100000.00, 'Wifi miễn phí, Ăn sáng, Hồ bơi'
  UNION ALL SELECT 'HT-PQ-08', 'STD-PQ', 'Phòng Deluxe Hướng Biển', 2400000.00, 'Wifi miễn phí, Hồ bơi, Gần biển'
  UNION ALL SELECT 'HT-HL-09', 'STD-HL', 'Phòng Superior View Vịnh', 1650000.00, 'Wifi miễn phí, Điều hòa, Ăn sáng'
  UNION ALL SELECT 'HT-QN-10', 'STD-QN', 'Phòng Deluxe Gần Biển', 1200000.00, 'Wifi miễn phí, Điều hòa, Gần biển'
) v
JOIN khach_san h ON h.ma_so = v.ma_so
WHERE NOT EXISTS (
  SELECT 1 FROM phong_khach_san r
  WHERE r.ma_khach_san = h.ma_khach_san AND r.ma_loai_phong = v.ma_loai
);

SELECT h.ma_so, h.thanh_pho, r.ma_loai_phong, r.trang_thai
FROM khach_san h
JOIN phong_khach_san r ON r.ma_khach_san = h.ma_khach_san
WHERE h.ma_so IN ('HT-SP-06','HT-DL-07','HT-PQ-08','HT-HL-09','HT-QN-10')
ORDER BY h.ma_khach_san;