<?php
require_once 'db.php';
$c = $_GET['c'] ?? '';
if (!$c) die("Missing code");
$stmt = $conn->prepare("SELECT id, long_url FROM urls WHERE shortname=?");
$stmt->bind_param('s', $c);
$stmt->execute();
$stmt->bind_result($url_id, $long_url);
if ($stmt->fetch()) {
    $conn->query("UPDATE urls SET clicks=clicks+1 WHERE id=$url_id");
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $logstmt = $conn->prepare("INSERT INTO url_clicks (url_id, referer, user_agent) VALUES (?, ?, ?)");
    $logstmt->bind_param('iss', $url_id, $referer, $ua);
    $logstmt->execute();
    $logstmt->close();
    header("Location: $long_url", true, 302);
    exit;
}
$stmt->close();
http_response_code(404);
echo "URL not found";