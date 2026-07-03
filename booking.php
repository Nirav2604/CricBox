<?php
include 'includes/config.php';
include 'includes/header.php';

// For debugging - let's see what's in the session
var_dump($_SESSION);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo '<div style="text-align: center; margin: 100px auto; max-width: 400px; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 15px;">Please Login to Book</h2>
            <p style="margin-bottom: 20px; color: #666;">You need to be logged in to make a booking.</p>
            <a href="login.php" style="display: inline-block; padding: 10px 20px; background: #2c3e50; color: white; text-decoration: none; border-radius: 5px;">Login Now</a>
          </div>';
    include 'includes/footer.php';
    exit();
}

$box_id = isset($_GET['box_id']) ? intval($_GET['box_id']) : 0;

// Fetch box details
$box_query = "SELECT b.*, v.VName FROM Box_details_tbl b 
              LEFT JOIN Venue_details_tbl v ON b.Venue_id = v.Venue_id 
              WHERE b.Box_id = ?";
$stmt = mysqli_prepare($conn, $box_query);
mysqli_stmt_bind_param($stmt, "i", $box_id);
mysqli_stmt_execute($stmt);
$box = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$box) {
    echo '<div class="error-message">Box not found</div>';
    exit();
}

// Function to check booking availability
function checkBookingAvailability($conn, $box_id, $booking_date, $start_time, $duration) {
    $end_time = date('H:i', strtotime($start_time . ' + ' . $duration . ' hours'));
    
    $query = "SELECT COUNT(*) as count FROM Booking_details_tbl 
              WHERE Box_id = ? AND DateofBooking = ? 
              AND Booking_status = 1
              AND (
                  (Start_Hour <= ? AND End_hour > ?) OR
                  (Start_Hour < ? AND End_hour >= ?) OR
                  (Start_Hour >= ? AND End_hour <= ?)
              )";
              
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "isssssss", $box_id, $booking_date, 
                          $start_time, $start_time, 
                          $end_time, $end_time,
                          $start_time, $end_time);
    mysqli_stmt_execute($stmt);
    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    return $result['count'] == 0;
}

// Function to get available time slots
function getAvailableTimeSlots() {
    $startTime = new DateTime('08:00', new DateTimeZone('Asia/Kolkata'));
    $endTime = new DateTime('24:00', new DateTimeZone('Asia/Kolkata'));
    
    $slots = [];
    $interval = new DateInterval('PT1H');
    
    $currentSlot = clone $startTime;
    
    while ($currentSlot < $endTime) {
        $slots[] = $currentSlot->format('H:i');
        $currentSlot->add($interval);
    }
    
    return $slots;
}

// Get available slots
$availableSlots = getAvailableTimeSlots();

// Get all existing bookings for this box for the next 30 days
$bookings_query = "SELECT DateofBooking, Start_Hour, End_hour 
                  FROM Booking_details_tbl 
                  WHERE Box_id = ? AND Booking_status = 1 
                  AND DateofBooking >= CURDATE() 
                  AND DateofBooking <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
$stmt = mysqli_prepare($conn, $bookings_query);
mysqli_stmt_bind_param($stmt, "i", $box_id);
mysqli_stmt_execute($stmt);
$bookings_result = mysqli_stmt_get_result($stmt);
$existing_bookings = [];
while ($row = mysqli_fetch_assoc($bookings_result)) {
    $existing_bookings[] = $row;
}

// Process form submission
if (isset($_POST['check_availability'])) {
    // Validate required fields
    if (empty($_POST['booking_date']) || empty($_POST['selected_time']) || 
        empty($_POST['duration']) || empty($_POST['accept_terms'])) {
        echo '<script>alert("Please fill all required fields");</script>';
    } else {
        $booking_date = $_POST['booking_date'];
        $start_time = $_POST['selected_time'];
        $duration = intval($_POST['duration']);
        $box_id = intval($_POST['box_id']);

        // Check if the slot is available
        if (checkBookingAvailability($conn, $box_id, $booking_date, $start_time, $duration)) {
            // Calculate end time
            $end_time = date('H:i', strtotime($start_time . ' + ' . $duration . ' hours'));
            
            // Store booking details in session
            $_SESSION['booking'] = [
                'box_id' => $box_id,
                'booking_date' => $booking_date,
                'selected_time' => $start_time,
                'duration' => $duration,
                'end_time' => $end_time,
                'box_price' => $box['Price'] * $duration,
                'venue_name' => $box['VName'],
                'box_name' => $box['BName']
            ];
            
            // Redirect to payment page
            header('Location: payment/checkout.php');
            exit();
        } else {
            echo '<script>alert("Selected time slot is not available. Please choose a different time or duration.");</script>';
        }
    }
}
?>

<style>
:root {
    --primary: #2c3e50;
    --secondary: #3498db;
    --success: #2ecc71;
    --danger: #e74c3c;
    --gray: #95a5a6;
    --light: #f8f9fa;
    --dark: #2c3e50;
    --shadow: 0 2px 15px rgba(0,0,0,0.1);
}

