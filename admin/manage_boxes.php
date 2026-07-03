<?php
include '../includes/config.php';
include '../includes/functions.php';

if (!isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Handle box operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_box'])) {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $price = floatval($_POST['price']);
        $venue_id = intval($_POST['venue_id']);
        $size_id = intval($_POST['size_id']);

        // Handle image upload
        $image_name = '';
        if (isset($_FILES['box_image']) && $_FILES['box_image']['error'] === 0) {
            $image_path = uploadImage($_FILES['box_image'], '../assets/images/boxes/');
            $image_name = basename($image_path);
        }

        $sql = "INSERT INTO Box_details_tbl (BName, B_Picture, Description, Price, Venue_id, Size_id) 
                VALUES ('$name', '$image_name', '$description', $price, $venue_id, $size_id)";
        
        if(mysqli_query($conn, $sql)) {
            $_SESSION['success_msg'] = "Box added successfully!";
        } else {
            $_SESSION['error_msg'] = "Error adding box: " . mysqli_error($conn);
        }
        header("Location: manage_boxes.php");
        exit();
    } 
    
    elseif (isset($_POST['update_box'])) {
        $box_id = intval($_POST['box_id']);
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $price = floatval($_POST['price']);
        $venue_id = intval($_POST['venue_id']);
        $size_id = intval($_POST['size_id']);

        $sql = "UPDATE Box_details_tbl SET 
                BName = '$name', 
                Description = '$description',
                Price = $price,
                Venue_id = $venue_id,
                Size_id = $size_id";

        if (isset($_FILES['box_image']) && $_FILES['box_image']['size'] > 0) {
            $image_path = uploadImage($_FILES['box_image'], '../assets/images/boxes/');
            if ($image_path) {
                $image_name = basename($image_path);
                $sql .= ", B_Picture = '$image_name'";
            }
        }

        $sql .= " WHERE Box_id = $box_id";

        if (mysqli_query($conn, $sql)) {
            $_SESSION['success_msg'] = "Box updated successfully!";
        } else {
            $_SESSION['error_msg'] = "Error updating box: " . mysqli_error($conn);
        }
        header("Location: manage_boxes.php");
        exit();
    } 
    
    elseif (isset($_POST['delete_box'])) {
        $box_id = intval($_POST['delete_box']);
        
        mysqli_begin_transaction($conn);
        
        try {
            // Delete all related records
            deleteRelatedRecords($conn, $box_id);
            
            // Delete box image
            deleteBoxImage($conn, $box_id);

            // Delete the box
            if (!mysqli_query($conn, "DELETE FROM Box_details_tbl WHERE Box_id = $box_id")) {
                throw new Exception("Error deleting box: " . mysqli_error($conn));
            }

            mysqli_commit($conn);
            $_SESSION['success_msg'] = "Box deleted successfully!";
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error_msg'] = $e->getMessage();
        }
        
        header("Location: manage_boxes.php");
        exit();
    }

    // Handle size operations
    if (isset($_POST['add_size'])) {
        $length = intval($_POST['length']);
        $width = intval($_POST['width']);
        $height = intval($_POST['height']);
        
        $sql = "INSERT INTO Box_Size_tbl (Length, Width, Height) VALUES ($length, $width, $height)";
        
        if(mysqli_query($conn, $sql)) {
            $_SESSION['success_msg'] = "Size added successfully!";
        } else {
            $_SESSION['error_msg'] = "Error adding size: " . mysqli_error($conn);
        }
        header("Location: manage_boxes.php");
        exit();
    }
    
    elseif (isset($_POST['update_size'])) {
        $size_id = intval($_POST['size_id']);
        $length = intval($_POST['length']);
        $width = intval($_POST['width']);
        $height = intval($_POST['height']);
        
        $sql = "UPDATE Box_Size_tbl SET 
                Length = $length,
                Width = $width,
                Height = $height
                WHERE Size_ID = $size_id";
        
        if(mysqli_query($conn, $sql)) {
            $_SESSION['success_msg'] = "Size updated successfully!";
        } else {
            $_SESSION['error_msg'] = "Error updating size: " . mysqli_error($conn);
        }
        header("Location: manage_boxes.php");
        exit();
    }
    
    elseif (isset($_POST['delete_size'])) {
        $size_id = intval($_POST['delete_size']);
        
        // Check if size is being used by any boxes
        $check_sql = "SELECT COUNT(*) as count FROM Box_details_tbl WHERE Size_id = $size_id";
        $result = mysqli_query($conn, $check_sql);
        $row = mysqli_fetch_assoc($result);
        
        if ($row['count'] > 0) {
            $_SESSION['error_msg'] = "Cannot delete size as it is being used by existing boxes.";
        } else {
            $sql = "DELETE FROM Box_Size_tbl WHERE Size_ID = $size_id";
            if(mysqli_query($conn, $sql)) {
                $_SESSION['success_msg'] = "Size deleted successfully!";
            } else {
                $_SESSION['error_msg'] = "Error deleting size: " . mysqli_error($conn);
            }
        }
        header("Location: manage_boxes.php");
        exit();
    }
}

