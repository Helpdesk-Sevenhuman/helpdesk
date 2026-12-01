SET SESSION time_zone = '+07:00';

CREATE EVENT IF NOT EXISTS helpdesk_urgent_dispatch_alerts
    ON SCHEDULE EVERY 30 SECOND
    DO INSERT INTO notifications (user_id,ticket_id,message,sla_key)
       SELECT u.id,t.id,CONCAT('Yêu cầu khẩn cấp ',t.code,' chưa có người nhận sau 5 phút.'),
              CONCAT(u.id,':',t.id,':dispatch')
       FROM tickets t
       JOIN users u ON u.role='lead' AND u.is_active=1
       WHERE t.status='new' AND t.assignee_id IS NULL AND t.dispatch_due_at<=NOW()
         AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.sla_key=CONCAT(u.id,':',t.id,':dispatch'))
       ON DUPLICATE KEY UPDATE sla_key=VALUES(sla_key);
