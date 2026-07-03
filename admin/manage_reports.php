<?php
session_start();
require_once '../includes/config.php';
// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../login.php");
    exit();
}

// Initialize variables
$report_type = isset($_POST['report_type']) ? $_POST['report_type'] : '';
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : date('Y-m-d');
$venue_id = isset($_POST['venue_id']) ? $_POST['venue_id'] : '';
$box_id = isset($_POST['box_id']) ? $_POST['box_id'] : '';
$status = isset($_POST['status']) ? $_POST['status'] : '';
$results = [];
$report_title = '';
$report_summary = '';

// Generate report if form is submitted
if (isset($_POST['generate_report'])) {
    switch ($report_type) {
        case 'bookings':
            generateBookingReport($conn, $start_date, $end_date, $venue_id, $box_id, $status);
            break;
        case 'revenue':
            generateRevenueReport($conn, $start_date, $end_date, $venue_id);
            break;
        case 'refunds':
            generateRefundReport($conn, $start_date, $end_date, $status);
            break;
        case 'feedback':
            generateFeedbackReport($conn, $start_date, $end_date, $venue_id, $box_id);
            break;
        case 'users':
            generateUserReport($conn, $start_date, $end_date, $status);
            break;
    }
}

// Function to generate booking report
function generateBookingReport($conn, $start_date, $end_date, $venue_id, $box_id, $status) {
    global $results, $report_title, $report_summary;
    
    $report_title = "Booking Report";
    
    // Simplified query to select only essential fields
    $query = "SELECT b.Booking_id, CONCAT(u.Fname, ' ', u.Lname) AS Customer, 
              v.VName AS Venue, bx.BName AS Box, 
              b.DateofBooking AS Date, CONCAT(b.Start_Hour, '-', b.End_hour) AS Time, 
              b.Duration, 
              CASE 
                WHEN b.Booking_status = 1 AND b.DateofBooking > CURDATE() THEN 'Upcoming'
                WHEN b.Booking_status = 1 AND b.DateofBooking <= CURDATE() THEN 'Completed'
                ELSE 'Cancelled'
              END AS Status,
              p.Payment_Amount AS Amount
              FROM Booking_details_tbl b
              JOIN User_details_tbl u ON b.User_ID = u.User_ID
              JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
              JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
              LEFT JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id
              WHERE b.DateofBooking BETWEEN ? AND ?";
    
    $params = [$start_date, $end_date];
    $types = "ss";
    
    if (!empty($venue_id)) {
        $query .= " AND v.Venue_id = ?";
        $params[] = $venue_id;
        $types .= "i";
    }
    
    if (!empty($box_id)) {
        $query .= " AND bx.Box_id = ?";
        $params[] = $box_id;
        $types .= "i";
    }
    
    if ($status !== '') {
        if ($status === 'Upcoming') {
            $query .= " AND b.Booking_status = 1 AND b.DateofBooking > CURDATE()";
        } else if ($status === 'Completed') {
            $query .= " AND b.Booking_status = 1 AND b.DateofBooking <= CURDATE()";
        } else if ($status === 'Cancelled') {
            $query .= " AND b.Booking_status = 0";
        }
    }
    
    $query .= " ORDER BY b.DateofBooking ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $results = [];
    $total_bookings = 0;
    $total_amount = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
        $total_bookings++;
        $total_amount += $row['Amount'];
    }
    
    $report_summary = "Total Bookings: $total_bookings | Total Amount: ₹" . number_format($total_amount, 2);
}

// Function to generate revenue report
function generateRevenueReport($conn, $start_date, $end_date, $venue_id) {
    global $results, $report_title, $report_summary;
    
    $report_title = "Revenue Report";
    
    $query = "SELECT v.VName AS Venue, bx.BName AS Box, 
              COUNT(p.Payment_id) as Transactions,
              SUM(p.Payment_Amount) as Revenue,
              AVG(p.Payment_Amount) as Average
              FROM Payment_details_tbl p
              JOIN Booking_details_tbl b ON p.Booking_id = b.Booking_id
              JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
              JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
              WHERE p.Payment_Datetime BETWEEN ? AND ?";
    
    $params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];
    $types = "ss";
    
    if (!empty($venue_id)) {
        $query .= " AND v.Venue_id = ?";
        $params[] = $venue_id;
        $types .= "i";
    }
    
    $query .= " GROUP BY v.VName, bx.BName ORDER BY Revenue ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $results = [];
    $total_revenue = 0;
    $total_transactions = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
        $total_revenue += $row['Revenue'];
        $total_transactions += $row['Transactions'];
    }
    
    $avg_transaction = $total_transactions > 0 ? $total_revenue / $total_transactions : 0;
    $report_summary = "Total Revenue: ₹" . number_format($total_revenue, 2) . " | Total Transactions: $total_transactions | Avg Transaction: ₹" . number_format($avg_transaction, 2);
}

