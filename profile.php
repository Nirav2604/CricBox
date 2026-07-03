<?php
include 'includes/config.php';
include 'includes/header.php';

// Define the directory for user images
define('USER_IMAGE_DIR', 'assets/images/users/');

// Fetch user data from the database
$user_id = $_SESSION['user_id'];
$query = "SELECT Email, Fname, Lname, Password, Mobile_No, Gender, Profile_Picture 
          FROM User_details_tbl WHERE User_ID = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Profile update
    if (isset($_POST['update_profile'])) {
        $fname = trim($_POST['fname']);
        $lname = trim($_POST['lname']);
        $mobile = trim($_POST['mobile']);
        $gender = $_POST['gender'];
        $email = trim($_POST['email']);
        $profile_picture = $user['Profile_Picture']; // Default to existing picture

        // Validate required fields
        if (empty($fname) || empty($lname) || empty($mobile) || empty($gender)) {
            $_SESSION['error'] = "All fields are required.";
            header("Location: profile.php");
            exit();
        }

        // Validate mobile number
        if (!preg_match('/^[0-9]{10}$/', $mobile)) {
            $_SESSION['error'] = "Invalid mobile number. Please enter a 10-digit number.";
            header("Location: profile.php");
            exit();
        }
        
        // Handle profile picture upload
        if (!empty($_FILES['new_profile_picture']['name']) && $_FILES['new_profile_picture']['error'] === UPLOAD_ERR_OK) {
            $original_filename = basename($_FILES['new_profile_picture']['name']);
            $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);
            $new_filename = "user_{$user_id}.{$file_extension}"; // Unique per user
            $target_file = USER_IMAGE_DIR . $new_filename;

            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = mime_content_type($_FILES['new_profile_picture']['tmp_name']);
            
            if (!in_array($file_type, $allowed_types)) {
                $_SESSION['error'] = "Only JPG, PNG, and GIF files are allowed.";
            } elseif ($_FILES['new_profile_picture']['size'] > 5000000) { // 5MB limit
                $_SESSION['error'] = "File size must be less than 5MB.";
            } elseif (move_uploaded_file($_FILES['new_profile_picture']['tmp_name'], $target_file)) {
                // Successfully uploaded new image
                $profile_picture = $new_filename;
                // Optionally delete old image if it exists and is different
                if ($user['Profile_Picture'] && $user['Profile_Picture'] !== $new_filename) {
                    $old_file = USER_IMAGE_DIR . $user['Profile_Picture'];
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
            } else {
                $_SESSION['error'] = "Error uploading profile picture.";
            }
        }

        if (!isset($_SESSION['error'])) {
            // Validate email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = "Please enter a valid email address.";
            } else {
                $check_email = "SELECT User_ID FROM User_details_tbl WHERE Email = ? AND User_ID != ?";
                $stmt = mysqli_prepare($conn, $check_email);
                mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($result) > 0) {
                    $_SESSION['error'] = "This email is already in use.";
                } else {
                    $update_query = "UPDATE User_details_tbl SET Fname = ?, Lname = ?, Mobile_No = ?, Gender = ?, Email = ?, Profile_Picture = ? WHERE User_ID = ?";
                    $stmt = mysqli_prepare($conn, $update_query);
                    mysqli_stmt_bind_param($stmt, "ssssssi", $fname, $lname, $mobile, $gender, $email, $profile_picture, $user_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $_SESSION['success'] = "Profile updated successfully.";
                    } else {
                        $_SESSION['error'] = "Error updating profile: " . mysqli_error($conn);
                    }
                }
            }
        }
        header("Location: profile.php");
        exit();
    }
    
    // Password update
    if (isset($_POST['update_password'])) {
        $current_password = trim($_POST['current_password']);
        $new_password = trim($_POST['new_password']);
        $confirm_password = trim($_POST['confirm_password']);

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $_SESSION['error'] = "All password fields are required.";
        } elseif ($current_password !== $user['Password']) { // Compare plain text
            $_SESSION['error'] = "Current password is incorrect.";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $_SESSION['error'] = "New password must be at least 8 characters long.";
        } else {
            $update_query = "UPDATE User_details_tbl SET Password = ? WHERE User_ID = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, "si", $new_password, $user_id); // Store plain text
            
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = "Password updated successfully.";
            } else {
                $_SESSION['error'] = "Error updating password: " . mysqli_error($conn);
            }
        }
        header("Location: profile.php");
        exit();
    }
}
?>

