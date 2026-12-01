<?php
declare(strict_types=1);

const RESPONSE_OPEN = "t.first_response_at IS NULL AND t.status NOT IN ('resolved','closed')";
const RESOLUTION_OPEN = "t.status NOT IN ('resolved','closed')";
const OVERDUE = '((' . RESPONSE_OPEN . ' AND t.sla_response_due<NOW()) OR (' . RESOLUTION_OPEN . ' AND t.sla_resolve_due<NOW()))';
const TEAM_DISPATCH_START = '07:00:00';
const TEAM_DISPATCH_END = '21:00:00';

function visibleTickets(array $actor): array
{
    return match ($actor['role']) {
        'customer'=>['t.customer_id=?',[(int)$actor['id']]],
        'agent'=>['(t.assignee_id=? OR t.assignee_id IS NULL)',[(int)$actor['id']]],
        default=>['1=1',[]],
    };
}

function ticket(int $id, array $actor, bool $lock = false, bool $claim = false): array
{
    $record = sql('SELECT * FROM tickets WHERE id=?' . ($lock ? ' FOR UPDATE' : ''),[$id])->fetch();
    if (!$record) {
        fail(404,'Không tìm thấy yêu cầu.');
    }
    if ($claim && $actor['role']==='agent' && $record['assignee_id']!==null && (int)$record['assignee_id']!==(int)$actor['id']) {
        fail(409,'Ticket đã có người nhận');
    }
    if (($actor['role']==='customer' && (int)$record['customer_id']!==(int)$actor['id']) ||
        ($actor['role']==='agent' && $record['assignee_id']!==null && (int)$record['assignee_id']!==(int)$actor['id'])) {
        fail(403,'Không có quyền truy cập');
    }
    return $record;
}