// Function to generate refund report
function generateRefundReport($conn, $start_date, $end_date, $status) {
    global $results, $report_title, $report_summary;
    
    $report_title = "Refund Report";
    
    $query = "SELECT r.Refund_id, CONCAT(u.Fname, ' ', u.Lname) AS Customer, 
              v.VName AS Venue, bx.BName AS Box, 
              r.Refund_reason AS Reason, r.Refund_Amount AS Amount, 
              r.Refund_status AS Status, DATE(r.Refund_Datetime) AS Date
              FROM Refund_details_tbl r
              JOIN Payment_details_tbl p ON r.Payment_id = p.Payment_id
              JOIN Booking_details_tbl b ON p.Booking_id = b.Booking_id
              JOIN User_details_tbl u ON b.User_ID = u.User_ID
              JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
              JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
              WHERE r.Refund_Datetime BETWEEN ? AND ?";
    
    $params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];
    $types = "ss";
    
    if (!empty($status)) {
        $query .= " AND r.Refund_status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    $query .= " ORDER BY r.Refund_Datetime ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $results = [];
    $total_refunds = 0;
    $total_amount = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
        $total_refunds++;
        $total_amount += $row['Amount'];
    }
    
    $report_summary = "Total Refunds: $total_refunds | Total Amount: ₹" . number_format($total_amount, 2);
}

// Function to generate feedback report
function generateFeedbackReport($conn, $start_date, $end_date, $venue_id, $box_id) {
    global $results, $report_title, $report_summary;
    
    $report_title = "Feedback Report";
    $query = "SELECT f.Feedback_id, CONCAT(u.Fname, ' ', u.Lname) AS Customer, 
              v.VName AS Venue, bx.BName AS Box, 
              f.Rating, f.Review, DATE(f.Feedback_datetime) AS Date
              FROM Feedback_details_tbl f
              JOIN User_details_tbl u ON f.User_ID = u.User_ID
              JOIN Box_details_tbl bx ON f.Box_id = bx.Box_id
              JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
              WHERE f.Feedback_datetime BETWEEN ? AND ?";
    
    $params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];
    $types = "ss";
    
    if (!empty($venue_id)) {
        $query .= " AND v.Venue_id = ?";
        $params[] = $venue_id;
        $types .= "i";
    }
    
    if (!empty($box_id)) {
        $query .= " AND bx.Box_id = ?";
        $params[] = $box_id;
        $types .= "i";
    }
    
    $query .= " ORDER BY f.Feedback_datetime ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $results = [];
    $total_feedback = 0;
    $total_rating = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
        $total_feedback++;
        $total_rating += $row['Rating'];
    }
    
    $avg_rating = $total_feedback > 0 ? round($total_rating / $total_feedback, 1) : 0;
    $report_summary = "Total Feedback: $total_feedback | Average Rating: $avg_rating/5";
}

// Function to generate user report
function generateUserReport($conn, $start_date, $end_date, $status = '') {
    global $results, $report_title, $report_summary;
    
    $report_title = "User Activity Report";
    
    $query = "SELECT u.User_ID, CONCAT(u.Fname, ' ', u.Lname) AS Name, 
              u.Email, u.Mobile_No AS Phone, 
              COUNT(DISTINCT b.Booking_id) as Bookings,
              SUM(IFNULL(p.Payment_Amount, 0)) as Spent,
              MAX(b.DateofBooking) as LastBooking,
              CASE 
                WHEN u.Acc_Status = 1 THEN 'Active'
                ELSE 'Inactive'
              END AS Status
              FROM User_details_tbl u
              LEFT JOIN Booking_details_tbl b ON u.User_ID = b.User_ID AND b.DateofBooking BETWEEN ? AND ?
              LEFT JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id
              WHERE u.IsAdmin = 0";  // Only show regular users, not admins
    
    $params = [$start_date, $end_date];
    $types = "ss";
    
    if (!empty($status)) {
        if ($status === 'Active') {
            $query .= " AND u.Acc_Status = 1";
        } else if ($status === 'Inactive') {
            $query .= " AND u.Acc_Status = 0";
        }
    }
    
    $query .= " GROUP BY u.User_ID, u.Fname, u.Lname, u.Email, u.Mobile_No, u.Acc_Status ORDER BY User_ID ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $results = [];
    $total_users = 0;
    $total_bookings = 0;
    $total_spent = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
        $total_users++;
        $total_bookings += $row['Bookings'];
        $total_spent += $row['Spent'];
    }
    
    $avg_bookings = $total_users > 0 ? round($total_bookings / $total_users, 1) : 0;
    $report_summary = "Total Users: $total_users | Total Bookings: $total_bookings";
}

