document.addEventListener('DOMContentLoaded', function() {
    const bellBtn = document.getElementById('notification-bell-btn');
    if (!bellBtn) return;

    const countEl = document.getElementById('notification-count');
    const dropdown = document.getElementById('notification-dropdown-menu');
    const listEl = document.getElementById('notification-list');
    const notifDropdownContainer = document.querySelector('.notification-dropdown');

    // Detect if we're in a subdirectory
    const apiPath = window.location.pathname.includes('/creator/') ? '../api/' : 'api/';

   const fetchNotifications = () => {
        fetch('api/notification_handler.php?action=fetch')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update unread count bubble
                    if (data.unread_count > 0) {
                        countEl.textContent = data.unread_count;
                        countEl.classList.add('visible');
                    } else {
                        countEl.classList.remove('visible');
                    }

                    // Populate the dropdown list
                    listEl.innerHTML = ''; // Clear old notifications
                    if (data.notifications.length > 0) {
                        data.notifications.forEach(notif => {
                            let message = '';
                            let link = '#'; // Default link if something goes wrong

                            // --- LOGIC FOR CONSTRUCTING MESSAGE AND LINK ---
                            switch (notif.type) {
                                case 'like':
                                    message = `<strong>${notif.fName}</strong> liked your content: <em>${notif.content_title || 'a post'}</em>`;
                                    // Link directly to the content that was liked
                                    link = `watch.php?id=${notif.content_id}`;
                                    break;
                                
                                case 'comment':
                                    message = `<strong>${notif.fName}</strong> commented on your content: <em>${notif.content_title || 'a post'}</em>`;
                                    // Link directly to the content that was commented on
                                    link = `watch.php?id=${notif.content_id}`;
                                    break;
                                
                                case 'new_upload':
                                    message = `<strong>${notif.fName}</strong> uploaded new content: <em>${notif.content_title || 'a new post'}</em>`;
                                    // Link to the newly uploaded content
                                    link = `watch.php?id=${notif.content_id}`;
                                    break;

                                case 'follow':
                                    message = `<strong>${notif.fName}</strong> started following you.`;
                                    // Link to the PROFILE of the user who followed you
                                    link = `creator_page.php?id=${notif.sender_id}`;
                                    break;
                                
                                case 'message':
                                    message = `You have a new message from <strong>${notif.fName}</strong>.`;
                                    // Link to the messages page, pre-opening the chat with the sender
                                    link = `messages.php?user=${notif.sender_id}`;
                                    break;
                            }

                            const item = document.createElement('a');
                            // We use the notification_redirect.php handler for content-related notifications
                            // This marks them as read before sending the user to the final destination.
                            if (['like', 'comment', 'new_upload', 'message'].includes(notif.type)) {
                                item.href = `notification_redirect.php?notif_id=${notif.notification_id}&redirect_url=${encodeURIComponent(link)}`;
                            } else {
                                // For 'follow' notifications, the link is different and we can handle it directly or via the redirector
                                item.href = `notification_redirect.php?notif_id=${notif.notification_id}&redirect_url=${encodeURIComponent(link)}`;
                            }

                            item.className = 'notification-item';
                            if (notif.is_read == 0) item.classList.add('unread');
                            
                            item.innerHTML = `
                                <img src="uploads/avatars/${notif.profile_image}" alt="">
                                <div class="message">
                                    <p>${message}</p>
                                    <div class="time">${formatTimeAgo(notif.created_at)}</div>
                                </div>`;
                            listEl.appendChild(item);
                        });
                    } else {
                        listEl.innerHTML = '<div class="notification-item">No notifications yet.</div>';
                    }
                }
            });
    };
    if (bellBtn) {
        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = notifDropdownContainer.classList.contains('open');

            document.querySelectorAll('.dropdown-container').forEach(container => {
                if (container !== notifDropdownContainer) {
                    container.classList.remove('open');
                }
            });

            notifDropdownContainer.classList.toggle('open');
            
            if (notifDropdownContainer.classList.contains('open') && countEl.classList.contains('visible')) {
                setTimeout(() => {
                    fetch(`${apiPath}notification_handler.php?action=mark_read`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                countEl.classList.remove('visible');
                                document.querySelectorAll('#notification-list .notification-item.unread').forEach(item => {
                                    item.classList.remove('unread');
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error marking notifications as read:', error);
                        });
                }, 3000);
            }
        });
    }

    window.addEventListener('click', (e) => {
        document.querySelectorAll('.dropdown-container').forEach(container => {
            if (!container.contains(e.target)) {
                container.classList.remove('open');
            }
        });
    });

    fetchNotifications();
    setInterval(fetchNotifications, 60000);

    function formatTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);
        let interval = seconds / 31536000;
        if (interval > 1) return Math.floor(interval) + " years ago";
        interval = seconds / 2592000;
        if (interval > 1) return Math.floor(interval) + " months ago";
        interval = seconds / 86400;
        if (interval > 1) return Math.floor(interval) + " days ago";
        interval = seconds / 3600;
        if (interval > 1) return Math.floor(interval) + " hours ago";
        interval = seconds / 60;
        if (interval > 1) return Math.floor(interval) + " minutes ago";
        return "Just now";
    }
});