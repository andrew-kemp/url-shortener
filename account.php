<?php
session_start();
require_once 'db.php';
require_once 'Authenticator.php';
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$error = $success = '';
$stmt = $conn->prepare("SELECT username, email, mfa_secret FROM users WHERE id=?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($username, $email, $mfa_secret);
$stmt->fetch();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['email'])) {
        $new_email = $_POST['email'];
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email address.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $stmt->bind_param('si', $new_email, $user_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows) {
                $error = "Email address already in use";
            } else {
                $stmt2 = $conn->prepare("UPDATE users SET email=? WHERE id=?");
                $stmt2->bind_param('si', $new_email, $user_id);
                $stmt2->execute();
                $stmt2->close();
                $_SESSION['email'] = $new_email;
                $success = "Email updated!";
            }
            $stmt->close();
        }
    }
    if (isset($_POST['password'])) {
        $password = $_POST['password'];
        if (strlen($password) < 8) {
            $error = "Password too short";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?");
            $stmt->bind_param('si', $password_hash, $user_id);
            $stmt->execute();
            $stmt->close();
            $success = "Password updated!";
        }
    }
    if (isset($_POST['setup_mfa'])) {
        $ga = new PHPGangsta_GoogleAuthenticator();
        $secret = $ga->createSecret();
        $stmt = $conn->prepare("UPDATE users SET mfa_secret=? WHERE id=?");
        $stmt->bind_param('si', $secret, $user_id);
        $stmt->execute();
        $stmt->close();
        $qr = $ga->getQRCodeGoogleUrl($username.'@'.$_SERVER['SERVER_NAME'], $secret, $site_title);
        $success = "Scan this QR with your Authenticator app:<br><img src='$qr'>";
    }
}

?>
<h2>Account Settings</h2>
<?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
<?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
<table>
<tr><td>Username:</td><td><?= htmlspecialchars($username) ?></td></tr>
<tr><td>Email:</td><td><?= htmlspecialchars($email) ?></td></tr>
</table>
<h3>Change Email</h3>
<form class="form-narrow" method="post">
    <label>New Email:</label>
    <input name="email" type="email" value="<?= htmlspecialchars($email) ?>" required>
    <button type="submit">Update Email</button>
</form>
<h3>Change Password</h3>
<form class="form-narrow" method="post">
    <label>New Password:</label>
    <input name="password" type="password" required>
    <button type="submit">Update Password</button>
</form>
<h3>Multi-Factor Authentication (MFA)</h3>
<?php if ($mfa_secret): ?>
<p>MFA is active on your account.</p>
<?php else: ?>
<form class="form-narrow" method="post">
    <input type="hidden" name="setup_mfa" value="1">
    <button type="submit">Set up MFA</button>
</form>
<?php endif; ?>
<?php require_once 'footer.php'; ?>