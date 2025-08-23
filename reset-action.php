<?php
require_once 'db.php';
require_once 'Authenticator.php';
require_once 'header.php';

$token = $_GET['token'] ?? '';
$type = $_GET['type'] ?? 'both';
$success = $error = '';
$show_mfa = false;
if (!$token) {
    $error = "Invalid or expired token.";
} else {
    $stmt = $conn->prepare("SELECT id, username, email, reset_token_expiry FROM users WHERE reset_token=?");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $stmt->bind_result($id, $username, $email, $expiry);
    if ($stmt->fetch()) {
        if (strtotime($expiry) < time()) {
            $error = "Token expired. Please request a new reset.";
        } else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['do_reset'])) {
                if ($type == "password" || $type == "both") {
                    $password = $_POST['password'] ?? '';
                    if (strlen($password) < 8) {
                        $error = "Password too short";
                    } else {
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $conn->query("UPDATE users SET password_hash='$password_hash', must_change_password=0 WHERE id=$id");
                        $success = "Password reset!";
                        if ($type == "password") {
                            $conn->query("UPDATE users SET reset_token=NULL, reset_token_expiry=NULL WHERE id=$id");
                        }
                        if ($type == "both") {
                            $show_mfa = true;
                        }
                    }
                }
                if ($type == "mfa" || ($type == "both" && $show_mfa)) {
                    $ga = new PHPGangsta_GoogleAuthenticator();
                    $secret = $ga->createSecret();
                    $qr = $ga->getQRCodeGoogleUrl($username.'@'.(defined('SITE_TITLE') ? SITE_TITLE : 'Shortener'), $secret, (defined('SITE_TITLE') ? SITE_TITLE : 'Shortener'));
                    $conn->query("UPDATE users SET mfa_secret='$secret', reset_token=NULL, reset_token_expiry=NULL WHERE id=$id");
                    $success .= "<br>Your MFA has been reset. Please scan this QR code with your Authenticator app and use the code on next login:<br><img src='$qr'>";
                } else if ($type == "mfa") {
                    $conn->query("UPDATE users SET mfa_secret=NULL, reset_token=NULL, reset_token_expiry=NULL WHERE id=$id");
                    $success = "MFA reset! Next login will require re-registration of MFA.";
                }
            }
        }
    } else {
        $error = "Invalid or expired token.";
    }
    $stmt->close();
}
?>
<h2>Complete Reset</h2>
<?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
<?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
<?php if (!$success && !$error && $token): ?>
<form class="form-narrow" method="post">
    <?php if ($type == "password" || $type == "both"): ?>
    <label>New Password:</label>
    <input name="password" type="password" required>
    <?php endif; ?>
    <button type="submit" name="do_reset" value="1">Reset</button>
</form>
<?php endif; ?>
<?php require_once 'footer.php'; ?>