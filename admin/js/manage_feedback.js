// Feedback management specific functionality will go here 

document.addEventListener('DOMContentLoaded', function() {
    // Check if the success message should be displayed
    const successMessage = document.getElementById('success-message');
    
    if (successMessage && successMessage.textContent.trim() !== '') {
        successMessage.style.display = 'block'; // Show the message
        setTimeout(function() {
            successMessage.style.display = 'none'; // Hide after 3 seconds
        }, 3000);
    }
}); 