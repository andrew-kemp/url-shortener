<?php
require_once 'db.php';
require_once 'header.php';
require_once 'Authenticator.php';

$result = $conn->query("SELECT COUNT(*) AS cnt FROM users");
$row = $result->fetch_assoc();
$is_first_user = ($row['cnt'] == 0);

if (!$is_first_user && isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$ga = new PHPGangsta_GoogleAuthenticator();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $otp = $_POST['otp'] ?? '';
    $role = $is_first_user ? 'admin' : 'user';
    $site_name = $_POST['site_name'] ?? null;

    if (strlen($username) < 3) die("Username too short");
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) die("Please enter a valid email address");

    $stmt = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $stmt->bind_param('ss', $username, $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows) die("Username or email already exists");
    $stmt->close();

    $secret = $_POST['mfa_secret'] ?? '';
    if (!$secret) {
        $secret = $ga->createSecret();
        $qr = $ga->getQRCodeGoogleUrl($username.'@'.$site_name, $secret, $site_name ?? 'Shortener');
        echo '<div class="mfa-center">';
        echo "<h2>Scan with Authenticator</h2>
        <img src='$qr' alt='MFA QR'>";
        echo '<form class="form-narrow" method="post">';
        if ($is_first_user) echo '<label>Site Name:</label><input name="site_name" required value="'.htmlspecialchars($site_name).'">';
        echo '<input type="hidden" name="mfa_secret" value="'.$secret.'">';
        echo '<input type="hidden" name="username" value="'.htmlspecialchars($username).'">';
        echo '<input type="hidden" name="email" value="'.htmlspecialchars($email).'">';
        echo '<input type="hidden" name="password" value="'.htmlspecialchars($password).'">';
        echo '<label>Enter code from Authenticator app:</label>';
        echo '<input name="otp" required>';
        echo '<button type="submit">Verify & Register</button>';
        echo '</form></div>';
        require_once 'footer.php';
        exit;
    } else {
        if (!$ga->verifyCode($secret, $otp, 2)) {
            echo '<div class="mfa-center">';
            echo "<div class='error'>Invalid OTP code. Try again.</div>";
            $qr = $ga->getQRCodeGoogleUrl($username.'@'.$site_name, $secret, $site_name ?? 'Shortener');
            echo "<h2>Scan with Authenticator</h2>
            <img src='$qr' alt='MFA QR'>";
            echo '<form class="form-narrow" method="post">';
            if ($is_first_user) echo '<label>Site Name:</label><input name="site_name" required value="'.htmlspecialchars($site_name).'">';
            echo '<input type="hidden" name="mfa_secret" value="'.$secret.'">';
            echo '<input type="hidden" name="username" value="'.htmlspecialchars($username).'">';
            echo '<input type="hidden" name="email" value="'.htmlspecialchars($email).'">';
            echo '<input type="hidden" name="password" value="'.htmlspecialchars($password).'">';
            echo '<label>Enter code from Authenticator app:</label>';
            echo '<input name="otp" required>';
            echo '<button type="submit">Verify & Register</button>';
            echo '</form></div>';
            require_once 'footer.php';
            exit;
        }
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, mfa_secret, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $username, $email, $password_hash, $secret, $role);
        $stmt->execute();
        $stmt->close();
        if ($is_first_user && $site_name) {
            $stmt2 = $conn->prepare("INSERT INTO settings (name, value) VALUES ('site_name', ?) ON DUPLICATE KEY UPDATE value=?");
            $stmt2->bind_param('ss', $site_name, $site_name);
            $stmt2->execute();
            $stmt2->close();
        }
        echo "<h3>User Registered!</h3><a href='login.php'>Go to Login</a>";
        require_once 'footer.php';
        exit;
    }
}
?>
<h2>Register</h2>
<form class="form-narrow" method="post">
    <?php if ($is_first_user): ?>
    <label>Site Name:</label>
    <input name="site_name" required>
    <?php endif; ?>
    <label>Username:</label>
    <input name="username" required>
    <label>Email:</label>
    <input name="email" type="email" required>
    <label>Password:</label>
    <input name="password" type="password" required>
    <button type="submit">Register</button>
</form>
<?php require_once 'footer.php'; ?>