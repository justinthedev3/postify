<?php
require_once '../config.php';
if (!isset($_SESSION["loggedin"]) || !in_array($_SESSION["role"], ['Creator', 'Administrator'])) { header("location: ../login.php"); exit; }

$msg = '';
$user_id = $_SESSION["user_id"];
$content_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$content = null;

$categories = $conn->query("SELECT category_id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT * FROM content WHERE content_id = ? AND user_id = ?");
$stmt->bind_param("ii", $content_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$content = $result->fetch_assoc();
$stmt->close();

if (!$content) {
    header("location: manage_my_content.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = intval($_POST['category']);
    $thumbnail = $content['thumbnail'];

    if (empty($title) || empty($description) || empty($category_id)) {
        $msg = "Error: Title, Description, and Category are required.";
    } else {
        if (isset($_FILES["thumbnail"]) && $_FILES["thumbnail"]["error"] == 0) {
            $new_thumb_filename = "thumb_" . $user_id . '_' . uniqid() . '.' . pathinfo($_FILES["thumbnail"]["name"], PATHINFO_EXTENSION);
            if (move_uploaded_file($_FILES["thumbnail"]["tmp_name"], "../uploads/thumbnails/" . $new_thumb_filename)) {
                $thumbnail = $new_thumb_filename;
            } else {
                $msg = "Error: Failed to upload new thumbnail.";
            }
        }

        if (empty($msg)) {
            $stmt = $conn->prepare("UPDATE content SET title = ?, description = ?, category_id = ?, thumbnail = ? WHERE content_id = ? AND user_id = ?");
            $stmt->bind_param("ssisii", $title, $description, $category_id, $thumbnail, $content_id, $user_id);
            if ($stmt->execute()) {
                $msg = "Content updated successfully!";
                $content['title'] = $title;
                $content['description'] = $description;
                $content['category_id'] = $category_id;
                $content['thumbnail'] = $thumbnail;
            } else {
                $msg = "Error updating content.";
            }
            $stmt->close();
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
    <title>Edit Content - Postify</title>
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
            <h2 class="section-title">Edit Content</h2>
            <div class="form-card">
            <?php if (!empty($msg)): ?>
                <div style="padding: 1rem; margin-bottom: 1rem; border-radius: 8px; background-color: <?php echo (strpos($msg, 'success') !== false) ? '#28a745' : '#dc3545'; ?>; color: white;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>
            
            <form action="edit_content.php?id=<?php echo $content_id; ?>" method="POST" enctype="multipart/form-data">
                <div class="form-group"><label for="title">Title</label><input type="text" id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($content['title']); ?>" required></div>
                <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($content['description']); ?></textarea></div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo ($cat['category_id'] == $content['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Current Thumbnail</label>
                    <img src="../uploads/thumbnails/<?php echo htmlspecialchars($content['thumbnail']); ?>" alt="Current Thumbnail" style="width: 200px; border-radius: 8px;">
                </div>
                <div class="form-group"><label for="thumbnail">Upload New Thumbnail (Optional)</label><input type="file" id="thumbnail" name="thumbnail" class="form-control"></div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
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