<?php
require_once 'config.php'; // Includes the session_start()
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}
$error_message = '';
$success_message = '';

// Check if redirected from a successful registration
switch ($_GET['registration'] ?? '') {
    case 'success':
        $success_message = "Registration successful! You can now log in.";
        break;
}

// Check if the user is already logged in, if so, redirect them to the home page
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error_message = "Both email and password are required.";
    } else {
        // Prepare SQL to prevent SQL injection
        $sql = "SELECT user_id, fName, password_hashed, role, profile_image FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        // Check if a user with that email exists
        if ($stmt->num_rows == 1) {
            $stmt->bind_result($user_id, $fname, $password_hashed, $role, $profile_image);
            if ($stmt->fetch()) {
                // Verify the password
                if (password_verify($password, $password_hashed ?? '')) {
                    // Password is correct, start a new session
                    session_regenerate_id(); // Security measure
                    $_SESSION["loggedin"] = true;
                    $_SESSION["user_id"] = $user_id;
                    $_SESSION["fname"] = $fname;
                    $_SESSION["role"] = $role;
                    $_SESSION["profile_image"] = $profile_image;
                    // Redirect user to the home page
                    header("location: index.php");
                    exit();
                } else {
                    $error_message = "The password you entered was not valid.";
                }
            }
        } else {
            $error_message = "No account found with that email.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-theme="light">
<div class="page-overlay"></div>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo">
                    <img src="assets/images/logo.png" alt="Postify Logo" style="margin-left: 130px;">
                </div>
                <h1>Welcome Back!</h1>
                <p>Login to continue sharing your content.</p>
            </div>
            <?php if (!empty($error_message)): ?>
                <div style="background-color: #dc3545; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align: center;">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div style="background-color: #28a745; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align: center;">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>
            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Sign up</a></p>
            </div>
        </div>
    </div>
    <script src="assets/js/live_search.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            toggleLoader(true);
        });

        window.addEventListener('load', function() {
            setTimeout(function() {
                toggleLoader(false);
            }, 2000);
        });
    </script>
</body>
</html>