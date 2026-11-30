USE helpdesk;
START TRANSACTION;
SET @demo_hash='$2y$10$xoSvW5CEdLKBoMUKJK.IrO7vL1n100zkoYdvsp2h/R7FC24i.E.1S';

INSERT INTO users (full_name,email,password_hash,role) VALUES
    ('Nguyễn Minh An','lead@helpdesk.test',@demo_hash,'lead'),
    ('Trần Anh Chi','agent1@helpdesk.test',@demo_hash,'agent'),
    ('Phạm Đức Hải','agent2@helpdesk.test',@demo_hash,'agent'),
    ('Lê Thanh Vy','agent3@helpdesk.test',@demo_hash,'agent'),
    ('Nguyễn Hoàng Minh','customer1@helpdesk.test',@demo_hash,'customer'),
    ('Phan Hải Yến','customer2@helpdesk.test',@demo_hash,'customer'),
    ('Võ Minh Khang','customer3@helpdesk.test',@demo_hash,'customer'),
    ('Bùi Hương Giang','customer4@helpdesk.test',@demo_hash,'customer'),
    ('Đỗ Trọng Nhân','customer5@helpdesk.test',@demo_hash,'customer')
ON DUPLICATE KEY UPDATE email=VALUES(email);

CREATE TEMPORARY TABLE demo_tickets (seq INT PRIMARY KEY, title VARCHAR(150) NOT NULL, description TEXT NOT NULL);
INSERT INTO demo_tickets VALUES
    (1,'Máy in tầng 2 báo kẹt giấy','Máy in dùng chung dừng giữa chừng và hiển thị cảnh báo kẹt giấy.'),
    (2,'Không lưu được báo cáo tuần','Màn hình báo lỗi khi lưu bản báo cáo sau khi nhập số liệu.'),
    (3,'Mạng phòng họp chập chờn','Wi-Fi bị ngắt khi họp trực tuyến, nhất là vào buổi sáng.'),
    (4,'Không vào được tài khoản kế toán','Mật khẩu đúng nhưng hệ thống từ chối sau khi đổi máy.'),
    (5,'Cần thêm hướng dẫn sao lưu','Mong đội hỗ trợ hướng dẫn tự sao lưu tài liệu hằng tuần.'),
    (6,'Màn hình ngoài bị nhấp nháy','Sau khi kết nối HDMI, màn hình nhấp nháy vài giây một lần.'),
    (7,'Ứng dụng bị treo khi in hóa đơn','Ứng dụng dừng phản hồi khi chọn in nhiều hóa đơn.'),
    (8,'Không kết nối được VPN','VPN báo hết thời gian chờ khi làm việc từ nhà.'),
    (9,'Cần cấp lại quyền truy cập thư mục','Tài khoản mới chưa thấy thư mục chia sẻ của bộ phận.'),
    (10,'Yêu cầu cập nhật bộ cài','Nhóm cần bộ cài để chuẩn bị máy tính mới.'),
    (11,'Máy trạm không nhận bàn phím','Đã đổi cổng USB nhưng bàn phím vẫn không hoạt động.'),
    (12,'Không mở được tệp báo giá','Ứng dụng báo lỗi khi mở tệp từ thư mục dùng chung.'),
    (13,'Mạng tầng 3 mất kết nối','Các máy có dây cùng mất kết nối lúc 09:10.'),
    (14,'Tài khoản không nhận mã xác thực','Mã xác thực chưa đến sau nhiều lần yêu cầu.'),
    (15,'Cần kiểm tra cấu hình máy mới','Máy mới cần kiểm tra trước khi bàn giao cho nhân viên.'),
    (16,'Camera phòng họp không lên hình','Đã bật quyền camera nhưng chỉ thấy màn hình đen.'),
    (17,'Ứng dụng chậm khi tra cứu','Mỗi truy vấn mất hơn 20 giây vào giờ cao điểm.'),
    (18,'Wi-Fi khách không cấp địa chỉ','Thiết bị kết nối nhưng không truy cập được mạng.'),
    (19,'Cần mở lại tài khoản sau nghỉ phép','Tài khoản bị khóa sau thời gian nghỉ dài.'),
    (20,'Xin bổ sung máy cho buổi đào tạo','Buổi đào tạo cần thêm máy tính đã cài trình duyệt.'),
    (21,'Chuột không dây mất kết nối','Thiết bị ngắt liên tục dù đã thay pin mới.'),
    (22,'Lỗi đồng bộ lịch làm việc','Thay đổi trên máy tính chưa xuất hiện trên điện thoại.'),
    (23,'Truy cập nội bộ bị gián đoạn','Kết nối đến trang nội bộ ngắt nhiều lần trong ngày.'),
    (24,'Không thể đổi mật khẩu','Biểu mẫu không chấp nhận mật khẩu mới hợp lệ.'),
    (25,'Yêu cầu hỗ trợ cài máy chiếu','Cần kết nối máy chiếu với laptop cho buổi trình bày.'),
    (26,'Máy scan không tìm thấy máy tính','Phần mềm scan không phát hiện thiết bị trên mạng.'),
    (27,'Bản cập nhật không cài đặt được','Tiến trình dừng ở 80% và hiển thị mã lỗi.'),
    (28,'Máy khách nhận sai DNS','Chỉ máy khách này không phân giải được tên nội bộ.'),
    (29,'Không đăng nhập được cổng nhân viên','Tài khoản báo không tồn tại sau khi chuyển bộ phận.'),
    (30,'Xin hướng dẫn sử dụng bàn giao','Cần bản hướng dẫn chuẩn bị tài liệu bàn giao thiết bị.'),
    (31,'Micrô bị rè trên máy tính xách tay','Đầu vào thu âm có tiếng nhiễu khi tham gia cuộc gọi.'),
    (32,'Không thể xuất dữ liệu bảng tổng hợp','Ứng dụng báo không có quyền ghi khi xuất tệp.');

