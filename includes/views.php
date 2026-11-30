<?php
declare(strict_types=1);

require __DIR__ . '/views_ticket.php';
require dirname(__DIR__) . '/admin/views.php';
require dirname(__DIR__) . '/agent/views.php';
require dirname(__DIR__) . '/customer/views.php';

function brandLink(string $page): void
{
    ?>
    <a class="brand" href="<?= h(url($page)) ?>">
      <img class="brand-mark" src="<?= h(basePath()) ?>/assets/helpdesk-mark.png" width="38" height="38" alt="">
      <span>Helpdesk</span>
    </a>
    <?php
}

function navigation(string $role): array
{
    return match ($role) {
        'customer'=>['tickets'=>'Ticket của tôi','new'=>'Tạo yêu cầu'],
        'agent'=>['queue'=>'Hàng đợi','all'=>'Tất cả yêu cầu','dashboard'=>'Tổng quan'],
        'lead'=>['dashboard'=>'Tổng quan','all'=>'Tất cả yêu cầu','report'=>'Hiệu suất'],
        default=>['dashboard'=>'Tổng quan','all'=>'Tất cả yêu cầu','report'=>'Hiệu suất','admin'=>'Quản trị','users'=>'Người dùng','categories'=>'Danh mục','sla'=>'SLA'],
    };
}

function notificationList(array $actor, int $limit): array
{
    [$visibility,$values]=visibleTickets($actor);
    $parameters=array_merge([(int)$actor['id']],$values);
    $source=' FROM notifications n JOIN tickets t ON t.id=n.ticket_id WHERE n.user_id=? AND '.$visibility;
    return [
        'unread'=>(int)sql('SELECT COUNT(*)'.$source.' AND n.is_read=0',$parameters)->fetchColumn(),
        'items'=>sql('SELECT n.id,n.message,n.created_at,n.is_read'.$source.' ORDER BY n.created_at DESC,n.id DESC LIMIT ?',array_merge($parameters,[$limit]))->fetchAll(),
    ];
}

function notificationItems(array $items): void
{
    if (!$items) {
        echo '<p class="muted">Bạn chưa có thông báo.</p>';
        return;
    }
    foreach ($items as $item): ?>
      <form method="post" action="<?= h(url('notice',['id'=>$item['id']])) ?>" class="notice-item<?= $item['is_read'] ? '' : ' unread' ?>">
        <?= csrfField() ?><button type="submit"><span><?= h($item['message']) ?></span><time><?= h(formatDate($item['created_at'])) ?></time></button>
      </form>
    <?php endforeach;
}

function fieldError(array $errors, string $field): void
{
    if (isset($errors[$field])) {
        echo '<div class="field-error" role="alert">' . h($errors[$field]) . '</div>';
    }
}

function textField(string $name, string $label, array $errors, string $value='', string $type='text', array $attributes=[]): void
{
    echo '<label class="form-field"><span>'.h($label).'</span><input class="form-control" name="'.h($name).'" type="'.h($type).'" value="'.h($value).'"';
    foreach ($attributes as $key=>$setting) {
        echo ' '.h($key).'="'.h($setting).'"';
    }
    echo isset($errors[$name]) ? ' aria-invalid="true">' : '>';
    fieldError($errors,$name);
    echo '</label>';
}

function selectField(string $name, string $label, array $items, string $value, array $errors=[]): void
{
    echo '<label class="form-field"><span>'.h($label).'</span><select class="form-select" name="'.h($name).'">'.options($items,$value).'</select>';
    fieldError($errors,$name);
    echo '</label>';
}

function textareaField(string $name, string $label, array $errors, string $value='', int $rows=4): void
{
    echo '<label class="form-field"><span>'.h($label).'</span><textarea class="form-control" name="'.h($name).'" rows="'.$rows.'">'.h($value).'</textarea>';
    fieldError($errors,$name);
    echo '</label>';
}

function heading(string $title, string $description='', string $action='', string $label=''): void
{
    echo '<div class="page-heading" data-enter><div><h1>'.h($title).'</h1>';
    if ($description!=='') {
        echo '<p>'.h($description).'</p>';
    }
    echo '</div>';
    if ($action!=='') {
        echo '<a class="btn btn-primary" href="'.h($action).'">'.h($label).'</a>';
    }
    echo '</div>';
}

function render(string $page, ?array $actor, int $id, array $view, array $errors, array $alerts): void
{
    switch ($page) {
        case 'login': case 'register': case 'forgot': case 'reset': case 'profile':
            authView($page,$actor,$view,$errors);
            return;
        case 'tickets': case 'all': case 'queue':
            ticketListView($page,$actor);
            return;
        case 'new':
            createView($errors);
            return;
        case 'ticket':
            detailView($id,$actor,$errors);
            return;
        case 'users': case 'categories': case 'sla':
            managementView($page,$actor,$errors);
            return;
        case 'dashboard':
            dashboardView($actor);
            return;
        case 'admin':
            adminHomeView();
            return;
        case 'report':
            reportView();
            return;
        case 'notifications':
            heading('Thông báo');
            echo '<section class="panel">';
            notificationItems($alerts['items']);
            echo '</section>';
    }
}

