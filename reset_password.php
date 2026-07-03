<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start(); // Ensure session is started
require 'includes/config.php'; // Include your database configuration

// Check if the user is trying to access this page without verification
if (!isset($_SESSION['verified'])) {
    header('location: forget-password.php');
    exit();
}

// Initialize variables
$errors = [];
$success = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate passwords
    if (empty($new_password) || empty($confirm_password)) {
        $errors[] = "Please fill in all fields.";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    } else {
        // Store the password without hashing
        $password = $new_password; // Using the plain password
        
        // Check if reset_email exists in session
        if (!isset($_SESSION['reset_email'])) {
            $errors[] = "Email not found in session. Please restart the password reset process.";
        } else {
            $email = $_SESSION['reset_email']; // Get the email from session
            
            // Update the password in the database
            $sql = "UPDATE User_details_tbl SET Password = ? WHERE Email = ?";
            $stmt = mysqli_prepare($conn, $sql);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ss", $password, $email);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Check if any rows were affected
                    if (mysqli_stmt_affected_rows($stmt) > 0) {
                        $success = "Password reset successfully. You can now <a href='login.php'>login</a>.";
                        session_unset(); // Clear session variables
                        session_destroy(); // Destroy the session
                    } else {
                        $errors[] = "No user found with this email address: " . $email;
                    }
                } else {
                    $errors[] = "Query execution failed: " . mysqli_stmt_error($stmt);
                }
                
                mysqli_stmt_close($stmt);
            } else {
                $errors[] = "Statement preparation failed: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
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
        
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 16px;
            transition: var(--transition);
        }
        
        input[type="password"]:focus {
            border-color: var(--secondary);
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
        
        .success-msg {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success);
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .success-msg p {
            margin: 5px 0;
        }
        
        .success-msg a {
            color: var(--success);
            font-weight: bold;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .success-msg a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div>
            <h2>Reset Password</h2>
            <?php if (!empty($errors)): ?>
                <div class="error-msg">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="success-msg">
                    <p><?php echo $success; ?></p>
                </div>
            <?php endif; ?>
            <form action="reset_password.php" method="POST">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" id="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        </div>
    </div>
</body>
</html>