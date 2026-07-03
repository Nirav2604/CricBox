<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'includes/config.php';
include 'includes/header.php';

// Get venue ID with validation
$venue_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch venue details
$venue_query = "SELECT * FROM Venue_details_tbl WHERE Venue_id = ?";
$stmt = mysqli_prepare($conn, $venue_query);
mysqli_stmt_bind_param($stmt, "i", $venue_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$venue = mysqli_fetch_assoc($result);

// Check if venue exists
if (!$venue) {
    echo '<div class="error-message">Venue not found</div>';
    include 'includes/footer.php';
    exit();
}

// Get current date and time
$currentDate = date('Y-m-d');
$currentTime = date('H:00:00');

// Fetch boxes for this venue
$boxes_query = "SELECT b.*, bs.Height, bs.Width, bs.Length 
                FROM Box_details_tbl b 
                LEFT JOIN Box_Size_tbl bs ON b.Size_id = bs.Size_ID 
                WHERE b.Venue_id = ?";
$stmt = mysqli_prepare($conn, $boxes_query);
mysqli_stmt_bind_param($stmt, "i", $venue_id);
mysqli_stmt_execute($stmt);
$boxes_result = mysqli_stmt_get_result($stmt);

// Store all boxes in an array
$allBoxes = [];
while ($box = mysqli_fetch_assoc($boxes_result)) {
    $box['status'] = 'available'; // Default status
    $allBoxes[$box['Box_id']] = $box;
}

// Check for currently booked boxes
if (!empty($allBoxes)) {
    $bookedBoxesQuery = "SELECT Box_id FROM Booking_details_tbl 
                         WHERE DateofBooking = ? 
                         AND Booking_status = 1
                         AND Start_Hour <= ? 
                         AND End_hour > ?";
    $stmt = mysqli_prepare($conn, $bookedBoxesQuery);
    mysqli_stmt_bind_param($stmt, "sss", $currentDate, $currentTime, $currentTime);
    mysqli_stmt_execute($stmt);
    $bookedBoxesResult = mysqli_stmt_get_result($stmt);
    
    // Mark booked boxes
    while ($row = mysqli_fetch_assoc($bookedBoxesResult)) {
        if (isset($allBoxes[$row['Box_id']])) {
            $allBoxes[$row['Box_id']]['status'] = 'booked';
        }
    }
}

// Process availability check
$availabilityChecked = false;
$availableBoxes = [];

if (isset($_POST['check_availability'])) {
    $availabilityChecked = true;
    $bookingDate = $_POST['bookingDate'];
    $startTime = $_POST['startTime'];
    $duration = (int)$_POST['duration'];
    
    // Calculate end time
    $startHour = (int)substr($startTime, 0, 2);
    $endHour = $startHour + $duration;
    $endTime = sprintf('%02d:00:00', $endHour);
    
    // Find booked boxes
    $bookedBoxesQuery = "SELECT Box_id FROM Booking_details_tbl 
                         WHERE DateofBooking = ? 
                         AND Booking_status = 1
                         AND ((Start_Hour < ? AND End_hour > ?) 
                         OR (Start_Hour >= ? AND Start_Hour < ?))";
    $stmt = mysqli_prepare($conn, $bookedBoxesQuery);
    mysqli_stmt_bind_param($stmt, "sssss", $bookingDate, $endTime, $startTime, $startTime, $endTime);
    mysqli_stmt_execute($stmt);
    $bookedBoxesResult = mysqli_stmt_get_result($stmt);
    
    // Create array of booked box IDs
    $bookedBoxIds = [];
    while ($row = mysqli_fetch_assoc($bookedBoxesResult)) {
        $bookedBoxIds[] = $row['Box_id'];
    }
    
    // Find available boxes
    foreach ($allBoxes as $boxId => $box) {
        if (!in_array($boxId, $bookedBoxIds)) {
            $availableBoxes[] = $box;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($venue['VName']); ?> - Venue Details</title>
    <link rel="stylesheet" href="assets/css/venuesdetails.css">
    <style>
    .check-availability-btn {
        width: 60%;
        height: 40px;
        padding: 30px;
        background: #4CAF50;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: 30px;
        transition: all 0.3s ease;
    }

    .check-availability-btn:hover {
        background: #45a049;
        transform: translateY(-2px);
    }

    .box-status.checking {
        background: #ffd700;
        color: #000;
    }

    .box-status.available {
        background: #4CAF50;
        color: white;
    }

    .box-status.booked {
        background: #f44336;
        color: white;
    }

    .loading-text {
        text-align: center;
        color: #666;
        margin: 20px 0;
        display: none;
    }
    </style>
</head>
<body>

<div class="venue-details-container">
    <!-- Venue Header with Hero Image -->
    <div class="venue-hero" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), 
         url('assets/images/venues/<?php echo !empty($venue['V_Picture']) ? htmlspecialchars($venue['V_Picture']) : 'default-venue.jpg'; ?>');">
        <div class="venue-header">
            <h1><?php echo htmlspecialchars($venue['VName']); ?></h1>
            <p class="venue-address">
                <i class="fas fa-map-marker-alt"></i> 
                <?php echo htmlspecialchars($venue['Address']); ?>
            </p>
        </div>
    </div>

    <!-- Availability Checker -->
    <div class="availability-checker">
        <h2><i class="far fa-calendar-check"></i> Check Availability</h2>
        <form id="availabilityForm" class="availability-form" method="post" action="">
            <div class="form-group">
                <label for="bookingDate">Select Date</label>
                <div class="input-wrapper">
                    <i class="far fa-calendar"></i>
                    <input type="date" id="bookingDate" name="bookingDate" required>
                </div>
            </div>
            <div class="form-group">
                <label for="startTime">Start Time</label>
                <div class="input-wrapper">
                    <i class="far fa-clock"></i>
                    <select id="startTime" name="startTime" required>
                        <option value="">Select time</option>
                        <?php 
                        // Generate time slots from 8 AM to 12 AM (midnight)
                        for($hour = 8; $hour <= 24; $hour++): 
                            $timeDisplay = $hour >= 12 ? 
                                ($hour == 12 ? '12:00 PM' : sprintf('%d:00 PM', $hour-12)) : 
                                sprintf('%d:00 AM', $hour);
                            $timeValue = sprintf('%02d:00:00', $hour);
                        ?>
                            <option value="<?php echo $timeValue; ?>">
                                <?php echo $timeDisplay; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="duration">Duration</label>
                <div class="input-wrapper">
                    <i class="fas fa-hourglass-half"></i>
                    <select id="duration" name="duration" required>
                        <option value="">Select duration</option>
                        <?php for($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i . ($i === 1 ? ' hour' : ' hours'); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" name="check_availability" class="check-availability-btn">
                <i class="fas fa-search"></i> Check Availability
            </button>
        </form>
    </div>

    <!-- Add loading text -->
    <div class="loading-text">Checking availability...</div>

    <!-- Boxes Section -->
    <div class="boxes-section">
        <h2><i class="fas fa-box"></i> Available Boxes</h2>
        
        <?php if ($availabilityChecked): ?>
            <?php if (empty($availableBoxes)): ?>
                <div class="no-boxes-message">
                    No boxes available for the selected date and time.
                </div>
            <?php else: ?>
                <div class="boxes-grid">
                    <?php foreach ($availableBoxes as $box): ?>
                        <div class="box-card" data-box-id="<?php echo $box['Box_id']; ?>">
                            <div class="box-image">
                                <img src="assets/images/boxes/<?php echo !empty($box['B_Picture']) ? 
                                     htmlspecialchars($box['B_Picture']) : 'default-box.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($box['BName']); ?>">
                                <div class="box-status available">Available for Selected Time</div>
                            </div>
                            <div class="box-info">
                                <h3><?php echo htmlspecialchars($box['BName']); ?></h3>
                                <div class="box-meta">
                                    <div class="box-dimensions">
                                        <i class="fas fa-ruler-combined"></i>
                                        <?php echo $box['Length']; ?>' × <?php echo $box['Width']; ?>' × <?php echo $box['Height']; ?>'
                                    </div>
                                    <div class="price-tag">
                                        <i class="fas fa-tag"></i>
                                        <span class="price">₹<?php echo number_format($box['Price']); ?></span>
                                        <span class="per-hour">/hour</span>
                                    </div>
                                </div>
                                <div class="box-description">
                                    <?php 
                                    $description = htmlspecialchars($box['Description']);
                                    echo (strlen($description) > 100) ? substr($description, 0, 100) . '...' : $description;
                                    ?>
                                </div>
                                <div class="box-actions">
                                    <a href="box-details.php?id=<?php echo $box['Box_id']; ?>" class="btn-view">
                                        <i class="fas fa-info-circle"></i> View Details
                                    </a>
                                    <a href="booking.php?box_id=<?php echo $box['Box_id']; ?>&date=<?php echo urlencode($_POST['bookingDate']); ?>&start_time=<?php echo urlencode($_POST['startTime']); ?>&duration=<?php echo urlencode($_POST['duration']); ?>" class="btn-book">
                                        <i class="fas fa-calendar-check"></i> Book Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="boxes-grid">
                <?php foreach ($allBoxes as $box): ?>
                    <div class="box-card" data-box-id="<?php echo $box['Box_id']; ?>">
                        <div class="box-image">
                            <img src="assets/images/boxes/<?php echo !empty($box['B_Picture']) ? 
                                 htmlspecialchars($box['B_Picture']) : 'default-box.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($box['BName']); ?>">
                            <div class="box-status <?php echo $box['status']; ?>">
                                <?php echo $box['status'] === 'available' ? 'Available' : 'Currently Booked'; ?>
                            </div>
                        </div>
                        <div class="box-info">
                            <h3><?php echo htmlspecialchars($box['BName']); ?></h3>
                            <div class="box-meta">
                                <div class="box-dimensions">
                                    <i class="fas fa-ruler-combined"></i>
                                    <?php echo $box['Length']; ?>' × <?php echo $box['Width']; ?>' × <?php echo $box['Height']; ?>'
                                </div>
                                <div class="price-tag">
                                    <i class="fas fa-tag"></i>
                                    <span class="price">₹<?php echo number_format($box['Price']); ?></span>
                                    <span class="per-hour">/hour</span>
                                </div>
                            </div>
                            <div class="box-description">
                                <?php 
                                $description = htmlspecialchars($box['Description']);
                                echo (strlen($description) > 100) ? substr($description, 0, 100) . '...' : $description;
                                ?>
                            </div>
                            <div class="box-actions">
                                <a href="box-details.php?id=<?php echo $box['Box_id']; ?>" class="btn-view">
                                    <i class="fas fa-info-circle"></i> View Details
                                </a>
                                <?php if ($box['status'] === 'available'): ?>
                                    <a href="booking.php?box_id=<?php echo $box['Box_id']; ?>&date=<?php echo urlencode($currentDate); ?>&start_time=<?php echo urlencode($currentTime); ?>&duration=1" class="btn-book">
                                        <i class="fas fa-calendar-check"></i> Book Now
                                    </a>
                                <?php else: ?>
                                    <a href="#" class="btn-book" onclick="document.getElementById('availabilityForm').scrollIntoView({behavior: 'smooth'}); alert('This box is currently booked. Please check availability for a different time.');">
                                        <i class="fas fa-calendar-check"></i> Check Other Times
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- About Venue Section -->
    <div class="about-venue">
        <h2><i class="fas fa-info-circle"></i> About This Venue</h2>
        <div class="venue-content">
            <div class="venue-image">
                <img src="assets/images/venues/<?php echo !empty($venue['V_Picture']) ? 
                     htmlspecialchars($venue['V_Picture']) : 'default-venue.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($venue['VName']); ?>"
                     onerror="this.src='assets/images/venues/default-venue.jpg'">
            </div>
            <div class="venue-info">
                <div class="venue-features">
                    <div class="feature">
                        <i class="fas fa-parking"></i>
                        <span>Parking Available</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-restroom"></i>
                        <span>Washrooms</span>
                    </div>
                </div>
                <p class="venue-description">
                    <?php echo nl2br(htmlspecialchars($venue['Description'])); ?>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set minimum date to today
    const dateInput = document.getElementById('bookingDate');
    const today = new Date().toISOString().split('T')[0];
    dateInput.min = today;
    dateInput.value = today;
    
    // If selected date is today, disable past hours
    dateInput.addEventListener('change', function() {
        const selectedDate = this.value;
        const currentDate = new Date();
        
        if (selectedDate === today) {
            const timeSelect = document.getElementById('startTime');
            const currentHour = currentDate.getHours();
            
            for (let i = 0; i < timeSelect.options.length; i++) {
                const option = timeSelect.options[i];
                if (option.value) {
                    const optionHour = parseInt(option.value.split(':')[0]);
                    option.disabled = optionHour <= currentHour;
                }
            }
        } else {
            // Reset disabled state for future dates
            const timeSelect = document.getElementById('startTime');
            for (let i = 0; i < timeSelect.options.length; i++) {
                timeSelect.options[i].disabled = false;
            }
        }
    });
    
    // Initial update
    dateInput.dispatchEvent(new Event('change'));
});
</script>

</body>
</html>

<?php include 'includes/footer.php'; ?>