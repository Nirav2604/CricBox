<?php
include 'includes/config.php';
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/boxdetails.css">
<?php

$box_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch box details with venue info
$box_query = "SELECT b.*, v.VName, v.Address, bs.Height, bs.Width, bs.Length 
              FROM Box_details_tbl b 
              LEFT JOIN Venue_details_tbl v ON b.Venue_id = v.Venue_id 
              LEFT JOIN Box_Size_tbl bs ON b.Size_id = bs.Size_ID 
              WHERE b.Box_id = ?";
$stmt = mysqli_prepare($conn, $box_query);
mysqli_stmt_bind_param($stmt, "i", $box_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$box = mysqli_fetch_assoc($result);

if (!$box) {
    echo '<div class="error-message">Box not found</div>';
    exit();
}

// Initialize images array
$images = [];
if($box && !empty($box['B_Picture'])) {
    $images = array_map('trim', explode(',', $box['B_Picture']));
} else {
    $images[] = 'default-box.jpg';
}

// Remove any empty values
$images = array_filter($images);

// If no valid images found, use default
if(empty($images)) {
    $images[] = 'default-box.jpg';
}

// Fetch feedback for this box
$feedback_query = "SELECT f.*, u.Fname, u.Lname, u.Profile_Picture 
                  FROM Feedback_details_tbl f 
                  LEFT JOIN User_details_tbl u ON f.User_ID = u.User_ID 
                  WHERE f.Box_id = ? 
                  ORDER BY f.Feedback_datetime ASC";
$stmt = mysqli_prepare($conn, $feedback_query);
mysqli_stmt_bind_param($stmt, "i", $box_id);
mysqli_stmt_execute($stmt);
$feedbacks = mysqli_stmt_get_result($stmt);


?>

<div class="box-details-container">
    <div class="box-header">
        <div class="box-gallery">
            <div class="gallery-main">
                <?php if(count($images) > 1): ?>
                    <button class="gallery-nav prev"><i class="fas fa-chevron-left"></i></button>
                <?php endif; ?>
                <div class="main-image">
                    <img src="assets/images/boxes/<?php echo htmlspecialchars($images[0]); ?>" 
                         alt="<?php echo htmlspecialchars($box['BName']); ?>" id="mainImage">
                </div>
                <?php if(count($images) > 1): ?>
                    <button class="gallery-nav next"><i class="fas fa-chevron-right"></i></button>
                <?php endif; ?>
            </div>
            <?php if(count($images) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach($images as $index => $image): ?>
                        <div class="thumb <?php echo $index === 0 ? 'active' : ''; ?>" 
                             data-index="<?php echo $index; ?>">
                            <img src="assets/images/boxes/<?php echo htmlspecialchars($image); ?>" 
                                 alt="View <?php echo $index + 1; ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="box-info">
            <div class="box-header-top">
                <h1><?php echo htmlspecialchars($box['BName']); ?></h1>
            </div>
            <div class="venue-link">
                <i class="fas fa-location-dot"></i>
                <a href="venue-details.php?id=<?php echo $box['Venue_id']; ?>">
                    <?php echo htmlspecialchars($box['VName']); ?>
                </a>
                <span class="address"><?php echo htmlspecialchars($box['Address']); ?></span>
            </div>
            <div class="box-meta">
                <div class="meta-item dimensions">
                    <i class="fas fa-ruler-combined"></i>
                    <div class="meta-info">
                        <span class="label">Dimensions</span>
                        <span class="value"><?php echo $box['Length']; ?>' × <?php echo $box['Width']; ?>' × <?php echo $box['Height']; ?>'</span>
                    </div>
                </div>
                <div class="meta-item price">
                    <i class="fas fa-tag"></i>
                    <div class="meta-info">
                        <span class="label">Price per hour</span>
                        <span class="value">₹<?php echo number_format($box['Price']); ?></span>
                    </div>
                </div>
            </div>
            <div class="description">
                <h3>About this Box</h3>
                <p><?php echo nl2br(htmlspecialchars($box['Description'])); ?></p>
            </div>
            <div class="quick-booking-widget">
                <div class="widget-content">
                    <a href="booking.php?box_id=<?php echo $box_id; ?>&modal=true" class="book-now-btn">
                        <i class="fas fa-calendar-check"></i>
                        Book Now
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="reviews-section">
        <div class="reviews-header">
            <h2>Customer Reviews</h2>
            <div class="rating-summary">
                <div class="average-rating">
                    <span class="rating-number">4.5</span>
                    <div class="rating">
                        <?php
                        $average_rating = 4.5; // Calculate this from your feedback data
                        for($i = 1; $i <= 5; $i++): 
                            if($i <= $average_rating): ?>
                                <i class="fas fa-star filled"></i>
                            <?php elseif($i - $average_rating < 1): ?>
                                <i class="fas fa-star-half-alt filled"></i>
                            <?php else: ?>
                                <i class="fas fa-star"></i>
                            <?php endif;
                        endfor; ?>
                    </div>
                    <span class="total-reviews"><?php echo mysqli_num_rows($feedbacks); ?> reviews</span>
                </div>
            </div>
        </div>

        <div class="reviews-container">
            <?php 
            $reviews_per_page = 3;
            $total_reviews = mysqli_num_rows($feedbacks);
            $review_count = 0;
            
            if ($total_reviews > 0): 
                while($feedback = mysqli_fetch_assoc($feedbacks)):
                    $review_count++;
                    $hidden_class = $review_count > $reviews_per_page ? 'hidden' : '';
            ?>
                <div class="review-card <?php echo $hidden_class; ?>" data-review-id="<?php echo $review_count; ?>">
                    <div class="review-header">
                        <?php 
                        $profile_pic = 'assets/images/users/default-user.jpg';  // Default image
                        if (!empty($feedback['Profile_Picture'])) {
                            // Check if the profile picture path is a full URL
                            if (filter_var($feedback['Profile_Picture'], FILTER_VALIDATE_URL)) {
                                $profile_pic = $feedback['Profile_Picture'];
                            } else {
                                // If it's a relative path, prepend the users directory path
                                $profile_pic = 'assets/images/users/' . $feedback['Profile_Picture'];
                            }
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($profile_pic); ?>" 
                             alt="<?php echo htmlspecialchars($feedback['Fname'] . ' ' . $feedback['Lname']); ?>'s profile" 
                             class="user-profile-pic">
                        <div class="review-info">
                            <h4><?php echo htmlspecialchars($feedback['Fname'] . ' ' . $feedback['Lname']); ?></h4>
                            <div class="rating">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $feedback['Rating'] ? 'filled' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="review-date">
                                <?php echo date('M d, Y', strtotime($feedback['Feedback_datetime'])); ?>
                            </span>
                        </div>
                    </div>
                    <p class="review-text"><?php echo htmlspecialchars($feedback['Review']); ?></p>
                </div>
            <?php 
                endwhile;
                if ($total_reviews > $reviews_per_page): ?>
                    <div class="view-more-container">
                        <button id="viewMoreReviews" class="btn-view-more">
                            View More Reviews (<?php echo $total_reviews - $reviews_per_page; ?> remaining)
                        </button>
                    </div>
                <?php endif;
            else: ?>
                <p class="no-reviews">No reviews yet for this box.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const viewMoreBtn = document.getElementById('viewMoreReviews');
    const reviewCards = document.querySelectorAll('.review-card.hidden');
    const reviewsPerLoad = 3;
    let currentlyShown = <?php echo $reviews_per_page; ?>;

    if (viewMoreBtn) {
        viewMoreBtn.addEventListener('click', function() {
            let shown = 0;
            reviewCards.forEach(card => {
                if (shown < reviewsPerLoad && card.classList.contains('hidden')) {
                    card.classList.remove('hidden');
                    shown++;
                    currentlyShown++;
                }
            });

            const remaining = reviewCards.length - (currentlyShown - <?php echo $reviews_per_page; ?>);
            
            if (remaining <= 0) {
                viewMoreBtn.style.display = 'none';
            } else {
                viewMoreBtn.textContent = `View More Reviews (${remaining} remaining)`;
            }

            const lastShownReview = document.querySelector(`.review-card[data-review-id="${currentlyShown}"]`);
            if (lastShownReview) {
                lastShownReview.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>