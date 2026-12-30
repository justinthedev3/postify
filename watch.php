<?php
require_once 'config.php';

$content_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($content_id <= 0) {
    header("location: index.php");
    exit;
}

$conn->query("UPDATE content SET views = views + 1 WHERE content_id = $content_id");


$sql = "SELECT c.*, u.fName, u.lName, u.profile_image, cat.name as category_name
        FROM content c
        JOIN users u ON c.user_id = u.user_id
        JOIN categories cat ON c.category_id = cat.category_id
        WHERE c.content_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $content_id);
$stmt->execute();
$result = $stmt->get_result();
$content = $result->fetch_assoc();
$stmt->close();

if (!$content) {
    header("location: index.php");
    exit;
}


$is_following = false;
$follower_count = 0;
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    $check_follow_stmt = $conn->prepare("SELECT 1 FROM followers WHERE user_id = ? AND creator_id = ?");
    $check_follow_stmt->bind_param("ii", $_SESSION['user_id'], $content['user_id']);
    $check_follow_stmt->execute();
    if ($check_follow_stmt->get_result()->num_rows > 0) {
        $is_following = true;
    }
    $check_follow_stmt->close();
}
$count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM followers WHERE creator_id = ?");
$count_stmt->bind_param("i", $content['user_id']);
$count_stmt->execute();
$follower_count = $count_stmt->get_result()->fetch_assoc()['count'];
$count_stmt->close();

$sql_related = "SELECT c.*, u.fName, u.lName, u.profile_image
                FROM content c
                JOIN users u ON c.user_id = u.user_id
                WHERE c.category_id = ? AND c.content_id != ?
                ORDER BY RAND() -- Order randomly for variety
                LIMIT 5"; // Show up to 5 related items

$stmt_related = $conn->prepare($sql_related);
$stmt_related->bind_param("ii", $content['category_id'], $content_id);
$stmt_related->execute();
$result_related = $stmt_related->get_result();
if ($result_related) {
    $related_content = $result_related->fetch_all(MYSQLI_ASSOC);
}
$stmt_related->close();

$title = htmlspecialchars($content['title']);
$description = nl2br(htmlspecialchars($content['description'])); // nl2br converts newlines to <br> tags
$creator_name = htmlspecialchars($content['fName'] . ' ' . $content['lName']);
$upload_date = date('M d, Y', strtotime($content['upload_date']));
$views = number_format($content['views']);
$creator_avatar = 'uploads/avatars/' . htmlspecialchars($content['profile_image']);
$likes_count = $conn->query("SELECT COUNT(*) as count FROM likes WHERE content_id = $content_id AND like_type = 'like'")->fetch_assoc()['count'];
$dislikes_count = $conn->query("SELECT COUNT(*) as count FROM likes WHERE content_id = $content_id AND like_type = 'dislike'")->fetch_assoc()['count'];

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
    <title><?php echo $title; ?> - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />

<style>
    :root {
        --plyr-color-main: #6a5af9;
    }
      /* Modal Styles */
      .modal-overlay {
        display: none; /* Hidden by default */
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background-color: rgba(0, 0, 0, 0.6);
        z-index: 2000;
        justify-content: center;
        align-items: center;
    }
    .modal-content {
        background-color: var(--surface-color);
        padding: 2rem;
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        position: relative;
    }
    .modal-close {
        position: absolute;
        top: 10px; right: 15px;
        background: none; border: none;
        font-size: 2rem; color: var(--muted-text-color);
        cursor: pointer;
    }
