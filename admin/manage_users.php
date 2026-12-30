<?php
require_once 'admin_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'];

    if ($user_id !== $_SESSION['user_id']) {
        if ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        } elseif (in_array($action, ['Viewer', 'Creator', 'Administrator'])) {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->bind_param("si", $action, $user_id);
            $stmt->execute();
        }
    }
    header("Location: manage_users.php"); // Refresh page
    exit;
}

$users = $conn->query("SELECT user_id, fName, lName, email, role, created_at FROM users ORDER BY user_id ASC")->fetch_all(MYSQLI_ASSOC);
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
    <title>Manage Users - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        @media (max-width: 768px) {
            .data-table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .manage-users-table {
                min-width: 600px;
                font-size: 0.85rem;
            }
            
            .manage-users-table th,
            .manage-users-table td {
                padding: 0.5rem 0.25rem;
                white-space: nowrap;
            }
            
            .action-cell {
                min-width: 200px;
            }
            
            .action-cell form {
                margin: 0.25rem 0;
            }
            
            .action-cell select {
                font-size: 0.8rem;
                padding: 0.25rem;
                width: 100px;
            }
            
            .action-cell .btn {
                font-size: 0.8rem;
                padding: 0.25rem 0.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .section-title {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
            
            .manage-users-table {
                font-size: 0.75rem;
            }
            
            .action-cell select {
                width: 80px;
                font-size: 0.7rem;
            }
            
            .action-cell .btn {
                font-size: 0.7rem;
                padding: 0.2rem 0.4rem;
            }
        }
    </style>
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
            <h2 class="section-title">Manage Users</h2>
            <div class="data-table-container">
                <table class="data-table manage-users-table">
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($user['fName'] . ' ' . $user['lName']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td class="action-cell">
                                <?php if ($user['user_id'] !== $_SESSION['user_id']): // Admin can't edit themselves ?>
                                <form method="POST" style="display:inline-block;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <select name="action" onchange="this.form.submit()">
                                        <option value="">Change Role</option>
                                        <option value="Viewer">Viewer</option>
                                        <option value="Creator">Creator</option>
                                        <option value="Administrator">Administrator</option>
                                    </select>
                                </form>
                                <form method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this user? This is irreversible.');">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" name="action" value="delete" class="btn" style="background-color: #dc3545; color: white;">Delete</button>
                                </form>
                                <?php else: ?>
                                    <span>(Current User)</span>
                                <?php endif; ?>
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