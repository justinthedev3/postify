<?php
require_once 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$profile_msg = '';
$password_msg = '';
$user = null;

$stmt = $conn->prepare("SELECT fName, lName, email, profile_image, banner_image, bio FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Error: Could not retrieve user data.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_profile'])) {
        $bio = trim($_POST['bio']);
        $profile_image = $user['profile_image'];
        $banner_image = $user['banner_image'];

        if (isset($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] == 0) {
            $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
            $filename = $_FILES["profile_image"]["name"];
            $filetype = $_FILES["profile_image"]["type"];
            $filesize = $_FILES["profile_image"]["size"];

            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            if (!array_key_exists($ext, $allowed) || !in_array($filetype, $allowed)) {
                $profile_msg = "Error: Please select a valid file format (JPG, PNG, GIF).";
            } elseif ($filesize > 5 * 1024 * 1024) {
                $profile_msg = "Error: File size is larger than the allowed limit (5MB).";
            } else {
                $new_filename = "avatar_" . $user_id . '_' . uniqid() . '.' . $ext;
                $upload_path = "uploads/avatars/" . $new_filename;

                if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $upload_path)) {
                    $profile_image = $new_filename;
                } else {
                    $profile_msg = "Error: There was a problem uploading your file.";
                }
            }
        }

         if (isset($_FILES["banner_image"]) && $_FILES["banner_image"]["error"] == 0) {
        $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
        $filename = $_FILES["banner_image"]["name"];
        $filetype = $_FILES["banner_image"]["type"];
        $filesize = $_FILES["banner_image"]["size"];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        if (!array_key_exists($ext, $allowed)) {
            $profile_msg = "Error: Invalid banner format (JPG, PNG only).";
        } elseif ($filesize > 5 * 1024 * 1024) { // Max 5MB
            $profile_msg = "Error: Banner image size is too large (5MB limit).";
        } else {
            $new_banner_filename = "banner_" . $user_id . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES["banner_image"]["tmp_name"], "uploads/banners/" . $new_banner_filename)) {
                $banner_image = $new_banner_filename; // Set new banner name for DB update
            } else {
                $profile_msg = "Error: Failed to upload banner image.";
            }
        }
    }

        if (empty($profile_msg)) {
            $stmt = $conn->prepare("UPDATE users SET bio = ?, profile_image = ?, banner_image = ? WHERE user_id = ?");
             $stmt->bind_param("sssi", $bio, $profile_image, $banner_image, $user_id);

        if ($stmt->execute()) {
            $profile_msg = "Profile updated successfully!";
            $_SESSION['profile_image'] = $profile_image; 

            $user['bio'] = $bio;
            $user['profile_image'] = $profile_image;
            $user['banner_image'] = $banner_image;

            $_SESSION['profile_image'] = $profile_image;

        
        } else {
            $profile_msg = "Error: Could not update profile.";
        }
            $stmt->close();
        }
    }

    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $password_msg = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $password_msg = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $password_msg = "New password must be at least 6 characters long.";
        } else {
            $stmt = $conn->prepare("SELECT password_hashed FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->bind_result($password_hashed);
            $stmt->fetch();
            $stmt->close();

            if (password_verify($current_password, $password_hashed)) {
                $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password_hashed = ? WHERE user_id = ?");
                $stmt->bind_param("si", $new_password_hashed, $user_id);
                if ($stmt->execute()) {
                    $password_msg = "Password changed successfully!";
                } else {
                    $password_msg = "Error: Could not change password.";
                }
                $stmt->close();
            } else {
                $password_msg = "Incorrect current password.";
            }
        }
    }
}


