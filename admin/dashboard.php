<?php
include '../includes/config.php';

// Fetch Statistics
$stats = array();

// Total Venues
$query = "SELECT COUNT(*) as count FROM Venue_details_tbl";
$result = mysqli_query($conn, $query);
$stats['venues'] = mysqli_fetch_assoc($result)['count'];

// Total Boxes
$query = "SELECT COUNT(*) as count FROM Box_details_tbl";
$result = mysqli_query($conn, $query);
$stats['boxes'] = mysqli_fetch_assoc($result)['count'];

// Total Users
$query = "SELECT COUNT(*) as count FROM User_details_tbl WHERE IsAdmin = 0";
$result = mysqli_query($conn, $query);
$stats['users'] = mysqli_fetch_assoc($result)['count'];

// Total Bookings
$query = "SELECT COUNT(*) as count FROM Booking_details_tbl";
$result = mysqli_query($conn, $query);
$stats['bookings'] = mysqli_fetch_assoc($result)['count'];

// Total Revenue from all successful payments
$query = "SELECT SUM(Payment_Amount) as total_revenue 
          FROM Payment_details_tbl 
          WHERE Payment_status = 1";
$result = mysqli_query($conn, $query);
$stats['total_revenue'] = mysqli_fetch_assoc($result)['total_revenue'] ?? 0;

// Active Users (users who have made bookings in the last 30 days)
$query = "SELECT COUNT(DISTINCT b.User_ID) as active_users
          FROM Booking_details_tbl b
          JOIN Payment_details_tbl p ON b.Booking_id = p.Booking_id 
          WHERE p.Payment_Datetime >= DATE_SUB(NOW(), INTERVAL 30 DAY)
          AND p.Payment_status = 1
          AND b.Booking_status = 1";
$result = mysqli_query($conn, $query);
$stats['unique_customers'] = mysqli_fetch_assoc($result)['active_users'];

// Recent Bookings
$query = "SELECT b.*, u.Fname, u.Lname, bx.BName, v.VName 
          FROM Booking_details_tbl b 
          JOIN User_details_tbl u ON b.User_ID = u.User_ID 
          JOIN Box_details_tbl bx ON b.Box_id = bx.Box_id 
          JOIN Venue_details_tbl v ON bx.Venue_id = v.Venue_id 
          ORDER BY b.Current_DateTime DESC LIMIT 5";
$recent_bookings = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Box Cricket</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script src="js/dashboard.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>

        <div class="admin-content">
            <div class="admin-header">
                <h1>Dashboard</h1>
                
            </div>

            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon venues">
                    <img src="../assets/images/icons/venue2.png" alt="Users Icon" class="sidebar-icon">

                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['venues']; ?></h3>
                        <p>Total Venues</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon boxes">
                    <img src="../assets/images/icons/box2.png" alt="Users Icon" class="sidebar-icon">

                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['boxes']; ?></h3>
                        <p>Total Boxes</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon users">
                    <img src="../assets/images/icons/users1.png" alt="Users Icon" class="sidebar-icon">

                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['users']; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon bookings">
                    <img src="../assets/images/icons/booking1.png" alt="Users Icon" class="sidebar-icon">

                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['bookings']; ?></h3>
                        <p>Total Bookings</p>
                    </div>
                </div>


                <div class="stat-card">
                    <div class="stat-icon total-revenue">
                        <img src="../assets/images/icons/revenue.png" alt="Total Revenue Icon" class="sidebar-icon">
                    </div>
                    <div class="stat-details">
                        <h3>₹<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon unique-customers">
                        <img src="../assets/images/icons/users.png" alt="Unique Customers Icon" class="sidebar-icon">
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['unique_customers']; ?></h3>
                        <p>Active Users</p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-card recent-bookings">
                    <div class="card-header">
                        <h2>Recent Bookings</h2>
                        <a href="manage_bookings.php" class="view-all">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Venue - Box</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($booking = mysqli_fetch_assoc($recent_bookings)): ?>
                                <tr>
                                    <td><?php echo $booking['Booking_id']; ?></td>
                                    <td><?php echo $booking['Fname'] . ' ' . $booking['Lname']; ?></td>
                                    <td><?php echo $booking['VName'] . ' - ' . $booking['BName']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($booking['DateofBooking'])); ?></td>
                                    <td><?php echo $booking['Start_Hour'] . ' - ' . $booking['End_hour']; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $booking['Booking_status'] ? 'active' : 'cancelled'; ?>">
                                            <?php echo $booking['Booking_status'] ? 'Booked' : 'Cancelled'; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                
            </div>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
    <!-- Edit Box Modal
    <div id="editBoxModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editBoxModal')">&times;</span>
            <h2>Edit Box</h2>
            <form method="POST" id="editBoxForm" enctype="multipart/form-data">
                <input type="hidden" name="box_id" id="edit_box_id">
                <div class="form-group">
                    <label>Box Name</label>
                    <input type="text" name="name" id="edit_box_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_box_description" required></textarea>
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <input type="number" name="price" id="edit_box_price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Box Size</label>
                    <select id="edit_size_id" name="size_id" required>
                        <?php while ($size = mysqli_fetch_assoc($sizes_query)): ?>
                            <option value="<?php echo htmlspecialchars($size['Size_ID']); ?>">
                                <?php echo htmlspecialchars($size['Length'] . 'x' . $size['Width'] . 'x' . $size['Height']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Venue</label>
                    <select id="edit_venue_id" name="venue_id" required>
                        <?php while ($venue = mysqli_fetch_assoc($venues_query)): ?>
                            <option value="<?php echo htmlspecialchars($venue['Venue_id']); ?>">
                                <?php echo htmlspecialchars($venue['VName']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Box Image (optional)</label>
                    <input type="file" name="box_image" accept="image/*">
                </div>
                <button type="submit" name="update_box" class="btn-primary">Update Box</button>
            </form>
        </div>
    </div> -->
</body>
</html>