.booking-container {
    max-width: 1000px;
    margin: 100px auto 40px;
    padding: 0 20px;
}

.booking-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

/* Booking Form Section */
.booking-form {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: var(--shadow);
}

.form-title {
    font-size: 1.4em;
    color: var(--dark);
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 0.9em;
    color: var(--dark);
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 0.9em;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: var(--secondary);
    box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.1);
    outline: none;
}

/* Summary Section */
.booking-summary {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: var(--shadow);
    position: sticky;
    top: 100px;
}

.summary-title {
    font-size: 1.2em;
    color: var(--dark);
    margin-bottom: 20px;
}

.box-details {
    padding: 15px;
    background: var(--light);
    border-radius: 8px;
    margin-bottom: 20px;
}

.box-name {
    font-size: 1.1em;
    color: var(--dark);
    margin-bottom: 5px;
}

.venue-name {
    font-size: 0.85em;
    color: var(--gray);
}

.price-details {
    margin: 20px 0;
    padding: 15px 0;
    border-top: 1px solid #eee;
    border-bottom: 1px solid #eee;
}

.price-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 0.9em;
    color: var(--dark);
}

.total-row {
    font-size: 1.1em;
    font-weight: 600;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed #eee;
}

.submit-btn {
    width: 100%;
    padding: 12px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1em;
    cursor: pointer;
    transition: all 0.3s ease;
}

.submit-btn:hover {
    background: var(--dark);
    transform: translateY(-2px);
}

/* Time Slots */
.time-slots {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 20px;
}

.time-slot {
    padding: 10px;
    text-align: center;
    background: var(--light);
    border: 1px solid #ddd;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.85em;
    transition: all 0.3s ease;
}

.time-slot:hover {
    border-color: var(--secondary);
}

.time-slot.selected {
    background: var(--secondary);
    color: white;
    border-color: var(--secondary);
}

.time-slot.disabled {
    background: #f5f5f5;
    color: var(--gray);
    cursor: not-allowed;
    opacity: 0.7;
    pointer-events: none;
}

