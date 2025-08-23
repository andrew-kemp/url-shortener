<?php
session_start();
require_once 'db.php';
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

$category_filter = $_GET['category'] ?? '';

if ($is_admin) {
    if ($category_filter) {
        $stmt = $conn->prepare("SELECT urls.id, shortname, long_url, username, urls.created_at, category, clicks FROM urls JOIN users ON users.id = urls.user_id WHERE category=? ORDER BY urls.created_at DESC");
        $stmt->bind_param('s', $category_filter);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query("SELECT urls.id, shortname, long_url, username, urls.created_at, category, clicks FROM urls JOIN users ON users.id = urls.user_id ORDER BY urls.created_at DESC");
    }
} else {
    if ($category_filter) {
        $stmt = $conn->prepare("SELECT urls.id, shortname, long_url, username, urls.created_at, category, clicks FROM urls JOIN users ON users.id = urls.user_id WHERE users.id=? AND category=? ORDER BY urls.created_at DESC");
        $stmt->bind_param('is', $user_id, $category_filter);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $stmt = $conn->prepare("SELECT urls.id, shortname, long_url, username, urls.created_at, category, clicks FROM urls JOIN users ON users.id = urls.user_id WHERE users.id=? ORDER BY urls.created_at DESC");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}
$categories = [];
$catres = $conn->query("SELECT DISTINCT category FROM urls WHERE category!=''");
while ($row = $catres->fetch_assoc()) {
    $categories[] = $row['category'];
}
?>
<h2>Your Shortened URLs</h2>
<form method="get" style="margin-bottom:10px;">
    <label for="category">Filter by Category:</label>
    <select name="category" id="category" onchange="this.form.submit()">
        <option value="">All</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= ($cat==$category_filter)?'selected':'' ?>><?= htmlspecialchars($cat) ?></option>
        <?php endforeach; ?>
    </select>
</form>
<div class="url-table-container">
<table>
<tr>
    <th>Short</th>
    <th>Full URL</th>
    <th>Category</th>
    <th>Clicks</th>
    <th>Creator</th>
    <th>Created</th>
    <th>QR</th>
    <th>Delete</th>
</tr>
<?php while ($row = $result->fetch_assoc()):
    $short_url = SITE_URL . "/" . $row['shortname'];
    $qr_url = "https://chart.googleapis.com/chart?chs=100x100&cht=qr&chl=" . urlencode($short_url);
?>
<tr>
    <td><a href="redirect.php?c=<?= htmlspecialchars($row['shortname']) ?>" target="_blank"><?= $short_url ?></a></td>
    <td><a href="<?= htmlspecialchars($row['long_url']) ?>" target="_blank"><?= htmlspecialchars($row['long_url']) ?></a></td>
    <td><?= htmlspecialchars($row['category']) ?></td>
    <td><?= htmlspecialchars($row['clicks']) ?></td>
    <td><?= htmlspecialchars($row['username']) ?></td>
    <td><?= htmlspecialchars($row['created_at']) ?></td>
    <td><img class="qr-img" src="<?= $qr_url ?>" alt="QR"></td>
    <td>
        <?php if ($is_admin || $row['username'] == $_SESSION['username']): ?>
        <form method="post" action="delete.php" style="display:inline;">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <button class="delete-btn" type="submit" title="Delete" onclick="return confirm('Delete this URL?');">&#128465;</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</table>
</div>
<?php require_once 'footer.php'; ?>