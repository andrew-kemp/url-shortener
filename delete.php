<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$id = $_POST['id'] ?? null;
if ($id) {
    if ($is_admin) {
        $stmt = $conn->prepare("DELETE FROM urls WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("DELETE FROM urls WHERE id=? AND user_id=?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }
}
header('Location: view.php');
exit;