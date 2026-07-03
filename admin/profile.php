<?php
include '../includes/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']); // Clear the message from session
} else {
    $success_msg = '';
}
$error_msg = '';

// Fetch user data
$sql = "SELECT * FROM User_details_tbl WHERE User_ID = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $gender = $_POST['gender'];
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate inputs
    $errors = [];
    
    // Basic validation for required fields
    if (empty($fname)) $errors[] = "First name is required";
    if (empty($lname)) $errors[] = "Last name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (empty($mobile)) $errors[] = "Mobile number is required";
    if (!preg_match("/^[0-9]{10}$/", $mobile)) $errors[] = "Invalid mobile number";

    // Handle profile picture upload
    $profile_picture = $user['Profile_Picture']; // Keep existing picture by default
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filetype = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        
        if (in_array($filetype, $allowed)) {
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $filetype; // More unique filename
            $upload_dir = '../assets/images/users/';
            
            // Make sure the directory exists
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $upload_path = $upload_dir . $new_filename;
            
            // Debug information
            error_log("Attempting to upload: " . $_FILES['profile_picture']['tmp_name'] . " to " . $upload_path);
            
            // Move the uploaded file to the designated directory
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                $profile_picture = $new_filename; // Store filename in database
                error_log("Upload successful: " . $profile_picture);
                
                // Update immediately to ensure the change is saved
                $update_pic_sql = "UPDATE User_details_tbl SET Profile_Picture = ? WHERE User_ID = ?";
                $pic_stmt = mysqli_prepare($conn, $update_pic_sql);
                mysqli_stmt_bind_param($pic_stmt, "si", $new_filename, $user_id);
                mysqli_stmt_execute($pic_stmt);
            } else {
                $errors[] = "Failed to upload profile picture. Error: " . error_get_last()['message'];
                error_log("Upload failed: " . error_get_last()['message']);
            }
        } else {
            $errors[] = "Invalid file type. Allowed: jpg, jpeg, png, gif";
        }
    } elseif ($_FILES['profile_picture']['error'] != UPLOAD_ERR_NO_FILE) {
        // Handle other upload errors
        $errors[] = "Error uploading file: " . $_FILES['profile_picture']['error'];
    }

    // Password change validation
    if (!empty($new_password) || !empty($current_password) || !empty($confirm_password)) {
        // Verify current password
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password";
        } else {
            // Fetch current password from database
            $check_pwd_sql = "SELECT Password FROM User_details_tbl WHERE User_ID = ?";
            $stmt = mysqli_prepare($conn, $check_pwd_sql);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user_data = mysqli_fetch_assoc($result);

            // Simple password comparison
            if ($current_password !== $user_data['Password']) {
                $errors[] = "Current password is incorrect";
            }
        }
        
        // Simple password validation - only length
        if (strlen($new_password) < 8) {
            $errors[] = "Password must be at least 8 characters";
        }

        if ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
    }

    // Check if any changes were made
    $changes_made = false;
    if ($fname !== $user['Fname'] || $lname !== $user['Lname'] || $email !== $user['Email'] || 
        $mobile !== $user['Mobile_No'] || $gender !== $user['Gender'] || 
        (!empty($new_password) && $new_password !== $user['Password']) || 
        $profile_picture !== $user['Profile_Picture']) {
        $changes_made = true;
    }

    // Update profile if no errors and changes were made
    if (empty($errors) && $changes_made) {
        $update_sql = "UPDATE User_details_tbl SET 
                      Fname = ?, 
                      Lname = ?, 
                      Email = ?, 
                      Mobile_No = ?, 
                      Gender = ?";

        $params = [$fname, $lname, $email, $mobile, $gender];
        $types = "sssss";

        // Add password to update query if it's being changed
        if (!empty($new_password)) {
            $update_sql .= ", Password = ?";
            // Store password as plain text
            $params[] = $new_password; // Store the password directly
            $types .= "s";
        }

        // Add profile picture to update query if it's changed
        if ($profile_picture !== $user['Profile_Picture']) {
            $update_sql .= ", Profile_Picture = ?";
            $params[] = $profile_picture; // Update the profile picture
            $types .= "s";
        }

        $update_sql .= " WHERE User_ID = ?";
        $params[] = $user_id;
        $types .= "i";

        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success_msg'] = "Profile updated successfully!";
            header("Location: profile.php");
            exit();
        } else {
            $error_msg = "Error updating profile. Please try again.";
        }
    } elseif (empty($errors) && !$changes_made) {
        // No changes were made
        $error_msg = "No changes were made to the profile.";
    } else {
        $error_msg = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Box Cricket</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/profile.css">
    <script src="js/profile.js" defer></script>
</head>
<body>
    <div class="admin-layout">
        <?php include 'admin_sidebar.php'; ?>

        <main class="admin-main-content">
            <div class="admin-profile-section">
                <div class="admin-profile-container">
                    <div class="admin-profile-header">
                        <div class="profile-title">
                            <h2>Profile Management</h2>
                            <p>Update your profile information</p>
                        </div>
                    </div>

                    <div class="profile-content">
                        <?php if ($success_msg): ?>
                            <div class="alert alert-success" id="success-alert">
                                <i class="fas fa-check-circle"></i>
                                <?php echo $success_msg; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($error_msg): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $error_msg; ?>
                            </div>
                        <?php endif; ?>
                                                                                                                                                                            
                        <div class="profile-grid">
                            <!-- Profile Sidebar -->
                            <div class="profile-sidebar">
                                <div class="profile-image-section">
                                    <img src="<?php 
                                        if (!empty($user['Profile_Picture'])) {
                                            echo '../assets/images/users/' . htmlspecialchars($user['Profile_Picture']);
                                        } else {
                                            echo '../assets/images/icons/admin.png';
                                        }
                                        ?>" 
                                        alt="Profile" class="profile-avatar" id="profile-preview">
                                    <label for="profile_picture" class="btn btn-upload">
                                        <i class="fas fa-camera"></i>
                                        Change Picture
                                    </label>
                                </div>

                                <div class="profile-info">
                                    <h3><?php echo htmlspecialchars($user['Fname'] . ' ' . $user['Lname']); ?></h3>
                                    <p class="user-role"><?php echo $_SESSION['is_admin'] ? 'Administrator' : 'User'; ?></p>
                                </div>
                            </div>

                            <!-- Profile Form -->
                            <form class="profile-form" method="POST" enctype="multipart/form-data">
                                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" hidden>

                                <!-- Personal Information -->
                                <div class="form-section">
                                    <h3 class="section-title">
                                        <i class="fas fa-user"></i>
                                        Personal Information
                                    </h3>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="fname">First Name</label>
                                            <input type="text" id="fname" name="fname" 
                                                   value="<?php echo htmlspecialchars($user['Fname']); ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="lname">Last Name</label>
                                            <input type="text" id="lname" name="lname" 
                                                   value="<?php echo htmlspecialchars($user['Lname']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="gender">Gender</label>
                                            <select id="gender" name="gender" required>
                                                <option value="Male" <?php echo $user['Gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                                <option value="Female" <?php echo $user['Gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Contact Information -->
                                <div class="form-section">
                                    <h3 class="section-title">
                                        <i class="fas fa-envelope"></i>
                                        Contact Information
                                    </h3>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="email">Email Address</label>
                                            <input type="email" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['Email']); ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="mobile">Mobile Number</label>
                                            <input type="tel" id="mobile" name="mobile" 
                                                   value="<?php echo htmlspecialchars($user['Mobile_No']); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password Change -->
                                <div class="form-section">
                                    <h3 class="section-title">
                                        <i class="fas fa-lock"></i>
                                        Change Password
                                    </h3>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="current_password">Current Password</label>
                                            <input type="password" id="current_password" name="current_password">
                                        </div>
                                        <div class="form-group">
                                            <label for="new_password">New Password</label>
                                            <input type="password" id="new_password" name="new_password">
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="confirm_password">Confirm New Password</label>
                                            <input type="password" id="confirm_password" name="confirm_password">
                                        </div>
                                    </div>
                                </div>

                                <!-- Form Actions -->
                                <div class="form-actions">
                                    <button type="button" class="btn btn-cancel">Cancel</button>
                                    <button type="submit" class="btn btn-save">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add this script at the end of your HTML body -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Preview image before upload
            const profilePicInput = document.getElementById('profile_picture');
            const previewImg = document.getElementById('profile-preview');
            const uploadLabel = document.querySelector('.btn-upload');
            
            uploadLabel.addEventListener('click', function(e) {
                profilePicInput.click();
            });
            
            profilePicInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                    }
                    
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });
    </script>
</body>
</html>