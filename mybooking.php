<?php
include 'includes/config.php';

// Process refund request
if (isset($_POST['request_refund'])) {
    try {
        $booking_id = intval($_POST['booking_id']);
        $payment_id = intval($_POST['payment_id']);
        $refund_reason = mysqli_real_escape_string($conn, $_POST['refund_reason']);

        if ($refund_reason === 'Other') {
            $refund_reason = mysqli_real_escape_string($conn, $_POST['other_reason']);
        }

        // Validate the booking and payment
        $validate_query = "SELECT b.*, p.Payment_id, p.Payment_Amount 
                           FROM Booking_details_tbl b 
                           JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id
                           WHERE b.Booking_id = ? AND b.User_ID = ? AND b.Booking_status = 0";
        
        $stmt = mysqli_prepare($conn, $validate_query);
        mysqli_stmt_bind_param($stmt, "ii", $booking_id, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) == 0) {
            throw new Exception("Invalid booking or you're not authorized to request a refund.");
        }
        
        // Check if refund already exists
        $check_query = "SELECT * FROM refund_details_tbl WHERE Payment_id = ?";
        $stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($stmt, "i", $payment_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            throw new Exception("A refund request already exists for this booking.");
        }

        // Begin transaction
        mysqli_begin_transaction($conn);
        
        // Insert refund request with explicit status
        $insert_query = "INSERT INTO refund_details_tbl 
                        (Payment_id, Refund_reason, Refund_status, Refund_Datetime) 
                        VALUES (?, ?, 'Requested', CURRENT_TIMESTAMP)";

        $stmt = mysqli_prepare($conn, $insert_query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "is", $payment_id, $refund_reason);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));
        }
        
        // Commit transaction
        mysqli_commit($conn);

        $_SESSION['success_message'] = "Refund request submitted successfully! We'll process it within 3-5 business days.";
    } catch (Exception $e) {
        // Rollback transaction if started
        if (mysqli_get_connection_stats($conn)['in_transaction']) {
            mysqli_rollback($conn);
        }
        $_SESSION['error_message'] = $e->getMessage();
    }

    header('Location: mybooking.php');
    exit();
}

