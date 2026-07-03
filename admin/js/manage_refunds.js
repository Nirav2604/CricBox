// Refund management specific functionality will go here 

// Show refund modal
function showRefundModal(refundId, action) {
    document.getElementById('modal_refund_id').value = refundId;
    document.getElementById('modal_action').value = action;
    
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const confirmButton = document.getElementById('modalConfirmButton');
    
    if (action === 'approve') {
        modalTitle.textContent = 'Approve Refund';
        modalMessage.textContent = 'Are you sure you want to approve this refund?';
        confirmButton.textContent = 'Approve';
        confirmButton.className = 'btn-primary';
    } else {
        modalTitle.textContent = 'Reject Refund';
        modalMessage.textContent = 'Are you sure you want to reject this refund?';
        confirmButton.textContent = 'Reject';
        confirmButton.className = 'btn-reject';
    }
    
    document.getElementById('refundModal').style.display = 'block';
}

// Close modal
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Show details modal
function showDetailsModal(data) {
    document.getElementById('refundId').textContent = '#' + data.refundId;
    document.getElementById('customerName').textContent = data.customerName;
    document.getElementById('venueName').textContent = data.venueName;
    document.getElementById('boxName').textContent = data.boxName;
    document.getElementById('bookingDate').textContent = data.bookingDate;
    document.getElementById('timeSlot').textContent = data.timeSlot;
    document.getElementById('duration').textContent = data.duration + ' hours';
    document.getElementById('refundStatus').textContent = data.status;
    document.getElementById('refundStatus').className = data.status.toLowerCase();
    
    document.getElementById('detailsModal').style.display = 'block';
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    document.getElementById('searchRefunds').addEventListener('keyup', function(e) {
        clearTimeout(this.searchTimeout);
        this.searchTimeout = setTimeout(() => {
            window.location.href = 'manage_refunds.php?search=' + encodeURIComponent(this.value);
        }, 500);
    });

    // Close modal when clicking on X
    document.querySelectorAll('.close').forEach(closeBtn => {
        closeBtn.addEventListener('click', function() {
            this.closest('.modal').style.display = 'none';
        });
    });

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
}); 