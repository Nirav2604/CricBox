// Box management specific functionality

// Modal Operations
function showAddBoxModal() {
    document.getElementById('addBoxModal').style.display = 'block';
}

function showSizesModal() {
    document.getElementById('sizesModal').style.display = 'block';
}

function showAddSizeModal() {
    closeModal('sizesModal'); // Close the sizes modal first
    document.getElementById('addSizeModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Edit Box
function editBox(boxId, name, description, price, sizeId, venueId) {
    document.getElementById('edit_box_id').value = boxId;
    document.getElementById('edit_box_name').value = name;
    document.getElementById('edit_box_description').value = description;
    document.getElementById('edit_box_price').value = price;
    document.getElementById('edit_size_id').value = sizeId;
    document.getElementById('edit_venue_id').value = venueId;
    document.getElementById('editBoxModal').style.display = 'block';
}

// Delete Box
function deleteBox(boxId) {
    if (confirm('Are you sure you want to delete this box?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_box';
        input.value = boxId;

        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

// Search Functionality
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('searchBoxes').addEventListener('keyup', function() {
        const searchText = this.value.toLowerCase();
        const boxRows = document.querySelectorAll('.box-row');
        
        boxRows.forEach(row => {
            const boxName = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
            row.style.display = boxName.includes(searchText) ? '' : 'none';
        });
    });
});

// Toggle Details
function toggleDetails(boxId) {
    const detailsRow = document.getElementById('details-' + boxId);
    const allDetails = document.querySelectorAll('.box-details');
    const button = event.target.closest('.see-more-btn');
    const icon = button.querySelector('i');

    // Close all other open details
    allDetails.forEach(detail => {
        if (detail.id !== 'details-' + boxId && detail.classList.contains('active')) {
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

// Form Validation
function validateBoxForm(form) {
    const name = form.querySelector('[name="name"]').value.trim();
    const description = form.querySelector('[name="description"]').value.trim();
    const price = parseFloat(form.querySelector('[name="price"]').value);
    
    if (name.length < 3) {
        alert('Box name must be at least 3 characters long');
        return false;
    }
    
    if (description.length < 10) {
        alert('Description must be at least 10 characters long');
        return false;
    }
    
    if (isNaN(price) || price <= 0) {
        alert('Please enter a valid price');
        return false;
    }
    
    return true;
}

// Initialize Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Form validations
    const addBoxForm = document.querySelector('#addBoxModal form');
    if (addBoxForm) {
        addBoxForm.addEventListener('submit', function(e) {
            if (!validateBoxForm(this)) {
                e.preventDefault();
            }
        });
    }

    const editBoxForm = document.querySelector('#editBoxModal form');
    if (editBoxForm) {
        editBoxForm.addEventListener('submit', function(e) {
            if (!validateBoxForm(this)) {
                e.preventDefault();
            }
        });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }

    // Auto-hide success/error messages
    const messages = document.querySelectorAll('.alert');
    messages.forEach(message => {
        setTimeout(() => {
            message.style.display = 'none';
        }, 5000);
    });

    // Close modal when clicking X
    const closeButtons = document.getElementsByClassName('close');
    for (let button of closeButtons) {
        button.onclick = function() {
            this.closest('.modal').style.display = 'none';
        }
    }
});

// Add these new functions to your existing manage_boxes.js file

function editSize(sizeId, length, width, height) {
    document.getElementById('edit_size_id').value = sizeId;
    document.getElementById('edit_length').value = length;
    document.getElementById('edit_width').value = width;
    document.getElementById('edit_height').value = height;
    document.getElementById('editSizeModal').style.display = 'block';
}

function deleteSize(sizeId) {
    if (confirm('Are you sure you want to delete this size?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input type="hidden" name="delete_size" value="${sizeId}">`;
        document.body.appendChild(form);
        form.submit();
    }
} 