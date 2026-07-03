<?php
session_start(); // Ensure session is started
// Include any necessary files, like config.php

// Check for errors in the session
$errors = [];
if (isset($_SESSION['errors'])) {
    $errors = $_SESSION['errors'];
    unset($_SESSION['errors']); // Clear errors after displaying
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
        
        .forget-password-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        
        .forget-password-box {
            background-color: var(--white);
            border-radius: 10px;
            padding: 30px;
            box-shadow: var(--shadow);
        }
        
        .form-title {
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
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 16px;
            transition: var(--dark);
        }
        
        .form-control:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 15px;
            transition: var(--transition);
        }
        
        .btn-primary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-primary:hover {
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
            margin-top: 20px;
        }
        
        .error-msg p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container forget-password-container">
        <div class="forget-password-box">
            <form action="controllerUserData.php" method="POST" id="email-form">
                <h2 class="form-title">Forgot Password</h2>

                <div class="form-group">
                    <label>Email address:</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                </div>

                <button type="submit" name="check-email" class="btn btn-primary">Send OTP</button>

                <div class="links">
                    <a href="login.php">Back to Login</a>
                </div>
            </form>

            <?php if (!empty($errors)): ?>
                <div class="error-msg">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>