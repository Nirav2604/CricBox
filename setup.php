<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cricket_booking";

// Create connection without database
$conn = mysqli_connect($servername, $username, $password);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if (mysqli_query($conn, $sql)) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . mysqli_error($conn) . "<br>";
}

// Select the database
mysqli_select_db($conn, $dbname);

// Create User_details_tbl
$sql = "CREATE TABLE IF NOT EXISTS User_details_tbl (
    User_ID INT(3) AUTO_INCREMENT PRIMARY KEY,
    Email VARCHAR(50) UNIQUE NOT NULL,
    Fname VARCHAR(30) NOT NULL,
    Lname VARCHAR(30) NOT NULL,
    Password VARCHAR(255) NOT NULL,
    Mobile_No VARCHAR(10) UNIQUE NOT NULL,
    Gender VARCHAR(20) NOT NULL CHECK (Gender IN ('Male', 'Female')),
    Profile_Picture VARCHAR(255),
    Acc_Status BOOLEAN NOT NULL DEFAULT 1,
    IsAdmin BOOLEAN NOT NULL DEFAULT 0
)";

if (mysqli_query($conn, $sql)) {
    echo "User_details_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Venue_details_tbl
$sql = "CREATE TABLE IF NOT EXISTS Venue_details_tbl (
    Venue_id INT(3) AUTO_INCREMENT PRIMARY KEY,
    VName VARCHAR(40) NOT NULL,
    Description VARCHAR(255) NOT NULL,
    Address VARCHAR(255) NOT NULL,
    V_Picture VARCHAR(255)
)";

if (mysqli_query($conn, $sql)) {
    echo "Venue_details_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Box_Size_tbl
$sql = "CREATE TABLE IF NOT EXISTS Box_Size_tbl (
    Size_ID INT(3) AUTO_INCREMENT PRIMARY KEY,
    Height INT(3) NOT NULL,
    Width INT(3) NOT NULL,
    Length INT(3) NOT NULL
)";

if (mysqli_query($conn, $sql)) {
    echo "Box_Size_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Box_details_tbl
$sql = "CREATE TABLE IF NOT EXISTS Box_details_tbl (
    Box_id INT(3) AUTO_INCREMENT PRIMARY KEY,
    Venue_id INT(3),
    Size_id INT(3),
    BName VARCHAR(40) NOT NULL,
    B_Picture VARCHAR(255),
    Price DECIMAL(6,2) NOT NULL,
    Description VARCHAR(255) NOT NULL,
    FOREIGN KEY (Venue_id) REFERENCES Venue_details_tbl(Venue_id),
    FOREIGN KEY (Size_id) REFERENCES Box_Size_tbl(Size_ID)
)";

