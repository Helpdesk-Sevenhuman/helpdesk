<?php
declare(strict_types=1);

function adminPost(string $page, array $actor): never
{
    $id=number(posted('id'));
    $action=posted('action');
    if ($page==='users') {
        if ($action==='active') {
            validate($id!==(int)$actor['id'] ? [] : ['account'=>'Bạn không thể khóa tài khoản của mình.']);
            if (!sql('UPDATE users SET is_active=?,reset_token=NULL,reset_expires=NULL WHERE id=?',[(int)(posted('active')==='1'),$id])->rowCount()
                && !sql('SELECT id FROM users WHERE id=?',[$id])->fetchColumn()) {
                fail(404,'Không tìm thấy tài khoản.');
            }
        } elseif ($action==='team_dispatch') {
            $enabled=posted('enabled');
            if (!in_array($enabled,['0','1'],true)) {
                fail(400,'Trạng thái phân công tự động không hợp lệ.');
            }
            sql('UPDATE dispatch_settings SET enabled=? WHERE id=1',[(int)$enabled]);
            flash($enabled==='1' ? 'Đã bật phân công tự động cho cả nhóm.' : 'Đã tạm dừng phân công tự động.');
            go('users');
        } elseif ($action==='save') {
            [$name,$email,$password]=accountFields(!$id);
            $role=posted('role');
            validate(isset(ROLES[$role]) && ($id || in_array($role,['agent','lead'],true)) ? [] : ['role'=>'Vai trò không hợp lệ.']);
            validate($id!==(int)$actor['id'] || $role==='admin' ? [] : ['role'=>'Bạn không thể đổi vai trò của mình.']);
            atomic(function () use ($id,$name,$email,$password,$role): void {
                if ($id) {
                    $hash=sql('SELECT password_hash FROM users WHERE id=? FOR UPDATE',[$id])->fetchColumn();
                    if ($hash===false) {
                        fail(404,'Không tìm thấy tài khoản.');
                    }
                    validate($role==='customer' || $hash!==GOOGLE_ONLY_PASSWORD || $password!==''
                        ? [] : ['password'=>'Đặt mật khẩu trước khi chuyển tài khoản Google sang vai trò nhân viên.']);
                }
                saveAccount($name,$email,$password,$role,$id);
            });
        } else {
            fail(400,'Thao tác không hợp lệ.');
        }
    } elseif ($page==='categories') {
        if ($action==='active') {
            if (!sql('UPDATE categories SET is_active=? WHERE id=?',[(int)(posted('active')==='1'),$id])->rowCount()
                && !sql('SELECT id FROM categories WHERE id=?',[$id])->fetchColumn()) {
                fail(404,'Không tìm thấy danh mục.');
            }
        } elseif ($action==='delete') {
            atomic(function () use ($id): void {
                if (!sql('SELECT id FROM categories WHERE id=? FOR UPDATE',[$id])->fetchColumn()) {
                    fail(404,'Không tìm thấy danh mục.');
                }
                $used=sql("SELECT EXISTS(SELECT 1 FROM tickets WHERE category_id=?)
                    OR EXISTS(SELECT 1 FROM ticket_history WHERE field='category' AND (old_value=? OR new_value=?))",
                    [$id,(string)$id,(string)$id])->fetchColumn();
                validate(!$used ? [] : ['category_delete'=>'Danh mục có trong ticket hoặc lịch sử. Hãy dùng Ẩn để ngừng sử dụng.']);
                sql('DELETE FROM categories WHERE id=?',[$id]);
            });
            flash('Đã xóa danh mục.');
            go($page);
        } elseif ($action==='save') {
            $name=posted('name');
            validate($name!=='' && mb_check_encoding($name,'UTF-8') && mb_strlen($name)<=100 ? [] : ['name'=>'Nhập tên từ 1 đến 100 ký tự.']);
            try {
                if (!$id) {
                    sql('INSERT INTO categories (name) VALUES (?)',[$name]);
                } elseif (!sql('UPDATE categories SET name=? WHERE id=?',[$name,$id])->rowCount()
                    && !sql('SELECT id FROM categories WHERE id=?',[$id])->fetchColumn()) {
                    fail(404,'Không tìm thấy danh mục.');
                }
            } catch (PDOException $error) {
                if ((int)($error->errorInfo[1]??0)===1062) {
                    validate(['name'=>'Danh mục đã tồn tại.']);
                }
                throw $error;
            }
        } else {
            fail(400,'Thao tác không hợp lệ.');
        }
    } else {
        $response=number(posted('response_hours'));
        $resolve=number(posted('resolve_hours'));
        validate($response>0 && $resolve>$response && $resolve<=2147483647 &&
            (new DateTimeImmutable())->modify('+' . $resolve . ' hours')->format('Y') <= 9999 && priorityFor($id) ? [] :
            ['sla'=>'Giờ phản hồi phải dương và giờ giải quyết phải lớn hơn giờ phản hồi.']);
        sql('UPDATE priorities SET response_hours=?,resolve_hours=? WHERE id=?',[$response,$resolve,$id]);
    }
    flash('Đã lưu thay đổi.');
    go($page);
}

