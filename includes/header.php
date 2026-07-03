<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fetch user data if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    include_once 'config.php'; // Make sure this path is correct
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM User_details_tbl WHERE User_ID = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
}

$current_page = basename($_SERVER['PHP_SELF']); // Get the current page name
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Box Cricket</title>
    
    <!-- CSS Files -->
   <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/venue.css">
    <style>

        .main-header .header-container .logo img{
            width: 200px;
            height: 100px;
        }

    </style>

</head>
<body>
    <header class="main-header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <img src="assets/images/logo.png" alt="Box Cricket">
            </a>

            <div class="menu-toggle">
                <i class="fas fa-bars"></i>
            </div>

            <nav class="main-nav">
                <ul>
                    <li><a href="index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">Home</a></li>
                    <li><a href="venues.php" class="<?php echo $current_page == 'venues.php' ? 'active' : ''; ?>">Venues</a></li>
                    <li><a href="about.php" class="<?php echo $current_page == 'about.php' ? 'active' : ''; ?>">About</a></li>
                    <li><a href="contact.php" class="<?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">Contact</a></li>
                    <?php if (isset($_SESSION['user_id']) && $user): ?>
                        <li class="user-dropdown">
                            <div class="user-trigger">
                                <img src="<?php 
                                    if (!empty($user['Profile_Picture'])) {
                                        echo 'assets/images/users/' . htmlspecialchars($user['Profile_Picture']);
                                    } else {
                                        echo 'assets/images/users/default.jpg';
                                    }
                                ?>" 
                                     alt="Profile" 
                                     class="profile-mini"
                                     onerror="this.src='assets/images/users/default.jpg'">
                                <span><?php echo htmlspecialchars($user['Fname'] . ' ' . $user['Lname']); ?></span>
                            </div>
                            <ul class="dropdown-menu">
                                <li><a href="profile.php"><i class="fas fa-user"></i>Profile</a></li>
                                <li><a href="mybooking.php"><i class="fas fa-calendar"></i>My Bookings</a></li>
                                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="auth-buttons">
                            <a href="login.php" class="btn-login">Login</a>
                            <a href="register.php" class="btn-signup">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    <script src="assets/js/feedback-carousel.js"></script>
</body>
</html>