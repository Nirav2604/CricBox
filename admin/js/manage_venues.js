// Venue management specific functionality will go here 

function showAddVenueModal() {
    document.getElementById('addVenueModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function deleteVenue(venueId) {
    if (confirm('Are you sure you want to delete this venue?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'manage_venues.php';

        // Create a hidden input for the venue ID
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'venue_id';
        input.value = venueId;

        // Create a hidden input for the delete action
        const deleteInput = document.createElement('input');
        deleteInput.type = 'hidden';
        deleteInput.name = 'delete_venue';
        deleteInput.value = '1';

        // Append inputs to the form
        form.appendChild(input);
        form.appendChild(deleteInput);

        // Append the form to the body and submit it
        document.body.appendChild(form);
        form.submit();
    }
}

function openEditVenueModal(venueId, venueName, venueDescription, venueAddress) {
    document.getElementById('edit_venue_id').value = venueId;
    document.getElementById('edit_venue_name').value = venueName;
    document.getElementById('edit_venue_description').value = venueDescription;
    document.getElementById('edit_venue_address').value = venueAddress;
    document.getElementById('editVenueModal').style.display = 'block';
}

// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target.className === 'modal') {
        event.target.style.display = 'none';
    }
}

// Hide success message after delay
window.onload = function() {
    const successMessage = document.querySelector('.success-message');
    if (successMessage) {
        setTimeout(() => {
            successMessage.style.display = 'none';
        }, 5000);
    }
};

// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('searchVenues').addEventListener('keyup', function() {
        const searchText = this.value.toLowerCase();
        const venueRows = document.querySelectorAll('.venue-row');
        
        venueRows.forEach(row => {
            const venueName = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
            
            if (venueName.includes(searchText)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});

function toggleDetails(venueId) {
    const detailsRow = document.getElementById('details-' + venueId);
    const allDetails = document.querySelectorAll('.venue-details');
    const button = event.target.closest('.see-more-btn');
    const icon = button.querySelector('i');

    // Close all other open details
    allDetails.forEach(detail => {
        if (detail.id !== 'details-' + venueId && detail.classList.contains('active')) {
            detail.classList.remove('active');
            const prevButton = detail.parentElement.previousElementSibling.querySelector('.see-more-btn');
            if (prevButton) {
                prevButton.innerHTML = '<i class="fas fa-chevron-down"></i> See More';
            }
        }
    });

    // Toggle current details
    if (detailsRow.classList.contains('active')) {
        detailsRow.classList.remove('active');
        button.innerHTML = '<i class="fas fa-chevron-down"></i> See More';
    } else {
        detailsRow.classList.add('active');
        button.innerHTML = '<i class="fas fa-chevron-up"></i> See Less';
    }
} 