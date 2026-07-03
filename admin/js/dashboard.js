function editBox(boxId, name, description, price, sizeId, venueId) {
    document.getElementById('edit_box_id').value = boxId;
    document.getElementById('edit_box_name').value = name;
    document.getElementById('edit_box_description').value = description;
    document.getElementById('edit_box_price').value = price;

    // Set the size and venue IDs
    document.getElementById('edit_size_id').value = sizeId;
    document.getElementById('edit_venue_id').value = venueId;

    // Show the modal
    document.getElementById('editBoxModal').style.display = 'block';
}

// Close modal functionality
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
});
function editBox(boxId, name, description, price, sizeId, venueId) {
    document.getElementById('edit_box_id').value = boxId;
    document.getElementById('edit_box_name').value = name;
    document.getElementById('edit_box_description').value = description;
    document.getElementById('edit_box_price').value = price;

    // Set the size and venue IDs
    document.getElementById('edit_size_id').value = sizeId; // Ensure this ID matches
    document.getElementById('edit_venue_id').value = venueId; // Ensure this ID matches

    // Show the modal
    document.getElementById('editBoxModal').style.display = 'block';
}