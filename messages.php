<?php
require_once 'config.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
$start_conversation_with_id = isset($_GET['user']) ? intval($_GET['user']) : 0;
$start_conversation_with_name = '';

if ($start_conversation_with_id > 0) {
    $stmt = $conn->prepare("SELECT fName, lName FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $start_conversation_with_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        $start_conversation_with_name = htmlspecialchars($user_data['fName'] . ' ' . $user_data['lName']);
    } else {
        $start_conversation_with_id = 0;
    }
}

$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $count_stmt = $conn->prepare("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = ? AND is_read = 0");
    $count_stmt->bind_param("i", $user_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $count_stmt->close();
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
    <title>My Messages - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .messaging-layout { display: grid; grid-template-columns: 350px 1fr; height: calc(100vh - 70px); }
        .conversations-list { border-right: 1px solid var(--border-color); overflow-y: auto; background-color: var(--surface-color); }
        .conversation-item { display: flex; padding: 1rem; gap: 1rem; cursor: pointer; border-bottom: 1px solid var(--border-color); }
        .conversation-item:hover { background-color: var(--bg-color); }
        .conversation-item.active { background-color: var(--primary-color); color: white; }
        .conversation-item.active .last-message, .conversation-item.active strong { color: white; }
        .conversation-item img { width: 50px; height: 50px; border-radius: 50%; }
        .conversation-item.unread strong::after {
            content: '';
            display: inline-block;
            width: 8px;
            height: 8px;
            background-color: #28a745;
            border-radius: 50%;
            margin-left: 8px;
        }
        .last-message { font-size: 0.9rem; color: var(--muted-text-color); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-window { display: flex; flex-direction: column; background-color: var(--bg-color); }
        .chat-header { padding: 1rem; border-bottom: 1px solid var(--border-color); font-weight: bold; background-color: var(--surface-color); }
        .chat-messages { flex-grow: 1; padding: 1rem; overflow-y: auto; display: flex; flex-direction: column; }
        .message-bubble { max-width: 70%; padding: 10px 15px; border-radius: 20px; margin-top: 10px; line-height: 1.4; }
        .message-bubble.sent { background-color: var(--primary-color); color: white; align-self: flex-end; }
        .message-bubble.received { background-color: var(--surface-color); border: 1px solid var(--border-color); align-self: flex-start; }
        .chat-form { display: flex; padding: 1rem; border-top: 1px solid var(--border-color); background-color: var(--surface-color); }
        .chat-form input { flex-grow: 1; padding: 0.8rem 1.2rem; border-radius: 20px; border: 1px solid var(--border-color); background-color: var(--bg-color); color: var(--text-color); }
        .chat-form button { margin-left: 1rem; }
        .no-chat-selected { display: flex; justify-content: center; align-items: center; height: 100%; color: var(--muted-text-color); flex-direction: column; }
        .no-chat-selected i { font-size: 4rem; margin-bottom: 1rem; }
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
                    <button class="theme-toggle mobile-search-btn" id="mobile-search-btn" onclick="document.querySelector('.header .search-bar').classList.toggle('active')">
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
                                <a href="/postify/logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <button class="theme-toggle" id="theme-toggle" style="margin-right: 1rem;"><i class="fas fa-moon"></i></button>
                        <a href="login.php" class="btn">Login</a>
                        <a href="register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </header>
    <main class="content-container" style="padding: 0;">
        <div class="messaging-layout">
            <div class="conversations-list" id="conversations-list">
            </div>
            <div class="chat-window" id="chat-window">
                <div class="chat-header" id="chat-header" style="display: none;"></div>
                <div class="chat-messages" id="chat-messages-container">
                    <!-- Placeholder when no chat is selected -->
                    <div class="no-chat-selected" id="no-chat-placeholder">
                        <i class="fas fa-comments"></i>
                        <h3>Select a conversation</h3>
                        <p>Or start a new one from a creator's profile.</p>
                    </div>
                </div>
                <form class="chat-form" id="chat-form" style="display: none;">
                    <input type="hidden" id="chat-recipient-id">
                    <input type="text" id="chat-message-input" placeholder="Type a message..." autocomplete="off">
                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>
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
     <script>
    document.addEventListener('DOMContentLoaded', function() {
        const conversationsList = document.getElementById('conversations-list');
        const chatWindow = document.getElementById('chat-window');
        const chatHeader = document.getElementById('chat-header');
        const messagesContainer = document.getElementById('chat-messages-container');
        const chatForm = document.getElementById('chat-form');
        const recipientIdInput = document.getElementById('chat-recipient-id');
        const messageInput = document.getElementById('chat-message-input');
        const noChatPlaceholder = document.getElementById('no-chat-placeholder');
        const currentUserId = <?php echo $_SESSION['user_id']; ?>;

        let activeConversationUserId = null;

        function fetchConversations(callback) {
            const formData = new FormData();
            formData.append('action', 'fetch_conversations');
            fetch('api/messaging_handler.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        conversationsList.innerHTML = '';
                        data.conversations.forEach(convo => {
                            const isUnread = convo.is_read == 0 && convo.sender_id != currentUserId;
                            const item = document.createElement('div');
                            item.className = 'conversation-item';
                            if (isUnread) item.classList.add('unread');
                            item.dataset.userId = convo.user_id;
                            item.dataset.userName = `${convo.fName} ${convo.lName}`;
                            item.innerHTML = `
                                <img src="uploads/avatars/${convo.profile_image}" alt="">
                                <div style="overflow: hidden;">
                                    <strong>${convo.fName} ${convo.lName}</strong>
                                    <p class="last-message">${convo.message_text}</p>
                                </div>`;
                            conversationsList.appendChild(item);
                        });
                        if (callback) callback();
                    }
                });
        }

        function fetchChatHistory(otherUserId, otherUserName) {
            if (!otherUserId) return;
            activeConversationUserId = otherUserId;

            noChatPlaceholder.style.display = 'none';
            chatHeader.textContent = otherUserName;
            chatHeader.style.display = 'block';
            recipientIdInput.value = otherUserId;
            chatForm.style.display = 'flex';
            
            document.querySelectorAll('.conversation-item').forEach(el => {
                el.classList.toggle('active', el.dataset.userId == otherUserId);
            });
            
            const formData = new FormData();
            formData.append('action', 'fetch_chat_history');
            formData.append('other_user_id', otherUserId);
            fetch('api/messaging_handler.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    messagesContainer.innerHTML = '';
                    if (data.success) {
                        data.messages.forEach(msg => {
                            const bubble = document.createElement('div');
                            bubble.className = 'message-bubble';
                            bubble.classList.add(msg.sender_id == currentUserId ? 'sent' : 'received');
                            bubble.textContent = msg.message_text;
                            messagesContainer.appendChild(bubble);
                        });
                        messagesContainer.scrollTop = messagesContainer.scrollHeight;
                    }
                });
        }

        conversationsList.addEventListener('click', function(e) {
            const conversationItem = e.target.closest('.conversation-item');
            if (conversationItem) {
                fetchChatHistory(conversationItem.dataset.userId, conversationItem.dataset.userName);
            }
        });
        
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const recipientId = recipientIdInput.value;
            const messageText = messageInput.value.trim();
            if (!messageText) return;

            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('recipient_id', recipientId);
            formData.append('message_text', messageText);
            
            fetch('api/messaging_handler.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        messageInput.value = '';
                        const bubble = document.createElement('div');
                        bubble.className = 'message-bubble sent';
                        bubble.textContent = messageText;
                        messagesContainer.appendChild(bubble);
                        messagesContainer.scrollTop = messagesContainer.scrollHeight;
                        fetchConversations();
                    }
                });
        });
        
        const initialUserIdToChat = <?php echo $start_conversation_with_id; ?>;
        const initialUserName = '<?php echo $start_conversation_with_name; ?>';

        fetchConversations(() => {
            if (initialUserIdToChat > 0) {
                fetchChatHistory(initialUserIdToChat, initialUserName);
            } else if (conversationsList.querySelector('.conversation-item')) {
            } else {
                noChatPlaceholder.innerHTML = '<i class="fas fa-paper-plane"></i><h3>No conversations yet</h3><p>Start a new one from a creator\'s profile page.</p>';
            }
        });

        setInterval(() => {
            fetchConversations();
            if (activeConversationUserId) {
                fetchChatHistory(activeConversationUserId, chatHeader.textContent);
            }
        }, 15000);
    });
    </script>
</body>
</html>