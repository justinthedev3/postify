<?php
require_once 'admin_auth.php';

$stats = [
    'users' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'content' => $conn->query("SELECT COUNT(*) as count FROM content")->fetch_assoc()['count'],
    'categories' => $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'],
    'reports' => $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'pending'")->fetch_assoc()['count']
];

$chart_data = [
    'labels' => [],
    'uploads' => [],
    'views' => []
];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_data['labels'][] = date('M d', strtotime($date));

    $uploads_result = $conn->query("SELECT COUNT(*) as count FROM content WHERE DATE(upload_date) = '$date'")->fetch_assoc();
    $chart_data['uploads'][] = $uploads_result['count'];

    $views_result = $conn->query("SELECT SUM(views) as count FROM content WHERE DATE(upload_date) = '$date'")->fetch_assoc();
    $chart_data['views'][] = $views_result['count'] ?? 0;
}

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
    <title>Admin Dashboard - Postify</title>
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
                <h2 class="section-title">Admin Dashboard</h2>

            <div class="content-grid" style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
                <div class="content-card" style="padding: 1.5rem;"><i class="fas fa-users"></i><h3>Total Users</h3><p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['users']); ?></p></div>
                <div class="content-card" style="padding: 1.5rem;"><i class="fas fa-file-alt"></i><h3>Total Content</h3><p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['content']); ?></p></div>
                <div class="content-card" style="padding: 1.5rem;"><i class="fas fa-flag"></i><h3>Pending Reports</h3><p style="font-size: 2rem; font-weight: 700; color: #dc3545;"><?php echo number_format($stats['reports']); ?></p></div>
                <div class="content-card" style="padding: 1.5rem;"><i class="fas fa-tags"></i><h3>Categories</h3><p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['categories']); ?></p></div>
            </div>


            <div class="content-section" style="margin-top: 2rem;">
                 <div class="content-grid admin-charts-grid">
                    <div class="form-card">
                        <h3>Daily Uploads (Last 7 Days)</h3>
                        <canvas id="uploadsChart"></canvas>
                    </div>
                     <div class="form-card">
                        <h3>Daily Views (Approximation)</h3>
                        <canvas id="viewsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="content-section" style="margin-top: 2rem;">
                <h2 class="section-title">Generate Reports</h2>
                <div class="form-card">
                    <h3>Download User and Content Activity Data</h3>
                    <p style="margin-bottom: 1rem; color: var(--muted-text-color);">Export a complete list of users or content with their associated statistics.</p>
                <div class="data-table-container">
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <a href="generate_report.php?type=users_pdf" target="_blank" class="btn"><i class="fas fa-file-pdf"></i> User List (PDF)</a>
                        <a href="generate_report.php?type=users_excel" class="btn"><i class="fas fa-file-excel"></i> User List (Excel)</a>
                        <a href="generate_report.php?type=content_pdf" target="_blank" class="btn"><i class="fas fa-file-pdf"></i> Content List (PDF)</a>
                        <a href="generate_report.php?type=content_excel" class="btn"><i class="fas fa-file-excel"></i> Content List (Excel)</a>
                    </div>
                </div>
                </div>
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
    <script src="../assets/js/chart.umd.js"></script>
    <script>
        // Pass PHP data to JavaScript
        const chartData = <?php echo json_encode($chart_data); ?>;

        const renderChart = (canvasId, label, data, color) => {
            const ctx = document.getElementById(canvasId).getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: label,
                        data: data,
                        backgroundColor: color + '33', // Semi-transparent
                        borderColor: color,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: { scales: { y: { beginAtZero: true } } }
            });
        };

        renderChart('uploadsChart', 'Uploads', chartData.uploads, '#6a5af9');
        renderChart('viewsChart', 'Views', chartData.views, '#28a745');
    </script>
</body>
</html>