-- ===== BO SUNG 8 KHACH SAN MAU (DU 15/15 DIEM DEN) & BANG GIA VE MAY BAY MAU (chay lai an toan) =====
INSERT IGNORE INTO khach_san
  (ma_so, ten_khach_san, dia_chi, thanh_pho, mien, so_sao, mo_ta, trang_thai, nguon_du_lieu)
VALUES
  ('HT-NT-11', 'Nha Trang Horizon Hotel', 'Đường Trần Phú, TP. Nha Trang', 'Nha Trang', 'Trung', 4, 'Gần bãi biển trung tâm, có hồ bơi ngoài trời.', 'Active', 'TESTING'),
  ('HT-HU-12', 'Huế Imperial Riverside Hotel', 'Đường Lê Lợi, TP. Huế', 'Huế', 'Trung', 4, 'Gần sông Hương và khu Đại Nội.', 'Active', 'TESTING'),
  ('HT-HG-13', 'Hà Giang Loop Lodge', 'Đường Nguyễn Trãi, TP. Hà Giang', 'Hà Giang', 'Bắc', 3, 'Điểm dừng chân gọn gàng trước khi đi cao nguyên đá.', 'Active', 'TESTING'),
  ('HT-LS-14', 'Lý Sơn Pearl Sea Hotel', 'Thôn Tây, Huyện Lý Sơn', 'Lý Sơn', 'Trung', 3, 'Gần cảng tàu, phòng hướng biển.', 'Active', 'TESTING'),
  ('HT-NB-15', 'Ninh Bình Tràng An Retreat', 'Xã Ninh Hải, Hoa Lư, Ninh Bình', 'Ninh Bình', 'Bắc', 4, 'Không gian yên tĩnh gần khu du lịch Tràng An.', 'Active', 'TESTING'),
  ('HT-MC-16', 'Mộc Châu Pine Hill Resort', 'Tiểu khu Nhà Nghỉ, TX. Mộc Châu', 'Mộc Châu', 'Bắc', 3, 'Gần đồi chè và khu du lịch trung tâm.', 'Active', 'TESTING'),
  ('HT-PQY-17', 'Phú Quý Island View Hotel', 'Xã Tam Thanh, Huyện Phú Quý', 'Phú Quý', 'Trung', 3, 'Khách sạn nhỏ gần bãi biển trên đảo.', 'Active', 'TESTING'),
  ('HT-CM-18', 'Cà Mau Mekong Center Hotel', 'Đường Phan Ngọc Hiển, TP. Cà Mau', 'Cà Mau', 'Nam', 3, 'Trung tâm thành phố, thuận tiện đi Đất Mũi.', 'Active', 'TESTING');

INSERT INTO phong_khach_san
  (ma_khach_san, ma_loai_phong, ten_loai_phong, suc_chua_nguoi_lon, suc_chua_tre_em, gia_moi_dem, tien_nghi, trang_thai, nguon_du_lieu, so_luong_phong)
