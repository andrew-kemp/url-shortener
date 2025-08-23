<?php
session_start();
require_once 'db.php';
require_once 'header.php';

$result = $conn->query("SELECT COUNT(*) AS cnt FROM users");
$row = $result->fetch_assoc();
if ($row['cnt'] == 0) {
    header('Location: register.php');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $long_url = $_POST['long_url'];
    $custom_shortname = $_POST['custom_shortname'];
    $category = $_POST['category'] ?? '';
    if ($custom_shortname) {
        $shortname = substr(preg_replace('/[^A-Za-z0-9]/', '', $custom_shortname), 0, 10);
        $check = $conn->prepare("SELECT id FROM urls WHERE shortname=?");
        $check->bind_param('s', $shortname);
        $check->execute();
        $check->store_result();
        if ($check->num_rows) {
            $error = "Shortname exists";
            $check->close();
        } else {
            $check->close();
            $stmt = $conn->prepare("INSERT INTO urls (shortname, long_url, user_id, category) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssis', $shortname, $long_url, $user_id, $category);
            $stmt->execute();
            $stmt->close();
            $success = "Shortened: <a href='redirect.php?c=$shortname'>".SITE_URL."/$shortname</a>";
        }
    } else {
        do {
            $shortname = bin2hex(random_bytes(3));
            $check = $conn->prepare("SELECT id FROM urls WHERE shortname=?");
            $check->bind_param('s', $shortname);
            $check->execute();
            $check->store_result();
            $exists = $check->num_rows;
            $check->close();
        } while ($exists);
        $stmt = $conn->prepare("INSERT INTO urls (shortname, long_url, user_id, category) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssis', $shortname, $long_url, $user_id, $category);
        $stmt->execute();
        $stmt->close();
        $success = "Shortened: <a href='redirect.php?c=$shortname'>".SITE_URL."/$shortname</a>";
    }
}
?>
<h2><?= htmlspecialchars($site_title) ?></h2>
<?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
<form class="form-narrow" method="post">
    <label>Long URL:</label>
    <input name="long_url" type="url" required placeholder="https://...">
    <label>Custom shortname (max 10 chars):</label>
    <input name="custom_shortname" maxlength="10">
    <label>Category/Tag:</label>
    <input name="category" maxlength="64" placeholder="e.g. Marketing, Sales, Docs">
    <button type="submit">Shorten</button>
</form>
<?php require_once 'footer.php'; ?>