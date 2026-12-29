<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/password_reset_helpers.php';
$message = 'If an account matches that email address, a password-reset link will be sent shortly.';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_reset_csrf()) { $error = 'Your request expired. Refresh the page and try again.'; }
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $error = 'Enter a valid registered email address.';
        else {
            $ip = substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
            $rate = $conn->prepare("SELECT COUNT(*) AS total FROM password_reset_logs WHERE (email=? OR ip_address=?) AND event='requested' AND created_at >= (NOW() - INTERVAL 15 MINUTE)");
            $rate->bind_param('ss', $email, $ip); $rate->execute(); $limited = (int)$rate->get_result()->fetch_assoc()['total'] >= 5;
            if (!$limited) {
                $s = $conn->prepare('SELECT id,name,email FROM users WHERE email=? LIMIT 1');
                $s->bind_param('s', $email); $s->execute(); $user = $s->get_result()->fetch_assoc();
                if ($user) {
                    $conn->begin_transaction();
                    try {
                        $old = $conn->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL');
                        $old->bind_param('i', $user['id']); $old->execute();
                        $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token);
                        $ins = $conn->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 15 MINUTE))');
                        $ins->bind_param('is', $user['id'], $hash); $ins->execute();
                        reset_log($conn, (int)$user['id'], $email, 'requested', $ip);
                        $conn->commit();
                        try { send_password_reset_email($email, $user['name'], $token); }
                        catch (Throwable $mailError) { error_log('StudentHub reset email: ' . $mailError->getMessage()); $error = 'We could not send the email right now. Please check SMTP setup or contact the administrator.'; }
                    } catch (Throwable $e) { $conn->rollback(); error_log('StudentHub reset request: ' . $e->getMessage()); $error = 'Unable to process the request right now. Please try again later.'; }
                } else { reset_log($conn, null, $email, 'requested', $ip); }
            } else { reset_log($conn, null, $email, 'rate_limited', $ip); }
            if (!$error) $message = 'If an account matches that email address, a password-reset link will be sent shortly.';
        }
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Forgot password · StudentHub</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/glass-3d.css"><link rel="stylesheet" href="css/campus-atlas.css"><script>(function(){try{if(localStorage.getItem('studenthub-theme')==='dark')document.documentElement.classList.add('dark-mode')}catch(e){}})();</script></head><body class="login-page crystal-login"><main class="login-layout"><section class="login-story"><a class="login-brand" href="login.php"><span class="login-brand-mark">S</span><span>STUDENT<span>HUB</span><small>UIU ACADEMIC PORTAL</small></span></a><div class="story-copy"><span class="story-kicker">ACCOUNT RECOVERY</span><h1>Get back to<br>your <em>journey.</em></h1><p>We'll help you securely regain access to your academic workspace.</p></div><div class="story-foot"><span class="story-check">✓</span><span><strong>Secure password recovery</strong><small>One-time link · 15-minute expiry</small></span></div></section><section class="login-glass-card"><div class="login-card-top"><span class="login-card-icon">✦</span><span class="secure-label"><i></i> SECURE PORTAL</span></div><p class="eyebrow">STUDENTHUB ACCOUNT</p><h2>Forgot password?</h2><p class="login-subtitle">Enter your registered email address and we'll send you a reset link.</p><?php if($error):?><div class="alert error"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php elseif($_SERVER['REQUEST_METHOD']==='POST'):?><div class="alert success"><?=htmlspecialchars($message,ENT_QUOTES,'UTF-8')?></div><?php endif;?><form method="post" class="crystal-form"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(reset_csrf_token(),ENT_QUOTES,'UTF-8')?>"><label for="email">Registered email</label><div class="login-input-wrap"><span>✉</span><input id="email" type="email" name="email" placeholder="you@example.com" autocomplete="email" maxlength="190" required></div><button class="crystal-submit" type="submit"><span>Send reset link</span><b>→</b></button></form><p class="login-hint"><a href="login.php">← Back to login</a></p></section></main><footer class="login-footer">© <?=date('Y')?> StudentHub · UIU Academic Portal <span class="developer-credit">For more updates or contact: <a href="https://github.com/Opu616" target="_blank" rel="noopener noreferrer">GitHub · Opu616</a></span></footer></body></html>
