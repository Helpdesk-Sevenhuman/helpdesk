<?php
declare(strict_types=1);

function accountFields(bool $requiresPassword = true): array
{
    $name = posted('full_name');
    $email = mb_strtolower(posted('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $errors = nameErrors($name);
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Nhập email hợp lệ.';
    }
    if ($requiresPassword || $password !== '') {
        $errors += passwordErrors($password);
    }
    validate($errors);
    return [$name, $email, $password];
}

function nameErrors(string $name): array
{
    return $name === '' || !mb_check_encoding($name,'UTF-8') || mb_strlen($name) > 100
        ? ['full_name'=>'Nhập họ tên từ 1 đến 100 ký tự.']
        : [];
}

function passwordErrors(string $password): array
{
    return !mb_check_encoding($password,'UTF-8') || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")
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
        if (posted('action') === 'google') {
            googleLogin();
        }
        $email = posted('email');
        $account = mb_check_encoding($email,'UTF-8')
            ? sql('SELECT id,password_hash,role,is_active FROM users WHERE email=?', [mb_strtolower($email)])->fetch()
            : false;
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $hash = $account['password_hash'] ?? GOOGLE_ONLY_PASSWORD;
        if ($hash === GOOGLE_ONLY_PASSWORD) {
            $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        }
        $ok = password_verify($password, $hash);
        validate($account && $account['password_hash'] !== GOOGLE_ONLY_PASSWORD && $ok
            ? [] : ['login'=>'Email hoặc mật khẩu không đúng']);
        validate($account['is_active'] ? [] : ['login'=>'Tài khoản đã bị khóa']);
        signIn($account);
    }
    if ($page === 'logout') {
        $_SESSION = [];
        writeSessionCookie('', 1);
        session_destroy();
        go('login');
    }
    if ($page === 'forgot') {
        $email = mb_strtolower(posted('email'));
        validate(filter_var($email, FILTER_VALIDATE_EMAIL) ? [] : ['email'=>'Nhập email hợp lệ.']);
        $token = bin2hex(random_bytes(32));
        $changed = sql('UPDATE users SET reset_token=?, reset_expires=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE email=? AND is_active=1 AND password_hash<>?',
            [hash('sha256',$token),$email,GOOGLE_ONLY_PASSWORD])->rowCount();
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
        $changed = sql('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE reset_token=? AND reset_expires>NOW() AND is_active=1 AND password_hash<>?',
            [password_hash(checkedPassword(),PASSWORD_DEFAULT),hash('sha256',$token),GOOGLE_ONLY_PASSWORD])->rowCount();
        if (!$changed) {
            fail(400,'Liên kết không còn hiệu lực');
        }
        flash('Đã đặt lại mật khẩu.');
        go('login');
    }
    $actor = requireRole();
    if (posted('action') === 'save_avatar') {
        saveAvatar((int)$actor['id']);
        flash('Đã cập nhật ảnh đại diện.');
        go('profile');
    }
    if (posted('action') === 'save_profile') {
        $name = posted('full_name');
        validate(nameErrors($name));
        sql('UPDATE users SET full_name=? WHERE id=?', [$name,(int)$actor['id']]);
        flash('Đã cập nhật hồ sơ.');
        go('profile');
    }
    $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    $hash = sql('SELECT password_hash FROM users WHERE id=?', [(int)$actor['id']])->fetchColumn();
    validate($hash !== GOOGLE_ONLY_PASSWORD ? [] : ['current'=>'Tài khoản này đăng nhập bằng Google.']);
    validate(password_verify($current,$hash) ? [] : ['current'=>'Mật khẩu hiện tại không đúng.']);
    sql('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE id=?', [password_hash(checkedPassword(),PASSWORD_DEFAULT),(int)$actor['id']]);
    flash('Đã đổi mật khẩu.');
    go('profile');
}

function signIn(array $account): never
{
    session_regenerate_id(true);
    $now = time();
    $_SESSION = ['uid'=>(int)$account['id'],'seen'=>$now];
    if (posted('remember') === '1') {
        $_SESSION['remember_until'] = $now + REMEMBER_LOGIN_SECONDS;
        $_SESSION['remember_password'] = hash('sha256', $account['password_hash']);
        writeSessionCookie(session_id(), $_SESSION['remember_until']);
    }
    go(landing($account['role']));
}

const AVATAR_MAX_BYTES = 5 * 1024 * 1024;
const AVATAR_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function avatarPath(int $accountId): string
{
    global $config;
    return $config['uploads'] . '/avatars/' . hash('sha256',$config['dsn']) . '/' . $accountId . '.avatar';
}

function saveAvatar(int $accountId): void
{
    $file = $_FILES['avatar'] ?? [];
    $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($status === UPLOAD_ERR_NO_FILE) {
        validate(['avatar'=>'Chọn ảnh đại diện để tải lên.']);
    }
    $temp = $file['tmp_name'] ?? '';
    if ($status !== UPLOAD_ERR_OK || !is_string($temp) || !is_uploaded_file($temp)
        || ($file['size'] ?? 0) > AVATAR_MAX_BYTES) {
        validate(['avatar'=>'Không tải được ảnh. Dung lượng tối đa là 5 MB.']);
    }
    $image = @getimagesize($temp);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temp);
    if (!$image || !in_array($mime,AVATAR_MIME_TYPES,true) || $image['mime'] !== $mime) {
        validate(['avatar'=>'Chọn ảnh JPG, PNG hoặc WebP hợp lệ.']);
    }
    if (min($image[0],$image[1]) < 1 || max($image[0],$image[1]) > 4096) {
        validate(['avatar'=>'Chiều rộng và chiều cao của ảnh tối đa là 4096 px.']);
    }
    $path = avatarPath($accountId);
    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory,0700,true) && !is_dir($directory)) {
        throw new RuntimeException('Không tạo được thư mục ảnh đại diện.');
    }
    $staged = $directory . '/' . bin2hex(random_bytes(16)) . '.tmp';
    if (!move_uploaded_file($temp,$staged)) {
        throw new RuntimeException('Không ghi được ảnh đại diện.');
    }
    try {
        if (!@rename($staged,$path)) {
            throw new RuntimeException('Không thay được ảnh đại diện.');
        }
    } finally {
        if (is_file($staged)) {
            @unlink($staged);
        }
    }
}

function showAvatar(int $accountId): never
{
    $data = @file_get_contents(avatarPath($accountId),false,null,0,AVATAR_MAX_BYTES+1);
    $image = $data !== false && strlen($data) <= AVATAR_MAX_BYTES ? @getimagesizefromstring($data) : false;
    if (!$image || !in_array($image['mime'],AVATAR_MIME_TYPES,true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $image['mime']);
    header('Content-Length: ' . strlen($data));
    header('Cross-Origin-Resource-Policy: same-origin');
    if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
        echo $data;
    }
    exit;
}

function validReset(string $token): bool
{
    return preg_match('/\A[a-f0-9]{64}\z/D',$token) === 1 &&
        (bool)sql('SELECT id FROM users WHERE reset_token=? AND reset_expires>NOW() AND is_active=1 AND password_hash<>?',
            [hash('sha256',$token),GOOGLE_ONLY_PASSWORD])->fetchColumn();
}
