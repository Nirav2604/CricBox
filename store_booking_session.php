<?php
session_start();

// Validate that all required fields are present
$required_fields = ['box_id', 'booking_date', 'selected_time', 'duration', 'box_price', 'venue_name', 'box_name'];
$missing_fields = [];

foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || empty($_POST[$field])) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
    ]);
    exit;
}

// Store booking details in session
$_SESSION['booking'] = [
    'box_id' => intval($_POST['box_id']),
    'booking_date' => $_POST['booking_date'],
    'selected_time' => $_POST['selected_time'],
    'duration' => intval($_POST['duration']),
    'box_price' => floatval($_POST['box_price']),
    'venue_name' => $_POST['venue_name'],
    'box_name' => $_POST['box_name'],
    'end_time' => date('H:i', strtotime($_POST['selected_time'] . ' + ' . $_POST['duration'] . ' hours'))
];

echo json_encode(['success' => true]);
?> 