<div class="profile-container">
    <div class="profile-header">
        <h2>Profile Settings</h2>
        <p>Manage your account settings and preferences</p>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success" id="success-alert">
            <i class="fas fa-check-circle"></i>
            <?php 
                echo htmlspecialchars($_SESSION['success']); 
                unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger" id="error-alert">
            <i class="fas fa-exclamation-circle"></i>
            <?php 
                echo htmlspecialchars($_SESSION['error']); 
                unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="profile-content">
        <!-- Left Side -->
        <div class="profile-sidebar">
            <div class="profile-picture-section">
                <div class="profile-picture-container">
                    <img src="<?php 
                        if (!empty($user['Profile_Picture'])) {
                            echo 'assets/images/users/' . htmlspecialchars($user['Profile_Picture']);
                        } else {
                            echo 'assets/images/users/default.jpg';
                        }
                    ?>" 
                    alt="Profile Picture" 
                    onerror="this.src='assets/images/users/default.jpg'"
                    id="profilePreview">
                </div>
            </div>
        </div>

        <!-- Right Side -->
        <div class="profile-main">
            <!-- Personal Information -->
            <div class="form-section">
                <div class="section-header">
                    <h3>Personal Information</h3>
                    <p>Update your basic information</p>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" class="profile-form">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   value="<?php echo htmlspecialchars($user['Email']); ?>" 
                                   required>
                            <span class="error-message"></span>
                        </div>
                    </div>

                    <div class="form-row two-cols">
                        <div class="form-group">
                            <label for="fname">First Name</label>
                            <input type="text" id="fname" name="fname" 
                                   value="<?php echo htmlspecialchars($user['Fname']); ?>" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label for="lname">Last Name</label>
                            <input type="text" id="lname" name="lname" 
                                   value="<?php echo htmlspecialchars($user['Lname']); ?>" 
                                   required>
                        </div>
                    </div>

                    <div class="form-row two-cols">
                        <div class="form-group">
                            <label for="mobile">Mobile Number</label>
                            <input type="tel" id="mobile" name="mobile" 
                                   value="<?php echo htmlspecialchars($user['Mobile_No']); ?>" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender" required>
                                <option value="Male" <?php echo ($user['Gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($user['Gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_profile_picture">Profile Picture</label>
                            <input type="file" id="new_profile_picture" name="new_profile_picture" accept="image/*">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">Save Changes</button>
                    </div>
                </form>
            </div>

            <!-- Security Settings -->
            <div class="form-section">
                <div class="section-header">
                    <h3>Security Settings</h3>
                    <p>Update your password</p>
                </div>
                
                <form id="passwordForm" method="POST" action="" class="profile-form">
                    <input type="hidden" name="update_password" value="1">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                            <span class="error-message"></span>
                        </div>
                    </div>

                    <div class="form-row two-cols">
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <span class="error-message"></span>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                            <span class="error-message"></span>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<style>
/* Your original CSS remains unchanged */
.profile-container {
    max-width: 1100px;
    margin: 40px auto;
    background: #fff;
    border-radius: 15px;
    box-shadow: var(--shadow);
}

.profile-header {
    background: var(--primary);
    padding: 25px 30px;
    border-radius: 15px 15px 0 0;
    color: #fff;
}

.profile-header h2 {
    margin: 0 0 5px 0;
    font-size: 22px;
}

.profile-header p {
    margin: 0;
    opacity: 0.8;
    font-size: 14px;
}

.profile-content {
    display: flex;
    padding: 25px;
    gap: 25px;
}

.profile-sidebar {
    width: 280px;
    flex-shrink: 0;
    background: var(--light);
    border-radius: 12px;
    padding: 20px;
}

.profile-picture-section {
    text-align: center;
}

.profile-picture-container {
    width: 160px;
    height: 160px;
    margin: 0 auto 20px;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid #fff;
    box-shadow: var(--shadow);
}

.profile-picture-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.form-section {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--light);
    padding: 25px;
}

.section-header {
    margin-bottom: 25px;
}

.section-header h3 {
    color: var(--dark);
    font-size: 18px;
    margin: 0 0 5px 0;
}

.section-header p {
    color: var(--gray);
    font-size: 14px;
    margin: 0;
}

.form-row {
    margin-bottom: 20px;
}

.form-row.two-cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

@media (max-width: 1024px) {
    .profile-container {
        margin: 20px;
    }
    
    .profile-sidebar {
        width: 240px;
    }
}

@media (max-width: 768px) {
    .profile-content {
        flex-direction: column;
    }
    
    .profile-sidebar {
        width: 100%;
    }
    
    .form-row.two-cols {
        grid-template-columns: 1fr;
        gap: 15px;
    }
}

.btn-upload {
    background: #fff;
    color: var(--dark);
    border: 1px solid var(--light);
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    cursor: pointer;
    transition: var(--transition);
}

.btn-upload:hover {
    background: var(--light);
    border-color: var(--gray);
}

.btn-save {
    width: 100%;
    padding: 14px;
    background: var(--gradient);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: var(--shadow);
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 15px rgba(231, 76, 60, 0.2);
}

.btn-save:active {
    transform: translateY(0);
}

.form-actions {
    margin-top: 35px;
}

.error-message {
    color: var(--danger);
    font-size: 12px;
    margin-top: 5px;
    display: none;
}

.form-group.error input {
    border-color: var(--danger);
}

.form-group.error .error-message {
    display: block;
}

.password-requirements {
    margin-top: 15px;
    padding: 15px;
    background: var(--light);
    border-radius: 8px;
}

.password-requirements h4 {
    color: var(--dark);
    font-size: 14px;
    margin: 0 0 10px 0;
}

.password-requirements ul {
    margin: 0;
    padding-left: 20px;
    font-size: 13px;
    color: var(--gray);
}

.password-requirements li {
    margin-bottom: 5px;
}

.password-requirements li.valid {
    color: var(--success);
}

.alert {
    padding: 15px 20px;
    margin: 20px 30px 0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    opacity: 1;
    transition: opacity 0.3s ease-in-out;
}

.alert i {
    font-size: 18px;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

@keyframes fadeOut {
    from { opacity: 1; }
    to { opacity: 0; }
}

.error {
    border-color: red !important;
}

.error-message {
    color: red;
    font-size: 12px;
    margin-top: 5px;
    display: none;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const profileForm = document.querySelector('.profile-form:not(#passwordForm)');
    const emailInput = profileForm.querySelector('#email');
    const mobileInput = profileForm.querySelector('#mobile');
    const pictureInput = profileForm.querySelector('#new_profile_picture');
    const preview = document.getElementById('profilePreview');

    const emailRegex = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    const mobileRegex = /^[0-9]{10}$/;

    function showError(input, message) {
        const formGroup = input.parentElement;
        const errorSpan = formGroup.querySelector('.error-message');
        errorSpan.textContent = message;
        errorSpan.style.display = 'block';
        input.classList.add('error');
    }

    function clearError(input) {
        const formGroup = input.parentElement;
        const errorSpan = formGroup.querySelector('.error-message');
        errorSpan.style.display = 'none';
        input.classList.remove('error');
    }

    // Profile picture preview
    pictureInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    });

    // Email validation
    emailInput.addEventListener('input', function() {
        if (!emailRegex.test(this.value.trim())) {
            showError(this, 'Please enter a valid email address');
        } else {
            clearError(this);
        }
    });

    // Mobile validation
    mobileInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (!mobileRegex.test(this.value.trim())) {
            showError(this, 'Please enter a valid 10-digit mobile number');
        } else {
            clearError(this);
        }
    });

    profileForm.addEventListener('submit', function(e) {
        let isValid = true;

        if (!emailRegex.test(emailInput.value.trim())) {
            showError(emailInput, 'Please enter a valid email address');
            isValid = false;
        }

        if (!mobileRegex.test(mobileInput.value.trim())) {
            showError(mobileInput, 'Please enter a valid 10-digit mobile number');
            isValid = false;
        }

        if (!isValid) e.preventDefault();
    });
});

