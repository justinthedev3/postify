document.addEventListener('DOMContentLoaded', function() {
    const contentId = document.getElementById('like-btn')?.dataset.contentId;
    if (!contentId) return; 

    // --- 1. LIKE / DISLIKE SYSTEM ---
    const likeBtn = document.getElementById('like-btn');
    const dislikeBtn = document.getElementById('dislike-btn');

    const handleLikeAction = (type) => {
        const formData = new FormData();
        formData.append('content_id', contentId);
        formData.append('type', type);

        fetch('api/like_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('likes-count').textContent = data.likes;
                document.getElementById('dislikes-count').textContent = data.dislikes;
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => console.error('Error:', error));
    };

    if (likeBtn) likeBtn.addEventListener('click', () => handleLikeAction('like'));
    if (dislikeBtn) dislikeBtn.addEventListener('click', () => handleLikeAction('dislike'));

    // --- 2. REPORT SYSTEM ---

function openReportModal() {
    const reportBtn = document.getElementById('report-btn');
    const reportModalOverlay = document.getElementById('report-modal-overlay');
    // Safety check
    if (!reportBtn || !reportModalOverlay) {
        console.error("Report button or modal overlay not found!");
        return;
    }
    const contentId = reportBtn.dataset.contentId;
    const contentTitle = reportBtn.dataset.contentTitle;
    
    // Populate the modal with the correct data
    document.getElementById('report-content-title').textContent = contentTitle;
    document.getElementById('report-content-id').value = contentId;
    // Show the modal by changing its display style
    reportModalOverlay.style.display = 'flex';
}

function closeReportModal() {
    const reportModalOverlay = document.getElementById('report-modal-overlay');
    if (reportModalOverlay) {
        // Hide the modal
        reportModalOverlay.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const reportBtn = document.getElementById('report-btn');
    if (reportBtn) {
        reportBtn.addEventListener('click', openReportModal);
    }
    
    const reportForm = document.getElementById('report-form');
    if (reportForm) {
        reportForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('api/report_handler.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                closeReportModal(); // Close modal after submission
                if (data.success) {
                    const title = document.getElementById('report-btn').dataset.contentTitle;
                    showToast(`Thanks for the heads-up! We'll review your report of "${title}".`, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            });
        });
    }

    document.addEventListener('keydown', (e) => {
        const reportModalOverlay = document.getElementById('report-modal-overlay');
        if (e.key === 'Escape' && reportModalOverlay && reportModalOverlay.style.display === 'flex') {
            closeReportModal();
        }
    });
});

const descriptionContainer = document.getElementById('content-description-container');
    if (descriptionContainer) {
        const descriptionText = document.getElementById('description-text');
        const showMoreBtn = document.getElementById('show-more-btn');

        // Check if the content is taller than the max-height
        if (descriptionText.scrollHeight > descriptionText.clientHeight) {
            showMoreBtn.style.display = 'block'; // Show the button
            
            showMoreBtn.addEventListener('click', function() {
                descriptionText.classList.toggle('expanded');
                if (descriptionText.classList.contains('expanded')) {
                    this.textContent = 'Show less';
                } else {
                    this.textContent = 'Show more';
                }
            });
        }
    }
    // --- 3. COMMENT SYSTEM (ADVANCED) ---
    const commentForm = document.getElementById('comment-form');
    const commentList = document.getElementById('comment-list');
    const commentSort = document.getElementById('comment-sort');
    let currentSort = 'most_liked';

    // Renders a single comment and its replies
    function renderComment(comment) {
        const userLikedClass = comment.user_liked > 0 ? 'liked' : '';
        let repliesHTML = '<div class="replies-container" style="display: none;"></div>';
        if (comment.replies && comment.replies.length > 0) {
            repliesHTML = `
                <button class="view-replies-btn">${comment.replies.length} replies</button>
                <div class="replies-container" style="display: none;">
                    ${comment.replies.map(renderComment).join('')}
                </div>`;
        }
        
        return `
            <div class="comment" data-comment-id="${comment.comment_id}">
                <img src="uploads/avatars/${comment.profile_image}" alt="User">
                <div class="comment-body">
                    <p>
                        <span class="author">${comment.fName} ${comment.lName}</span>
                        <span class="date">${formatTimeAgo(comment.comment_date)}</span>
                    </p>
                    <p>${comment.comment_text}</p>
                    <div class="comment-actions">
                        <button class="like-comment-btn ${userLikedClass}"><i class="fas fa-thumbs-up"></i> <span class="like-count">${comment.like_count}</span></button>
                        <button class="reply-btn">Reply</button>
                    </div>
                    <form class="comment-form reply-form" style="display: none;">
                        <textarea name="comment_text" placeholder="Add a reply..."></textarea>
                        <button type="submit" class="btn btn-primary">Reply</button>
                    </form>
                    ${repliesHTML}
                </div>
            </div>`;
    }
    
    const fetchComments = () => {
        const formData = new FormData();
        formData.append('action', 'fetch');
        formData.append('content_id', contentId);
        formData.append('sort_by', currentSort);
        
        fetch('api/comment_handler.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('comment-count').textContent = data.comment_count;
                commentList.innerHTML = data.comments.map(renderComment).join('');
            }
        });
    };

    // Main comment form submission
    if (commentForm) {
        commentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'post');
            formData.append('content_id', contentId);

            fetch('api/comment_handler.php', { method: 'POST', body: formData })
            .then(res => res.json()).then(data => {
                if(data.success) {
                    this.reset();
                    fetchComments(); // Refresh list
                } else { showToast(data.message, 'error'); }
            });
        });
    }

    // Event delegation for all actions inside the comment list
    commentList.addEventListener('click', function(e) {
        const target = e.target;
        const commentEl = target.closest('.comment');
        if (!commentEl) return;
        const commentId = commentEl.dataset.commentId;

        // Handle Reply button click
        if (target.classList.contains('reply-btn')) {
            const replyForm = commentEl.querySelector('.reply-form');
            replyForm.style.display = replyForm.style.display === 'none' ? 'block' : 'none';
        }

        // Handle "View Replies" button
        if (target.classList.contains('view-replies-btn')) {
            const repliesContainer = commentEl.querySelector('.replies-container');
            repliesContainer.style.display = repliesContainer.style.display === 'none' ? 'block' : 'none';
        }

        // Handle Like button click
        if (target.closest('.like-comment-btn')) {
            const likeBtn = target.closest('.like-comment-btn');
            const formData = new FormData();
            formData.append('action', 'like_comment');
            formData.append('comment_id', commentId);
            
            fetch('api/comment_handler.php', { method: 'POST', body: formData })
            .then(res => res.json()).then(data => {
                if (data.success) {
                    likeBtn.querySelector('.like-count').textContent = data.likes;
                    likeBtn.classList.toggle('liked');
                } else { showToast(data.message, 'error'); }
            });
        }
    });

    // Handle Reply FORM submission
    commentList.addEventListener('submit', function(e) {
        if (e.target.classList.contains('reply-form')) {
            e.preventDefault();
            const replyForm = e.target;
            const parentCommentId = replyForm.closest('.comment').dataset.commentId;
            
            const formData = new FormData(replyForm);
            formData.append('action', 'post');
            formData.append('content_id', contentId);
            formData.append('parent_id', parentCommentId);

             fetch('api/comment_handler.php', { method: 'POST', body: formData })
            .then(res => res.json()).then(data => {
                if(data.success) {
                    fetchComments(); // Refresh entire list to show new reply
                } else { showToast(data.message, 'error'); }
            });
        }
    });

    // Handle sort dropdown change
    if (commentSort) {
        commentSort.addEventListener('change', function() {
            currentSort = this.value;
            fetchComments();
        });
    }

    // Initial fetch of comments
    fetchComments();
});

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