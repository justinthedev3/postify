<?php
$title = htmlspecialchars($content['title']);
$creator_fname = htmlspecialchars($content['fName']);
$creator_lname = htmlspecialchars($content['lName']);
$content_type = htmlspecialchars($content['type']);
$views = number_format($content['views']); // Format views with commas

// Calculate time ago
$upload_date = new DateTime($content['upload_date']);
$now = new DateTime();
$interval = $now->diff($upload_date);
$time_ago = '';
if ($interval->y > 0) $time_ago = $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
elseif ($interval->m > 0) $time_ago = $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
elseif ($interval->d > 0) $time_ago = $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
elseif ($interval->h > 0) $time_ago = $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
elseif ($interval->i > 0) $time_ago = $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
else $time_ago = 'Just now';

?>

<a href="watch.php?id=<?php echo $content['content_id']; ?>" class="content-card">
    <div class="card-thumbnail">

        <img src="uploads/thumbnails/<?php echo htmlspecialchars($content['thumbnail']); ?>" alt="Thumbnail for <?php echo $title; ?>">
        <span class="content-type-badge"><?php echo strtoupper($content_type); ?></span>
    </div>
    <div class="card-body">
        <img src="uploads/avatars/<?php echo htmlspecialchars($content['profile_image']); ?>" alt="Creator" class="card-creator-avatar">
        <div class="card-info">
            <h3 class="card-title"><?php echo $title; ?></h3>
            <p class="card-creator-name"><?php echo $creator_fname . ' ' . $creator_lname; ?></p>
            <p class="card-stats"><?php echo $views; ?> views • <?php echo $time_ago; ?></p>
        </div>
    </div>
</a>