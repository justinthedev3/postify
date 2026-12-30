<?php
require_once '../config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION["role"], ['Creator', 'Administrator', 'Viewer'])) {
    header("location: ../login.php");
    exit;
}

$msg = '';
$user_id = $_SESSION["user_id"];

$categories = [];
$result = $conn->query("SELECT category_id, name FROM categories ORDER BY name");
if ($result) {
    $categories = $result->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category'] ?? 0);

    if (empty($title) || empty($description) || $category_id <= 0) {
        $msg = "Error: Title, Description, and Category are required. (Debug: title='$title', desc='$description', cat=$category_id)";
    } else {
        $type = 'Post';
        $file_path = null;
        $thumbnail = 'default-thumbnail.jpg';

        $content_file_uploaded = isset($_FILES["content_file"]) && $_FILES["content_file"]["error"] == 0;
        $thumbnail_file_uploaded = isset($_FILES["thumbnail"]) && $_FILES["thumbnail"]["error"] == 0;

        if ($content_file_uploaded) {
            $allowed_media = ["mp4" => "video/mp4", "mkv" => "video/x-matroska", "jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
            $filename = $_FILES["content_file"]["name"];
            $filetype = $_FILES["content_file"]["type"];
            $filesize = $_FILES["content_file"]["size"];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (!array_key_exists($ext, $allowed_media) || !in_array($filetype, $allowed_media)) {
                $msg = "Error: Invalid content file format. Allowed: MP4, MKV, JPG, PNG.";
            } elseif ($filesize > 300 * 1024 * 1024) { // 300MB
                $msg = "Error: Content file size exceeds 300MB limit.";
            } else {
                if ($ext == 'mp4' || $ext == 'mkv') $type = 'Video';
                else $type = 'Image';
                
                $new_filename = "media_" . $user_id . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES["content_file"]["tmp_name"], "../uploads/media/" . $new_filename)) {
                    $file_path = $new_filename;
                } else {
                    $msg = "Error: Failed to upload content file.";
                }
            }
        }

        if (empty($msg) && $thumbnail_file_uploaded) {
            $allowed_thumbnails = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
            $thumb_filename = $_FILES["thumbnail"]["name"];
            $thumb_filetype = $_FILES["thumbnail"]["type"];
            $thumb_filesize = $_FILES["thumbnail"]["size"];
            $thumb_ext = strtolower(pathinfo($thumb_filename, PATHINFO_EXTENSION));

            if (!array_key_exists($thumb_ext, $allowed_thumbnails) || !in_array($thumb_filetype, $allowed_thumbnails)) {
                $msg = "Error: Invalid thumbnail format. Allowed: JPG, PNG.";
            } elseif ($thumb_filesize > 5 * 1024 * 1024) { // 5MB
                $msg = "Error: Thumbnail size exceeds 5MB limit.";
            } else {
                $new_thumb_filename = "thumb_" . $user_id . '_' . uniqid() . '.' . $thumb_ext;
                if (move_uploaded_file($_FILES["thumbnail"]["tmp_name"], "../uploads/thumbnails/" . $new_thumb_filename)) {
                    $thumbnail = $new_thumb_filename;
                } else {
                    $msg = "Error: Failed to upload thumbnail.";
                }
            }
        }


        if (empty($msg)) {
            if ($_SESSION['role'] == 'Viewer') {
                $update_role_stmt = $conn->prepare("UPDATE users SET role = 'Creator' WHERE user_id = ?");
                $update_role_stmt->bind_param("i", $user_id);
                $update_role_stmt->execute();
                $update_role_stmt->close();
                $_SESSION['role'] = 'Creator'; 
            }

            $stmt = $conn->prepare("INSERT INTO content (user_id, category_id, title, description, type, file_path, thumbnail) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssss", $user_id, $category_id, $title, $description, $type, $file_path, $thumbnail);

            if ($stmt->execute()) {
                $new_content_id = $stmt->insert_id; 
                $stmt->close();
                
                $followers_stmt = $conn->prepare("SELECT user_id FROM followers WHERE creator_id = ?");
                $followers_stmt->bind_param("i", $user_id);
                $followers_stmt->execute();
                $followers_result = $followers_stmt->get_result();
                
                if ($followers_result->num_rows > 0) {
                    $followers = $followers_result->fetch_all(MYSQLI_ASSOC);
                    
                    $notif_sql = "INSERT INTO notifications (recipient_id, sender_id, content_id, type) VALUES (?, ?, ?, 'new_upload')";
                    $notif_stmt = $conn->prepare($notif_sql);
                    
                    
                    foreach ($followers as $follower) {
                        $recipient_id = $follower['user_id'];
                        $notif_stmt->bind_param("iii", $recipient_id, $user_id, $new_content_id);
                        $notif_stmt->execute();
                    }
                    $notif_stmt->close();
                }
                $followers_stmt->close();
                
                $msg = "Content uploaded successfully!";
            } else {
                $msg = "Error: Could not save to database. " . $stmt->error;
                $stmt->close();
            }
        }
    }
}

