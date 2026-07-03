<?php
session_start();
require_once '../includes/config.php';
// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../login.php");
    exit();
}

// Get report parameters from URL
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$venue_id = isset($_GET['venue_id']) ? $_GET['venue_id'] : '';
$box_id = isset($_GET['box_id']) ? $_GET['box_id'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Initialize variables
$results = [];
$report_title = '';
$report_summary = '';

// Generate the report based on type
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
    default:
        header("Location: manage_reports.php");
        exit();
}

// Include the report generation functions
// Note: These are the same functions from manage_reports.php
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
              WHERE b.DateofBooking BETWEEN ? AND ?"; // Ensure WHERE clause is intact
    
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
    
    $query .= " ORDER BY b.Booking_id ASC"; // Order by Booking_id ascending
    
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
    
    $report_summary = "Total Bookings: $total_bookings | Total Amount: Rs. " . number_format($total_amount, 2);
}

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
              WHERE p.Payment_Datetime BETWEEN ? AND ?
              GROUP BY v.VName, bx.BName 
              ORDER BY v.VName ASC, bx.BName ASC"; // Order by Venue and Box ascending
    
    $params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];
    $types = "ss";
    
    if (!empty($venue_id)) {
        $query .= " AND v.Venue_id = ?";
        $params[] = $venue_id;
        $types .= "i";
    }
    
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
    
    $report_summary = "Total Revenue: Rs. " . number_format($total_revenue, 2) . " | Total Transactions: $total_transactions";
}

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
              WHERE r.Refund_Datetime BETWEEN ? AND ?
              ORDER BY r.Refund_id ASC"; // Order by Refund_id ascending
    
    $params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];
    $types = "ss";
    
    if (!empty($status)) {
        $query .= " AND r.Refund_status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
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
    
    $report_summary = "Total Refunds: $total_refunds | Total Amount: Rs. " . number_format($total_amount, 2);
}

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
              WHERE f.Feedback_datetime BETWEEN ? AND ?"; // Ensure WHERE clause is intact
    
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
    
    $query .= " ORDER BY f.Feedback_id ASC"; // Order by Feedback_id ascending
    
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
    
    $query .= " GROUP BY u.User_ID, u.Fname, u.Lname, u.Email, u.Mobile_No, u.Acc_Status ORDER BY u.User_ID ASC"; // Order by User_ID ascending
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $results = [];
    $total_users = 0;
    $total_bookings = 0;
    $total_spent = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        // Ensure NULL values are converted to appropriate display values
        $row['Spent'] = $row['Spent'] ?: 0;
        $row['LastBooking'] = $row['LastBooking'] ?: 'No bookings';
        
        $results[] = $row;
        $total_users++;
        $total_bookings += $row['Bookings'];
        $total_spent += $row['Spent'];
    }
    
    $avg_bookings = $total_users > 0 ? round($total_bookings / $total_users, 1) : 0;
    $report_summary = "Total Users: $total_users | Total Bookings: $total_bookings";
}

