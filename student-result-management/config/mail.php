<?php
// Configure these values in your local environment or in a private config/mail.local.php file.
$localMailConfig = __DIR__ . '/mail.local.php';
if (is_file($localMailConfig)) require $localMailConfig;

return [
    'host' => getenv('MAIL_HOST') ?: ($mailHost ?? 'smtp.gmail.com'),
    'port' => (int)(getenv('MAIL_PORT') ?: ($mailPort ?? 587)),
    'username' => getenv('MAIL_USERNAME') ?: ($mailUsername ?? ''),
    'password' => getenv('MAIL_PASSWORD') ?: ($mailPassword ?? ''),
    'encryption' => getenv('MAIL_ENCRYPTION') ?: ($mailEncryption ?? 'tls'),
    'from_email' => getenv('MAIL_FROM_EMAIL') ?: ($mailFromEmail ?? (getenv('MAIL_USERNAME') ?: ($mailUsername ?? ''))),
    'from_name' => getenv('MAIL_FROM_NAME') ?: ($mailFromName ?? 'StudentHub'),
    'base_url' => rtrim(getenv('APP_BASE_URL') ?: ($appBaseUrl ?? 'http://localhost/student-result-management'), '/'),
];