SET time_zone='+07:00';
INSERT INTO tickets (code,customer_id,assignee_id,category_id,priority_id,title,description,status,created_at,
    updated_at,sla_response_due,sla_resolve_due,first_response_at,resolved_at,closed_at)
SELECT CONCAT('demo-',d.seq),c.id,a.id,MOD(d.seq-1,5)+1,p.id,d.title,d.description,
    ELT(MOD(d.seq-1,5)+1,'new','in_progress','waiting','resolved','closed'),
    DATE_SUB(NOW(),INTERVAL d.seq*8 HOUR),DATE_SUB(NOW(),INTERVAL d.seq*2 HOUR),
    DATE_ADD(DATE_SUB(NOW(),INTERVAL d.seq*8 HOUR),INTERVAL p.response_hours HOUR),
    DATE_ADD(DATE_SUB(NOW(),INTERVAL d.seq*8 HOUR),INTERVAL p.resolve_hours HOUR),
    IF(MOD(d.seq-1,5)=0,NULL,DATE_ADD(DATE_SUB(NOW(),INTERVAL d.seq*8 HOUR),INTERVAL 1 HOUR)),
    IF(MOD(d.seq-1,5)<3,NULL,DATE_ADD(DATE_SUB(NOW(),INTERVAL d.seq*8 HOUR),INTERVAL IF(d.seq=4,31,11) HOUR)),
    IF(MOD(d.seq-1,5)=4,DATE_ADD(DATE_SUB(NOW(),INTERVAL d.seq*8 HOUR),INTERVAL 12 HOUR),NULL)
FROM demo_tickets d
JOIN priorities p ON p.id=MOD(d.seq-1,4)+1
JOIN users c ON c.email=CONCAT('customer',MOD(d.seq-1,5)+1,'@helpdesk.test')
LEFT JOIN users a ON MOD(d.seq-1,5)<>0 AND a.email=CONCAT('agent',MOD(d.seq-1,3)+1,'@helpdesk.test')
WHERE NOT EXISTS (SELECT 1 FROM tickets t WHERE t.title=d.title AND t.customer_id=c.id);

INSERT INTO ticket_history (ticket_id,user_id,field,new_value,created_at)
SELECT id,customer_id,'created',CONCAT('HD-',LPAD(id,6,'0')),created_at FROM tickets WHERE code LIKE 'demo-%';
INSERT INTO ticket_comments (ticket_id,user_id,body,is_internal,created_at)
SELECT id,assignee_id,'Đã kiểm tra yêu cầu và ghi nhận tình trạng.',0,first_response_at
FROM tickets WHERE code LIKE 'demo-%' AND first_response_at IS NOT NULL;
INSERT INTO ticket_comments (ticket_id,user_id,body,is_internal,created_at)
SELECT id,assignee_id,'Kiểm tra cấu hình trước khi liên hệ khách hàng.',1,first_response_at
FROM tickets WHERE code LIKE 'demo-%' AND status='waiting';
INSERT INTO ratings (ticket_id,customer_id,stars,comment,created_at)
SELECT id,customer_id,IF(MOD(id,2)=0,5,4),'Đã nhận được hỗ trợ.',resolved_at
FROM tickets WHERE code LIKE 'demo-%' AND status='closed';
UPDATE tickets SET code=CONCAT('HD-',LPAD(id,6,'0')),updated_at=updated_at WHERE code LIKE 'demo-%';
DROP TEMPORARY TABLE demo_tickets;
COMMIT;