$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $count_stmt = $conn->prepare("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = ? AND is_read = 0");
    $count_stmt->bind_param("i", $user_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    if ($count_result) {
        $unread_message_count = $count_result->fetch_row()[0];
    }
    $count_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Content - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-theme="light">
<div class="page-overlay"></div>
    <div class="main-wrapper">
        <aside class="sidebar">
        <div class="logo">
                <img src="../assets/images/logo.png" alt="Postify Logo">
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <?php $currentPage = basename($_SERVER['SCRIPT_NAME']); ?>
                    <li class="nav-item"><a href="dashboard.php" class="nav-link <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a href="upload.php" class="nav-link <?php echo ($currentPage == 'upload.php') ? 'active' : ''; ?>"><i class="fas fa-upload"></i> Upload</a></li>
                    <li class="nav-item"><a href="edit_content.php" class="nav-link <?php echo ($currentPage == 'edit_content.php') ? 'active' : ''; ?>"><i class="fas fa-edit"></i> Edit Content</a></li>
                    <li class="nav-item"><a href="manage_my_content.php" class="nav-link <?php echo ($currentPage == 'manage_my_content.php') ? 'active' : ''; ?>"><i class="fas fa-folder-open"></i> My Content</a></li>
                    <li class="nav-item"><a href="../profile.php" class="nav-link <?php echo ($currentPage == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user-edit"></i> Edit Profile</a></li>
                    <hr>
                    <li class="nav-item"><a href="../index.php" class="nav-link"><i class="fas fa-arrow-left"></i> Back to Postify</a></li>
                </ul>
            </nav>
        </aside>

        <div class="main-content">
            <header class="header">
                <button class="hamburger-menu" id="hamburger-menu"><i class="fas fa-bars"></i></button>
                <div class="search-bar">
                    <form action="../search.php" method="GET">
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
                        <a href="upload.php" class="upload-btn"><i class="fas fa-upload"></i> Upload</a>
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
                        $avatar_path = isset($_SESSION['profile_image']) ? '../uploads/avatars/' . htmlspecialchars($_SESSION['profile_image']) : '../uploads/avatars/default-avatar.png';
                        ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Profile" class="profile-avatar" id="profile-avatar-btn">
                            <div class="dropdown-menu" id="dropdown-menu">
                                <div class="dropdown-header">Hello, <?php echo htmlspecialchars($_SESSION["fname"]); ?>!<small><?php echo htmlspecialchars($_SESSION["role"]); ?></small></div>
                                <a href="../profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                                <a href="../messages.php" class="dropdown-item" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div><i class="fas fa-envelope"></i> Messages</div>
                                    <?php if ($unread_message_count > 0): ?>
                                        <span style="background-color: #28a745; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.7rem; font-weight: bold;">
                                            <?php echo $unread_message_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <a href="dashboard.php" class="dropdown-item"><i class="fas fa-tachometer-alt"></i> Creator Dashboard</a>
                                <?php if ($_SESSION["role"] == 'Administrator'): ?>
                                    <a href="../admin/dashboard.php" class="dropdown-item admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="../logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: header("location: ../login.php"); exit(); endif; // Redirect if not logged in ?>
                </div>
            </header>

        <main class="content-container">
            <h2 class="section-title">Upload New Content</h2>
            <div class="form-card">
            <?php if (!empty($msg)): ?>
                <div style="padding: 1rem; margin-bottom: 1rem; border-radius: 8px; background-color: <?php echo (strpos($msg, 'success') !== false) ? '#28a745' : '#dc3545'; ?>; color: white;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>
            
            <form action="upload.php" method="POST" enctype="multipart/form-data">
                <div class="form-group"><label for="title">Title</label><input type="text" id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($title ?? ''); ?>" required></div>
                <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($description ?? ''); ?></textarea></div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control" required>
                        <option value="">Select a category...</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Content File (Video, Image, or leave blank for text post)</label>
                    <div class="file-upload-area">
                        <input type="file" name="content_file" id="content_file" style="opacity: 0; position: absolute; z-index: -1;">
                        <label for="content_file" style="cursor: pointer;">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: var(--muted-text-color);"></i>
                            <p>Click to browse, or drag & drop</p>
                            <p style="font-size: 0.8rem; color: var(--muted-text-color);">Max size: 300MB</p>
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="thumbnail">Custom Thumbnail (Optional)</label>
                    <input type="file" id="thumbnail" name="thumbnail" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Upload Content</button>
            </form>
            </div>
        </main>

        </div>
    </div>
    <script src="../assets/js/live_search.js"></script>
    <script src="../assets/js/main.js"></script> 
    <script src="../assets/js/notifications.js"></script>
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