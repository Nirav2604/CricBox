<?php
include '../includes/config.php';
include '../includes/functions.php';

if(!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Handle venue operations
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['add_venue'])) {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $address = mysqli_real_escape_string($conn, $_POST['address']);
        
        // Handle image upload - store only filename
        $image_name = '';
        if (isset($_FILES['venue_image']) && $_FILES['venue_image']['error'] === UPLOAD_ERR_OK) {
            // Get only the filename
            $image_name = basename($_FILES['venue_image']['name']);
            $upload_path = '../assets/images/venues/' . $image_name;
            
            // Add error logging for file upload
            error_log("Uploading file: " . $upload_path);
            
            if (move_uploaded_file($_FILES['venue_image']['tmp_name'], $upload_path)) {
                error_log("File uploaded successfully");
            } else {
                error_log("File upload failed");
                $_SESSION['error_msg'] = "Error uploading the file.";
                header("Location: manage_venues.php");
                exit();
            }
        }
        
        // Insert into database with just the image name
        $sql = "INSERT INTO Venue_details_tbl (VName, Description, Address, V_Picture) 
                VALUES ('$name', '$description', '$address', '$image_name')";
        
        // Add error logging for SQL
        error_log("SQL Query: " . $sql);
        
        if(mysqli_query($conn, $sql)){
            error_log("Venue added successfully");
            $_SESSION['success_msg'] = "Venue Added successfully!";
        } else {
            error_log("Database error: " . mysqli_error($conn));
            $_SESSION['error_msg'] = "Error Adding venue: " . mysqli_error($conn);
        }
        
    } elseif(isset($_POST['update_venue'])) {
        $venue_id = intval($_POST['venue_id']);
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $address = mysqli_real_escape_string($conn, $_POST['address']);
        
        // Add error logging
        error_log("Updating venue ID: " . $venue_id);
        
        // Start building the SQL query
        $sql = "UPDATE Venue_details_tbl SET 
                VName = '$name', 
                Description = '$description', 
                Address = '$address'";
        
        // Handle image upload if new image is provided
        if (isset($_FILES['venue_image']) && $_FILES['venue_image']['error'] === UPLOAD_ERR_OK) {
            $image_name = basename($_FILES['venue_image']['name']);
            $upload_path = '../assets/images/venues/' . $image_name;
            
            error_log("Uploading new image for update: " . $upload_path);
            
            if (move_uploaded_file($_FILES['venue_image']['tmp_name'], $upload_path)) {
                error_log("Update file uploaded successfully");
                // Add image name to update query
                $sql .= ", V_Picture = '$image_name'";
            } else {
                error_log("Update file upload failed");
                $_SESSION['error_msg'] = "Error uploading the file.";
                header("Location: manage_venues.php");
                exit();
            }
        }
        
        $sql .= " WHERE Venue_id = $venue_id";
        
        // Add error logging for SQL
        error_log("Update SQL Query: " . $sql);
        
        if(mysqli_query($conn, $sql)) {
            error_log("Venue updated successfully");
            $_SESSION['success_msg'] = "Venue details updated successfully!";
        } else {
            error_log("Database update error: " . mysqli_error($conn));
            $_SESSION['error_msg'] = "Error updating venue: " . mysqli_error($conn);
        }
    } elseif(isset($_POST['edit_venue'])) {
        $venue_id = intval($_POST['venue_id']);
        // Fetch the venue details to pre-fill the edit form
        $venue_query = mysqli_query($conn, "SELECT * FROM Venue_details_tbl WHERE Venue_id = $venue_id");
        $venue = mysqli_fetch_assoc($venue_query);
        // Store the venue data in session or pass it to the form directly
        $_SESSION['edit_venue'] = $venue; // Assuming session is started
    } elseif(isset($_POST['delete_venue'])) {
        $venue_id = intval($_POST['venue_id']);
        
        // First check if there are any boxes associated with this venue
        $check_boxes = mysqli_query($conn, "SELECT COUNT(*) as box_count FROM box_details_tbl WHERE Venue_id = $venue_id");
        $box_data = mysqli_fetch_assoc($check_boxes);
        
        if ($box_data['box_count'] > 0) {
            // Venue has associated boxes, cannot delete
            $_SESSION['error_msg'] = "Cannot delete venue: There are boxes associated with this venue. Remove the boxes first or reassign them to another venue.";
        } else {
            // No associated boxes, safe to delete
            $sql = "DELETE FROM Venue_details_tbl WHERE Venue_id = $venue_id";
            if (mysqli_query($conn, $sql)) {
                $_SESSION['success_msg'] = "Venue deleted successfully!";
            } else {
                $_SESSION['error_msg'] = "Error deleting venue: " . mysqli_error($conn);
            }
        }
        header("Location: manage_venues.php"); // Redirect to the same page
        exit();
    }
    
    // Add error logging for redirect
    error_log("Redirecting to manage_venues.php");
    header("Location: manage_venues.php");
    exit();
}