// Password form validation
document.addEventListener('DOMContentLoaded', function() {
    const passwordForm = document.getElementById('passwordForm');
    const currentPassword = document.getElementById('current_password');
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');

    function showError(input, message) {
        const formGroup = input.parentElement;
        const errorSpan = formGroup.querySelector('.error-message');
        errorSpan.textContent = message;
        errorSpan.style.display = 'block';
        input.classList.add('error');
    }

    function clearError(input) {
        const formGroup = input.parentElement;
        const errorSpan = formGroup.querySelector('.error-message');
        errorSpan.style.display = 'none';
        input.classList.remove('error');
    }

    passwordForm.addEventListener('submit', function(e) {
        let isValid = true;

        clearError(currentPassword);
        clearError(newPassword);
        clearError(confirmPassword);

        if (!currentPassword.value) {
            showError(currentPassword, 'Current password is required');
            isValid = false;
        }

        if (!newPassword.value) {
            showError(newPassword, 'New password is required');
            isValid = false;
        } else if (newPassword.value.length < 8) {
            showError(newPassword, 'Password must be at least 8 characters');
            isValid = false;
        }

        if (!confirmPassword.value) {
            showError(confirmPassword, 'Please confirm your password');
            isValid = false;
        } else if (newPassword.value !== confirmPassword.value) {
            showError(confirmPassword, 'Passwords do not match');
            isValid = false;
        }

        if (!isValid) e.preventDefault();
    });
});
</script>