// Process PDF download request
if (isset($_GET['download_pdf']) && isset($_GET['booking_id'])) {
    $booking_id = intval($_GET['booking_id']);
    
    // Verify the booking belongs to the current user
    $query = "SELECT b.*, p.Payment_id, p.Payment_Amount, p.Payment_Datetime, p.Payment_Status, 
              box.BName, box.Description, v.VName, v.Address
              FROM Booking_details_tbl b 
              JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id 
              JOIN Box_details_tbl box ON b.Box_id = box.Box_id 
              JOIN Venue_details_tbl v ON box.Venue_id = v.Venue_id
              WHERE b.Booking_id = ? AND b.User_ID = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $booking_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $booking = mysqli_fetch_assoc($result);
    
    if ($booking) {
        // Get user details
        $user_query = "SELECT * FROM User_details_tbl WHERE User_ID = ?";
        $stmt = mysqli_prepare($conn, $user_query);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        
        // Include FPDF library
        require('includes/fpdf186/fpdf.php');
        
        // Create new PDF document
        $pdf = new FPDF();
        $pdf->AddPage();
        
        // Add logo
        $pdf->Image('assets/images/logo.png', 10, 10, 50); // Adjust x=10, y=10, width=50 as needed
        
        // Move down after logo
        $pdf->Ln(30);
        
        // Set font
        $pdf->SetFont('Arial', 'B', 16);
        
        // Title
        $pdf->Cell(0, 10, 'Cricbox', 0, 1, 'C');
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(10);
        
        // Customer Information
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, 'Customer Information', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(60, 8, 'Name:', 0);
        $pdf->Cell(0, 8, $user['Fname'] . ' ' . $user['Lname'], 0, 1);
        $pdf->Cell(60, 8, 'Email:', 0);
        $pdf->Cell(0, 8, $user['Email'], 0, 1);
        $pdf->Cell(60, 8, 'Mobile:', 0);
        $pdf->Cell(0, 8, $user['Mobile_No'], 0, 1);
        $pdf->Ln(5);
        
        // Booking Information
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, 'Booking Information', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(60, 8, 'Booking ID:', 0);
        $pdf->Cell(0, 8, $booking['Booking_id'], 0, 1);
        $pdf->Cell(60, 8, 'Box Name:', 0);
        $pdf->Cell(0, 8, $booking['BName'], 0, 1);
        $pdf->Cell(60, 8, 'Venue:', 0);
        $pdf->Cell(0, 8, $booking['VName'], 0, 1);
        $pdf->Cell(60, 8, 'Address:', 0);
        $pdf->Cell(0, 8, $booking['Address'], 0, 1);
        $pdf->Cell(60, 8, 'Date:', 0);
        $pdf->Cell(0, 8, date('F j, Y', strtotime($booking['DateofBooking'])), 0, 1);
        $pdf->Cell(60, 8, 'Time:', 0);
        $pdf->Cell(0, 8, date('h:i A', strtotime($booking['Start_Hour'])) . ' - ' . 
                        date('h:i A', strtotime($booking['End_hour'])), 0, 1);
        $pdf->Cell(60, 8, 'Duration:', 0);
        $pdf->Cell(0, 8, $booking['Duration'] . ' hour(s)', 0, 1);
        $pdf->Cell(60, 8, 'Status:', 0);
        
        // Determine booking status
        $status = 'Unknown';
        $today = new DateTime();
        $bookingDate = new DateTime($booking['DateofBooking']);
        if ($booking['Booking_status'] == 0) {
            $status = 'Cancelled';
        } else if ($bookingDate < $today) {
            $status = 'Completed';
        } else {
            $status = 'Upcoming';
        }
        $pdf->Cell(0, 8, $status, 0, 1);
        $pdf->Ln(5);
        
        // Payment Information
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, 'Payment Information', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(60, 8, 'Payment ID:', 0);
        $pdf->Cell(0, 8, $booking['Payment_id'], 0, 1);
        $pdf->Cell(60, 8, 'Amount:', 0);
        $pdf->Cell(0, 8, 'Rs. ' . number_format($booking['Payment_Amount'], 2), 0, 1);
        $pdf->Cell(60, 8, 'Payment Date:', 0);
        $pdf->Cell(0, 8, date('F j, Y h:i A', strtotime($booking['Payment_Datetime'])), 0, 1);
        $pdf->Cell(60, 8, 'Payment Status:', 0);
        $pdf->Cell(0, 8, $booking['Payment_Status'] ? 'Paid' : 'Pending', 0, 1);

        // Add refund details if refund exists
        $refund_query = "SELECT * FROM refund_details_tbl WHERE Payment_id = ?";
        $stmt = mysqli_prepare($conn, $refund_query);
        mysqli_stmt_bind_param($stmt, "i", $booking['Payment_id']);
        mysqli_stmt_execute($stmt);
        $refund_result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($refund_result) > 0) {
            $refund = mysqli_fetch_assoc($refund_result);
            $pdf->Ln(5);
            $pdf->SetFont('Arial', 'B', 14);
            $pdf->Cell(0, 10, 'Refund Information', 0, 1, 'L');
            $pdf->SetFont('Arial', '', 12);
            $pdf->Cell(60, 8, 'Refund Status:', 0);
            $pdf->Cell(0, 8, $refund['Refund_status'], 0, 1);
            $pdf->Cell(60, 8, 'Refund Date:', 0);
            $pdf->Cell(0, 8, date('F j, Y h:i A', strtotime($refund['Refund_Datetime'])), 0, 1);
            $pdf->Cell(60, 8, 'Refund Reason:', 0);
            $pdf->Cell(0, 8, $refund['Refund_reason'], 0, 1);
            $pdf->Cell(60, 8, 'Refund Amount:', 0);
            $pdf->Cell(0, 8, 'Rs. ' . number_format($refund['Refund_Amount'], 2), 0, 1);
        }

        $pdf->Ln(10);
        
        // Output PDF
        $pdf->Output('booking_' . $booking_id . '.pdf', 'D');
        exit;
    } else {
        $_SESSION['error_message'] = "Invalid booking or you don't have permission to download this booking.";
        header('Location: mybooking.php');
        exit();
    }
}