if (mysqli_query($conn, $sql)) {
    echo "Box_details_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Booking_details_tbl
$sql = "CREATE TABLE IF NOT EXISTS Booking_details_tbl (
    Booking_id INT(3) AUTO_INCREMENT PRIMARY KEY,
    User_ID INT(3),
    Box_id INT(3),
    Current_DateTime DATETIME NOT NULL,
    DateofBooking DATE NOT NULL,
    Booking_status BOOLEAN NOT NULL DEFAULT 1,
    Start_Hour TIME NOT NULL,
    End_hour TIME NOT NULL,
    Duration INT(2) NOT NULL CHECK (Duration <= 12),
    FOREIGN KEY (User_ID) REFERENCES User_details_tbl(User_ID),
    FOREIGN KEY (Box_id) REFERENCES Box_details_tbl(Box_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Booking_details_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Payment_details_tbl
$sql = "CREATE TABLE IF NOT EXISTS Payment_details_tbl (
    Payment_id INT(3) AUTO_INCREMENT PRIMARY KEY,
    User_ID INT(3),
    Booking_id INT(3),
    Transaction_id VARCHAR(20) NOT NULL,
    Payment_mode VARCHAR(20) NOT NULL,
    Payment_Amount DECIMAL(7,2) NOT NULL,
    Payment_Datetime DATETIME NOT NULL,
    Payment_Status BOOLEAN NOT NULL DEFAULT 0,
    FOREIGN KEY (User_ID) REFERENCES User_details_tbl(User_ID),
    FOREIGN KEY (Booking_id) REFERENCES Booking_details_tbl(Booking_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Payment_details_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Feedback_details_tbl
$sql = "CREATE TABLE IF NOT EXISTS Feedback_details_tbl (
    Feedback_id INT(5) AUTO_INCREMENT PRIMARY KEY,
    User_ID INT(3),
    Box_id INT(3),
    Rating INT(1) NOT NULL,
    Review VARCHAR(255) NOT NULL,
    Feedback_datetime DATETIME NOT NULL,
    FOREIGN KEY (User_ID) REFERENCES User_details_tbl(User_ID),
    FOREIGN KEY (Box_id) REFERENCES Box_details_tbl(Box_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Feedback_details_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Create Refund_tbl
$sql = "CREATE TABLE IF NOT EXISTS Refund_details_tbl (
    Refund_id INT(3) AUTO_INCREMENT PRIMARY KEY,
    Payment_id INT(3),
    Refund_reason VARCHAR(255) NOT NULL,
    Refund_Mode VARCHAR(20) NOT NULL,
    R_Transaction_id VARCHAR(20) NOT NULL,
    Refund_Amount DECIMAL(7,2) NOT NULL,
    Refund_Datetime DATETIME NOT NULL,
    Refund_status VARCHAR(20) NOT NULL CHECK (Refund_status IN ('Requested', 'Refunded', 'Rejected')),
    FOREIGN KEY (Payment_id) REFERENCES Payment_details_tbl(Payment_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Refund_tbl created successfully<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// Insert data into User_details_tbl
$sql = "INSERT INTO User_details_tbl (Email, Fname, Lname, Password, Mobile_No, Gender, Profile_Picture, Acc_Status, IsAdmin) VALUES
('admin@gmail.com', 'Rajesh', 'Kumar', 'admin123', '9876543210', 'Male', 'profile1.jpg', 1, 1),
('amit.sharma@gmail.com', 'Amit', 'Sharma', 'password123', '9876543211', 'Male', 'profile2.jpg', 1, 0),
('priya.patel@gmail.com', 'Priya', 'Patel', 'password123', '9876543212', 'Female', 'profile3.jpg', 1, 0),
('vikram.singh@gmail.com', 'Vikram', 'Singh', 'password123', '9876543213', 'Male', 'profile4.jpg', 1, 0),
('neha.gupta@gmail.com', 'Neha', 'Gupta', 'password123', '9876543214', 'Female', 'profile5.jpg', 1, 0),
('rahul.verma@gmail.com', 'Rahul', 'Verma', 'password123', '9876543215', 'Male', 'profile6.jpg', 1, 0),
('ananya.desai@gmail.com', 'Ananya', 'Desai', 'password123', '9876543216', 'Female', 'profile7.jpg', 1, 0),
('suresh.joshi@cricket.com', 'Suresh', 'Joshi', 'password123', '9876543217', 'Male', 'profile8.jpg', 1, 0),
('meera.shah@gmail.com', 'Meera', 'Shah', 'password123', '9876543218', 'Female', 'profile9.jpg', 1, 0),
('karan.malhotra@gmail.com', 'Karan', 'Malhotra', 'password123', '9876543219', 'Male', 'profile10.jpg', 1, 0)";

if (mysqli_query($conn, $sql)) {
    echo "User data inserted successfully<br>";
} else {
    echo "Error inserting user data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Venue_details_tbl
$sql = "INSERT INTO Venue_details_tbl (VName, Description, Address, V_Picture) VALUES
('Ahmedabad Cricket Arena', 'Premier cricket facility with state-of-the-art amenities', 'Navrangpura, Ahmedabad, Gujarat 380009', 'ahmedabad_venue1.jpg'),
('Ahmedabad Cricket Hub', 'Modern cricket facility in the heart of Ahmedabad', 'Satellite, Ahmedabad, Gujarat 380015', 'ahmedabad_venue2.jpg'),
('Ahmedabad Cricket Center', 'Finest cricket facility with covered boxes', 'Bopal, Ahmedabad, Gujarat 380058', 'ahmedabad_venue3.jpg')";

if (mysqli_query($conn, $sql)) {
    echo "Venue data inserted successfully<br>";
} else {
    echo "Error inserting venue data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Box_Size_tbl
$sql = "INSERT INTO Box_Size_tbl (Height, Width, Length) VALUES
(10, 8, 22),
(12, 10, 24),
(15, 12, 26)";

if (mysqli_query($conn, $sql)) {
    echo "Box size data inserted successfully<br>";
} else {
    echo "Error inserting box size data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Box_details_tbl
$sql = "INSERT INTO Box_details_tbl (Venue_id, Size_id, BName, B_Picture, Price, Description) VALUES
(1, 1, 'Navrangpura Premium Box 1', 'ahmedabad_box1.jpg', 1500.00, 'Standard cricket box with basic amenities'),
(1, 2, 'Navrangpura Deluxe Box 2', 'ahmedabad_box2.jpg', 2000.00, 'Deluxe cricket box with enhanced facilities'),
(1, 3, 'Navrangpura Elite Box 3', 'ahmedabad_box3.jpg', 2500.00, 'Elite cricket box with premium facilities'),
(2, 1, 'Satellite Premium Box 1', 'ahmedabad_box4.jpg', 1400.00, 'Standard cricket box with basic amenities'),
(2, 2, 'Satellite Deluxe Box 2', 'ahmedabad_box5.jpg', 1900.00, 'Deluxe cricket box with enhanced facilities'),
(2, 3, 'Satellite Elite Box 3', 'ahmedabad_box6.jpg', 2400.00, 'Elite cricket box with premium facilities'),
(3, 1, 'Bopal Premium Box 1', 'ahmedabad_box7.jpg', 1600.00, 'Standard cricket box with basic amenities'),
(3, 2, 'Bopal Deluxe Box 2', 'ahmedabad_box8.jpg', 2100.00, 'Deluxe cricket box with enhanced facilities'),
(3, 3, 'Bopal Elite Box 3', 'ahmedabad_box9.jpg', 2600.00, 'Elite cricket box with premium facilities')";

if (mysqli_query($conn, $sql)) {
    echo "Box details data inserted successfully<br>";
} else {
    echo "Error inserting box details data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Booking_details_tbl
$sql = "INSERT INTO Booking_details_tbl (User_ID, Box_id, Current_DateTime, DateofBooking, Booking_status, Start_Hour, End_hour, Duration) VALUES
(2, 1, '2025-03-01 10:15:00', '2025-03-15', 1, '10:00:00', '12:00:00', 2),
(3, 2, '2025-03-02 11:30:00', '2025-03-16', 1, '14:00:00', '16:00:00', 2),
(4, 3, '2025-03-03 09:45:00', '2025-03-17', 1, '09:00:00', '12:00:00', 3),
(5, 4, '2025-03-04 14:20:00', '2025-03-18', 1, '16:00:00', '18:00:00', 2),
(6, 5, '2025-03-05 16:10:00', '2025-03-19', 1, '10:00:00', '13:00:00', 3),
(7, 6, '2025-03-06 13:25:00', '2025-03-20', 1, '15:00:00', '19:00:00', 4),
(8, 7, '2025-03-07 10:40:00', '2025-03-21', 1, '11:00:00', '14:00:00', 3),
(9, 8, '2025-03-08 12:15:00', '2025-03-22', 1, '13:00:00', '16:00:00', 3),
(10, 9, '2025-03-09 15:30:00', '2025-03-23', 1, '17:00:00', '20:00:00', 3),
(2, 1, '2025-03-10 11:45:00', '2025-03-24', 1, '12:00:00', '15:00:00', 3)";

if (mysqli_query($conn, $sql)) {
    echo "Booking details data inserted successfully<br>";
} else {
    echo "Error inserting booking details data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Payment_details_tbl
$sql = "INSERT INTO Payment_details_tbl (User_ID, Booking_id, Transaction_id, Payment_mode, Payment_Amount, Payment_Datetime, Payment_Status) VALUES
(2, 1, 'TXNID123456789001', 'UPI', 3000.00, '2025-03-01 10:20:00', 1),
(3, 2, 'TXNID123456789002', 'Credit Card', 4000.00, '2025-03-02 11:35:00', 1),
(4, 3, 'TXNID123456789003', 'Debit Card', 7500.00, '2025-03-03 09:50:00', 1),
(5, 4, 'TXNID123456789004', 'UPI', 2800.00, '2025-03-04 14:25:00', 1),
(6, 5, 'TXNID123456789005', 'Net Banking', 5700.00, '2025-03-05 16:15:00', 1),
(7, 6, 'TXNID123456789006', 'UPI', 9600.00, '2025-03-06 13:30:00', 1),
(8, 7, 'TXNID123456789007', 'Credit Card', 4800.00, '2025-03-07 10:45:00', 1),
(9, 8, 'TXNID123456789008', 'Debit Card', 6300.00, '2025-03-08 12:20:00', 1),
(10, 9, 'TXNID123456789009', 'UPI', 7800.00, '2025-03-09 15:35:00', 1),
(2, 10, 'TXNID123456789010', 'Net Banking', 4500.00, '2025-03-10 11:50:00', 1)";

if (mysqli_query($conn, $sql)) {
    echo "Payment details data inserted successfully<br>";
} else {
    echo "Error inserting payment details data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Feedback_details_tbl
$sql = "INSERT INTO Feedback_details_tbl (User_ID, Box_id, Rating, Review, Feedback_datetime) VALUES
(2, 1, 5, 'Excellent facilities and great service!', '2025-03-15 14:30:00'),
(3, 2, 4, 'Very good experience, would recommend.', '2025-03-16 18:15:00'),
(4, 3, 5, 'Top-notch cricket box with all amenities.', '2025-03-17 13:45:00'),
(5, 4, 3, 'Good but could improve on cleanliness.', '2025-03-18 19:20:00'),
(6, 5, 4, 'Great experience overall, will come back.', '2025-03-19 15:10:00'),
(7, 6, 5, 'Best cricket facility in Ahmedabad!', '2025-03-20 20:25:00'),
(8, 7, 4, 'Very professional staff and good equipment.', '2025-03-21 16:40:00'),
(9, 8, 4, 'Enjoyed the session, nice ambiance.', '2025-03-22 17:15:00'),
(10, 9, 5, 'Perfect for practice sessions with friends.', '2025-03-23 21:30:00'),
(2, 1, 4, 'Consistent quality, always a pleasure.', '2025-03-24 16:45:00')";

if (mysqli_query($conn, $sql)) {
    echo "Feedback details data inserted successfully<br>";
} else {
    echo "Error inserting feedback details data: " . mysqli_error($conn) . "<br>";
}

// Insert data into Refund_details_tbl
$sql = "INSERT INTO Refund_details_tbl (Payment_id, Refund_reason, Refund_Mode, R_Transaction_id, Refund_Amount, Refund_Datetime, Refund_status) VALUES
(1, 'Unexpected rain, facility closed', 'UPI', 'REFUND123456789001', 3000.00, '2025-03-15 16:30:00', 'Refunded'),
(2, 'Family emergency', 'Credit Card', 'REFUND123456789002', 4000.00, '2025-03-16 19:15:00', 'Refunded'),
(3, 'Double booking error', 'Debit Card', 'REFUND123456789003', 7500.00, '2025-03-17 14:45:00', 'Refunded'),
(4, 'Venue maintenance issue', 'UPI', 'REFUND123456789004', 2800.00, '2025-03-18 20:20:00', 'Refunded'),
(5, 'Illness', 'Net Banking', 'REFUND123456789005', 5700.00, '2025-03-19 16:10:00', 'Requested'),
(6, 'Scheduling conflict', 'UPI', 'REFUND123456789006', 9600.00, '2025-03-20 21:25:00', 'Rejected'),
(7, 'Power outage at venue', 'Credit Card', 'REFUND123456789007', 4800.00, '2025-03-21 17:40:00', 'Refunded'),
(8, 'Personal emergency', 'Debit Card', 'REFUND123456789008', 6300.00, '2025-03-22 18:15:00', 'Requested'),
(9, 'Equipment malfunction', 'UPI', 'REFUND123456789009', 7800.00, '2025-03-23 22:30:00', 'Refunded'),
(10, 'Venue double booked', 'Net Banking', 'REFUND123456789010', 4500.00, '2025-03-24 17:45:00', 'Requested')";

if (mysqli_query($conn, $sql)) {
    echo "Refund details data inserted successfully<br>";
} else {
    echo "Error inserting refund details data: " . mysqli_error($conn) . "<br>";
}

echo "All sample data inserted successfully!";

// Close connection
mysqli_close($conn);
?>