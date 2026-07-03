<?php
session_start();
require_once "PHPMailer/PHPMailer.php";
require_once "PHPMailer/SMTP.php";
require_once "PHPMailer/Exception.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $subject = filter_var($_POST['subject'], FILTER_SANITIZE_STRING);
    $message = filter_var($_POST['message'], FILTER_SANITIZE_STRING);

    // Create a new PHPMailer instance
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
        $mail->setFrom('cricboxofficial1@gmail.com', 'Contact Form');
        $mail->addAddress('cricboxofficial1@gmail.com'); // Where you want to receive emails
        $mail->addReplyTo($email, $name);

        //Content
        $mail->isHTML(true);
        $mail->Subject = "Contact Form: $subject";
        $mail->Body = "
            <h3>New Contact Form Submission</h3>
            <p><strong>Name:</strong> $name</p>
            <p><strong>Email:</strong> $email</p>
            <p><strong>Subject:</strong> $subject</p>
            <p><strong>Message:</strong><br>$message</p>
        ";
        $mail->AltBody = "
            New Contact Form Submission\n
            Name: $name\n
            Email: $email\n
            Subject: $subject\n
            Message:\n$message
        ";

        $mail->send();
        $_SESSION['contact_message'] = "Thank you for your message. We'll get back to you soon!";
        $_SESSION['contact_status'] = 'success';
        header("Location: contact.php");
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        $_SESSION['contact_message'] = "Sorry, there was an error sending your message. Please try again later.";
        $_SESSION['contact_status'] = 'error';
        header("Location: contact.php");
    }
    exit();
}
?> 