<?php
include '../includes/config.php';
// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

// Check admin authentication
if (!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['toggle_status'])) {
    try {
        $user_id = intval($_POST['user_id']);
        $current_status = intval($_POST['current_status']);
        $new_status = $current_status ? 0 : 1; // Toggle between 0 and 1
        
        // Update the user status
        $update_query = "UPDATE User_details_tbl SET Acc_Status = ? WHERE User_ID = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "ii", $new_status, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success_msg'] = $new_status ? "User activated successfully!" : "User deactivated successfully!";
        } else {
            throw new Exception("Failed to update user status");
        }
        
    } catch (Exception $e) {
        $_SESSION['error_msg'] = $e->getMessage();
    }
    
    header("Location: manage_users.php");
    exit();
}

// Handle user update
if (isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $fname = mysqli_real_escape_string($conn, $_POST['fname']);
    $lname = mysqli_real_escape_string($conn, $_POST['lname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $mobile = mysqli_real_escape_string($conn, $_POST['mobile']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);

    $update_sql = "UPDATE User_details_tbl SET 
                   Fname = '$fname',
                   Lname = '$lname',
                   Email = '$email',
                   Mobile_No = '$mobile',
                   Gender = '$gender'
                   WHERE User_ID = $user_id";

    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['success_msg'] = "User details updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating user details!";
    }

    header("Location: manage_users.php");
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
        Fname LIKE '%$search%' OR 
        Lname LIKE '%$search%' OR 
        Email LIKE '%$search%' OR 
        Mobile_No LIKE '%$search%'
    )";
}

// Modified query to include search
$users_query = mysqli_query($conn, "
    SELECT * FROM User_details_tbl 
    WHERE IsAdmin = 0 
    $search_condition
    ORDER BY User_ID ASC
    LIMIT $records_per_page OFFSET $offset
");

// Get total number of filtered records for pagination
$total_records_query = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM User_details_tbl 
    WHERE IsAdmin = 0 
    $search_condition
");
$total_records = mysqli_fetch_assoc($total_records_query)['count'];
$total_pages = ceil($total_records / $records_per_page);

// Get total number of users (without search filter)
$total_users_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM User_details_tbl WHERE IsAdmin = 0");
$total_users = mysqli_fetch_assoc($total_users_query)['count'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <!-- <link rel="stylesheet" href="../assets/css/style.css"> -->
    <!-- <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet"> -->

    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_users.css">
    <script src="js/manage_users.js" defer></script>
</head>

<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        <div class="admin-content">
            <h1>Manage Users</h1>
            <p class="total-count">Total Users: <?php echo $total_records; ?></p>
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

            <!-- Success Message -->
            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="success-message">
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
                        <th>Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Gender</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($users_query)): ?>
                        <tr>
                            <td><?php echo $user['User_ID']; ?></td>
                            <td><?php echo htmlspecialchars($user['Fname'] . ' ' . $user['Lname']); ?></td>
                            <td><?php echo htmlspecialchars($user['Email']); ?></td>
                            <td><?php echo htmlspecialchars($user['Mobile_No']); ?></td>
                            <td><?php echo htmlspecialchars($user['Gender']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $user['Acc_Status'] ? 'Active' : 'inactive'; ?>">
                                    <?php echo $user['Acc_Status'] ? 'Active' : 'inactive'; ?>
                                </span>
                            </td>
                            <td class="action-buttons">
                                <div class="button-container">
                                    <button type="button" class="btn-action btn-edit" onclick='editUser(<?php echo json_encode($user); ?>)'>
                                        Edit
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['User_ID']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $user['Acc_Status']; ?>">
                                        <button type="submit" 
                                                name="toggle_status" 
                                                class="btn-action <?php echo $user['Acc_Status'] ? 'btn-deactivate' : 'btn-activate'; ?>"
                                                onclick="return confirm('Are you sure you want to <?php echo $user['Acc_Status'] ? 'deactivate' : 'activate'; ?> this user?');">
                                            <?php echo $user['Acc_Status'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <div class="pagination-container">
                        <?php if ($current_page > 1): ?>
                            <a href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                class="pagination-link">&laquo; First</a>
                            <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                class="pagination-link">Previous</a>
                        <?php endif; ?>

                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);

                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                class="pagination-link <?php echo $i === $current_page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($current_page < $total_pages): ?>
                            <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                class="pagination-link">Next</a>
                            <a href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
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

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content" style="max-width: 600px; width: 50%; margin: 5% auto;">
            <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            <h2 style="font-size: 20px; margin-bottom: 20px; color: #333;">Edit User</h2>
            <form method="POST" id="editUserForm">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Email</label>
                    <input type="email" name="email" id="edit_user_email" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background-color: #f5f5f5;" readonly>
                    <small style="color: #666; font-size: 12px;">Email cannot be changed</small>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">First Name</label>
                    <input type="text" name="fname" id="edit_user_fname" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Last Name</label>
                    <input type="text" name="lname" id="edit_user_lname" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Mobile Number</label>
                    <input type="tel" name="mobile" id="edit_user_mobile" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Gender</label>
                    <select name="gender" id="edit_user_gender" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <button type="submit" name="update_user" class="btn-primary" style="font-size: 14px; padding: 8px 20px;">Update User</button>
            </form>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        function editUser(user) {
            document.getElementById('edit_user_id').value = user.User_ID;
            document.getElementById('edit_user_email').value = user.Email;
            document.getElementById('edit_user_fname').value = user.Fname;
            document.getElementById('edit_user_lname').value = user.Lname;
            document.getElementById('edit_user_mobile').value = user.Mobile_No;
            document.getElementById('edit_user_gender').value = user.Gender;
            
            document.getElementById('editUserModal').style.display = 'block';
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.style.display = 'none';
        }

        // Close modal when clicking on X
        const closeButtons = document.getElementsByClassName('close');
        for (let button of closeButtons) {
            button.onclick = function() {
                closeModal('editUserModal');
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editUserModal');
            if (event.target === modal) {
                closeModal('editUserModal');
            }
        }

        // Form validation before submitting
        document.getElementById('editUserForm').addEventListener('submit', function(event) {
            const name = document.getElementById('edit_user_name').value.trim();
            const email = document.getElementById('edit_user_email').value.trim();
            const phone = document.getElementById('edit_user_phone').value.trim();
            const role = document.getElementById('edit_user_role').value;
            const password = document.getElementById('edit_user_password').value.trim();

            const emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            const phonePattern = /^[0-9]{10}$/;

            if (name === '' || role === '') {
                alert('First name, Last name, and Role are required fields!');
                event.preventDefault();
                return false;
            }

            if (!emailPattern.test(email)) {
                alert('Please enter a valid email address!');
                event.preventDefault();
                return false;
            }

            if (!phonePattern.test(phone)) {
                alert('Please enter a valid 10-digit mobile number!');
                event.preventDefault();
                return false;
            }

            return true; // If all validations pass
        });

        // Update the searchUsers function to use the actual form
        document.querySelector('.search-input').addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('searchForm').submit();
            }
        });
    </script>
</body>

</html>