function likeLiteral(string $value): string
{
    return '%' . str_replace(['!','%','_'],['!!','!%','!_'],$value) . '%';
}

function filterTickets(string $page, array $actor): array
{
    [$visibility,$values]=visibleTickets($actor);
    $where=[$visibility];
    $filters=[];
    foreach (['q','status','priority','category','assignee','from','to','sla','queue'] as $key) {
        $value=input($key,$_GET);
        if ($value!=='' && mb_check_encoding($value,'UTF-8')) {
            $filters[$key]=$value;
        }
    }
    if ($page==='queue') {
        $filters['queue']=($filters['queue']??'')==='unassigned' ? 'unassigned' : 'mine';
        if ($filters['queue']==='unassigned') {
            $where[]='t.assignee_id IS NULL';
        } else {
            $where[]='t.assignee_id=?';
            $values[]=(int)$actor['id'];
        }
        $counter=sql("SELECT COALESCE(SUM(assignee_id=?),0) AS mine,COALESCE(SUM(assignee_id IS NULL),0) AS unassigned FROM tickets",[(int)$actor['id']])->fetch();
    }
    if (isset($filters['q'])) {
        $search=likeLiteral(mb_substr($filters['q'],0,150));
        $where[]="(t.code LIKE ? ESCAPE '!' OR t.title LIKE ? ESCAPE '!' OR t.description LIKE ? ESCAPE '!')";
        array_push($values,$search,$search,$search);
    }
    if (isset(STATUSES[$filters['status']??''])) {
        $where[]='t.status=?';
        $values[]=$filters['status'];
    }
    foreach (['priority'=>'priority_id','category'=>'category_id','assignee'=>'assignee_id'] as $key=>$column) {
        $selected=number($filters[$key]??'');
        if ($selected) {
            $where[]='t.' . $column . '=?';
            $values[]=$selected;
        } elseif ($key==='assignee' && ($filters[$key]??'')==='none') {
            $where[]='t.assignee_id IS NULL';
        }
    }
    if ($from=dateFilter($filters['from']??'')) {
        $where[]='t.created_at>=?';
        $values[]=$from;
    }
    if ($to=dateFilter($filters['to']??'')) {
        $where[]='t.created_at<=?';
        $values[]=$to . ' 23:59:59';
    }
    if (($filters['sla']??'')==='overdue') {
        $where[]=OVERDUE;
    }
    $condition=implode(' AND ',$where);
    $size=$actor['role']==='customer' ? 10 : 20;
    $total=(int)sql('SELECT COUNT(*) FROM tickets t WHERE ' . $condition,$values)->fetchColumn();
    $pages=max(1,(int)ceil($total/$size));
    $current=min($pages,max(1,number(input('p',$_GET))));
    $sort=$page==='queue'
        ? "CASE WHEN t.status IN ('resolved','closed') THEN 1 ELSE 0 END,IF(t.first_response_at IS NULL,LEAST(t.sla_response_due,t.sla_resolve_due),t.sla_resolve_due),t.id"
        : 't.updated_at DESC,t.id DESC';
    $records=sql('SELECT t.*,c.name AS category,p.name AS priority,u.full_name AS assignee FROM tickets t
        JOIN categories c ON c.id=t.category_id JOIN priorities p ON p.id=t.priority_id
        LEFT JOIN users u ON u.id=t.assignee_id WHERE ' . $condition . ' ORDER BY ' . $sort . ' LIMIT ? OFFSET ?',
        array_merge($values,[$size,($current-1)*$size]))->fetchAll();
    return ['records'=>$records,'filters'=>$filters,'total'=>$total,'pages'=>$pages,'current'=>$current,'counter'=>$counter??[]];
}

