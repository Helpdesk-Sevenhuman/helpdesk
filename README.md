# Helpdesk

Helpdesk là ứng dụng tiếp nhận và xử lý yêu cầu hỗ trợ bằng tiếng Việt. Dự án chạy cục bộ trên Windows với XAMPP, PHP 8.1 trở lên, PDO, MySQL 8 hoặc MariaDB 10.4 trở lên. Giao diện dùng Bootstrap 5.3 và Chart.js 4.

- [Tải mã nguồn](#tải-mã-nguồn)
- [Cài đặt trên XAMPP](#cài-đặt-trên-xampp)
- [Tài khoản demo](#tài-khoản-demo)
- [Dùng thử một ticket](#dùng-thử-một-ticket)
- [Cổng kết nối và xử lý lỗi](#cổng-kết-nối-và-xử-lý-lỗi)

## Tải mã nguồn

**Dùng Git.** Cài Git, mở PowerShell và chạy lệnh dưới đây. Thư mục đích cần chưa tồn tại hoặc đang trống. Nếu bạn cài XAMPP ở ổ đĩa khác, sửa đường dẫn cho đúng.

```powershell
git clone https://github.com/Helpdesk-Sevenhuman/helpdesk.git 'C:\xampp\htdocs\helpdesk'
```

**Dùng ZIP.** [Tải nhánh main dạng ZIP](https://github.com/Helpdesk-Sevenhuman/helpdesk/archive/refs/heads/main.zip), giải nén và đặt nội dung vào `C:\xampp\htdocs\helpdesk`. Kiểm tra `C:\xampp\htdocs\helpdesk\index.php` có tồn tại và giữ các tệp `.htaccess`.

## Cài đặt trên XAMPP

### Bật PHP và khởi động dịch vụ

1. Mở **XAMPP Control Panel**. Chọn **Config → PHP (php.ini)** ở dòng Apache.
2. Kiểm tra đã bật `pdo_mysql`, `mbstring`, `fileinfo`, `zip` và `openssl`. Nếu dòng `extension=...` của một phần mở rộng bị vô hiệu hóa bằng dấu `;` ở đầu dòng, bỏ dấu đó. Nếu Apache đang chạy, dừng rồi khởi động lại sau khi sửa.
3. Bấm **Start** cho **Apache** và **MySQL**. Apache cần đọc được `.htaccess`. Tài khoản chạy Apache cần quyền ghi vào thư mục `uploads` và `var`.

### Nhập dữ liệu lần đầu

1. Mở [phpMyAdmin](http://localhost/phpmyadmin/) và chọn tab **Nhập (Import)** ở trang máy chủ. Nếu Apache chỉ nghe cổng 3000, mở [phpMyAdmin trên cổng 3000](http://localhost:3000/phpmyadmin/).
2. Chọn [`database/database.sql`](database/database.sql), giữ định dạng **SQL**, chọn bảng mã UTF-8 nếu phpMyAdmin yêu cầu, rồi bấm **Nhập**. Tệp tạo cơ sở dữ liệu `helpdesk`, các bảng và tài khoản quản trị demo.
3. Chọn tab **Nhập** lần nữa, nhập [`database/seed.sql`](database/seed.sql) để nạp tài khoản nhân viên, khách hàng và ticket mẫu. Muốn dùng riêng tài khoản `guest@helpdesk.test`, nhập thêm [`database/demo-guest.sql`](database/demo-guest.sql).
4. Trong cột bên trái, chọn **helpdesk → tickets → Duyệt (Browse)** để xác nhận có dữ liệu mẫu. Các tệp SQL trên dành cho lần cài đặt mới. Khi cập nhật mã, dùng `git pull` và giữ cơ sở dữ liệu hiện có.

### Mở ứng dụng

Mở [Helpdesk trên localhost](http://localhost/helpdesk/). Nếu đã cấu hình Apache cổng 3000, mở [localhost:3000/helpdesk](http://localhost:3000/helpdesk/). Khi dùng cổng web khác, đặt `app_url` trong `config/local.php` để các liên kết email dùng đúng địa chỉ.

## Tài khoản demo

| Vai trò | Email | Mật khẩu | Màn hình sau khi đăng nhập |
|---|---|---|---|
| Quản trị viên | `admin@helpdesk.test` | `HelpdeskDemo2026!` | Tổng quan, có mục **Quản trị** |
| Trưởng nhóm | `lead@helpdesk.test` | `HelpdeskDemo2026!` | Tổng quan, có **Tất cả yêu cầu** và **Hiệu suất** |
| Nhân viên hỗ trợ | `agent1@helpdesk.test` | `HelpdeskDemo2026!` | **Hàng đợi** |
| Nhân viên hỗ trợ bổ sung | `agent2@helpdesk.test`, `agent3@helpdesk.test` | `HelpdeskDemo2026!` | **Hàng đợi** |
| Khách hàng | `customer1@helpdesk.test` đến `customer5@helpdesk.test` | `HelpdeskDemo2026!` | **Ticket của tôi** |
| Khách demo | `guest@helpdesk.test` | `GuestDemo2026!` | **Ticket của tôi** |

Tài khoản **Khách demo** có quyền Khách hàng và xuất hiện sau khi nhập `demo-guest.sql`. Các mật khẩu trên dành cho môi trường demo cục bộ. Để đổi vai trò khi thử, chọn tên tài khoản ở góc trên bên phải rồi chọn **Đăng xuất**. Bạn cũng có thể dùng các hồ sơ trình duyệt riêng để mở nhiều vai trò cùng lúc.

## Dùng thử một ticket

1. **Khách hàng tạo yêu cầu.** Đăng nhập bằng `customer1@helpdesk.test`, mở **Tạo yêu cầu**, nhập tiêu đề và mô tả, chọn danh mục và ưu tiên, rồi bấm **Gửi yêu cầu**. Ghi lại mã `HD-…` trên trang chi tiết.
2. **Trưởng nhóm phân công.** Đăng nhập bằng `lead@helpdesk.test`, mở **Tất cả yêu cầu**, tìm theo mã rồi mở ticket. Trong mục **Phân công**, chọn **Trần Anh Chi** (tài khoản `agent1@helpdesk.test`) và bấm **Giao yêu cầu**.
3. **Nhân viên xử lý.** Đăng nhập bằng `agent1@helpdesk.test`, vào **Hàng đợi → Của tôi**, mở ticket và bấm **Bắt đầu xử lý**. Khi xử lý xong, chọn **Đã giải quyết** trong **Chuyển trạng thái**, nhập nội dung vào **Câu hỏi hoặc giải pháp**, rồi bấm **Cập nhật**.
4. **Khách hàng xác nhận.** Quay lại đúng tài khoản đã tạo ticket, mở **Ticket của tôi**, chọn **Xác nhận đã xong** trong mục **Chuyển trạng thái** rồi bấm **Cập nhật**. Sau đó chọn số sao và bấm **Gửi đánh giá**.
5. **Đối chiếu dữ liệu.** Trong phpMyAdmin, chọn **helpdesk → tickets → Duyệt** và tìm mã vừa tạo trong cột `code`. Bảng `ticket_history` ghi lại các lần đổi trạng thái và phân công.

Để xem chức năng quản trị, đăng nhập bằng `admin@helpdesk.test` rồi chọn **Quản trị**. Từ đây có thể quản lý người dùng, danh mục và thời hạn SLA.

## Phân công tự động

1. Với cơ sở dữ liệu cũ, chọn database Helpdesk hiện tại trong phpMyAdmin. Nếu chưa cài tính năng phân công, nhập `database/upgrade-auto-assignment.sql` một lần để bổ sung dữ liệu cảnh báo. Sau đó nhập `database/upgrade-team-dispatch.sql` để thêm lịch phân công chung. Bản cài mới đã có cấu trúc trong `database/database.sql`.
2. Trong XAMPP, thêm `event_scheduler=ON` vào mục `[mysqld]` của `my.ini` và khởi động lại MySQL. Với MySQL đang chạy, người có quyền quản trị cũng có thể bật ngay bằng `SET GLOBAL event_scheduler = ON`. Nhập `database/enable-dispatch-alerts.sql` vào database Helpdesk để cài cảnh báo.
3. Lịch chung mặc định bật hằng ngày từ **07:00 đến trước 21:00** giờ Việt Nam. Admin có thể bật hoặc tạm dừng cho cả nhóm trong **Quản trị → Người dùng → Phân công tự động**.

Trong giờ phân công, ticket mới ở mọi danh mục được giao cho nhân viên hỗ trợ đang hoạt động có ít ticket đang mở nhất. Ngoài giờ, khi lịch tạm dừng hoặc khi không có nhân viên hoạt động, ticket vào **Hàng đợi → Chưa giao** để nhân viên tự nhận. Trưởng nhóm hoặc Admin vẫn có thể đổi người xử lý. Ticket khẩn mới chờ đủ 5 phút sẽ tạo một thông báo cho mỗi Trưởng nhóm đang hoạt động ở lượt kiểm tra kế tiếp. MySQL kiểm tra mỗi 30 giây, kể cả lúc chưa ai mở Helpdesk.

## Cổng kết nối và xử lý lỗi

### Đổi cổng web hoặc cổng cơ sở dữ liệu

Cổng **Apache** nằm trong URL mở bằng trình duyệt. Cổng **MySQL** nằm trong DSN mà PHP sử dụng. Hai cổng được cấu hình độc lập.

Nếu Apache đang chạy cổng 80 và bạn muốn mở thêm cổng 3000 trên máy, chọn **Apache → Config → Apache (httpd.conf)**, giữ cấu hình cổng hiện có và thêm dòng sau nếu cổng 3000 chưa được cấu hình. Lưu tệp, dừng rồi khởi động lại Apache.

```apache
Listen 127.0.0.1:3000
```

Với Apache ở cổng 3000 và MySQL ở cổng 3307, ví dụ [`config/config.php`](config/config.php) có thể được ghi đè bằng tệp riêng `config/local.php` như sau. Đổi cổng, tên cơ sở dữ liệu, tên người dùng và mật khẩu theo XAMPP trên máy bạn. Tệp này được Git bỏ qua.

```php
<?php
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3307;dbname=helpdesk;charset=utf8mb4',
    'db_user' => 'root',
    'db_password' => '',
    'app_url' => 'http://localhost:3000/helpdesk',
];
```

| Hiện tượng | Kiểm tra |
|---|---|
| Trình duyệt báo từ chối kết nối | Kiểm tra Apache đã chạy và URL có đúng cổng Apache. |
| Báo 404 hoặc không thấy trang đăng nhập | Kiểm tra `index.php` nằm trực tiếp trong `C:\xampp\htdocs\helpdesk`. |
| Trang báo lỗi khi truy cập dữ liệu | Kiểm tra MySQL đang chạy, đã nhập đủ SQL và DSN trong `config/local.php` trỏ đúng cổng và tên cơ sở dữ liệu. |
| phpMyAdmin mở được nhưng thiếu bảng `tickets` | Xem dòng **Máy chủ** trong phpMyAdmin và đối chiếu cổng với DSN của Helpdesk. Chọn đúng cơ sở dữ liệu, rồi kiểm tra lần nhập `database.sql`. |
| Tài khoản khách báo sai thông tin | Kiểm tra đã nhập `database/demo-guest.sql` trên cùng máy chủ mà Helpdesk đang dùng. |
| Dashboard thiếu biểu đồ | Kiểm tra kết nối tới CDN. Số liệu dạng văn bản vẫn hiển thị khi Chart.js chưa tải được. |

### SMTP thử nghiệm

Luồng ticket hoạt động trên localhost với cấu hình mặc định. Nếu cần gửi email khi giải quyết ticket, chạy `composer install` trong thư mục dự án, sau đó thêm thiết lập SMTP thử nghiệm vào `config/local.php`.

```php
<?php
return [
    'app_url' => 'http://localhost/helpdesk',
    'smtp' => [
        'host' => 'smtp.example.test',
        'username' => 'demo@example.test',
        'password' => 'replace-locally',
        'from' => 'demo@example.test',
    ],
];
```

Nếu đã có `config/local.php`, ghép phần `smtp` vào mảng cấu hình hiện tại. Luồng giải quyết vẫn lưu nếu SMTP thất bại. Lỗi được ghi vào `var/helpdesk.log`. Trong bản demo, liên kết đặt lại mật khẩu xuất hiện sau khi yêu cầu và chỉ dùng một lần trong 30 phút. Tắt chế độ demo và thiết lập kênh gửi liên kết trước khi sử dụng ngoài môi trường cục bộ.

## Đăng nhập bằng Google

1. Mở [Google Auth Platform](https://console.cloud.google.com/auth/clients), chọn dự án và cấu hình **Branding** và **Audience**. Theo Google, đăng nhập chỉ dùng thông tin OpenID, email và hồ sơ thuộc ngoại lệ danh sách Test users trong chế độ Testing.
2. Vào **Clients → Create client** và chọn **Web application**. Trong **Authorized JavaScript origins**, thêm `http://localhost` và `http://localhost:3000`. Origin chỉ gồm giao thức, máy chủ và cổng. Luồng bật cửa sổ đăng nhập này chỉ cần **Client ID**.
3. Thêm các mục sau vào mảng trả về của `config/local.php`, cùng các thiết lập cơ sở dữ liệu đang dùng.

   ```php
   'google_client_id' => 'YOUR_CLIENT_ID.apps.googleusercontent.com',
   'google_allowed_emails' => ['tenban@gmail.com', 'thanhvien@congty.example'],
   'google_gmail_signup' => true,
   ```

4. Nếu đang dùng cơ sở dữ liệu tạo bằng bản cũ, chọn cơ sở dữ liệu Helpdesk hiện tại trong phpMyAdmin rồi nhập `database/upgrade-google-signup.sql` một lần trước khi bật `google_gmail_signup`. Cài mới bằng `database/database.sql` đã có sẵn cột này.
   - Khi bật `google_gmail_signup`, Gmail đã xác minh chưa có trong Helpdesk sẽ tạo tài khoản **Khách hàng** và dùng Google cho các lần đăng nhập sau.
   - `google_allowed_emails` cấp đăng nhập Google cho tài khoản Helpdesk đã tồn tại và đang hoạt động được cấu hình rõ ràng. Các tài khoản có sẵn ngoài danh sách này tiếp tục dùng mật khẩu Helpdesk.
5. Mở [trang đăng nhập trên localhost](http://localhost:3000/helpdesk/index.php?page=login) bằng Chrome hoặc trình duyệt thông thường. Chọn **Đăng nhập bằng Google** rồi chọn đúng tài khoản.

Nút xuất hiện khi đã cấu hình Client ID cùng với tùy chọn đăng ký Gmail hoặc danh sách email. Trong `php.ini` của Apache, bật `extension=openssl` và `allow_url_fopen` để PHP tải chứng chỉ ký từ `www.googleapis.com` qua HTTPS. Nếu PHP báo lỗi xác minh chứng chỉ TLS, kiểm tra `openssl.cafile` trỏ đến CA bundle của XAMPP. Khởi động lại Apache sau khi đổi `php.ini`. Xem thêm [hướng dẫn cấu hình Google Identity Services](https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid).

## Cập nhật mã nguồn

Nếu đã tải bằng Git, mở PowerShell và chạy các lệnh sau. Nếu tải bằng ZIP, dùng nút tải ZIP để lấy bản mới.

```powershell
Set-Location 'C:\xampp\htdocs\helpdesk'
git pull
```

## Kiểm thử

- `tests/acceptance.py` dùng Python 3 và ghi dữ liệu vào môi trường demo. Ví dụ `python tests/acceptance.py http://localhost/helpdesk/index.php`. Dùng `tests/seed-load.sql` trên cơ sở dữ liệu kiểm thử riêng trước khi chạy với cờ `--performance`.
