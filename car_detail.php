<?php
include 'includes/header.php';
include 'config/db_connect.php';

$carID = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($carID == 0) {
    header("Location: index.php");
    exit();
}

$sql = "SELECT * FROM cars WHERE CarID = $carID";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}

$car = $result->fetch_assoc();

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['book'])) {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $total_days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
    $total_price = $total_days * $car['Price_Per_Day'];

    $check_sql = "SELECT * FROM bookings
                  WHERE CarID = $carID
                  AND Booking_Status != 'Cancelled'
                  AND (
                      (Start_Date <= '$end_date' AND End_Date >= '$start_date')
                  )";
    $check_result = $conn->query($check_sql);

    if ($check_result->num_rows > 0) {
        $error = "Car is not available for the selected dates.";
    } else {
        $_SESSION['booking_data'] = [
            'carID' => $carID,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'total_days' => $total_days,
            'total_price' => $total_price
        ];
        header("Location: booking.php");
        exit();
    }
}

$review_sql = "SELECT r.*, c.C_Name FROM reviews r
               JOIN customers c ON r.CustomerID = c.CustomerID
               WHERE r.CarID = $carID AND r.Is_Approved = 1
               ORDER BY r.Review_Date DESC LIMIT 10";
$reviews = $conn->query($review_sql);

$rating_sql = "SELECT AVG(Rating) as avg_rating, COUNT(*) as total_reviews
               FROM reviews WHERE CarID = $carID AND Is_Approved = 1";
$rating_result = $conn->query($rating_sql);
$rating_data = $rating_result->fetch_assoc();
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$total_reviews = $rating_data['total_reviews'] ?? 0;
?>

