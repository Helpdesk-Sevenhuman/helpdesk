<?php
declare(strict_types=1);

$defaults = [
    'dsn' => getenv('HELPDESK_DSN') ?: 'mysql:host=127.0.0.1;dbname=helpdesk;charset=utf8mb4',
    'db_user' => 'root',
    'db_password' => '',
    'base_path' => null,
    'app_url' => 'http://localhost/helpdesk',
    'demo' => true,
    'google_client_id' => getenv('HELPDESK_GOOGLE_CLIENT_ID') ?: '',
    'google_allowed_emails' => explode(',', getenv('HELPDESK_GOOGLE_ALLOWED_EMAILS') ?: ''),
    'google_gmail_signup' => getenv('HELPDESK_GOOGLE_GMAIL_SIGNUP') === '1',
    'chat_model' => getenv('HELPDESK_CHAT_MODEL') ?: '',
    'smtp' => null,
    'uploads' => getenv('HELPDESK_UPLOADS') ?: dirname(__DIR__) . '/uploads',
    'log' => dirname(__DIR__) . '/var/helpdesk.log',
];

$local = __DIR__ . '/local.php';
return is_file($local) ? array_replace($defaults, require $local) : $defaults;
