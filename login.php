<?php
include 'includes/config.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables
$email = $password = "";
$error = "";
$verification_mode = false;

// Process login form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    $password = trim($_POST["password"]);

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $sql = "SELECT User_ID, Email, Fname, Lname, Password, IsAdmin, Acc_Status, Profile_Picture 
                FROM User_details_tbl 
                WHERE Email = ?";

        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);

                if (mysqli_stmt_num_rows($stmt) == 1) {
                    mysqli_stmt_bind_result($stmt, $user_id, $db_email, $fname, $lname, $db_password, $is_admin, $acc_status, $profile_picture);

                    if (mysqli_stmt_fetch($stmt)) {
                        if ($acc_status == 0) {
                            $error = "Your account is inactive. Please contact administrator.";
                        } elseif ($password === $db_password) {
                            $_SESSION['user_id'] = $user_id;
                            $_SESSION['email'] = $db_email;
                            $_SESSION['name'] = $fname . " " . $lname;
                            $_SESSION['is_admin'] = $is_admin;
                            $_SESSION['profile_picture'] = $profile_picture;
                            header("Location: " . ($is_admin == 1 ? "admin/dashboard.php" : "index.php"));
                            exit();
                        } else {
                            $error = "Invalid password.";
                        }
                    }
                } else {
                    $error = "No account found with this email.";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Box Cricket Booking</title>
    <link rel="stylesheet" href="assets/css/login.css">
    <style>
        /* Password field styling */
        /* Password field styling */
        .password-field {
            position: relative;
            display: flex;
            align-items: center;
        }

        /* Styling the toggle button */
        .password-toggle {
            position: absolute;
            right: 10px;
            /* Adjust as needed */
            cursor: pointer;
        }

        /* Ensuring the image fits properly */
        .password-toggle img {
            width: 20px;
            /* Adjust size to your preference */
            height: 20px;
            /* Adjust size to your preference */
            object-fit: cover;
            display: block;
        }

        /* Optional: Adding hover effect for better UX */
        .password-toggle img:hover {
            opacity: 0.8;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h2>Welcome Back!</h2>
                <p>Please login to your account</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="login-form">
                <?php if ($verification_mode): ?>
                    <div class="form-group">
                        <label for="verification_code">Verification Code</label>
                        <input type="text" 
                            id="verification_code" 
                            name="verification_code" 
                            required 
                            placeholder="Enter 6-digit code"
                            maxlength="6"
                            pattern="\d{6}">
                    </div>
                    <button type="submit" class="btn-login">Verify</button>
                <?php else: ?>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email"
                            id="email"
                            name="email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                            placeholder="Enter your email">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password"
                                id="password"
                                name="password"
                                required
                                placeholder="Enter your password">
                            <span class="password-toggle" onclick="togglePassword()">
                                <img src="assets/images/icons/eye-closed.png" alt="Toggle password">
                            </span>
                        </div>
                    </div>

                    <div class="form-group remember-forgot">
                        <a href="forget-password.php" class="forgot-link">Forgot Password?</a>
                    </div>

                    <button type="submit" class="btn-login">
                        Sign In
                    </button>
                <?php endif; ?>
            </form>

            <div class="login-footer">
                <p>Don't have an account? <a href="register.php">Sign Up</a></p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.querySelector('.password-toggle img');

            // Check the current type of password input
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleButton.src = 'assets/images/icons/eye-close-up.png'; // Update to open-eye image
            } else {
                passwordInput.type = 'password';
                toggleButton.src = 'assets/images/icons/closed-eyes.png'; // Update to closed-eye image
            }
        }

        // Set the default image to "eye-closed"
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.querySelector('.password-toggle img');
            toggleButton.src = 'assets/images/icons/closed-eyes.png'; // Default closed-eye image
        });


        // Optional: Add form validation
        document.querySelector('.login-form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            let isValid = true;

            if (!email || !password) {
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all fields.');
            }
        });
    </script>
</body>

</html>