@media (max-width: 768px) {
    .booking-grid {
        grid-template-columns: 1fr;
    }
    
    .booking-summary {
        position: relative;
        top: 0;
        order: -1;
    }
    
    .time-slots {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 480px) {
    .booking-container {
        margin-top: 80px;
        padding: 0 15px;
    }
    
    .time-slots {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Add these styles to your existing CSS */
.terms-checkbox {
    margin-top: 20px;
}

.checkbox-container {
    display: flex;
    align-items: center;
    position: relative;
    padding-left: 35px;
    cursor: pointer;
    font-size: 0.9em;
    user-select: none;
}

.checkbox-container input {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0;
    width: 0;
}

.checkmark {
    position: absolute;
    top: 0;
    left: 0;
    height: 20px;
    width: 20px;
    background-color: #eee;
    border-radius: 4px;
}

.checkbox-container:hover input ~ .checkmark {
    background-color: #ccc;
}

.checkbox-container input:checked ~ .checkmark {
    background-color: var(--primary);
}

.checkmark:after {
    content: "";
    position: absolute;
    display: none;
}

.checkbox-container input:checked ~ .checkmark:after {
    display: block;
}

.checkbox-container .checkmark:after {
    left: 7px;
    top: 3px;
    width: 5px;
    height: 10px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.checkbox-container a {
    color: var(--secondary);
    text-decoration: none;
}

.checkbox-container a:hover {
    text-decoration: underline;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    width: 80%;
    max-width: 700px;
    max-height: 80vh;
    overflow-y: auto;
}

.close-modal {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close-modal:hover,
.close-modal:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}

.terms-modal-content {
    margin: 20px 0;
    max-height: 50vh;
    overflow-y: auto;
    padding-right: 10px;
}

.terms-modal-content h3 {
    color: var(--primary);
    margin-top: 20px;
    margin-bottom: 10px;
    font-size: 1.1em;
}

.terms-modal-content ul {
    padding-left: 20px;
    margin-bottom: 15px;
}

.terms-modal-content li {
    margin-bottom: 8px;
    line-height: 1.5;
}

.modal-buttons {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

.accept-btn, .decline-btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 500;
}

.accept-btn {
    background-color: var(--primary);
    color: white;
}

.decline-btn {
    background-color: #e0e0e0;
    color: #333;
}

.accept-btn:hover {
    background-color: #1a252f;
}

.decline-btn:hover {
    background-color: #d0d0d0;
}

/* Disabled button style */
.submit-btn:disabled {
    background-color: #95a5a6;
    cursor: not-allowed;
    transform: none;
}
</style>

<div class="booking-container">
    <div class="booking-grid">
        <div class="booking-form">
            <h2 class="form-title">Book Your Session</h2>
            <form id="bookingForm" method="POST" action="">
                <input type="hidden" name="box_id" value="<?php echo $box_id; ?>">
                
                <div class="form-group">
                    <label>Select Date</label>
                    <input type="date" class="form-control" name="booking_date" id="booking_date" required>
                </div>
                
                <div class="form-group">
                    <label>Available Time Slots</label>
                    <div class="time-slots">
                        <?php
                        foreach($availableSlots as $slot):
                            $timeDisplay = date('h:i A', strtotime($slot));
                        ?>
                        <div class="time-slot" data-time="<?php echo $slot; ?>">
                            <?php echo $timeDisplay; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="selected_time" id="selected_time" required>
                </div>
                
                <div class="form-group">
                    <label>Duration (hours)</label>
                    <select class="form-control" name="duration" id="duration" required>
                        <option value="">Select Duration</option>
                        <?php for($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?> Hour<?php echo $i > 1 ? 's' : ''; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="terms-checkbox">
                    <label class="checkbox-container">
                        <input type="checkbox" id="acceptTerms" name="accept_terms" required>
                        <span class="checkmark"></span>
                        I agree to the <a href="terms-conditions.php" target="_blank">Terms and Conditions</a>
                    </label>
                    <br>
                </div>

                <button type="submit" id="proceedBtn" class="submit-btn" name="check_availability">
                    Confirm Booking
                </button>
            </form>
        </div>
        
        <div class="booking-summary">
            <h3 class="summary-title">Booking Summary</h3>
            <div class="box-details">
                <div class="box-name"><?php echo htmlspecialchars($box['BName']); ?></div>
                <div class="venue-name"><?php echo htmlspecialchars($box['VName']); ?></div>
            </div>
            
            <div class="price-details">
                <div class="price-row">
                    <span>Price per hour</span>
                    <span>₹<?php echo number_format($box['Price']); ?></span>
                </div>
                <div class="price-row">
                    <span>Duration</span>
                    <span id="durationText">1 hour</span>
                </div>
                <div class="price-row total-row">
                    <span>Total Amount</span>
                    <span id="totalAmount">₹<?php echo number_format($box['Price']); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.getElementById('booking_date');
    const timeSlots = document.querySelectorAll('.time-slot');
    const selectedTimeInput = document.getElementById('selected_time');
    const durationSelect = document.getElementById('duration');
    const totalAmountDisplay = document.getElementById('totalAmount');
    const durationText = document.getElementById('durationText');
    const pricePerHour = <?php echo $box['Price']; ?>;
    const acceptTermsCheckbox = document.getElementById('acceptTerms');
    const proceedBtn = document.getElementById('proceedBtn');
    const existingBookings = <?php echo json_encode($existing_bookings); ?>;
    
    // Set minimum date to today
    const today = new Date();
    dateInput.min = today.toISOString().split('T')[0];
    dateInput.value = today.toISOString().split('T')[0];
    
    // Update time slots when clicking
    timeSlots.forEach(slot => {
        slot.addEventListener('click', function() {
            if (!this.classList.contains('disabled')) {
                timeSlots.forEach(s => s.classList.remove('selected'));
                this.classList.add('selected');
                selectedTimeInput.value = this.dataset.time;
                updateBookingSummary();
                updateAvailableDurations();
            }
        });
    });

    // Update booking summary when duration changes
    durationSelect.addEventListener('change', function() {
        updateBookingSummary();
    });
    
    // Update booking summary
    function updateBookingSummary() {
        const duration = parseInt(durationSelect.value) || 0;
        const total = duration * pricePerHour;
        
        durationText.textContent = duration + (duration === 1 ? ' hour' : ' hours');
        totalAmountDisplay.textContent = '₹' + total.toLocaleString();
    }
    
    // Disable past time slots
    function updateTimeSlots() {
        const selectedDate = dateInput.value;
        const currentDate = new Date();
        
        timeSlots.forEach(slot => {
            slot.classList.remove('disabled');
            
            if (selectedDate === currentDate.toISOString().split('T')[0]) {
                const currentHour = currentDate.getHours();
                const slotTime = parseInt(slot.dataset.time.split(':')[0]);
                if (slotTime <= currentHour) {
                    slot.classList.add('disabled');
                }
            }
        });
    }
    
    // New function to update available durations based on selected time
    function updateAvailableDurations() {
        const selectedTime = selectedTimeInput.value;
        if (!selectedTime) return;
        
        // Parse the selected hour
        const selectedHour = parseInt(selectedTime.split(':')[0]);
        
        // Calculate maximum possible duration (venue closes at midnight/24:00)
        const maxPossibleDuration = 24 - selectedHour;
        
        // Clear existing options
        durationSelect.innerHTML = '<option value="">Select Duration</option>';
        
        // Add duration options up to the maximum possible or 12 hours (whichever is less)
        const maxDuration = Math.min(maxPossibleDuration, 12);
        
        for (let i = 1; i <= maxDuration; i++) {
            const option = document.createElement('option');
            option.value = i;
            option.textContent = i + (i === 1 ? ' Hour' : ' Hours');
            durationSelect.appendChild(option);
        }
        
        // Reset the selection
        durationSelect.value = "";
        updateBookingSummary();
    }
    
    dateInput.addEventListener('change', updateTimeSlots);
    updateTimeSlots();
});
</script>

<?php include 'includes/footer.php'; ?>