// Process feedback submission - Must be before any HTML output
if (isset($_POST['submit_feedback'])) {
    try {
        $user_id = intval($_POST['user_id']);
        $box_id = intval($_POST['box_id']);
        $rating = intval($_POST['rating']);
        $review = mysqli_real_escape_string($conn, $_POST['review']);

        // Validate inputs
        if ($rating < 1 || $rating > 5) {
            throw new Exception("Please select a rating between 1 and 5.");
        }

        if (empty($review)) {
            throw new Exception("Please provide your feedback.");
        }

        // Check if feedback already exists
        $check_query = "SELECT * FROM Feedback_details_tbl 
                       WHERE User_ID = ? AND Box_id = ?";
        $stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $box_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            throw new Exception("You have already submitted feedback for this box.");
        }

        // Insert feedback
        $insert_query = "INSERT INTO Feedback_details_tbl 
                        (User_ID, Box_id, Rating, Review, Feedback_datetime) 
                        VALUES (?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param(
            $stmt,
            "iiis",
            $user_id,
            $box_id,
            $rating,
            $review
        );

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success_message'] = "Thank you for your feedback!";
        } else {
            throw new Exception("Failed to submit feedback. Please try again.");
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }

    header('Location: mybooking.php');
    exit();
}

// Process booking cancellation
if (isset($_POST['cancel_booking'])) {
    try {
        $booking_id = intval($_POST['booking_id']);

        // Start transaction
        mysqli_begin_transaction($conn);

        // Check if booking exists and belongs to user
        $query = "SELECT b.*, p.Payment_id 
                  FROM Booking_details_tbl b
                  JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id
                  WHERE b.Booking_id = ? AND b.User_ID = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ii", $booking_id, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$booking) {
            throw new Exception("Invalid booking request.");
        }

        if (!canCancelBooking($booking)) {
            throw new Exception("Booking cannot be cancelled now.");
        }

        // Update booking status to cancelled (0)
        $update_query = "UPDATE Booking_details_tbl SET Booking_status = 0 WHERE Booking_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "i", $booking_id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to cancel booking. Please try again.");
        }

        mysqli_commit($conn);
        $_SESSION['success_message'] = "Booking cancelled successfully! You can now request a refund if needed.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = $e->getMessage();
    }

    header('Location: mybooking.php');
    exit();
}

include 'includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=mybooking.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Function to validate booking cancellation eligibility
function canCancelBooking($booking)
{
    $booking_datetime = strtotime($booking['DateofBooking'] . ' ' . $booking['Start_Hour']);
    $current_time = time();
    return $booking['Booking_status'] == 1 && $current_time < $booking_datetime;
}

// Function to get booking status text
function getBookingStatus($booking)
{
    if (!$booking) {
        return ['text' => 'Unknown', 'class' => ''];
    }

    $booking_datetime = strtotime($booking['DateofBooking'] . ' ' . $booking['Start_Hour']);
    $current_time = time();

    if ($booking['Booking_status'] == 0) {
        return ['text' => 'Cancelled', 'class' => 'cancelled'];
    } elseif ($current_time > $booking_datetime) {
        return ['text' => 'Completed', 'class' => 'past'];
    } else {
        return ['text' => 'Upcoming', 'class' => 'upcoming'];
    }
}

// Function to get refund status
function getRefundStatus($conn, $payment_id)
{
    $query = "SELECT Refund_status FROM refund_details_tbl WHERE Payment_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $payment_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $result ? $result['Refund_status'] : null;
}

