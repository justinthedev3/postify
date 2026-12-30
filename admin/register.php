<?php
require_once '../config.php';

$error_message = '';
$registration_disabled = false;

$sql_check_admin = "SELECT user_id FROM users WHERE role = 'Administrator' LIMIT 1";
$result = $conn->query($sql_check_admin);
if ($result && $result->num_rows > 0) {
    $registration_disabled = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && !$registration_disabled) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($fname) || empty($lname) || empty($email) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        $sql_check_email = "SELECT user_id FROM users WHERE email = ?";
        $stmt_check = $conn->prepare($sql_check_email);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $error_message = "This email is already registered.";
        } else {
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql_insert = "INSERT INTO users (fName, lName, email, password_hashed, role) VALUES (?, ?, ?, ?, 'Administrator')";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("ssss", $fname, $lname, $email, $password_hashed);

            if ($stmt_insert->execute()) {
                header("Location: login.php?registration=success");
                exit();
            } else {
                $error_message = "Error: Could not create account.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create First Admin - Postify</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-theme="light">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo">
                    <img src="../assets/images/logo.png" alt="Postify Logo" style="margin-left: 130px;">
                    <span class="logo-text">Postify Setup</span>
                </div>
                <h1>Create First Admin Account</h1>
            </div>

            <?php if ($registration_disabled): ?>
                <div style="background-color: #ffc107; color: #333; padding: 1rem; border-radius: 8px; text-align: center;">
                    <p><strong>Registration Disabled</strong></p>
                    <p>An administrator account already exists. This form can only be used for the initial setup.</p>
                    <a href="login.php" style="display:inline-block; margin-top:1rem;">Go to Admin Login</a>
                </div>
            <?php else: ?>
                <?php if (!empty($error_message)): ?>
                    <div style="background-color: #dc3545; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align: center;">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                <form action="register.php" method="POST">
                    <div class="form-group"><label for="fname">First Name</label><input type="text" id="fname" name="fname" class="form-control" required></div>
                    <div class="form-group"><label for="lname">Last Name</label><input type="text" id="lname" name="lname" class="form-control" required></div>
                    <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" class="form-control" required></div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Create Admin Account</button>
                </form>
                <div class="auth-footer"><p>Already have an admin account? <a href="login.php">Log in</a></p></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>