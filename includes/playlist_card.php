<?php
// This component expects a $playlist variable with playlist details
?>
<a href="playlist.php?id=<?php echo $playlist['playlist_id']; ?>" class="playlist-card">
    <div class="playlist-thumbnail">
        <img src="uploads/thumbnails/<?php echo htmlspecialchars($playlist['first_item_thumbnail'] ?? 'default-thumbnail.jpg'); ?>" alt="Playlist thumbnail">
        <div class="playlist-overlay">
            <i class="fas fa-list-ol"></i>
            <span><?php echo $playlist['item_count']; ?> <?php echo ($playlist['type'] == 'Playlist') ? 'videos' : 'items'; ?></span>
        </div>
    </div>
    <div class="card-body" style="align-items: center;">
        <div>
            <h3 class="card-title"><?php echo htmlspecialchars($playlist['title']); ?></h3>
            <p class="card-creator-name"><?php echo htmlspecialchars($playlist['type']); ?> by <?php echo htmlspecialchars($playlist['fName'] . ' ' . $playlist['lName']); ?></p>
        </div>
    </div>
</a>