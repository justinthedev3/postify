<?php
// The "Nuke From Orbit" Logout Script - Kills Server Session AND Browser Cookie

// Always start the session to gain access to it.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Unset all session variables
$_SESSION = array();

// 2. Invalidate the session cookie on the browser side.
// This is the CRITICAL step. It tells the browser to delete the cookie.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Finally, destroy the session on the server.
session_destroy();

// 4. Redirect to the homepage. The user should now be fully logged out.
header("Location: index.php");
exit;
?>