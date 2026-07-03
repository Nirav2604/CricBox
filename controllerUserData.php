<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "Session started.<br>";
require "includes/config.php";
require_once "PHPMailer/PHPMailer.php";
require_once "PHPMailer/SMTP.php";
require_once "PHPMailer/Exception.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$email = "";
$name = "";
$errors = array();

// Function to send email
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'cricboxofficial1@gmail.com'; // Your Gmail
        $mail->Password = 'oygptskrfcvcqbfs'; // Your Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        //Recipients
        $mail->setFrom('your-email@gmail.com', 'Box Cricket');
        $mail->addAddress($to);

        //Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Handle forgot password request
if(isset($_POST['check-email'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $check_email = "SELECT * FROM User_details_tbl WHERE Email = ?";
    $stmt = mysqli_prepare($conn, $check_email);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($result) > 0) {
        $code = rand(999999, 111111);
        // Store the code in session
        $_SESSION['reset_code'] = $code;
        $_SESSION['reset_email'] = $email;
        $_SESSION['code_expire'] = time() + (15 * 60); // Code expires in 15 minutes
        
        $subject = "Password Reset Code";
        $message = "Your password reset code is: $code";
        
        if(sendMail($email, $subject, $message)) {
            // Redirect to the enter-otp page
            header('location: enter-otp.php');
            exit();
        } else {
            $errors['email-error'] = "Failed to send code!";
        }
    } else {
        $errors['email'] = "Email address not found!";
    }
}

// Verify reset code
if(isset($_POST['check-reset-otp'])) {
    $code = mysqli_real_escape_string($conn, $_POST['otp']);
    
    if(!isset($_SESSION['reset_code']) || !isset($_SESSION['reset_email'])) {
        header('location: forget-password.php');
        exit();
    }

    if(time() > $_SESSION['code_expire']) {
        unset($_SESSION['reset_code']);
        unset($_SESSION['code_expire']);
        $_SESSION['errors']['otp-error'] = "Code has expired!";
        header('location: forget-password.php');
        exit();
    }

    if($code == $_SESSION['reset_code']) {
        $_SESSION['verified'] = true;
        unset($_SESSION['reset_code']); // Remove code after verification
        header('location: reset_password.php');
        exit();
    } else {
        $_SESSION['errors']['otp-error'] = "Invalid code!";
        header('location: forget-password.php');
        exit();
    }
}

// Change password
if(isset($_POST['change-password'])) {
    if(!isset($_SESSION['verified']) || !isset($_SESSION['reset_email'])) {
        header('location: forget-password.php');
        exit();
    }

    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $cpassword = mysqli_real_escape_string($conn, $_POST['cpassword']);

    if($password !== $cpassword) {
        $errors['password'] = "Passwords don't match!";
    } else {
        $email = $_SESSION['reset_email'];
        $update_pass = "UPDATE User_details_tbl SET Password = ? WHERE Email = ?";
        $stmt = mysqli_prepare($conn, $update_pass);
        mysqli_stmt_bind_param($stmt, "ss", $password, $email);
        
        if(mysqli_stmt_execute($stmt)) {
            session_unset();
            session_destroy();
            header('location: login.php');
            exit();
        } else {
            $errors['db-error'] = "Failed to change password!";
        }
    }
}
?>