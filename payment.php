<?php
session_start();
include 'includes/config.php';
include 'includes/header.php';  

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if success parameter exists
if (!isset($_GET['success'])) {
    header('Location: index.php');
    exit();
}

if ($_GET['success'] === 'true') {
    // Check if required parameters are present
    if (!isset($_GET['box_id']) || !isset($_GET['booking_date']) || !isset($_GET['selected_time']) || 
        !isset($_GET['duration']) || !isset($_GET['box_price'])) {
        
        // Try to get data from session if GET parameters are missing
        if (isset($_SESSION['booking'])) {
            $booking = $_SESSION['booking'];
            $box_id = $booking['box_id'];
            $booking_date = $booking['booking_date'];
            $selected_time = $booking['selected_time'];
            $duration = $booking['duration'];
            $price = $booking['box_price'];
        } else {
            echo '<div class="error-message">Missing required booking information</div>';
            include 'includes/footer.php';
            exit();
        }
    } else {
        // Get booking details from GET parameters
        $box_id = intval($_GET['box_id']);
        $booking_date = $_GET['booking_date'];
        $selected_time = $_GET['selected_time'];
        $duration = intval($_GET['duration']);
        $price = floatval($_GET['box_price']);
    }

    // Store all values in variables
    $user_id = $_SESSION['user_id'];
    $end_time = date('H:i', strtotime($selected_time . ' + ' . $duration . ' hours'));
    $payment_reference = 'PAY-' . time() . '-' . $user_id;
    $payment_mode = 'NetBanking';
    $payment_status = 1;
    $booking_status = 1;

    // Start transaction
    mysqli_begin_transaction($conn);

    try {
        // First insert into Booking_details_tbl
        $booking_query = "INSERT INTO Booking_details_tbl (User_ID, Box_id, Current_DateTime, DateofBooking, Booking_status, Start_Hour, End_hour, Duration) 
                          VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $booking_query);
        
        // Set booking status
        $booking_status = 1;
        
        // We need 7 parameters (excluding NOW())
        mysqli_stmt_bind_param($stmt, "iisissi", 
            $user_id,        // User_ID (i)
            $box_id,         // Box_id (i)
            $booking_date,   // DateofBooking (s)
            $booking_status, // Booking_status (i)
            $selected_time,  // Start_Hour (s)
            $end_time,       // End_hour (s)
            $duration        // Duration (i)
        );
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to create booking: " . mysqli_stmt_error($stmt));
        }
        
        $booking_id = mysqli_insert_id($conn);
        
        // Insert into payment_details_tbl
        $payment_query = "INSERT INTO Payment_details_tbl (User_id, Booking_id, Transaction_id, Payment_mode, Payment_Amount, Payment_Datetime, Payment_Status) 
                         VALUES (?, ?, ?, ?, ?, NOW(), ?)";
        
        $payment_stmt = mysqli_prepare($conn, $payment_query);
        
        // Bind parameters using variables
        mysqli_stmt_bind_param($payment_stmt, "iissdi", 
            $user_id,
            $booking_id,
            $payment_reference,
            $payment_mode,
            $price,
            $payment_status
        );
        
        if (!mysqli_stmt_execute($payment_stmt)) {
            throw new Exception("Failed to record payment: " . mysqli_stmt_error($payment_stmt));
        }
        
        // Commit transaction
        mysqli_commit($conn);
        
        // Clear booking session
        unset($_SESSION['booking']);
        
        // Display simple success message with redirect link
        echo '<br><br><br><div class="success-message" style="background-color: #dff0d8; color: #3c763d; padding: 15px; margin: 20px; border: 1px solid #d6e9c6; border-radius: 4px; text-align: center;">
                <h2 style="margin-bottom: 15px;">Payment Successful!</h2>
                <a href="mybooking.php" style="display: inline-block; padding: 10px 20px; ">View My Bookings</a>
              </div><br><br><br>';
        
    } catch (Exception $e) {
        
    }
} else {
    // Payment failed or cancelled
    echo '<br><br><br><div class="success-message" style="background-color:rgb(233, 203, 203); color:rgb(255, 0, 0); padding: 15px; margin: 20px; border: 1px solid #d6e9c6; border-radius: 4px; text-align: center;">
                <h2 style="margin-bottom: 15px;">Payment Failed!</h2>
                <a href="mybooking.php" style="display: inline-block; padding: 10px 20px; ">View My Bookings</a>
              </div><br><br><br';
    unset($_SESSION['payment_error']);
}
include 'includes/footer.php';   

?>