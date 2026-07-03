document.addEventListener('DOMContentLoaded', function() {
    // Initialize form handlers
    if (document.getElementById('feedbackForm')) {
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            const rating = document.querySelector('input[name="rating"]:checked');
            const review = document.getElementById('review').value.trim();

            if (!rating) {
                e.preventDefault();
                alert('Please select a rating');
                return;
            }

            if (!review) {
                e.preventDefault();
                alert('Please write your feedback');
                return;
            }
        });
    }

    // Handle cancel reason dropdown
    const cancelReasonSelect = document.getElementById('cancel_reason');
    const otherCancelReasonGroup = document.getElementById('other_cancel_reason_group');
    const otherCancelReason = document.getElementById('other_cancel_reason');

    if (cancelReasonSelect) {
        cancelReasonSelect.addEventListener('change', function() {
            if (this.value === 'Other') {
                otherCancelReasonGroup.style.display = 'block';
                otherCancelReason.setAttribute('required', 'required');
            } else {
                otherCancelReasonGroup.style.display = 'none';
                otherCancelReason.removeAttribute('required');
            }
        });
    }

    // Handle refund reason dropdown
    const refundReasonSelect = document.getElementById('refund_reason');
    const otherReasonGroup = document.getElementById('other_reason_group');
    const otherReason = document.getElementById('other_reason');

    if (refundReasonSelect) {
        refundReasonSelect.addEventListener('change', function() {
            if (this.value === 'Other') {
                otherReasonGroup.style.display = 'block';
                otherReason.setAttribute('required', 'required');
            } else {
                otherReasonGroup.style.display = 'none';
                otherReason.removeAttribute('required');
            }
        });
    }

    // Search functionality for admin bookings
    document.getElementById('searchBookings')?.addEventListener('keyup', function(e) {
        // Add a small delay to prevent too many requests
        clearTimeout(this.searchTimeout);
        this.searchTimeout = setTimeout(() => {
            document.getElementById('searchForm').submit();
        }, 500);
    });

    // Show booking details modal if viewing details
    const bookingDetailsModal = document.getElementById('bookingDetailsModal');
    if (bookingDetailsModal && bookingDetailsModal.dataset.show === 'true') {
        bookingDetailsModal.style.display = 'block';
    }
});

// Modal functions
function showFeedbackModal(boxId) {
    document.getElementById('feedback_box_id').value = boxId;
    document.getElementById('feedbackModal').style.display = 'block';
}

function showCancelModal(bookingId, boxName, dateTime) {
    document.getElementById('cancel_booking_id').value = bookingId;
    document.getElementById('booking_details').innerHTML = `${boxName}<br>${dateTime}`;
    document.getElementById('cancelModal').style.display = 'block';
}

function showRefundModal(bookingId, paymentId) {
    document.getElementById('refund_booking_id').value = bookingId;
    document.getElementById('refund_payment_id').value = paymentId;
    document.getElementById('refundModal').style.display = 'block';
}

function showViewModal(details) {
    const modal = document.getElementById('viewModal');
    if (modal) {
        document.getElementById('view_box_name').textContent = details.boxName;
        document.getElementById('view_venue').textContent = details.venue;
        document.getElementById('view_date').textContent = details.date;
        document.getElementById('view_time').textContent = details.time;
        document.getElementById('view_duration').textContent = details.duration;
        document.getElementById('view_amount').textContent = details.amount;
        
        if (details.refundStatus) {
            document.getElementById('view_refund_status').textContent = details.refundStatus;
            document.getElementById('refund_status_section').style.display = 'block';
        } else {
            document.getElementById('refund_status_section').style.display = 'none';
        }
        
        modal.style.display = 'block';
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Admin specific functions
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

function cancelBooking(bookingId, userEmail, amount) {
    // Set the booking ID in the modal form
    document.getElementById('cancel_booking_id').value = bookingId;
    
    // Set the maximum refund amount
    document.getElementById('refund_amount').max = amount;
    document.getElementById('refund_amount').value = amount;
    
    // Show the cancellation modal
    document.getElementById('cancellationModal').style.display = 'block';
}