// Fetch all venues
$venues_query = mysqli_query($conn, "SELECT * FROM Venue_details_tbl ORDER BY Venue_id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Venues - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_venues.css">
    <script src="js/manage_venues.js" defer></script>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        <div class="admin-content">
            <h1>Manage Venues</h1>
            <p class="total-count">Total Venues: <?php echo mysqli_num_rows($venues_query); ?></p>
            <div class="search-box">
                <!-- Removed search functionality -->
            </div>

            <div class="action-container">
                <button class="btn-primary" onclick="showAddVenueModal()">
                    <i class="fas fa-plus"></i> Add New Venue
                </button>
            </div>
            
            <!-- Success Message -->
            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="success-message">
                    <?php echo $_SESSION['success_msg']; ?>
                    <?php unset($_SESSION['success_msg']); // Clear the message after displaying ?>
                </div>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="error-message">
                    <?php echo $_SESSION['error_msg']; ?>
                    <?php unset($_SESSION['error_msg']); // Clear the message after displaying ?>
                </div>
            <?php endif; ?>

            <!-- Venues Table -->
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($venue = mysqli_fetch_assoc($venues_query)): ?>
                        <tr class="venue-row">
                            <td><?php echo $venue['Venue_id']; ?></td>
                            <td>
                                <img src="../assets/images/venues/<?php echo htmlspecialchars($venue['V_Picture']); ?>" 
                                     alt="<?php echo htmlspecialchars($venue['VName']); ?>" 
                                     class="venue-image">
                            </td>
                            <td><?php echo htmlspecialchars($venue['VName']); ?></td>
                            <td>
                                <div class="venue-actions">
                                    <div class="button-container">
                                        <button class="see-more-btn" onclick="toggleDetails(<?php echo $venue['Venue_id']; ?>)">
                                            <i class="fas fa-chevron-down"></i> See More
                                        </button>
                                        <button onclick="openEditVenueModal(<?php echo $venue['Venue_id']; ?>, 
                                            '<?php echo addslashes($venue['VName']); ?>', 
                                            '<?php echo addslashes($venue['Description']); ?>', 
                                            '<?php echo addslashes($venue['Address']); ?>')" 
                                                class="btn-edit">Edit</button>
                                        <button onclick="deleteVenue(<?php echo $venue['Venue_id']; ?>)" 
                                                class="btn-delete">Delete</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="venue-details" id="details-<?php echo $venue['Venue_id']; ?>">
                                <div class="details-grid">
                                    <div class="detail-item">
                                        <img src="../assets/images/venues/<?php echo htmlspecialchars($venue['V_Picture']); ?>" 
                                             alt="<?php echo htmlspecialchars($venue['VName']); ?>" 
                                             class="venue-image-large">
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Description</div>
                                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($venue['Description'])); ?></div>
                                        <div class="detail-label" style="margin-top: 15px;">Address</div>
                                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($venue['Address'])); ?></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Venue Modal -->
    <div id="addVenueModal" class="modal">
        <div class="modal-content" style="max-width: 600px; width: 50%; margin: 5% auto;">
            <span class="close" onclick="closeModal('addVenueModal')">&times;</span>
            <h2 style="font-size: 20px; margin-bottom: 20px; color: #333;">Add New Venue</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Venue Name</label>
                    <input type="text" name="name" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Description</label>
                    <textarea name="description" style="width: 100%; height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;" required></textarea>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Address</label>
                    <textarea name="address" style="width: 100%; height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;" required></textarea>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Venue Image</label>
                    <input type="file" name="venue_image" accept="image/*" style="font-size: 14px;" required>
                </div>
                <button type="submit" name="add_venue" class="btn-primary" style="font-size: 14px; padding: 8px 20px;">Add Venue</button>
            </form>
        </div>
    </div>

    <!-- Edit Venue Modal -->
    <div id="editVenueModal" class="modal">
        <div class="modal-content" style="max-width: 600px; width: 50%; margin: 5% auto;">
            <span class="close" onclick="closeModal('editVenueModal')">&times;</span>
            <h2 style="font-size: 20px; margin-bottom: 20px; color: #333;">Edit Venue</h2>
            <form method="POST" enctype="multipart/form-data" id="editVenueForm">
                <input type="hidden" name="venue_id" id="edit_venue_id">
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Venue Name</label>
                    <input type="text" name="name" id="edit_venue_name" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Description</label>
                    <textarea name="description" id="edit_venue_description" style="width: 100%; height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;" required></textarea>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Address</label>
                    <textarea name="address" id="edit_venue_address" style="width: 100%; height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;" required></textarea>
                </div>
                <div class="form-group">
                    <label style="font-size: 14px; font-weight: 500;">Venue Image</label>
                    <input type="file" name="venue_image" accept="image/*" style="font-size: 14px;">
                    <small style="color: #666; font-size: 12px;">Leave empty to keep current image</small>
                </div>
                <button type="submit" name="update_venue" class="btn-primary" style="font-size: 14px; padding: 8px 20px;">Update Venue</button>
            </form>
        </div>
    </div>
</body>
</html>