<?php include 'includes/header.php';
require_once 'includes/config.php';

// Get statistics from database
$users_query = "SELECT COUNT(*) as total_users FROM User_details_tbl WHERE Acc_Status = 1";
$users_result = mysqli_query($conn, $users_query);
$users_count = mysqli_fetch_assoc($users_result)['total_users'];

$venues_query = "SELECT COUNT(*) as total_venues FROM Venue_details_tbl";
$venues_result = mysqli_query($conn, $venues_query);
$venues_count = mysqli_fetch_assoc($venues_result)['total_venues'];

// Simple average rating query
$rating_query = "SELECT COALESCE(ROUND(AVG(Rating), 1), 0.0) as avg_rating FROM Feedback_details_tbl";
$rating_result = mysqli_query($conn, $rating_query);
$avg_rating = number_format(mysqli_fetch_assoc($rating_result)['avg_rating'], 1);
?>

<div class="about-container">
    <div class="about-hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1>Welcome to CricBox</h1>
            <p>Where Cricket Meets Innovation</p>
        </div>
    </div>

    <div class="stats-section">
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <span class="stat-number" data-suffix="+"><?php echo $users_count; ?></span>
            <span class="stat-label">Happy Players</span>
        </div>
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <span class="stat-number"><?php echo $venues_count; ?></span>
            <span class="stat-label">Premium Venues</span>
        </div>
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-star"></i>
            </div>
            <span class="stat-number"><?php echo $avg_rating; ?></span>
            <span class="stat-label">Rating</span>
        </div>
    </div>

    <div class="about-content">
        <div class="mission-section">
            <h2>Our Mission</h2>
            <p>To provide cricket enthusiasts with state-of-the-art facilities and an unmatched playing experience.</p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-cricket-bat-ball"></i>
                </div>
                <h3>Best Playing Experience</h3>
                <p>Enjoy clean, comfortable, and well-kept cricket boxes for a great game every time.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3>Flexible Hours</h3>
                <p>Open daily from 8 AM to 12 AM</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Safe Environment</h3>
                <p>Fully secured and monitored facilities</p>
            </div>
        </div>

        <div class="cta-section">
            <h2>Ready to Play?</h2>
            <p>Experience cricket like never before</p>
            <a href="venues.php" class="cta-button">Book Now</a>
        </div>
    </div>
</div>

<style>
    .about-container {
        margin-top: 80px;
        background-color: var(--light);
    }

    .about-hero {
        background-image: url('box13.jpg');
        background-position: center;
        background-size: cover;
        background-repeat: no-repeat;
        padding: 120px 20px 160px;
        text-align: center;
        color: white;
        position: relative;
        overflow: visible;
        height: 60vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .hero-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(44, 62, 80, 0.7);
        z-index: 1;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        width: 100%;
    }

    .hero-content h1 {
        font-size: 3rem;
        margin-bottom: 15px;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }

    .hero-content p {
        font-size: 1.2rem;
        opacity: 0.9;
        text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
    }

    .stats-section {
        display: flex;
        justify-content: center;
        gap: 40px;
        margin: -80px auto 40px;
        padding: 20px;
        max-width: 1000px;
        background: white;
        border-radius: 15px;
        box-shadow: var(--shadow);
        position: relative;
        z-index: 10;
    }

    .stat-item {
        text-align: center;
        padding: 20px;
        flex: 1;
        transition: transform 0.3s ease;
    }

    .stat-item:hover {
        transform: translateY(-5px);
    }

    .stat-icon {
        font-size: 2rem;
        color: var(--secondary);
        margin-bottom: 10px;
    }

    .stat-number {
        display: block;
        font-size: 2.5rem;
        font-weight: bold;
        color: var(--primary);
        margin: 10px 0;
    }

    .stat-label {
        color: var(--gray);
        font-size: 1.1rem;
    }

    .about-content {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    .mission-section {
        text-align: center;
        margin-bottom: 60px;
    }

    .mission-section h2 {
        color: var(--primary);
        font-size: 2.2rem;
        margin-bottom: 20px;
    }

    .mission-section p {
        color: var(--gray);
        font-size: 1.1rem;
        max-width: 800px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 30px;
        margin: 40px 0;
    }

    .feature-card {
        background: white;
        padding: 30px;
        border-radius: 15px;
        text-align: center;
        box-shadow: var(--shadow);
        transition: transform 0.3s ease;
    }

    .feature-card:hover {
        transform: translateY(-5px);
    }

    .feature-icon {
        font-size: 2rem;
        color: var(--secondary);
        margin-bottom: 20px;
    }

    .feature-card h3 {
        color: var(--primary);
        margin-bottom: 15px;
        font-size: 1.3rem;
    }

    .feature-card p {
        color: var(--gray);
    }

    .cta-section {
        text-align: center;
        background: var(--primary);
        color: white;
        padding: 60px 20px;
        border-radius: 15px;
        margin-top: 60px;
    }

    .cta-section h2 {
        font-size: 2rem;
        margin-bottom: 15px;
    }

    .cta-button {
        display: inline-block;
        padding: 15px 40px;
        background: var(--secondary);
        color: white;
        text-decoration: none;
        border-radius: 30px;
        font-weight: bold;
        margin-top: 20px;
        transition: all 0.3s ease;
    }

    .cta-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
    }

    @media (max-width: 768px) {
        .stats-section {
            flex-direction: column;
            gap: 20px;
            margin: -20px 20px 40px;
        }

        .features-grid {
            grid-template-columns: 1fr;
        }

        .about-hero {
            height: 50vh;
            background-size: cover;
        }
        
        .hero-content h1 {
            font-size: 2rem;
        }

        .stat-number {
            font-size: 2rem;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>
