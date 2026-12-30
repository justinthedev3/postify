<?php
require_once 'config.php'; // Include the database connection

$error_message = ''; // Variable to store error messages

// Check if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data and trim whitespace
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // --- Basic Validation ---
    if (empty($fname) || empty($lname) || empty($email) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // --- Check if email already exists ---
        $sql_check = "SELECT user_id FROM users WHERE email = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $error_message = "An account with this email already exists.";
        } else {
            // --- Email is unique, proceed with registration ---
            
            // Hash the password for security
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);

            // Prepare the SQL statement to prevent SQL injection
            $sql_insert = "INSERT INTO users (fName, lName, email, password_hashed) VALUES (?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("ssss", $fname, $lname, $email, $password_hashed);

            // Execute the statement
            if ($stmt_insert->execute()) {
                $new_user_id = $stmt_insert->insert_id;

                // --- Handle banner image upload ---
                if (isset($_FILES["banner_image"]) && $_FILES["banner_image"]["error"] == 0) {
                    $ext = pathinfo($_FILES["banner_image"]["name"], PATHINFO_EXTENSION);
                    $new_banner_filename = "banner_" . $new_user_id . '_' . uniqid() . '.' . $ext;
                    
                    if (!is_dir("uploads/banners/")) {
                        mkdir("uploads/banners/", 0777, true);
                    }

                    if (move_uploaded_file($_FILES["banner_image"]["tmp_name"], "uploads/banners/" . $new_banner_filename)) {
                        $update_stmt = $conn->prepare("UPDATE users SET banner_image = ? WHERE user_id = ?");
                        $update_stmt->bind_param("si", $new_banner_filename, $new_user_id);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }
                }

                // Registration successful, redirect to the login page
                header("Location: login.php?registration=success");
                exit();
            } else {
                $error_message = "Error: Could not register. Please try again later.";
            }
            $stmt_insert->close();
        }
        
        $stmt_check->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Postify</title>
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
                <h1>Create an Account</h1>
                <p>Join our community of creators and viewers.</p>
            </div>
            <?php if (!empty($error_message)): ?>
                <div style="background-color: #dc3545; color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align: center;">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            <form action="register.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="fname">First Name</label>
                    <input type="text" id="fname" name="fname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="lname">Last Name</label>
                    <input type="text" id="lname" name="lname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="banner_image">Banner Image (Optional)</label>
                    <input type="file" id="banner_image" name="banner_image" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
            </form>
            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Log in</a></p>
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