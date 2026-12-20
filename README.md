# Miền Tây Travel 

Website đặt tour du lịch khắp Việt Nam xây dựng bằng PHP 8.3 thuần theo mô hình MVC, MySQL 8.0 và Docker Compose. Dự án hỗ trợ đăng nhập bằng Google, thanh toán qua VNPay Sandbox, quản lý đặt tour và hủy/hoàn tiền theo chính sách.

## Công nghệ sử dụng

- **Backend:** PHP 8.3 (MVC tự xây dựng, không dùng framework)
- **Database:** MySQL 8.0 (`mysqli` và `PDO`)
- **Môi trường chạy:** Docker, Docker Compose, phpMyAdmin
- **Tích hợp bên ngoài:** Google Identity Services (OAuth 2.0 `id_token`), VNPay Sandbox

## Tính năng chính

- **Khám phá & đặt tour:** Xem danh sách/chi tiết tour, tìm kiếm và lọc tour, danh sách yêu thích, khách sạn, vé máy bay, khuyến mãi, tin tức kinh nghiệm du lịch và đánh giá tour.
- **Xác thực người dùng:** Đăng ký, đăng nhập, đặt lại mật khẩu, đăng nhập nhanh bằng Google (`google_login_handler.php` xác minh `id_token` qua `tokeninfo` của Google) và tặng voucher chào mừng (`WELCOME`) cho tài khoản mới.
- **Thanh toán & ví voucher:** Quản lý ví voucher, thanh toán trực tiếp/QR hoặc qua cổng VNPay Sandbox (`vnpay_create.php`, `vnpay_return.php`, `vnpay_ipn.php`).
- **Hủy tour & hoàn tiền:** Tính mức hoàn tiền tự động theo thời điểm hủy (80% trước 7 ngày trở lên, 50% từ 3–6 ngày, 0% dưới 3 ngày); thu thập thông tin ngân hàng cho đơn không thanh toán qua VNPay; trang quản trị hỗ trợ duyệt và xuất danh sách PDF/CSV.

## Cấu trúc thư mục chính

```text
web_du_lich/
├── app/
│   ├── Controllers/     # Điều phối request (Site, Payment, Admin)
│   ├── Core/            # Xác thực, kết nối DB, hàm dùng chung (auth.php...)
│   ├── Repositories/    # Truy vấn dữ liệu
│   ├── Services/        # Nghiệp vụ (VnpayService, RefundService, PaymentService...)
│   ├── Views/           # Giao diện
│   ├── bootstrap.php    # Khởi tạo ứng dụng
│   └── paths.php        # Định nghĩa hằng số đường dẫn (APP_PATH...)
├── assets/              # CSS, JS, tài nguyên tĩnh
├── database/            # File SQL khởi tạo và migrations
├── image/               # Hình ảnh tĩnh
├── Dockerfile
├── docker-compose.yml
└── *.php                # Các entry point (list_tours.php, detail.php, huy_hoan_tien.php, vnpay_*.php...)
```

## Cài đặt và chạy bằng Docker

### 1. Tạo file `.env`

Tạo file `.env` cùng cấp với `docker-compose.yml` (file này đã được chặn trong `.gitignore`):

```env
DB_USER=root
DB_PASS=your_db_password
DB_NAME=web_du_lich
APP_URL=http://localhost:8083
GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
```

> Lưu ý: Đảm bảo `docker-compose.yml` đã khai báo `GOOGLE_CLIENT_ID: ${GOOGLE_CLIENT_ID}` trong mục `environment:` của service `app`. Nếu cần ghi đè `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_RETURN_URL`, `VNPAY_IPN_URL` qua `.env`, hãy truyền thêm các biến đó vào `environment:` của `app` (mặc định đang đọc trong `app/Services/VnpayService.php`).

### 2. Khởi chạy các container

```powershell
docker compose up -d --build
```

Sau khi container chạy ổn định, truy cập:

- **Website:** `http://localhost:8083`
- **phpMyAdmin:** `http://localhost:8082`
- **MySQL:** `localhost:3307`

Khi khởi tạo database lần đầu, Docker tự động nạp các file đã mount trong `docker-compose.yml` (`database/migrations/20261022_phase1_security.sql` và `database/web_du_lich.sql`). Nếu có file migration bổ sung trong `database/migrations/`, hãy kiểm tra và chạy thêm thủ công nếu cần.

### 3. Cập nhật sau khi sửa code hoặc `.env`

Service `app` không mount volume mã nguồn, vì vậy:

- **Sửa file PHP/giao diện:** chạy `docker compose up -d --build app`
- **Chỉ sửa file `.env`:** chạy `docker compose up -d app`

### 4. Lệnh kiểm tra nhanh cấu hình trong container

```powershell
docker exec web_du_lich_app php -r "require 'app/paths.php'; require 'app/bootstrap.php'; echo google_client_id() . PHP_EOL;"
docker exec web_du_lich_app php -r "require_once 'app/paths.php'; require_once 'app/bootstrap.php'; require_once 'app/Services/VnpayService.php'; echo VNPAY_RETURN_URL . PHP_EOL . VNPAY_IPN_URL . PHP_EOL;"
```

## Cấu hình dịch vụ tích hợp

- **Google Identity Services:** Trên **Google Cloud Console → APIs & Services → Credentials → OAuth 2.0 Client IDs**, thêm `http://localhost:8083` (hoặc tên miền `https://...` khi deploy) vào **Authorized JavaScript origins**. Nếu ứng dụng ở chế độ *Testing*, cần thêm email thử nghiệm vào mục *Test users*.
- **VNPay Sandbox:** Mặc định local dùng `http://localhost:8083/vnpay_return.php` và `http://localhost:8083/vnpay_ipn.php`. Máy chủ VNPay không gọi ngược IPN vào `localhost` được — khi chạy public bắt buộc dùng domain `https://...` và cập nhật lại `VNPAY_RETURN_URL`, `VNPAY_IPN_URL` (lẫn trên cổng quản trị VNPay Merchant nếu có cấu hình).

## Lưu ý bảo mật & triển khai

- Giữ repository ở chế độ **Private** nếu còn thông tin cấu hình hoặc khóa Sandbox gắn trong mã nguồn.
- Thư mục `/vendor/`, `/uploads/` và file `.env` đã nằm trong `.gitignore`; khi clone dự án về máy mới/VPS cần đảm bảo có đủ thư viện Composer và thư mục `uploads/` nếu dùng dữ liệu ảnh tải lên.
- Khi đưa lên môi trường public, Google Login và VNPay đều yêu cầu **HTTPS**, và nên thay toàn bộ mật khẩu database mặc định cũng như hạn chế mở công khai cổng `3307` và `8082`.