// Display messages at the top of the page
if (isset($_SESSION['success_message'])) {
    echo '<div class="alert alert-success">
            <i class="fas fa-check-circle"></i> ' . $_SESSION['success_message'] . '
          </div>';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    echo '<div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> ' . $_SESSION['error_message'] . '
          </div>';
    unset($_SESSION['error_message']);
}

// Fetch all bookings for the user with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 6;
$offset = ($page - 1) * $items_per_page;

// Get total bookings count
$count_query = "SELECT COUNT(*) as total FROM Booking_details_tbl WHERE User_ID = ?";
$stmt = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$total_bookings = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
$total_pages = ceil($total_bookings / $items_per_page);

// Filter options
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';

// Build the query with filters
$query = "SELECT b.*, bd.BName, bd.Price, v.VName 
          FROM Booking_details_tbl b 
          LEFT JOIN Box_details_tbl bd ON b.Box_id = bd.Box_id 
          LEFT JOIN Venue_details_tbl v ON bd.Venue_id = v.Venue_id 
          WHERE b.User_ID = ?";

// Add status filter
if ($status_filter === 'upcoming') {
    $query .= " AND b.DateofBooking >= CURDATE() AND b.Booking_status = 1";
} elseif ($status_filter === 'past') {
    $query .= " AND (b.DateofBooking < CURDATE() OR b.Booking_status = 0)";
}

// Add date filter
if ($date_filter === 'today') {
    $query .= " AND DATE(b.DateofBooking) = CURDATE()";
} elseif ($date_filter === 'week') {
    $query .= " AND b.DateofBooking BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
}

$query .= " ORDER BY b.DateofBooking DESC, b.Start_Hour DESC 
            LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "iii", $user_id, $items_per_page, $offset);
mysqli_stmt_execute($stmt);
$bookings = mysqli_stmt_get_result($stmt);
?>

