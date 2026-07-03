<?php
// Include database connection
require_once 'includes/config.php';
include 'includes/header.php';

// Fetch feedbacks with user details using JOIN
$query = "SELECT f.*, u.Fname, u.Lname, u.Profile_Picture, b.BName 
          FROM Feedback_details_tbl f 
          LEFT JOIN User_details_tbl u ON f.User_ID = u.User_ID 
          LEFT JOIN Box_details_tbl b ON f.Box_id = b.Box_id 
          ORDER BY f.Feedback_datetime DESC";
$result = mysqli_query($conn, $query);
$feedbacks = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $feedbacks[] = $row;
    }
}
?>

<div class="container-xxl py-5 wow fadeInUp" data-wow-delay="0.1s">
    <div class="container">
        <div class="text-center">
            <h1 class="mb-5">What Our Customers Say</h1>
            <p class="text-muted mb-5">Read testimonials from our valued customers</p>
        </div>
        
        <div class="feedback-container">
            <div class="feedback-wrapper">
                <?php if (!empty($feedbacks)): ?>
                    <?php foreach($feedbacks as $feedback): ?>
                        <div class="feedback-card text-center">
                            <img class="bg-light rounded-circle p-2 mx-auto mb-3" 
                                 src="<?php echo !empty($feedback['Profile_Picture']) ? $feedback['Profile_Picture'] : 'assets/img/default-user.jpg'; ?>" 
                                 alt="User Image"
                                 style="width: 80px; height: 80px;">
                            <h5 class="mb-0">
                                <?php echo htmlspecialchars($feedback['Fname'] . ' ' . $feedback['Lname']); ?>
                            </h5>
                            <p class="text-muted">Box: <?php echo htmlspecialchars($feedback['BName']); ?></p>
                            <div class="rating mb-2">
                                <?php for($i = 0; $i < $feedback['Rating']; $i++): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="testimonial-text bg-light text-center p-4">
                                <p class="mb-0"><?php echo htmlspecialchars($feedback['Review']); ?></p>
                                <small class="text-muted mt-2 d-block">
                                    <?php echo date('d M Y', strtotime($feedback['Feedback_datetime'])); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center">No testimonials available at the moment.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
