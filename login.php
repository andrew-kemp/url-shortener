<?php
session_start();
require_once 'db.php';
require_once 'header.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ident = $_POST['identifier'];
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT id, username, email, password_hash, must_change_password, role FROM users WHERE username=? OR email=?");
    $stmt->bind_param('ss', $ident, $ident);
    $stmt->execute();
    $stmt->bind_result($id, $username, $email, $hash, $must_change, $role);
    if ($stmt->fetch() && password_verify($password, $hash)) {
        $_SESSION['pending_user_id'] = $id;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['role'] = $role;
        if ($must_change) {
            header("Location: account.php?change=1");
            exit;
        }
        header('Location: mfa.php');
        exit;
    } else {
        $error = "Login failed";
    }
    $stmt->close();
}
?>
<h2>Login</h2>
<?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
<form class="form-narrow" method="post">
    <label>Username or Email:</label>
    <input name="identifier" required>
    <label>Password:</label>
    <input name="password" type="password" required>
    <button type="submit">Next</button>
    <div style="text-align:center;">
        <a href="reset.php">Forgot password / MFA?</a>
    </div>
</form>
<?php require_once 'footer.php'; ?>