// Now generate the PDF
if (!empty($results)) {
    // Include FPDF library
    require('../includes/fpdf186/fpdf.php');
    
    class PDF extends FPDF {
        // Simplified version that estimates height without creating new pages
        function EstimateMultiCellHeight($w, $h, $txt) {
            // Estimate number of lines based on text length and width
            if (empty($txt)) return $h;
            
            // Approx chars per line (adjust based on your font)
            $avgCharWidth = 5.2; // in points at font size 9
            $charsPerLine = floor($w / ($avgCharWidth * 0.5));
            
            // Count lines including newlines in text
            $lines = 0;
            if ($charsPerLine > 0) {
                // Split by newlines first
                $textLines = explode("\n", $txt);
                foreach ($textLines as $line) {
                    // Add estimated lines for each paragraph
                    $lines += max(1, ceil(strlen($line) / $charsPerLine));
                }
            }
            
            return max($h, $h * $lines);
        }
    }
    
    // Create new PDF document with extended class
    $pdf = new PDF('L'); // Landscape orientation for reports
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 15); // Set auto page break with 15mm margin
    
    // Add logo if it exists
    if (file_exists('../assets/images/logo.png')) {
        $pdf->Image('../assets/images/logo.png', 10, 10, 50);
    }
    
    // Move down after logo
    $pdf->Ln(30);
    
    // Set font
    $pdf->SetFont('Arial', 'B', 16);
    
    // Title
    $pdf->Cell(0, 10, 'Cricbox - ' . $report_title, 0, 1, 'C');
    
    // Date range
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Period: ' . date('F j, Y', strtotime($start_date)) . ' to ' . date('F j, Y', strtotime($end_date)), 0, 1, 'C');
    // Add generation time
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Report Generated on: ' . date('F j, Y, g:i A'), 0, 1, 'C');
    

    // Add summary
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, $report_summary, 0, 1, 'C');
    $pdf->Line(10, $pdf->GetY(), 280, $pdf->GetY());
    $pdf->Ln(5);
    
    
    // Table header
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(230, 230, 230);
    
    // Get column headers
    $headers = array_keys($results[0]);
    
    // Define custom column widths based on report type
    $columnWidths = [];
    
    // Set column widths based on report type for more precise control
    if ($report_type == 'bookings') {
        $columnWidths = [
            'Booking_id' => 20,
            'Customer' => 40, 
            'Venue' => 40,
            'Box' => 30,
            'Date' => 25,
            'Time' => 20,
            'Duration' => 18,
            'Status' => 22,
            'Amount' => 25
        ];
    } 
    else if ($report_type == 'revenue') {
        $columnWidths = [
            'Venue' => 90,
            'Box' => 70,
            'Transactions' => 35,
            'Revenue' => 35,
            'Average' => 35
        ];
    } 
    else if ($report_type == 'refunds') {
        $columnWidths = [
            'Refund_id' => 20,
            'Customer' => 40,
            'Venue' => 35,
            'Box' => 30,
            'Reason' => 60,
            'Amount' => 25,
            'Status' => 25,
            'Date' => 25
        ];
    } 
    else if ($report_type == 'feedback') {
        $columnWidths = [
            'Feedback_id' => 20,
            'Customer' => 40,
            'Venue' => 40,
            'Box' => 30,
            'Rating' => 15,
            'Review' => 95,
            'Date' => 25
        ];
    } 
    else if ($report_type == 'users') {
        $columnWidths = [
            'User_ID' => 15,
            'Name' => 40,
            'Email' => 60,
            'Phone' => 30,
            'Bookings' => 22,
            'Spent' => 25,
            'LastBooking' => 35,
            'Status' => 20
        ];
    }
    
    // Make sure all columns have a width defined
    foreach ($headers as $header) {
        if (!isset($columnWidths[$header])) {
            $columnWidths[$header] = 30; // Default width
        }
    }
    
    // Calculate total width and adjust if necessary
    $totalWidth = array_sum($columnWidths);
    $availableWidth = 277; // Landscape A4 width (297mm) minus margins
    
    // Scale column widths if they exceed available width
    if ($totalWidth > $availableWidth) {
        $scaling = $availableWidth / $totalWidth;
        foreach ($columnWidths as $header => $width) {
            $columnWidths[$header] = $width * $scaling;
        }
    }
    
    // Print headers
    foreach ($headers as $header) {
        $display_header = str_replace('_', ' ', $header);
        $pdf->Cell($columnWidths[$header], 10, $display_header, 1, 0, 'C', 1);
    }
    $pdf->Ln();
    
    // Table data
    $pdf->SetFont('Arial', '', 9);
    
    // Process rows
    foreach ($results as $row) {
        // First pass: calculate max row height needed
        $maxRowHeight = 7; // Default minimum row height
        
        foreach ($headers as $header) {
            $value = $row[$header];
            
            // Format values based on type
            if ($header == 'Amount' || $header == 'Revenue' || $header == 'Average' || $header == 'Spent') {
                $value = 'Rs. ' . number_format($value, 2);
            } elseif ($header == 'Review' && strlen($value) > 150) {
                // Truncate very long reviews to prevent excessive row heights
                $value = substr($value, 0, 150) . '...';
            } elseif ($header == 'LastBooking' && $value == 'No bookings') {
                // No formatting needed for this placeholder
            } elseif ($header == 'LastBooking' && !empty($value)) {
                // Format date
                $value = date('Y-m-d', strtotime($value));
            }
            
            // Save the formatted value
            $row[$header] = $value;
            
            // Estimate cell height based on content
            $cellHeight = $pdf->EstimateMultiCellHeight($columnWidths[$header], 5, $value);
            
            // Adjust max row height based on content
            $maxRowHeight = max($maxRowHeight, $cellHeight);
        }
        
        // Limit maximum row height to prevent excessive spacing
        if ($report_type == 'feedback') {
            $maxRowHeight = min($maxRowHeight, 30); // Limit height for feedback rows
        } else {
            $maxRowHeight = min($maxRowHeight, 20); // Limit height for other reports
        }
        
        // Draw row with calculated height
        $startY = $pdf->GetY();
        
        // First draw all cell borders with the calculated height
        $currentX = $pdf->GetX();
        foreach ($headers as $header) {
            $pdf->Cell($columnWidths[$header], $maxRowHeight, '', 1, 0);
            $currentX += $columnWidths[$header];
        }
        $pdf->Ln(0); // Move back to the start of the row
        $pdf->SetY($startY);
        
        // Now add the content to each cell
        foreach ($headers as $header) {
            $value = $row[$header];
            $currentX = $pdf->GetX();
            
            // For short text, use Cell with alignment
            if (strlen($value) < ($columnWidths[$header] * 0.15)) {
                // Vertically center the text
                $pdf->SetXY($currentX, $startY + ($maxRowHeight/2) - 2.5);
                
                // Use text alignment based on content type
                $align = 'C';
                if (is_numeric(str_replace(['Rs. ', ','], '', $value))) {
                    $align = 'R'; // Right align numbers
                }
                
                $pdf->Cell($columnWidths[$header], 5, $value, 0, 0, $align);
            } else {
                // For longer text, use MultiCell with a small top margin
                $pdf->SetXY($currentX, $startY + 1);
                $pdf->MultiCell($columnWidths[$header], 4, $value, 0, 'C');
            }
            
            // Move to next cell position
            $pdf->SetXY($currentX + $columnWidths[$header], $startY);
        }
        
        // Move to the next row
        $pdf->SetY($startY + $maxRowHeight);
        
        // Check if we need a page break (if less than 20mm space left)
        if ($pdf->GetY() > 180) {
            $pdf->AddPage();
            
            // Re-print headers on new page
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->SetFillColor(230, 230, 230);
            
            foreach ($headers as $header) {
                $display_header = str_replace('_', ' ', $header);
                $pdf->Cell($columnWidths[$header], 10, $display_header, 1, 0, 'C', 1);
            }
            $pdf->Ln();
            $pdf->SetFont('Arial', '', 9);
        }
    }
    
    // Output PDF
    $pdf->Output($report_title . '.pdf', 'D');
    exit();
} else {
    // If no results, redirect back to the reports page
    $_SESSION['error_message'] = "No data available for the selected report criteria.";
    header("Location: manage_reports.php");
    exit();
}
?> 