// Search functionality
document.getElementById('searchBookings').addEventListener('keyup', function(e) {
    // Add a small delay to prevent too many requests
    clearTimeout(this.searchTimeout);
    this.searchTimeout = setTimeout(() => {
        document.getElementById('searchForm').submit();
    }, 500);
});

// Show modal if viewing details
document.addEventListener('DOMContentLoaded', function() {
    // Show booking details modal if viewing details
    const bookingDetailsModal = document.getElementById('bookingDetailsModal');
    if (bookingDetailsModal && bookingDetailsModal.style.display === 'block') {
        document.getElementById('bookingDetailsModal').style.display = 'block';
    }

    // Handle search functionality
    const searchInput = document.getElementById('searchBookings');
    if(searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 500);
        });
    }

    // Auto hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 300);
        }, 5000);
    });

    // Handle view button clicks
    const viewButtons = document.querySelectorAll('.btn-view');
    viewButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            if (form) {
                form.submit();
            }
        });
    });
});

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function cancelBooking(bookingId, userEmail, amount) {
    // Set the booking ID in the modal form
    document.getElementById('cancel_booking_id').value = bookingId;
    
    // Set the maximum refund amount
    document.getElementById('refund_amount').max = amount;
    document.getElementById('refund_amount').value = amount;
    
    // Show the cancellation modal
    document.getElementById('cancellationModal').style.display = 'block';
}

function proceedWithCancellation(event) {
    event.preventDefault();
    
    const form = document.getElementById('cancellationForm');
    const reason = document.getElementById('cancel_reason').value.trim();
    const refundAmount = parseFloat(document.getElementById('refund_amount').value);
    
    if (!reason) {
        alert('Please provide a cancellation reason');
        return;
    }
    
    if (isNaN(refundAmount) || refundAmount < 0) {
        alert('Please enter a valid refund amount');
        return;
    }
    
    // Show processing modal
    document.getElementById('cancellationModal').style.display = 'none';
    document.getElementById('refundModal').style.display = 'block';
    
    // Submit the form
    form.submit();
}

// Handle responsive table
function handleResponsiveTable() {
    if (window.innerWidth < 768) {
        const tables = document.querySelectorAll('.admin-table');
        tables.forEach(table => {
            table.classList.add('responsive');
        });
    }
}

window.addEventListener('resize', handleResponsiveTable);
window.addEventListener('load', handleResponsiveTable);

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(amount);
}

// Format date
function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-IN', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(tooltip => {
        tooltip.addEventListener('mouseover', function(e) {
            const tip = document.createElement('div');
            tip.className = 'tooltip';
            tip.textContent = this.dataset.tooltip;
            document.body.appendChild(tip);
            
            const rect = this.getBoundingClientRect();
            tip.style.top = rect.bottom + 5 + 'px';
            tip.style.left = rect.left + (rect.width - tip.offsetWidth) / 2 + 'px';
        });
        
        tooltip.addEventListener('mouseout', function() {
            const tooltips = document.querySelectorAll('.tooltip');
            tooltips.forEach(t => t.remove());
        });
    });
});

// Show modal if viewing details
function showBookingDetails() {
    const modal = document.getElementById('bookingDetailsModal');
    if (modal) {
        modal.style.display = 'block';
    }
}

// Check URL parameters on page load
document.addEventListener('DOMContentLoaded', function() {
    // Show modal if view_booking parameter exists
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('view_booking')) {
        showBookingDetails();
    }
}); 