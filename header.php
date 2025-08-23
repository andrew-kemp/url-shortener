<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once 'db.php';
function get_setting($name, $default) {
    global $conn;
    $stmt = $conn->prepare("SELECT value FROM settings WHERE name=?");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->bind_result($value);
    if ($stmt->fetch()) {
        $stmt->close();
        return $value;
    } else {
        $stmt->close();
        return $default;
    }
}
$site_title = get_setting('site_name', 'Shortener');
$is_first_user = false;
if (basename($_SERVER['SCRIPT_NAME']) === 'register.php') {
    $result = $conn->query("SELECT COUNT(*) AS cnt FROM users");
    $row = $result->fetch_assoc();
    $is_first_user = ($row['cnt'] == 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($site_title) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
<nav>
<?php if (isset($_SESSION['user_id'])): ?>
    <a href="index.php">Shorten URL</a>
    <a href="view.php">View URLs</a>
    <a href="account.php">Account</a>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="admin.php">Admin Panel</a>
    <?php endif; ?>
    <a href="logout.php">Logout</a>
<?php elseif ($is_first_user): ?>
    <a href="register.php">Register</a>
<?php else: ?>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
<?php endif; ?>
</nav>