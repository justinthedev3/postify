<?php
require_once 'admin_auth.php';

$msg = '';
$edit_category = null; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name']);
    $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;

    if (!empty($category_name)) {
        if ($category_id > 0) { 
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE category_id = ?");
            $stmt->bind_param("si", $category_name, $category_id);
            $msg = "Category updated successfully!";
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $category_name);
            $msg = "Category added successfully!";
        }
        $stmt->execute();
    } else {
        $msg = "Error: Category name cannot be empty.";
    }
    header("Location: manage_categories.php");
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $_GET['id']);
    $stmt->execute();
    $edit_category = $stmt->get_result()->fetch_assoc();
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $_GET['id']);
    $stmt->execute();
    header("Location: manage_categories.php");
    exit;
}

$sql = "SELECT cat.category_id, cat.name, COUNT(con.content_id) as content_count
        FROM categories cat
        LEFT JOIN content con ON cat.category_id = con.category_id
        GROUP BY cat.category_id, cat.name
        ORDER BY cat.name ASC";
$categories = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $count_result = $conn->query("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = $user_id AND is_read = 0");
    if ($count_result) {
        $unread_message_count = $count_result->fetch_row()[0];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Postify</title>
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
                    <li class="nav-item"><a href="dashboard.php" class="nav-link <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-shield-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a href="manage_users.php" class="nav-link <?php echo ($currentPage == 'manage_users.php') ? 'active' : ''; ?>"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                    <li class="nav-item"><a href="manage_content.php" class="nav-link <?php echo ($currentPage == 'manage_content.php') ? 'active' : ''; ?>"><i class="fas fa-flag"></i> Reported Content</a></li>
                    <li class="nav-item"><a href="manage_categories.php" class="nav-link <?php echo ($currentPage == 'manage_categories.php') ? 'active' : ''; ?>"><i class="fas fa-tags"></i> Categories</a></li>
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
                    <span style="margin-right: 1rem;">Welcome, Admin!</span>
                    <button class="theme-toggle" id="theme-toggle"><i class="fas fa-moon"></i></button>
                    <div class="profile-dropdown dropdown-container">
                        <?php
                        $avatar_path = isset($_SESSION['profile_image']) ? '../uploads/avatars/' . htmlspecialchars($_SESSION['profile_image']) : '../uploads/avatars/default-avatar.png';
                        ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Profile" class="profile-avatar" id="profile-avatar-btn">
                        <div class="dropdown-menu" id="dropdown-menu">
                            <div class="dropdown-header">Hello, <?php echo htmlspecialchars($_SESSION["fname"]); ?>!<small>Administrator</small></div>
                            <a href="../profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                            <a href="../messages.php" class="dropdown-item" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div><i class="fas fa-envelope"></i> Messages</div>
                                    <?php if ($unread_message_count > 0): ?>
                                        <span style="background-color: #28a745; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.7rem; font-weight: bold;">
                                            <?php echo $unread_message_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            <a href="dashboard.php" class="dropdown-item admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>
        <main class="content-container">
            <h2 class="section-title">Manage Categories</h2>
            <div class="form-card" style="margin-bottom: 2rem;">
                <h3><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></h3>
                <form action="manage_categories.php" method="POST">
                    <?php if ($edit_category): ?>
                        <input type="hidden" name="category_id" value="<?php echo $edit_category['category_id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="category_name">Category Name</label>
                        <input type="text" id="category_name" name="category_name" class="form-control" value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo $edit_category ? 'Update' : 'Add'; ?> Category</button>
                    <?php if ($edit_category): ?>
                        <a href="manage_categories.php" class="btn" style="background: var(--muted-text-color); color: white;">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="data-table-container">
                <table class="data-table">
                    <thead><tr><th>Category Name</th><th>Content Count</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cat['name']); ?></td>
                            <td><?php echo number_format($cat['content_count']); ?></td>
                            <td class="action-cell">
                                <a href="manage_categories.php?action=edit&id=<?php echo $cat['category_id']; ?>" class="btn" style="background-color: #ffc107; color: #000;">Edit</a>
                                <a href="manage_categories.php?action=delete&id=<?php echo $cat['category_id']; ?>" onclick="return confirm('Are you sure you want to delete this category?');" class="btn" style="background-color: #dc3545; color: white;">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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