function ticketDetail(int $id, array $actor): array
{
    $t=ticket($id,$actor);
    $comments=sql('SELECT c.*,u.full_name FROM ticket_comments c JOIN users u ON u.id=c.user_id WHERE c.ticket_id=?' .
        ($actor['role']==='customer' ? ' AND c.is_internal=0' : '') . ' ORDER BY c.created_at,c.id',[$id])->fetchAll();
    $files=sql('SELECT a.id,a.original_name,a.comment_id,a.size FROM ticket_attachments a LEFT JOIN ticket_comments c ON c.id=a.comment_id WHERE a.ticket_id=?' .
        ($actor['role']==='customer' ? ' AND COALESCE(c.is_internal,0)=0' : '') . ' ORDER BY a.id',[$id])->fetchAll();
    $byComment=[];
    foreach ($files as $file) {
        $byComment[(int)$file['comment_id']][]=$file;
    }
    $history=sql("SELECT h.*,u.full_name,old_user.full_name AS old_agent,new_user.full_name AS new_agent
        FROM ticket_history h LEFT JOIN users u ON u.id=h.user_id
        LEFT JOIN users old_user ON h.field='assignee' AND old_user.id=CAST(h.old_value AS UNSIGNED)
        LEFT JOIN users new_user ON h.field='assignee' AND new_user.id=CAST(h.new_value AS UNSIGNED)
        WHERE h.ticket_id=? ORDER BY h.created_at DESC,h.id DESC",[$id])->fetchAll();
    $rating=sql('SELECT stars,comment FROM ratings WHERE ticket_id=?',[$id])->fetch() ?: null;
    $timeline=[];
    foreach ($comments as $comment) {
        $timeline[]=$comment+['kind'=>'comment'];
    }
    foreach ($history as $entry) {
        $timeline[]=$entry+['kind'=>'history'];
    }
    usort($timeline,fn($a,$b)=>[$a['created_at'],$a['kind']==='history'?0:1,$a['id']]<=>[$b['created_at'],$b['kind']==='history'?0:1,$b['id']]);
    return compact('t','comments','byComment','history','rating','timeline');
}

function notifySla(array $actor): void
{
    if (!in_array($actor['role'],['agent','lead','admin'],true)) {
        return;
    }
    [$visible,$values]=visibleTickets($actor);
    if ($actor['role']==='agent') {
        $visible='t.assignee_id=?';
    }
    foreach ([['response','phản hồi',RESPONSE_OPEN],['resolve','giải quyết',RESOLUTION_OPEN]] as [$type,$label,$open]) {
        $due='t.sla_' . $type . '_due';
        $prefix="CONCAT(ctx.recipient, ':', t.id, ':', ctx.kind, ':')";
        $key="CONCAT($prefix, DATE_FORMAT($due, '%Y%m%d%H%i%s'))";
        $legacyKey="CONCAT($prefix, NULLIF(UNIX_TIMESTAMP($due),0))";
        sql("INSERT INTO notifications (user_id,ticket_id,message,sla_key)
            SELECT ctx.recipient,t.id,CONCAT(t.code, ' sắp hết hạn ', ?),$key
            FROM tickets t CROSS JOIN (SELECT ? AS recipient, ? AS kind) ctx
            LEFT JOIN notifications existing ON existing.sla_key=$key
            LEFT JOIN notifications legacy ON legacy.sla_key=$legacyKey
            WHERE $visible AND $open AND $due>=NOW() AND existing.id IS NULL AND legacy.id IS NULL
            AND TIMESTAMPDIFF(SECOND,NOW(),$due)*4<TIMESTAMPDIFF(SECOND,t.created_at,$due)
            ON DUPLICATE KEY UPDATE sla_key=VALUES(sla_key)",array_merge([$label,(int)$actor['id'],$type],$values));
    }
}

function openNotification(int $id, array $actor): never
{
    $notice=sql('SELECT ticket_id FROM notifications WHERE id=? AND user_id=?',[$id,(int)$actor['id']])->fetch();
    if (!$notice) {
        fail(404,'Không tìm thấy thông báo.');
    }
    $ticketId=(int)$notice['ticket_id'];
    ticket($ticketId,$actor);
    sql('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?',[$id,(int)$actor['id']]);
    go('ticket',['id'=>$ticketId]);
}

function dashboard(array $actor): array
{
    $range=input('days',$_GET)==='7' ? 7 : 30;
    $days=$range-1;
    $scope=$actor['role']==='agent' ? 't.assignee_id=?' : '1=1';
    $scopeParams=$actor['role']==='agent' ? [(int)$actor['id']] : [];
    $period='t.created_at>=DATE_SUB(CURDATE(),INTERVAL ? DAY)';
    $where=$period . ' AND ' . $scope;
    $params=[$days,...$scopeParams];
    $stats=sql("SELECT
        COUNT(CASE WHEN t.status NOT IN ('resolved','closed') THEN 1 END) AS opened,
        COUNT(CASE WHEN t.status='new' THEN 1 END) AS fresh,
        COUNT(CASE WHEN " . OVERDUE . " THEN 1 END) AS overdue,
        COUNT(CASE WHEN t.resolved_at>=CURDATE() AND t.resolved_at<CURDATE()+INTERVAL 1 DAY THEN 1 END) AS today,
        ROUND(AVG(CASE WHEN $period THEN r.stars END),2) AS satisfaction
        FROM tickets t LEFT JOIN ratings r ON r.ticket_id=t.id WHERE " . $scope,$params)->fetch();
    $statuses=sql('SELECT t.status,COUNT(*) FROM tickets t WHERE ' . $where . ' GROUP BY t.status',$params)->fetchAll(PDO::FETCH_KEY_PAIR);
    $categories=sql('SELECT c.name,COUNT(*) FROM tickets t JOIN categories c ON c.id=t.category_id WHERE ' . $where . ' GROUP BY c.id,c.name ORDER BY c.id',$params)->fetchAll(PDO::FETCH_KEY_PAIR);
    $recent=sql('SELECT t.id,t.code,t.title,t.status,t.updated_at FROM tickets t WHERE ' . $where . ' ORDER BY t.updated_at DESC,t.id DESC LIMIT 5',$params)->fetchAll();
    return compact('range','stats','statuses','categories','recent');
}

function report(): array
{
    return sql("SELECT u.full_name, COUNT(t.id) AS assigned, COUNT(t.resolved_at) AS resolved,
        ROUND(AVG(TIMESTAMPDIFF(SECOND,t.created_at,t.resolved_at))/3600,2) AS hours,
        ROUND(100*SUM(CASE WHEN t.resolved_at IS NOT NULL AND t.resolved_at<=t.sla_resolve_due AND t.first_response_at<=t.sla_response_due THEN 1 ELSE 0 END)/NULLIF(COUNT(t.resolved_at),0),1) AS sla,
        ROUND(AVG(r.stars),2) AS satisfaction
        FROM users u LEFT JOIN tickets t ON t.assignee_id=u.id LEFT JOIN ratings r ON r.ticket_id=t.id
        WHERE u.role='agent' GROUP BY u.id,u.full_name ORDER BY u.full_name,u.id")->fetchAll();
}

function reportCsv(): never
{
    $rows=report();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="hieu-suat-agent.csv"');
    $stream=fopen('php://output','wb');
    fwrite($stream,"\xEF\xBB\xBF");
    fputcsv($stream,['Nhân viên','Được giao','Đã giải quyết','Giờ xử lý trung bình','Tỷ lệ đạt SLA (%)','Điểm hài lòng'],',','"','');
    foreach ($rows as $row) {
        if (preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$row['full_name'])) {
            $row['full_name']="'".$row['full_name'];
        }
        fputcsv($stream,array_values($row),',','"','');
    }
    fclose($stream);
    exit;
}
