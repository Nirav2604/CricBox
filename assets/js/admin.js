function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('collapsed');
}
 // Function to hide the success message after a delay
 window.onload = function() {
    const successMessage = document.querySelector('.success-message');
    if (successMessage) {
        setTimeout(() => {
            successMessage.style.display = 'none'; // Hide the message
        }, 5000); // Change 5000 to 4000 for 4 seconds
    }
};
document.getElementById('searchUsers').addEventListener('keyup', function() {
    const searchText = this.value.toLowerCase();
    const tableRows = document.querySelectorAll('.admin-table tbody tr');
    
    tableRows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchText) ? '' : 'none';
    });
});

function editBox(box) {
    console.log("Edit Box function called", box); // Debugging line
    if (!box) {
        console.error("No box data provided");
        return;
    }

    // Check each element before setting its value
    const boxIdElement = document.getElementById('edit_box_id');
    const venueIdElement = document.getElementById('edit_venue_id');
    const sizeIdElement = document.getElementById('edit_size_id');
    const boxNameElement = document.getElementById('edit_box_name');
    const boxDescriptionElement = document.getElementById('edit_box_description');
    const boxPriceElement = document.getElementById('edit_box_price');

    if (boxIdElement) boxIdElement.value = box.Box_id;
    else console.error("Element with ID 'edit_box_id' not found");

    if (venueIdElement) venueIdElement.value = box.Venue_id;
    else console.error("Element with ID 'edit_venue_id' not found");

    if (sizeIdElement) sizeIdElement.value = box.Size_id;
    else console.error("Element with ID 'edit_size_id' not found");

    if (boxNameElement) boxNameElement.value = box.BName;
    else console.error("Element with ID 'edit_box_name' not found");

    if (boxDescriptionElement) boxDescriptionElement.value = box.Description;
    else console.error("Element with ID 'edit_box_description' not found");

    if (boxPriceElement) boxPriceElement.value = box.Price;
    else console.error("Element with ID 'edit_box_price' not found");

    // Show the edit modal
    const modal = document.getElementById('editBoxModal');
    if (modal) {
        modal.style.display = 'block';
    } else {
        console.error("Modal not found");
    }
}