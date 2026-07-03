<?php
include '../includes/config.php';
include '../includes/functions.php';

if(!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Handle refund operations
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_refund'])) {
    $refund_id = intval($_POST['refund_id']);
    $action = $_POST['action']; // New parameter to determine approve/reject
    
    try {
        mysqli_begin_transaction($conn);
        
        // Get refund and payment details
        $query = "SELECT r.*, p.Payment_Amount, p.User_ID, p.Booking_id, p.Payment_Mode
                 FROM refund_details_tbl r
                 JOIN Payment_details_tbl p ON r.Payment_id = p.Payment_id
                 WHERE r.Refund_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $refund_id);
        mysqli_stmt_execute($stmt);
        $refund = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        if (!$refund) {
            throw new Exception("Invalid refund request.");
        }
        
        // Update refund status based on action
        $new_status = ($action === 'approve') ? 'Refunded' : 'Rejected';
        
        // Always use 100% refund when approved
        $refund_amount = ($action === 'approve') ? $refund['Payment_Amount'] : 0;
        
        // Generate transaction ID for approved refunds
        $transaction_id = null;
        if ($action === 'approve') {
            $transaction_id = 'REF' . time() . rand(1000, 9999);
        }
        
        $update_query = "UPDATE refund_details_tbl SET 
                        Refund_status = ?,
                        Refund_Amount = ?,
                        Refund_Datetime = CURRENT_TIMESTAMP,
                        R_Transaction_id = ?,
                        Refund_Mode = ?
                        WHERE Refund_id = ?";
                        
        $stmt = mysqli_prepare($conn, $update_query);
        
        // Set refund method to original payment method
        $refund_method = $refund['Payment_Mode'] ?? 'Card';
        
        mysqli_stmt_bind_param($stmt, "sdssi", 
            $new_status,
            $refund_amount,
            $transaction_id,
            $refund_method,
            $refund_id
        );
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to update refund status: " . mysqli_stmt_error($stmt));
        }
        
        // Update booking status only if refund is approved
        if ($action === 'approve') {
            $update_booking = "UPDATE Booking_details_tbl SET 
                             Booking_status = 0
                             WHERE Booking_id = ?";
            $stmt = mysqli_prepare($conn, $update_booking);
            mysqli_stmt_bind_param($stmt, "i", $refund['Booking_id']);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update booking status.");
            }
        }
        
        mysqli_commit($conn);
        $_SESSION['success_msg'] = "Refund has been " . strtolower($new_status) . " successfully!" . 
                                 ($transaction_id ? " Transaction ID: $transaction_id" : "");
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_msg'] = $e->getMessage();
    }
    
    header("Location: manage_refunds.php");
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
        b.BName LIKE '%$search%' OR 
        v.VName LIKE '%$search%' OR 
        CONCAT(u.Fname, ' ', u.Lname) LIKE '%$search%' OR
        r.Refund_reason LIKE '%$search%' OR
        r.R_Transaction_id LIKE '%$search%'
    )";
}

// Get total number of filtered records for pagination
$total_records_query = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM refund_details_tbl r
    JOIN Payment_details_tbl p ON r.Payment_id = p.Payment_id
    JOIN User_details_tbl u ON p.User_ID = u.User_ID
    JOIN Booking_details_tbl bd ON p.Booking_id = bd.Booking_id
    JOIN Box_details_tbl b ON bd.Box_id = b.Box_id
    JOIN Venue_details_tbl v ON b.Venue_id = v.Venue_id
    WHERE 1=1 $search_condition
");
$total_records = mysqli_fetch_assoc($total_records_query)['count'];
$total_pages = ceil($total_records / $records_per_page);

// Get total number of refunds (without search filter)
$total_refunds_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM refund_details_tbl");
$total_refunds = mysqli_fetch_assoc($total_refunds_query)['count'];

// Fetch refunds with pagination and search
$refunds_query = "SELECT r.*, u.Fname, u.Lname, u.Email, p.Payment_Amount, p.Payment_Mode,
                         b.BName, bd.DateofBooking, bd.Start_Hour, bd.End_hour, bd.Duration,
                         bd.Booking_status, v.VName
                  FROM refund_details_tbl r
                  JOIN Payment_details_tbl p ON r.Payment_id = p.Payment_id
                  JOIN User_details_tbl u ON p.User_ID = u.User_ID
                  JOIN Booking_details_tbl bd ON p.Booking_id = bd.Booking_id
                  JOIN Box_details_tbl b ON bd.Box_id = b.Box_id
                  JOIN Venue_details_tbl v ON b.Venue_id = v.Venue_id
                  WHERE 1=1 $search_condition
                  ORDER BY 
                    CASE 
                        WHEN r.Refund_status = 'Requested' THEN 0
                        WHEN r.Refund_status = 'Refunded' THEN 1
                        ELSE 2
                    END,
                    r.Refund_Datetime ASC
                  LIMIT $records_per_page OFFSET $offset";
$refunds = mysqli_query($conn, $refunds_query);

