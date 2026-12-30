<?php
require_once 'config.php';

// Ensure the user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Get the notification ID and the final destination URL
$notification_id = isset($_GET['notif_id']) ? intval($_GET['notif_id']) : 0;
$redirect_url = isset($_GET['redirect_url']) ? urldecode($_GET['redirect_url']) : 'index.php'; // Default to index.php
$user_id = $_SESSION['user_id'];

// Check if we have a valid notification ID
if ($notification_id > 0) {
    // Mark this specific notification as read for the current user
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND recipient_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

// After marking as read (or if there was no notif_id), redirect the user to the final destination.
header("Location: " . $redirect_url);
exit;
?>