-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th9 25, 2026 lúc 08:25 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `web_du_lich`
CREATE DATABASE IF NOT EXISTS web_du_lich
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE web_du_lich;
-- Cấu trúc bảng cho bảng `admins`
--

CREATE TABLE `admins` (
  `AdminID` int(11) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `FullName` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `FailedAttempts` tinyint(4) DEFAULT 0,
  `LockUntil` datetime DEFAULT NULL,
  `LastLogin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `admins`
--

INSERT INTO `admins` (`AdminID`, `Username`, `Password`, `FullName`, `Email`, `FailedAttempts`, `LockUntil`, `LastLogin`) VALUES
(1, 'admin', '$2y$10$gSi1IEgIACGSxi0fwetSyOkPZR4Vk4NMqPpyNLYA/PKeyZ3zD.Pdy', 'Nguyễn Ngọc Sơn', NULL, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bookings`
--

CREATE TABLE `bookings` (
  `BookingID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `TourID` int(11) DEFAULT NULL,
  `BookingDate` datetime DEFAULT current_timestamp(),
  `Quantity` int(11) DEFAULT NULL,
  `TotalPrice` decimal(18,2) DEFAULT NULL,
  `Status` enum('Chờ xác nhận','Đã duyệt','Đã hủy') DEFAULT 'Chờ xác nhận',
  `PaymentMethod` varchar(50) DEFAULT 'Tiền mặt',
  `PaymentStatus` enum('Chưa thanh toán','Đã thanh toán','Hoàn tiền') DEFAULT 'Chưa thanh toán',
  `DepartureDate` date DEFAULT NULL,
  `CustomerName` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `bookings`
--

INSERT INTO `bookings` (`BookingID`, `UserID`, `TourID`, `BookingDate`, `Quantity`, `TotalPrice`, `Status`, `PaymentMethod`, `PaymentStatus`, `DepartureDate`, `CustomerName`, `Phone`) VALUES
(27, 1, 18, '2026-09-23 17:28:01', 1, 999999.00, 'Đã hủy', 'Tiền mặt', 'Chưa thanh toán', '2026-05-13', 'nguyễn Ngọc Sơn', '0231564789'),
(28, 1, 21, '2026-09-23 17:29:42', 1, 999999.00, 'Đã hủy', 'Tiền mặt', 'Chưa thanh toán', '2026-08-18', 'nguyễn Ngọc Sơn', '01111111111111111111'),
(29, 1, 17, '2026-09-23 17:33:34', 1, 1499000.00, 'Chờ xác nhận', 'Tiền mặt', 'Chưa thanh toán', '2026-08-18', 'nguyễn Ngọc Sơn', '0336363276'),
(30, 1, 18, '2026-09-23 17:34:22', 9, 8999991.00, 'Chờ xác nhận', 'Tiền mặt', 'Chưa thanh toán', '2026-05-13', 'nguyễn Ngọc Sơn', '0336363276');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `CategoryID` int(11) NOT NULL,
  `CategoryName` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`CategoryID`, `CategoryName`, `Description`) VALUES
(1, 'Du Lịch Biển', 'Các tour nghỉ dưỡng tại các bãi biển đẹp'),
(2, 'Du Lịch Núi Rừng', 'Khám phá vẻ đẹp hùng vĩ của núi rừng'),
(3, 'Du lịch Miền Tây', NULL),
(4, 'Du lịch Hành Hương', NULL),
(5, 'Du lịch Hải Đảo', NULL),
(6, 'Du Lịch Miền Trung', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `contacts`
--

CREATE TABLE `contacts` (
  `ContactID` int(11) NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `Message` text NOT NULL,
  `Status` tinyint(1) DEFAULT 0 COMMENT '0: Chưa xử lý, 1: Đã xử lý',
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `contacts`
--

INSERT INTO `contacts` (`ContactID`, `FullName`, `Email`, `Phone`, `Message`, `Status`, `CreatedAt`) VALUES
(1, 'sơn', 'joji19982@gmail.com', '0336363276', 'tôi cần đi du lịch', 1, '2026-09-18 20:54:04');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `news`
--

CREATE TABLE `news` (
  `NewsID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `Description` varchar(500) DEFAULT NULL,
  `Content` longtext DEFAULT NULL,
  `ImageURL` varchar(500) DEFAULT NULL,
  `SourceURL` varchar(500) DEFAULT NULL,
  `Category` varchar(50) DEFAULT NULL,
  `PublishDate` date DEFAULT NULL,
  `Status` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `news`
--

INSERT INTO `news` (`NewsID`, `Title`, `Description`, `Content`, `ImageURL`, `SourceURL`, `Category`, `PublishDate`, `Status`) VALUES
(1, 'Du Lịch Đảo Cô Tô', 'Cô Tô là huyện đảo ở phía đông tỉnh Quảng Ninh, cách đất liền khoảng 80 km. Cô Tô có gần 50 đảo nhỏ, trong đó khách du lịch chủ yếu khám phá cụm đảo Cô Tô', NULL, 'https://i1-dulich.vnecdn.net/2022/06/21/co-to-con-5816-1655807496.jpg?w=0&h=0&q=100&dpr=1&fit=crop&s=J1uge9ZEb_tYb7JAcPxFeQ', 'https://vnexpress.net/cam-nang-du-lich-co-to-4478268.html', 'Cẩm nang', '2026-03-27', 1),
(2, 'Du Lịch Phú Yên', 'Là một tỉnh ven biển thuộc vùng duyên hải Nam Trung Bộ, Phú Yên có ba mặt giáp núi và hệ thống sông, đầm, vịnh, hải đảo...', NULL, 'https://i1-dulich.vnecdn.net/2022/05/23/Phu-Yen-Zannier-jpeg-2691-1653279226.jpg?w=0&h=0&q=100&dpr=1&fit=crop&s=kuOXMQ14SPEIjkzr5rwd4g', 'https://vnexpress.net/cam-nang-du-lich-phu-yen-4465949.html', 'Cẩm nang', '2026-03-27', 1),
(3, 'Những điểm thưởng thức hải sản tại Cần Giờ', 'Du khách đến Cần Giờ có thể ghé cảng Đông Hòa, các quán ăn nổi tiếng bản địa để thưởng thức, tìm mua các loại tôm, ghẹ, mực, ốc tươi sống...', NULL, 'https://i1-vnexpress.vnecdn.net/2026/03/20/z7639300413153-52797d3cd9138a6-4400-3728-1774005056.jpg?w=1020&h=0&q=100&dpr=1&fit=crop&s=HnZEqQqrpUIXtqxzEkEs_A', 'https://vnexpress.net/nhung-diem-thuong-thuc-hai-san-tai-can-gio-5052677.html', 'Ẩm thực', '2026-03-27', 1),
(4, 'Hàng nghìn người xem hội chọi trâu Đồ Sơn', 'Hàng nghìn người đổ về sân vận động trung tâm quận Đồ Sơn xem lễ hội chọi trâu, được tổ chức sau 2 năm hoãn vì Covid-19...', NULL, 'https://i1-vnexpress.vnecdn.net/2022/09/04/LeTan-trauchoi-15-1662268349.jpg?w=1200&h=0&q=100&dpr=2&fit=crop&s=PTzIQYwV3ZsBSJWanv_IEg', 'https://vnexpress.net/hang-nghin-nguoi-xem-hoi-choi-trau-do-son-4507082.html', 'Lễ hội', '2026-03-27', 1),
(5, 'Hành trình trở về của khách Mỹ mắc kẹt ở Trung Đông', 'Antoinette Radford, khách Mỹ, ghi lại hành trình vui mừng xen lẫn lo lắng, khi bước chân lên máy bay rời Trung Đông về nhà, sau hai tuần xảy ra xung đột ở khu vực này...', NULL, 'https://i1-dulich.vnecdn.net/2026/03/09/5-1773030791-5111-1773030927.png?w=1020&h=0&q=100&dpr=1&fit=crop&s=wB9neRqM4an9D7xeVK5zPg', 'https://vnexpress.net/hanh-trinh-tro-ve-cua-khach-my-mac-ket-o-trung-dong-5052739.html', 'Cẩm nang', '2026-03-27', 1),
(6, 'Lặn cùng cá voi sát thủ ở Bắc Cực', 'Vận động viên lặn tự do người Pháp Arthur Guérin-Boëri lặn xuống vùng nước lạnh giá ở Na Uy để chạm mặt cá voi sát thủ, loài săn mồi đứng đầu chuỗi thức ăn đại dương...', NULL, 'https://i1-dulich.vnecdn.net/2026/03/12/s-01CD55AE6E4D023CA2236D2F157C28074166610BFA98955D69AF66E1A436337B-1687799935943-13-GettyImages-1246686745-1773299975.jpg?w=1200&h=0&q=100&dpr=2&fit=crop&s=mK1jfz6DC3DNlc_LIrgr7g', 'https://vnexpress.net/lan-cung-ca-voi-sat-thu-o-bac-cuc-5049688.html', 'Kinh nghiệm', '2026-03-27', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `reviews`
--

CREATE TABLE `reviews` (
  `ReviewID` int(11) NOT NULL,
  `TourID` int(11) DEFAULT NULL,
  `UserID` int(11) DEFAULT NULL,
  `Rating` int(11) DEFAULT NULL CHECK (`Rating` >= 1 and `Rating` <= 5),
  `Comment` text DEFAULT NULL,
  `Status` tinyint(1) DEFAULT 0 COMMENT '0: Chờ duyệt, 1: Đã hiển thị',
  `ReviewDate` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `reviews`
--

INSERT INTO `reviews` (`ReviewID`, `TourID`, `UserID`, `Rating`, `Comment`, `Status`, `ReviewDate`) VALUES
(1, 2, 1, 5, 'quá tuyệt vời\r\n', 1, '2026-03-21 20:31:13'),
(2, 19, 1, 5, 'I Love Mộc Châu', 1, '2026-03-22 13:52:29'),
(3, 21, 1, 5, 'An Giang Xứ Sở Thần Tiên I Love An Giang', 1, '2026-03-23 12:08:43'),
(4, 22, 1, 5, 'I Love Cà Mau', 1, '2026-03-23 14:00:52'),
(6, 15, 1, 5, 'I Love Hà Giang', 1, '2026-04-02 08:03:46'),
(8, 22, 1, 1, 'aaaaa', 1, '2026-09-23 17:44:56');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tours`
--

CREATE TABLE `tours` (
  `TourID` int(11) NOT NULL,
  `TourName` varchar(250) NOT NULL,
  `CategoryID` int(11) DEFAULT NULL,
  `Price` decimal(18,2) NOT NULL,
  `Duration` varchar(50) DEFAULT NULL,
  `ImageURL` varchar(500) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `DepartureSchedule` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `DepartureLocation` varchar(255) DEFAULT NULL,
  `Destination` varchar(100) DEFAULT NULL,
  `Region` enum('Bắc','Trung','Nam') DEFAULT NULL,
  `MaxPeople` int(11) DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tours`
--

INSERT INTO `tours` (`TourID`, `TourName`, `CategoryID`, `Price`, `Duration`, `ImageURL`, `Description`, `DepartureSchedule`, `DepartureLocation`, `Destination`, `Region`, `MaxPeople`) VALUES
(1, 'Tour Nha Trang: Vịnh Biển Thiên Đường', 1, 3500000.00, '3 Ngày 2 Đêm', 'https://statics.vinpearl.com/kinh-nghiem-du-lich-nha-trang-2_1689411065.jpg', 'Ngày 1: Khám phá Thành phố Biển Nha Trang\r\n\r\nSáng: Đến Nha Trang, tham quan Tháp Bà Ponagar và Chùa Long Sơn.\r\n\r\nChiều: Vui chơi tại VinWonders hoặc tắm bùn khoáng nóng tại Hòn Tằm.\r\n\r\nTối: Thưởng thức nem nướng Ninh Hòa và dạo chợ đêm.\r\n\r\nNgày 2: Nha Trang – Vịnh Vĩnh Hy – Hang Rái\r\n\r\nSáng: Di chuyển dọc cung đường ven biển Bình Tiên đến Vịnh Vĩnh Hy. Đi tàu đáy kính ngắm san hô.\r\n\r\nChiều: Tham quan Hang Rái – nơi có bãi san hô cổ hóa thạch và vườn nho Thái An.\r\n\r\nTối: Nghỉ đêm tại Vĩnh Hy hoặc trở về Nha Trang.\r\n\r\nNgày 3: Mua sắm & Tạm biệt\r\n\r\nSáng: Tham quan Viện Hải dương học, mua sắm đặc sản tại Chợ Đầm.\r\n\r\nTrưa: Kết thúc hành trình.', '', 'TP.HCM', 'Nha Trang', 'Trung', 10),
(2, 'Tour Đà Lạt Ngàn Hoa', 2, 2900000.00, '2 Ngày 1 Đêm', 'https://cdn.nhandan.vn/images/6e407d305cea747ceadbf81d9ed5d5614c5275b6497477e68beb293bf8c03a5fa0c142aa2a9708a43dc1b6d808bd3be2f30df6e68b0f816001601be460586338c2381094306107c33e4c998a37d06158/1-da-lat-mong-manh-man-suong-4611-737.jpg', 'Ngày 1: Kiến trúc Cổ điển – Chinh phục Cao nguyên\r\n\r\nSáng: Check-in Quảng trường Lâm Viên, tham quan Nhà ga Đà Lạt và Nhà thờ Domaine de Marie (Nhà thờ Mai Anh).\r\n\r\nChiều: Chinh phục đỉnh Langbiang bằng xe Jeep, ngắm toàn cảnh Suối Vàng từ trên cao. Sau đó ghé Phân viện Sinh học Tây Nguyên.\r\n\r\nTối: Thưởng thức lẩu gà lá é, dạo Chợ Đêm Đà Lạt và tận hưởng không khí se lạnh bên Hồ Xuân Hương.\r\n\r\nNgày 2: Bình minh Cầu Đất – Thác Datanla\r\n\r\nSáng: Săn mây tại Đồi chè Cầu Đất, check-in tuabin điện gió. Tiếp tục tham quan Chùa Linh Phước (Chùa Ve Chai) với kiến trúc khảm sành độc đáo.\r\n\r\nChiều: Trải nghiệm máng trượt xuyên rừng tại Thác Datanla. Tham quan Thiền Viện Trúc Lâm và ngắm cảnh Hồ Tuyền Lâm.\r\n\r\nTối: Mua sắm đặc sản tại L\'angfarm và kết thúc hành trình.', '', 'Tiền Giang', 'Đà Lạt', 'Trung', 10),
(4, 'Tour Khám Phá Đảo Ngọc Phú Quốc', 1, 3000000.00, '3 ngày 2 đêm', 'https://bcp.cdnchinhphu.vn/334894974524682240/2025/6/23/phu-quoc-17506756503251936667562.jpg', 'Ngày 1: Đông Đảo & Chùa Hộ Quốc\r\n\r\nSáng: Đến Phú Quốc, tham quan Dinh Cậu và Chùa Hộ Quốc (ngôi chùa lớn nhất đảo).\r\n\r\nChiều: Check-in Địa Trung Hải (Sunset Town), xem show diễn Kiss The Stars.\r\n\r\nTối: Dạo chợ đêm Phú Quốc, thưởng thức bún quậy Thanh Hùng.\r\n\r\nNgày 2: Cano 4 Đảo & Cáp Treo Hòn Thơm\r\n\r\nSáng: Đi cano tham quan 4 đảo (Hòn Móng Tay, Hòn Gầm Ghì, Hòn Mây Rút). Lặn ngắm san hô.\r\n\r\nChiều: Trải nghiệm Cáp treo vượt biển dài nhất thế giới sang Hòn Thơm. Vui chơi tại công viên nước Aquatopia.\r\n\r\nTối: Tự do dạo biển.\r\n\r\nNgày 3: Grand World - Thành Phố Không Ngủ\r\n\r\nSáng: Tham quan Grand World, đi thuyền trên sông Venice thu nhỏ, thăm bảo tàng Gấu Teddy.\r\n\r\nTrưa: Mua sắm đặc sản ngọc trai, nước mắm và tiễn sân bay.', '01/04/2026', 'Cần Thơ', 'Phú Quốc', 'Nam', 10),
(5, 'Tour Núi Cao: Sapa – Chinh phục Fansipan', 2, 2499000.00, '3 ngày 2 đêm', 'https://image.vietnamnews.vn/uploadvnnews/Article/2025/9/5/448159_fansipan.jpg', 'Ngày 1: Hà Nội – Sapa – Bản Cát Cát\r\n\r\nSáng: Di chuyển từ Hà Nội lên Sapa qua cao tốc.\r\n\r\nChiều: Thăm Bản Cát Cát, tìm hiểu văn hóa người H\'Mông và check-in tại thác Tiên Sa.\r\n\r\nTối: Ăn lẩu cá tầm/cá hồi, dạo nhà thờ Đá.\r\n\r\nNgày 2: Đỉnh Fansipan – Moana Sapa\r\n\r\nSáng: Đi cáp treo chinh phục \"Nóc nhà Đông Dương\" Fansipan. Thăm quần thể tâm linh trên đỉnh núi.\r\n\r\nChiều: Check-in tại khu Moana Sapa với các tiểu cảnh hướng ra thung lũng Mường Hoa.\r\n\r\nTối: Tham gia phiên Chợ Tình (nếu vào thứ 7).\r\n\r\nNgày 3: Hàm Rồng – Tạm biệt Sapa\r\n\r\nSáng: Leo núi Hàm Rồng, ngắm toàn cảnh Sapa từ trên cao.\r\n\r\nTrưa: Thưởng thức thắng cố và lên xe về lại Hà Nội.', '18/08/2026', 'TP.HCM', 'Sapa', 'Bắc', 10),
(12, 'Tour Miền Tây: Cần Thơ – Sóc Trăng – Bạc Liêu – Cà Mau', 3, 3399000.00, '4 Ngày 3 đêm', 'https://1phutsaigon.vn/wp-content/uploads/2022/07/1-1.jpeg', 'Ngày 1: TP.HCM – Mỹ Tho – Cần Thơ\r\n\r\nSáng: Thăm Chùa Vĩnh Tràng, đi thuyền tham quan 4 cù lao (Long, Lân, Quy, Phụng), lò kẹo dừa Bến Tre.\r\n\r\nChiều: Đến Cần Thơ, check-in bến Ninh Kiều.\r\n\r\nTối: Ăn tối trên du thuyền Cần Thơ.\r\n\r\nNgày 2: Chợ nổi Cái Răng – Sóc Trăng – Cà Mau\r\n\r\nSáng: Đi chợ nổi Cái Răng từ sớm. Sau đó khởi hành đi Sóc Trăng thăm Chùa Som Rong (chùa Khmer tiêu biểu).\r\n\r\nChiều: Đến Bạc Liêu thăm nhà Công tử Bạc Liêu, sau đó di chuyển thẳng xuống TP. Cà Mau.\r\n\r\nNgày 3: Đất Mũi Cà Mau – TP.HCM\r\n\r\nSáng: Chinh phục Đất Mũi, check-in cột mốc tọa độ quốc gia GPS 0001 và biểu tượng Con Tàu.\r\n\r\nTrưa: Thưởng thức đặc sản cua Cà Mau.\r\n\r\nChiều: Khởi hành về lại điểm xuất phát.', '13/05/2026', 'Tiền Giang', 'Cần Thơ', 'Nam', 10),
(13, 'Tour Cố Đô Huế - Vẻ Đẹp Trầm Mặc', 6, 1499000.00, '2 Ngày 1 Đêm', 'https://cdn-media.sforum.vn/storage/app/media/ctvseo_MH/hu%E1%BA%BF%20mi%E1%BB%81n%20n%C3%A0o/hue-thuoc-mien-nao-thumbnail.jpg', 'Ngày 1: Đại Nội & Ca Huế Sông Hương\r\n\r\nSáng: Tham quan Kinh Thành Huế (Đại Nội): Ngọ Môn, Điện Thái Hòa, Tử Cấm Thành.\r\n\r\nChiều: Viếng Chùa Thiên Mụ và tham quan Lăng Khải Định với kiến trúc khảm sành sứ đỉnh cao.\r\n\r\nTối: Đi thuyền rồng, nghe Ca Huế trên sông Hương và thả hoa đăng.\r\n\r\nNgày 2: Chợ Đông Ba & Làng Hương Thủy Xuân\r\n\r\nSáng: Check-in Làng hương Thủy Xuân rực rỡ sắc màu. Thăm Lăng Tự Đức thơ mộng.\r\n\r\nTrưa: Thưởng thức cơm hến, bánh bèo, nậm, lọc tại chợ Đông Ba.\r\n\r\nChiều: Kết thúc hành trình.', '11/11/2026', 'Cần Thơ', 'Huế', 'Trung', 10),
(14, 'Tour Quy Nhơn - Kỳ Co - Eo Gió', 1, 2499000.00, '3 ngày 2 đêm', 'https://ik.imagekit.io/tvlk/blog/2024/08/thoi-tiet-quy-nhon-1.jpg?tr=q-70,c-at_max,w-1000,h-600', 'Ngày 1: Tây Sơn Tam Kiệt - Hầm Hô\r\n\r\nSáng: Thăm Bảo tàng Quang Trung, xem show võ cổ truyền Bình Định.\r\n\r\nChiều: Khu du lịch sinh thái Hầm Hô, đi thuyền trên sông Kut.\r\n\r\nTối: Ăn bánh xèo tôm nhảy, dạo phố biển Quy Nhơn.\r\n\r\nNgày 2: Kỳ Co - Eo Gió - Tượng Phật Hai Mặt\r\n\r\nSáng: Đi cano sang Bãi Kỳ Co (Maldives Việt Nam). Lặn ngắm san hô tại Bãi San Hô.\r\n\r\nChiều: Đi bộ trên con đường ven biển tại Eo Gió, viếng Tịnh xá Ngọc Hòa có tượng Phật đôi cao nhất Việt Nam.\r\n\r\nTối: Ăn hải sản tại làng chài Nhơn Lý.\r\n\r\nNgày 3: Tháp Đôi - Ghềnh Ráng Tiên Sa\r\n\r\nSáng: Thăm Tháp Đôi (kiến trúc Chăm Pa), viếng mộ Hàn Mặc Tử và bãi tắm Hoàng Hậu.\r\n\r\nTrưa: Kết thúc tour.', '04/05/2026', 'TP.HCM', 'Quy Nhơn', 'Trung', 10),
(15, 'Tour Hà Giang: Mùa Hoa Tam Giác Mạch', 2, 3000000.00, '3 ngày 2 đêm', 'https://media.vietravel.com/images/Content/du-lich-ha-giang-1.jpg', 'Ngày 1: Hà Giang - Quản Bạ - Yên Minh\r\n\r\nSáng: Check-in Km0 Hà Giang. Chinh phục dốc Bắc Sum.\r\n\r\nChiều: Ngắm Núi Đôi Cô Tiên, dạo rừng thông Yên Minh.\r\n\r\nTối: Nghỉ đêm tại thị trấn Yên Minh.\r\n\r\nNgày 2: Đồng Văn - Cột Cờ Lũng Cú - Mã Pì Lèng\r\n\r\nSáng: Thăm Dinh Thự Họ Vương, check-in Cột cờ Lũng Cú (điểm cực Bắc).\r\n\r\nChiều: Chinh phục Đèo Mã Pì Lèng, đi thuyền trên Sông Nho Quế qua hẻm Tu Sản.\r\n\r\nTối: Dạo phố cổ Đồng Văn, uống cafe phố cổ.\r\n\r\nNgày 3: Chợ Phiên - Hà Giang\r\n\r\nSáng: Tham gia chợ phiên Đồng Văn (Chủ nhật). Về Lại Hà Nội kết thúc tour', '18/06/2026', 'Hà Nội', 'Hà Giang', 'Bắc', 10),
(16, 'Tour Đảo Lý Sơn - Vương Quốc Tỏi', 5, 2000000.00, '2 Ngày 1 Đêm', 'https://statics.vinpearl.com/dong-toi-ly-son_1743166043.jpg', 'Ngày 1: Đảo Lớn - Hang Câu\r\n\r\nSáng: Đi tàu cao tốc ra đảo. Viếng Chùa Hang nằm trong lòng hang đá.\r\n\r\nChiều: Chinh phục đỉnh núi thới lới, check-in cột cờ và ngắm hoàng hôn tại Cổng Tò Vò.\r\n\r\nTối: Thưởng thức gỏi tỏi, hải sản tại cầu cảng.\r\n\r\nNgày 2: Đảo Bé - Thiên Đường Giữa Biển\r\n\r\nSáng: Đi cano sang Đảo Bé (An Bình). Tắm biển, chèo thuyền thúng ngắm san hô.\r\n\r\nTrưa: Về lại Đảo Lớn, mua sắm tỏi và hành Lý Sơn.\r\n\r\nChiều: Lên tàu về lại đất liền.', '18/08/2026', 'Cần Thơ', 'Lý Sơn', 'Trung', 10),
(17, 'Tour Di Sản Hạ Long: Kỳ Quan Thiên Nhiên', 1, 1499000.00, '2 Ngày 1 Đêm', 'https://nhandan.vn/special/30-nam-mot-chang-duong-di-san-Vinh-Ha-Long/assets/HLCklusX0n/things-to-do-in-ha-long-bay-banner-1-1920x1080.jpg', 'Ngày 1: Vịnh Hạ Long – Động Thiên Cung – Hang Đầu Gỗ\r\n\r\nSáng: Lên tàu du lịch khởi hành thăm Vịnh. Ngắm nhìn Hòn Gà Chọi, Hòn Đỉnh Hương (biểu tượng trên tờ tiền 200.000đ).\r\n\r\nChiều: Khám phá Động Thiên Cung rực rỡ sắc màu và Hang Sửng Sốt – hang động lớn nhất Vịnh Hạ Long. Trải nghiệm chèo thuyền Kayak tại Hang Luồn.\r\n\r\nTối: Thưởng thức hải sản trên tàu hoặc tại Bãi Cháy. Ngắm cầu Bãi Cháy về đêm.\r\n\r\nNgày 2: Sun World Hạ Long – Bảo Tàng Quảng Ninh\r\n\r\nSáng: Check-in Bảo tàng Quảng Ninh (kiến trúc khối đen độc đáo). Vui chơi tại Công viên Rồng hoặc đi cáp treo Nữ Hoàng ngắm toàn cảnh vịnh từ trên cao.\r\n\r\nTrưa: Thưởng thức chả mực giã tay Hạ Long và mua sắm tại chợ Cái Dăm.', '18/08/2026', 'TP.HCM', 'Hạ Long', 'Bắc', 10),
(18, 'Tour Ninh Bình: Tràng An – Bái Đính – Hang Múa', 2, 999999.00, '1 Ngày', 'https://media.vietravel.com/images/news/du-lich-ninh-binh-thang-7-0.png', 'Sáng: Chùa Bái Đính – Kỷ lục Đông Nam Á\r\n\r\nTham quan quần thể Chùa Bái Đính với những kỷ lục: Tượng Phật bằng đồng dát vàng lớn nhất, Hành lang La Hán dài nhất Việt Nam.\r\n\r\nTrưa: Thưởng thức đặc sản Cơm cháy, Thịt dê núi Ninh Bình.\r\n\r\nChiều: Tràng An – Hang Múa\r\n\r\nĐi thuyền dọc dòng sông Ngô Đồng tại Khu di tích Tràng An (Di sản thế giới). Tham quan các hang động và phim trường King Kong.\r\n\r\nChinh phục 500 bậc đá tại Hang Múa, ngắm nhìn \"Tam Cốc\" từ trên đỉnh núi Ngọa Long – điểm check-in đẹp nhất Ninh Bình.', '13/05/2026', 'Hà Nội', 'Ninh Bình', 'Bắc', 10),
(19, 'Tour Mộc Châu: Sắc Màu Cao Nguyên', 2, 2799000.00, '2 Ngày 1 Đêm', 'https://vitracotour.com/wp-content/uploads/2023/12/moc-chau.png', 'Ngày 1: Đồi Chè Trái Tim – Thung Lũng Mận Nà Ka\r\n\r\nSáng: Di chuyển lên Mộc Châu. Check-in Đồi chè trái tim xanh mướt, trải nghiệm mặc trang phục dân tộc H\'Mông.\r\n\r\nChiều: Tham quan Thung lũng mận Nà Ka (ngắm hoa mận trắng vào mùa xuân hoặc hái quả vào mùa hè). Ghé thăm Thác Dải Yếm.\r\n\r\nTối: Lửa trại, thưởng thức bê chao, cá suối và rượu cần vùng cao.\r\n\r\nNgày 2: Cầu Kính Bạch Long – Rừng Thông Bản Áng\r\n\r\nSáng: Trải nghiệm Cầu kính Bạch Long (cầu kính đi bộ dài nhất thế giới). Sau đó dạo chơi tại Rừng thông Bản Áng – được ví như Đà Lạt thu nhỏ của miền Bắc.\r\n\r\nTrưa: Mua sắm sữa bò tươi, bánh sữa Mộc Châu và kết thúc hành trình.', '11/11/2026', 'Hà Nội', 'Mộc Châu', 'Bắc', 10),
(20, 'Tour Đảo Phú Quý: Thiên Đường Thu Nhỏ', 1, 3699000.00, '3 ngày 2 đêm', 'https://vj-prod-website-cms.s3.ap-southeast-1.amazonaws.com/shutterstock597812177huge1-1679385132078.jpg', 'Ngày 1: Phan Thiết – Vượt Sóng Ra Khơi\r\n\r\nSáng: Di chuyển từ Cảng Phan Thiết đi tàu cao tốc ra Đảo Phú Quý. Check-in nhận phòng.\r\n\r\nChiều: Tham quan Cột cờ chủ quyền biển đảo, ngắm nhìn Bãi Nhỏ - Gành Hang (nơi có hồ bơi vô cực tự nhiên giữa các vách đá).\r\n\r\nTối: Thưởng thức đặc sản Cua Huỳnh Đế hoặc bò nóng Phú Quý.\r\n\r\nNgày 2: Check-in \"Cây cô đơn\" – Đỉnh Cao Cát\r\n\r\nSáng: Đón bình minh tại Dốc Phượt (cung đường ven biển đẹp nhất đảo). Check-in \"Cây cô đơn\" và viếng Chùa Linh Sơn trên đỉnh núi Cao Cát hùng vĩ.\r\n\r\nChiều: Đi cano ra Hòn Tranh – hòn đảo phụ đẹp nhất Phú Quý để tắm biển và lặn ngắm san hô. Thăm mộ Thầy Sài Nại.\r\n\r\nTối: Dạo quanh bờ kè phía Bắc, hóng gió biển và ăn vặt hải sản.\r\n\r\nNgày 3: Điện Gió Phú Quý – Tạm Biệt\r\n\r\nSáng: Tham quan cánh đồng Điện Gió, chụp ảnh với những chiếc quạt gió khổng lồ trắng muốt trên nền cỏ xanh.\r\n\r\nTrưa: Mua hải sản khô và đồ lưu niệm tại cảng. Lên tàu cao tốc trở về đất liền.', '04/05/2026', 'TP.HCM', 'Phú Quý', 'Trung', 12),
(21, 'Tour An Giang: Thất Sơn Hùng Vĩ – Rừng Tràm Trà Sư', 4, 999999.00, '2 Ngày 1 Đêm', 'https://cdn3.ivivu.com/2025/12/du-lich-an-giang-ivivu-1.png', 'Ngày 1: Châu Đốc – Miếu Bà Chúa Xứ – Núi Sam\r\n\r\nSáng: Viếng Miếu Bà Chúa Xứ Núi Sam, chùa Tây An và lăng Thoại Ngọc Hầu. Đây là cụm di tích tâm linh lớn nhất miền Tây.\r\n\r\nChiều: Chinh phục Núi Cấm, tham quan hồ Thủy Liêm và chiêm bái tượng Phật Di Lặc khổng lồ trên đỉnh núi.\r\n\r\nTối: Thưởng thức lẩu mắm Châu Đốc, dạo chợ đêm mua sắm các loại mắm đặc sản.\r\n\r\nNgày 2: Rừng Tràm Trà Sư – Cánh Đồng Thốt Nốt\r\n\r\nSáng: Khám phá Rừng Tràm Trà Sư, đi tắc ráng xuyên qua thảm bèo xanh mướt, ngắm nhìn hệ sinh thái chim cò đa dạng.\r\n\r\nChiều: Check-in những hàng thốt nốt hình trái tim tại Tri Tôn. Ghé mua đường thốt nốt làm quà.\r\n\r\nTối: Kết thúc hành trình tại TP. Long Xuyên.', '18/08/2026', 'Mỹ Tho', 'An Giang', 'Nam', 15),
(22, 'Tour Cà Mau: Hành Trình Đất Mũi – Điểm Cực Nam', 3, 10000000.00, '2 Ngày 1 Đêm', 'https://phuotvivu.com/blog/wp-content/uploads/2021/06/c%C3%A0-mau2.jpg', 'Ngày 1: Sóc Trăng – Bạc Liêu – Khám Phá Đất Mũi\r\n\r\nSáng: Khởi hành đi Sóc Trăng, viếng Chùa Som Rong với tượng Phật Thích Ca nằm lớn nhất Việt Nam. Sau đó ghé Bạc Liêu tham quan Nhà Công tử Bạc Liêu huyền thoại.\r\n\r\nChiều: Check-in Cánh đồng điện gió Bạc Liêu (được mệnh danh là \"Hà Lan thu nhỏ\"). Tiếp tục di chuyển xuyên qua những cung đường rừng ngập mặn để đến với Xóm Mũi.\r\n\r\nTối: Trải nghiệm ngủ đêm tại homestay giữa rừng đước. Thưởng thức đặc sản: Cua Cà Mau, cá thòi lòi nướng muối ớt, vọp hấp gừng.\r\n\r\nNgày 2: Cột Mốc Tọa Độ GPS 0001 – Hệ Sinh Thái Rừng Đước\r\n\r\nSáng: Check-in Cột mốc tọa độ quốc gia GPS 0001 và Biểu tượng Con Tàu tại Công viên Văn hóa Du lịch Mũi Cà Mau. Chụp ảnh tại điểm cuối cùng của đường Hồ Chí Minh (Km 2436).\r\n\r\nTrưa: Trải nghiệm đi vỏ lãi (xuồng máy) len lỏi qua những con rạch nhỏ trong rừng đước, tìm hiểu về hệ sinh thái rừng ngập mặn lớn thứ 2 thế giới.\r\n\r\nChiều: Tham quan Đầm Thị Tường – \"biển hồ\" giữa đất đất liền. Sau đó khởi hành trở về điểm xuất phát.', '', 'Đồng Tháp', 'Cà Mau', 'Nam', 17);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tour_images`
--

CREATE TABLE `tour_images` (
  `ImageID` int(11) NOT NULL,
  `TourID` int(11) NOT NULL,
  `ImageURL` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tour_images`
--

INSERT INTO `tour_images` (`ImageID`, `TourID`, `ImageURL`) VALUES
(9, 21, 'https://ik.imagekit.io/tvlk/blog/2022/02/dia-diem-du-lich-an-giang-cover.jpeg?tr=q-70,c-at_max,w-500,h-250,dpr-2'),
(10, 21, 'https://ik.imagekit.io/tvlk/blog/2022/02/dia-diem-du-lich-an-giang-1-819x1024.jpg?tr=q-70,c-at_max,w-1000,h-600'),
(11, 21, 'https://ik.imagekit.io/tvlk/blog/2022/02/dia-diem-du-lich-an-giang-2-983x1024.jpg?tr=q-70,c-at_max,w-1000,h-600'),
(12, 20, 'https://statics.vinpearl.com/nui-cao-cat-phu-quy_1758717381.jpg'),
(13, 20, 'https://statics.vinpearl.com/bai-nho-phu-quy_1758717412.jpg'),
(14, 20, 'https://statics.vinpearl.com/vinh-trieu-duong-phu-quy_1758717535.jpeg'),
(15, 19, 'https://ik.imagekit.io/tvlk/blog/2024/01/du-lich-moc-chau-mua-nao-dep-2.jpg?tr=q-70,c-at_max,w-500,h-250,dpr-2'),
(16, 19, 'https://ik.imagekit.io/tvlk/blog/2024/01/du-lich-moc-chau-mua-nao-dep-3-1024x614.jpg?tr=q-70,c-at_max,w-1000,h-600'),
(17, 19, 'https://ik.imagekit.io/tvlk/blog/2024/01/du-lich-moc-chau-mua-nao-dep-1.jpg?tr=q-70,c-at_max,w-1000,h-600'),
(18, 18, 'https://ik.imagekit.io/tvlk/blog/2025/05/canh-dep-ninh-binh-cover.png?tr=q-70,c-at_max,w-500,h-250,dpr-2'),
(19, 18, 'https://ik.imagekit.io/tvlk/blog/2025/05/canh-dep-ninh-binh-1-1024x631.jpg?tr=q-70,c-at_max,w-1000,h-600'),
(20, 18, 'https://ik.imagekit.io/tvlk/blog/2025/05/canh-dep-ninh-binh-2-1024x768.jpg?tr=q-70,c-at_max,w-1000,h-600'),
(21, 17, 'https://media.vietravel.com/images/Content/dia-diem-du-lich-ha-long1.jpg'),
(22, 17, 'https://media.vietravel.com/images/Content/sun-world-ha-long107.jpg'),
(23, 17, 'https://media.vietravel.com/images/Content/bao-tang-quang-ninh-1.jpg'),
(24, 16, 'https://statics.vinpearl.com/vi-tri-dao-ly-son_1743165853.jpg'),
(25, 16, 'https://statics.vinpearl.com/dia-hinh-dao-ly-son_1743165909.jpg'),
(26, 16, 'https://statics.vinpearl.com/khi-hau-dao-ly-son_1743165930.jpg'),
(27, 22, 'https://cdn3.ivivu.com/2025/11/du-lich-ca-mau-ivivu-1.jpg'),
(28, 22, 'https://cdn3.ivivu.com/2025/11/du-lich-ca-mau-ivivu-3.jpg'),
(29, 22, 'https://cdn3.ivivu.com/2025/11/du-lich-ca-mau-ivivu.jpg'),
(30, 22, 'https://tgu.edu.vn/upload/images/4_DHTG-2024.jpg');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `FullName` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Phone` varchar(15) DEFAULT NULL,
  `CreateDate` datetime DEFAULT current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`UserID`, `Username`, `Password`, `FullName`, `Email`, `Phone`, `CreateDate`, `reset_token`, `reset_expires`) VALUES
(1, 'Sơn Vi Vu', '$2y$10$4uft9Z1qmKbze7eWObgczOW3dlyoWOITURolDn.iudch0F5mNmZP.', 'nguyễn Ngọc Sơn', 'joji19982@gmail.com', NULL, '2026-03-21 19:55:51', NULL, NULL),
(2, 'Nguyễn Văn An', '$2y$10$4uft9Z1qmKbze7eWObgczOW3dlyoWOITURolDn.iudch0F5mNmZP.', 'An', 'joji19982@gmail.com', NULL, '2026-04-07 17:14:34', NULL, NULL),
(3, 'Nguyễn Văn Anh', '$2y$10$4uft9Z1qmKbze7eWObgczOW3dlyoWOITURolDn.iudch0F5mNmZP.', 'Anh', 'joji19982@gmail.com', NULL, '2026-04-07 17:45:53', NULL, NULL),
(4, 'An', '$2y$10$4uft9Z1qmKbze7eWObgczOW3dlyoWOITURolDn.iudch0F5mNmZP.', 'Trần An Alex', 'joji19982@gmail.com', NULL, '2026-04-07 17:56:50', NULL, NULL),
(5, 'Sơn', '$2y$10$4uft9Z1qmKbze7eWObgczOW3dlyoWOITURolDn.iudch0F5mNmZP.', 'Trần An Alex', 'joji19982@gmail.com', NULL, '2026-04-07 18:01:42', NULL, NULL);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`AdminID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Chỉ mục cho bảng `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`BookingID`),
  ADD KEY `TourID` (`TourID`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`CategoryID`);

--
-- Chỉ mục cho bảng `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`ContactID`);

--
-- Chỉ mục cho bảng `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`NewsID`);

--
-- Chỉ mục cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`ReviewID`),
  ADD KEY `TourID` (`TourID`),
  ADD KEY `UserID` (`UserID`);

--
-- Chỉ mục cho bảng `tours`
--
ALTER TABLE `tours`
  ADD PRIMARY KEY (`TourID`),
  ADD KEY `CategoryID` (`CategoryID`);

--
-- Chỉ mục cho bảng `tour_images`
--
ALTER TABLE `tour_images`
  ADD PRIMARY KEY (`ImageID`),
  ADD KEY `TourID` (`TourID`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `admins`
--
ALTER TABLE `admins`
  MODIFY `AdminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `bookings`
--
ALTER TABLE `bookings`
  MODIFY `BookingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `CategoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `contacts`
--
ALTER TABLE `contacts`
  MODIFY `ContactID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `news`
--
ALTER TABLE `news`
  MODIFY `NewsID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `reviews`
--
ALTER TABLE `reviews`
  MODIFY `ReviewID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `tours`
--
ALTER TABLE `tours`
  MODIFY `TourID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT cho bảng `tour_images`
--
ALTER TABLE `tour_images`
  MODIFY `ImageID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`TourID`) REFERENCES `tours` (`TourID`);

--
-- Các ràng buộc cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`TourID`) REFERENCES `tours` (`TourID`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`);

--
-- Các ràng buộc cho bảng `tours`
--
ALTER TABLE `tours`
  ADD CONSTRAINT `tours_ibfk_1` FOREIGN KEY (`CategoryID`) REFERENCES `categories` (`CategoryID`);

--
-- Các ràng buộc cho bảng `tour_images`
--
ALTER TABLE `tour_images`
  ADD CONSTRAINT `tour_images_ibfk_1` FOREIGN KEY (`TourID`) REFERENCES `tours` (`TourID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

SET NAMES utf8mb4;

-- ============================================================
-- BO SUNG HE THONG THANH TOAN
-- LUU Y: Khong thay doi bat ky bang/cu nao phia tren.
-- Chi bo sung 3 bang moi de quan ly phuong thuc thanh toan,
-- tai khoan nhan tien va giao dich thanh toan.
-- ============================================================

START TRANSACTION;

-- ------------------------------------------------------------
-- Bang payment_methods: danh muc phuong thuc thanh toan
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `payment_methods` (
  `PaymentMethodID` int(11) NOT NULL AUTO_INCREMENT,
  `Code` varchar(30) NOT NULL,
  `MethodName` varchar(100) NOT NULL,
  `ProviderName` varchar(100) DEFAULT NULL,
  `IsActive` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`PaymentMethodID`),
  UNIQUE KEY `UQ_payment_methods_code` (`Code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Du lieu phuong thuc thanh toan
INSERT IGNORE INTO `payment_methods`
  (`Code`, `MethodName`, `ProviderName`, `IsActive`)
VALUES
  ('CASH', 'Tien mat', 'Mien Tay Travel', 1),
  ('BANK_TRANSFER', 'Chuyen khoan ngan hang', 'Ngan hang', 1),
  ('MOMO', 'MoMo', 'MoMo', 1),
  ('ZALOPAY', 'ZaloPay', 'ZaloPay', 1),
  ('VNPAY', 'VNPay', 'VNPay', 1);

-- ------------------------------------------------------------
-- Bang payment_accounts: tai khoan ngan hang / vi dien tu
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `payment_accounts` (
  `PaymentAccountID` int(11) NOT NULL AUTO_INCREMENT,
  `PaymentMethodID` int(11) NOT NULL,
  `AccountName` varchar(150) NOT NULL,
  `AccountNumber` varchar(100) DEFAULT NULL,
  `BankName` varchar(100) DEFAULT NULL,
  `BankCode` varchar(30) DEFAULT NULL,
  `PhoneNumber` varchar(20) DEFAULT NULL,
  `QRContent` text DEFAULT NULL,
  `IsDefault` tinyint(1) DEFAULT 0,
  `IsActive` tinyint(1) DEFAULT 1,
  `CreatedAt` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`PaymentAccountID`),
  KEY `IDX_payment_accounts_method` (`PaymentMethodID`),
  CONSTRAINT `fk_payment_accounts_method`
    FOREIGN KEY (`PaymentMethodID`)
    REFERENCES `payment_methods` (`PaymentMethodID`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tai khoan nhan tien mac dinh cho chuyen khoan ngan hang
INSERT INTO `payment_accounts`
  (`PaymentMethodID`, `AccountName`, `AccountNumber`, `BankName`, `BankCode`, `PhoneNumber`, `QRContent`, `IsDefault`, `IsActive`)
SELECT
  `PaymentMethodID`,
  'PHAM TAN PHAT',
  '1040744527',
  'Vietcombank',
  '970436',
  NULL,
  NULL,
  1,
  1
FROM `payment_methods`
WHERE `Code` = 'BANK_TRANSFER'
  AND NOT EXISTS (
    SELECT 1
    FROM `payment_accounts`
    WHERE `AccountNumber` = '1040744527'
      AND `BankName` = 'Vietcombank'
  );

-- ------------------------------------------------------------
-- Bang payments: luu tung giao dich thanh toan
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `payments` (
  `PaymentID` bigint(20) NOT NULL AUTO_INCREMENT,
  `BookingID` int(11) NOT NULL,
  `PaymentMethodID` int(11) NOT NULL,
  `PaymentAccountID` int(11) DEFAULT NULL,
  `OrderCode` varchar(100) NOT NULL,
  `Amount` decimal(18,2) NOT NULL,
  `TransactionCode` varchar(150) DEFAULT NULL,
  `ProviderTransactionID` varchar(150) DEFAULT NULL,
  `PaymentStatus` enum('Pending','Paid','Failed','Cancelled','Refunded') DEFAULT 'Pending',
  `PaymentUrl` text DEFAULT NULL,
  `QRContent` text DEFAULT NULL,
  `PaidAt` datetime DEFAULT NULL,
  `ExpiresAt` datetime DEFAULT NULL,
  `FailureReason` text DEFAULT NULL,
  `CreatedAt` datetime DEFAULT current_timestamp(),
  `UpdatedAt` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`PaymentID`),
  UNIQUE KEY `UQ_payments_order_code` (`OrderCode`),
  KEY `IDX_payments_booking` (`BookingID`),
  KEY `IDX_payments_method` (`PaymentMethodID`),
  KEY `IDX_payments_account` (`PaymentAccountID`),
  KEY `IDX_payments_status` (`PaymentStatus`),
  CONSTRAINT `fk_payments_booking`
    FOREIGN KEY (`BookingID`)
    REFERENCES `bookings` (`BookingID`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_method`
    FOREIGN KEY (`PaymentMethodID`)
    REFERENCES `payment_methods` (`PaymentMethodID`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_account`
    FOREIGN KEY (`PaymentAccountID`)
    REFERENCES `payment_accounts` (`PaymentAccountID`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Cấu trúc bảng cho bảng `flash_sales` (Tour Giờ Chót)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `flash_sales` (
  `FlashSaleID` int(11) NOT NULL AUTO_INCREMENT,
  `TourID` int(11) NOT NULL,
  `DiscountPrice` decimal(18,2) NOT NULL,
  `SaleStart` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `SaleEnd` datetime NOT NULL,
  `Quota` int(11) NOT NULL,
  `Sold` int(11) DEFAULT 0,
  `status` enum('Active','Paused','Deleted') DEFAULT 'Active',
  PRIMARY KEY (`FlashSaleID`),
  KEY `TourID` (`TourID`),
  CONSTRAINT `flash_sales_ibfk_1` FOREIGN KEY (`TourID`) REFERENCES `tours` (`TourID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Đang đổ dữ liệu cho bảng `flash_sales`
INSERT INTO `flash_sales` (`FlashSaleID`, `TourID`, `DiscountPrice`, `SaleStart`, `SaleEnd`, `Quota`, `Sold`, `status`) VALUES
(1, 17, 1200000.00, CURRENT_TIMESTAMP, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 3 DAY), 10, 5, 'Active'),
(2, 4, 2500000.00, CURRENT_TIMESTAMP, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 2 DAY), 15, 7, 'Active'),
(3, 15, 2600000.00, CURRENT_TIMESTAMP, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 5 DAY), 12, 0, 'Active')
ON DUPLICATE KEY UPDATE `TourID` = VALUES(`TourID`);

-- ------------------------------------------------------------
-- PHẦN 4: HỆ THỐNG DỮ LIỆU KHÁCH SẠN THỰC TẾ (HOTELS & ROOMS)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `hotels` (
  `HotelID` int(11) NOT NULL AUTO_INCREMENT,
  `HotelCode` varchar(50) NOT NULL,
  `HotelName` varchar(255) NOT NULL,
  `Address` varchar(255) NOT NULL,
  `City` varchar(100) NOT NULL,
  `Region` enum('Bắc','Trung','Nam') NOT NULL,
  `StarRating` int(11) DEFAULT 3,
  `Description` text DEFAULT NULL,
  `ContactPhone` varchar(50) DEFAULT NULL,
  `ContactEmail` varchar(100) DEFAULT NULL,
  `ImageURL` varchar(500) DEFAULT NULL,
  `Status` enum('Active','Inactive') DEFAULT 'Active',
  `DataSource` enum('ADMIN_VERIFIED','API_SUPPLIER','TESTING') DEFAULT 'ADMIN_VERIFIED',
  `CreatedAt` datetime DEFAULT current_timestamp(),
  `UpdatedAt` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`HotelID`),
  UNIQUE KEY `UQ_HotelCode` (`HotelCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hotel_rooms` (
  `RoomID` int(11) NOT NULL AUTO_INCREMENT,
  `HotelID` int(11) NOT NULL,
  `RoomTypeCode` varchar(50) NOT NULL,
  `RoomTypeName` varchar(150) NOT NULL,
  `CapacityAdults` int(11) DEFAULT 2,
  `CapacityChildren` int(11) DEFAULT 1,
  `PricePerNight` decimal(18,2) NOT NULL,
  `Amenities` text DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `ImageURL` varchar(500) DEFAULT NULL,
  `Status` enum('Available','Maintenance','Closed') DEFAULT 'Available',
  `DataSource` enum('ADMIN_VERIFIED','API_SUPPLIER','TESTING') DEFAULT 'ADMIN_VERIFIED',
  `CreatedAt` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`RoomID`),
  KEY `HotelID` (`HotelID`),
  CONSTRAINT `fk_rooms_hotel` FOREIGN KEY (`HotelID`) REFERENCES `hotels` (`HotelID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hotel_bookings` (
  `BookingID` int(11) NOT NULL AUTO_INCREMENT,
  `HotelID` int(11) NOT NULL,
  `RoomID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `CustomerName` varchar(100) NOT NULL,
  `CustomerPhone` varchar(20) NOT NULL,
  `CustomerEmail` varchar(100) DEFAULT NULL,
  `CheckInDate` date NOT NULL,
  `CheckOutDate` date NOT NULL,
  `TotalNights` int(11) NOT NULL,
  `NumRooms` int(11) DEFAULT 1,
  `NumGuests` int(11) DEFAULT 2,
  `TotalPrice` decimal(18,2) NOT NULL,
  `Status` enum('Chờ xác nhận','Đã xác nhận','Đã hủy','Hoàn thành') DEFAULT 'Chờ xác nhận',
  `PaymentStatus` enum('Chưa thanh toán','Đã thanh toán','Hoàn tiền') DEFAULT 'Chưa thanh toán',
  `Note` text DEFAULT NULL,
  `DataSource` enum('ADMIN_VERIFIED','API_SUPPLIER','TESTING') DEFAULT 'ADMIN_VERIFIED',
  `CreatedAt` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`BookingID`),
  KEY `HotelID` (`HotelID`),
  KEY `RoomID` (`RoomID`),
  KEY `UserID` (`UserID`),
  CONSTRAINT `fk_hbookings_hotel` FOREIGN KEY (`HotelID`) REFERENCES `hotels` (`HotelID`) ON DELETE RESTRICT,
  CONSTRAINT `fk_hbookings_room` FOREIGN KEY (`RoomID`) REFERENCES `hotel_rooms` (`RoomID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Đang đổ dữ liệu đối tác khách sạn đã xác minh (ADMIN_VERIFIED)
INSERT INTO `hotels` (`HotelID`, `HotelCode`, `HotelName`, `Address`, `City`, `Region`, `StarRating`, `Description`, `ContactPhone`, `ContactEmail`, `ImageURL`, `Status`, `DataSource`) VALUES
(1, 'HT-CT-01', 'Khách sạn Mường Thanh Luxury Cần Thơ', 'Khu Cồn Cái Khế, P. Cái Khế, Q. Ninh Kiều', 'Cần Thơ', 'Nam', 5, 'Khách sạn chuẩn 5 sao sang trọng bậc nhất thủ phủ Miền Tây, tọa lạc tại Cồn Cái Khế với view sông Hậu tuyệt đẹp.', '02923688888', 'info@cantho.muongthanh.vn', 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800', 'Active', 'ADMIN_VERIFIED'),
(2, 'HT-TG-02', 'Mekong Riverside Boutique Resort & Spa', 'Ấp Hòa Quí, Xã Hòa Khánh, Huyện Cái Bè', 'Tiền Giang', 'Nam', 4, 'Khu nghỉ dưỡng sinh thái ven sông Tiền, không gian miệt vườn thanh bình, thân thiện môi trường.', '02733924466', 'reservation@mekongriversideresort.com', 'https://images.unsplash.com/photo-1582719508461-905c673771fd?q=80&w=800', 'Active', 'ADMIN_VERIFIED'),
(3, 'HT-AG-03', 'Victoria Châu Đốc Hotel', 'Số 1 Lê Lợi, TP. Châu Đốc', 'An Giang', 'Nam', 4, 'Khách sạn mang kiến trúc thuộc địa Pháp cổ kính, nằm ngay ngã ba sông Hậu thơ mộng.', '02963865010', 'resa.chaudoc@victoriahotels.asia', 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?q=80&w=800', 'Active', 'ADMIN_VERIFIED'),
(4, 'HT-HN-04', 'Khách sạn Apricot Hà Nội', '136 Hàng Trống, Quận Hoàn Kiếm', 'Hà Nội', 'Bắc', 5, 'Khách sạn nghệ thuật 5 sao sang trọng ngay bên bờ Hồ Hoàn Kiếm thơ mộng.', '02438289595', 'info@apricothotels.com', 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800', 'Active', 'ADMIN_VERIFIED'),
(5, 'HT-DN-05', 'Novotel Danang Premier Han River', '36 Bạch Đằng, Quận Hải Châu', 'Đà Nẵng', 'Trung', 5, 'Khách sạn cao cấp bên dòng sông Hàn, thuận tiện kết nối các điểm du lịch miền Trung.', '02363929999', 'H8287@accor.com', 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800', 'Active', 'ADMIN_VERIFIED')
ON DUPLICATE KEY UPDATE `HotelName` = VALUES(`HotelName`);

INSERT INTO `hotel_rooms` (`RoomID`, `HotelID`, `RoomTypeCode`, `RoomTypeName`, `CapacityAdults`, `CapacityChildren`, `PricePerNight`, `Amenities`, `Description`, `ImageURL`, `Status`, `DataSource`) VALUES
(1, 1, 'DLX-CT', 'Deluxe River View King', 2, 1, 1450000.00, 'Wifi miễn phí, Ăn sáng buffet, Hồ bơi ngoài trời, Gym, Điều hòa, Bồn tắm', 'Phòng tiêu chuẩn 5 sao hướng sông Hậu, diện tích 35m2 với giường King êm ái.', 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800', 'Available', 'ADMIN_VERIFIED'),
(2, 1, 'EXE-CT', 'Executive Suite Ban Mai', 2, 2, 2600000.00, 'Phòng khách riêng, Ăn sáng VIP, Minibar cao cấp, Ban công view sông', 'Phòng thượng hạng sang trọng 65m2 với tầm nhìn bao trọn Cần Thơ.', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800', 'Available', 'ADMIN_VERIFIED'),
(3, 2, 'BGL-TG', 'Bungalow Vườn Sinh Thái', 2, 1, 1250000.00, 'Wifi, Ăn sáng hữu cơ, Xe đạp miễn phí tham quan làng bè, Hồ bơi', 'Bungalow gỗ mộc mạc nép mình giữa vườn cây ăn trái Cái Bè.', 'https://images.unsplash.com/photo-1582719508461-905c673771fd?q=80&w=800', 'Available', 'ADMIN_VERIFIED'),
(4, 3, 'SUP-AG', 'Superior Bassac River View', 2, 1, 1380000.00, 'Wifi, Buffet sáng đặc sản miền Tây, Hồ bơi ngắm hoàng hôn sông Châu Đốc', 'Không gian cổ điển kiểu Pháp, đón gió sông mát lành.', 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?q=80&w=800', 'Available', 'ADMIN_VERIFIED'),
(5, 4, 'DLX-HN', 'Deluxe City View Hoàn Kiếm', 2, 1, 2100000.00, 'Wifi tốc độ cao, Ăn sáng chuẩn 5 sao, Bể bơi vô cực trên mái', 'Phòng sang trọng với tranh nghệ thuật nguyên tác của danh họa Việt Nam.', 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800', 'Available', 'ADMIN_VERIFIED'),
(6, 5, 'SUP-DN', 'Superior River View Sông Hàn', 2, 1, 1850000.00, 'Wifi, Ăn sáng quốc tế, Hồ bơi tầng thượng, Thẻ tập InBalance', 'Tầm nhìn ngoạn mục ra cầu sông Hàn và cầu Rồng.', 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800', 'Available', 'ADMIN_VERIFIED')
ON DUPLICATE KEY UPDATE `RoomTypeName` = VALUES(`RoomTypeName`);

-- ------------------------------------------------------------
-- PHẦN 5: HỆ THỐNG DỮ LIỆU VÉ MÁY BAY THỰC TẾ (FLIGHTS & AIRPORTS)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `flight_airports` (
  `AirportCode` char(3) NOT NULL,
  `AirportName` varchar(150) NOT NULL,
  `City` varchar(100) NOT NULL,
  `Region` enum('Bắc','Trung','Nam') NOT NULL,
  `Country` varchar(100) DEFAULT 'Việt Nam',
  `Status` enum('Active','Inactive') DEFAULT 'Active',
  `DataSource` enum('ADMIN_VERIFIED','IATA_STANDARD') DEFAULT 'IATA_STANDARD',
  PRIMARY KEY (`AirportCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `flight_airlines` (
  `AirlineCode` char(2) NOT NULL,
  `AirlineName` varchar(100) NOT NULL,
  `LogoURL` varchar(255) DEFAULT NULL,
  `Country` varchar(100) DEFAULT 'Việt Nam',
  `Status` enum('Active','Inactive') DEFAULT 'Active',
  `DataSource` enum('ADMIN_VERIFIED','IATA_STANDARD') DEFAULT 'IATA_STANDARD',
  PRIMARY KEY (`AirlineCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `flight_bookings` (
  `FlightBookingID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) DEFAULT NULL,
  `BookingCode` varchar(30) NOT NULL,
  `DepartureAirport` char(3) NOT NULL,
  `ArrivalAirport` char(3) NOT NULL,
  `DepartDate` date NOT NULL,
  `ReturnDate` date DEFAULT NULL,
  `TripType` enum('oneway','roundtrip') NOT NULL,
  `SeatClass` varchar(50) DEFAULT 'ECONOMY',
  `PassengersCount` int(11) DEFAULT 1,
  `CustomerName` varchar(100) NOT NULL,
  `CustomerPhone` varchar(20) NOT NULL,
  `CustomerEmail` varchar(100) DEFAULT NULL,
  `EstimatedPrice` decimal(18,2) DEFAULT NULL,
  `Status` enum('Chờ báo giá','Đã xác nhận','Đã xuất vé','Đã hủy') DEFAULT 'Chờ báo giá',
  `PaymentStatus` enum('Chưa thanh toán','Đã thanh toán','Hoàn tiền') DEFAULT 'Chưa thanh toán',
  `Note` text DEFAULT NULL,
  `DataSource` enum('ADMIN_VERIFIED','API_SUPPLIER','REQUEST_CONSULTATION') DEFAULT 'REQUEST_CONSULTATION',
  `CreatedAt` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`FlightBookingID`),
  UNIQUE KEY `UQ_FlightBookingCode` (`BookingCode`),
  KEY `DepartureAirport` (`DepartureAirport`),
  KEY `ArrivalAirport` (`ArrivalAirport`),
  KEY `UserID` (`UserID`),
  CONSTRAINT `fk_fbookings_dep` FOREIGN KEY (`DepartureAirport`) REFERENCES `flight_airports` (`AirportCode`),
  CONSTRAINT `fk_fbookings_arr` FOREIGN KEY (`ArrivalAirport`) REFERENCES `flight_airports` (`AirportCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Đang đổ dữ liệu cho danh mục sân bay chuẩn IATA
INSERT INTO `flight_airports` (`AirportCode`, `AirportName`, `City`, `Region`, `Country`, `Status`, `DataSource`) VALUES
('BMV', 'Sân bay Buôn Ma Thuột', 'Đắk Lắk', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('CXR', 'Sân bay Quốc tế Cam Ranh', 'Khánh Hòa', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('DAD', 'Sân bay Quốc tế Đà Nẵng', 'Đà Nẵng', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('DLI', 'Sân bay Liên Khương', 'Lâm Đồng', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('HAN', 'Sân bay Quốc tế Nội Bài', 'Hà Nội', 'Bắc', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('HPH', 'Sân bay Quốc tế Cát Bi', 'Hải Phòng', 'Bắc', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('HUI', 'Sân bay Quốc tế Phú Bài', 'Thừa Thiên Huế', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('PQC', 'Sân bay Quốc tế Phú Quốc', 'Kiên Giang', 'Nam', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('SGN', 'Sân bay Quốc tế Tân Sơn Nhất', 'TP. Hồ Chí Minh', 'Nam', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('THD', 'Sân bay Thọ Xuân', 'Thanh Hóa', 'Bắc', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('UIH', 'Sân bay Phù Cát', 'Bình Định', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('VCA', 'Sân bay Quốc tế Cần Thơ', 'Cần Thơ', 'Nam', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('VCL', 'Sân bay Chu Lai', 'Quảng Nam', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('VII', 'Sân bay Quốc tế Vinh', 'Nghệ An', 'Trung', 'Việt Nam', 'Active', 'IATA_STANDARD')
ON DUPLICATE KEY UPDATE `AirportName` = VALUES(`AirportName`);

-- Đang đổ dữ liệu cho các hãng hàng không Việt Nam
INSERT INTO `flight_airlines` (`AirlineCode`, `AirlineName`, `LogoURL`, `Country`, `Status`, `DataSource`) VALUES
('QH', 'Bamboo Airways', 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1a/Bamboo_Airways_logo.svg/320px-Bamboo_Airways_logo.svg.png', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('VJ', 'Vietjet Air', 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/69/VietJet_Air_logo.svg/320px-VietJet_Air_logo.svg.png', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('VN', 'Vietnam Airlines', 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c9/Vietnam_Airlines_logo.svg/320px-Vietnam_Airlines_logo.svg.png', 'Việt Nam', 'Active', 'IATA_STANDARD'),
('VU', 'Vietravel Airlines', 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/87/Vietravel_Airlines_logo.svg/320px-Vietravel_Airlines_logo.svg.png', 'Việt Nam', 'Active', 'IATA_STANDARD')
ON DUPLICATE KEY UPDATE `AirlineName` = VALUES(`AirlineName`);

COMMIT;


-- ============================================================
-- MIGRATION BO SUNG (an toan, chay lai nhieu lan khong loi)
-- Tuong thich ca MySQL 8 va MariaDB 10.4.
-- Tac dong: chi THEM COT (NULL) - khong xoa/sua du lieu hien co.
-- Sao luu truoc khi chay:  mysqldump -u root -p web_du_lich > backup_web_du_lich.sql
-- Khoi phuc neu can:       mysql -u root -p web_du_lich < backup_web_du_lich.sql
--
-- 1) payments.BankCode, payments.TransactionInfo
--    Ma nguon vnpay_ipn.php / vnpay_return.php / admin_payments.php da ghi + doc 2 cot nay
--    nhung ban dump goc o tren chua co, nen cai dat moi tu file SQL se loi khi ghi nhan thanh toan.
-- 2) news.VideoURL
--    Luu duong dan video YouTube (tuy chon) cho muc "Video kham pha" trong news.php.
--    Chi chap nhan domain youtube.com / youtu.be (xem news.php).
-- ============================================================

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'BankCode');
SET @ddl := IF(@col_exists = 0,
  'ALTER TABLE `payments` ADD COLUMN `BankCode` varchar(50) DEFAULT NULL AFTER `TransactionCode`',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'TransactionInfo');
SET @ddl := IF(@col_exists = 0,
  'ALTER TABLE `payments` ADD COLUMN `TransactionInfo` varchar(255) DEFAULT NULL AFTER `BankCode`',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'news' AND COLUMN_NAME = 'VideoURL');
SET @ddl := IF(@col_exists = 0,
  'ALTER TABLE `news` ADD COLUMN `VideoURL` varchar(500) DEFAULT NULL AFTER `SourceURL`',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- GIAI DOAN 2A / BUOC 0.5 - DOI TEN COT VA BANG SANG TIENG VIET
-- Quy tac: tieng Viet khong dau, snake_case; khoa chinh ma_[ten_bang]; khoa ngoai trung ten khoa chinh;
--          trang_thai; ngay_tao; ngay_cap_nhat. Chi DOI TEN - khong xoa/sua du lieu.
-- Chay lai nhieu lan khong loi (chi doi khi ten cu con ton tai va ten moi chua co).
-- Gia tri ENUM (vd 'Pending','Paid','Active') la du lieu, KHONG doi.
-- Ngoai le: flight_bookings co 2 khoa ngoai toi san_bay nen dung san_bay_di / san_bay_den.
-- Ghi chu: IsActive/IsDefault (tinyint) cua payment_* -> trang_thai/mac_dinh (1 = dang dung).
-- ============================================================

USE web_du_lich;

DROP PROCEDURE IF EXISTS p_doi_ten_cot;
DROP PROCEDURE IF EXISTS p_doi_ten_bang;
DROP PROCEDURE IF EXISTS p_bo_check;
DROP PROCEDURE IF EXISTS p_them_check;
DELIMITER $$
CREATE PROCEDURE p_doi_ten_cot(IN p_bang VARCHAR(64), IN p_cu VARCHAR(64), IN p_moi VARCHAR(64))
BEGIN
  -- Chi doi khi bang co DUNG ten cot cu (phan biet hoa/thuong) va chua co cot khac mang ten moi.
  -- (Truong hop chi khac hoa/thuong, vd Email -> email, van duoc doi.)
  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND BINARY COLUMN_NAME = BINARY p_cu)
     AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND COLUMN_NAME = p_moi AND BINARY COLUMN_NAME <> BINARY p_cu) THEN
    SET @sql_doi_ten = CONCAT('ALTER TABLE `', p_bang, '` RENAME COLUMN `', p_cu, '` TO `', p_moi, '`');
    PREPARE stmt_doi_ten FROM @sql_doi_ten;
    EXECUTE stmt_doi_ten;
    DEALLOCATE PREPARE stmt_doi_ten;
  END IF;
END$$
CREATE PROCEDURE p_doi_ten_bang(IN p_cu VARCHAR(64), IN p_moi VARCHAR(64))
BEGIN
  IF p_cu <> p_moi
     AND EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_cu)
     AND NOT EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_moi) THEN
    SET @sql_doi_bang = CONCAT('RENAME TABLE `', p_cu, '` TO `', p_moi, '`');
    PREPARE stmt_doi_bang FROM @sql_doi_bang;
    EXECUTE stmt_doi_bang;
    DEALLOCATE PREPARE stmt_doi_bang;
  END IF;
END$$
-- CHECK constraint tham chieu cot thi MySQL khong cho doi ten cot: go truoc, them lai (ten moi) sau.
CREATE PROCEDURE p_bo_check(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64))
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND CONSTRAINT_NAME = p_ten AND CONSTRAINT_TYPE = 'CHECK') THEN
    SET @sql_bo_check = CONCAT('ALTER TABLE `', p_bang, '` DROP CHECK `', p_ten, '`');
    PREPARE stmt_bo_check FROM @sql_bo_check;
    EXECUTE stmt_bo_check;
    DEALLOCATE PREPARE stmt_bo_check;
  END IF;
END$$
CREATE PROCEDURE p_them_check(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64), IN p_bieu_thuc VARCHAR(255))
BEGIN
  -- Chi them khi bang (ten cu) con ton tai, chua co rang buoc va cot moi da co (an toan khi chay lai)
  IF EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang)
     AND NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND CONSTRAINT_NAME = p_ten AND CONSTRAINT_TYPE = 'CHECK') THEN
    SET @sql_them_check = CONCAT('ALTER TABLE `', p_bang, '` ADD CONSTRAINT `', p_ten, '` CHECK (', p_bieu_thuc, ')');
    PREPARE stmt_them_check FROM @sql_them_check;
    EXECUTE stmt_them_check;
    DEALLOCATE PREPARE stmt_them_check;
  END IF;
END$$
DELIMITER ;

-- (A) DOI TEN COT (dung ten bang CU)

-- Bang `admins` -> `quan_tri`
CALL p_doi_ten_cot('admins', 'AdminID', 'ma_quan_tri');
CALL p_doi_ten_cot('admins', 'Username', 'ten_dang_nhap');
CALL p_doi_ten_cot('admins', 'Password', 'mat_khau');
CALL p_doi_ten_cot('admins', 'FullName', 'ho_ten');
CALL p_doi_ten_cot('admins', 'Email', 'email');
CALL p_doi_ten_cot('admins', 'FailedAttempts', 'so_lan_sai');
CALL p_doi_ten_cot('admins', 'LockUntil', 'khoa_den');
CALL p_doi_ten_cot('admins', 'LastLogin', 'dang_nhap_cuoi');

-- Bang `users` -> `nguoi_dung`
CALL p_doi_ten_cot('users', 'UserID', 'ma_nguoi_dung');
CALL p_doi_ten_cot('users', 'Username', 'ten_dang_nhap');
CALL p_doi_ten_cot('users', 'Password', 'mat_khau');
CALL p_doi_ten_cot('users', 'FullName', 'ho_ten');
CALL p_doi_ten_cot('users', 'Email', 'email');
CALL p_doi_ten_cot('users', 'Phone', 'so_dien_thoai');
CALL p_doi_ten_cot('users', 'CreateDate', 'ngay_tao');
CALL p_doi_ten_cot('users', 'reset_token', 'ma_dat_lai');
CALL p_doi_ten_cot('users', 'reset_expires', 'han_dat_lai');

-- Bang `categories` -> `danh_muc`
CALL p_doi_ten_cot('categories', 'CategoryID', 'ma_danh_muc');
CALL p_doi_ten_cot('categories', 'CategoryName', 'ten_danh_muc');
CALL p_doi_ten_cot('categories', 'Description', 'mo_ta');

-- Bang `tours` -> `tours`
CALL p_doi_ten_cot('tours', 'TourID', 'ma_tour');
CALL p_doi_ten_cot('tours', 'TourName', 'ten_tour');
CALL p_doi_ten_cot('tours', 'CategoryID', 'ma_danh_muc');
CALL p_doi_ten_cot('tours', 'Price', 'gia');
CALL p_doi_ten_cot('tours', 'Duration', 'thoi_luong');
CALL p_doi_ten_cot('tours', 'ImageURL', 'anh_dai_dien');
CALL p_doi_ten_cot('tours', 'Description', 'mo_ta');
CALL p_doi_ten_cot('tours', 'DepartureSchedule', 'lich_khoi_hanh_cu');
CALL p_doi_ten_cot('tours', 'DepartureLocation', 'noi_khoi_hanh');
CALL p_doi_ten_cot('tours', 'Destination', 'diem_den');
CALL p_doi_ten_cot('tours', 'Region', 'mien');
CALL p_doi_ten_cot('tours', 'MaxPeople', 'so_cho_toi_da');

-- Bang `tour_images` -> `anh_tour`
CALL p_doi_ten_cot('tour_images', 'ImageID', 'ma_anh_tour');
CALL p_doi_ten_cot('tour_images', 'TourID', 'ma_tour');
CALL p_doi_ten_cot('tour_images', 'ImageURL', 'duong_dan_anh');

-- Bang `bookings` -> `don_dat_tour`
CALL p_doi_ten_cot('bookings', 'BookingID', 'ma_don');
CALL p_doi_ten_cot('bookings', 'UserID', 'ma_nguoi_dung');
CALL p_doi_ten_cot('bookings', 'TourID', 'ma_tour');
CALL p_doi_ten_cot('bookings', 'BookingDate', 'ngay_dat');
CALL p_doi_ten_cot('bookings', 'Quantity', 'so_nguoi');
CALL p_doi_ten_cot('bookings', 'TotalPrice', 'tong_tien');
CALL p_doi_ten_cot('bookings', 'Status', 'trang_thai');
CALL p_doi_ten_cot('bookings', 'PaymentMethod', 'phuong_thuc_thanh_toan');
CALL p_doi_ten_cot('bookings', 'PaymentStatus', 'trang_thai_thanh_toan');
CALL p_doi_ten_cot('bookings', 'DepartureDate', 'ngay_khoi_hanh');
CALL p_doi_ten_cot('bookings', 'CustomerName', 'ten_khach_hang');
CALL p_doi_ten_cot('bookings', 'Phone', 'so_dien_thoai');

-- Bang `payment_methods` -> `phuong_thuc_thanh_toan`
CALL p_doi_ten_cot('payment_methods', 'PaymentMethodID', 'ma_phuong_thuc_thanh_toan');
CALL p_doi_ten_cot('payment_methods', 'Code', 'ma_so');
CALL p_doi_ten_cot('payment_methods', 'MethodName', 'ten_phuong_thuc');
CALL p_doi_ten_cot('payment_methods', 'ProviderName', 'ten_nha_cung_cap');
CALL p_doi_ten_cot('payment_methods', 'IsActive', 'trang_thai');

-- Bang `payment_accounts` -> `tai_khoan_thanh_toan`
CALL p_doi_ten_cot('payment_accounts', 'PaymentAccountID', 'ma_tai_khoan_thanh_toan');
CALL p_doi_ten_cot('payment_accounts', 'PaymentMethodID', 'ma_phuong_thuc_thanh_toan');
CALL p_doi_ten_cot('payment_accounts', 'AccountName', 'ten_chu_tai_khoan');
CALL p_doi_ten_cot('payment_accounts', 'AccountNumber', 'so_tai_khoan');
CALL p_doi_ten_cot('payment_accounts', 'BankName', 'ten_ngan_hang');
CALL p_doi_ten_cot('payment_accounts', 'BankCode', 'ma_ngan_hang');
CALL p_doi_ten_cot('payment_accounts', 'PhoneNumber', 'so_dien_thoai');
CALL p_doi_ten_cot('payment_accounts', 'QRContent', 'noi_dung_qr');
CALL p_doi_ten_cot('payment_accounts', 'IsDefault', 'mac_dinh');
CALL p_doi_ten_cot('payment_accounts', 'IsActive', 'trang_thai');
CALL p_doi_ten_cot('payment_accounts', 'CreatedAt', 'ngay_tao');

-- Bang `payments` -> `thanh_toan`
CALL p_doi_ten_cot('payments', 'PaymentID', 'ma_thanh_toan');
CALL p_doi_ten_cot('payments', 'BookingID', 'ma_don');
CALL p_doi_ten_cot('payments', 'PaymentMethodID', 'ma_phuong_thuc_thanh_toan');
CALL p_doi_ten_cot('payments', 'PaymentAccountID', 'ma_tai_khoan_thanh_toan');
CALL p_doi_ten_cot('payments', 'OrderCode', 'ma_don_hang');
CALL p_doi_ten_cot('payments', 'Amount', 'so_tien');
CALL p_doi_ten_cot('payments', 'TransactionCode', 'ma_giao_dich');
CALL p_doi_ten_cot('payments', 'BankCode', 'ma_ngan_hang');
CALL p_doi_ten_cot('payments', 'TransactionInfo', 'noi_dung_giao_dich');
CALL p_doi_ten_cot('payments', 'ProviderTransactionID', 'ma_giao_dich_doi_tac');
CALL p_doi_ten_cot('payments', 'PaymentStatus', 'trang_thai');
CALL p_doi_ten_cot('payments', 'PaymentUrl', 'duong_dan_thanh_toan');
CALL p_doi_ten_cot('payments', 'QRContent', 'noi_dung_qr');
CALL p_doi_ten_cot('payments', 'PaidAt', 'thoi_gian_thanh_toan');
CALL p_doi_ten_cot('payments', 'ExpiresAt', 'het_han_luc');
CALL p_doi_ten_cot('payments', 'FailureReason', 'ly_do_loi');
CALL p_doi_ten_cot('payments', 'CreatedAt', 'ngay_tao');
CALL p_doi_ten_cot('payments', 'UpdatedAt', 'ngay_cap_nhat');

-- Bang `reviews` -> `danh_gia`
CALL p_bo_check('reviews', 'reviews_chk_1');
CALL p_doi_ten_cot('reviews', 'ReviewID', 'ma_danh_gia');
CALL p_doi_ten_cot('reviews', 'TourID', 'ma_tour');
CALL p_doi_ten_cot('reviews', 'UserID', 'ma_nguoi_dung');
CALL p_doi_ten_cot('reviews', 'Rating', 'so_sao');
CALL p_doi_ten_cot('reviews', 'Comment', 'noi_dung');
CALL p_doi_ten_cot('reviews', 'Status', 'trang_thai');
CALL p_doi_ten_cot('reviews', 'ReviewDate', 'ngay_tao');
CALL p_them_check('reviews', 'chk_danh_gia_so_sao', '`so_sao` BETWEEN 1 AND 5');

-- Bang `flash_sales` -> `tour_gio_chot`
CALL p_doi_ten_cot('flash_sales', 'FlashSaleID', 'ma_gio_chot');
CALL p_doi_ten_cot('flash_sales', 'TourID', 'ma_tour');
CALL p_doi_ten_cot('flash_sales', 'DiscountPrice', 'gia_khuyen_mai');
CALL p_doi_ten_cot('flash_sales', 'SaleStart', 'ngay_bat_dau');
CALL p_doi_ten_cot('flash_sales', 'SaleEnd', 'ngay_ket_thuc');
CALL p_doi_ten_cot('flash_sales', 'Quota', 'so_suat');
CALL p_doi_ten_cot('flash_sales', 'Sold', 'da_ban');
CALL p_doi_ten_cot('flash_sales', 'status', 'trang_thai');

-- Bang `news` -> `tin_tuc`
CALL p_doi_ten_cot('news', 'NewsID', 'ma_tin');
CALL p_doi_ten_cot('news', 'Title', 'tieu_de');
CALL p_doi_ten_cot('news', 'Description', 'mo_ta');
CALL p_doi_ten_cot('news', 'Content', 'noi_dung');
CALL p_doi_ten_cot('news', 'ImageURL', 'anh_dai_dien');
CALL p_doi_ten_cot('news', 'SourceURL', 'duong_dan_nguon');
CALL p_doi_ten_cot('news', 'VideoURL', 'duong_dan_video');
CALL p_doi_ten_cot('news', 'Category', 'chuyen_muc');
CALL p_doi_ten_cot('news', 'PublishDate', 'ngay_dang');
CALL p_doi_ten_cot('news', 'Status', 'trang_thai');

-- Bang `contacts` -> `lien_he`
CALL p_doi_ten_cot('contacts', 'ContactID', 'ma_lien_he');
CALL p_doi_ten_cot('contacts', 'FullName', 'ho_ten');
CALL p_doi_ten_cot('contacts', 'Email', 'email');
CALL p_doi_ten_cot('contacts', 'Phone', 'so_dien_thoai');
CALL p_doi_ten_cot('contacts', 'Message', 'noi_dung');
CALL p_doi_ten_cot('contacts', 'Status', 'trang_thai');
CALL p_doi_ten_cot('contacts', 'CreatedAt', 'ngay_tao');

-- Bang `rate_limits` -> `gioi_han_tan_suat`
CALL p_doi_ten_cot('rate_limits', 'ID', 'ma_gioi_han');
CALL p_doi_ten_cot('rate_limits', 'Action', 'hanh_dong');
CALL p_doi_ten_cot('rate_limits', 'Identifier', 'dinh_danh');
CALL p_doi_ten_cot('rate_limits', 'Ip', 'dia_chi_ip');
CALL p_doi_ten_cot('rate_limits', 'CreatedAt', 'ngay_tao');

-- Bang `hotels` -> `khach_san`
CALL p_doi_ten_cot('hotels', 'HotelID', 'ma_khach_san');
CALL p_doi_ten_cot('hotels', 'HotelCode', 'ma_so');
CALL p_doi_ten_cot('hotels', 'HotelName', 'ten_khach_san');
CALL p_doi_ten_cot('hotels', 'Address', 'dia_chi');
CALL p_doi_ten_cot('hotels', 'City', 'thanh_pho');
CALL p_doi_ten_cot('hotels', 'Region', 'mien');
CALL p_doi_ten_cot('hotels', 'StarRating', 'so_sao');
CALL p_doi_ten_cot('hotels', 'Description', 'mo_ta');
CALL p_doi_ten_cot('hotels', 'ContactPhone', 'so_dien_thoai_lien_he');
CALL p_doi_ten_cot('hotels', 'ContactEmail', 'email_lien_he');
CALL p_doi_ten_cot('hotels', 'ImageURL', 'anh_dai_dien');
CALL p_doi_ten_cot('hotels', 'Status', 'trang_thai');
CALL p_doi_ten_cot('hotels', 'DataSource', 'nguon_du_lieu');
CALL p_doi_ten_cot('hotels', 'CreatedAt', 'ngay_tao');
CALL p_doi_ten_cot('hotels', 'UpdatedAt', 'ngay_cap_nhat');

-- Bang `hotel_rooms` -> `phong_khach_san`
CALL p_doi_ten_cot('hotel_rooms', 'RoomID', 'ma_phong_khach_san');
CALL p_doi_ten_cot('hotel_rooms', 'HotelID', 'ma_khach_san');
CALL p_doi_ten_cot('hotel_rooms', 'RoomTypeCode', 'ma_loai_phong');
CALL p_doi_ten_cot('hotel_rooms', 'RoomTypeName', 'ten_loai_phong');
CALL p_doi_ten_cot('hotel_rooms', 'CapacityAdults', 'suc_chua_nguoi_lon');
CALL p_doi_ten_cot('hotel_rooms', 'CapacityChildren', 'suc_chua_tre_em');
CALL p_doi_ten_cot('hotel_rooms', 'PricePerNight', 'gia_moi_dem');
CALL p_doi_ten_cot('hotel_rooms', 'Amenities', 'tien_nghi');
CALL p_doi_ten_cot('hotel_rooms', 'Description', 'mo_ta');
CALL p_doi_ten_cot('hotel_rooms', 'ImageURL', 'anh_dai_dien');
CALL p_doi_ten_cot('hotel_rooms', 'Status', 'trang_thai');
CALL p_doi_ten_cot('hotel_rooms', 'DataSource', 'nguon_du_lieu');
CALL p_doi_ten_cot('hotel_rooms', 'CreatedAt', 'ngay_tao');

-- Bang `hotel_bookings` -> `don_dat_phong`
CALL p_doi_ten_cot('hotel_bookings', 'BookingID', 'ma_don_dat_phong');
CALL p_doi_ten_cot('hotel_bookings', 'HotelID', 'ma_khach_san');
CALL p_doi_ten_cot('hotel_bookings', 'RoomID', 'ma_phong_khach_san');
CALL p_doi_ten_cot('hotel_bookings', 'UserID', 'ma_nguoi_dung');
CALL p_doi_ten_cot('hotel_bookings', 'CustomerName', 'ten_khach_hang');
CALL p_doi_ten_cot('hotel_bookings', 'CustomerPhone', 'so_dien_thoai');
CALL p_doi_ten_cot('hotel_bookings', 'CustomerEmail', 'email');
CALL p_doi_ten_cot('hotel_bookings', 'CheckInDate', 'ngay_nhan_phong');
CALL p_doi_ten_cot('hotel_bookings', 'CheckOutDate', 'ngay_tra_phong');
CALL p_doi_ten_cot('hotel_bookings', 'TotalNights', 'tong_so_dem');
CALL p_doi_ten_cot('hotel_bookings', 'NumRooms', 'so_phong');
CALL p_doi_ten_cot('hotel_bookings', 'NumGuests', 'so_khach');
CALL p_doi_ten_cot('hotel_bookings', 'TotalPrice', 'tong_tien');
CALL p_doi_ten_cot('hotel_bookings', 'Status', 'trang_thai');
CALL p_doi_ten_cot('hotel_bookings', 'PaymentStatus', 'trang_thai_thanh_toan');
CALL p_doi_ten_cot('hotel_bookings', 'Note', 'ghi_chu');
CALL p_doi_ten_cot('hotel_bookings', 'DataSource', 'nguon_du_lieu');
CALL p_doi_ten_cot('hotel_bookings', 'CreatedAt', 'ngay_tao');

-- Bang `flight_airlines` -> `hang_hang_khong`
CALL p_doi_ten_cot('flight_airlines', 'AirlineCode', 'ma_hang_hang_khong');
CALL p_doi_ten_cot('flight_airlines', 'AirlineName', 'ten_hang');
CALL p_doi_ten_cot('flight_airlines', 'LogoURL', 'duong_dan_logo');
CALL p_doi_ten_cot('flight_airlines', 'Country', 'quoc_gia');
CALL p_doi_ten_cot('flight_airlines', 'Status', 'trang_thai');
CALL p_doi_ten_cot('flight_airlines', 'DataSource', 'nguon_du_lieu');

-- Bang `flight_airports` -> `san_bay`
CALL p_doi_ten_cot('flight_airports', 'AirportCode', 'ma_san_bay');
CALL p_doi_ten_cot('flight_airports', 'AirportName', 'ten_san_bay');
CALL p_doi_ten_cot('flight_airports', 'City', 'thanh_pho');
CALL p_doi_ten_cot('flight_airports', 'Region', 'mien');
CALL p_doi_ten_cot('flight_airports', 'Country', 'quoc_gia');
CALL p_doi_ten_cot('flight_airports', 'Status', 'trang_thai');
CALL p_doi_ten_cot('flight_airports', 'DataSource', 'nguon_du_lieu');

-- Bang `flight_bookings` -> `don_ve_may_bay`
CALL p_doi_ten_cot('flight_bookings', 'FlightBookingID', 'ma_don_ve_may_bay');
CALL p_doi_ten_cot('flight_bookings', 'UserID', 'ma_nguoi_dung');
CALL p_doi_ten_cot('flight_bookings', 'BookingCode', 'ma_dat_cho');
CALL p_doi_ten_cot('flight_bookings', 'DepartureAirport', 'san_bay_di');
CALL p_doi_ten_cot('flight_bookings', 'ArrivalAirport', 'san_bay_den');
CALL p_doi_ten_cot('flight_bookings', 'DepartDate', 'ngay_di');
CALL p_doi_ten_cot('flight_bookings', 'ReturnDate', 'ngay_ve');
CALL p_doi_ten_cot('flight_bookings', 'TripType', 'loai_hanh_trinh');
CALL p_doi_ten_cot('flight_bookings', 'SeatClass', 'hang_ghe');
CALL p_doi_ten_cot('flight_bookings', 'PassengersCount', 'so_hanh_khach');
CALL p_doi_ten_cot('flight_bookings', 'CustomerName', 'ten_khach_hang');
CALL p_doi_ten_cot('flight_bookings', 'CustomerPhone', 'so_dien_thoai');
CALL p_doi_ten_cot('flight_bookings', 'CustomerEmail', 'email');
CALL p_doi_ten_cot('flight_bookings', 'EstimatedPrice', 'gia_du_kien');
CALL p_doi_ten_cot('flight_bookings', 'Status', 'trang_thai');
CALL p_doi_ten_cot('flight_bookings', 'PaymentStatus', 'trang_thai_thanh_toan');
CALL p_doi_ten_cot('flight_bookings', 'Note', 'ghi_chu');
CALL p_doi_ten_cot('flight_bookings', 'DataSource', 'nguon_du_lieu');
CALL p_doi_ten_cot('flight_bookings', 'CreatedAt', 'ngay_tao');

-- (B) DOI TEN BANG
CALL p_doi_ten_bang('admins', 'quan_tri');
CALL p_doi_ten_bang('users', 'nguoi_dung');
CALL p_doi_ten_bang('categories', 'danh_muc');
CALL p_doi_ten_bang('tour_images', 'anh_tour');
CALL p_doi_ten_bang('bookings', 'don_dat_tour');
CALL p_doi_ten_bang('payment_methods', 'phuong_thuc_thanh_toan');
CALL p_doi_ten_bang('payment_accounts', 'tai_khoan_thanh_toan');
CALL p_doi_ten_bang('payments', 'thanh_toan');
CALL p_doi_ten_bang('reviews', 'danh_gia');
CALL p_doi_ten_bang('flash_sales', 'tour_gio_chot');
CALL p_doi_ten_bang('news', 'tin_tuc');
CALL p_doi_ten_bang('contacts', 'lien_he');
CALL p_doi_ten_bang('rate_limits', 'gioi_han_tan_suat');
CALL p_doi_ten_bang('hotels', 'khach_san');
CALL p_doi_ten_bang('hotel_rooms', 'phong_khach_san');
CALL p_doi_ten_bang('hotel_bookings', 'don_dat_phong');
CALL p_doi_ten_bang('flight_airlines', 'hang_hang_khong');
CALL p_doi_ten_bang('flight_airports', 'san_bay');
CALL p_doi_ten_bang('flight_bookings', 'don_ve_may_bay');

DROP PROCEDURE IF EXISTS p_doi_ten_cot;
DROP PROCEDURE IF EXISTS p_doi_ten_bang;
DROP PROCEDURE IF EXISTS p_bo_check;
DROP PROCEDURE IF EXISTS p_them_check;

SELECT 'Doi ten cot/bang sang tieng Viet hoan tat' AS ket_qua;


-- ============================================================
-- GIAI DOAN 2A / MIGRATION 2A - BANG MOI + COT MOI (ten tieng Viet)
-- Chay lai nhieu lan khong loi: CREATE TABLE IF NOT EXISTS, kiem tra information_schema truoc khi ALTER,
-- backfill co dieu kien. KHONG xoa du lieu, giu nguyen cot cu.
-- Chi co 2 loai tai khoan: quan tri (quan_tri) va nguoi dung (nguoi_dung) -> khong co bang vai tro/quyen.
-- ============================================================
USE web_du_lich;

DROP PROCEDURE IF EXISTS p_them_cot;
DROP PROCEDURE IF EXISTS p_them_fk;
DELIMITER $$
CREATE PROCEDURE p_them_cot(IN p_bang VARCHAR(64), IN p_cot VARCHAR(64), IN p_dinh_nghia VARCHAR(500))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND COLUMN_NAME = p_cot) THEN
    SET @sql_them_cot = CONCAT('ALTER TABLE `', p_bang, '` ADD COLUMN `', p_cot, '` ', p_dinh_nghia);
    PREPARE stmt_them_cot FROM @sql_them_cot;
    EXECUTE stmt_them_cot;
    DEALLOCATE PREPARE stmt_them_cot;
  END IF;
END$$
CREATE PROCEDURE p_them_fk(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64), IN p_cot VARCHAR(64), IN p_bang_tc VARCHAR(64), IN p_cot_tc VARCHAR(64), IN p_hanh_dong VARCHAR(30))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND CONSTRAINT_NAME = p_ten AND CONSTRAINT_TYPE = 'FOREIGN KEY') THEN
    SET @sql_them_fk = CONCAT('ALTER TABLE `', p_bang, '` ADD CONSTRAINT `', p_ten, '` FOREIGN KEY (`', p_cot, '`) REFERENCES `', p_bang_tc, '`(`', p_cot_tc, '`) ', p_hanh_dong);
    PREPARE stmt_them_fk FROM @sql_them_fk;
    EXECUTE stmt_them_fk;
    DEALLOCATE PREPARE stmt_them_fk;
  END IF;
END$$
DELIMITER ;

-- 3A. tours: gia tre em / em be, so ngay-dem, phuong tien, gia goc, nhan noi bat, chinh sach
CALL p_them_cot('tours', 'phan_tram_gia_tre_em', 'INT NOT NULL DEFAULT 70 COMMENT ''% gia tre em (2-11 tuoi) so voi nguoi lon''');
CALL p_them_cot('tours', 'phan_tram_gia_em_be', 'INT NOT NULL DEFAULT 0 COMMENT ''% gia em be (duoi 2 tuoi), 0 = mien phi, khong chiem cho''');
CALL p_them_cot('tours', 'so_ngay', 'INT NULL COMMENT ''so ngay cua tour''');
CALL p_them_cot('tours', 'so_dem', 'INT NULL COMMENT ''so dem cua tour''');
CALL p_them_cot('tours', 'phuong_tien', 'ENUM(''xe'',''may_bay'',''tau'',''xe_may_bay'') NOT NULL DEFAULT ''xe''');
CALL p_them_cot('tours', 'gia_goc', 'DECIMAL(12,0) NULL COMMENT ''gia goc truoc khi giam (hien thi)''');
CALL p_them_cot('tours', 'phan_tram_giam', 'TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT ''% giam hien thi''');
CALL p_them_cot('tours', 'noi_bat', 'VARCHAR(100) NULL COMMENT ''nhan noi bat, vd: Tang cap treo''');
CALL p_them_cot('tours', 'chinh_sach_huy', 'TEXT NULL');
CALL p_them_cot('tours', 'dich_vu_bao_gom', 'TEXT NULL');
CALL p_them_cot('tours', 'dich_vu_khong_bao_gom', 'TEXT NULL');

-- Tach so ngay / so dem tu cot thoi_luong dang chu (vd "3 ngay 2 dem"); khong tach duoc thi de NULL
UPDATE tours SET so_ngay = CAST(REGEXP_SUBSTR(thoi_luong, '[0-9]+') AS UNSIGNED)
 WHERE so_ngay IS NULL AND thoi_luong REGEXP '^ *[0-9]+ *(ngày|ngay|N|n)';
UPDATE tours SET so_dem = CAST(REGEXP_SUBSTR(REGEXP_SUBSTR(thoi_luong, '[0-9]+ *..m'), '[0-9]+') AS UNSIGNED)
 WHERE so_dem IS NULL AND thoi_luong REGEXP '[0-9]+ *..m';

-- 3B. diem_khoi_hanh
CREATE TABLE IF NOT EXISTS diem_khoi_hanh (
  ma_diem_khoi_hanh INT NOT NULL AUTO_INCREMENT,
  ten_diem          VARCHAR(100) NOT NULL COMMENT 'Vi du: TP. Ho Chi Minh',
  thanh_pho         VARCHAR(100) NOT NULL,
  trang_thai        TINYINT NOT NULL DEFAULT 1,
  ngay_tao          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_diem_khoi_hanh),
  UNIQUE KEY uk_ten_diem (ten_diem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO diem_khoi_hanh (ten_diem, thanh_pho) VALUES
  ('TP. Hồ Chí Minh', 'Hồ Chí Minh'),
  ('Hà Nội', 'Hà Nội'),
  ('Cần Thơ', 'Cần Thơ');

-- 3C. lich_khoi_hanh: moi ngay di co so cho rieng; da_dat chi thay doi trong transaction co SELECT ... FOR UPDATE
CREATE TABLE IF NOT EXISTS lich_khoi_hanh (
  ma_lich_khoi_hanh INT NOT NULL AUTO_INCREMENT,
  ma_tour           INT NOT NULL,
  ma_diem_khoi_hanh INT NULL,
  ngay_khoi_hanh    DATE NOT NULL,
  gia_nguoi_lon     DECIMAL(12,0) NULL COMMENT 'NULL = lay gia tu bang tours',
  so_cho            INT NOT NULL,
  da_dat            INT NOT NULL DEFAULT 0,
  trang_thai        ENUM('hoat_dong','da_huy','hoan_thanh') NOT NULL DEFAULT 'hoat_dong',
  ngay_tao          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_lich_khoi_hanh),
  UNIQUE KEY uk_tour_ngay_diem (ma_tour, ngay_khoi_hanh, ma_diem_khoi_hanh),
  KEY idx_ngay (ngay_khoi_hanh),
  CONSTRAINT chk_lich_da_dat CHECK (da_dat >= 0 AND da_dat <= so_cho),
  CONSTRAINT fk_lich_tour FOREIGN KEY (ma_tour) REFERENCES tours(ma_tour) ON DELETE CASCADE,
  CONSTRAINT fk_lich_diem FOREIGN KEY (ma_diem_khoi_hanh) REFERENCES diem_khoi_hanh(ma_diem_khoi_hanh)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3H. ma_giam_gia (phieu giam gia)
CREATE TABLE IF NOT EXISTS ma_giam_gia (
  ma_giam_gia   INT NOT NULL AUTO_INCREMENT,
  ma_so         VARCHAR(20) NOT NULL COMMENT 'Chu HOA + so, 4-20 ky tu',
  ten_ma        VARCHAR(100) NOT NULL,
  loai_giam     ENUM('phan_tram','so_tien') NOT NULL,
  gia_tri       DECIMAL(12,0) NOT NULL,
  don_toi_thieu DECIMAL(12,0) NOT NULL DEFAULT 0,
  so_luong      INT NOT NULL,
  da_dung       INT NOT NULL DEFAULT 0,
  ngay_bat_dau  DATETIME NOT NULL,
  ngay_ket_thuc DATETIME NOT NULL,
  trang_thai    TINYINT NOT NULL DEFAULT 1,
  ngay_tao      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_giam_gia),
  UNIQUE KEY uk_ma_so (ma_so)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- user_vouchers: ma giam gia da luu vao tai khoan nguoi dung
CREATE TABLE IF NOT EXISTS phieu_giam_gia_nguoi_dung (
  ma_phieu_giam_gia_nguoi_dung INT NOT NULL AUTO_INCREMENT,
  ma_nguoi_dung INT NOT NULL,
  ma_giam_gia   INT NOT NULL,
  da_su_dung    TINYINT NOT NULL DEFAULT 0,
  ngay_su_dung  DATETIME NULL,
  ngay_tao      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_phieu_giam_gia_nguoi_dung),
  UNIQUE KEY uk_nguoi_ma (ma_nguoi_dung, ma_giam_gia),
  CONSTRAINT fk_phieu_nguoi_dung FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
  CONSTRAINT fk_phieu_ma_giam_gia FOREIGN KEY (ma_giam_gia) REFERENCES ma_giam_gia(ma_giam_gia) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3E. don_dat_tour: lien ket lich khoi hanh, nhom khach, don gia CHOT luc dat, giam gia, giu cho, huy
CALL p_them_cot('don_dat_tour', 'ma_lich_khoi_hanh', 'INT NULL');
CALL p_them_cot('don_dat_tour', 'ma_diem_khoi_hanh', 'INT NULL');
CALL p_them_cot('don_dat_tour', 'so_nguoi_lon', 'INT NOT NULL DEFAULT 1');
CALL p_them_cot('don_dat_tour', 'so_tre_em', 'INT NOT NULL DEFAULT 0');
CALL p_them_cot('don_dat_tour', 'so_em_be', 'INT NOT NULL DEFAULT 0');
CALL p_them_cot('don_dat_tour', 'don_gia_nguoi_lon', 'DECIMAL(12,0) NULL COMMENT ''gia chot luc dat''');
CALL p_them_cot('don_dat_tour', 'don_gia_tre_em', 'DECIMAL(12,0) NULL');
CALL p_them_cot('don_dat_tour', 'don_gia_em_be', 'DECIMAL(12,0) NOT NULL DEFAULT 0');
CALL p_them_cot('don_dat_tour', 'tong_tien_goc', 'DECIMAL(12,0) NULL');
CALL p_them_cot('don_dat_tour', 'muc_giam_gia', 'DECIMAL(12,0) NOT NULL DEFAULT 0');
CALL p_them_cot('don_dat_tour', 'ma_giam_gia', 'INT NULL');
CALL p_them_cot('don_dat_tour', 'tong_thanh_toan', 'DECIMAL(12,0) NULL');
CALL p_them_cot('don_dat_tour', 'han_giu_cho', 'DATETIME NULL COMMENT ''het han thi tu nha cho (chi don thanh toan online)''');
CALL p_them_cot('don_dat_tour', 'da_nha_cho', 'TINYINT NOT NULL DEFAULT 0 COMMENT ''1 = da hoan cho, chong hoan 2 lan''');
CALL p_them_cot('don_dat_tour', 'ly_do_huy', 'VARCHAR(255) NULL');
CALL p_them_cot('don_dat_tour', 'ngay_huy', 'DATETIME NULL');
CALL p_them_fk('don_dat_tour', 'fk_don_lich_khoi_hanh', 'ma_lich_khoi_hanh', 'lich_khoi_hanh', 'ma_lich_khoi_hanh', 'ON DELETE SET NULL');
CALL p_them_fk('don_dat_tour', 'fk_don_diem_khoi_hanh', 'ma_diem_khoi_hanh', 'diem_khoi_hanh', 'ma_diem_khoi_hanh', 'ON DELETE SET NULL');
CALL p_them_fk('don_dat_tour', 'fk_don_ma_giam_gia', 'ma_giam_gia', 'ma_giam_gia', 'ma_giam_gia', 'ON DELETE SET NULL');

-- 3F. tour_gio_chot gan voi lich khoi hanh (NULL = ap dung moi ngay)
CALL p_them_cot('tour_gio_chot', 'ma_lich_khoi_hanh', 'INT NULL COMMENT ''NULL = ap dung moi ngay di''');
CALL p_them_fk('tour_gio_chot', 'fk_gio_chot_lich', 'ma_lich_khoi_hanh', 'lich_khoi_hanh', 'ma_lich_khoi_hanh', 'ON DELETE SET NULL');

-- 3D. BACKFILL lich_khoi_hanh
-- (a) tu ngay co dinh dang chu dd/mm/yyyy (tour chua qua ngay): so cho = so_cho_toi_da
INSERT INTO lich_khoi_hanh (ma_tour, ngay_khoi_hanh, so_cho, da_dat)
SELECT t.ma_tour, STR_TO_DATE(TRIM(t.lich_khoi_hanh_cu), '%d/%m/%Y'), GREATEST(1, COALESCE(NULLIF(t.so_cho_toi_da, 0), 10)), 0
FROM tours t
WHERE t.lich_khoi_hanh_cu REGEXP '^[0-9]{1,2}/[0-9]{1,2}/[0-9]{4}$'
  AND STR_TO_DATE(TRIM(t.lich_khoi_hanh_cu), '%d/%m/%Y') >= CURDATE()
  AND NOT EXISTS (SELECT 1 FROM lich_khoi_hanh l WHERE l.ma_tour = t.ma_tour AND l.ngay_khoi_hanh = STR_TO_DATE(TRIM(t.lich_khoi_hanh_cu), '%d/%m/%Y') AND l.ma_diem_khoi_hanh IS NULL);

-- (b) tu cac don that chua huy (moi cap tour + ngay di)
INSERT INTO lich_khoi_hanh (ma_tour, ngay_khoi_hanh, so_cho, da_dat)
SELECT d.ma_tour, d.ngay_khoi_hanh, GREATEST(1, COALESCE(NULLIF(t.so_cho_toi_da, 0), 10)), 0
FROM don_dat_tour d JOIN tours t ON t.ma_tour = d.ma_tour
WHERE d.trang_thai <> 'Đã hủy' AND d.ngay_khoi_hanh IS NOT NULL AND d.ma_lich_khoi_hanh IS NULL
GROUP BY d.ma_tour, d.ngay_khoi_hanh, t.so_cho_toi_da
HAVING NOT EXISTS (SELECT 1 FROM lich_khoi_hanh l WHERE l.ma_tour = d.ma_tour AND l.ngay_khoi_hanh = d.ngay_khoi_hanh AND l.ma_diem_khoi_hanh IS NULL);

-- (c) gan don vao lich
UPDATE don_dat_tour d
JOIN lich_khoi_hanh l ON l.ma_tour = d.ma_tour AND l.ngay_khoi_hanh = d.ngay_khoi_hanh AND l.ma_diem_khoi_hanh IS NULL
SET d.ma_lich_khoi_hanh = l.ma_lich_khoi_hanh
WHERE d.ma_lich_khoi_hanh IS NULL AND d.trang_thai <> 'Đã hủy';

-- (d) don cu = toan nguoi lon; don gia chot = tong tien / so nguoi (hoac gia tour neu khong chia duoc)
UPDATE don_dat_tour d
JOIN tours t ON t.ma_tour = d.ma_tour
SET d.so_nguoi_lon = COALESCE(NULLIF(d.so_nguoi, 0), 1),
    d.so_tre_em = 0, d.so_em_be = 0,
    d.don_gia_nguoi_lon = ROUND(COALESCE(d.tong_tien / NULLIF(d.so_nguoi, 0), t.gia)),
    d.tong_tien_goc = ROUND(d.tong_tien),
    d.muc_giam_gia = 0,
    d.tong_thanh_toan = ROUND(d.tong_tien)
WHERE d.tong_thanh_toan IS NULL;

-- (e) don da huy tu truoc: khong con giu cho -> danh dau da nha cho de huy_don() khong hoan lan nua
UPDATE don_dat_tour SET da_nha_cho = 1, ngay_huy = COALESCE(ngay_huy, ngay_dat) WHERE trang_thai = 'Đã hủy' AND da_nha_cho = 0;

-- (f) tinh lai da_dat tu don that chua huy; nang so_cho neu don that vuot so cho mac dinh
UPDATE lich_khoi_hanh l
JOIN (SELECT ma_lich_khoi_hanh AS m, SUM(so_nguoi_lon + so_tre_em) AS s
      FROM don_dat_tour
      WHERE ma_lich_khoi_hanh IS NOT NULL AND trang_thai <> 'Đã hủy' AND da_nha_cho = 0
      GROUP BY ma_lich_khoi_hanh) x ON x.m = l.ma_lich_khoi_hanh
SET l.so_cho = GREATEST(l.so_cho, x.s), l.da_dat = x.s;

-- 3G. lich_trinh (lich trinh tung ngay)
CREATE TABLE IF NOT EXISTS lich_trinh (
  ma_lich_trinh INT NOT NULL AUTO_INCREMENT,
  ma_tour       INT NOT NULL,
  ngay_thu      INT NOT NULL COMMENT 'ngay 1, 2, 3...',
  tieu_de       VARCHAR(200) NOT NULL,
  noi_dung      TEXT NULL,
  buoi_sang     TEXT NULL,
  buoi_trua     TEXT NULL,
  buoi_chieu    TEXT NULL,
  buoi_toi      TEXT NULL,
  PRIMARY KEY (ma_lich_trinh),
  KEY idx_tour_ngay (ma_tour, ngay_thu),
  CONSTRAINT fk_lich_trinh_tour FOREIGN KEY (ma_tour) REFERENCES tours(ma_tour) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3I. yeu_thich (wishlist)
CREATE TABLE IF NOT EXISTS yeu_thich (
  ma_yeu_thich  INT NOT NULL AUTO_INCREMENT,
  ma_nguoi_dung INT NOT NULL,
  ma_tour       INT NOT NULL,
  ngay_tao      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_yeu_thich),
  UNIQUE KEY uk_nguoi_tour (ma_nguoi_dung, ma_tour),
  CONSTRAINT fk_yeu_thich_nguoi_dung FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
  CONSTRAINT fk_yeu_thich_tour FOREIGN KEY (ma_tour) REFERENCES tours(ma_tour) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3J. gio_tour (cart_items)
CREATE TABLE IF NOT EXISTS gio_tour (
  ma_gio_tour       INT NOT NULL AUTO_INCREMENT,
  ma_nguoi_dung     INT NOT NULL,
  ma_tour           INT NOT NULL,
  ma_lich_khoi_hanh INT NULL,
  so_nguoi_lon      INT NOT NULL DEFAULT 1,
  so_tre_em         INT NOT NULL DEFAULT 0,
  so_em_be          INT NOT NULL DEFAULT 0,
  ngay_tao          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_gio_tour),
  KEY idx_nguoi_dung (ma_nguoi_dung),
  CONSTRAINT fk_gio_nguoi_dung FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
  CONSTRAINT fk_gio_tour FOREIGN KEY (ma_tour) REFERENCES tours(ma_tour) ON DELETE CASCADE,
  CONSTRAINT fk_gio_lich FOREIGN KEY (ma_lich_khoi_hanh) REFERENCES lich_khoi_hanh(ma_lich_khoi_hanh) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3K. cai_dat (settings). la_bi_mat = 1: luu ma hoa AES-256-GCM (khoa APP_KEY trong .env), giao dien hien dau cham
CREATE TABLE IF NOT EXISTS cai_dat (
  khoa          VARCHAR(100) NOT NULL,
  gia_tri       TEXT NULL,
  la_bi_mat     TINYINT NOT NULL DEFAULT 0,
  mo_ta         VARCHAR(255) NULL,
  ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (khoa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO cai_dat (khoa, gia_tri, mo_ta, la_bi_mat) VALUES
  ('ten_website',        'MIỀNTÂY TRAVEL', 'Tên website', 0),
  ('so_dien_thoai',      NULL,             'Hotline', 0),
  ('email_lien_he',      NULL,             'Email liên hệ', 0),
  ('dia_chi',            NULL,             'Địa chỉ công ty', 0),
  ('tuoi_tre_em_tu',     '2',              'Tuổi bắt đầu tính giá trẻ em (theo ngày khởi hành)', 0),
  ('tuoi_tre_em_den',    '11',             'Tuổi tối đa tính giá trẻ em; từ tuổi kế tiếp là người lớn', 0),
  ('smtp_host',          NULL,             'SMTP Host', 0),
  ('smtp_port',          '587',            'SMTP Port', 0),
  ('smtp_user',          NULL,             'SMTP Username', 0),
  ('smtp_pass',          NULL,             'SMTP Password', 1),
  ('smtp_from',          NULL,             'Email gửi đi', 0),
  ('smtp_ten_gui',       NULL,             'Tên hiển thị gửi', 0),
  ('vnpay_ma_tmn',       NULL,             'VNPay TMN Code', 0),
  ('vnpay_bi_mat',       NULL,             'VNPay Hash Secret', 1);

-- 3L. nhat_ky_quan_tri (chi them, khong sua/xoa)
CREATE TABLE IF NOT EXISTS nhat_ky_quan_tri (
  ma_nhat_ky     INT NOT NULL AUTO_INCREMENT,
  ma_quan_tri    INT NULL,
  hanh_dong      VARCHAR(100) NOT NULL COMMENT 'vd: them_tour, sua_don, xoa_danh_gia',
  loai_doi_tuong VARCHAR(50) NULL COMMENT 'vd: tour, don, nguoi_dung',
  ma_doi_tuong   INT NULL,
  du_lieu_cu     JSON NULL,
  du_lieu_moi    JSON NULL,
  dia_chi_ip     VARCHAR(45) NULL,
  trinh_duyet    TEXT NULL,
  ngay_tao       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_nhat_ky),
  KEY idx_quan_tri (ma_quan_tri),
  KEY idx_ngay_tao (ngay_tao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3M. nhat_ky_email
CREATE TABLE IF NOT EXISTS nhat_ky_email (
  ma_email     INT NOT NULL AUTO_INCREMENT,
  dia_chi_nhan VARCHAR(200) NOT NULL,
  tieu_de      VARCHAR(300) NOT NULL,
  noi_dung     MEDIUMTEXT NULL,
  trang_thai   ENUM('cho_gui','da_gui','that_bai') NOT NULL DEFAULT 'cho_gui',
  so_lan_thu   INT NOT NULL DEFAULT 0,
  lan_thu_cuoi DATETIME NULL,
  loi_cuoi     TEXT NULL,
  ngay_tao     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_email),
  KEY idx_trang_thai (trang_thai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khong de AUTO_INCREMENT cua nguoi_dung thap hon id dang duoc don/danh gia tham chieu (tranh nguoi moi "nhan nham" don cu mo coi)
SET @ma_max_tham_chieu := GREATEST(
  IFNULL((SELECT MAX(ma_nguoi_dung) FROM don_dat_tour), 0), IFNULL((SELECT MAX(ma_nguoi_dung) FROM danh_gia), 0),
  IFNULL((SELECT MAX(ma_nguoi_dung) FROM don_dat_phong), 0), IFNULL((SELECT MAX(ma_nguoi_dung) FROM don_ve_may_bay), 0),
  IFNULL((SELECT MAX(ma_nguoi_dung) FROM nguoi_dung), 0));
SET @sql_ai := CONCAT('ALTER TABLE nguoi_dung AUTO_INCREMENT = ', @ma_max_tham_chieu + 1);
PREPARE stmt_ai FROM @sql_ai;
EXECUTE stmt_ai;
DEALLOCATE PREPARE stmt_ai;

DROP PROCEDURE IF EXISTS p_them_cot;
DROP PROCEDURE IF EXISTS p_them_fk;

SELECT 'Migration 2A hoan tat - tat ca bang/cot moi deu dung ten tieng Viet' AS ket_qua;


-- ============================================================
-- GIAI DOAN 5 / MIGRATION 5.1 - CSDL cho giao dien kieu dulichviet (chi trong nuoc)
-- Ten bang theo quy tac tieng Viet. Anh xa voi spec: tour_departures=lich_khoi_hanh, departure_points=diem_khoi_hanh,
-- vouchers=ma_giam_gia, user_vouchers=phieu_giam_gia_nguoi_dung, wishlists=yeu_thich, cart_items=gio_tour,
-- settings=cai_dat, destinations=diem_den (moi).
-- Chay lai nhieu lan khong loi; KHONG xoa du lieu cu.
-- LUU Y: chay bang  mysql ... < file  (khong pipe qua PowerShell) de giu dung ky tu tieng Viet.
-- ============================================================
USE web_du_lich;

DROP PROCEDURE IF EXISTS p_them_cot;
DROP PROCEDURE IF EXISTS p_them_fk;
DROP PROCEDURE IF EXISTS p_them_index;
DELIMITER $$
CREATE PROCEDURE p_them_cot(IN p_bang VARCHAR(64), IN p_cot VARCHAR(64), IN p_dinh_nghia VARCHAR(500))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND COLUMN_NAME = p_cot) THEN
    SET @sql_x = CONCAT('ALTER TABLE `', p_bang, '` ADD COLUMN `', p_cot, '` ', p_dinh_nghia);
    PREPARE s FROM @sql_x; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$
CREATE PROCEDURE p_them_fk(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64), IN p_cot VARCHAR(64), IN p_bang_tc VARCHAR(64), IN p_cot_tc VARCHAR(64), IN p_hanh_dong VARCHAR(30))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND CONSTRAINT_NAME = p_ten AND CONSTRAINT_TYPE = 'FOREIGN KEY') THEN
    SET @sql_x = CONCAT('ALTER TABLE `', p_bang, '` ADD CONSTRAINT `', p_ten, '` FOREIGN KEY (`', p_cot, '`) REFERENCES `', p_bang_tc, '`(`', p_cot_tc, '`) ', p_hanh_dong);
    PREPARE s FROM @sql_x; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$
CREATE PROCEDURE p_them_index(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64), IN p_cot VARCHAR(200), IN p_unique TINYINT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND INDEX_NAME = p_ten) THEN
    SET @sql_x = CONCAT('ALTER TABLE `', p_bang, '` ADD ', IF(p_unique = 1, 'UNIQUE ', ''), 'INDEX `', p_ten, '` (', p_cot, ')');
    PREPARE s FROM @sql_x; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$
DELIMITER ;

-- 5.1.a diem_den (destinations): sinh tu du lieu tour dang co, admin them/sua sau
CREATE TABLE IF NOT EXISTS diem_den (
  ma_diem_den   INT NOT NULL AUTO_INCREMENT,
  ten_diem_den  VARCHAR(100) NOT NULL,
  mien          ENUM('Bắc','Trung','Nam') NOT NULL,
  anh_dai_dien  VARCHAR(500) NULL,
  mo_ta         VARCHAR(500) NULL,
  noi_bat       TINYINT NOT NULL DEFAULT 1 COMMENT '1 = hien o khoi Kham pha diem den tren trang chu',
  thu_tu        INT NOT NULL DEFAULT 0,
  trang_thai    TINYINT NOT NULL DEFAULT 1,
  ngay_tao      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_diem_den),
  UNIQUE KEY uk_ten_diem_den (ten_diem_den)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO diem_den (ten_diem_den, mien, anh_dai_dien)
SELECT t.diem_den, MAX(t.mien), MAX(t.anh_dai_dien)
FROM tours t
WHERE t.diem_den IS NOT NULL AND TRIM(t.diem_den) <> '' AND t.mien IS NOT NULL
GROUP BY t.diem_den;

-- 5.1.b tours: ma_diem_den, ma_diem_khoi_hanh (so_ngay, so_dem, phuong_tien, gia_goc, phan_tram_giam, noi_bat da co tu 2A)
CALL p_them_cot('tours', 'ma_diem_den', 'INT NULL');
CALL p_them_cot('tours', 'ma_diem_khoi_hanh', 'INT NULL');
CALL p_them_fk('tours', 'fk_tours_diem_den', 'ma_diem_den', 'diem_den', 'ma_diem_den', 'ON DELETE SET NULL');
CALL p_them_fk('tours', 'fk_tours_diem_khoi_hanh', 'ma_diem_khoi_hanh', 'diem_khoi_hanh', 'ma_diem_khoi_hanh', 'ON DELETE SET NULL');

-- Diem khoi hanh lay them tu du lieu thuc te (chuan hoa "TP.HCM" -> "TP. Hồ Chí Minh")
INSERT IGNORE INTO diem_khoi_hanh (ten_diem, thanh_pho)
SELECT DISTINCT TRIM(noi_khoi_hanh), TRIM(noi_khoi_hanh) FROM tours
WHERE noi_khoi_hanh IS NOT NULL AND TRIM(noi_khoi_hanh) <> ''
  AND UPPER(REPLACE(TRIM(noi_khoi_hanh), ' ', '')) NOT IN ('TP.HCM', 'TPHCM', 'HỒCHÍMINH', 'TP.HỒCHÍMINH');

UPDATE tours t
JOIN diem_den d ON d.ten_diem_den = t.diem_den COLLATE utf8mb4_unicode_ci
SET t.ma_diem_den = d.ma_diem_den
WHERE t.ma_diem_den IS NULL;

UPDATE tours t
JOIN diem_khoi_hanh p ON p.ten_diem = CASE
    WHEN UPPER(REPLACE(TRIM(t.noi_khoi_hanh), ' ', '')) IN ('TP.HCM', 'TPHCM', 'HỒCHÍMINH', 'TP.HỒCHÍMINH') THEN 'TP. Hồ Chí Minh'
    ELSE TRIM(t.noi_khoi_hanh) COLLATE utf8mb4_unicode_ci END
SET t.ma_diem_khoi_hanh = p.ma_diem_khoi_hanh
WHERE t.ma_diem_khoi_hanh IS NULL AND t.noi_khoi_hanh IS NOT NULL AND TRIM(t.noi_khoi_hanh) <> '';

-- 5.1.c lich_khoi_hanh: gia tre em theo tung ngay di; do_quan_tri = 1 (lich do admin/ngay co dinh) khac 0 (dong tu sinh khi co don)
CALL p_them_cot('lich_khoi_hanh', 'gia_tre_em', 'DECIMAL(12,0) NULL COMMENT ''NULL = tinh theo phan_tram_gia_tre_em cua tour''');
CALL p_them_cot('lich_khoi_hanh', 'do_quan_tri', 'TINYINT NOT NULL DEFAULT 0 COMMENT ''1 = lich chinh thuc; 0 = dong tu sinh khi khach dat ngay tu do''');
UPDATE lich_khoi_hanh l
JOIN tours t ON t.ma_tour = l.ma_tour
SET l.do_quan_tri = 1
WHERE l.do_quan_tri = 0 AND t.lich_khoi_hanh_cu REGEXP '^[0-9]{1,2}/[0-9]{1,2}/[0-9]{4}$'
  AND l.ngay_khoi_hanh = STR_TO_DATE(TRIM(t.lich_khoi_hanh_cu), '%d/%m/%Y');

-- 5.1.d don_dat_tour: ma tra cuu ngau nhien khong doan duoc (MT-YYMM-XXXXXX), khong dung id tang dan
CALL p_them_cot('don_dat_tour', 'ma_dat_cho', 'VARCHAR(20) NULL COMMENT ''ma tra cuu, vd MT-2610-X7K9Q2''');
UPDATE don_dat_tour
SET ma_dat_cho = CONCAT('MT-', DATE_FORMAT(COALESCE(ngay_dat, NOW()), '%y%m'), '-', UPPER(SUBSTRING(MD5(CONCAT(ma_don, UUID(), RAND())), 1, 6)))
WHERE ma_dat_cho IS NULL;
CALL p_them_index('don_dat_tour', 'uk_don_ma_dat_cho', '`ma_dat_cho`', 1);

-- 5.1.e vi voucher: han dung rieng tung phieu cua nguoi dung (WELCOME: 30 ngay ke tu luc nhan)
CALL p_them_cot('phieu_giam_gia_nguoi_dung', 'han_dung', 'DATETIME NULL');
INSERT IGNORE INTO ma_giam_gia (ma_so, ten_ma, loai_giam, gia_tri, don_toi_thieu, so_luong, da_dung, ngay_bat_dau, ngay_ket_thuc, trang_thai)
VALUES ('WELCOME', 'Quà chào mừng thành viên mới', 'so_tien', 100000, 0, 999999, 0, '2026-01-01 00:00:00', '2036-12-31 23:59:59', 1);

-- 5.1.f nhom tour (danh muc nhanh) + lien ket
CREATE TABLE IF NOT EXISTS nhom_tour (
  ma_nhom_tour INT NOT NULL AUTO_INCREMENT,
  ma_ngan      VARCHAR(40) NOT NULL COMMENT 'slug dung tren URL, vd bao-hieu',
  ten_nhom     VARCHAR(100) NOT NULL,
  bieu_tuong   VARCHAR(60) NOT NULL DEFAULT 'bi-tag' COMMENT 'ten icon Bootstrap Icons',
  thu_tu       INT NOT NULL DEFAULT 0,
  trang_thai   TINYINT NOT NULL DEFAULT 1,
  ngay_tao     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_nhom_tour),
  UNIQUE KEY uk_ma_ngan (ma_ngan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tour_nhom (
  ma_tour      INT NOT NULL,
  ma_nhom_tour INT NOT NULL,
  PRIMARY KEY (ma_tour, ma_nhom_tour),
  CONSTRAINT fk_tour_nhom_tour FOREIGN KEY (ma_tour) REFERENCES tours(ma_tour) ON DELETE CASCADE,
  CONSTRAINT fk_tour_nhom_nhom FOREIGN KEY (ma_nhom_tour) REFERENCES nhom_tour(ma_nhom_tour) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO nhom_tour (ma_ngan, ten_nhom, bieu_tuong, thu_tu) VALUES
  ('gia-tot',    'Tour giá tốt', 'bi-piggy-bank', 1),
  ('bao-hieu',   'Báo hiếu',     'bi-heart-pulse', 2),
  ('hanh-huong', 'Hành hương',   'bi-flower1', 3),
  ('theo-mua',   'Theo mùa',     'bi-sun', 4),
  ('tour-tet',   'Tour Tết',     'bi-gift', 5);

-- Tour thuoc danh muc "Hanh Huong" tu dong vao nhom hanh-huong
INSERT IGNORE INTO tour_nhom (ma_tour, ma_nhom_tour)
SELECT t.ma_tour, n.ma_nhom_tour FROM tours t JOIN danh_muc d ON d.ma_danh_muc = t.ma_danh_muc JOIN nhom_tour n ON n.ma_ngan = 'hanh-huong'
WHERE d.ten_danh_muc LIKE '%Hành Hương%' OR d.ten_danh_muc LIKE '%Hành hương%';

-- 5.1.g banner (Deal hot, quan ly tu admin)
CREATE TABLE IF NOT EXISTS banner (
  ma_banner     INT NOT NULL AUTO_INCREMENT,
  tieu_de       VARCHAR(150) NOT NULL,
  phu_de        VARCHAR(255) NULL,
  anh           VARCHAR(500) NOT NULL,
  duong_dan     VARCHAR(500) NULL,
  nhan_nut      VARCHAR(60) NULL,
  thu_tu        INT NOT NULL DEFAULT 0,
  ngay_bat_dau  DATETIME NULL,
  ngay_ket_thuc DATETIME NULL,
  trang_thai    TINYINT NOT NULL DEFAULT 1,
  ngay_tao      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_banner),
  KEY idx_banner_hien_thi (trang_thai, thu_tu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Banner mau dung anh co san cua tour (admin sua/xoa/them tai trang Banner Deal hot)
INSERT INTO banner (tieu_de, phu_de, anh, duong_dan, nhan_nut, thu_tu)
SELECT 'Tour giờ chót – giá ưu đãi có hạn', 'Đặt sớm để giữ chỗ với mức giá tốt nhất trong tuần', t.anh_dai_dien, 'index.php#flash-sale-section', 'Xem ưu đãi', 1
FROM tours t WHERE t.anh_dai_dien IS NOT NULL AND t.anh_dai_dien <> '' AND NOT EXISTS (SELECT 1 FROM banner) ORDER BY t.ma_tour DESC LIMIT 1;
INSERT INTO banner (tieu_de, phu_de, anh, duong_dan, nhan_nut, thu_tu)
SELECT 'Khám phá Miền Tây sông nước', 'Chợ nổi, vườn trái cây, ẩm thực đậm vị phương Nam', t.anh_dai_dien, 'list_tours.php?mien=Nam', 'Xem tour Miền Nam', 2
FROM tours t WHERE t.mien = 'Nam' AND t.anh_dai_dien IS NOT NULL AND t.anh_dai_dien <> '' AND (SELECT COUNT(*) FROM banner) = 1 ORDER BY t.ma_tour ASC LIMIT 1;

-- 5.1.h cai_dat: hotline theo bo phan (web chi co tour trong nuoc)
INSERT IGNORE INTO cai_dat (khoa, gia_tri, mo_ta, la_bi_mat) VALUES
  ('hotline_trong_nuoc', '0382 123 805', 'Hotline tư vấn tour trong nước', 0),
  ('hotline_khach_doan', NULL,           'Hotline khách đoàn / công ty (để trống = ẩn)', 0),
  ('zalo_so',            NULL,           'Số Zalo (để trống = dùng hotline tour trong nước)', 0);
UPDATE cai_dat SET gia_tri = '0382 123 805' WHERE khoa = 'so_dien_thoai' AND (gia_tri IS NULL OR gia_tri = '');

-- 5.1.i INDEX cho cac cot loc
CALL p_them_index('tours', 'idx_tours_diem_den', '`ma_diem_den`', 0);
CALL p_them_index('tours', 'idx_tours_diem_khoi_hanh', '`ma_diem_khoi_hanh`', 0);
CALL p_them_index('tours', 'idx_tours_danh_muc_gia', '`ma_danh_muc`, `gia`', 0);
CALL p_them_index('lich_khoi_hanh', 'idx_lich_tour_ngay', '`ma_tour`, `ngay_khoi_hanh`, `trang_thai`', 0);
CALL p_them_index('lich_khoi_hanh', 'idx_lich_ngay_trang_thai', '`ngay_khoi_hanh`, `trang_thai`', 0);
CALL p_them_index('don_dat_tour', 'idx_don_tour_trang_thai', '`ma_tour`, `trang_thai`', 0);

-- yeu_thich / gio_tour da co tu migration 2A; bo sung cot ngay di cho gio (neu thieu)
CALL p_them_cot('gio_tour', 'ngay_khoi_hanh', 'DATE NULL');
CALL p_them_index('gio_tour', 'uk_gio_nguoi_tour_ngay', '`ma_nguoi_dung`, `ma_tour`, `ngay_khoi_hanh`', 1);

DROP PROCEDURE IF EXISTS p_them_cot;
DROP PROCEDURE IF EXISTS p_them_fk;
DROP PROCEDURE IF EXISTS p_them_index;
SELECT 'Migration 5.1 hoan tat' AS ket_qua;

-- ===== GIAI DOAN 5 / MIGRATION 5.2: gioi_tinh, ngay_sinh cho nguoi_dung (chay lai an toan) =====
SET @c1 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='nguoi_dung' AND COLUMN_NAME='gioi_tinh');
SET @s1 := IF(@c1=0, "ALTER TABLE nguoi_dung ADD COLUMN gioi_tinh ENUM('nam','nu','khac') NULL", 'SELECT 1');
PREPARE p1 FROM @s1; EXECUTE p1; DEALLOCATE PREPARE p1;
SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='nguoi_dung' AND COLUMN_NAME='ngay_sinh');
SET @s2 := IF(@c2=0, "ALTER TABLE nguoi_dung ADD COLUMN ngay_sinh DATE NULL", 'SELECT 1');
PREPARE p2 FROM @s2; EXECUTE p2; DEALLOCATE PREPARE p2;
-- ===== GIAI DOAN 5 / MIGRATION 5.6: giam_voucher cho don_dat_tour, nguong "Tour gia tot" (chay lai an toan) =====
SET @c1 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='don_dat_tour' AND COLUMN_NAME='giam_voucher');
SET @s1 := IF(@c1=0, "ALTER TABLE don_dat_tour ADD COLUMN giam_voucher INT NOT NULL DEFAULT 0 COMMENT 'Tien giam do voucher (da nam trong muc_giam_gia)'", 'SELECT 1');
PREPARE p1 FROM @s1; EXECUTE p1; DEALLOCATE PREPARE p1;
INSERT IGNORE INTO cai_dat (khoa, gia_tri) VALUES ('gia_tot_toi_da', '2000000');
-- ===== VE MAY BAY / MIGRATION: chang_bay_noi_bat - chang bay noi bat, gia tham khao do nhan vien nhap (chay lai an toan) =====
-- Website chua ket noi he thong hang bay: bang nay KHONG chua gia thoi gian thuc. Admin tu nhap gia tham khao o trang admin_flight_requests.php (tab Chang bay noi bat).
-- Khong co du lieu mac dinh: chua nhap chang nao thi muc "Chang bay noi bat" o trang Ve may bay se an.
CREATE TABLE IF NOT EXISTS chang_bay_noi_bat (
  ma_chang_bay  INT NOT NULL AUTO_INCREMENT,
  san_bay_di    CHAR(3) NOT NULL,
  san_bay_den   CHAR(3) NOT NULL,
  ngay_di       DATE NOT NULL COMMENT 'Ngay khoi hanh cua muc gia tham khao',
  gia_tu        DECIMAL(18,2) NOT NULL COMMENT 'Gia tham khao tu (VND moi khach), do nhan vien nhap',
  nhan          VARCHAR(60) NULL COMMENT 'Nhan ngan tren the, vd: Giam ngay 200K',
  anh           VARCHAR(500) NULL COMMENT 'Anh the (de trong thi dung anh diem den cung ten thanh pho, neu co)',
  thu_tu        INT NOT NULL DEFAULT 0,
  trang_thai    ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  ngay_tao      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_chang_bay),
  KEY idx_chang_bay_hien_thi (trang_thai, thu_tu, ngay_di),
  CONSTRAINT fk_chang_bay_di  FOREIGN KEY (san_bay_di)  REFERENCES san_bay (ma_san_bay),
  CONSTRAINT fk_chang_bay_den FOREIGN KEY (san_bay_den) REFERENCES san_bay (ma_san_bay)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- ===== DAT TOUR 4 BUOC / MIGRATION: thong tin lien he bo sung cho don_dat_tour (chay lai an toan) =====
-- Form dat tour buoc 2 co them Email, Dia chi, Ghi chu. Ca ba cot deu NULL nen khong anh huong don cu.
SET @c1 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='don_dat_tour' AND COLUMN_NAME='email_lien_he');
SET @s1 := IF(@c1=0, "ALTER TABLE don_dat_tour ADD COLUMN email_lien_he VARCHAR(100) NULL COMMENT 'Email lien he cua nguoi dat'", 'SELECT 1');
PREPARE p1 FROM @s1; EXECUTE p1; DEALLOCATE PREPARE p1;
SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='don_dat_tour' AND COLUMN_NAME='dia_chi_lien_he');
SET @s2 := IF(@c2=0, "ALTER TABLE don_dat_tour ADD COLUMN dia_chi_lien_he VARCHAR(255) NULL COMMENT 'Dia chi lien he (khong bat buoc)'", 'SELECT 1');
PREPARE p2 FROM @s2; EXECUTE p2; DEALLOCATE PREPARE p2;
SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='don_dat_tour' AND COLUMN_NAME='ghi_chu_khach');
SET @s3 := IF(@c3=0, "ALTER TABLE don_dat_tour ADD COLUMN ghi_chu_khach VARCHAR(500) NULL COMMENT 'Ghi chu cua khach khi dat tour'", 'SELECT 1');
PREPARE p3 FROM @s3; EXECUTE p3; DEALLOCATE PREPARE p3;


-- ===== KHACH SAN + VE MAY BAY THANH TOAN NHU TOUR / MIGRATION (chay lai an toan) =====
-- Don phong va don ve dung chung bang thanh_toan voi don tour: thanh_toan co them 2 cot lien ket, ma_don duoc phep NULL
-- (moi giao dich chi gan voi DUNG MOT loai don; ma nguon kiem tra o ung dung). Cac cot moi deu NULL/co mac dinh nen don cu khong doi.
USE web_du_lich;

DROP PROCEDURE IF EXISTS p_them_cot;
DROP PROCEDURE IF EXISTS p_them_fk;
DROP PROCEDURE IF EXISTS p_them_index;
DELIMITER $$
CREATE PROCEDURE p_them_cot(IN p_bang VARCHAR(64), IN p_cot VARCHAR(64), IN p_dinh_nghia VARCHAR(500))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND COLUMN_NAME = p_cot) THEN
    SET @sql_x = CONCAT('ALTER TABLE `', p_bang, '` ADD COLUMN `', p_cot, '` ', p_dinh_nghia);
    PREPARE s FROM @sql_x; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$
CREATE PROCEDURE p_them_fk(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64), IN p_cot VARCHAR(64), IN p_bang_tc VARCHAR(64), IN p_cot_tc VARCHAR(64), IN p_hanh_dong VARCHAR(80))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND CONSTRAINT_NAME = p_ten AND CONSTRAINT_TYPE = 'FOREIGN KEY') THEN
    SET @sql_x = CONCAT('ALTER TABLE `', p_bang, '` ADD CONSTRAINT `', p_ten, '` FOREIGN KEY (`', p_cot, '`) REFERENCES `', p_bang_tc, '`(`', p_cot_tc, '`) ', p_hanh_dong);
    PREPARE s FROM @sql_x; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$
CREATE PROCEDURE p_them_index(IN p_bang VARCHAR(64), IN p_ten VARCHAR(64), IN p_cot VARCHAR(200), IN p_unique TINYINT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_bang AND INDEX_NAME = p_ten) THEN
    SET @sql_x = CONCAT('ALTER TABLE `', p_bang, '` ADD ', IF(p_unique = 1, 'UNIQUE ', ''), 'INDEX `', p_ten, '` (', p_cot, ')');
    PREPARE s FROM @sql_x; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$
DELIMITER ;

-- Bang giao dich dung chung
ALTER TABLE thanh_toan MODIFY ma_don INT NULL;
CALL p_them_cot('thanh_toan', 'ma_don_dat_phong', 'INT NULL AFTER ma_don');
CALL p_them_cot('thanh_toan', 'ma_don_ve_may_bay', 'INT NULL AFTER ma_don_dat_phong');
CALL p_them_index('thanh_toan', 'IDX_payments_hotel_booking', '`ma_don_dat_phong`', 0);
CALL p_them_index('thanh_toan', 'IDX_payments_flight_booking', '`ma_don_ve_may_bay`', 0);
CALL p_them_fk('thanh_toan', 'fk_payments_hotel_booking', 'ma_don_dat_phong', 'don_dat_phong', 'ma_don_dat_phong', 'ON DELETE RESTRICT ON UPDATE CASCADE');
CALL p_them_fk('thanh_toan', 'fk_payments_flight_booking', 'ma_don_ve_may_bay', 'don_ve_may_bay', 'ma_don_ve_may_bay', 'ON DELETE RESTRICT ON UPDATE CASCADE');

-- Don dat phong: phuong thuc thanh toan, giu cho, huy
CALL p_them_cot('don_dat_phong', 'phuong_thuc_thanh_toan', "VARCHAR(50) NOT NULL DEFAULT 'Tiền mặt'");
CALL p_them_cot('don_dat_phong', 'han_giu_cho', 'DATETIME NULL');
CALL p_them_cot('don_dat_phong', 'da_nha_cho', 'TINYINT NOT NULL DEFAULT 0');
CALL p_them_cot('don_dat_phong', 'ly_do_huy', 'VARCHAR(255) NULL');
CALL p_them_cot('don_dat_phong', 'ngay_huy', 'DATETIME NULL');
-- So phong moi loai: NULL = khong gioi han (hanh vi cu); admin nhap so thi he thong chan dat vuot
CALL p_them_cot('phong_khach_san', 'so_luong_phong', "INT NULL COMMENT 'So phong cung loai; NULL = khong gioi han'");

-- Don ve may bay: so tien, phuong thuc thanh toan, giu cho, huy
CALL p_them_cot('don_ve_may_bay', 'tong_tien', "DECIMAL(18,2) NULL COMMENT 'Tong tien phai thanh toan (tinh tu bang gia_ve_may_bay)'");
CALL p_them_cot('don_ve_may_bay', 'phuong_thuc_thanh_toan', "VARCHAR(50) NOT NULL DEFAULT 'Tiền mặt'");
CALL p_them_cot('don_ve_may_bay', 'han_giu_cho', 'DATETIME NULL');
CALL p_them_cot('don_ve_may_bay', 'da_nha_cho', 'TINYINT NOT NULL DEFAULT 0');
CALL p_them_cot('don_ve_may_bay', 'ly_do_huy', 'VARCHAR(255) NULL');
CALL p_them_cot('don_ve_may_bay', 'ngay_huy', 'DATETIME NULL');
CALL p_them_cot('don_ve_may_bay', 'so_nguoi_lon', 'INT NOT NULL DEFAULT 1');
CALL p_them_cot('don_ve_may_bay', 'so_tre_em', 'INT NOT NULL DEFAULT 0');
CALL p_them_cot('don_ve_may_bay', 'so_em_be', 'INT NOT NULL DEFAULT 0');

-- Bang gia ve may bay do nhan vien nhap (theo chang + hang ghe, ap dung cho moi ngay bay)
CREATE TABLE IF NOT EXISTS gia_ve_may_bay (
  ma_gia INT NOT NULL AUTO_INCREMENT,
  san_bay_di CHAR(3) NOT NULL,
  san_bay_den CHAR(3) NOT NULL,
  hang_ghe ENUM('ECONOMY','PREMIUM_ECONOMY','BUSINESS') NOT NULL DEFAULT 'ECONOMY',
  gia_nguoi_lon DECIMAL(12,0) NOT NULL COMMENT 'Gia 1 nguoi lon, 1 chieu (VND)',
  phan_tram_tre_em TINYINT UNSIGNED NOT NULL DEFAULT 75 COMMENT 'Gia tre em 2-11 tuoi = % gia nguoi lon',
  phan_tram_em_be TINYINT UNSIGNED NOT NULL DEFAULT 10 COMMENT 'Gia em be duoi 2 tuoi = % gia nguoi lon',
  trang_thai ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_gia),
  UNIQUE KEY uk_gia_ve_chang_hang (san_bay_di, san_bay_den, hang_ghe),
  CONSTRAINT fk_gia_ve_di FOREIGN KEY (san_bay_di) REFERENCES san_bay (ma_san_bay),
  CONSTRAINT fk_gia_ve_den FOREIGN KEY (san_bay_den) REFERENCES san_bay (ma_san_bay)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP PROCEDURE IF EXISTS p_them_cot;
DROP PROCEDURE IF EXISTS p_them_fk;
DROP PROCEDURE IF EXISTS p_them_index;


-- ===== VE MAY BAY THANH TOAN / MIGRATION 2: them trang thai "Cho xac nhan" cho don ve da co gia (chay lai an toan) =====
-- Don ve co gia (tinh tu gia_ve_may_bay) vao trang thai 'Chờ xác nhận' giong don tour; yeu cau chua co gia van la 'Chờ báo giá'.
-- Gia tri moi duoc them o cuoi danh sach nen khong doi du lieu cu.
ALTER TABLE don_ve_may_bay MODIFY trang_thai ENUM('Chờ báo giá','Đã xác nhận','Đã xuất vé','Đã hủy','Chờ xác nhận') DEFAULT 'Chờ báo giá';
-- ===== GIO CHOT: ghi nho suat gio chot moi don dang chiem de hoan lai khi huy don (chay lai an toan) =====
-- Truoc day huy don khong tra lai tour_gio_chot.da_ban vi don khong luu ma suat gio chot.
CREATE TABLE IF NOT EXISTS don_tour_gio_chot (
  ma_don INT NOT NULL,
  ma_gio_chot INT NOT NULL,
  so_suat INT NOT NULL COMMENT 'So suat gio chot don nay dang chiem (nguoi lon + tre em)',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_don, ma_gio_chot),
  KEY idx_dtgc_gio_chot (ma_gio_chot),
  CONSTRAINT fk_dtgc_don FOREIGN KEY (ma_don) REFERENCES don_dat_tour (ma_don) ON DELETE CASCADE,
  CONSTRAINT fk_dtgc_gio_chot FOREIGN KEY (ma_gio_chot) REFERENCES tour_gio_chot (ma_gio_chot) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- ===== LOGO HANG BAY: dung file noi bo trong assets/img/airlines (link Wikimedia cu bi sai ten file) (chay lai an toan) =====
UPDATE hang_hang_khong SET duong_dan_logo = 'assets/img/airlines/qh.png' WHERE ma_hang_hang_khong = 'QH';
UPDATE hang_hang_khong SET duong_dan_logo = 'assets/img/airlines/vj.png' WHERE ma_hang_hang_khong = 'VJ';
UPDATE hang_hang_khong SET duong_dan_logo = 'assets/img/airlines/vn.png' WHERE ma_hang_hang_khong = 'VN';
UPDATE hang_hang_khong SET duong_dan_logo = 'assets/img/airlines/vu.png' WHERE ma_hang_hang_khong = 'VU';
-- ===== CHUYEN KHOAN: ghi nhan khach bam "Toi da chuyen khoan" de don hien "Cho xac nhan chuyen khoan" (chay lai an toan) =====
-- Chi la loi bao cua khach; trang thai Da thanh toan van chi do quan tri / cong thanh toan ghi.
SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanh_toan' AND COLUMN_NAME = 'khach_bao_chuyen_luc');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE thanh_toan ADD COLUMN khach_bao_chuyen_luc DATETIME NULL COMMENT ''Luc khach bam Toi da chuyen khoan'' AFTER thoi_gian_thanh_toan', 'SELECT 1');
PREPARE s_khach_bao FROM @lenh;
EXECUTE s_khach_bao;
DEALLOCATE PREPARE s_khach_bao;
-- ===== DON TAM: don thanh toan online (VNPay / chuyen khoan) chua tra tien thi khong luu nhu don that (chay lai an toan) =====
-- Trang thai 'Cho thanh toan' chi giu cho; thanh toan xong moi thanh 'Cho xac nhan'. Khach bo ngang / het han giu cho thi don tam bi xoa han.
ALTER TABLE don_dat_tour MODIFY trang_thai ENUM('Chờ xác nhận','Đã duyệt','Đã hủy','Chờ thanh toán') DEFAULT 'Chờ xác nhận';
ALTER TABLE don_dat_phong MODIFY trang_thai ENUM('Chờ xác nhận','Đã xác nhận','Đã hủy','Hoàn thành','Chờ thanh toán') DEFAULT 'Chờ xác nhận';
ALTER TABLE don_ve_may_bay MODIFY trang_thai ENUM('Chờ báo giá','Đã xác nhận','Đã xuất vé','Đã hủy','Chờ xác nhận','Chờ thanh toán') DEFAULT 'Chờ báo giá';
-- ===== TRANG THAI THANH TOAN CHUYEN KHOAN: Cho thanh toan -> Cho xac nhan thanh toan -> Da thanh toan / Thanh toan khong hop le (chay lai an toan) =====
-- Khach bam "Toi da chuyen khoan" -> don o 'Cho xac nhan thanh toan'; nhan vien doi chieu tien ve -> 'Da thanh toan' hoac tu choi -> 'Thanh toan khong hop le'.
ALTER TABLE don_dat_tour MODIFY trang_thai_thanh_toan ENUM('Chưa thanh toán','Chờ xác nhận thanh toán','Đã thanh toán','Thanh toán không hợp lệ','Hoàn tiền') NULL DEFAULT 'Chưa thanh toán';
ALTER TABLE don_dat_phong MODIFY trang_thai_thanh_toan ENUM('Chưa thanh toán','Chờ xác nhận thanh toán','Đã thanh toán','Thanh toán không hợp lệ','Hoàn tiền') NULL DEFAULT 'Chưa thanh toán';
ALTER TABLE don_ve_may_bay MODIFY trang_thai_thanh_toan ENUM('Chưa thanh toán','Chờ xác nhận thanh toán','Đã thanh toán','Thanh toán không hợp lệ','Hoàn tiền') NULL DEFAULT 'Chưa thanh toán';
-- Ghi nhan thoi gian va nhan vien xu ly (xac nhan da nhan tien hoac tu choi) tren giao dich
SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thanh_toan' AND COLUMN_NAME = 'xu_ly_luc');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE thanh_toan ADD COLUMN xu_ly_luc DATETIME NULL COMMENT ''Luc nhan vien xac nhan hoac tu choi'' AFTER khach_bao_chuyen_luc, ADD COLUMN ma_quan_tri_xu_ly INT NULL COMMENT ''Nhan vien quan tri xu ly'' AFTER xu_ly_luc', 'SELECT 1');
PREPARE s_xu_ly FROM @lenh;
EXECUTE s_xu_ly;
DEALLOCATE PREPARE s_xu_ly;
-- ===== VOUCHER CONG KHAI: admin tung voucher -> khach thay thong bao de luu ma vao vi (chay lai an toan) =====
SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ma_giam_gia' AND COLUMN_NAME = 'cong_khai');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE ma_giam_gia ADD COLUMN cong_khai TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = hien thong bao moi khach luu ma vao vi'' AFTER trang_thai', 'SELECT 1');
PREPARE s_cong_khai FROM @lenh;
EXECUTE s_cong_khai;
DEALLOCATE PREPARE s_cong_khai;
-- ===== KHACH HUY TOUR DA THANH TOAN -> QUAN TRI DUYET HUY -> CHUYEN TIEN HOAN -> EMAIL THONG BAO (chay lai an toan) =====
-- Moi yeu cau la mot dong. trang_thai: cho_duyet (khach vua gui) -> cho_hoan_tien (da duyet huy, cho chuyen tien) -> da_hoan_tien;
-- huy_khong_hoan = da huy nhung theo chinh sach khong hoan; tu_choi = quan tri tu choi, don giu nguyen.
CREATE TABLE IF NOT EXISTS yeu_cau_huy_hoan_tien (
  ma_yeu_cau            INT NOT NULL AUTO_INCREMENT,
  loai                  ENUM('tour','phong','ve') NOT NULL DEFAULT 'tour' COMMENT 'loai don; ma_don la khoa cua bang don tuong ung',
  ma_don                INT NOT NULL,
  ma_nguoi_dung         INT NULL,
  nguon                 ENUM('khach','quan_tri') NOT NULL DEFAULT 'khach' COMMENT 'ai khoi tao yeu cau',
  ly_do                 VARCHAR(500) NULL COMMENT 'ly do khach / quan tri neu',
  ngay_khoi_hanh        DATE NULL,
  so_tien_da_thanh_toan DECIMAL(12,0) NOT NULL DEFAULT 0,
  phan_tram_chinh_sach  TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '% hoan theo chinh sach luc tao yeu cau',
  so_tien_du_kien       DECIMAL(12,0) NOT NULL DEFAULT 0,
  trang_thai            ENUM('cho_duyet','cho_hoan_tien','da_hoan_tien','huy_khong_hoan','tu_choi') NOT NULL DEFAULT 'cho_duyet',
  so_tien_hoan          DECIMAL(12,0) NULL COMMENT 'so tien quan tri quyet dinh hoan',
  ghi_chu_quan_tri      VARCHAR(500) NULL,
  phuong_thuc_hoan      VARCHAR(50) NULL,
  ma_giao_dich_hoan     VARCHAR(100) NULL,
  ten_chu_tk_hoan       VARCHAR(100) NULL COMMENT 'ten chu tai khoan nhan hoan tien',
  so_tk_hoan            VARCHAR(50) NULL COMMENT 'so tai khoan nhan hoan tien',
  ten_ngan_hang_hoan    VARCHAR(100) NULL COMMENT 'ngan hang nhan hoan tien',
  ma_quan_tri_duyet     INT NULL,
  duyet_luc             DATETIME NULL,
  ma_quan_tri_hoan      INT NULL,
  hoan_luc              DATETIME NULL,
  ngay_tao              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_yeu_cau),
  KEY idx_yc_don (ma_don),
  KEY idx_yc_nguoi_dung (ma_nguoi_dung),
  KEY idx_yc_trang_thai (trang_thai),
  KEY idx_yc_loai_don (loai, ma_don)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Mo rong cho khach san / ve may bay: them cot loai, bo khoa ngoai cung voi don tour (ma_don nay co the la khoa cua don_dat_phong / don_ve_may_bay). Chay lai an toan.
SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yeu_cau_huy_hoan_tien' AND COLUMN_NAME = 'loai');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE yeu_cau_huy_hoan_tien ADD COLUMN loai ENUM(''tour'',''phong'',''ve'') NOT NULL DEFAULT ''tour'' COMMENT ''loai don; ma_don la khoa cua bang don tuong ung'' AFTER ma_yeu_cau', 'SELECT 1');
PREPARE s_yc_loai FROM @lenh;
EXECUTE s_yc_loai;
DEALLOCATE PREPARE s_yc_loai;
SET @fk_co := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yeu_cau_huy_hoan_tien' AND CONSTRAINT_NAME = 'fk_yc_don' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @lenh := IF(@fk_co > 0, 'ALTER TABLE yeu_cau_huy_hoan_tien DROP FOREIGN KEY fk_yc_don', 'SELECT 1');
PREPARE s_yc_fk FROM @lenh;
EXECUTE s_yc_fk;
DEALLOCATE PREPARE s_yc_fk;
SET @ix_co := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yeu_cau_huy_hoan_tien' AND INDEX_NAME = 'idx_yc_loai_don');
SET @lenh := IF(@ix_co = 0, 'ALTER TABLE yeu_cau_huy_hoan_tien ADD INDEX idx_yc_loai_don (loai, ma_don)', 'SELECT 1');
PREPARE s_yc_ix FROM @lenh;
EXECUTE s_yc_ix;
DEALLOCATE PREPARE s_yc_ix;
-- ===== TAI KHOAN NGAN HANG NHAN HOAN TIEN: khach thanh toan khong qua VNPay nhap de quan tri chuyen khoan (chay lai an toan) =====
-- Don VNPay hoan ve phuong thuc ban dau nen ba cot nay de NULL. Don cu cung NULL (tuong thich nguoc).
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
-- ===== NOI TOUR -> DIEM DEN -> SAN BAY GAN NHAT & 5 KHACH SAN MAU (chay lai an toan) =====
SET @cot_co := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diem_den' AND COLUMN_NAME = 'ma_san_bay_gan_nhat');
SET @lenh := IF(@cot_co = 0, 'ALTER TABLE diem_den ADD COLUMN ma_san_bay_gan_nhat CHAR(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL', 'SELECT 1');
PREPARE s_dd_sb_cot FROM @lenh;
EXECUTE s_dd_sb_cot;
DEALLOCATE PREPARE s_dd_sb_cot;

SET @ix_co := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diem_den' AND INDEX_NAME = 'idx_diem_den_san_bay');
SET @lenh := IF(@ix_co = 0, 'ALTER TABLE diem_den ADD KEY idx_diem_den_san_bay (ma_san_bay_gan_nhat)', 'SELECT 1');
PREPARE s_dd_sb_ix FROM @lenh;
EXECUTE s_dd_sb_ix;
DEALLOCATE PREPARE s_dd_sb_ix;

SET @fk_co := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diem_den' AND CONSTRAINT_NAME = 'fk_diem_den_san_bay' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @lenh := IF(@fk_co = 0, 'ALTER TABLE diem_den ADD CONSTRAINT fk_diem_den_san_bay FOREIGN KEY (ma_san_bay_gan_nhat) REFERENCES san_bay (ma_san_bay) ON DELETE SET NULL', 'SELECT 1');
PREPARE s_dd_sb_fk FROM @lenh;
EXECUTE s_dd_sb_fk;
DEALLOCATE PREPARE s_dd_sb_fk;

UPDATE diem_den SET ma_san_bay_gan_nhat = 'PQC' WHERE ten_diem_den = 'Phú Quốc' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'CXR' WHERE ten_diem_den = 'Nha Trang' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'DLI' WHERE ten_diem_den = 'Đà Lạt' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'HUI' WHERE ten_diem_den = 'Huế' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'UIH' WHERE ten_diem_den = 'Quy Nhơn' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'HPH' WHERE ten_diem_den = 'Hạ Long' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'VCL' WHERE ten_diem_den = 'Lý Sơn' AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'HAN' WHERE ten_diem_den IN ('Sapa', 'Hà Giang', 'Mộc Châu', 'Ninh Bình') AND ma_san_bay_gan_nhat IS NULL;
UPDATE diem_den SET ma_san_bay_gan_nhat = 'VCA' WHERE ten_diem_den IN ('Cần Thơ', 'An Giang', 'Cà Mau') AND ma_san_bay_gan_nhat IS NULL;
-- Phú Quý giữ NULL (chưa có sân bay gần) -> frontend tự ẩn nút vé máy bay

INSERT IGNORE INTO khach_san
  (ma_so, ten_khach_san, dia_chi, thanh_pho, mien, so_sao, mo_ta, trang_thai, nguon_du_lieu)
VALUES
  ('HT-SP-06', 'Sapa Jade Hill Resort & Spa', 'Đường Mường Hoa, TT. Sa Pa', 'Sapa', 'Bắc', 4, 'Resort view thung lũng Mường Hoa.', 'Active', 'TESTING'),
  ('HT-DL-07', 'Dalat Wonder Resort', 'Đường Trần Hưng Đạo, TP. Đà Lạt', 'Đà Lạt', 'Trung', 4, 'View rừng thông, gần trung tâm.', 'Active', 'TESTING'),
  ('HT-PQ-08', 'Phu Quoc Ocean Pearl', 'Bãi Trường, TP. Phú Quốc', 'Phú Quốc', 'Nam', 4, 'Gần bãi biển, hồ bơi vô cực.', 'Active', 'TESTING'),
  ('HT-HL-09', 'Ha Long Bay View Hotel', 'Bãi Cháy, TP. Hạ Long', 'Hạ Long', 'Bắc', 4, 'View vịnh Hạ Long.', 'Active', 'TESTING'),
  ('HT-QN-10', 'Quy Nhon Beach Hotel', 'Đường An Dương Vương, TP. Quy Nhơn', 'Quy Nhơn', 'Trung', 3, 'Gần biển, trung tâm thành phố.', 'Active', 'TESTING');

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
