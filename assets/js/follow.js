document.addEventListener('DOMContentLoaded', function () {
    const followButtons = document.querySelectorAll('.follow-btn-js');

    console.log('Follow script loaded. Buttons found:', followButtons.length);

    followButtons.forEach(button => {
        button.addEventListener('click', function () {
            console.log('Follow button clicked!');

            const creatorId = this.dataset.creatorId;
            const action = this.dataset.action;
            const followerCountEl = document.getElementById('follower-count');

            console.log('Action details:', { creatorId, action });

            // Disable button during request
            this.disabled = true;
            const originalText = this.textContent;
            this.textContent = 'Loading...';

            const formData = new FormData();
            formData.append('creator_id', creatorId);
            formData.append('action', action);

            fetch('api/follow_handler.php', {
                method: 'POST',
                body: formData
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok. Status: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Response data:', data);

                    if (data.success) {
                        // Update follower count if element exists
                        if (followerCountEl) {
                            followerCountEl.textContent = `${data.follower_count.toLocaleString()} followers`;
                        }

                        // Toggle button state
                        if (action === 'follow') {
                            this.textContent = 'Unfollow';
                            this.dataset.action = 'unfollow';
                            this.classList.remove('btn-primary');
                            this.classList.add('btn-secondary');
                            showToast('Successfully followed!', 'success');
                        } else {
                            this.textContent = 'Follow';
                            this.dataset.action = 'follow';
                            this.classList.remove('btn-secondary');
                            this.classList.add('btn-primary');
                            showToast('Unfollowed successfully!', 'success');
                        }
                    } else {
                        console.error('Server error:', data.message);
                        showToast('Error: ' + data.message, 'error');
                        this.textContent = originalText;
                    }
                })
                .catch(error => {
                    console.error('Follow error:', error);
                    showToast('A network error occurred. Please try again.', 'error');
                    this.textContent = originalText;
                })
                .finally(() => {
                    // Re-enable button
                    this.disabled = false;
                });
        });
    });
});