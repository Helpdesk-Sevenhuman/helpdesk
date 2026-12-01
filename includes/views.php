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
      <img class="brand-mark" src="<?= h(assetUrl('helpdesk-hd.svg')) ?>" width="38" height="38" alt="">
      <span>Helpdesk</span>
    </a>
    <?php
}

function accountAvatar(array $actor): void
{
    if (is_file(avatarPath((int)$actor['id']))) {
        echo '<span class="avatar account-avatar" aria-hidden="true"><img src="'.h(url('avatar')).'" alt=""></span>';
        return;
    }
    $name = $actor['full_name'];
    $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = mb_substr($words[0] ?? '',0,1);
    if (count($words)>1) {
        $initials .= mb_substr(end($words),0,1);
    }
    echo '<span class="avatar account-avatar" aria-hidden="true">'.h(mb_strtoupper($initials)).'</span>';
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

function uiIcon(string $name, string $class = 'action-icon'): string
{
    $shape = match ($name) {
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'all', 'tickets' => '<path d="M3 6h18v4a2 2 0 0 0 0 4v4H3v-4a2 2 0 0 0 0-4zM14 6v2m0 3v2m0 3v2"/>',
        'queue' => '<path d="M3 13h5l2 3h4l2-3h5M3 13l3-8h12l3 8v6H3z"/>',
        'new' => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8m-4-4h8"/>',
        'report' => '<path d="M4 4v16h16M9 15v-3m5 3V9m5 6V6"/>',
        'admin' => '<path d="M12 22s7-3 7-9V6l-7-3-7 3v7c0 6 7 9 7 9z"/><path d="m9 12 2 2 4-4"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2m2-15a3 3 0 0 1 0 6m4 9v-2a4 4 0 0 0-3-4"/>',
        'categories' => '<path d="M3 7V4h7l2 3h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'sla' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5"/>',
        'filter' => '<path d="M4 7h16M7 12h10m-7 5h4"/>',
        'reset' => '<path d="M4 11a8 8 0 1 1 2 6m-2-6V5m0 6h6"/>',
        'edit' => '<path d="m14.5 5.5 4 4M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11z"/>',
        'delete' => '<path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>',
        'unlock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 7-2.6M12 14v3"/>',
        'show' => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
        'hide' => '<path d="m3 3 18 18M10.6 6.1a11 11 0 0 1 1.4-.1c6.5 0 10 6 10 6a18 18 0 0 1-3.2 3.5M15.2 17.5a10 10 0 0 1-3.2.5c-6.5 0-10-6-10-6a18 18 0 0 1 4.1-4.2"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'cancel' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'send' => '<path d="m3 11 18-8-8 18-2-8-8-2zm8 2L21 3"/>',
        'mic' => '<rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11v1a7 7 0 0 0 14 0v-1m-7 8v3m-3 0h6"/>',
        'sound' => '<path d="M3 9h4l5-4v14l-5-4H3zM16 9a5 5 0 0 1 0 6m2.5-8.5a8 8 0 0 1 0 11"/>',
        'back' => '<path d="m12 5-7 7 7 7M5 12h14"/>',
        'next' => '<path d="m12 5 7 7-7 7M19 12H5"/>',
        'download' => '<path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/>',
        'upload' => '<path d="M12 15V3m-4 4 4-4 4 4M5 16v4h14v-4"/>',
        'assign' => '<circle cx="9" cy="7" r="3"/><path d="M3 20v-2a4 4 0 0 1 4-4h4m3 4h7m-3.5-3.5v7"/>',
        'start' => '<path d="M8 5v14l11-7z"/>',
        'pause' => '<path d="M9 5v14m6-14v14"/>',
        'star' => '<path d="m12 3 2.8 5.8 6.4.9-4.6 4.5 1.1 6.3-5.7-3-5.7 3 1.1-6.3-4.6-4.5 6.4-.9z"/>',
        'logout' => '<path d="M10 4H5v16h5m4-13 5 5-5 5m5-5H9"/>',
    };
    return '<svg class="'.h($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$shape.'</svg>';
}

function sidebarLink(string $target, string $label, string $page): void
{
    ?>
    <a href="<?= h(url($target)) ?>" aria-label="<?= h($label) ?>" data-label="<?= h($label) ?>"<?= $page===$target ? ' aria-current="page"' : '' ?>>
      <?= uiIcon($target,'glass-nav-icon') ?>
      <span class="glass-nav-label"><?= h($label) ?></span>
    </a>
    <?php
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

function heading(string $title, string $description='', string $action='', string $label='', string $icon=''): void
{
    echo '<div class="page-heading" data-enter><div><h1>'.h($title).'</h1>';
    if ($description!=='') {
        echo '<p>'.h($description).'</p>';
    }
    echo '</div>';
    if ($action!=='') {
        echo '<a class="btn btn-primary" href="'.h($action).'">'.($icon !== '' ? uiIcon($icon) : '').h($label).'</a>';
    }
    echo '</div>';
}

function render(string $page, ?array $actor, int $id, array $view, array $errors, array $alerts): void
{
    switch ($page) {
        case 'login': case 'register': case 'forgot': case 'reset':
            authView($page,$view,$errors);
            return;
        case 'profile':
            profileView($actor,$errors);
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

function profileView(array $actor, array $errors): void
{
    heading('Hồ sơ của bạn');
    ?>
    <div class="profile-layout">
      <section class="panel profile-editor" aria-labelledby="profile-details">
        <details class="profile-avatar-settings"<?= isset($errors['avatar']) ? ' open' : '' ?>>
          <summary class="profile-identity">
            <?php accountAvatar($actor); ?>
            <span><strong><?= h($actor['full_name']) ?></strong><span class="profile-role"><?= h(ROLES[$actor['role']]) ?></span></span>
            <span class="btn btn-outline-secondary profile-avatar-action"><?= uiIcon('edit') ?> Đổi ảnh</span>
          </summary>
          <form method="post" enctype="multipart/form-data" class="avatar-form" aria-label="Đổi ảnh đại diện">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_avatar">
            <div class="form-field">
              <label for="profile-avatar">Ảnh đại diện</label>
              <input class="form-control" id="profile-avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help"<?= isset($errors['avatar']) ? ' aria-invalid="true"' : '' ?> required>
              <small id="avatar-help">JPG, PNG hoặc WebP, tối đa 5 MB.</small>
              <?php fieldError($errors,'avatar'); ?>
            </div>
            <button class="btn btn-outline-secondary" type="submit"><?= uiIcon('upload') ?> Lưu ảnh</button>
          </form>
        </details>
        <h2 id="profile-details">Thông tin cá nhân</h2>
        <form method="post" class="form-stack">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="save_profile">
          <?php textField('full_name','Họ và tên',$errors,isset($errors['full_name']) ? posted('full_name') : $actor['full_name'],'text',['autocomplete'=>'name','maxlength'=>100,'required'=>'required']); ?>
          <div class="form-field">
            <label for="profile-email">Email đăng nhập</label>
            <input class="form-control" id="profile-email" type="email" value="<?= h($actor['email']) ?>" readonly>
          </div>
          <div class="profile-actions"><button class="btn btn-primary" type="submit"><?= uiIcon('check') ?> Lưu hồ sơ</button></div>
        </form>
      </section>
      <section class="panel profile-security" aria-labelledby="profile-security">
        <h2 id="profile-security">Bảo mật tài khoản</h2>
        <?php if ($actor['has_password']): ?>
        <form method="post" class="form-stack">
          <?= csrfField() ?>
          <?php authPasswordField('current','Mật khẩu hiện tại',$errors,'current-password'); ?>
          <?php authPasswordField('password','Mật khẩu mới',$errors,'new-password'); ?>
          <?php authPasswordField('confirm','Xác nhận mật khẩu',$errors,'new-password'); ?>
          <div class="profile-actions"><button class="btn btn-outline-secondary" type="submit"><?= uiIcon('lock') ?> Đổi mật khẩu</button></div>
        </form>
        <?php else: ?>
        <p>Tài khoản này đăng nhập bằng Google. Bạn có thể quản lý mật khẩu trong tài khoản Google của mình.</p>
        <?php endif; ?>
      </section>
    </div>
    <?php
}

function authView(string $page, array $view, array $errors): void
{
    $googleClient = $page==='login' ? googleClientId() : '';
    $titles=['login'=>'Đăng nhập','register'=>'Tạo tài khoản','forgot'=>'Quên mật khẩu','reset'=>'Đặt lại mật khẩu'];
    $button=['login'=>'Đăng nhập','register'=>'Đăng ký','forgot'=>'Tạo liên kết đặt lại','reset'=>'Lưu mật khẩu mới'];
    $intro=['login'=>'Đăng nhập để gửi, theo dõi và xử lý yêu cầu hỗ trợ.','register'=>'Tạo tài khoản khách hàng để gửi yêu cầu hỗ trợ.','forgot'=>'Nhập email tài khoản của bạn.','reset'=>'Chọn mật khẩu mới cho tài khoản.'];
    ?>
    <div class="auth-layout">
      <section class="auth-intro" aria-labelledby="auth-intro-title">
        <div class="auth-intro-copy">
          <h2 id="auth-intro-title">Trung tâm hỗ trợ</h2>
          <p>Gửi yêu cầu và theo dõi tiến độ xử lý tại một nơi.</p>
        </div>
      </section>
    <section class="panel auth-panel">
      <header class="auth-panel-header">
        <?php brandLink('login'); ?>
      </header>
      <div class="auth-form-body">
      <?php heading($titles[$page],$intro[$page]); ?>
      <?php if (!empty($view['reset_requested'])): ?>
        <div class="notice" role="status">Yêu cầu đặt lại mật khẩu đã được tiếp nhận.
          <?php if (isset($view['reset_link'])): ?><a href="<?= h($view['reset_link']) ?>">Mở liên kết đặt lại mật khẩu</a><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php fieldError($errors,'login'); ?>
      <form method="post" class="form-stack"<?= $page==='login' ? ' id="password-login"' : '' ?>>
        <?= csrfField() ?>
        <?php
        if ($page==='register') {
            textField('full_name','Họ và tên',$errors,posted('full_name'),'text',['autocomplete'=>'name','maxlength'=>100]);
        }
        if (in_array($page,['login','register','forgot'],true)) {
            textField('email','Email',$errors,posted('email'),'email',['autocomplete'=>'email','maxlength'=>150]);
        }
        if ($page!=='forgot') {
            authPasswordField('password',$page==='reset' ? 'Mật khẩu mới' : 'Mật khẩu',$errors,
                $page==='login' ? 'current-password' : 'new-password');
        }
        if (in_array($page,['register','reset'],true)) {
            authPasswordField('confirm','Xác nhận mật khẩu',$errors,'new-password');
        }
        ?>
        <?php if ($page==='login'): ?>
          <div class="auth-options">
            <label class="auth-remember">
              <input type="checkbox" name="remember" value="1"<?= posted('remember')==='1' ? ' checked' : '' ?>>
              <span>Giữ đăng nhập 7 ngày</span>
            </label>
            <a class="auth-recovery" href="<?= h(url('forgot')) ?>">Quên mật khẩu?</a>
          </div>
        <?php endif; ?>
        <?php if ($page!=='login'): ?><button class="btn btn-primary auth-submit" type="submit"><?= h($button[$page]) ?></button><?php endif; ?>
      </form>
      <?php if ($page==='login'): ?>
        <div class="login-actions">
        <?php if ($googleClient !== ''): ?>
          <div class="google-signin">
            <div class="google-divider"><span>hoặc</span></div>
            <form method="post" data-google-signin data-client-id="<?= h($googleClient) ?>" data-nonce="<?= h(googleNonce()) ?>">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="google">
              <input type="hidden" name="credential">
              <input type="hidden" name="remember" value="0">
              <div class="google-button"></div>
              <p class="google-status" role="status">Nếu nút Google chưa hiển thị, hãy tải lại trang hoặc dùng mật khẩu.</p>
            </form>
            <?php fieldError($errors,'google'); ?>
          </div>
        <?php endif; ?>
          <button class="btn btn-primary auth-submit" type="submit" form="password-login"><?= h($button[$page]) ?></button>
        </div>
        <div class="auth-links"><span>Chưa có tài khoản?</span> <a href="<?= h(url('register')) ?>">Đăng ký</a></div>
      <?php elseif ($page==='register'): ?>
        <div class="auth-links"><span>Đã có tài khoản?</span> <a href="<?= h(url('login')) ?>">Đăng nhập</a></div>
      <?php else: ?>
        <div class="auth-links"><a href="<?= h(url('login')) ?>">Quay lại đăng nhập</a></div>
      <?php endif; ?>
      </div>
    </section>
    </div>
    <?php
}

function authPasswordField(string $name, string $label, array $errors, string $autocomplete): void
{
    $id='auth-'.$name;
    $toggleLabel=$name==='confirm' ? 'Hiện mật khẩu xác nhận' : 'Hiện ' . mb_strtolower($label);
    ?>
    <div class="form-field">
      <label for="<?= h($id) ?>"><?= h($label) ?></label>
      <div class="auth-password">
        <input class="form-control" id="<?= h($id) ?>" name="<?= h($name) ?>" type="password" autocomplete="<?= h($autocomplete) ?>"<?= isset($errors[$name]) ? ' aria-invalid="true"' : '' ?>>
        <button type="button" class="password-toggle" data-password-toggle aria-controls="<?= h($id) ?>" aria-pressed="false" aria-label="<?= h($toggleLabel) ?>" title="Hiện mật khẩu" hidden>
          <?= uiIcon('show','eye-open') ?>
          <?= uiIcon('hide','eye-closed') ?>
        </button>
      </div>
      <?php fieldError($errors,$name); ?>
    </div>
    <?php
}
