USE helpdesk;

CREATE TEMPORARY TABLE load_digits (n INT UNSIGNED PRIMARY KEY);
INSERT INTO load_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9);

START TRANSACTION;
INSERT INTO tickets (code,customer_id,category_id,priority_id,title,description,created_at,sla_response_due,sla_resolve_due)
SELECT CONCAT('load-', a.n + b.n*10 + c.n*100), u.id, 1, 4,
    CONCAT('Yêu cầu kiểm thử tải ',a.n + b.n*10 + c.n*100),
    'Dữ liệu giả lập phục vụ kiểm thử hiệu năng.',
    NOW(), DATE_ADD(NOW(),INTERVAL 24 HOUR), DATE_ADD(NOW(),INTERVAL 120 HOUR)
FROM load_digits a CROSS JOIN load_digits b CROSS JOIN load_digits c
JOIN users u ON u.email='customer1@helpdesk.test';
UPDATE tickets SET code=CONCAT('HD-',LPAD(id,6,'0')),updated_at=updated_at WHERE code LIKE 'load-%';
COMMIT;
DROP TEMPORARY TABLE load_digits;