function authView(string $page, ?array $actor, array $view, array $errors): void
{
    $titles=['login'=>'Đăng nhập','register'=>'Tạo tài khoản','forgot'=>'Quên mật khẩu','reset'=>'Đặt lại mật khẩu','profile'=>'Hồ sơ của bạn'];
    $button=['login'=>'Đăng nhập','register'=>'Đăng ký','forgot'=>'Tạo liên kết đặt lại','reset'=>'Lưu mật khẩu mới','profile'=>'Đổi mật khẩu'];
    $intro=['login'=>'Đăng nhập để gửi, theo dõi và xử lý yêu cầu hỗ trợ.','register'=>'Tạo tài khoản khách hàng để gửi yêu cầu hỗ trợ.','forgot'=>'Nhập email tài khoản của bạn.','reset'=>'Chọn mật khẩu mới cho tài khoản.','profile'=>'Cập nhật bảo mật tài khoản.'];
    ?>
    <?php if ($page!=='profile'): ?>
    <div class="auth-layout">
      <section class="auth-intro" aria-labelledby="auth-intro-title">
        <div class="auth-intro-copy">
          <h2 id="auth-intro-title">Trung tâm<br> hỗ trợ Helpdesk</h2>
          <p>Gửi yêu cầu và theo dõi tiến độ xử lý tại một nơi.</p>
        </div>
        <div class="auth-art" aria-hidden="true">
          <div class="auth-art-ring auth-art-ring-outer"></div>
          <div class="auth-art-ring auth-art-ring-inner"></div>
          <div class="auth-art-tile"><img src="<?= h(basePath()) ?>/assets/helpdesk-mark.png" width="96" height="96" alt=""></div>
        </div>
      </section>
    <?php endif; ?>
    <section class="panel auth-panel<?= $page==='profile' ? ' profile-panel' : '' ?>">
      <?php heading($titles[$page],$intro[$page]); ?>
      <?php if ($page==='profile'): ?><div class="profile-info"><strong><?= h($actor['full_name']) ?></strong><span><?= h($actor['email']) ?> · <?= h(ROLES[$actor['role']]) ?></span></div><?php endif; ?>
      <?php if (!empty($view['reset_requested'])): ?>
        <div class="notice" role="status">Yêu cầu đặt lại mật khẩu đã được tiếp nhận.
          <?php if (isset($view['reset_link'])): ?><a href="<?= h($view['reset_link']) ?>">Mở liên kết đặt lại mật khẩu</a><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php fieldError($errors,'login'); ?>
      <form method="post" class="form-stack">
        <?= csrfField() ?>
        <?php
        if ($page==='register') {
            textField('full_name','Họ và tên',$errors,posted('full_name'),'text',['autocomplete'=>'name','maxlength'=>100]);
        }
        if (in_array($page,['login','register','forgot'],true)) {
            textField('email','Email',$errors,posted('email'),'email',['autocomplete'=>'email','maxlength'=>150]);
        }
        if ($page==='profile') {
            authPasswordField('current','Mật khẩu hiện tại',$errors,'current-password');
        }
        if ($page!=='forgot') {
            authPasswordField('password',in_array($page,['reset','profile'],true) ? 'Mật khẩu mới' : 'Mật khẩu',$errors,
                $page==='login' ? 'current-password' : 'new-password');
        }
        if (in_array($page,['register','reset','profile'],true)) {
            authPasswordField('confirm','Xác nhận mật khẩu',$errors,'new-password');
        }
        ?>
        <button class="btn btn-primary" type="submit"><?= h($button[$page]) ?></button>
      </form>
      <?php if ($page==='login'): ?>
        <div class="auth-links"><a href="<?= h(url('forgot')) ?>">Quên mật khẩu?</a><a href="<?= h(url('register')) ?>">Tạo tài khoản</a></div>
      <?php elseif ($page!=='profile'): ?>
        <div class="auth-links"><a href="<?= h(url('login')) ?>">Quay lại đăng nhập</a></div>
      <?php endif; ?>
    </section>
    <?php if ($page!=='profile'): ?></div><?php endif; ?>
    <?php
}

function authPasswordField(string $name, string $label, array $errors, string $autocomplete): void
{
    $id='auth-'.$name;
    ?>
    <div class="form-field">
      <label for="<?= h($id) ?>"><?= h($label) ?></label>
      <div class="auth-password">
        <input class="form-control" id="<?= h($id) ?>" name="<?= h($name) ?>" type="password" autocomplete="<?= h($autocomplete) ?>"<?= isset($errors[$name]) ? ' aria-invalid="true"' : '' ?>>
        <button type="button" class="password-toggle" data-password-toggle aria-controls="<?= h($id) ?>" aria-pressed="false" hidden>Hiện</button>
      </div>
      <?php fieldError($errors,$name); ?>
    </div>
    <?php
}
