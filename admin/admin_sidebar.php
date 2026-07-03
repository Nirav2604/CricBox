<div class="admin-sidebar">
    <!-- Logo Section -->
    <div class="admin-logo">
        <img src="../assets/images/cricboxlogo-removebg-preview.png" alt="Cricbox Logo" class="sidebar-logo">
    </div>

    <nav class="sidebar-nav">
        <ul>          
            <li>
                <a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/home1.png" alt="Dashboard Icon" class="sidebar-icon">
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="profile.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/admin.png" alt="Profile Icon" class="sidebar-icon">
                    <span>Profile</span>
                </a>
            </li>
            <li>
                <a href="manage_users.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/users.png" alt="Users Icon" class="sidebar-icon">
                    <span>Manage Users</span>
                </a>
            </li>
            <li>
                <a href="manage_venues.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_venues.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/skyscraper.png" alt="Venues Icon" class="sidebar-icon">
                    <span>Manage Venues</span>
                </a>
            </li>
            <li>
                <a href="manage_boxes.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_boxes.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/stadium.png" alt="Boxes Icon" class="sidebar-icon">
                    <span>Manage Boxes</span>
                </a>
            </li>
            <li>
                <a href="manage_bookings.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_bookings.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/booking.png" alt="Bookings Icon" class="sidebar-icon">
                    <span>Manage Bookings</span>
                </a>
            </li>
            <li>
                <a href="manage_payments.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_payments.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/revenue.png" alt="Payments Icon" class="sidebar-icon">
                    <span>Manage Payments</span>
                </a>
            </li>
            <li>
                <a href="manage_refunds.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_refunds.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/refund.png" alt="Refunds Icon" class="sidebar-icon">
                    <span>Manage Refunds</span>
                </a>
            </li>
            <li>
                <a href="manage_feedback.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_feedback.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/feedback.png" alt="Feedback Icon" class="sidebar-icon">
                    <span>Manage Feedback</span>
                </a>
            </li>
            <li>
                <a href="manage_reports.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_reports.php') ? 'active' : ''; ?>">
                <img src="../assets/images/icons/report.png" alt="Reports Icon" class="sidebar-icon">
                    <span>Reports</span>
                </a>
            </li>
            <li class="logout-item">
                <a href="../logout.php">
                <img src="../assets/images/icons/logout.png" alt="Logout Icon" class="sidebar-icon">
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
</div>

<!-- Mobile Menu Toggle -->
<div class="mobile-menu-toggle">
    <i class="fas fa-bars"></i>
</div>
<link rel="stylesheet" href="css/sidebar.css">