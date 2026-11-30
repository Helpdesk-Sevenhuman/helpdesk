USE helpdesk;

INSERT INTO users (full_name,email,password_hash,role)
SELECT 'Khách demo','guest@helpdesk.test','$2y$10$EZDXjN8eMi2ReOnm0H3GKeVYUmOvxraoUp64rxVj76GtLO17P6TXS','customer'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email='guest@helpdesk.test');