<div class="bookings-container">
    <h2 class="page-title">My Bookings</h2>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Bookings</option>
                <option value="upcoming" <?php echo $status_filter === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                <option value="past" <?php echo $status_filter === 'past' ? 'selected' : ''; ?>>Past & Cancelled</option>
            </select>

            <select name="date" onchange="this.form.submit()">
                <option value="all" <?php echo $date_filter === 'all' ? 'selected' : ''; ?>>All Dates</option>
                <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
                <option value="week" <?php echo $date_filter === 'week' ? 'selected' : ''; ?>>Next 7 Days</option>
            </select>
        </form>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <?php if (mysqli_num_rows($bookings) > 0): ?>
        <div class="bookings-grid">
            <?php while ($booking = mysqli_fetch_assoc($bookings)):
                $status = getBookingStatus($booking);
                $can_cancel = canCancelBooking($booking);
                $total_amount = $booking['Price'] * $booking['Duration'];

                // Fetch payment details
                $payment_details = null;
                $payment_query = "SELECT * FROM Payment_details_tbl WHERE Booking_id = ?";
                $stmt = mysqli_prepare($conn, $payment_query);
                mysqli_stmt_bind_param($stmt, "i", $booking['Booking_id']);
                mysqli_stmt_execute($stmt);
                $payment_details = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                // Check for existing refund request
                $has_refund_request = false;
                if ($payment_details) {
                    $refund_check = mysqli_query(
                        $conn,
                        "SELECT * FROM refund_details_tbl WHERE Payment_id = " . intval($payment_details['Payment_id'])
                    );
                    $has_refund_request = mysqli_num_rows($refund_check) > 0;
                }

                // Get refund status
                $refund_status = null;
                if ($payment_details) {
                    $refund_status = getRefundStatus($conn, $payment_details['Payment_id']);
                }
            ?>
                <div class="booking-card <?php echo $status['class'] ?? ''; ?>">
                    <div class="booking-header">
                        <div class="header-left">
                            <h3><?php echo htmlspecialchars($booking['BName'] ?? 'N/A'); ?></h3>
                            <span class="booking-id">Booking ID: #<?php echo $booking['Booking_id'] ?? 'N/A'; ?></span>
                        </div>
                        <span class="booking-status <?php echo $status['class'] ?? ''; ?>">
                            <?php echo $status['text'] ?? 'Unknown'; ?>
                        </span>
                    </div>

                    <div class="booking-info">
                        <div class="info-row">
                            <div class="info-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <div class="info-content">
                                    <span class="label">Venue</span>
                                    <span class="value"><?php echo htmlspecialchars($booking['VName'] ?? 'N/A'); ?></span>
                                </div>
                            </div>
                            <div class="info-item">
                                <i class="far fa-calendar-alt"></i>
                                <div class="info-content">
                                    <span class="label">Date</span>
                                    <span class="value">
                                        <?php echo $booking['DateofBooking'] ?
                                            date('D, d M Y', strtotime($booking['DateofBooking'])) : 'N/A'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="info-row">
                            <div class="info-item">
                                <i class="far fa-clock"></i>
                                <div class="info-content">
                                    <span class="label">Time</span>
                                    <span class="value">
                                        <?php
                                        if ($booking && $booking['Start_Hour'] && $booking['End_hour']) {
                                            echo date('h:i A', strtotime($booking['Start_Hour'])) . ' - ' .
                                                date('h:i A', strtotime($booking['End_hour']));
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-hourglass-half"></i>
                                <div class="info-content">
                                    <span class="label">Duration</span>
                                    <span class="value"><?php echo $booking['Duration'] ?? 'N/A'; ?> Hour(s)</span>
                                </div>
                            </div>
                        </div>

                        <div class="price-section">
                            <div class="price-details">
                                <span class="price-label">Total Amount</span>
                                <span class="price-value">₹<?php echo number_format($total_amount); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="booking-actions">
                        <?php
                        // Check if booking has feedback
                        $feedback_query = "SELECT * FROM Feedback_details_tbl WHERE User_ID = ? AND Box_id = ?";
                        $stmt = mysqli_prepare($conn, $feedback_query);
                        mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $booking['Box_id']);
                        mysqli_stmt_execute($stmt);
                        $feedback_result = mysqli_stmt_get_result($stmt);
                        $has_feedback = mysqli_num_rows($feedback_result) > 0;

                        // Show feedback button for all bookings without feedback
                        if (!$has_feedback):
                        ?>
                            <button type="button" class="feedback-btn"
                                onclick="showFeedbackModal('<?php echo $booking['Box_id']; ?>')">
                                <i class="fas fa-star"></i> Rate & Review
                            </button>
                        <?php else:
                            // Fetch and display the existing feedback
                            $feedback_query = "SELECT * FROM Feedback_details_tbl 
                                              WHERE User_ID = ? AND Box_id = ?";
                            $stmt = mysqli_prepare($conn, $feedback_query);
                            mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $booking['Box_id']);
                            mysqli_stmt_execute($stmt);
                            $feedback = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                        ?>
                            <div class="feedback-submitted">
                                <span class="feedback-icon">
                                    <i class="fas fa-check-circle"></i>
                                </span>
                                <span class="feedback-text">
                                    Feedback Submitted
                                    <span class="rating-display">
                                        <?php
                                        // Display stars based on rating
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $feedback['Rating']) {
                                                echo '<i class="fas fa-star"></i>';
                                            } else {
                                                echo '<i class="far fa-star"></i>';
                                            }
                                        }
                                        ?>
                                    </span>
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if ($booking['Booking_status'] == 1): ?>
                            <?php if ($can_cancel): ?>
                                <button type="button" class="cancel-btn"
                                    onclick="showCancelModal('<?php echo $booking['Booking_id']; ?>', 
                                                    '<?php echo addslashes($booking['BName']); ?>', 
                                                    '<?php echo date('d M Y h:i A', strtotime($booking['DateofBooking'] . ' ' . $booking['Start_Hour'])); ?>')">
                                    <i class="fas fa-times"></i> Cancel Booking
                                </button>
                            <?php else: ?>
                                <span class="cannot-cancel">
                                    <i class="fas fa-clock"></i> Booking time has passed
                                </span>
                            <?php endif; ?>
                        <?php elseif ($booking['Booking_status'] == 0): ?>
                            <?php if ($payment_details): ?>
                                <?php
                                // Check for existing refund request with direct query
                                $refund_query = "SELECT Refund_status FROM refund_details_tbl WHERE Payment_id = ?";
                                $stmt = mysqli_prepare($conn, $refund_query);
                                mysqli_stmt_bind_param($stmt, "i", $payment_details['Payment_id']);
                                mysqli_stmt_execute($stmt);
                                $refund_result = mysqli_stmt_get_result($stmt);
                                $refund_data = mysqli_fetch_assoc($refund_result);
                                $refund_status = $refund_data ? $refund_data['Refund_status'] : null;

                                if (!$refund_status): 
                                ?>
                                    <button type="button" class="refund-btn" 
                                        onclick="showRefundModal('<?php echo $booking['Booking_id']; ?>', '<?php echo $payment_details['Payment_id']; ?>')">
                                        <i class="fas fa-undo"></i> Request Refund
                                    </button>
                                <?php elseif ($refund_status == 'Requested'): ?>
                                    <div class="refund-status-wrapper">
                                        <span class="refund-status pending">
                                            <i class="fas fa-clock"></i> Refund Request in Process
                                        </span>
                                    </div>
                                <?php elseif ($refund_status == 'Refunded'): ?>
                                    <div class="refund-status-wrapper">
                                        <span class="refund-status completed">
                                            <i class="fas fa-check-circle"></i> Refund Processed
                                        </span>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="refund-status-wrapper">
                                    <span class="refund-status error">
                                        <i class="fas fa-exclamation-circle"></i> No payment record found
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <a href="mybooking.php?download_pdf=1&booking_id=<?php echo $booking['Booking_id']; ?>" class="download-btn">
                            <i class="fas fa-download"></i> Download PDF
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>"
                        class="<?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="no-bookings">
            <i class="fas fa-calendar-times"></i>
            <?php if ($status_filter === 'past'): ?>
                <p>No past bookings found</p>
            <?php else: ?>
                <p>No bookings found</p>
                <a href="index.php" class="book-now-btn">Book Now</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Feedback Modal HTML -->
