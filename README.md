# Helpdesk

Helpdesk tiếp nhận, phân công và xử lý yêu cầu hỗ trợ bằng tiếng Việt. Khách hàng theo dõi tiến độ, phản hồi trên ticket và tra cứu qua Trợ lý Helpdesk. Nhân viên xử lý từ hàng đợi. Trưởng nhóm và quản trị viên theo dõi SLA, phân công và hiệu suất.

![Trang đăng nhập Helpdesk với biểu mẫu email, mật khẩu và nút Google](screenshots/dang-nhap.jpg)

[Cài đặt lần đầu](#cài-đặt-lần-đầu) · [Tài khoản demo](#tài-khoản-demo) · [Luồng demo](#luồng-demo) · [Ảnh giao diện](#ảnh-giao-diện) · [Trợ lý Helpdesk](#trợ-lý-helpdesk) · [Cập nhật bản đang dùng](#cập-nhật-bản-đang-dùng)

[Tải đặc tả yêu cầu phần mềm Helpdesk 1.2 (Word)](docs/SRS_Helpdesk.docx)

## Mở lại dự án đã cài

1. Mở **XAMPP Control Panel**, bấm **Start** cho **Apache** và **MySQL**.
2. Mở [Helpdesk ở cổng 3000](http://localhost:3000/helpdesk/) nếu máy đã cấu hình cổng này. Với XAMPP mặc định, mở [Helpdesk ở cổng 80](http://localhost/helpdesk/).
3. Khi cần xem dữ liệu, mở [phpMyAdmin](http://localhost/phpmyadmin/), chọn cơ sở dữ liệu của ứng dụng, chọn **tickets → Duyệt**. Máy demo hiện tại dùng **helpdesk_demo** trên MariaDB cổng **3307**. Cài mới theo hướng dẫn dưới đây sẽ tạo **helpdesk**.

Dữ liệu được giữ trong MariaDB sau khi tắt máy. Sau lần cài đầu, khởi động hai dịch vụ là đủ để mở Helpdesk. Có thể mở phpMyAdmin bất cứ khi nào cần xem dữ liệu.

Nếu đã cấu hình AI, mở thêm Ollama sau khi khởi động máy. Bản Ollama cài bằng bộ cài Windows có thể mở từ Start, còn bản CLI chạy bằng `ollama serve`. Tra cứu ticket và hướng dẫn vẫn hoạt động khi Ollama đang tắt.

## Cài đặt lần đầu

Yêu cầu Windows, XAMPP với Apache 2.4, PHP 8.1 trở lên và MariaDB 10.4 trở lên hoặc MySQL 8. Máy demo dùng PHP 8.2 và MariaDB 10.4. Giao diện dùng Bootstrap 5.3 và Chart.js 4. Luồng chính chạy bằng PHP và PDO.

### 1. Tải mã nguồn

Mở PowerShell và chạy lệnh sau. Đổi đường dẫn nếu XAMPP được cài ở thư mục khác.

```powershell
git clone https://github.com/Helpdesk-Sevenhuman/helpdesk.git C:\xampp\htdocs\helpdesk
```

Nếu dùng ZIP, [tải mã nguồn từ GitHub](https://github.com/Helpdesk-Sevenhuman/helpdesk/archive/refs/heads/main.zip), giải nén vào `C:\xampp\htdocs\helpdesk`. Kiểm tra `index.php` nằm ngay trong thư mục này và giữ các tệp `.htaccess`.

### 2. Bật Apache và MySQL

1. Trong XAMPP, ở dòng **Apache**, mở **Config → PHP (php.ini)**. Kiểm tra các phần mở rộng `pdo_mysql`, `mbstring`, `fileinfo`, `zip` và `openssl` đã bật. Nếu sửa PHP, khởi động lại Apache.
2. Bấm **Start** cho **Apache** và **MySQL**.
3. Mở [phpMyAdmin](http://localhost/phpmyadmin/) và xem dòng **Máy chủ** để xác định cổng MariaDB/MySQL. Các cổng thường dùng trong dự án là **3306** và **3307**. Nếu MySQL đã đổi cổng, cấu hình máy chủ tương ứng trong `C:\xampp\phpMyAdmin\config.inc.php`.

### 3. Nhập dữ liệu bằng phpMyAdmin

Ở trang máy chủ của phpMyAdmin, chọn **Nhập (Import)** để chạy `database.sql`. Sau đó, bấm chọn **helpdesk** trong cột bên trái rồi mới nhập `seed.sql` và `demo-guest.sql` từ tab **Nhập** của database đó. Chọn định dạng **SQL** và bảng mã **UTF-8** khi được hỏi.

| Thứ tự | Tệp | Kết quả |
|---|---|---|
| 1 | [database.sql](database/database.sql) | Tạo cơ sở dữ liệu `helpdesk`, các bảng, danh mục, SLA và tài khoản admin demo. |
| 2 | [seed.sql](database/seed.sql) | Thêm tài khoản demo cho các vai trò và ticket mẫu. |
| 3 | [demo-guest.sql](database/demo-guest.sql) | Tùy chọn. Thêm tài khoản `guest@helpdesk.test`. |

Sau khi nhập, chọn **helpdesk → tickets → Duyệt**. Nếu cần đưa dữ liệu cũ sang máy mới, nhập bản sao lưu của cơ sở dữ liệu đó và cấu hình tên database ở bước 4. Các tệp cài đặt ở trên dành cho database mới.

`seed.sql`, `demo-guest.sql` và `tests/seed-load.sql` dùng cơ sở dữ liệu bạn đã chọn. Khi nạp dữ liệu kiểm thử, chọn đúng database riêng trong phpMyAdmin trước khi chạy các tệp này.

### 4. Mở Helpdesk và chọn cổng

Với Apache cổng 80 và MariaDB/MySQL cổng 3306, nếu XAMPP dùng `root` với mật khẩu trống thì có thể mở ngay [localhost/helpdesk](http://localhost/helpdesk/).

Để dùng thêm [localhost:3000/helpdesk](http://localhost:3000/helpdesk/), ở dòng **Apache** chọn **Config → Apache (httpd.conf)**. Nếu cổng 3000 chưa có cấu hình, thêm dòng sau, giữ cấu hình nghe cổng 80, rồi khởi động lại Apache.

```apache
Listen 127.0.0.1:3000
```

Nếu cổng hoặc tên database khác mặc định, tạo hoặc cập nhật `config/local.php`. Ví dụ dưới đây dùng cổng web **3000**, cổng database **3307** và database mới **helpdesk**. Khi kết nối dữ liệu đang dùng trên máy demo, đổi thành `dbname=helpdesk_demo`. Đặt tên người dùng và mật khẩu đúng với XAMPP trên máy bạn.

```php
<?php
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3307;dbname=helpdesk;charset=utf8mb4',
    'db_user' => 'root',
    'db_password' => '',
    'app_url' => 'http://localhost:3000/helpdesk',
];
```

Git bỏ qua `config/local.php`. Nếu PHP báo lỗi ghi tệp, kiểm tra tài khoản chạy Apache có quyền ghi vào `uploads` và `var`. Khi cấu hình thư mục tải lên riêng, sao lưu cả thư mục đó cùng database để giữ tệp đính kèm.

**Máy demo hiện tại.** Apache cổng 3000 ánh xạ `/helpdesk` tới thư mục đang làm việc `D:\codex\helpdesk`. Khi đã có cấu hình này, cập nhật mã ở thư mục đó. Nếu cài trên máy khác theo bước 1, Apache đọc bản trong `C:\xampp\htdocs\helpdesk` theo mặc định.

## Tài khoản demo

| Vai trò | Email | Mật khẩu | Màn hình sau đăng nhập |
|---|---|---|---|
| Quản trị viên | `admin@helpdesk.test` | `HelpdeskDemo2026!` | Tổng quan và Quản trị |
| Trưởng nhóm | `lead@helpdesk.test` | `HelpdeskDemo2026!` | Tổng quan, Tất cả yêu cầu và Hiệu suất |
| Nhân viên hỗ trợ | `agent1@helpdesk.test` đến `agent3@helpdesk.test` | `HelpdeskDemo2026!` | Hàng đợi |
| Khách hàng | `customer1@helpdesk.test` đến `customer5@helpdesk.test` | `HelpdeskDemo2026!` | Ticket của tôi |
| Khách demo | `guest@helpdesk.test` | `GuestDemo2026!` | Ticket của tôi |

Tài khoản khách demo có quyền Khách hàng và xuất hiện sau khi nhập `demo-guest.sql`. Có thể dùng các hồ sơ trình duyệt riêng để mở nhiều vai trò cùng lúc. Trên trang đăng nhập, chọn **Giữ đăng nhập 7 ngày** nếu muốn mở lại Helpdesk trên cùng trình duyệt mà không phải nhập lại tài khoản.

## Luồng demo

1. **Khách hàng gửi yêu cầu.** Mở **Tạo yêu cầu**, nhập tiêu đề, mô tả, danh mục và ưu tiên. Gửi và ghi lại mã `HD-…`. Mục **Tiến độ yêu cầu** hiển thị trạng thái, người xử lý, hạn phản hồi và hạn giải quyết.
2. **Hệ thống phân công.** Trong khung **07:00 đến trước 21:00** giờ Việt Nam, khi cài đặt phân công đang bật, hệ thống chọn nhân viên hỗ trợ đang hoạt động có ít ticket mở nhất trong tất cả danh mục. Ticket mới ngoài giờ, khi tạm dừng hoặc khi không có nhân viên phù hợp xuất hiện ở **Hàng đợi → Chưa giao** để nhân viên nhận. Trưởng nhóm và quản trị viên có thể giao hoặc đổi người xử lý.
3. **Nhân viên trả lời.** Vào **Hàng đợi → Của tôi**, tìm mã ticket và bấm **Bắt đầu xử lý**. Bình luận công khai xuất hiện trong dòng thời gian khách hàng. Có thể chuyển **Chờ phản hồi** để xin thêm thông tin hoặc **Đã giải quyết** và nhập nội dung giải pháp.
4. **Khách hàng kiểm tra kết quả.** Mở chuông thông báo hoặc **Ticket của tôi** rồi đọc phản hồi. Có thể trả lời vào ticket đang chờ. Khi đã giải quyết, chọn **Xác nhận đã xong** và gửi đánh giá, hoặc chọn **Mở lại** trong thời hạn 7 ngày.
5. **Quản trị viên kiểm tra cấu hình.** Vào **Quản trị → Người dùng** để bật hoặc tạm dừng phân công. Trong **Danh mục**, có thể thêm, sửa, ẩn hoặc xóa mục chưa được tham chiếu bởi ticket hoặc lịch sử. Trong **SLA**, có thể chỉnh hạn theo mức ưu tiên.

### Cảnh báo ticket khẩn chờ quá 5 phút

Thiết lập một lần nếu cần chạy cảnh báo tự động ngay cả khi trình duyệt đóng.

1. Trong XAMPP, mở **MySQL → Config → my.ini**, thêm `event_scheduler=ON` dưới mục `[mysqld]`, rồi khởi động lại MySQL.
2. Trong phpMyAdmin, chọn đúng database Helpdesk rồi nhập [enable-dispatch-alerts.sql](database/enable-dispatch-alerts.sql) bằng tài khoản có quyền **EVENT**.
3. MariaDB/MySQL kiểm tra mỗi 30 giây. Ticket khẩn còn **Mới**, chưa có người xử lý và đã chờ đủ 5 phút tạo một thông báo cho mỗi Trưởng nhóm đang hoạt động.

## Ảnh giao diện

Ảnh minh họa lấy từ phiên bản hiện tại với dữ liệu mẫu. Trên điện thoại, bấm logo **H** góc trên bên trái để mở menu.

| Ticket của tôi | Tiến độ yêu cầu |
|---|---|
| ![Ticket của tôi, bộ lọc và nút tạo yêu cầu](screenshots/ticket-cua-toi.jpg) | ![Chi tiết và tiến độ yêu cầu dành cho khách hàng](screenshots/tien-do-yeu-cau.jpg) |

| Hàng đợi nhân viên | Tổng quan quản trị |
|---|---|
| ![Hàng đợi của nhân viên hỗ trợ](screenshots/hang-doi.jpg) | ![Dashboard tổng quan dành cho quản trị viên](screenshots/tong-quan-quan-tri.jpg) |

![Quản trị người dùng và điều khiển phân công tự động](screenshots/phan-cong-tu-dong.jpg)

<img src="screenshots/ticket-di-dong.jpg" alt="Danh sách ticket trên màn hình điện thoại" width="340">

## Trợ lý Helpdesk

Đăng nhập bằng tài khoản Khách hàng rồi mở **Trợ lý Helpdesk** ở góc dưới bên phải. Có thể thử các câu như “Tạo yêu cầu thế nào?”, “Ticket HD-000001 đến đâu rồi?” hoặc “Mình có bao nhiêu ticket đang mở?”. Khi tra một mã của bạn, trợ lý hiển thị trạng thái, người xử lý, hạn còn áp dụng và thời điểm phản hồi công khai gần nhất nếu có. Bạn mở biểu mẫu hoặc chi tiết qua liên kết trong câu trả lời để tiếp tục thao tác.

![Trợ lý Helpdesk trả lời bằng tiếng Việt trên giao diện khách hàng](screenshots/tro-ly-helpdesk.png)

| Chế độ | Trợ lý thực hiện |
|---|---|
| Hướng dẫn | Trả lời theo quy trình Helpdesk, gồm tạo yêu cầu, đính kèm, phân công, SLA, phản hồi và mở lại ticket. Dùng được ngay với XAMPP. |
| Tra cứu | Đọc số lượng hoặc tiến độ ticket của tài khoản đang đăng nhập từ cơ sở dữ liệu. |
| AI cục bộ | Với câu hỏi phù hợp, tạo một câu hỏi tiếng Việt để làm rõ sự cố, kèm hướng dẫn Helpdesk. Khi mô hình bận, tắt hoặc trả về kết quả không hợp lệ, trợ lý dùng hướng dẫn có sẵn. |

### Bật AI tiếng Việt bằng Ollama

1. Cài và mở [Ollama cho Windows](https://docs.ollama.com/windows). Nếu dùng bản CLI, chạy `ollama serve`.
2. Tải mô hình bằng `ollama pull qwen2.5:1.5b`.
3. Bật phần mở rộng PHP `curl`. Thêm dòng sau vào mảng cấu hình trong `config/local.php`, giữ các thiết lập cơ sở dữ liệu đang dùng, rồi tải lại Helpdesk. Nếu vừa sửa `php.ini`, khởi động lại Apache.

   ```php
   'chat_model' => 'qwen2.5:1.5b',
   ```

Apache gửi nội dung cần xử lý tới Ollama qua `127.0.0.1:11434`. Tra cứu ticket chạy trực tiếp trong PHP và MariaDB. Chatbot dùng cơ sở dữ liệu hiện có, nên nhóm có thể cập nhật mã nguồn mà không nhập thêm tệp SQL cho tính năng này. Cuộc trò chuyện hiển thị trong trang đang mở.

### Dùng micro và đọc câu trả lời

Khi trình duyệt hỗ trợ, bấm **Nhập bằng giọng nói**, đọc thông báo rồi chọn **Bắt đầu nghe**. Trình duyệt có thể xử lý âm thanh qua dịch vụ nhận dạng của trình duyệt. Bạn kiểm tra và sửa văn bản nhận dạng trước khi gửi. Nút **Đọc câu trả lời** sử dụng giọng tiếng Việt cục bộ nếu thiết bị đã có giọng đọc phù hợp.

## Cập nhật bản đang dùng

1. Trong phpMyAdmin, chọn database đang dùng rồi chọn **Xuất** để tạo bản sao lưu. Giữ bản sao thư mục đính kèm và `config/local.php`.
2. Mở PowerShell tại thư mục đã clone, ví dụ `C:\xampp\htdocs\helpdesk`, rồi chạy `git pull origin main`. Nếu tải bằng ZIP, thay mã nguồn bằng bản mới và giữ cấu hình, dữ liệu tải lên.
3. Nếu database được tạo từ bản cũ, chọn đúng database trong phpMyAdmin rồi nhập các nâng cấp còn thiếu ở bảng dưới. Có thể đối chiếu tên cột và bảng ở tab **Cấu trúc**.

| Thiếu trong database hiện tại | Tệp cần nhập |
|---|---|
| `tickets.dispatch_due_at` | [upgrade-auto-assignment.sql](database/upgrade-auto-assignment.sql) |
| Bảng `dispatch_settings` | [upgrade-team-dispatch.sql](database/upgrade-team-dispatch.sql) |
| `users.google_subject` | [upgrade-google-signup.sql](database/upgrade-google-signup.sql) |
| Sự kiện `helpdesk_urgent_dispatch_alerts` | [enable-dispatch-alerts.sql](database/enable-dispatch-alerts.sql), sau khi bật bộ lập lịch sự kiện |

## Google và email

**Đăng nhập bằng Google.** Tạo OAuth Client loại **Web application** trong Google Auth Platform. Trong **Authorized JavaScript origins**, thêm origin đúng với địa chỉ đang mở, ví dụ `http://localhost:3000` hoặc `http://localhost`. Thêm cấu hình sau vào mảng hiện có của `config/local.php`.

```php
'google_client_id' => 'YOUR_CLIENT_ID.apps.googleusercontent.com',
'google_allowed_emails' => ['tenban@gmail.com'],
'google_gmail_signup' => true,
```

Khi bật đăng ký Gmail, địa chỉ Gmail đã xác minh và chưa có trong hệ thống sẽ tạo tài khoản Khách hàng. Tài khoản Helpdesk đã có từ trước cần khớp điều kiện liên kết hoặc có email trong danh sách cấu hình. Để nút xuất hiện, cần Client ID và danh sách email hoặc tùy chọn đăng ký Gmail. Apache cần `openssl`, `allow_url_fopen` và CA bundle hợp lệ để xác minh chứng chỉ Google. Xem [hướng dẫn Google Identity Services](https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid).

**SMTP.** Luồng ticket và thông báo trong ứng dụng chạy với cấu hình mặc định. Nếu cần gửi email, chạy `composer install`, thêm cấu hình `smtp` trong `config/local.php` với các mục `host`, `username`, `password`, `from` theo máy chủ SMTP thử nghiệm. Lỗi được ghi ở `var/helpdesk.log`. Bản demo hiện liên kết đặt lại mật khẩu một lần với hạn 30 phút.

## Xử lý lỗi

| Hiện tượng | Kiểm tra |
|---|---|
| `localhost:3000` từ chối kết nối | Kiểm tra Apache đã chạy, có listener cổng 3000 và cổng chưa bị ứng dụng khác chiếm. Nếu dùng cấu hình mặc định, mở cổng 80. |
| Trang Helpdesk trả về 404 | Kiểm tra `C:\xampp\htdocs\helpdesk\index.php` hoặc cấu hình Alias nếu dự án nằm ngoài `htdocs`. |
| phpMyAdmin không thấy dữ liệu | Đối chiếu cổng database của phpMyAdmin với DSN rồi chọn đúng `helpdesk` hoặc `helpdesk_demo`. Mở **tickets → Duyệt** để xem bản ghi. |
| Helpdesk báo lỗi database | Kiểm tra MySQL đang chạy và DSN, tài khoản, mật khẩu, tên database khớp với phpMyAdmin. Xem thêm `var/helpdesk.log`. |
| Google báo lỗi hoặc không hiện | Kiểm tra Client ID và origin. `localhost` và `127.0.0.1` là hai origin khác nhau. Với bản nâng cấp, kiểm tra cột `users.google_subject`. |
| Không thấy cảnh báo khẩn | Kiểm tra `event_scheduler`, sự kiện trong đúng database và có tài khoản Trưởng nhóm đang hoạt động. |
| Trợ lý chỉ trả hướng dẫn có sẵn | Kiểm tra Ollama đã chạy trên `127.0.0.1:11434`, `ollama list` có đúng tên mô hình, `chat_model` đã khai báo và PHP đã bật `curl`. Các câu hỏi về quy trình và mã ticket vẫn dùng nguồn dữ liệu của Helpdesk. |
| Nút micro không xuất hiện | Dùng trình duyệt hỗ trợ nhận dạng giọng nói trên localhost hoặc HTTPS. Nếu thiết bị không hỗ trợ, vẫn có thể nhập bằng bàn phím. |

## Kiểm thử

Chạy `python tests/acceptance.py <URL-index.php-của-bản-kiểm-thử>` trên một bản chạy riêng trỏ tới database kiểm thử. Bộ kiểm thử tạo và thay đổi dữ liệu. Các kiểm tra trợ lý gồm phiên đăng nhập, vai trò, CSRF, giới hạn gửi và quyền xem ticket, chạy được khi Ollama tắt. Để thử AI, cấu hình mô hình rồi hỏi một tình huống cần làm rõ, như “Phần mềm kế toán tự thoát khi xuất báo cáo, mình nên làm gì?”. Với kiểm thử hiệu năng, nhập `tests/seed-load.sql` vào database kiểm thử rồi chạy với cờ `--performance`.