// Get venues for dropdown
$venues_query = "SELECT Venue_id, VName FROM Venue_details_tbl ORDER BY VName";
$venues_result = mysqli_query($conn, $venues_query);
$venues = [];
while ($row = mysqli_fetch_assoc($venues_result)) {
    $venues[] = $row;
}

// Get all boxes for initial dropdown
$boxes_query = "SELECT Box_id, BName, Venue_id FROM Box_details_tbl ORDER BY BName";
$boxes_result = mysqli_query($conn, $boxes_query);
$all_boxes = [];
while ($row = mysqli_fetch_assoc($boxes_result)) {
    $all_boxes[] = $row;
}

// Get boxes for the selected venue (if any)
$venue_boxes = [];
if (!empty($venue_id)) {
    foreach ($all_boxes as $box) {
        if ($box['Venue_id'] == $venue_id) {
            $venue_boxes[] = $box;
        }
    }
} else {
    $venue_boxes = $all_boxes;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Reports</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_reports.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script src="js/manage_reports.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        <div class="admin-content">
            <h1>Generate Reports</h1>
            
            <div class="report-form-container">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="report_type">Report Type:</label>
                            <select id="report_type" name="report_type" required>
                                <option value="" disabled <?php echo empty($report_type) ? 'selected' : ''; ?>>Select Report Type</option>
                                <option value="bookings" <?php echo $report_type == 'bookings' ? 'selected' : ''; ?>>Booking Report</option>
                                <option value="revenue" <?php echo $report_type == 'revenue' ? 'selected' : ''; ?>>Revenue Report</option>
                                <option value="refunds" <?php echo $report_type == 'refunds' ? 'selected' : ''; ?>>Refund Report</option>
                                <option value="feedback" <?php echo $report_type == 'feedback' ? 'selected' : ''; ?>>Feedback Report</option>
                                <option value="users" <?php echo $report_type == 'users' ? 'selected' : ''; ?>>User Activity Report</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row date-range">
                        <div class="form-group">
                            <label for="start_date">Start Date:</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date:</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                    </div>

                    <div id="filter-options" class="form-row">
                        <!-- Venue filter -->
                        <div class="form-group venue-filter">
                            <label for="venue_id">Venue:</label>
                            <select id="venue_id" name="venue_id">
                                <option value="">All Venues</option>
                                <?php foreach ($venues as $venue): ?>
                                    <option value="<?php echo $venue['Venue_id']; ?>" <?php echo $venue_id == $venue['Venue_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($venue['VName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Box filter -->
                        <div class="form-group box-filter">
                            <label for="box_id">Box:</label>
                            <select id="box_id" name="box_id">
                                <option value="">All Boxes</option>
                                <?php foreach ($venue_boxes as $box): ?>
                                    <option value="<?php echo $box['Box_id']; ?>" <?php echo $box_id == $box['Box_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($box['BName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Status filter -->
                        <div class="form-group status-filter">
                            <label for="status">Status:</label>
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                <!-- Dynamic status options will be populated by JavaScript -->
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="generate_report" id="btn-generate" class="btn-view">Generate Report</button>
                        <?php if (!empty($results)): ?>
                            <a href="download_report_pdf.php?report_type=<?php echo urlencode($report_type); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>&venue_id=<?php echo urlencode($venue_id); ?>&box_id=<?php echo urlencode($box_id); ?>&status=<?php echo urlencode($status); ?>&format=wrapped" class="btn-download">Download PDF</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if (!empty($results)): ?>
            <div class="report-results">
                <h2><?php echo htmlspecialchars($report_title); ?></h2>
                <div class="report-summary"><?php echo htmlspecialchars($report_summary); ?></div>
                
                <div class="table-responsive">
                    <table class="admin-table" id="reportTable">
                        <thead>
                            <tr>
                                <?php foreach (array_keys($results[0]) as $header): ?>
                                    <th><?php echo htmlspecialchars(str_replace('_', ' ', $header)); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <?php foreach ($row as $key => $value): ?>
                                        <td>
                                            <?php 
                                            if ($key == 'Amount' || $key == 'Revenue' || $key == 'Average' || $key == 'Spent') {
                                                echo '₹' . number_format($value, 2);
                                            } elseif ($key == 'Status') {
                                                $statusClass = strtolower($value);
                                                echo '<span class="status-badge ' . $statusClass . '">' . $value . '</span>';
                                            } elseif ($key == 'Review' && strlen($value) > 50) {
                                                echo htmlspecialchars(substr($value, 0, 50)) . '...';
                                            } else {
                                                echo htmlspecialchars($value);
                                            }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const reportType = document.getElementById('report_type');
            const venueFilter = document.querySelector('.venue-filter');
            const boxFilter = document.querySelector('.box-filter');
            const statusFilter = document.querySelector('.status-filter');
            const venueSelect = document.getElementById('venue_id');
            const boxSelect = document.getElementById('box_id');
            const statusSelect = document.getElementById('status');
            
            // Store all boxes data for filtering
            const allBoxes = <?php echo json_encode($all_boxes); ?>;
            
            function updateFilters() {
                const selectedReport = reportType.value;
                
                // Hide all filters first
                venueFilter.style.display = 'none';
                boxFilter.style.display = 'none';
                statusFilter.style.display = 'none';
                
                // Clear status options
                statusSelect.innerHTML = '<option value="">All Statuses</option>';
                
                // Show relevant filters based on report type
                switch (selectedReport) {
                    case 'bookings':
                        venueFilter.style.display = 'block';
                        boxFilter.style.display = 'block';
                        statusFilter.style.display = 'block';
                        
                        // Add booking status options
                        addStatusOption('Upcoming', 'Upcoming');
                        addStatusOption('Completed', 'Completed');
                        addStatusOption('Cancelled', 'Cancelled');
                        break;
                        
                    case 'revenue':
                        venueFilter.style.display = 'block';
                        break;
                        
                    case 'refunds':
                        statusFilter.style.display = 'block';
                        
                        // Add refund status options
                        addStatusOption('Requested', 'Requested');
                        addStatusOption('Refunded', 'Refunded');
                        addStatusOption('Rejected', 'Rejected');
                        break;
                        
                    case 'feedback':
                        venueFilter.style.display = 'block';
                        boxFilter.style.display = 'block';
                        break;
                        
                    case 'users':
                        statusFilter.style.display = 'block';
                        
                        // Add user status options
                        addStatusOption('Active', 'Active');
                        addStatusOption('Inactive', 'Inactive');
                        break;
                }
            }
            
            // Helper function to add status options
            function addStatusOption(value, text) {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = text;
                statusSelect.appendChild(option);
            }
            
            // Function to update box options based on selected venue
            function updateBoxOptions() {
                const selectedVenueId = venueSelect.value;
                
                // Clear current options
                boxSelect.innerHTML = '<option value="">All Boxes</option>';
                
                // If a venue is selected, filter boxes for that venue
                if (selectedVenueId) {
                    const filteredBoxes = allBoxes.filter(box => box.Venue_id == selectedVenueId);
                    
                    filteredBoxes.forEach(box => {
                        const option = document.createElement('option');
                        option.value = box.Box_id;
                        option.textContent = box.BName;
                        boxSelect.appendChild(option);
                    });
                } else {
                    // If no venue selected, show all boxes
                    allBoxes.forEach(box => {
                        const option = document.createElement('option');
                        option.value = box.Box_id;
                        option.textContent = box.BName;
                        boxSelect.appendChild(option);
                    });
                }
            }
            
            // Add event listeners
            reportType.addEventListener('change', updateFilters);
            venueSelect.addEventListener('change', updateBoxOptions);
            
            // Initialize filters on page load
            updateFilters();
        });
    </script>
</body>
</html>