// Update the total count display
$refunds_count = $total_records;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Refunds - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_refunds.css">
    <script src="js/manage_refunds.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        <div class="admin-content">
            <h1>Manage Refunds</h1>
            <p class="total-count">Total Refunds: <?php echo $total_refunds; ?></p>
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

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success">
                    <?php 
                        echo $_SESSION['success_msg'];
                        unset($_SESSION['success_msg']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger">
                    <?php 
                        echo $_SESSION['error_msg'];
                        unset($_SESSION['error_msg']);
                    ?>
                </div>
            <?php endif; ?>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Box Name</th>
                        <th>Booking Date</th>
                        <th>Amount</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($refund = mysqli_fetch_assoc($refunds)): ?>
                        <tr class="refund-row">
                            <td><?php echo $refund['Refund_id']; ?></td>
                            <td>
                                <?php echo htmlspecialchars($refund['Fname'] . ' ' . $refund['Lname']); ?><br>
                                                            </td>
                            <td>
                                <?php echo htmlspecialchars($refund['BName']); ?><br>
                                <small><?php echo htmlspecialchars($refund['VName']); ?></small>
                            </td>
                            <td>
                                <?php echo date('d M Y', strtotime($refund['DateofBooking'])); ?><br>
                                <?php echo date('h:i A', strtotime($refund['Start_Hour'])) . ' - ' . 
                                           date('h:i A', strtotime($refund['End_hour'])); ?><br>
                                <small><?php echo $refund['Duration'] . ' hours'; ?></small>
                            </td>
                            <td>₹<?php echo number_format($refund['Payment_Amount'], 2); ?></td>
                            <td class="refund-reason"><?php echo htmlspecialchars($refund['Refund_reason']); ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower($refund['Refund_status']); ?>">
                                    <?php echo $refund['Refund_status']; ?>
                                </span>
                                <?php if(!empty($refund['Transaction_ID']) && $refund['Refund_status'] == 'Refunded'): ?>
                                <br><small class="transaction-id">
                                    TXN: <?php echo $refund['Transaction_ID']; ?>
                                </small>
                                <?php endif; ?>
                            </td>
                            <td class="action-buttons">
                                <div class="button-container">
                                    <?php if($refund['Refund_status'] == 'Requested'): ?>
                                        <button type="button" class="btn-process" onclick="showRefundModal(<?php echo $refund['Refund_id']; ?>, 'approve')">
                                            Approve
                                        </button>
                                        <button type="button" class="btn-reject" onclick="showRefundModal(<?php echo $refund['Refund_id']; ?>, 'reject')">
                                            Reject
                                        </button>
                                    <?php endif; ?>
                                </div>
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

    <!-- Process Refund Modal -->
    <div id="refundModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Process Refund</h2>
                <span class="close" onclick="closeModal('refundModal')">&times;</span>
            </div>
            <div class="modal-body">
                <p id="modalMessage">Are you sure you want to process this refund?</p>
                <form method="POST" action="">
                    <input type="hidden" name="refund_id" id="modal_refund_id">
                    <input type="hidden" name="update_refund" value="1">
                    <input type="hidden" name="action" id="modal_action">
                    
                    <div class="modal-buttons">
                        <button type="button" class="btn-secondary" onclick="closeModal('refundModal')">Cancel</button>
                        <button type="submit" class="btn-primary" id="modalConfirmButton">Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
// Show refund modal with appropriate messaging
function showRefundModal(refundId, action) {
    document.getElementById('modal_refund_id').value = refundId;
    document.getElementById('modal_action').value = action;
    
    if (action === 'approve') {
        document.getElementById('modalTitle').textContent = 'Approve Refund';
        document.getElementById('modalMessage').textContent = 'Are you sure you want to approve this refund?';
        document.getElementById('modalConfirmButton').textContent = 'Approve';
        document.getElementById('modalConfirmButton').className = 'btn-primary';
        document.getElementById('refundNoteText').style.display = 'block';
    } else {
        document.getElementById('modalTitle').textContent = 'Reject Refund';
        document.getElementById('modalMessage').textContent = 'Are you sure you want to reject this refund?';
        document.getElementById('modalConfirmButton').textContent = 'Reject';
        document.getElementById('modalConfirmButton').className = 'btn-danger';
        document.getElementById('refundNoteText').style.display = 'none';
    }
    
    document.getElementById('refundModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Search functionality
document.querySelector('.search-input').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('searchForm').submit();
    }
});
</script>

<style>
/* Remove any styles related to the details modal, keeping only what's needed */
.transaction-id {
    color: #666;
    font-size: 11px;
    display: block;
    margin-top: 3px;
}

#refundNoteText {
    background-color: #f8f9fa;
    padding: 10px;
    border-left: 3px solid #17a2b8;
    margin: 15px 0;
    font-size: 14px;
    color: #495057;
}

.info-text {
    font-style: italic;
    color: #495057;
}

.refunded {
    color: #28a745;
    font-weight: bold;
}

.requested {
    color: #ffc107;
    font-weight: bold;
}

.rejected {
    color: #dc3545;
    font-weight: bold;
}

.btn-danger {
    background-color: #dc3545;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
}

.btn-danger:hover {
    background-color: #c82333;
}
</style>

</body>
</html>