</style>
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

        <!-- Main Content -->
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
        <div class="watch-layout">
            <div class="watch-main">
                
                <?php if ($content['type'] === 'Video'): ?>
                    <div class="video-player-container">
                    <video id="player" playsinline controls muted style="width:100%; height:100%;">
                        <source src="uploads/media/<?php echo htmlspecialchars($content['file_path']); ?>" type="video/mp4">
                    </video>
                    </div>                <?php elseif ($content['type'] === 'Image'): ?>
                    <div class="post-content-container" style="padding: 0; background: none;">
                         <img src="uploads/media/<?php echo htmlspecialchars($content['file_path']); ?>" alt="<?php echo $title; ?>" style="width: 100%; border-radius: 12px;">
                    </div>
                <?php else:  ?>
                    <div class="post-content-container">
                        <?php echo $description; ?>
                    </div>
                <?php endif; ?>

                <div class="content-details">
                    <h1 class="title"><?php echo $title; ?></h1>
                    <div class="content-meta">
                        <div class="creator-info">
                        <a href="creator_page.php?id=<?php echo $content['user_id']; ?>">
                            <img src="<?php echo $creator_avatar; ?>" alt="Creator Avatar">
                        </a>
                            <div>
                            <p class="name">
                                <a href="creator_page.php?id=<?php echo $content['user_id']; ?>">
                                    <?php echo $creator_name; ?>
                                </a>
                            </p>
                                <p class="stats"><?php echo $views; ?> views • <?php echo $upload_date; ?></p>
                                <p class="stats" id="follower-count"><?php echo number_format($follower_count); ?> followers</p>
                            </div>
                        </div>
                        <div class="action-buttons">
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $content['user_id']): ?>
                                    <button class="btn <?php echo $is_following ? 'btn-secondary' : 'btn-primary'; ?> follow-btn-js" 
                                            data-creator-id="<?php echo $content['user_id']; ?>"
                                            data-action="<?php echo $is_following ? 'unfollow' : 'follow'; ?>">
                                        <?php echo $is_following ? 'Unfollow' : 'Follow'; ?>
                                    </button>
                                <?php endif; ?>
                        <button class="action-btn" id="like-btn" data-type="like" data-content-id="<?php echo $content_id; ?>">
                            <i class="fas fa-thumbs-up"></i> <span id="likes-count"><?php echo $likes_count; ?></span>
                        </button>
                        <button class="action-btn" id="dislike-btn" data-type="dislike" data-content-id="<?php echo $content_id; ?>">
                            <i class="fas fa-thumbs-down"></i> <span id="dislikes-count"><?php echo $dislikes_count; ?></span>
                        </button>
                        <button class="action-btn" id="report-btn" data-content-id="<?php echo $content_id; ?>" data-content-title="<?php echo $title; ?>">
                            <i class="fas fa-flag"></i> <span>Report</span>
                        </button>
                    </div>
                    </div>
                </div>

                <?php if ($content['type'] !== 'Post'): ?>
                        <div class="content-description" id="content-description-container">
                             <h3>Description</h3>
                          <div class="description-text" id="description-text">
                             <p><?php echo $description; ?></p>
                          </div>
                          <button class="show-more-btn" id="show-more-btn">Show More</button>
                        </div>
                <?php endif; ?>

                <div class="comment-section">
                  <div style="display: flex; align-items: center; justify-content: space-between;">
                      <h3 class="section-title"><span id="comment-count">0</span> Comments</h3>
                      <select id="comment-sort" class="form-control" style="width: auto;">
                          <option value="most_liked">Top comments</option>
                          <option value="newest">Newest first</option>
                          <option value="oldest">Oldest first</option>
                      </select>
                  </div>
                  <form class="comment-form" id="comment-form">
                      <textarea name="comment_text" placeholder="Add a comment..."></textarea>
                      <button type="submit" class="btn btn-primary">Comment</button>
                  </form>
                  <div class="comment-list" id="comment-list">
                      <!-- Comments will be loaded here by JavaScript -->
                  </div>
                </div>
            </div>

            <aside class="watch-sidebar">
                <h3 class="section-title">Related Content</h3>
                <?php if (!empty($related_content)): ?>
                    <?php foreach ($related_content as $content): ?>
                        <?php include 'includes/content_card.php'; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No related content found.</p>
                <?php endif; ?>
            </aside>
        </div>
        </main>
      
    </div>
    <script src="assets/js/live_search.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/interactions.js"></script>
    <script src="assets/js/follow.js"></script>
    <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
    <script>
        const playerElement = document.getElementById('player');
        if (playerElement) {
            const player = new Plyr(playerElement);
        }
    </script>
    <script>
        const videoPlayer = document.getElementById('player');
            document.addEventListener('DOMContentLoaded', function() {
            toggleLoader(true);
            });

            window.addEventListener('load', function() {
                setTimeout(function() {
                toggleLoader(false);
                if (videoPlayer) {
                    videoPlayer.play().catch(error => {
                    console.log("Autoplay was prevented by the browser. User interaction may be required.");
                });
            }
            }, 2000);
        });
    </script>
    <script>
        (function() {
            function openReportModal() {
                const reportModalOverlay = document.getElementById('report-modal-overlay');
                const reportBtn = document.getElementById('report-btn');
                
                if (reportModalOverlay && reportBtn) {
                    const contentId = reportBtn.dataset.contentId;
                    const contentTitle = reportBtn.dataset.contentTitle;
                    document.getElementById('report-content-title').textContent = contentTitle;
                    document.getElementById('report-content-id').value = contentId;
                    reportModalOverlay.style.display = 'flex';
                } else {
                    alert("Error: Modal components could not be found.");
                }
            }

            function closeReportModal() {
                const reportModalOverlay = document.getElementById('report-modal-overlay');
                if (reportModalOverlay) {
                    reportModalOverlay.style.display = 'none';
                }
            }
            
            document.addEventListener('DOMContentLoaded', function() {
                const reportBtn = document.getElementById('report-btn');
                const closeModalBtn = document.getElementById('modal-close-btn');
                const reportModalOverlay = document.getElementById('report-modal-overlay');
                const reportForm = document.getElementById('report-form');
                if (reportBtn) {
                    reportBtn.addEventListener('click', openReportModal);
                } else {
                    console.error("Report Button not found on DOM load.");
                }

                if (closeModalBtn) {
                    closeModalBtn.addEventListener('click', closeReportModal);
                }

                if (reportModalOverlay) {
                    reportModalOverlay.addEventListener('click', function(event) {
                        if (event.target === reportModalOverlay) {
                            closeReportModal();
                        }
                    });
                }
                
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape' && reportModalOverlay.style.display === 'flex') {
                        closeReportModal();
                    }
                });
                if (reportForm) {
                    reportForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        const formData = new FormData(this);
                        
                        fetch('api/report_handler.php', { method: 'POST', body: formData })
                        .then(response => response.json())
                        .then(data => {
                            closeReportModal();
                            if (data.success) {
                                showToast(`Thanks for the heads-up! We'll review your report.`, 'success');
                            } else {
                                showToast(data.message, 'error');
                            }
                        });
                    });
                }
            });
        })(); 
    </script>
<!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/696c6c080f26dd197d661121/1jf7oc16e';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->
    <div class="modal-overlay" id="report-modal-overlay">
    <div class="modal-content" id="report-modal" onclick="event.stopPropagation()">
        <button class="modal-close" id="modal-close-btn" onclick="closeReportModal()">&times;</button>
        <h3>Report Content</h3>
        <p>Please provide a reason for reporting "<strong><span id="report-content-title"></span></strong>".</p>
        <form id="report-form">
            <input type="hidden" id="report-content-id" name="content_id">
            <div class="form-group">
                <textarea id="report-reason" name="reason" class="form-control" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Submit Report</button>
        </form>
    </div>
</div>
<a href="#" class="back-to-top-btn" id="back-to-top-btn">
        <i class="fas fa-arrow-up"></i>
    </a>
</body>
</html>