SELECT h.ma_khach_san, v.ma_loai, v.ten_loai, 4, 2, v.gia, v.tien_nghi, 'Available', 'TESTING', 5
FROM (
  SELECT 'HT-NT-11' AS ma_so, 'STD-NT' AS ma_loai, 'Phòng Deluxe Hướng Biển' AS ten_loai, 1750000.00 AS gia, 'Wifi miễn phí, Hồ bơi, Gần biển' AS tien_nghi
  UNION ALL SELECT 'HT-HU-12', 'STD-HU', 'Phòng Superior Hướng Sông', 1350000.00, 'Wifi miễn phí, Ăn sáng, Điều hòa'
  UNION ALL SELECT 'HT-HG-13', 'STD-HG', 'Phòng Tiêu Chuẩn Núi Đá', 850000.00, 'Wifi miễn phí, Nước nóng, Gửi xe miễn phí'
  UNION ALL SELECT 'HT-LS-14', 'STD-LS', 'Phòng Hướng Biển Lý Sơn', 1100000.00, 'Wifi miễn phí, Điều hòa, Gần cảng'
  UNION ALL SELECT 'HT-NB-15', 'STD-NB', 'Phòng Bungalow Vườn Xanh', 1600000.00, 'Wifi miễn phí, Ăn sáng, Xe đạp'
  UNION ALL SELECT 'HT-MC-16', 'STD-MC', 'Phòng Gỗ Đồi Chè', 1150000.00, 'Wifi miễn phí, Ban công, Điều hòa'
  UNION ALL SELECT 'HT-PQY-17', 'STD-PQY', 'Phòng Deluxe Gần Bãi Biển', 950000.00, 'Wifi miễn phí, Điều hòa, Gần biển'
  UNION ALL SELECT 'HT-CM-18', 'STD-CM', 'Phòng Deluxe Trung Tâm', 900000.00, 'Wifi miễn phí, Ăn sáng, Điều hòa'
) v
JOIN khach_san h ON h.ma_so = v.ma_so
WHERE NOT EXISTS (
  SELECT 1 FROM phong_khach_san r
  WHERE r.ma_khach_san = h.ma_khach_san AND r.ma_loai_phong = v.ma_loai
);

INSERT IGNORE INTO gia_ve_may_bay
  (san_bay_di, san_bay_den, hang_ghe, gia_nguoi_lon, phan_tram_tre_em, phan_tram_em_be, trang_thai)
SELECT r.di, r.den, c.hang_ghe, ROUND(r.gia * c.he_so / 10000) * 10000, 75, 10, 'Active'
FROM (
  SELECT 'SGN' AS di, 'PQC' AS den, 1150000 AS gia
  UNION ALL SELECT 'SGN', 'CXR', 1100000
  UNION ALL SELECT 'SGN', 'DLI',  950000
  UNION ALL SELECT 'SGN', 'HUI', 1350000
  UNION ALL SELECT 'SGN', 'UIH', 1200000
  UNION ALL SELECT 'SGN', 'HPH', 1550000
  UNION ALL SELECT 'SGN', 'VCL', 1250000
  UNION ALL SELECT 'SGN', 'HAN', 1650000
  UNION ALL SELECT 'SGN', 'VCA',  850000
  UNION ALL SELECT 'SGN', 'DAD', 1300000
  UNION ALL SELECT 'VCA', 'HAN', 1750000
  UNION ALL SELECT 'VCA', 'DAD', 1450000
  UNION ALL SELECT 'VCA', 'PQC',  950000
  UNION ALL SELECT 'VCA', 'CXR', 1350000
  UNION ALL SELECT 'VCA', 'DLI', 1200000
  UNION ALL SELECT 'VCA', 'HPH', 1700000
  UNION ALL SELECT 'VCA', 'HUI', 1500000
  UNION ALL SELECT 'VCA', 'UIH', 1350000
  UNION ALL SELECT 'VCA', 'VCL', 1400000
  UNION ALL SELECT 'VCA', 'SGN',  850000
  UNION ALL SELECT 'HAN', 'SGN', 1650000
  UNION ALL SELECT 'HAN', 'VCA', 1750000
  UNION ALL SELECT 'HAN', 'DAD', 1350000
  UNION ALL SELECT 'HAN', 'PQC', 1850000
  UNION ALL SELECT 'HAN', 'CXR', 1700000
  UNION ALL SELECT 'HAN', 'DLI', 1650000
  UNION ALL SELECT 'HAN', 'HUI', 1250000
  UNION ALL SELECT 'HAN', 'UIH', 1500000
) r
CROSS JOIN (
  SELECT 'ECONOMY' AS hang_ghe, 1.0 AS he_so
  UNION ALL SELECT 'PREMIUM_ECONOMY', 1.4
  UNION ALL SELECT 'BUSINESS', 2.2
) c;