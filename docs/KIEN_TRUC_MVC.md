# Kiến trúc MVC + Layered — Miền Tây Travel

## Luồng một yêu cầu
```
Trình duyệt → detail.php (điểm vào, 3 dòng)
            → app/paths.php (hằng BASE_PATH, APP_PATH, VIEW_PATH, CONTROLLER_PATH)
            → app/Controllers/<Khu vực>/<Tên>Controller.php   (nhận request, gọi Service/Repository, chuẩn bị biến)
            → app/Views/<khu vực>/<tên>.php                    (chỉ hiển thị HTML)
```
URL không đổi (`detail.php?id=1`, `vnpay_return.php`, ...) nên liên kết, cổng VNPay, Google login vẫn đúng.

## Các tầng (phụ thuộc đi một chiều: trên → dưới)
| Tầng | Thư mục | Trách nhiệm |
|---|---|---|
| Presentation – Controller | `app/Controllers/{Site,Admin,Api,Payment}` | Xử lý request, kiểm tra quyền/CSRF, điều phối |
| Presentation – View | `app/Views/{site,admin,payment,layouts,components}` | HTML, navbar/footer, thẻ tour |
| Business | `app/Services` | Quy tắc nghiệp vụ: giá, giữ chỗ, hủy/hoàn tiền, voucher, thanh toán, mail |
| Data access | `app/Repositories` | Truy vấn CSDL (cài đặt, đơn, voucher, tour, nhật ký) |
| Core / hạ tầng | `app/Core` | env, session, CSRF, PDO, rate limit, auth guard, Validator |

`app/bootstrap.php` (trước là `db.php`) nạp Core → Repositories → Services. Hàm dùng chung vẫn là hàm toàn cục như cũ.

## Thêm một trang mới
1. `ten_trang.php` ở gốc: copy 2 dòng `require` từ một điểm vào có sẵn.
2. `app/Controllers/Site/TenTrangController.php`: `include APP_PATH . '/bootstrap.php';` → xử lý → `require VIEW_PATH . '/site/ten_trang.php';`
3. `app/Views/site/ten_trang.php`: chỉ HTML + vòng lặp hiển thị.
4. Truy vấn mới → Repository; quy tắc mới → Service. Không viết SQL trong View.

## Bảo mật thêm
`.htaccess` chặn truy cập trực tiếp `app/`, `database/`, `docs/`, `vendor/`, `.git`, `*.sql`, `*.env`.

## Trạng thái & việc còn lại
- Giai đoạn 3 (đã làm): đổi tổ chức tệp, tách tầng theo nhóm hàm, tách Controller/View cho 45 trang; **không đổi logic**.
- 13 tệp chỉ có Controller (xử lý form, API, IPN, xuất PDF/Excel) vì không có giao diện riêng.
- Giai đoạn 4 (đang làm, theo từng module). Câu SQL giữ nguyên, chỉ đổi nơi đặt:
  - **Xong** (không còn SQL ngoài Repository): đặt tour, voucher, hủy đơn (`BookingService`, `VoucherService`), đăng nhập / đăng ký / quên mật khẩu (`AuthService`), email (`MailService`), và 4 Controller `ProcessBooking`, `Detail`, `MyBookings`, `EditBooking`.
  - **Chưa làm — nhóm tiền (rủi ro cao, nên làm cùng bộ kiểm thử)**: `PaymentService` (30 câu), `RefundService` (21), `VnpayService` (21).
  - **Chưa làm — Controller quản trị và trang phụ**: `DanhMucTour` (26), `KhuyenMai` (14), `Flashsale` (11), `LichKhoiHanh` (10), `News` (9), `Categories` (8), `ApiSite` (13) và khoảng 30 tệp có 2–7 câu SQL; `Core/RateLimiter` (7).
  - Chưa làm: đổi Controller/Service thành class, thêm router.
- Lệnh đếm SQL còn lại: `grep -rcE 'prepare\(|->query\(|->exec\(|mysqli_(query|prepare)' app --include=*.php | grep -v Repositories | grep -v ':0$'`
