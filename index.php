<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/google_auth.php';
require __DIR__ . '/includes/tickets.php';
require __DIR__ . '/includes/management.php';
require __DIR__ . '/includes/views.php';

if (input('page', $_GET) === 'assistant') {
    require __DIR__ . '/includes/chat.php';
    serveHelpdeskChat();
}

$page=input('page',$_GET,'home');
$id=number(input('id',$_GET));
$guest=['login','register','forgot','reset'];
$pages=[
    'login'=>'Đăng nhập','register'=>'Đăng ký','forgot'=>'Quên mật khẩu','reset'=>'Đặt lại mật khẩu',
    'profile'=>'Hồ sơ','tickets'=>'Ticket của tôi','all'=>'Tất cả yêu cầu','queue'=>'Hàng đợi',
    'new'=>'Tạo yêu cầu','ticket'=>'Chi tiết yêu cầu','dashboard'=>'Tổng quan','admin'=>'Quản trị','users'=>'Người dùng',
    'categories'=>'Danh mục','sla'=>'Cấu hình SLA','report'=>'Hiệu suất nhân viên','notifications'=>'Thông báo',
];
$access=[
    'tickets'=>['customer'],'all'=>['agent','lead','admin'],'queue'=>['agent'],'new'=>['customer'],
    'dashboard'=>['agent','lead','admin'],'admin'=>['admin'],'users'=>['admin'],'categories'=>['admin'],'sla'=>['admin'],
    'report'=>['lead','admin'],'csv'=>['lead','admin'],
];
$actor=null;
$alerts=[];
$errors=[];
$view=[];
$title=$pages[$page]??'Helpdesk';
$body='';
$level=ob_get_level();
try {
    if ($page==='home') {
        $actor=user();
        go($actor ? landing($actor['role']) : 'login');
    }
    $special=['logout','download','notice','csv','avatar'];
    if (!isset($pages[$page]) && !in_array($page,$special,true)) {
        fail(404,'Không tìm thấy trang.');
    }
    if (!in_array($page,$guest,true)) {
        $actor=requireRole();
        if (isset($access[$page]) && !in_array($actor['role'],$access[$page],true)) {
            fail(403,'Không có quyền truy cập');
        }
    } elseif ($page!=='reset' && ($known=user())) {
        go(landing($known['role']));
    }
    $post=$_SERVER['REQUEST_METHOD']==='POST';
    if ($post && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH']??0)>0) {
        fail(413,'Dung lượng gửi vượt giới hạn máy chủ.');
    }
    if ($post && !hash_equals(csrf(),posted('csrf'))) {
        fail(403,'Biểu mẫu đã hết hiệu lực. Vui lòng tải lại trang.');
    }
    if (in_array($page,['logout','notice'],true) && !$post) {
        fail(405,'Phương thức không được hỗ trợ.');
    }
    if ($page==='avatar') {
        if (!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) {
            fail(405,'Phương thức không được hỗ trợ.');
        }
        showAvatar((int)$actor['id']);
    }
    if ($page==='download') {
        downloadFile($id,$actor);
    }
    if ($page==='csv') {
        reportCsv();
    }
    if ($page==='reset' && !$post && !validReset(input('token',$_GET))) {
        fail(400,'Liên kết không còn hiệu lực');
    }
    if ($post) {
        try {
            match ($page) {
                'login','register','forgot','reset','logout','profile'=>authPost($page,$view),
                'new'=>createTicket($actor),
                'ticket'=>ticketPost($id,$actor),
                'users','categories','sla'=>adminPost($page,$actor),
                'notice'=>openNotification($id,$actor),
                default=>fail(405,'Phương thức không được hỗ trợ.'),
            };
        } catch (InvalidForm $invalid) {
            $errors=$invalid->fields;
            http_response_code(422);
        }
    }
    if ($actor) {
        notifySla($actor);
        $alerts=notificationList($actor,$page==='notifications' ? 100 : 8);
    }
    ob_start();
    render($page,$actor,$id,$view,$errors,$alerts);
    $body=ob_get_clean();
} catch (Throwable $error) {
    while (ob_get_level()>$level) {
        ob_end_clean();
    }
    if ($error instanceof HttpError) {
        http_response_code($error->getCode());
        $message=$error->getMessage();
    } else {
        http_response_code(500);
        logError($error);
        $message='Có lỗi, vui lòng thử lại';
    }
    $title=$message;
    $body='<section class="panel error-page"><h1>'.h($message).'</h1><a class="btn btn-primary" href="'.h(url($actor ? landing($actor['role']) : 'login')).'">Quay về trang chính</a></section>';
}

require __DIR__ . '/includes/header.php';
echo $body;
require __DIR__ . '/includes/footer.php';
