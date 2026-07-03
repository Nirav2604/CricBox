// Admin profile specific functionality will go here 

// Preview profile picture before upload
document.getElementById('profile_picture').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profile-preview').src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
});

// Form validation
document.querySelector('.profile-form').addEventListener('submit', function(e) {
    const currentPassword = document.getElementById('current_password');
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    // Reset error messages
    document.querySelectorAll('.password-error').forEach(error => error.textContent = '');
    
    // If any password field is filled, validate all password fields
    if (newPassword.value || confirmPassword.value || currentPassword.value) {
        let hasErrors = false;
        
        // Validate current password
        if (!currentPassword.value) {
            document.getElementById('current_password_error').textContent = 'Current password is required';
            hasErrors = true;
        }
        
        // Validate new password - only length
        if (newPassword.value.length < 8) {
            document.getElementById('new_password_error').textContent = 'Password must be at least 8 characters';
            hasErrors = true;
        }
        
        // Validate password match
        if (newPassword.value !== confirmPassword.value) {
            document.getElementById('confirm_password_error').textContent = 'Passwords do not match';
            hasErrors = true;
        }
        
        // If any validation failed, prevent form submission
        if (hasErrors) {
            e.preventDefault();
            return false;
        }
    }
    
    return true;
});

// Auto-hide success message after 2 seconds
document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.getElementById('success-alert');
    if (successAlert) {
        setTimeout(function() {
            successAlert.style.opacity = '0';
            setTimeout(function() {
                successAlert.style.display = 'none';
            }, 300); // Wait for fade out animation
        }, 2000); // 2 seconds
    }
}); 