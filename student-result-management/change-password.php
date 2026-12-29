<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$page_title = 'Change Password';
$userId = (int)$_SESSION['user_id'];
$error = '';
$success = '';

if (empty($_SESSION['change_password_csrf'])) {
    $_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['change_password_csrf'], $csrf)) {
        $error = 'Your request expired. Refresh the page and try again.';
    } else {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($current === '' || $new === '' || $confirm === '') {
            $error = 'Please complete all password fields.';
        } elseif (strlen($new) < 10 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $error = 'Use at least 10 characters, including at least one letter and one number.';
        } elseif ($new !== $confirm) {
            $error = 'The new password and confirmation do not match.';
        } else {
            $stmt = $conn->prepare('SELECT password FROM users WHERE id=? LIMIT 1');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $account = $stmt->get_result()->fetch_assoc();

            $currentValid = $account && (
                password_verify($current, (string)$account['password']) ||
                hash_equals((string)$account['password'], $current)
            );

            if (!$currentValid) {
                $error = 'Your current password is incorrect.';
            } elseif (password_verify($new, (string)$account['password']) || hash_equals((string)$account['password'], $new)) {
                $error = 'Your new password must be different from your current password.';
            } else {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                $update = $conn->prepare('UPDATE users SET password=?, session_version=session_version+1 WHERE id=?');
                $update->bind_param('si', $newHash, $userId);
                if ($update->execute() && $update->affected_rows === 1) {
                    // Keep this browser signed in; all other sessions become invalid.
                    $_SESSION['session_version'] = (int)($_SESSION['session_version'] ?? 0) + 1;
                    $_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));
                    $success = 'Your password has been changed successfully. Other active sessions have been signed out.';
                } else {
                    $error = 'We could not update your password. Please try again.';
                }
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="section-title">
  <div><span class="eyebrow">ACCOUNT SECURITY</span><h2>Change your password</h2><p>Update the password for your <?= h(ucfirst($_SESSION['role'] ?? 'StudentHub')) ?> account.</p></div>
</section>
<div class="action-panel" style="max-width:760px;align-items:flex-start">
  <div class="action-icon">⌑</div>
  <div style="width:100%">
    <h3>Password settings</h3>
    <p>Enter your current password, then choose a new one. Use at least 10 characters with letters and numbers.</p>
    <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success" role="status"><?= h($success) ?></div><?php endif; ?>
    <form method="post" class="crystal-form" style="max-width:520px;margin-top:18px">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['change_password_csrf']) ?>">
      <label for="current_password">Current password</label>
      <div class="login-input-wrap"><span>⌑</span><input id="current_password" type="password" name="current_password" autocomplete="current-password" required><button type="button" class="password-toggle" data-toggle="current_password" aria-label="Show or hide current password">◉</button></div>
      <label for="new_password">New password</label>
      <div class="login-input-wrap"><span>⌑</span><input id="new_password" type="password" name="new_password" minlength="10" autocomplete="new-password" required><button type="button" class="password-toggle" data-toggle="new_password" aria-label="Show or hide new password">◉</button></div>
      <div id="password-strength" class="login-hint">At least 10 characters, including letters and numbers.</div>
      <label for="confirm_password">Confirm new password</label>
      <div class="login-input-wrap"><span>⌑</span><input id="confirm_password" type="password" name="confirm_password" minlength="10" autocomplete="new-password" required><button type="button" class="password-toggle" data-toggle="confirm_password" aria-label="Show or hide confirmation">◉</button></div>
      <button class="btn btn-primary" type="submit" style="margin-top:14px">Update password&nbsp; →</button>
    </form>
    <p class="login-hint" style="margin-top:16px">Forgot your current password? <a href="<?= h($base_url) ?>/forgot-password.php">Reset it using your registered email</a>.</p>
  </div>
</div>
<script>
document.querySelectorAll('[data-toggle]').forEach(button => button.addEventListener('click', () => {
  const field = document.getElementById(button.dataset.toggle);
  field.type = field.type === 'password' ? 'text' : 'password';
  button.textContent = field.type === 'password' ? '◉' : '◎';
}));
const newPassword = document.getElementById('new_password');
const strength = document.getElementById('password-strength');
newPassword?.addEventListener('input', () => {
  let score = 0;
  if (newPassword.value.length >= 10) score++;
  if (/[A-Za-z]/.test(newPassword.value)) score++;
  if (/[0-9]/.test(newPassword.value)) score++;
  if (/[^A-Za-z0-9]/.test(newPassword.value)) score++;
  strength.textContent = ['Add length, letters and numbers.', 'Weak password', 'Fair password', 'Good password', 'Strong password'][score];
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
