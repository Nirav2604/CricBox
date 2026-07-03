<?php

require_once 'includes/config.php';

// Start session at the beginning of the script
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$errors = [];
$success = '';

// Check if verification code was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verification_code'])) {
    $submitted_code = trim($_POST['verification_code']);
    
    if(isset($_SESSION['temp_verification_code']) && $submitted_code === $_SESSION['temp_verification_code']) {
        // Get stored registration data
        if(isset($_SESSION['temp_registration_data'])) {
            $reg_data = $_SESSION['temp_registration_data'];
            
            // Insert into database
            $stmt = $conn->prepare("INSERT INTO User_details_tbl (Email, Fname, Lname, Password, Mobile_No, Gender, Profile_Picture, Acc_Status, IsAdmin) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)");
            
            $stmt->bind_param("sssssss", 
                $reg_data['email'], 
                $reg_data['fname'], 
                $reg_data['lname'], 
                $reg_data['password'], 
                $reg_data['mobile'], 
                $reg_data['gender'], 
                $reg_data['profile_picture']
            );
            
            if($stmt->execute()) {
                $success = "Registration successful! Please login.";
                // Clean up session
                unset($_SESSION['temp_verification_code']);
                unset($_SESSION['temp_registration_data']);
                unset($_SESSION['email_sent']);
                // Redirect to login page after 2 seconds
                header("refresh:2;url=login.php");
            } else {
                $errors[] = "Registration failed: " . $stmt->error;
            }
        } else {
            $errors[] = "Registration data not found. Please try registering again.";
        }
    } else {
        $errors[] = "Invalid verification code.";
    }
}
// Regular registration form submission
else if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Initialize variables with empty defaults to prevent undefined array key errors
    $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
    $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $cpassword = isset($_POST['cpassword']) ? trim($_POST['cpassword']) : '';
    $mobile = isset($_POST['mobile']) ? trim($_POST['mobile']) : '';
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    
    // Profile Picture Upload Handling
    $profile_picture = ''; // Default empty value
    if(isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_picture']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        // Verify file extension
        if(in_array(strtolower($filetype), $allowed)) {
            // Generate unique filename
            $new_filename = uniqid() . '.' . $filetype;
            $upload_path = 'assets/images/users/' . $new_filename;
            
            // Move uploaded file
            if(move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                $profile_picture = $new_filename;
            } else {
                $errors[] = "Failed to upload profile picture";
            }
        } else {
            $errors[] = "Invalid file type. Only JPG, JPEG, PNG & GIF files are allowed.";
        }
    }

    // Validation
    if(empty($fname)) $errors[] = "First name is required";
    if(empty($lname)) $errors[] = "Last name is required";
    if(empty($email)) $errors[] = "Email is required";
    if(empty($password)) $errors[] = "Password is required";
    if($password !== $cpassword) $errors[] = "Passwords do not match";
    if(empty($mobile)) $errors[] = "Mobile number is required";
    if(empty($gender)) $errors[] = "Gender is required";

    // Email validation
    if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    // Check if email already exists
    if(!empty($email)) {
        $stmt = $conn->prepare("SELECT Email FROM User_details_tbl WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0) {
            $errors[] = "Email already exists";
        }
    }

    // If no errors, proceed with registration
    if(empty($errors)) {
        try {
            // Generate and store verification code in session
            $verification_code = sprintf("%06d", mt_rand(100000, 999999));
            
            $_SESSION['temp_verification_code'] = $verification_code;
            $_SESSION['temp_registration_data'] = [
                'email' => $email,
                'fname' => $fname,
                'lname' => $lname,
                'password' => $password,
                'mobile' => $mobile,
                'gender' => $gender,
                'profile_picture' => $profile_picture
            ];

            // Send verification email
            if(sendVerificationEmail($email, $verification_code)) {
                $success = "Please check your email for verification code to complete registration.";
                // Store the verification state but don't show inline form
                $_SESSION['email_sent'] = true;
            } else {
                $errors[] = "Failed to send verification email. Please try again.";
            }
        } catch(Exception $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}

function sendVerificationEmail($email, $code) {
    require_once "PHPMailer/PHPMailer.php";
    require_once "PHPMailer/SMTP.php";
    require_once "PHPMailer/Exception.php";

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'cricboxofficial1@gmail.com';
        $mail->Password   = 'oygptskrfcvcqbfs';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        //Recipients
        $mail->setFrom('cricboxofficial1@gmail.com', 'Box Cricket');
        $mail->addAddress($email);

        //Content
        $mail->isHTML(true);
        $mail->Subject = 'Email Verification';
        $mail->Body    = "Your verification code is: <b>$code</b><br>Please use this code to complete your registration.";
        $mail->AltBody = "Your verification code is: $code";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Box Cricket</title>
    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <h2>Create Account</h2>
            
            <?php if(!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="register-form" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fname">First Name</label>
                        <input type="text" id="fname" name="fname" required>
                    </div>

                    <div class="form-group">
                        <label for="lname">Last Name</label>
                        <input type="text" id="lname" name="lname" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <div class="form-group">
                        <label for="cpassword">Confirm Password</label>
                        <input type="password" id="cpassword" name="cpassword" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="mobile">Mobile Number</label>
                        <input type="tel" id="mobile" name="mobile" pattern="[0-9]{10}" required>
                    </div>

                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="profile_picture">Profile Picture</label>
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
                </div>

                <button type="submit" class="btn-register">Create Account</button>

                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Verification Modal -->
    <div id="verification-modal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Email Verification</h3>
            <p>Please enter the 6-digit verification code sent to your email.</p>
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="verification-form">
                <div class="form-group">
                    <input type="text" 
                        id="verification_code" 
                        name="verification_code" 
                        required 
                        placeholder="Enter 6-digit code"
                        maxlength="6"
                        pattern="\d{6}">
                </div>
                <button type="submit" class="btn-verify">Verify Email</button>
            </form>
        </div>
    </div>

    <script>
    // Form validation
    document.querySelector('.register-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const fname = document.getElementById('fname').value.trim();
        const lname = document.getElementById('lname').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const cpassword = document.getElementById('cpassword').value;
        const mobile = document.getElementById('mobile').value.trim();
        const gender = document.getElementById('gender').value;
        
        const errors = [];

        // Simple validations
        if (!fname || !/^[A-Za-z]+$/.test(fname)) errors.push('First name should contain only letters');
        if (!lname || !/^[A-Za-z]+$/.test(lname)) errors.push('Last name should contain only letters');
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Invalid email format');
        if (!password || password.length < 8) errors.push('Password must be at least 8 characters');
        if (password !== cpassword) errors.push('Passwords do not match');
        if (!mobile || !/^\d{10}$/.test(mobile)) errors.push('Enter valid 10-digit mobile number');
        if (!gender) errors.push('Please select gender');

        // Show errors or submit
        if (errors.length > 0) {
            const errorDiv = document.querySelector('.alert-danger') || document.createElement('div');
            errorDiv.className = 'alert alert-danger';
            errorDiv.innerHTML = errors.map(error => `<p>${error}</p>`).join('');
            document.querySelector('.register-box h2').insertAdjacentElement('afterend', errorDiv);
            window.scrollTo(0, 0);
        } else {
            this.submit();
        }
    });

    // Real-time field validations
    ['fname', 'lname', 'email', 'mobile'].forEach(field => {
        document.getElementById(field).addEventListener('input', function() {
            const error = document.createElement('div');
            error.className = 'field-error';
            
            let isValid = true;
            switch(field) {
                case 'fname':
                case 'lname':
                    isValid = /^[A-Za-z]*$/.test(this.value);
                    error.textContent = 'Only letters allowed';
                    break;
                case 'email':
                    isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value);
                    error.textContent = 'Invalid email format';
                    break;
                case 'mobile':
                    isValid = /^\d{0,10}$/.test(this.value);
                    error.textContent = 'Only 10 digits allowed';
                    break;
            }

            const existingError = this.parentNode.querySelector('.field-error');
            if (existingError) existingError.remove();
            
            if (!isValid && this.value) {
                this.style.borderColor = '#ff4d4d';
                this.parentNode.appendChild(error);
            } else {
                this.style.borderColor = '';
            }
        });
    });

    // Simple CSS for errors
    document.head.appendChild(Object.assign(document.createElement('style'), {
        textContent: `
            .alert-danger {
                background: #ffe6e6;
                color: #ff4d4d;
                padding: 10px;
                margin: 10px 0;
                border-radius: 4px;
            }
            .field-error {
                color: #ff4d4d;
                font-size: 12px;
                margin-top: 5px;
            }
        `
    }));

    // Modal handling
    const modal = document.getElementById("verification-modal");
    const closeBtn = document.querySelector(".close");

    // Check if verification email was sent and show modal
    <?php if(isset($_SESSION['email_sent']) && $_SESSION['email_sent']): ?>
        modal.style.display = "block";
    <?php endif; ?>

    // Close modal when clicking the X
    closeBtn.onclick = function() {
        modal.style.display = "none";
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }

    // Add CSS for modal
    document.head.appendChild(Object.assign(document.createElement('style'), {
        textContent: `
            /* Modal styles */
            .modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(255, 255, 255, 0.95); /* White background with slight transparency */
                overflow: auto;
                backdrop-filter: blur(5px);
            }
            .modal-content {
                background-color: #fff;
                margin: 15% auto;
                padding: 30px;
                border-radius: 10px;
                width: 400px;
                max-width: 80%;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
                text-align: center;
                border: 1px solid #ddd;
            }
            .modal h3 {
                color: #2c3e50;
                font-weight: 600;
                font-size: 22px;
                margin-bottom: 10px;
            }
            .modal p {
                color: #95a5a6;
                margin-bottom: 20px;
                font-size: 14px;
            }
            .close {
                color: #aaa;
                float: right;
                font-size: 28px;
                font-weight: bold;
                cursor: pointer;
            }
            .close:hover {
                color: #e74c3c;
            }
            .btn-verify {
                background-color: #e74c3c;
                color: white;
                padding: 12px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                width: 100%;
                margin-top: 15px;
                font-size: 16px;
                transition: all 0.3s ease;
            }
            .btn-verify:hover {
                background-color: #c0392b;
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
            }
            #verification_code {
                width: 100%;
                padding: 12px;
                border: 1px solid #ddd;
                border-radius: 5px;
                box-sizing: border-box;
                font-size: 16px;
                text-align: center;
                letter-spacing: 5px;
            }
        `
    }));
    </script>
</body>
</html>