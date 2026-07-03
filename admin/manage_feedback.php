<?php
include '../includes/config.php';
include '../includes/functions.php';

if(!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_feedback'])) {
    $feedback_id = intval($_POST['delete_feedback_id']);
    
    // Prepare the delete query
    $delete_query = "DELETE FROM Feedback_details_tbl WHERE Feedback_id = $feedback_id";
    
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['success_msg'] = "Feedback deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting feedback: " . mysqli_error($conn);
    }

    // Redirect to the same page to refresh the feedback list
    header("Location: manage_feedback.php");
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
        f.Review LIKE '%$search%'
    )";
}

// Get total number of filtered records for pagination
$total_records_query = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM Feedback_details_tbl f
    JOIN User_details_tbl u ON f.User_ID = u.User_ID
    JOIN Box_details_tbl bx ON f.Box_id = bx.Box_id
    JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
    WHERE 1=1 $search_condition
");
$total_records = mysqli_fetch_assoc($total_records_query)['count'];
$total_pages = ceil($total_records / $records_per_page);

// Get total number of feedback (without search filter)
$total_feedback_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM Feedback_details_tbl");
$total_feedback = mysqli_fetch_assoc($total_feedback_query)['count'];

// Fetch feedback with pagination and search
$feedback_query = mysqli_query($conn, "
    SELECT f.*, u.Fname, u.Lname, bx.BName, v.VName 
    FROM Feedback_details_tbl f
    JOIN User_details_tbl u ON f.User_ID = u.User_ID
    JOIN Box_details_tbl bx ON f.Box_id = bx.Box_id
    JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id
    WHERE 1=1 $search_condition
    ORDER BY f.Feedback_datetime asc
    LIMIT $records_per_page OFFSET $offset
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_feedback.css">
    <script src="js/manage_feedback.js" defer></script>
    <style>
        .admin-header {
            background-color: #f8f9fa;
            padding: 20px;
            margin-bottom: 20px;
        }

        .admin-header h1 {
            font-size: 28px;
            margin-bottom: 15px;
            color: #333;
        }

        .header-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-info p {
            font-size: 18px;
            color: #333;
        }

        .search-input {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 20px;
            width: 250px;
            font-size: 14px;
            background-color: white;
        }

        .search-input::placeholder {
            color: #999;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="admin-content">
            <h1>Manage Feedback</h1>
            <p class="total-count">Total Feedback: <?php echo mysqli_num_rows($feedback_query); ?></p>
            <div class="search-box">
                <!-- Removed search functionality -->
            </div>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div id="success-message" class="success-message">
                    <?php echo $_SESSION['success_msg']; ?>
                </div>
                <?php unset($_SESSION['success_msg']); // Clear the message after displaying ?>
            <?php else: ?>
                <div id="success-message" class="success-message" style="display: none;"></div>
            <?php endif; ?>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Venue</th>
                        <th>Box</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($feedback = mysqli_fetch_assoc($feedback_query)): ?>
                        <tr>
                            <td><?php echo $feedback['Feedback_id']; ?></td>
                            <td><?php echo $feedback['Fname'] . ' ' . $feedback['Lname']; ?></td>
                            <td><?php echo $feedback['VName']; ?></td>
                            <td><?php echo $feedback['BName']; ?></td>
                            <td><?php echo $feedback['Rating']; ?>/5</td>
                            <td><?php echo $feedback['Review']; ?></td>
                            <td><?php echo date('d M Y', strtotime($feedback['Feedback_datetime'])); ?></td>
                            <td>
                                <form method="POST" action="manage_feedback.php" style="display:inline;">
                                    <input type="hidden" name="delete_feedback_id" value="<?php echo $feedback['Feedback_id']; ?>">
                                    <button type="submit" name="delete_feedback" id="btn-delete" onclick="return confirm('Are you sure you want to delete this feedback?');">Delete</button>
                                </form>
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