<?php
require_once 'db.php';
require_once 'header.php';

$sent = false;
$error = '';
$mail_from = get_setting('mail_from', defined('DEFAULT_MAIL_FROM') ? DEFAULT_MAIL_FROM : 'no-reply@example.com');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $reset_type = $_POST['reset_type'] ?? 'both';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows) {
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', time()+3600);
            $stmt2 = $conn->prepare("UPDATE users SET reset_token=?, reset_token_expiry=? WHERE email=?");
            $stmt2->bind_param('sss', $token, $expiry, $email);
            $stmt2->execute();
            $reset_link = SITE_URL."/reset-action.php?token=$token&type=$reset_type";
            if (ENABLE_RESET_EMAIL == 'y') {
                mail($email, "Shortener Reset Instructions", "Use this link to reset your password and/or MFA: $reset_link\nLink expires in 1 hour.", "From: ".$mail_from);
                $sent = true;
            } else {
                $sent = false;
                $error = "Reset by email is disabled by the administrator.";
            }
            $stmt2->close();
        } else {
            $error = "No account found with that email address.";
        }
        $stmt->close();
    }
}
?>
<h2>Reset Password or MFA</h2>
<?php if ($sent): ?>
<div class="success">Reset link sent! Check your email.</div>
<?php elseif ($error): ?>
<div class="error"><?= $error ?></div><?php endif; ?>
<form class="form-narrow" method="post">
    <label>Email:</label>
    <input name="email" type="email" required>
    <div class="radio-group">
        <label><input type="radio" name="reset_type" value="password" checked> Reset Password</label>
        <label><input type="radio" name="reset_type" value="mfa"> Reset MFA</label>
        <label><input type="radio" name="reset_type" value="both"> Reset Both</label>
    </div>
    <button type="submit">Send Reset Link</button>
</form>
<?php require_once 'footer.php'; ?>