// Fetch data for display
$boxes_query = mysqli_query($conn, "
    SELECT b.*, v.VName, s.Length, s.Width, s.Height 
    FROM Box_details_tbl b
    LEFT JOIN Venue_details_tbl v ON b.Venue_id = v.Venue_id
    LEFT JOIN Box_Size_tbl s ON b.Size_id = s.Size_ID
    ORDER BY b.Box_id ASC
");

$venues_query = mysqli_query($conn, "SELECT * FROM Venue_details_tbl");
$sizes_query = mysqli_query($conn, "SELECT * FROM Box_Size_tbl");

if (!$venues_query || mysqli_num_rows($venues_query) == 0) {
    die("No venues found: " . mysqli_error($conn));
}
if (!$sizes_query || mysqli_num_rows($sizes_query) == 0) {
    die("No sizes found: " . mysqli_error($conn));
}

function deleteRelatedRecords($conn, $box_id) {
    $tables = [
        'Feedback_details_tbl' => "DELETE FROM Feedback_details_tbl WHERE Box_id = $box_id",
        'Refund_details_tbl' => "DELETE FROM Refund_details_tbl 
                                WHERE Payment_id IN (
                                    SELECT p.Payment_id 
                                    FROM Payment_details_tbl p
                                    JOIN Booking_details_tbl b ON p.Booking_id = b.Booking_id
                                    WHERE b.Box_id = $box_id
                                )",
        'Payment_details_tbl' => "DELETE FROM Payment_details_tbl 
                                 WHERE Booking_id IN (
                                     SELECT Booking_id 
                                     FROM Booking_details_tbl 
                                     WHERE Box_id = $box_id
                                 )",
        'Booking_details_tbl' => "DELETE FROM Booking_details_tbl WHERE Box_id = $box_id"
    ];

    foreach ($tables as $table => $query) {
        if (!mysqli_query($conn, $query)) {
            throw new Exception("Error deleting from $table: " . mysqli_error($conn));
        }
    }
}

function deleteBoxImage($conn, $box_id) {
    $result = mysqli_query($conn, "SELECT B_Picture FROM Box_details_tbl WHERE Box_id = $box_id");
    if ($row = mysqli_fetch_assoc($result)) {
        $image_file = '../assets/images/boxes/' . $row['B_Picture'];
        if (file_exists($image_file)) {
            unlink($image_file);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Boxes - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet"> -->
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/manage_boxes.css">
    <script src="js/manage_boxes.js" defer></script>
</head>

<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>

        <div class="admin-content">
            <h1>Manage Boxes</h1>
            <p class="total-count">Total Boxes: <?php echo mysqli_num_rows($boxes_query); ?></p>

            <div class="search-container">
                <!-- Removed search functionality -->
            </div>
            
            <div class="action-container">
                <button class="btn-primary" id="addb" onclick="showAddBoxModal()">
                    <i class="fas fa-plus"></i> Add New Box
                </button>
                <button class="btn-primary" id="addb" onclick="showSizesModal()">
                    <i class="fas fa-ruler"></i> Manage Sizes
                </button>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="success-message">
                    <?php 
                    echo $_SESSION['success_msg'];
                    unset($_SESSION['success_msg']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="error-message">
                    <?php 
                    echo $_SESSION['error_msg'];
                    unset($_SESSION['error_msg']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Boxes Table -->
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($box = mysqli_fetch_assoc($boxes_query)): ?>
                        <tr class="box-row">
                            <td><?php echo $box['Box_id']; ?></td>
                            <td>
                                <img src="../assets/images/boxes/<?php echo htmlspecialchars($box['B_Picture']); ?>"
                                    alt="<?php echo htmlspecialchars($box['BName']); ?>"
                                    class="box-image">
                            </td>
                            <td><?php echo htmlspecialchars($box['BName']); ?></td>
                            <td>₹<?php echo $box['Price']; ?></td>
                            <td class="action-buttons">
                                <div class="button-container">
                                    <button class="see-more-btn" onclick="toggleDetails(<?php echo $box['Box_id']; ?>)">
                                        <i class="fas fa-chevron-down"></i> See More
                                    </button>
                                    <button type="button" 
                                            id="boxedit" 
                                            onclick="editBox(<?php echo $box['Box_id']; ?>, '<?php echo addslashes($box['BName']); ?>', '<?php echo addslashes($box['Description']); ?>', <?php echo $box['Price']; ?>, <?php echo $box['Venue_id']; ?>, <?php echo $box['Size_id']; ?>)">
                                        Edit
                                    </button>
                                    <button type="button" 
                                            id="boxdel"
                                            onclick="deleteBox(<?php echo $box['Box_id']; ?>)">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="5" class="box-details" id="details-<?php echo $box['Box_id']; ?>">
                                <div class="details-grid">
                                    <div class="detail-item">
                                        <img src="../assets/images/boxes/<?php echo htmlspecialchars($box['B_Picture']); ?>" 
                                            alt="<?php echo htmlspecialchars($box['BName']); ?>" 
                                            class="box-image-large">
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Description</div>
                                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($box['Description'])); ?></div>
                                        <div class="detail-label" style="margin-top: 15px;">Venue</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($box['VName']); ?></div>
                                        <div class="detail-label" style="margin-top: 15px;">Size</div>
                                        <div class="detail-value">
                                            <?php echo $box['Length'] . 'x' . $box['Width'] . 'x' . $box['Height']; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Add Box Modal -->
    <div id="addBoxModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addBoxModal')">&times;</span>
            <h2>Add New Box</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="venue">Venue:</label>
                    <select name="venue_id" required>
                        <?php 
                        mysqli_data_seek($venues_query, 0);
                        while ($venue = mysqli_fetch_assoc($venues_query)): 
                        ?>
                            <option value="<?php echo $venue['Venue_id']; ?>"><?php echo $venue['VName']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Box Size</label>
                    <select name="size_id" required>
                        <?php 
                        mysqli_data_seek($sizes_query, 0);
                        while ($size = mysqli_fetch_assoc($sizes_query)): 
                        ?>
                            <option value="<?php echo $size['Size_ID']; ?>">
                                <?php echo $size['Length'] . 'x' . $size['Width'] . 'x' . $size['Height']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Box Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label>Price (per hour)</label>
                    <input type="number" name="price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Box Image</label>
                    <input type="file" name="box_image" accept="image/*">
                </div>
                <button type="submit" name="add_box" class="btn-primary">Add Box</button>
            </form>
        </div>
    </div>
    <!-- Edit Box Modal -->
    <div id="editBoxModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editBoxModal')">&times;</span>
            <h2>Edit Box</h2>
            <form method="POST" id="editBoxForm" enctype="multipart/form-data">
                <input type="hidden" name="box_id" id="edit_box_id">
                <div class="form-group">
                    <label>Box Name</label>
                    <input type="text" name="name" id="edit_box_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_box_description" required></textarea>
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <input type="number" name="price" id="edit_box_price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Box Size</label>
                    <select id="edit_size_id" name="size_id" required>
                        <?php 
                        mysqli_data_seek($sizes_query, 0);
                        while ($size = mysqli_fetch_assoc($sizes_query)): 
                        ?>
                            <option value="<?php echo htmlspecialchars($size['Size_ID']); ?>">
                                <?php echo htmlspecialchars($size['Length'] . 'x' . $size['Width'] . 'x' . $size['Height']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Venue</label>
                    <select id="edit_venue_id" name="venue_id" required>
                        <?php 
                        mysqli_data_seek($venues_query, 0);
                        while ($venue = mysqli_fetch_assoc($venues_query)): 
                        ?>
                            <option value="<?php echo htmlspecialchars($venue['Venue_id']); ?>">
                                <?php echo htmlspecialchars($venue['VName']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Box Image (optional)</label>
                    <input type="file" name="box_image" accept="image/*">
                </div>
                <button type="submit" name="update_box" class="btn-primary">Update Box</button>
            </form>
        </div>
    </div>
    <!-- Add this hidden form at the bottom of your page -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="delete_box" value="">
    </form>
    <!-- Add this modal at the bottom of your file -->
    <div id="sizesModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('sizesModal')">&times;</span>
            <h2>Manage Box Sizes</h2>
            
            <!-- Add button -->
            <button class="btn-add-size" onclick="toggleAddSizeForm()">
                <i class="fas fa-plus"></i> Add Size
            </button>

            <!-- Add Size Form (hidden by default) -->
            <form method="POST" id="addSizeForm" style="display: none; margin-top: 20px;">
                <div class="form-group">
                    <label>Length (cm)</label>
                    <input type="number" name="length" required>
                </div>
                <div class="form-group">
                    <label>Width (cm)</label>
                    <input type="number" name="width" required>
                </div>
                <div class="form-group">
                    <label>Height (cm)</label>
                    <input type="number" name="height" required>
                </div>
                <div class="button-container">
                    <button type="submit" name="add_size" class="btn-primary">Save</button>
                    <button type="button" onclick="toggleAddSizeForm()" class="btn-cancel">Cancel</button>
                </div>
            </form>

            <!-- Sizes Table -->
            <table class="admin-table" style="margin-top: 20px;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Length</th>
                        <th>Width</th>
                        <th>Height</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="sizesTableBody">
                    <?php
                    $sizes_query = mysqli_query($conn, "SELECT * FROM Box_Size_tbl ORDER BY Size_ID ASC");
                    while($size = mysqli_fetch_assoc($sizes_query)): 
                    ?>
                        <tr>
                            <td><?php echo $size['Size_ID']; ?></td>
                            <td><?php echo $size['Length']; ?></td>
                            <td><?php echo $size['Width']; ?></td>
                            <td><?php echo $size['Height']; ?></td>
                            <td>
                                <div class="button-container">
                                    <button onclick="editSize(<?php echo $size['Size_ID']; ?>, 
                                        <?php echo $size['Length']; ?>, 
                                        <?php echo $size['Width']; ?>, 
                                        <?php echo $size['Height']; ?>)" 
                                        id="boxedit">Edit</button>
                                    <button onclick="deleteSize(<?php echo $size['Size_ID']; ?>)" 
                                        id="boxdel">Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Edit Size Modal -->
    <div id="editSizeModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editSizeModal')">&times;</span>
            <h2>Edit Size</h2>
            <form method="POST" id="editSizeForm">
                <input type="hidden" name="size_id" id="edit_size_id">
                <div class="form-group">
                    <label>Length (cm)</label>
                    <input type="number" name="length" id="edit_length" required>
                </div>
                <div class="form-group">
                    <label>Width (cm)</label>
                    <input type="number" name="width" id="edit_width" required>
                </div>
                <div class="form-group">
                    <label>Height (cm)</label>
                    <input type="number" name="height" id="edit_height" required>
                </div>
                <button type="submit" name="update_size" class="btn-primary">Update</button>
            </form>
        </div>
    </div>
    <!-- Add this to your JavaScript -->
    <script>
    function toggleAddSizeForm() {
        const form = document.getElementById('addSizeForm');
        if (form.style.display === 'none') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
            // Clear form inputs when hiding
            form.reset();
        }
    }
// Search functionality
document.querySelector('.search-input').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('searchForm').submit();
    }
});
    function showSizesModal() {
        document.getElementById('sizesModal').style.display = 'block';
        // Hide add form when opening modal
        document.getElementById('addSizeForm').style.display = 'none';
    }

    function editSize(sizeId, length, width, height) {
        document.getElementById('edit_size_id').value = sizeId;
        document.getElementById('edit_length').value = length;
        document.getElementById('edit_width').value = width;
        document.getElementById('edit_height').value = height;
        document.getElementById('editSizeModal').style.display = 'block';
    }

    function deleteSize(sizeId) {
        if(confirm('Are you sure you want to delete this size?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete_size';
            input.value = sizeId;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
</body>

</html>