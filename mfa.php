<?php
session_start();
require_once 'db.php';
require_once 'header.php';
require_once 'Authenticator.php';

if (!isset($_SESSION['pending_user_id'])) {
    header("Location: login.php");
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = $_POST['otp'];
    $stmt = $conn->prepare("SELECT mfa_secret, role FROM users WHERE id=?");
    $stmt->bind_param('i', $_SESSION['pending_user_id']);
    $stmt->execute();
    $stmt->bind_result($secret, $role);
    if ($stmt->fetch()) {
        $ga = new PHPGangsta_GoogleAuthenticator();
        if ($secret && $ga->verifyCode($secret, $otp, 2)) {
            $_SESSION['user_id'] = $_SESSION['pending_user_id'];
            $_SESSION['role'] = $role;
            unset($_SESSION['pending_user_id']);
            header('Location: index.php');
            exit;
        } elseif (!$secret) {
            $newsecret = $ga->createSecret();
            $qr = $ga->getQRCodeGoogleUrl('user@'.$_SERVER['SERVER_NAME'], $newsecret, $site_title);
            echo '<div class="mfa-center">';
            echo "<h3>Set up MFA</h3><img src='$qr' alt='MFA QR'>";
            echo '<form class="form-narrow" method="post">';
            echo '<input type="hidden" name="newsecret" value="'.$newsecret.'">';
            echo '<label>Enter code from Authenticator app:</label>';
            echo '<input name="otp" required>';
            echo '<button type="submit">Activate MFA & Login</button>';
            echo '</form></div>';
            require_once 'footer.php';
            exit;
        } else {
            $error = "Invalid MFA code";
        }
    }
    $stmt->close();

    if (isset($_POST['newsecret'])) {
        $ga = new PHPGangsta_GoogleAuthenticator();
        if ($ga->verifyCode($_POST['newsecret'], $otp, 2)) {
            $stmt = $conn->prepare("UPDATE users SET mfa_secret=? WHERE id=?");
            $stmt->bind_param('si', $_POST['newsecret'], $_SESSION['pending_user_id']);
            $stmt->execute();
            $stmt->close();
            $q = $conn->prepare("SELECT role FROM users WHERE id=?");
            $q->bind_param('i', $_SESSION['pending_user_id']);
            $q->execute();
            $q->bind_result($role);
            $q->fetch();
            $q->close();
            $_SESSION['user_id'] = $_SESSION['pending_user_id'];
            $_SESSION['role'] = $role;
            unset($_SESSION['pending_user_id']);
            header('Location: index.php');
            exit;
        } else {
            $error = "Invalid code for MFA setup";
        }
    }
}
?>
<h2>MFA Verification</h2>
<?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
<form class="form-narrow" method="post">
    <label>Enter code from Authenticator app:</label>
    <input name="otp" required>
    <button type="submit">Login</button>
</form>
<?php require_once 'footer.php'; ?>