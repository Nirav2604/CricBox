<?php
include '../includes/config.php';
include '../includes/functions.php';

if(!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Initialize search variables
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$records_per_page = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $records_per_page;

// Build the search query
$search_condition = "";
if (!empty($search)) {
    $search_condition = " AND (
        u.Fname LIKE '%$search%' OR 
        u.Lname LIKE '%$search%' OR 
        bx.BName LIKE '%$search%' OR 
        v.VName LIKE '%$search%' OR 
        CONCAT(u.Fname, ' ', u.Lname) LIKE '%$search%' OR
        p.Transaction_id LIKE '%$search%'
    )";
}

// Get total number of filtered records for pagination
$total_records_query = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM Payment_details_tbl p
    JOIN User_details_tbl u ON p.User_ID = u.User_ID
    JOIN Booking_details_tbl b ON p.Booking_id = b.Booking_id
    JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
    JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
    WHERE 1=1 $search_condition
");
$total_records = mysqli_fetch_assoc($total_records_query)['count'];
$total_pages = ceil($total_records / $records_per_page);

// Get total number of payments (without search filter)
$total_payments_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM Payment_details_tbl");
$total_payments = mysqli_fetch_assoc($total_payments_query)['count'];

// Fetch payments with pagination and search
$payments_query = mysqli_query($conn, "
    SELECT p.*, u.Fname, u.Lname, b.DateofBooking, bx.BName, v.VName 
    FROM Payment_details_tbl p
    JOIN User_details_tbl u ON p.User_ID = u.User_ID
    JOIN Booking_details_tbl b ON p.Booking_id = b.Booking_id
    JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id
    JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
    WHERE 1=1 $search_condition
    ORDER BY p.Payment_Datetime ASC
    LIMIT $records_per_page OFFSET $offset
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_payments.css">
    <script src="js/manage_payments.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="admin-content">
            <h1>Manage Payments</h1>
            <p class="total-count">Total Payments: <?php echo mysqli_num_rows($payments_query); ?></p>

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

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Venue</th>
                        <th>Box</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Transaction ID</th>
                        <th>Payment Mode</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($payment = mysqli_fetch_assoc($payments_query)): ?>
                        <tr>
                            <td><?php echo $payment['Payment_id']; ?></td>
                            <td><?php echo $payment['Fname'] . ' ' . $payment['Lname']; ?></td>
                            <td><?php echo $payment['VName']; ?></td>
                            <td><?php echo $payment['BName']; ?></td>
                            <td><?php echo date('d M Y', strtotime($payment['DateofBooking'])); ?></td>
                            <td>₹<?php echo $payment['Payment_Amount']; ?></td>
                            <td><?php echo $payment['Transaction_id']; ?></td>
                            <td><?php echo $payment['Payment_mode']; ?></td>
                            <td>
                                <span class="status-badge <?php echo $payment['Payment_Status'] ? 'active' : 'cancelled'; ?>">
                                    <?php echo $payment['Payment_Status'] ? 'Completed' : 'Failed'; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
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