<div class="container">
    <div class="car-detail-page">
        <a href="index.php" class="btn btn-small">← Back to Cars</a>

        <div class="car-detail">
            <div class="car-detail-image">
            <?php
            $imagePath = "assets/images/" . $car['Image'];

            if (!empty($car['Image']) && file_exists($imagePath)) {
                echo '<img src="' . $imagePath . '" alt="Car">';
            } else {
                echo '<img src="assets/images/car-placeholder.jpg" alt="Car">';
            }
            ?>
        </div>

            <div class="car-detail-info">
                <h1><?php echo $car['Brand'] . ' ' . $car['Model']; ?></h1>
                <div class="car-meta">
                    <span><?php echo $car['Car_Type']; ?></span>
                    <span><?php echo $car['Fuel_Type']; ?></span>
                    <span><?php echo $car['Seating_Capacity']; ?> seats</span>
                </div>
                <div class="car-price">
                    NPR <?php echo number_format($car['Price_Per_Day']); ?> <span>/ day</span>
                </div>

                <!-- ★ UPDATED: rating block with real stars -->
                <div class="car-rating">
                    <?php if ($total_reviews > 0): ?>
                        <?php
                        $rounded = round($avg_rating);
                        for ($i = 1; $i <= 5; $i++) {
                            echo ($i <= $rounded) ? '★' : '☆';
                        }
                        ?>
                        <span class="rating-value"><?php echo $avg_rating; ?> / 5</span>
                        <span class="rating-count">(<?php echo $total_reviews; ?> reviews)</span>
                    <?php else: ?>
                        <span class="rating-count">No reviews yet — be the first!</span>
                    <?php endif; ?>
                </div>

                <div class="car-description">
                    <h4>Description</h4>
                    <p>Experience the <?php echo $car['Brand'] . ' ' . $car['Model']; ?> for your journey.
                    This <?php echo $car['Car_Type']; ?> offers <?php echo $car['Seating_Capacity']; ?> seats
                    and runs on <?php echo $car['Fuel_Type']; ?>.</p>
                </div>
                <div class="car-status">
                    <?php if ($car['Availability_Status'] == 'Available'): ?>
                        <span class="status-available">Available Now</span>
                    <?php else: ?>
                        <span class="status-booked">Currently Booked</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($car['Availability_Status'] == 'Available'): ?>
    <div class="booking-section">
        <h3>Book This Car</h3>
        <?php if (isset($_SESSION['CustomerID'])): ?>
            <?php
            // Check if user is verified
            $user_sql = "SELECT License_Status FROM customers WHERE CustomerID = " . $_SESSION['CustomerID'];
            $user_result = $conn->query($user_sql);
            $user_data = $user_result->fetch_assoc();
            $license_status = $user_data['License_Status'] ?? 'Pending';
            ?>
            <?php if ($license_status == 'Verified'): ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="booking-form">
                        <div class="form-group">
                            <label>Pickup Date</label>
                            <input type="date" name="start_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Return Date</label>
                            <input type="date" name="end_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <button type="submit" name="book" class="btn btn-primary">Book Now</button>
                    </div>
                </form>
            <?php elseif ($license_status == 'Pending'): ?>
                <div class="alert alert-warning" style="background: #fef3c7; color: #92400e; padding: 12px; border-radius: 5px;">
                    ⏳ Your driving license is pending verification. Please wait for admin approval.
                </div>
            <?php else: ?>
                <div class="alert alert-danger" style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 5px;">
                    ❌ Your driving license was rejected. Please contact admin.
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p><a href="login.php">Login</a> or <a href="register.php">Register</a> to book this car.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

        <!-- ★ UPDATED: review section with messages + rating dropdown + duplicate check -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success" style="background:#dcfce7; color:#166534; padding:12px 15px; border-radius:6px; margin-bottom:15px; border:1px solid #86efac;">
                <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger" style="background:#fee2e2; color:#991b1b; padding:12px 15px; border-radius:6px; margin-bottom:15px; border:1px solid #fca5a5;">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['CustomerID'])): ?>
            <?php
            $check_sql = "SELECT * FROM bookings
                          WHERE CustomerID = " . $_SESSION['CustomerID'] . "
                          AND CarID = $carID
                          AND Booking_Status = 'Completed'
                          ORDER BY BookingID DESC LIMIT 1";
            $check_result = $conn->query($check_sql);

            if ($check_result->num_rows > 0):
                $booking = $check_result->fetch_assoc();

                // Check if already reviewed this booking
                $rev_check = $conn->query("SELECT * FROM reviews WHERE BookingID = " . $booking['BookingID']);
                $already_reviewed = ($rev_check->num_rows > 0);
            ?>
                <div class="review-section">
                    <h3>Write a Review</h3>

                    <?php if ($already_reviewed): ?>
                        <p class="review-note">You have already submitted a review for this booking. Thank you!</p>
                    <?php else: ?>
                        <form method="POST" action="review.php">
                            <input type="hidden" name="car_id" value="<?php echo $carID; ?>">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['BookingID']; ?>">

                            <div class="form-group">
                                <label>Your Rating</label>
                                <select name="rating" required style="padding:8px 10px; border:1px solid #ddd; border-radius:5px; font-size:14px;">
                                    <option value="">-- Select rating --</option>
                                    <option value="5">★★★★★ (5 - Excellent)</option>
                                    <option value="4">★★★★ (4 - Good)</option>
                                    <option value="3">★★★ (3 - Average)</option>
                                    <option value="2">★★ (2 - Poor)</option>
                                    <option value="1">★ (1 - Terrible)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Your Review</label>
                                <textarea name="comment" rows="4" placeholder="Share your experience with this car..." required></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">Submit Review</button>
                            
                        </form>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="review-section">
                    <p class="review-note">You need to complete a booking for this car before you can review it.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="review-section">
                <p class="review-note">Please <a href="login.php">login</a> to write a review.</p>
            </div>
        <?php endif; ?>

        <div class="reviews-section">
            <h3>Customer Reviews</h3>
            <?php if ($reviews->num_rows > 0): ?>
                <?php while ($review = $reviews->fetch_assoc()): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <strong><?php echo $review['C_Name']; ?></strong>
                            <span class="review-rating">⭐ <?php echo $review['Rating']; ?> / 5</span>
                            <span class="review-date"><?php echo date('M d, Y', strtotime($review['Review_Date'])); ?></span>
                        </div>
                        <p><?php echo htmlspecialchars($review['Comment']); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No reviews yet. Be the first to review!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include 'includes/footer.php';
?>