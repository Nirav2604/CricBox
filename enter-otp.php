<?php
session_start(); // Ensure session is started
require 'includes/config.php'; // Include your database configuration

// Check if the user is trying to access this page without a reset email
if (!isset($_SESSION['reset_email'])) {
    header('location: forget-password.php');
    exit();
}

// Handle OTP verification
$errors = [];
if (isset($_POST['check-reset-otp'])) {
    $code = mysqli_real_escape_string($conn, $_POST['otp']);
    if (!isset($_SESSION['reset_code']) || !isset($_SESSION['reset_email'])) {
        header('location: forget-password.php');
        exit();
    }

    if (time() > $_SESSION['code_expire']) {
        unset($_SESSION['reset_code']);
        unset($_SESSION['code_expire']);
        $errors['otp-error'] = "Code has expired!";
    } elseif ($code == $_SESSION['reset_code']) {
        $_SESSION['verified'] = true;
        unset($_SESSION['reset_code']); // Remove code after verification
        header('location: reset_password.php');
        exit();
    } else {
        $errors['otp-error'] = "Invalid code!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter OTP</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #3498db;
            --success: #2ecc71;
            --warning: #f1c40f;
            --danger: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --gray: #95a5a6;
            --gradient: linear-gradient(135deg, #e74c3c, #c0392b);
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --white: #ffffff;
        }
        
        body {
            background-color: var(--light);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
        }
        
        .container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        
        .container > div {
            background-color: var(--white);
            border-radius: 10px;
            padding: 30px;
            box-shadow: var(--shadow);
        }
        
        h2 {
            text-align: center;
            margin-bottom: 20px;
            font-size: 24px;
            color: var(--dark);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 16px;
            transition: var(--transition);
        }
        
        input[type="text"]:focus {
            border-color: var(--primary); 
            outline: none;
        }
        
        button[type="submit"] {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 5px;
            background-color: var(--secondary);
            color: white;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 15px;
            transition: var(--transition);
        }
        
        button[type="submit"]:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }
        
        .links {
            text-align: center;
            margin-top: 15px;
        }
        
        .links a {
            color: var(--secondary);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .links a:hover {
            color: #c0392b;
        }
        
        .error-msg {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .error-msg p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div>
            <h2>Enter OTP</h2>
            <?php if (!empty($errors)): ?>
                <div class="error-msg">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form action="enter-otp.php" method="POST">
                <div class="form-group">
                    <label>One Time Password:</label>
                    <input type="text" name="otp" required>
                </div>
                <button type="submit" name="check-reset-otp">Verify OTP</button>
            </form>
            <div class="links">
                <a href="forget-password.php">Resend OTP</a>
            </div>
        </div>
    </div>
</body>
</html> 