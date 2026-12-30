<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to report content.']);
    exit;
}

$user_id = $_SESSION["user_id"];
$content_id = isset($_POST['content_id']) ? intval($_POST['content_id']) : 0;
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

if ($content_id <= 0 || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Invalid report data.']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO reports (user_id, content_id, reason) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $user_id, $content_id, $reason);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Report submitted successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit report.']);
}

$stmt->close();
$conn->close();
?>