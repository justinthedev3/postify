<?php
require_once '../config.php';

$error_message = '';
$success_message = '';

// Check if redirected from a successful admin registration
switch ($_GET['registration'] ?? '') {
    case 'success':
        $success_message = "Admin account created successfully! You can now log in.";
        break;
}

// If admin is already logged in, redirect to the admin dashboard
if (isset($_SESSION["loggedin"]) && isset($_SESSION["role"]) && $_SESSION["role"] == 'Administrator') {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error_message = "Both email and password are required.";
    } else {
        // Prepare SQL to select ONLY administrators
        $sql = "SELECT user_id, fName, password_hashed, profile_image FROM users WHERE email = ? AND role = 'Administrator'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        // Check if an admin with that email exists
        if ($stmt->num_rows == 1) {
            $stmt->bind_result($user_id, $fname, $password_hashed, $profile_image);
            if ($stmt->fetch()) {
                // Verify the password
                if (password_verify($password, $password_hashed ?? '')) {
                    // Password is correct, start a new session
                    session_regenerate_id();
                    $_SESSION["loggedin"] = true;
                    $_SESSION["user_id"] = $user_id;
                    $_SESSION["fname"] = $fname;
                    $_SESSION["role"] = 'Administrator'; // Explicitly set role
                    $_SESSION["profile_image"] = $profile_image;
                    // Redirect admin to the dashboard
                    header("location: dashboard.php");
                    exit();
                } else {
                    $error_message = "Invalid password.";
                }
            }
        } else {
            $error_message = "No administrator account found with that email.";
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
    <title>Admin Login - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-theme="light">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo">
                <img src="../assets/images/logo.png" alt="Postify Logo" style="margin-left: 130px;"> 
                    <span class="logo-text">Postify Admin</span>
                </div>
                <h1>Admin Panel Login</h1>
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
                <p>No account? <a href="register.php">Create First Admin</a></p>
            </div>
        </div>
    </div>
</body>
</html>