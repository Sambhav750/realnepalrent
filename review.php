<?php
session_start();

if (!isset($_SESSION['CustomerID'])) {
    header("Location: login.php");
    exit();
}

include 'config/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit();
}

$customerID = $_SESSION['CustomerID'];
$carID      = intval($_POST['car_id'] ?? 0);
$bookingID  = intval($_POST['booking_id'] ?? 0);
$rating     = intval($_POST['rating'] ?? 0);
$comment    = trim($_POST['comment'] ?? '');

// Basic validation
if ($carID == 0 || $bookingID == 0) {
    header("Location: index.php");
    exit();
}

if ($rating < 1 || $rating > 5) {
    header("Location: car_detail.php?id=$carID&error=Please+select+a+rating");
    exit();
}

if ($comment == '') {
    header("Location: car_detail.php?id=$carID&error=Please+write+a+review");
    exit();
}

$comment_esc = $conn->real_escape_string($comment);

// Verify: customer actually completed this booking for this car
$check = $conn->query("SELECT * FROM bookings
                       WHERE BookingID = $bookingID
                         AND CustomerID = $customerID
                         AND CarID = $carID
                         AND Booking_Status = 'Completed'");

if ($check->num_rows == 0) {
    header("Location: car_detail.php?id=$carID&error=You+can+only+review+completed+bookings");
    exit();
}

// Prevent duplicate review for the same booking
$dup = $conn->query("SELECT * FROM reviews WHERE BookingID = $bookingID");
if ($dup->num_rows > 0) {
    header("Location: car_detail.php?id=$carID&error=You+have+already+reviewed+this+booking");
    exit();
}

// Insert as approved immediately (no admin moderation)
$sql = "INSERT INTO reviews (CustomerID, CarID, BookingID, Rating, Comment, Is_Approved, Review_Date)
        VALUES ($customerID, $carID, $bookingID, $rating, '$comment_esc', 1, NOW())";

if ($conn->query($sql)) {
    header("Location: car_detail.php?id=$carID&msg=Thank+you!+Your+review+has+been+posted.");
} else {
    header("Location: car_detail.php?id=$carID&error=Could+not+submit+review");
}
exit();