<?php
session_start();
require_once 'db.php';
require_once 'header.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='error'>Admin access only</div>";
    require_once 'footer.php';
    exit;
}

$success = $error = '';
function gen_password() {
    return bin2hex(random_bytes(12));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Site name
    if (isset($_POST['site_name'])) {
        $site_name = $_POST['site_name'];
        $stmt = $conn->prepare("INSERT INTO settings (name, value) VALUES ('site_name', ?) ON DUPLICATE KEY UPDATE value=?");
        $stmt->bind_param('ss', $site_name, $site_name);
        $stmt->execute();
        $stmt->close();
        $success = "Site name updated.";
    }
    // Add user
    if (isset($_POST['add_user'])) {
        $new_username = $_POST['new_username'];
        $new_email = $_POST['new_email'];
        $new_role = $_POST['new_role'];
        $temp_password = gen_password();
        $password_hash = password_hash($temp_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, role, must_change_password) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param('ssss', $new_username, $new_email, $password_hash, $new_role);
        if ($stmt->execute()) {
            mail($new_email, "Your Shortener Account", "Username: $new_username\nTemporary password: $temp_password\nLogin at ".SITE_URL."/login.php", "From: ".DEFAULT_MAIL_FROM);
            $success = "User added and emailed temporary password.";
        } else {
            $error = "Could not add user (username/email may exist)";
        }
        $stmt->close();
    }
    // Delete user
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        if ($user_id != $_SESSION['user_id']) {
            $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->close();
            $success = "User deleted.";
        } else {
            $error = "You cannot delete yourself.";
        }
    }
    // Promote/demote user
    if (isset($_POST['set_role'])) {
        $user_id = $_POST['user_id'];
        $role = $_POST['role'];
        $stmt = $conn->prepare("UPDATE users SET role=? WHERE id=?");
        $stmt->bind_param('si', $role, $user_id);
        $stmt->execute();
        $stmt->close();
        $success = "Role updated.";
    }
}

$users = $conn->query("SELECT id, username, email, role FROM users");
$site_name = get_setting('site_name', 'Shortener');
$catreport = $conn->query("SELECT category, COUNT(*) AS num, SUM(clicks) AS totalclicks FROM urls GROUP BY category ORDER BY num DESC");
?>
<h2>Admin Panel</h2>
<?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>

<form class="form-narrow" method="post">
    <label>Site Name:</label>
    <input name="site_name" value="<?= htmlspecialchars($site_name) ?>" required>
    <button type="submit">Update Site Name</button>
</form>

<h3>URL Category & Click Report</h3>
<table>
<tr>
    <th>Category</th>
    <th>URLs</th>
    <th>Total Clicks</th>
</tr>
<?php while ($row = $catreport->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['category']) ?></td>
    <td><?= $row['num'] ?></td>
    <td><?= $row['totalclicks'] ?? 0 ?></td>
</tr>
<?php endwhile; ?>
</table>

<h3>Add User</h3>
<form class="form-narrow" method="post">
    <input type="hidden" name="add_user" value="1">
    <label>Username:</label>
    <input name="new_username" required>
    <label>Email:</label>
    <input name="new_email" type="email" required>
    <label>Role:</label>
    <select name="new_role">
        <option value="user">User</option>
        <option value="admin">Admin</option>
    </select>
    <button type="submit">Add User</button>
</form>

<h3>All Users</h3>
<table>
<tr>
    <th>Username</th>
    <th>Email</th>
    <th>Role</th>
    <th>Promote/Demote</th>
    <th>Delete</th>
</tr>
<?php while ($row = $users->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['username']) ?></td>
    <td><?= htmlspecialchars($row['email']) ?></td>
    <td><?= htmlspecialchars($row['role']) ?></td>
    <td>
        <form style="display:inline;" method="post">
            <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
            <select name="role">
                <option value="user"<?= $row['role']=='user'?' selected':'' ?>>User</option>
                <option value="admin"<?= $row['role']=='admin'?' selected':'' ?>>Admin</option>
            </select>
            <button type="submit" name="set_role" value="1">Set Role</button>
        </form>
    </td>
    <td>
        <?php if ($row['id'] != $_SESSION['user_id']): ?>
        <form style="display:inline;" method="post" onsubmit="return confirm('Delete user?');">
            <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
            <button type="submit" name="delete_user" value="1" class="delete-btn">&#128465;</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</table>
<?php require_once 'footer.php'; ?>