<div id="feedbackModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('feedbackModal')">&times;</span>
        <h2>Share Your Feedback</h2>
        <form method="POST" action="" id="feedbackForm">
            <input type="hidden" name="submit_feedback" value="1">
            <input type="hidden" name="box_id" id="feedback_box_id">
            <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">

            <div class="form-group">
                <label>Rating:</label>
                <div class="rating-stars">
                    <input type="radio" id="star1" name="rating" value="5" />
                    <label for="star1"></label>
                    <input type="radio" id="star2" name="rating" value="4" />
                    <label for="star2"></label>
                    <input type="radio" id="star3" name="rating" value="3" />
                    <label for="star3"></label>
                    <input type="radio" id="star4" name="rating" value="2" />
                    <label for="star4"></label>
                    <input type="radio" id="star5" name="rating" value="1" />
                    <label for="star5"></label>
                </div>
            </div>

            <div class="form-group">
                <label for="review">Your Feedback:</label>
                <textarea name="review" id="review" rows="4"
                    placeholder="Share your experience..."></textarea>
            </div>

            <div class="modal-buttons">
                <button type="submit" class="confirm-btn">
                    Submit Feedback
                </button>
                <button type="button" class="cancel-btn" onclick="closeModal('feedbackModal')">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add two separate modals -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('cancelModal')">&times;</span>
        <h2>Cancel Booking</h2>
        <div class="booking-summary">
            <div class="summary-row">
                <span>Booking ID:</span>
                <span id="cancel_summary_id"></span>
            </div>
            <div class="summary-row">
                <span>Box Name:</span>
                <span id="cancel_summary_box"></span>
            </div>
            <div class="summary-row">
                <span>Date & Time:</span>
                <span id="cancel_summary_datetime"></span>
            </div>
        </div>

        <div class="warning-notice">
            <p><i class="fas fa-exclamation-triangle"></i> Important Notice:</p>
            <ul>
                <li>This action cannot be undone.</li>
                <li>You can request a refund after cancellation.</li>
                <li>Refund amount may vary based on cancellation timing.</li>
            </ul>
        </div>

        <form method="POST" id="cancelForm">
            <input type="hidden" name="cancel_booking" value="1">
            <input type="hidden" name="booking_id" id="cancel_booking_id">

            <div class="modal-buttons">
                <button type="submit" class="confirm-btn">
                    Confirm Cancellation
                </button>
                <button type="button" class="cancel-btn" onclick="closeModal('cancelModal')">
                    Back
                </button>
            </div>
        </form>
    </div>
