function editUser(user) {
    document.getElementById('edit_user_id').value = user.User_ID;
    document.getElementById('edit_user_email').value = user.Email;
    document.getElementById('edit_user_fname').value = user.Fname;
    document.getElementById('edit_user_lname').value = user.Lname;
    document.getElementById('edit_user_mobile').value = user.Mobile_No;
    document.getElementById('edit_user_gender').value = user.Gender;
    
    document.getElementById('editUserModal').style.display = 'block';
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.style.display = 'none';
}

// Close modal when clicking on X
const closeButtons = document.getElementsByClassName('close');
for (let button of closeButtons) {
    button.onclick = function() {
        closeModal('editUserModal');
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('editUserModal');
    if (event.target === modal) {
        closeModal('editUserModal');
    }
}

// Form validation before submitting
document.getElementById('editUserForm').addEventListener('submit', function(event) {
    const name = document.getElementById('edit_user_name').value.trim();
    const email = document.getElementById('edit_user_email').value.trim();
    const phone = document.getElementById('edit_user_phone').value.trim();
    const role = document.getElementById('edit_user_role').value;
    const password = document.getElementById('edit_user_password').value.trim();

    const emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    const phonePattern = /^[0-9]{10}$/;

    if (name === '' || role === '') {
        alert('First name, Last name, and Role are required fields!');
        event.preventDefault();
        return false;
    }

    if (!emailPattern.test(email)) {
        alert('Please enter a valid email address!');
        event.preventDefault();
        return false;
    }

    if (!phonePattern.test(phone)) {
        alert('Please enter a valid 10-digit mobile number!');
        event.preventDefault();
        return false;
    }

    return true; // If all validations pass
});

// Improved search functionality
document.getElementById('searchUsers').addEventListener('keyup', function(e) {
    // Add a small delay to prevent too many requests
    clearTimeout(this.searchTimeout);
    this.searchTimeout = setTimeout(() => {
        document.getElementById('searchForm').submit();
    }, 500);
});

// Add these functions from manage_users.php
document.addEventListener('DOMContentLoaded', function() {
    // Initialize search functionality
    const searchInput = document.getElementById('searchUsers');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 500);
        });
    }

    // Initialize form validation
    const editUserForm = document.getElementById('editUserForm');
    if (editUserForm) {
        editUserForm.addEventListener('submit', function(event) {
            const fname = document.getElementById('edit_user_fname').value.trim();
            const lname = document.getElementById('edit_user_lname').value.trim();
            const email = document.getElementById('edit_user_email').value.trim();
            const mobile = document.getElementById('edit_user_mobile').value.trim();
            const gender = document.getElementById('edit_user_gender').value;

            const emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            const phonePattern = /^[0-9]{10}$/;

            if (fname === '' || lname === '' || gender === '') {
                alert('First name, Last name, and Gender are required fields!');
                event.preventDefault();
                return false;
            }

            if (!emailPattern.test(email)) {
                alert('Please enter a valid email address!');
                event.preventDefault();
                return false;
            }

            if (!phonePattern.test(mobile)) {
                alert('Please enter a valid 10-digit mobile number!');
                event.preventDefault();
                return false;
            }

            return true;
        });
    }

    // Initialize modal close functionality
    const closeButtons = document.getElementsByClassName('close');
    Array.from(closeButtons).forEach(button => {
        button.onclick = function() {
            closeModal('editUserModal');
        }
    });

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('editUserModal');
        if (event.target === modal) {
            closeModal('editUserModal');
        }
    }
});