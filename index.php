<?php
include 'includes/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If user is admin, redirect to admin dashboard
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
    header("Location: admin/dashboard.php");
    exit();
}

include 'includes/header.php';
?>

<section class="hero-section">
    <div class="hero-content">
        <h1>Welcome to Cricbox</h1>
        <p>Experience cricket like never before in our state-of-the-art facilities</p>
        <div class="cta-buttons">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="venues.php" class="btn btn-primary">Book Now</a>
            <?php else: ?>
                <a href="venues.php" class="btn btn-primary">Book Now</a>
            <?php endif; ?>
            <!-- <a href="register.php" class="btn btn-secondary">Register</a> -->
        </div>
    </div>
    <div class="scroll-indicator"></div>
</section>

<section class="featured-venues">
    <div class="section-title">
        <h2>Featured Venues</h2>
    </div>
    <div class="venue-grid">
        <?php
        // Define the image path
        define('VENUE_IMG_PATH', './assets/images/venues/');
        
        $sql = "SELECT * FROM Venue_details_tbl LIMIT 3";
        $result = mysqli_query($conn, $sql);
        
        while($row = mysqli_fetch_assoc($result)) {
            // Truncate the description to 100 characters and add ellipsis
            $truncated_description = strlen($row['Description']) > 100 ? 
                substr($row['Description'], 0, 100) . '...' : 
                $row['Description'];
            
            echo '<div class="venue-card">';
            echo '<img src="' . VENUE_IMG_PATH . $row['V_Picture'] . '" alt="' . $row['VName'] . '">';
            echo '<div class="venue-info">';
            echo '<h3>' . $row['VName'] . '</h3>';
            echo '<p>' . htmlspecialchars($truncated_description) . '</p>';
            echo '<a href="venue-details.php?id=' . $row['Venue_id'] . '" class="btn-view-venue">View Venue <i class="fas fa-arrow-right"></i></a>';
            echo '</div>';
            echo '</div>';
        }
        ?>
    </div>
</section>
<!-- Simplified Feedback Section -->
<section class="feedback-section">
    <div class="container">
        <div class="section-title text-center mb-5">
            <h2>What Our Customers Say</h2>
        </div>
        
        <div class="feedback-container">
            <button class="nav-btn prev-btn" onclick="moveSlide(-1)">
                <img src="assets/images/icons/left (1).png" alt="Previous">
            </button>
            
            <div class="feedback-wrapper">
                <?php
                define('PROFILE_IMG_PATH', './assets/images/users/');
                
                $query = "SELECT f.*, u.Fname, u.Lname, u.Profile_Picture, b.BName 
                          FROM Feedback_details_tbl f 
                          LEFT JOIN User_details_tbl u ON f.User_ID = u.User_ID 
                          LEFT JOIN Box_details_tbl b ON f.Box_id = b.Box_id 
                          WHERE f.Rating IS NOT NULL AND f.Review IS NOT NULL 
                          ORDER BY f.Feedback_datetime DESC 
                          LIMIT 6";
                $result = mysqli_query($conn, $query);
                $slideIndex = 0;
                
                if(mysqli_num_rows($result) > 0):
                    while($feedback = mysqli_fetch_assoc($result)): 
                        $slideIndex++;
                        // Set default profile picture path
                        $profile_pic = PROFILE_IMG_PATH . 'default-user.jpg';
                        
                        // Check if user has a custom profile picture
                        if (!empty($feedback['Profile_Picture'])) {
                            $custom_pic = PROFILE_IMG_PATH . $feedback['Profile_Picture'];
                            if (file_exists($custom_pic)) {
                                $profile_pic = $custom_pic;
                            }
                        }
                ?>
                    <div class="feedback-card slide">
                        <div class="user-info">
                            <img class="user-avatar" src="<?php echo htmlspecialchars($profile_pic); ?>" alt="User Profile">
                            <div class="user-details">
                                <h4><?php echo htmlspecialchars($feedback['Fname'] . ' ' . $feedback['Lname']); ?></h4>
                                <span class="venue"><?php echo htmlspecialchars($feedback['BName']); ?></span>
                            </div>
                        </div>
                        
                        <div class="rating">
                            <?php 
                            $ratingValue = intval($feedback['Rating']);
                            for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= $ratingValue ? 'filled' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        
                        <p class="feedback-text"><?php echo htmlspecialchars($feedback['Review']); ?></p>
                        
                        <div class="feedback-date">
                            <?php echo date('d M Y', strtotime($feedback['Feedback_datetime'])); ?>
                        </div>
                    </div>
                <?php 
                    endwhile;
                else: ?>
                    <div class="feedback-card slide">
                        <p class="no-feedback">No feedback available yet.</p>
                    </div>
                <?php endif; ?>
            </div>

            <button class="nav-btn next-btn" onclick="moveSlide(1)">
                <img src="assets/images/icons/right.png" alt="Next">
            </button>

            <?php if($slideIndex > 0): ?>
                <div class="dots-container">
                    <?php for($i = 1; $i <= $slideIndex; $i++): ?>
                        <span class="dot" onclick="currentSlide(<?php echo $i; ?>)"></span>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
let slideIndex = 1;
showSlides(slideIndex);

function moveSlide(n) {
    showSlides(slideIndex += n);
}

function currentSlide(n) {
    showSlides(slideIndex = n);
}

function showSlides(n) {
    let slides = document.getElementsByClassName("slide");
    let dots = document.getElementsByClassName("dot");
    
    if (slides.length === 0) return;
    
    if (n > slides.length) {slideIndex = 1}
    if (n < 1) {slideIndex = slides.length}
    
    // Hide all slides
    for (let i = 0; i < slides.length; i++) {
        slides[i].style.display = "none";
    }
    
    // Remove active class from all dots
    for (let i = 0; i < dots.length; i++) {
        dots[i].className = dots[i].className.replace(" active", "");
    }
    
    // Show current slide and activate corresponding dot
    slides[slideIndex-1].style.display = "block";
    if (dots.length > 0) {
        dots[slideIndex-1].className += " active";
    }
}

// Auto slide every 5 seconds
setInterval(() => {
    moveSlide(1);
}, 5000);

// Add this to your existing CSS or create new styles
document.head.insertAdjacentHTML('beforeend', `
<style>
.feedback-card {
    display: none;
}
.feedback-card.active {
    display: block;
}
.rating .fas.fa-star.filled {
    color: #ffd700;
}
.rating .fas.fa-star {
    color: #ddd;
}
.no-feedback {
    text-align: center;
    padding: 20px;
    color: #666;
}
</style>
`);
</script>

<?php include 'includes/footer.php'; ?>