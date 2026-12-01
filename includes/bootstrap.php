<?php
declare(strict_types=1);

const STATUSES = ['new'=>'Mới','in_progress'=>'Đang xử lý','waiting'=>'Chờ phản hồi','resolved'=>'Đã giải quyết','closed'=>'Đã đóng'];
const ROLES = ['customer'=>'Khách hàng','agent'=>'Nhân viên hỗ trợ','lead'=>'Trưởng nhóm','admin'=>'Quản trị viên'];
const REMEMBER_LOGIN_SECONDS = 7 * 24 * 60 * 60;
const GOOGLE_ONLY_PASSWORD = '!google-only';

date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
$config = require dirname(__DIR__) . '/config/config.php';
$sessionDirectory = dirname(__DIR__) . '/var/sessions/' . hash('sha256', $config['dsn']);
if (is_dir($sessionDirectory) || @mkdir($sessionDirectory,0700,true) || is_dir($sessionDirectory)) {
    ini_set('session.save_path', $sessionDirectory);
    ini_set('session.gc_maxlifetime', (string)REMEMBER_LOGIN_SECONDS);
}
session_name('HelpdeskSession');
session_set_cookie_params(['path'=>basePath() ?: '/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

function logError(Throwable|string $error): void
{
    global $config;
    $directory = dirname($config['log']);
    if (!is_dir($directory)) {
        @mkdir($directory, 0700, true);
    }
    $line = date('c') . ' ' . str_replace(["\r", "\n"], ' ', (string)$error) . PHP_EOL;
    if (!@error_log($line, 3, $config['log'])) {
        error_log($line);
    }
}

function db(): PDO
{
    global $config;
    static $connection;
    if (!$connection) {
        $connection = new PDO($config['dsn'], $config['db_user'], $config['db_password'], [
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
        ]);
        $connection->prepare("SET time_zone = '+07:00'")->execute();
    }
    return $connection;
}

function sql(string $query, array $values = []): PDOStatement
{
    $statement = db()->prepare($query);
    foreach (array_values($values) as $index => $value) {
        $type = match (true) {
            is_int($value) => PDO::PARAM_INT,
            is_null($value) => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
        $statement->bindValue($index + 1, $value, $type);
    }
    $statement->execute();
    return $statement;
}

function atomic(callable $operation): mixed
{
    db()->beginTransaction();
    try {
        $result = $operation();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $key, array $source = [], string $default = ''): string
{
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function posted(string $key): string
{
    return input($key, $_POST);
}

function number(string $value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 0;
}

function basePath(): string
{
    global $config;
    return rtrim($config['base_path'] ?? str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
}

function assetUrl(string $file): string
{
    $modified = filemtime(dirname(__DIR__) . '/assets/' . $file);
    return basePath() . '/assets/' . $file . '?v=' . $modified;
}

function url(string $page, array $args = []): string
{
    return basePath() . '/index.php?' . http_build_query(['page'=>$page] + $args);
}

function go(string $page, array $args = []): never
{
    header('Location: ' . url($page, $args), true, 303);
    exit;
}

function formatDate(?string $value): string
{
    return $value ? date('d/m/Y H:i', strtotime($value)) : '—';
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function fail(int $status, string $message): never
{
    throw new HttpError($message, $status);
}

final class HttpError extends RuntimeException {}
final class InvalidForm extends RuntimeException
{
    public function __construct(public array $fields)
    {
        parent::__construct(reset($fields) ?: 'Dữ liệu không hợp lệ.');
    }
}

function validate(array $errors): void
{
    if ($errors) {
        throw new InvalidForm($errors);
    }
}

function user(): ?array
{
    static $loaded = false, $account = null;
    if ($loaded) {
        return $account;
    }
    $loaded = true;
    if (!isset($_SESSION['uid'], $_SESSION['seen'])) {
        return null;
    }
    $rememberUntil = $_SESSION['remember_until'] ?? null;
    $now = time();
    if ($now >= ($rememberUntil ?? ($_SESSION['seen'] + 1800))) {
        forgetSignedInUser();
        return null;
    }
    $account = sql('SELECT id,role,full_name,email,password_hash FROM users WHERE id=? AND is_active=1', [(int)$_SESSION['uid']])->fetch() ?: null;
    if ($account && $rememberUntil !== null
        && !hash_equals($_SESSION['remember_password'], hash('sha256', $account['password_hash']))) {
        $account = null;
    }
    if ($account) {
        $account['has_password'] = $account['password_hash'] !== GOOGLE_ONLY_PASSWORD;
        unset($account['password_hash']);
        $_SESSION['seen'] = $now;
    } else {
        forgetSignedInUser();
    }
    return $account;
}

function forgetSignedInUser(): void
{
    if (isset($_SESSION['remember_until'])) {
        session_regenerate_id(true);
        writeSessionCookie(session_id(), 0);
    }
    unset($_SESSION['uid'], $_SESSION['seen'], $_SESSION['remember_until'], $_SESSION['remember_password']);
}

function writeSessionCookie(string $id, int $expires): void
{
    $options = session_get_cookie_params();
    unset($options['lifetime']);
    setcookie(session_name(), $id, ['expires'=>$expires] + $options);
}

function requireRole(string ...$roles): array
{
    $account = user();
    if (!$account) {
        go('login');
    }
    if ($roles && !in_array($account['role'], $roles, true)) {
        fail(403, 'Không có quyền truy cập');
    }
    return $account;
}

function landing(string $role): string
{
    return match ($role) {
        'customer'=>'tickets', 'agent'=>'queue', default=>'dashboard',
    };
}

function dateFilter(string $value): ?string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $parsed && $parsed->format('Y-m-d') === $value ? $value : null;
}

function options(array $items, string $selected = ''): string
{
    $result = '';
    foreach ($items as $value => $label) {
        $result .= '<option value="' . h($value) . '"' . ((string)$value === $selected ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $result;
}