$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $count_result = $conn->query("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = $user_id AND is_read = 0");
    if ($count_result) {
        $unread_message_count = $count_result->fetch_row()[0];
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-theme="light">
<div class="page-overlay"></div>
    <div class="loader-wrapper" id="loader-wrapper">
        <div class="loader"></div>
    </div>

    <div class="main-wrapper">
        <aside class="sidebar">
            <div class="logo">
                <img src="assets/images/logo.png" alt="Postify Logo">
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <?php $currentPage = basename($_SERVER['SCRIPT_NAME']); ?>
                    <li class="nav-item"><a href="index.php" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>"><i class="fas fa-home"></i> Home</a></li>
                    <li class="nav-item"><a href="trending.php" class="nav-link <?php echo ($currentPage == 'trending.php') ? 'active' : ''; ?>"><i class="fas fa-fire"></i> Trending</a></li>
                    <li class="nav-item"><a href="explore.php" class="nav-link <?php echo ($currentPage == 'explore.php') ? 'active' : ''; ?>"><i class="fas fa-compass"></i> Explore</a></li>
                    <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <li class="nav-item"><a href="profile.php" class="nav-link <?php echo ($currentPage == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user"></i> My Profile</a></li>
                    <?php endif; ?>
                    <hr>
                    <li class="nav-item"><a href="gaming.php" class="nav-link <?php echo ($currentPage == 'gaming.php') ? 'active' : ''; ?>"><i class="fas fa-gamepad"></i> Gaming</a></li>
                    <li class="nav-item"><a href="music.php" class="nav-link <?php echo ($currentPage == 'music.php') ? 'active' : ''; ?>"><i class="fas fa-music"></i> Music</a></li>
                    <li class="nav-item"><a href="movies.php" class="nav-link <?php echo ($currentPage == 'movies.php') ? 'active' : ''; ?>"><i class="fas fa-film"></i> Movies</a></li>
                    <li class="nav-item">
                        <a href="browse_playlists.php" class="nav-link <?php echo ($currentPage == 'browse_playlists.php') ? 'active' : ''; ?>">
                            <i class="fas fa-layer-group"></i> Playlists
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <div class="main-content">
        <header class="header">
                <button class="hamburger-menu" id="hamburger-menu"><i class="fas fa-bars"></i></button>
                <div class="search-bar">
                    <form action="search.php" method="GET">
                        <i class="fas fa-search"></i>
                        <input type="text" name="query" id="live-search-input" class="search-input" placeholder="Search for content..." autocomplete="off" required>
                    </form>
                    <div class="search-results-dropdown" id="search-results-container"></div>
                </div>
                <div class="header-actions">
                <button class="theme-toggle mobile-search-btn" id="mobile-search-btn">
                    <i class="fas fa-search"></i>
                </button>
                    <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <a href="creator/upload.php" class="upload-btn"><i class="fas fa-upload"></i> Upload</a>
                        <div class="notification-dropdown dropdown-container">
                            <button class="theme-toggle" id="notification-bell-btn">
                                <i class="fas fa-bell"></i>
                                <span class="notification-count" id="notification-count"></span>
                            </button>
                            <div class="dropdown-menu" id="notification-dropdown-menu">
                                <div class="dropdown-header">Notifications</div>
                                <div id="notification-list">
                                    <div class="notification-item">No new notifications.</div>
                                </div>
                            </div>
                        </div>
                        <button class="theme-toggle" id="theme-toggle"><i class="fas fa-moon"></i></button>
                        <div class="profile-dropdown dropdown-container">
                        <?php
                        $avatar_path = isset($_SESSION['profile_image']) ? 'uploads/avatars/' . htmlspecialchars($_SESSION['profile_image']) : 'uploads/avatars/default-avatar.png';
                        ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Profile" class="profile-avatar" id="profile-avatar-btn">
                            <div class="dropdown-menu" id="dropdown-menu">
                                <div class="dropdown-header">Hello, <?php echo htmlspecialchars($_SESSION["fname"]); ?>!<small><?php echo htmlspecialchars($_SESSION["role"]); ?></small></div>
                                <a href="profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                                <a href="messages.php" class="dropdown-item" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div><i class="fas fa-envelope"></i> Messages</div>
                                    <?php if ($unread_message_count > 0): ?>
                                        <span style="background-color: #28a745; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.7rem; font-weight: bold;">
                                            <?php echo $unread_message_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <?php if ($_SESSION["role"] == 'Creator' || $_SESSION["role"] == 'Administrator'): ?>
                                    <a href="creator/dashboard.php" class="dropdown-item"><i class="fas fa-tachometer-alt"></i> Creator Dashboard</a>
                                <?php endif; ?>
                                <?php if ($_SESSION["role"] == 'Administrator'): ?>
                                    <a href="admin/dashboard.php" class="dropdown-item admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <button class="theme-toggle" id="theme-toggle" style="margin-right: 1rem;"><i class="fas fa-moon"></i></button>
                        <a href="login.php" class="btn">Login</a>
                        <a href="register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </header>
        
        <main class="content-container">
            <h2 class="section-title">Manage Your Profile</h2>
            <div class="form-card" style="max-width: 700px; margin: auto;">
            
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <h3>Profile Information</h3>
                <?php if (!empty($profile_msg)): ?>
                    <div style="padding: 1rem; margin-bottom: 1rem; border-radius: 8px; background-color: <?php echo (strpos($profile_msg, 'success') !== false) ? '#28a745' : '#dc3545'; ?>; color: white;">
                        <?php echo $profile_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="form-group" style="text-align: center;">
                    <img src="uploads/avatars/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile Picture" class="profile-avatar" style="width: 120px; height: 120px; margin-bottom: 1rem; cursor: default; object-fit: cover;">
                    <label for="profile_image">Change Profile Picture (Max 5MB)</label>
                    <input type="file" id="profile_image" name="profile_image" class="form-control" accept="image/*">
                </div>
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" class="form-control" rows="4" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio']); ?></textarea>
                </div>
                 <div class="form-group">
                    <?php if (!empty($user['banner_image'])): ?>
                        <img src="uploads/banners/<?php echo htmlspecialchars($user['banner_image']); ?>" alt="Current Banner" style="width: 100%; border-radius: 8px; margin-bottom: 1rem; object-fit: cover; aspect-ratio: 16/5;">
                    <?php else: ?>
                        <div style="width: 100%; height: 150px; background-color: var(--primary-color); border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; color: white;">No banner set</div>
                    <?php endif; ?>
                    <label for="banner_image">Change Banner Image (Recommended: 1500x400px, Max 5MB)</label>
                    <input type="file" id="banner_image" name="banner_image" class="form-control" accept="image/*">
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary">Save Profile</button>
            </form>

            <hr style="margin: 2.5rem 0; border-color: var(--border-color);">
            <form action="profile.php" method="POST">
                <h3>Change Password</h3>
                <?php if (!empty($password_msg)): ?>
                     <div style="padding: 1rem; margin-bottom: 1rem; border-radius: 8px; background-color: <?php echo (strpos($password_msg, 'success') !== false) ? '#28a745' : '#dc3545'; ?>; color: white;">
                        <?php echo $password_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required>
                </div>
                 <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
            </form>
            </div>
        </main>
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
    <a href="#" class="back-to-top-btn" id="back-to-top-btn">
        <i class="fas fa-arrow-up"></i>
    </a>
</body>
</html>