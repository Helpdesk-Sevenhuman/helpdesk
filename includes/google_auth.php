<?php
declare(strict_types=1);

function googleClientId(): string
{
    global $config;
    $clientId = $config['google_client_id'];
    return function_exists('openssl_verify') && is_string($clientId)
        && preg_match('/\A[\w-]+\.apps\.googleusercontent\.com\z/', $clientId)
        && ($config['google_gmail_signup'] || googleAllowedEmails()) ? $clientId : '';
}

function googleAllowedEmails(): array
{
    global $config;
    $emails = $config['google_allowed_emails'];
    return is_array($emails) ? array_values(array_filter(array_map(
        static fn(string $email): string => mb_strtolower(trim($email)),
        array_filter($emails, 'is_string')
    ))) : [];
}

function googleNonce(): string
{
    $nonce = bin2hex(random_bytes(32));
    $_SESSION['google_nonces'] = array_slice($_SESSION['google_nonces'] ?? [], -4, null, true);
    $_SESSION['google_nonces'][$nonce] = time() + 600;
    return $nonce;
}

function googleLogin(): never
{
    $clientId = googleClientId();
    $token = posted('credential');
    $failure = ['google'=>'Không đăng nhập được bằng Google. Hãy thử lại hoặc dùng mật khẩu.'];
    validate($clientId !== '' && strlen($token) <= 8192
        && preg_match('/\A([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)\z/', $token, $parts) ? [] : $failure);

    $header = googleTokenPart($parts[1]);
    $claims = googleTokenPart($parts[2]);
    $kid = $header['kid'] ?? null;
    $nonce = $claims['nonce'] ?? null;
    $now = time();
    validate(($header['alg'] ?? '') === 'RS256' && is_string($kid)
        && ($claims['aud'] ?? null) === $clientId
        && in_array($claims['iss'] ?? null, ['accounts.google.com','https://accounts.google.com'], true)
        && is_int($claims['exp'] ?? null) && $claims['exp'] > $now
        && is_string($claims['sub'] ?? null) && preg_match('/\A[\x21-\x7e]{1,255}\z/', $claims['sub'])
        && is_string($nonce) && ($_SESSION['google_nonces'][$nonce] ?? 0) > $now ? [] : $failure);

    $email = is_string($claims['email'] ?? null) ? mb_strtolower($claims['email']) : '';
    validate(strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL)
        && ($claims['email_verified'] ?? null) === true
        && (str_ends_with($email,'@gmail.com') || (is_string($claims['hd'] ?? null) && $claims['hd'] !== '')) ? [] : $failure);

    $certificates = googleCertificates();
    $certificate = $certificates[$kid] ?? null;
    $signature = base64_decode(strtr($parts[3], '-_', '+/'), true);
    validate(is_string($certificate) && $signature !== false
        && openssl_verify($parts[1].'.'.$parts[2], $signature, $certificate, OPENSSL_ALGO_SHA256) === 1 ? [] : $failure);
    unset($_SESSION['google_nonces'][$nonce]);

    $name = is_string($claims['name'] ?? null) ? $claims['name'] : '';
    signIn(googleAccount($claims['sub'], $email, $name));
}

function googleAccount(string $subject, string $email, string $name): array
{
    global $config;
    $canSignUp = $config['google_gmail_signup'] && str_ends_with($email, '@gmail.com');
    $isConfigured = in_array($email, googleAllowedEmails(), true);
    validate($canSignUp || $isConfigured ? [] : ['google'=>'Helpdesk hiện chỉ hỗ trợ Gmail hoặc địa chỉ Google được cấu hình.']);

    if ($canSignUp && ($account = googleSubjectAccount($subject))) {
        return $account;
    }

    $account = sql('SELECT id,role,password_hash,is_active FROM users WHERE email=?', [$email])->fetch();
    if ($account || !$canSignUp) {
        if ($canSignUp && $account['password_hash'] === GOOGLE_ONLY_PASSWORD && ($linked = googleSubjectAccount($subject))) {
            return $linked;
        }
        validate($account ? [] : ['google'=>'Địa chỉ Google này chưa có tài khoản Helpdesk.']);
        validate($isConfigured && $account['password_hash'] !== GOOGLE_ONLY_PASSWORD
            ? [] : ['google'=>'Email đã có tài khoản Helpdesk. Hãy đăng nhập bằng mật khẩu của tài khoản đó.']);
        validate($account['is_active'] ? [] : ['google'=>'Tài khoản Helpdesk đã bị khóa.']);
        return $account;
    }

    $name = mb_substr(trim($name), 0, 100);
    try {
        sql("INSERT INTO users (full_name,email,password_hash,google_subject,role) VALUES (?,?,?,?,'customer')",
            [$name !== '' ? $name : strstr($email, '@', true),$email,GOOGLE_ONLY_PASSWORD,$subject]);
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) !== 1062) {
            throw $error;
        }
    }
    $account = googleSubjectAccount($subject);
    validate($account ? [] : ['google'=>'Email đã có tài khoản Helpdesk. Hãy đăng nhập bằng mật khẩu của tài khoản đó.']);
    return $account;
}

function googleSubjectAccount(string $subject): ?array
{
    $account = sql('SELECT id,role,password_hash,is_active FROM users WHERE google_subject=?', [$subject])->fetch();
    validate(!$account || $account['is_active'] ? [] : ['google'=>'Tài khoản Helpdesk đã bị khóa.']);
    validate(!$account || $account['role'] === 'customer' ? [] : ['google'=>'Hãy dùng mật khẩu để đăng nhập tài khoản nhân viên.']);
    return $account ?: null;
}

function googleTokenPart(string $encoded): array
{
    $value = base64_decode(strtr($encoded, '-_', '+/'), true);
    $decoded = $value === false ? null : json_decode($value, true, 8);
    return is_array($decoded) ? $decoded : [];
}

function googleCertificates(): array
{
    $context = stream_context_create(['http'=>['timeout'=>5,'follow_location'=>0]]);
    $body = @file_get_contents('https://www.googleapis.com/oauth2/v1/certs', false, $context, 0, 32768);
    $certificates = $body === false ? null : json_decode($body, true, 8);
    if (!is_array($certificates)) {
        logError('Không tải được chứng chỉ Google Sign-In.');
        return [];
    }
    return $certificates;
}
