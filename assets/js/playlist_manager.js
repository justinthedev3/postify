document.addEventListener('DOMContentLoaded', function() {
    const modalOverlay = document.getElementById('add-to-playlist-modal-overlay');
    if (!modalOverlay) return; // Only run this script on the right page

    const modalContent = document.getElementById('add-to-playlist-modal');
    const closeModalBtn = document.getElementById('add-to-playlist-modal-close');
    const modalPlaylistList = document.getElementById('modal-playlist-list');
    const modalContentIdInput = document.getElementById('modal-content-id');

    const openModal = (contentId, contentType) => {
        modalContentIdInput.value = contentId;
        
        // Fetch the user's playlists that match the content type
        const formData = new FormData();
        formData.append('action', 'fetch_playlists');
        formData.append('content_type', contentType);

        fetch('../api/playlist_handler.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                modalPlaylistList.innerHTML = ''; // Clear old list
                if (data.success && data.playlists.length > 0) {
                    data.playlists.forEach(playlist => {
                        const playlistBtn = document.createElement('button');
                        playlistBtn.className = 'btn';
                        playlistBtn.style.width = '100%';
                        playlistBtn.style.marginBottom = '10px';
                        playlistBtn.textContent = playlist.title;
                        playlistBtn.dataset.playlistId = playlist.playlist_id;
                        modalPlaylistList.appendChild(playlistBtn);
                    });
                } else {
                    modalPlaylistList.innerHTML = `<p>No suitable ${contentType === 'Video' ? 'Playlists' : 'Collections'} found.</p><a href="create_playlist.php" class="btn btn-primary">Create one?</a>`;
                }
                modalOverlay.style.display = 'flex';
            });
    };

    const closeModal = () => {
        modalOverlay.style.display = 'none';
    };

    // Event listener for all "Add to..." buttons
    document.querySelectorAll('.add-to-playlist-btn').forEach(button => {
        button.addEventListener('click', function() {
            const contentId = this.dataset.contentId;
            const contentType = this.dataset.contentType;
            openModal(contentId, contentType);
        });
    });

    // Event listener for clicks inside the modal (on a playlist button)
    modalPlaylistList.addEventListener('click', function(e) {
        if (e.target.tagName === 'BUTTON' && e.target.dataset.playlistId) {
            const playlistId = e.target.dataset.playlistId;
            const contentId = modalContentIdInput.value;

            const formData = new FormData();
            formData.append('action', 'add_item');
            formData.append('content_id', contentId);
            formData.append('playlist_id', playlistId);
            
            fetch('../api/playlist_handler.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message, 'success');
                    } else {
                        showToast(data.message, 'error');
                    }
                    closeModal();
                });
        }
    });

    // Listeners to close the modal
    closeModalBtn.addEventListener('click', closeModal);
    modalOverlay.addEventListener('click', (e) => {
        if (e.target === modalOverlay) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modalOverlay.style.display === 'flex') closeModal();
    });
});