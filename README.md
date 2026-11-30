# Helpdesk

Ứng dụng hỗ trợ tiếng Việt dùng PHP 8.1+, PDO, MySQL 8 hoặc MariaDB 10.4+, Apache, Bootstrap 5.3 và Chart.js 4. Giao diện gồm bốn vai trò và chạy cục bộ trên XAMPP.

## Cài đặt trong năm bước

1. Cài XAMPP và Git, rồi chạy lệnh sau trong PowerShell. Thư mục đích cần chưa tồn tại hoặc đang trống.

   ```powershell
   git clone https://github.com/Helpdesk-Sevenhuman/helpdesk.git 'C:\xampp\htdocs\helpdesk'
   ```

2. Bật các phần mở rộng PHP `pdo_mysql`, `mbstring`, `fileinfo`, `zip` và `openssl`. Apache cần cho phép `.htaccess` và tài khoản chạy Apache cần quyền ghi vào `uploads` và `var`. Mở XAMPP Control Panel, khởi động **Apache** và **MySQL**.
3. Mở [phpMyAdmin](http://localhost/phpmyadmin/). Trong một môi trường mới, nhập lần lượt `database/database.sql` và `database/seed.sql` với bảng mã UTF-8. Nhập thêm `database/demo-guest.sql` nếu cần tài khoản khách. Lược đồ tạo cơ sở dữ liệu `helpdesk`, tài khoản Admin cục bộ, năm danh mục và bốn mức ưu tiên.
4. Mở [Helpdesk cục bộ](http://localhost/helpdesk/) và đăng nhập theo bảng bên dưới. Nếu MySQL dùng cổng khác mặc định, chỉnh DSN trong `config/local.php`. Nếu Apache nghe cổng 3000, mở [Helpdesk trên cổng 3000](http://localhost:3000/helpdesk/) và chỉnh `app_url` tương ứng. Bootstrap và Chart.js tải từ CDN. Phần định dạng cơ bản và số liệu dạng văn bản vẫn hiển thị khi CDN không truy cập được.
5. Kiểm tra đăng nhập, tạo ticket, phân công và tải tệp trên máy demo. Nếu trình diễn email, chạy `composer install`, bật SMTP thử nghiệm rồi dùng địa chỉ người nhận thử nghiệm do nhóm cung cấp.

| Vai trò | Email |
|---|---|
| Quản trị viên | `admin@helpdesk.test` |
| Trưởng nhóm | `lead@helpdesk.test` |
| Nhân viên hỗ trợ | `agent1@helpdesk.test`, `agent2@helpdesk.test`, `agent3@helpdesk.test` |
| Khách hàng | `customer1@helpdesk.test` đến `customer5@helpdesk.test` |

Mật khẩu demo cho các tài khoản trên là `HelpdeskDemo2026!`. Chỉ dùng tài khoản, mật khẩu và dữ liệu mẫu cho demo cục bộ.

Để thêm tài khoản khách riêng trên một bản cài đặt cục bộ, nhập `database/demo-guest.sql`. Tài khoản `guest@helpdesk.test` dùng mật khẩu `GuestDemo2026!` và có quyền Khách hàng. Tài khoản quản trị mở mục **Quản trị** từ thanh điều hướng.

## Dùng thử luồng ticket

1. Đăng nhập bằng tài khoản Khách hàng, chọn **Tạo yêu cầu**, rồi ghi lại mã `HD-…` sau khi gửi.
2. Đăng nhập bằng tài khoản Trưởng nhóm, mở **Tất cả yêu cầu**, tìm mã vừa tạo và phân công cho Agent 1.
3. Đăng nhập bằng tài khoản Agent 1, mở **Hàng đợi**, bắt đầu xử lý, rồi nhập giải pháp và chuyển ticket sang **Đã giải quyết**.
4. Quay lại tài khoản khách hàng để xác nhận đóng và gửi đánh giá. Trong phpMyAdmin, chọn cơ sở dữ liệu `helpdesk` và mở bảng `tickets` để xem bản ghi.

Để tải cập nhật sau khi đã clone, chạy `git pull` trong thư mục dự án.

## Cấu hình cục bộ

Ví dụ cấu hình `config/local.php` cho môi trường cục bộ có SMTP thử nghiệm.

```php
<?php
return [
    'dsn' => 'mysql:host=127.0.0.1;dbname=helpdesk;charset=utf8mb4',
    'db_user' => 'root',
    'db_password' => '',
    'app_url' => 'http://localhost/helpdesk',
    'demo' => true,
    'smtp' => [
        'host' => 'smtp.example.test',
        'username' => 'demo@example.test',
        'password' => 'replace-locally',
        'from' => 'demo@example.test',
    ],
];
```

Trong bản demo, liên kết đặt lại mật khẩu xuất hiện ngay sau khi yêu cầu và chỉ dùng được một lần trong 30 phút. Tắt chế độ demo khi dùng ngoài môi trường cục bộ và tích hợp kênh gửi liên kết đặt lại cho người dùng. Luồng giải quyết vẫn lưu thành công nếu SMTP thất bại. Lỗi ghi vào `var/helpdesk.log`.

## Kiểm thử

- `tests/acceptance.py` dùng Python 3 và ghi dữ liệu vào môi trường demo. Ví dụ `python tests/acceptance.py http://localhost/helpdesk/index.php`. Dùng `tests/seed-load.sql` trên cơ sở dữ liệu kiểm thử riêng trước khi chạy với cờ `--performance`.
