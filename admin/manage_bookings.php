<?php
include '../includes/config.php';
include '../includes/functions.php';

if(!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Add this at the top of the file after session_start()
if (!isset($_SESSION)) {
    session_start();
}

// Handle booking status update
if(isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = intval($_POST['new_status']);
    
    // Update the booking status in the database
    mysqli_query($conn, "UPDATE Booking_details_tbl SET Booking_status = $new_status WHERE Booking_id = $booking_id");
    
    // Redirect back to manage bookings page
    header("Location: manage_bookings.php");
    exit();
}

// Handle view details
$viewing_details = false;
$booking_details = null;
if(isset($_GET['view_booking'])) {
    $viewing_details = true;
    $booking_id = intval($_GET['view_booking']);
    $details_query = mysqli_query($conn, "
        SELECT b.*, u.Fname, u.Lname, bx.BName, v.VName 
        FROM Booking_details_tbl b
        JOIN User_details_tbl u ON b.User_ID = u.User_ID
        JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
        JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
        WHERE b.Booking_id = $booking_id
    ");
    $booking_details = mysqli_fetch_assoc($details_query);
}

// Initialize search variables
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$records_per_page = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $records_per_page;

// Build the search query
$search_condition = "";
if (!empty($search)) {
    // Convert date formats if the search term looks like a date
    $date_search = date('Y-m-d', strtotime($search));
    $is_valid_date = $date_search !== '1970-01-01' && $date_search !== false;
    
    $search_condition = " AND (
        u.Fname LIKE '%$search%' OR 
        u.Lname LIKE '%$search%' OR 
        bx.BName LIKE '%$search%' OR 
        v.VName LIKE '%$search%' OR 
        CONCAT(u.Fname, ' ', u.Lname) LIKE '%$search%'";
    
    // Add date search condition if valid date
    if ($is_valid_date) {
        $search_condition .= " OR b.DateofBooking = '$date_search'";
    }
    
    $search_condition .= ")";
}

// Get total number of filtered records for pagination
$total_records_query = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM Booking_details_tbl b
    JOIN User_details_tbl u ON b.User_ID = u.User_ID
    JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
    JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
    WHERE 1=1 $search_condition
");
$total_records = mysqli_fetch_assoc($total_records_query)['count'];
$total_pages = ceil($total_records / $records_per_page);

// Get total number of bookings (without search filter)
$total_bookings_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM Booking_details_tbl");
$total_bookings = mysqli_fetch_assoc($total_bookings_query)['count'];

// Remove the update query that was trying to set b.Amount
// And keep only the select query

$bookings_query = mysqli_query($conn, "
    SELECT b.Booking_id, b.User_ID, b.Box_id, b.DateofBooking, b.Booking_status, 
           b.Start_Hour, b.End_hour, b.Duration,
           p.Payment_Amount as Amount,
           u.Fname, u.Lname, u.Email, 
           bx.BName, v.VName 
    FROM Booking_details_tbl b
    JOIN User_details_tbl u ON b.User_ID = u.User_ID
    JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
    JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
    LEFT JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id
    WHERE 1=1 $search_condition
    ORDER BY b.Booking_id ASC
    LIMIT $records_per_page OFFSET $offset
");

// Update the cancel booking handler
if(isset($_POST['cancel_booking']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Update booking status
        $update_sql = "UPDATE Booking_details_tbl SET Booking_status = 0 WHERE Booking_id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        mysqli_stmt_execute($stmt);
        
        // Get payment details
        $payment_sql = "SELECT Payment_id, Payment_Amount FROM Payment_details_tbl WHERE Booking_id = ?";
        $stmt = mysqli_prepare($conn, $payment_sql);
        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        mysqli_stmt_execute($stmt);
        $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        // Create refund entry if payment exists
        if($payment) {
            $refund_sql = "INSERT INTO refund_details_tbl (Payment_id, Refund_reason, Refund_Amount, Refund_status, Refund_DateTime) 
                          VALUES (?, 'Booking Cancelled by Admin', ?, 'Requested', NOW())";
            $stmt = mysqli_prepare($conn, $refund_sql);
            mysqli_stmt_bind_param($stmt, "id", $payment['Payment_id'], $payment['Payment_Amount']);
            mysqli_stmt_execute($stmt);
        }
        
        mysqli_commit($conn);
        $_SESSION['success_message'] = "Booking cancelled successfully!";
        
    } catch(Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = $e->getMessage();
    }
    
    header("Location: manage_bookings.php");
    exit();
}

// Process PDF download request
if (isset($_GET['download_pdf']) && isset($_GET['booking_id'])) {
    $booking_id = intval($_GET['booking_id']);
    
    // Fetch booking details with all necessary information
    $query = "SELECT b.*, p.Payment_id, p.Payment_Amount, p.Payment_Datetime, p.Payment_Status, 
              u.Fname, u.Lname, u.Email, u.Mobile_No,
              box.BName, box.Description, v.VName, v.Address
              FROM Booking_details_tbl b 
              JOIN User_details_tbl u ON b.User_ID = u.User_ID
              JOIN Box_details_tbl box ON b.Box_id = box.Box_id 
              JOIN Venue_details_tbl v ON box.Venue_id = v.Venue_id
              LEFT JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id
              WHERE b.Booking_id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $booking = mysqli_fetch_assoc($result);
    
    if ($booking) {
        // Include FPDF library
        require('../includes/fpdf186/fpdf.php');
        
        // Create new PDF document
        $pdf = new FPDF();
        $pdf->AddPage();
        
        // Add logo
        $pdf->Image('../assets/images/logo.png', 10, 10, 50);
        
        // Move down after logo
        $pdf->Ln(30);
        
        // Set font
        $pdf->SetFont('Arial', 'B', 16);
        
        // Title
        $pdf->Cell(0, 10, 'Cricbox - Booking Details', 0, 1, 'C');
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(10);
        
        // Customer Information
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, 'Customer Information', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(60, 8, 'Name:', 0);
        $pdf->Cell(0, 8, $booking['Fname'] . ' ' . $booking['Lname'], 0, 1);
        $pdf->Cell(60, 8, 'Email:', 0);
        $pdf->Cell(0, 8, $booking['Email'], 0, 1);
        $pdf->Cell(60, 8, 'Mobile:', 0);
        $pdf->Cell(0, 8, $booking['Mobile_No'], 0, 1);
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
        $pdf->Cell(0, 8, $booking['Booking_status'] ? 'Confirmed' : 'Cancelled', 0, 1);
        $pdf->Ln(5);
        
        // Payment Information
        if ($booking['Payment_Amount']) {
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
        }
        
        // Output PDF
        $pdf->Output('booking_' . $booking_id . '.pdf', 'D');
        exit;
    }
    
    $_SESSION['error_message'] = "Unable to generate PDF for this booking.";
    header('Location: manage_bookings.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_bookings.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script src="js/manage_bookings.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        <div class="admin-content">
            <h1>Manage Bookings</h1>
            <p class="total-count">Total Bookings: <?php echo $total_bookings; ?></p>
            <div class="search-box">
                <form method="GET" action="" id="searchForm">
                    <input type="text" name="search" class="search-input" placeholder="Search..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    <button type="submit" class="search-button">Search</button>
                </form>
            </div>

            <?php if (!empty($search)): ?>
                <div class="search-results-info">
                    Found <?php echo $total_records; ?> results for "<?php echo htmlspecialchars($search); ?>"
                    <a href="<?php echo basename($_SERVER['PHP_SELF']); ?>" class="clear-search">Clear search</a>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php 
                        echo $_SESSION['success_message']; 
                        unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <?php 
                        echo $_SESSION['error_message']; 
                        unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Venue</th>
                        <th>Box</th>
                        <th>Date</th>

                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($booking = mysqli_fetch_assoc($bookings_query)): ?>
                        <tr>
                            <td><?php echo $booking['Booking_id']; ?></td>
                            <td><?php echo $booking['Fname'] . ' ' . $booking['Lname']; ?></td>
                            <td><?php echo $booking['VName']; ?></td>
                            <td><?php echo $booking['BName']; ?></td>
                            <td><?php echo $booking['DateofBooking']; ?></td>
                            
                            <td>
                                <span class="status-badge <?php echo $booking['Booking_status'] ? 'active' : 'cancelled'; ?>">
                                    <?php echo $booking['Booking_status'] ? 'Confirmed' : 'Cancelled'; ?>
                                </span>
                            </td>
                            <td class="action-buttons">
                                <div class="button-container">
                                    <form method="GET" style="display: inline;">
                                        <input type="hidden" name="view_booking" value="<?php echo $booking['Booking_id']; ?>">
                                        <button type="submit" class="btn-view">View</button>
                                    </form>
                                    
                                    <?php if($booking['Booking_status']): ?>
                                        <form action="" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                            <input type="hidden" name="cancel_booking" value="1">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['Booking_id']; ?>">
                                            <button type="submit" class="btn-cancel">Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <a href="manage_bookings.php?download_pdf=1&booking_id=<?php echo $booking['Booking_id']; ?>" 
                                       class="btn-download">
                                        <i class="fas fa-download"></i> PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <?php if($viewing_details && $booking_details): ?>
            <div id="bookingDetailsModal" class="modal" style="display: block;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Booking Details</h2>
                        <a href="manage_bookings.php<?php 
                            echo !empty($search) ? '?search='.urlencode($search) : ''; 
                            echo isset($_GET['page']) ? (!empty($search) ? '&' : '?') . 'page='.$_GET['page'] : ''; 
                            ?>" class="close">&times;</a>
                    </div>
                    <div class="booking-details">
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Booking ID:</div>
                            <div class="booking-detail-value"><?php echo $booking_details['Booking_id']; ?></div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Customer Name:</div>
                            <div class="booking-detail-value">
                                <?php echo htmlspecialchars($booking_details['Fname'] . ' ' . $booking_details['Lname']); ?>
                            </div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Venue:</div>
                            <div class="booking-detail-value"><?php echo htmlspecialchars($booking_details['VName']); ?></div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Box:</div>
                            <div class="booking-detail-value"><?php echo htmlspecialchars($booking_details['BName']); ?></div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Date:</div>
                            <div class="booking-detail-value"><?php echo htmlspecialchars($booking_details['DateofBooking']); ?></div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Time:</div>
                            <div class="booking-detail-value">
                                <?php echo htmlspecialchars($booking_details['Start_Hour'] . ' - ' . $booking_details['End_hour']); ?>
                            </div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Duration:</div>
                            <div class="booking-detail-value"><?php echo htmlspecialchars($booking_details['Duration']); ?> hours</div>
                        </div>
                        <div class="booking-detail-row">
                            <div class="booking-detail-label">Status:</div>
                            <div class="booking-detail-value">
                                <span class="status-badge <?php echo $booking_details['Booking_status'] ? 'active' : 'cancelled'; ?>">
                                    <?php echo $booking_details['Booking_status'] ? 'Confirmed' : 'Cancelled'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="pagination">
                <?php if($total_pages > 1): ?>
                    <div class="pagination-container">
                        <?php if($current_page > 1): ?>
                            <a href="?page=1<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                               class="pagination-link">&laquo; First</a>
                            <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                               class="pagination-link">Previous</a>
                        <?php endif; ?>

                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);

                        for($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                               class="pagination-link <?php echo $i === $current_page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if($current_page < $total_pages): ?>
                            <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                               class="pagination-link">Next</a>
                            <a href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                               class="pagination-link">Last &raquo;</a>
                        <?php endif; ?>
                    </div>
                    <div class="pagination-info">
                        Page <?php echo $current_page; ?> of <?php echo $total_pages; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Search functionality
        document.querySelector('.search-input').addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('searchForm').submit();
            }
        });
    </script>
</body>
</html>