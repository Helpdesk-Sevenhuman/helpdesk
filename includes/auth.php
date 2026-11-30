<?php
declare(strict_types=1);

function accountFields(bool $requiresPassword = true): array
{
    $name = posted('full_name');
    $email = mb_strtolower(posted('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $errors = [];
    if ($name === '' || mb_strlen($name) > 100) {
        $errors['full_name'] = 'Nhập họ tên từ 1 đến 100 ký tự.';
    }
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Nhập email hợp lệ.';
    }
    if ($requiresPassword || $password !== '') {
        $errors += passwordErrors($password);
    }
    validate($errors);
    return [$name, $email, $password];
}

function passwordErrors(string $password): array
{
    return mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")
        ? ['password'=>'Mật khẩu phải có ít nhất 8 ký tự và tối đa 72 byte.']
        : [];
}

function checkedPassword(): string
{
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $errors = passwordErrors($password);
    if ($password !== ($_POST['confirm'] ?? null)) {
        $errors['confirm'] = 'Mật khẩu xác nhận không khớp.';
    }
    validate($errors);
    return $password;
}

function saveAccount(string $name, string $email, string $password, string $role, int $id = 0): void
{
    try {
        if (!$id) {
            sql('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)', [$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);
        } elseif ($password !== '') {
            sql('UPDATE users SET full_name=?,email=?,password_hash=?,role=?,reset_token=NULL,reset_expires=NULL WHERE id=?', [$name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$id]);
        } else {
            sql('UPDATE users SET full_name=?,email=?,role=? WHERE id=?', [$name,$email,$role,$id]);
        }
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) === 1062) {
            validate(['email'=>'Email đã được sử dụng']);
        }
        throw $error;
    }
}

function authPost(string $page, array &$view): void
{
    global $config;
    if ($page === 'register') {
        [$name,$email] = accountFields();
        saveAccount($name,$email,checkedPassword(),'customer');
        flash('Đã tạo tài khoản. Bạn có thể đăng nhập.');
        go('login');
    }
    if ($page === 'login') {
        $account = sql('SELECT id,password_hash,role,is_active FROM users WHERE email=?', [mb_strtolower(posted('email'))])->fetch();
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $hash = $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $ok = password_verify($password, $hash);
        validate($account && $ok ? [] : ['login'=>'Email hoặc mật khẩu không đúng']);
        validate($account['is_active'] ? [] : ['login'=>'Tài khoản đã bị khóa']);
        session_regenerate_id(true);
        $_SESSION = ['uid'=>(int)$account['id'],'seen'=>time()];
        go(landing($account['role']));
    }
    if ($page === 'logout') {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>1,'path'=>$cookie['path'],'secure'=>$cookie['secure'],'httponly'=>true,'samesite'=>'Lax']);
        session_destroy();
        go('login');
    }
    if ($page === 'forgot') {
        $email = mb_strtolower(posted('email'));
        validate(filter_var($email, FILTER_VALIDATE_EMAIL) ? [] : ['email'=>'Nhập email hợp lệ.']);
        $token = bin2hex(random_bytes(32));
        $changed = sql('UPDATE users SET reset_token=?, reset_expires=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE email=? AND is_active=1', [hash('sha256',$token),$email])->rowCount();
        if ($changed && $config['demo']) {
            $view['reset_link'] = url('reset',['token'=>$token]);
        }
        $view['reset_requested'] = true;
        return;
    }
    if ($page === 'reset') {
        $token = input('token',$_GET);
        if (!validReset($token)) {
            fail(400,'Liên kết không còn hiệu lực');
        }
        $changed = sql('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE reset_token=? AND reset_expires>NOW() AND is_active=1', [password_hash(checkedPassword(),PASSWORD_DEFAULT),hash('sha256',$token)])->rowCount();
        if (!$changed) {
            fail(400,'Liên kết không còn hiệu lực');
        }
        flash('Đã đặt lại mật khẩu.');
        go('login');
    }
    $actor = requireRole();
    $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    $hash = sql('SELECT password_hash FROM users WHERE id=?', [(int)$actor['id']])->fetchColumn();
    validate(password_verify($current,$hash) ? [] : ['current'=>'Mật khẩu hiện tại không đúng.']);
    sql('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE id=?', [password_hash(checkedPassword(),PASSWORD_DEFAULT),(int)$actor['id']]);
    flash('Đã đổi mật khẩu.');
    go('profile');
}

function validReset(string $token): bool
{
    return preg_match('/\A[a-f0-9]{64}\z/D',$token) === 1 &&
        (bool)sql('SELECT id FROM users WHERE reset_token=? AND reset_expires>NOW() AND is_active=1', [hash('sha256',$token)])->fetchColumn();
}
