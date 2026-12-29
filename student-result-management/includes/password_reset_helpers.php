<?php
require_once __DIR__ . '/mailer.php';
function reset_csrf_token(): string {
    if (empty($_SESSION['reset_csrf'])) $_SESSION['reset_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['reset_csrf'];
}
function verify_reset_csrf(): bool {
    return isset($_POST['csrf_token'], $_SESSION['reset_csrf']) && hash_equals($_SESSION['reset_csrf'], (string)$_POST['csrf_token']);
}
function reset_log(mysqli $db, ?int $userId, string $email, string $event, string $ip): void {
    $s = $db->prepare('INSERT INTO password_reset_logs(user_id,email,event,ip_address) VALUES(?,?,?,?)');
    if ($s) { $s->bind_param('isss', $userId, $email, $event, $ip); $s->execute(); }
}
function send_password_reset_email(string $email, string $name, string $token): void {
    $cfg = require __DIR__ . '/../config/mail.php';
    $url = $cfg['base_url'] . '/reset-password.php?token=' . rawurlencode($token);
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $html = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:28px;color:#20312d"><h2 style="color:#167d68">StudentHub password reset</h2><p>Hello ' . $safeName . ',</p><p>We received a request to reset your StudentHub password. Use the button below to choose a new password.</p><p style="margin:28px 0"><a href="' . $safeUrl . '" style="background:#167d68;color:white;padding:13px 22px;border-radius:9px;text-decoration:none">Reset password</a></p><p>This link expires in <strong>15 minutes</strong> and can only be used once.</p><p>If you did not request this, you can ignore this email. Your password will not change.</p><hr><small>StudentHub · UIU Academic Portal<br>For more updates or contact: <a href="https://github.com/Opu616">GitHub · Opu616</a></small></div>';
    $plain = "Hello {$name},\n\nReset your StudentHub password using this link (valid for 15 minutes):\n{$url}\n\nIf you did not request this, ignore this email.

For more updates or contact: GitHub Opu616 (https://github.com/Opu616)";
    studenthub_smtp_send($email, 'Reset your StudentHub password', $html, $plain);
}