</div>

<div id="refundModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('refundModal')">&times;</span>
        <h2>Request Refund</h2>
        <form method="POST" id="refundForm">
            <input type="hidden" name="request_refund" value="1">
            <input type="hidden" name="booking_id" id="refund_booking_id">
            <input type="hidden" name="payment_id" id="refund_payment_id">

            <div class="form-group">
                <label for="refund_reason">Reason for Refund:</label>
                <select name="refund_reason" id="refund_reason" required>
                    <option value="">Select a reason</option>
                    <option value="Cancelled Booking">Cancelled Booking</option>
                    <option value="Schedule Change">Schedule Change</option>
                    <option value="Personal Emergency">Personal Emergency</option>
                    <option value="Other">Other Reason</option>
                </select>
            </div>

            <div class="form-group" id="other_reason_group" style="display: none;">
                <label for="other_reason">Please specify:</label>
                <textarea name="other_reason" id="other_reason" rows="3"></textarea>
            </div>

            <div class="info-notice">
                <p><i class="fas fa-info-circle"></i> Important Information:</p>
                <ul>
                    <li>Refund requests are typically processed within 3-5 business days.</li>
                </ul>
            </div>

            <div class="modal-buttons">
                <button type="submit" class="confirm-btn">
                    Submit Refund Request
                </button>
                <button type="button" class="cancel-btn" onclick="closeModal('refundModal')">
                    Back
                </button>
            </div>
        </form>
    </div>
</div>

<link rel="stylesheet" href="assets/css/mybooking.css">
<script src="assets/js/mybooking.js"></script>

<script>
// Function to show the cancel modal
function showCancelModal(bookingId, boxName, dateTime) {
    // Set values in the modal
    document.getElementById('cancel_booking_id').value = bookingId;
    document.getElementById('cancel_summary_id').textContent = bookingId;
    document.getElementById('cancel_summary_box').textContent = boxName;
    document.getElementById('cancel_summary_datetime').textContent = dateTime;
    
    // Show the modal
    document.getElementById('cancelModal').style.display = 'block';
}

// Function to close any modal
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Function to show the refund modal
function showRefundModal(bookingId, paymentId) {
    // Set values in the modal
    document.getElementById('refund_booking_id').value = bookingId;
    document.getElementById('refund_payment_id').value = paymentId;
    
    // Show the modal
    document.getElementById('refundModal').style.display = 'block';
}

// Handle the "Other" reason selection for refund
document.addEventListener('DOMContentLoaded', function() {
    const refundReasonSelect = document.getElementById('refund_reason');
    if (refundReasonSelect) {
        refundReasonSelect.addEventListener('change', function() {
            const otherReasonGroup = document.getElementById('other_reason_group');
            if (this.value === 'Other') {
                otherReasonGroup.style.display = 'block';
            } else {
                otherReasonGroup.style.display = 'none';
            }
        });
    }
});
</script>

<style>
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
    margin: 10% auto;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    width: 90%;
    max-width: 500px;
    position: relative;
    animation: modalFadeIn 0.3s;
}

@keyframes modalFadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
}

.close-modal {
    position: absolute;
    right: 15px;
    top: 10px;
    font-size: 24px;
    font-weight: bold;
    color: #aaa;
    cursor: pointer;
}

.close-modal:hover {
    color: #333;
}
</style>

<?php
include 'includes/footer.php';
?>