function catalog(bool $active = true): array
{
    return sql('SELECT id,name FROM categories' . ($active ? ' WHERE is_active=1' : '') . ' ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function priorities(): array
{
    return sql('SELECT id,name FROM priorities ORDER BY level')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function agents(): array
{
    return sql("SELECT u.id,u.full_name,COUNT(t.id) AS open_count FROM users u LEFT JOIN tickets t ON t.assignee_id=u.id AND t.status NOT IN ('resolved','closed') WHERE u.role='agent' AND u.is_active=1 GROUP BY u.id,u.full_name ORDER BY u.full_name,u.id")->fetchAll();
}

function teamDispatchEnabled(): bool
{
    return (bool)sql('SELECT enabled FROM dispatch_settings WHERE id=1')->fetchColumn();
}

function teamDispatchWithinHours(string $time): bool
{
    return $time>=TEAM_DISPATCH_START && $time<TEAM_DISPATCH_END;
}

function dispatchAgent(string $created): ?int
{
    if (!teamDispatchWithinHours(substr($created,11,8)) || !teamDispatchEnabled()) {
        return null;
    }
    $eligible=sql("SELECT id FROM users WHERE role='agent' AND is_active=1 ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
    if (!$eligible) {
        return null;
    }
    $placeholders=implode(',',array_fill(0,count($eligible),'?'));
    return (int)sql("SELECT u.id FROM users u LEFT JOIN tickets t ON t.assignee_id=u.id AND " . RESOLUTION_OPEN . "
        WHERE u.id IN ($placeholders) GROUP BY u.id ORDER BY COUNT(t.id),u.id LIMIT 1",$eligible)->fetchColumn();
}

function history(int $ticketId, ?int $actor, string $field, ?string $old, ?string $new): void
{
    sql('INSERT INTO ticket_history (ticket_id,user_id,field,old_value,new_value) VALUES (?,?,?,?,?)',[$ticketId,$actor,$field,$old,$new]);
}

function tell(array $recipients, int $id, string $message, ?int $actor = null): void
{
    foreach (array_unique($recipients) as $recipient) {
        if ($recipient && (int)$recipient !== $actor) {
            sql('INSERT INTO notifications (user_id,ticket_id,message) SELECT id,?,? FROM users WHERE id=? AND is_active=1',[$id,$message,(int)$recipient]);
        }
    }
}

function leads(): array
{
    return sql("SELECT id FROM users WHERE role='lead' AND is_active=1")->fetchAll(PDO::FETCH_COLUMN);
}

function priorityFor(int $id): array
{
    return sql('SELECT id,name,level,response_hours,resolve_hours FROM priorities WHERE id=?',[$id])->fetch() ?: [];
}

function deadlines(string $created, array $priority): array
{
    $from = new DateTimeImmutable($created);
    return array_map(fn($hours)=>$from->modify('+' . $hours . ' hours')->format('Y-m-d H:i:s'),
        [$priority['response_hours'],$priority['resolve_hours']]);
}

function allowedTransitions(array $ticket, array $actor): array
{
    $role = $actor['role'];
    $assigned = $role === 'agent' && (int)$ticket['assignee_id'] === (int)$actor['id'];
    $mayWork = $assigned || $role === 'lead';
    return match ($ticket['status']) {
        'new'=>$mayWork && $ticket['assignee_id'] ? ['in_progress'] : [],
        'in_progress'=>$mayWork ? ['waiting','resolved'] : [],
        'waiting'=>$assigned ? ['in_progress'] : [],
        'resolved'=>match ($role) {
            'customer'=>array_merge(['closed'], $ticket['resolved_at'] && time() <= strtotime('+7 days',strtotime($ticket['resolved_at'])) ? ['in_progress'] : []),
            'lead','admin'=>['closed'],
            default=>[],
        },
        default=>[],
    };
}

function changeStatus(array $ticket, string $to, ?int $actor, string $note = '', ?int $initiator = null): void
{
    $id = (int)$ticket['id'];
    $from = $ticket['status'];
    sql("UPDATE tickets SET status=?,updated_at=NOW(),
        first_response_at=IF(?='new',COALESCE(first_response_at,NOW()),first_response_at),
        resolved_at=CASE WHEN ?='resolved' THEN NOW() WHEN ?='resolved' AND ?='in_progress' THEN NULL ELSE resolved_at END,
        closed_at=IF(?='closed',NOW(),closed_at) WHERE id=?",
        [$to,$from,$to,$from,$to,$to,$id]);
    history($id,$actor,'status',$from,$to);
    if ($note !== '' && $to !== 'closed') {
        sql('INSERT INTO ticket_comments (ticket_id,user_id,body,is_internal) VALUES (?,?,?,0)',[$id,$actor,$note]);
    }
    $message=$ticket['code'] . ' chuyển sang ' . STATUSES[$to] . '.';
    $customerMessage=match ($to) {
        'waiting'=>'Yêu cầu ' . $ticket['code'] . ' cần bạn bổ sung thông tin.',
        'resolved'=>'Yêu cầu ' . $ticket['code'] . ' đã có giải pháp. Vui lòng kiểm tra kết quả.',
        default=>$message,
    };
    tell([$ticket['assignee_id']],$id,$message,$initiator??$actor);
    tell([$ticket['customer_id']],$id,$customerMessage,$initiator??$actor);
}

function uploadedFiles(): array
{
    if (!isset($_FILES['files']['error']) && !$_FILES) {
        return [];
    }
    $uploads = $_FILES['files'] ?? [];
    if (!is_array($uploads['error'] ?? null)) {
        validate(['files'=>'Tệp đính kèm không hợp lệ.']);
    }
    $allowed = [
        'jpg'=>['image/jpeg'],'png'=>['image/png'],'pdf'=>['application/pdf'],
        'txt'=>['text/plain','application/x-empty','inode/x-empty'],
        'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $files = [];
    $errors = [];
    foreach ($uploads['error'] as $index=>$error) {
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $original = $uploads['name'][$index] ?? '';
        $temp = $uploads['tmp_name'][$index] ?? '';
        if (!is_string($original) || !mb_check_encoding($original,'UTF-8') || !is_string($temp)) {
            validate(['files'=>'Tệp đính kèm không hợp lệ.']);
        }
        $name = basename(str_replace('\\','/',$original));
        $extension = pathinfo($name,PATHINFO_EXTENSION);
        $ext = strtolower($extension);
        $name = isset($allowed[$ext])
            ? mb_substr(pathinfo($name,PATHINFO_FILENAME),0,254-mb_strlen($extension)) . '.' . $extension
            : mb_substr($name,0,255);
        $size = $uploads['size'][$index] ?? 0;
        if ($error !== UPLOAD_ERR_OK || $size > 5242880 || !is_uploaded_file($temp)) {
            $errors[] = $name . ': tải lên thất bại hoặc vượt quá 5 MB.';
            continue;
        }
        $mime = $finfo->file($temp);
        $valid = in_array($mime,$allowed[$ext] ?? [],true);
        if ($valid && $ext === 'docx') {
            if (!class_exists(ZipArchive::class)) {
                $errors[] = 'Máy chủ chưa bật hỗ trợ tệp DOCX. Bạn có thể gửi PDF hoặc TXT.';
                continue;
            }
            $zip = new ZipArchive();
            $valid = $zip->open($temp,ZipArchive::RDONLY) === true;
            if ($valid) {
                $valid = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('word/document.xml') !== false;
                $zip->close();
            }
        }
        if (!$valid) {
            $errors[] = $name . ': định dạng tệp không được hỗ trợ.';
            continue;
        }
        $files[] = [$name,bin2hex(random_bytes(24)),$allowed[$ext][0],$size,$temp];
    }
    if (count($files) > 3) {
        $errors[] = 'Chỉ được đính kèm tối đa 3 tệp mỗi lần.';
    }
    validate($errors ? ['files'=>implode(' ',$errors)] : []);
    return $files;
}

function attach(array $files, int $id, ?int $comment, int $actor, array &$written): void
{
    global $config;
    foreach ($files as [$name,$stored,$mime,$size,$temp]) {
        $path = $config['uploads'] . '/' . $stored;
        if (!move_uploaded_file($temp,$path)) {
            throw new RuntimeException('Không ghi được tệp đính kèm.');
        }
        $written[] = $path;
        sql('INSERT INTO ticket_attachments (ticket_id,comment_id,original_name,stored_name,mime,size,uploaded_by) VALUES (?,?,?,?,?,?,?)',
            [$id,$comment,$name,$stored,$mime,$size,$actor]);
    }
}

function fileTransaction(callable $operation): mixed
{
    $written = [];
    try {
        return atomic(static function () use ($operation, &$written) { return $operation($written); });
    } catch (Throwable $error) {
        foreach ($written as $path) {
            if (!@unlink($path)) {
                logError('Không thể dọn tệp tải lên ' . basename($path));
            }
        }
        throw $error;
    }
}

function createTicket(array $actor): never
{
    $title=posted('title');
    $description=posted('description');
    $category=number(posted('category_id'));
    $priorityId=number(posted('priority_id'));
    $files=uploadedFiles();
    $errors=[];
    if (!mb_check_encoding($title,'UTF-8') || mb_strlen($title)<5 || mb_strlen($title)>150) {
        $errors['title']='Nhập tiêu đề từ 5 đến 150 ký tự.';
    }
    if ($description==='' || !mb_check_encoding($description,'UTF-8') || strlen($description)>65535) {
        $errors['description']='Nhập mô tả hợp lệ.';
    }
    sql('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $id=fileTransaction(function (array &$written) use ($actor,$title,$description,$category,$priorityId,$files,$errors) {
        $priority=priorityFor($priorityId);
        if (!$priority) {
            $errors['priority_id']='Chọn một mức ưu tiên.';
        }
        if (!sql('SELECT id FROM categories WHERE id=? AND is_active=1 FOR UPDATE',[$category])->fetchColumn()) {
            $errors['category_id']='Chọn một danh mục đang hoạt động.';
        }
        validate($errors);
        $created=sql('SELECT NOW()')->fetchColumn();
        [$response,$resolve]=deadlines($created,$priority);
        $assignee=dispatchAgent($created);
        $dispatchDue=$assignee===null && (int)$priority['level']===1
            ? (new DateTimeImmutable($created))->modify('+5 minutes')->format('Y-m-d H:i:s') : null;
        $uid=(int)$actor['id'];
        sql('INSERT INTO tickets (code,customer_id,assignee_id,category_id,priority_id,title,description,created_at,sla_response_due,sla_resolve_due,dispatch_due_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [bin2hex(random_bytes(6)),$uid,$assignee,$category,$priorityId,$title,$description,$created,$response,$resolve,$dispatchDue]);
        $id=(int)db()->lastInsertId();
        $code=sprintf('HD-%06d',$id);
        sql('UPDATE tickets SET code=? WHERE id=?',[$code,$id]);
        history($id,$uid,'created',null,$code);
        if ($assignee!==null) {
            history($id,null,'assignee',null,(string)$assignee);
            tell([$assignee],$id,'Bạn được tự động giao ' . $code . '.');
            tell([$uid],$id,'Yêu cầu ' . $code . ' đã có người xử lý.');
        }
        attach($files,$id,null,$uid,$written);
        tell(leads(),$id,'Yêu cầu mới ' . $code . '.',$uid);
        return $id;
    });
    flash('Đã gửi yêu cầu');
    go('ticket',['id'=>$id]);
}

function postComment(int $id, array $actor): void
{
    $body=posted('body');
    validate($body !== '' && mb_check_encoding($body,'UTF-8') && strlen($body)<=65535
        ? [] : ['body'=>'Nhập nội dung bình luận hợp lệ.']);
    $internal=posted('internal')==='1';
    if ($internal && $actor['role']==='customer') {
        fail(403,'Không có quyền truy cập');
    }
    $files=uploadedFiles();
    fileTransaction(function (array &$written) use ($id,$actor,$body,$internal,$files) {
        $t=ticket($id,$actor,true);
        if ($t['status']==='closed') {
            fail(403,'Yêu cầu đã đóng.');
        }
        $uid=(int)$actor['id'];
        sql('INSERT INTO ticket_comments (ticket_id,user_id,body,is_internal) VALUES (?,?,?,?)',[$id,$uid,$body,(int)$internal]);
        attach($files,$id,(int)db()->lastInsertId(),$uid,$written);
        sql('UPDATE tickets SET updated_at=NOW() WHERE id=?',[$id]);
        if ($internal) {
            return;
        }
        if ($actor['role']==='customer' && $t['status']==='waiting') {
            changeStatus($t,'in_progress',null,'',$uid);
            return;
        }
        $recipients = [$t['customer_id'],$t['assignee_id']];
        if (!$t['assignee_id'] && $actor['role']==='customer') {
            $recipients=array_merge($recipients,leads());
        }
        tell($recipients,$id,'Bình luận mới trên ' . $t['code'] . '.',$uid);
    });
}

function ticketPost(int $id, array $actor): never
{
    $action=posted('action');
    if ($action==='comment') {
        postComment($id,$actor);
    } else {
        $email=atomic(function () use ($id,$actor,$action) {
            $t=ticket($id,$actor,true,$action==='claim');
            $uid=(int)$actor['id'];
            switch ($action) {
                case 'status':
                    $to=posted('status');
                    if (!in_array($to,allowedTransitions($t,$actor),true)) {
                        fail(403,'Không có quyền chuyển sang trạng thái này.');
                    }
                    $note=$to==='closed' ? '' : posted('note');
                    $reason=match($to) {
                        'resolved'=>'Bắt buộc nhập giải pháp',
                        'waiting'=>'Nhập câu hỏi cho khách hàng.',
                        'in_progress'=>$t['status']==='resolved' ? 'Nhập lý do mở lại.' : '',
                        default=>'',
                    };
                    validate($reason!=='' && $note==='' ? ['note'=>$reason] : []);
                    validate(mb_check_encoding($note,'UTF-8') && strlen($note)<=65535
                        ? [] : ['note'=>'Nội dung không hợp lệ hoặc quá dài.']);
                    changeStatus($t,$to,$uid,$note);
                    return $to==='resolved' ? $t : null;
                case 'assign':
                case 'claim':
                    $claim=$action==='claim';
                    if ($t['status']==='closed' || ($claim ? $actor['role']!=='agent' || $t['status']!=='new' : !in_array($actor['role'],['lead','admin'],true))) {
                        fail(403,'Không có quyền phân công yêu cầu này.');
                    }
                    $assignee=$claim ? $uid : number(posted('assignee_id'));
                    validate(sql("SELECT id FROM users WHERE id=? AND is_active=1 AND role='agent' FOR UPDATE",[$assignee])->fetchColumn()
                        ? [] : ['assignee_id'=>'Chọn nhân viên hỗ trợ đang hoạt động.']);
                    if (!$claim && (int)$t['assignee_id']===$assignee) {
                        return null;
                    }
                    if (!sql('UPDATE tickets SET assignee_id=? WHERE id=?' . ($claim ? ' AND assignee_id IS NULL' : ''),[$assignee,$id])->rowCount()) {
                        fail(409,'Ticket đã có người nhận');
                    }
                    history($id,$uid,'assignee',$t['assignee_id']===null ? null : (string)$t['assignee_id'],(string)$assignee);
                    tell([$assignee],$id,'Bạn được giao ' . $t['code'] . '.',$uid);
                    tell([$t['customer_id']],$id,'Yêu cầu ' . $t['code'] . ($t['assignee_id']===null
                        ? ' đã có người xử lý.' : ' đã được chuyển sang người xử lý mới.'),$uid);
                    return null;
                case 'classify':
                    if ($t['status']==='closed' || !in_array($actor['role'],['lead','admin'],true)) {
                        fail(403,'Không có quyền cập nhật phân loại.');
                    }
                    $category=number(posted('category_id'));
                    $priority=priorityFor(number(posted('priority_id')));
                    validate($priority ? [] : ['priority_id'=>'Chọn một mức ưu tiên.']);
                    if ((int)$t['category_id']!==$category) {
                        validate(sql('SELECT id FROM categories WHERE id=? AND is_active=1 FOR UPDATE',[$category])->fetchColumn()
                            ? [] : ['category_id'=>'Chọn danh mục đang hoạt động.']);
                        sql('UPDATE tickets SET category_id=? WHERE id=?',[$category,$id]);
                        history($id,$uid,'category',(string)$t['category_id'],(string)$category);
                    }
                    if ((int)$t['priority_id']!==(int)$priority['id']) {
                        [$response,$resolve]=deadlines($t['created_at'],$priority);
                        $waitForDispatch=(int)$priority['level']===1 && $t['assignee_id']===null && $t['status']==='new';
                        sql('UPDATE tickets SET priority_id=?,sla_response_due=?,sla_resolve_due=?,
                            dispatch_due_at=IF(?,DATE_ADD(NOW(),INTERVAL 5 MINUTE),NULL) WHERE id=?',
                            [(int)$priority['id'],$response,$resolve,(int)$waitForDispatch,$id]);
                        history($id,$uid,'priority',(string)$t['priority_id'],(string)$priority['id']);
                    }
                    return null;
                case 'rate':
                    if ($actor['role']!=='customer' || !in_array($t['status'],['resolved','closed'],true)) {
                        fail(403,'Chưa thể đánh giá yêu cầu này.');
                    }
                    $stars=number(posted('stars'));
                    $note=posted('rating_comment');
                    validate($stars>=1 && $stars<=5 ? [] : ['stars'=>'Chọn từ 1 đến 5 sao.']);
                    validate(mb_check_encoding($note,'UTF-8') && strlen($note)<=65535
                        ? [] : ['rating_comment'=>'Nhận xét không hợp lệ hoặc quá dài.']);
                    if (sql('SELECT id FROM ratings WHERE ticket_id=?',[$id])->fetchColumn()) {
                        fail(409,'Yêu cầu đã được đánh giá.');
                    }
                    sql('INSERT INTO ratings (ticket_id,customer_id,stars,comment) VALUES (?,?,?,?)',[$id,$uid,$stars,$note==='' ? null : $note]);
                    return null;
                default:
                    fail(400,'Thao tác không hợp lệ.');
            }
        });
        if ($email) {
            sendResolution($email);
        }
    }
    flash('Đã cập nhật yêu cầu.');
    go('ticket',['id'=>$id]);
}

function downloadFile(int $id, array $actor): never
{
    global $config;
    $file=sql('SELECT a.*,c.is_internal FROM ticket_attachments a LEFT JOIN ticket_comments c ON c.id=a.comment_id WHERE a.id=?',[$id])->fetch();
    if (!$file) {
        fail(404,'Không tìm thấy tệp.');
    }
    ticket((int)$file['ticket_id'],$actor);
    if ($file['is_internal'] && $actor['role']==='customer') {
        fail(403,'Không có quyền truy cập');
    }
    $path=$config['uploads'] . '/' . $file['stored_name'];
    if (!is_file($path)) {
        fail(404,'Không tìm thấy tệp.');
    }
    session_write_close();
    $mime=$file['mime']==='application/zip' && strtolower(pathinfo($file['original_name'],PATHINFO_EXTENSION))==='docx'
        ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : $file['mime'];
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['original_name']));
    readfile($path);
    exit;
}

function slaLabel(array $t): array
{
    $done=in_array($t['status'],['resolved','closed'],true);
    if ($done) {
        $met=$t['first_response_at'] && $t['resolved_at'] && $t['first_response_at']<=$t['sla_response_due'] && $t['resolved_at']<=$t['sla_resolve_due'];
        return $met ? ['Đạt SLA','good'] : ['Vi phạm SLA','late'];
    }
    $deadlines=$t['first_response_at'] ? [$t['sla_resolve_due']] : [$t['sla_response_due'],$t['sla_resolve_due']];
    $now=time();
    $created=strtotime($t['created_at']);
    $soon=false;
    foreach ($deadlines as $value) {
        $due=strtotime($value);
        if ($now>$due) {
            return ['Quá hạn','late'];
        }
        $soon=$soon || $due-$now<($due-$created)/4;
    }
    return $soon ? ['Sắp hết hạn','soon'] : ['Đúng hạn','good'];
}

function sendResolution(array $ticket): void
{
    global $config;
    try {
        $autoload=dirname(__DIR__) . '/vendor/autoload.php';
        if (!$config['smtp'] || !is_file($autoload)) {
            logError('Chưa cấu hình SMTP cho ' . $ticket['code']);
            return;
        }
        require_once $autoload;
        $smtp=$config['smtp'];
        $address=sql('SELECT email,full_name FROM users WHERE id=?',[(int)$ticket['customer_id']])->fetch();
        $mail=new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host=$smtp['host'];
        $mail->SMTPAuth=true;
        $mail->Username=$smtp['username'];
        $mail->Password=$smtp['password'];
        $mail->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port=587;
        $mail->Timeout=8;
        $mail->CharSet='UTF-8';
        $mail->setFrom($smtp['from'],'Helpdesk');
        $mail->addAddress($address['email'],$address['full_name']);
        $mail->Subject='Đã giải quyết yêu cầu ' . $ticket['code'];
        $mail->Body='Xem yêu cầu ' . $ticket['code'] . ': ' . rtrim($config['app_url'],'/') . '/index.php?page=ticket&id=' . $ticket['id'];
        $mail->send();
    } catch (Throwable $error) {
        logError('Không gửi được email cho ' . $ticket['code'] . ' (' . get_class($error) . ')');
    }
}
