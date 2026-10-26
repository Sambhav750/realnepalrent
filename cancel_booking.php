<?php
session_start();
include 'config/db_connect.php';

if (!isset($_SESSION['CustomerID'])) {
    header("Location: login.php");
    exit();
}

$customerID = $_SESSION['CustomerID'];
$bookingID  = isset($_GET['bookingID']) ? intval($_GET['bookingID']) : 0;

if ($bookingID == 0) {
    header("Location: dashboard.php");
    exit();
}

// Load booking and enforce ownership
$sql = "SELECT b.*, c.Brand, c.Model
        FROM bookings b
        JOIN cars c ON b.CarID = c.CarID
        WHERE b.BookingID = $bookingID AND b.CustomerID = $customerID";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: dashboard.php");
    exit();
}

$booking = $result->fetch_assoc();

// Cannot cancel already completed or cancelled
if ($booking['Booking_Status'] == 'Completed' || $booking['Booking_Status'] == 'Cancelled') {
    header("Location: dashboard.php?msg=This booking cannot be cancelled");
    exit();
}

$error = '';
$success = '';

// Handle cancellation submit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_cancel'])) {
    $reason = trim($_POST['reason'] ?? 'Cancelled by customer');
    $reason_esc = $conn->real_escape_string($reason);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    // Total paid so far
    $paid = $conn->query("SELECT IFNULL(SUM(Amount),0) FROM payments
                          WHERE BookingID = $bookingID AND Payment_Status = 'Paid'")->fetch_row()[0];

    // Check 48-hour rule
    $start_time = strtotime($booking['Start_Date']);
    $now_time   = time();
    $hours_before = ($start_time - $now_time) / 3600;

    $refund_amount = ($hours_before >= 48) ? $paid : 0;
    $refund_status = ($refund_amount > 0) ? 'Pending' : 'Not Applicable';

    // Start cancellation
    $old_status = $conn->real_escape_string($booking['Booking_Status']);

    $conn->query("UPDATE bookings SET Booking_Status = 'Cancelled' WHERE BookingID = $bookingID");
    $conn->query("UPDATE cars SET Availability_Status = 'Available' WHERE CarID = {$booking['CarID']}");

    // Insert into cancelations table
    $conn->query("INSERT INTO cancelations
                  (BookingID, Cancelled_By, Cancelation_Date, Cancelation_Reason, Refund_Amount, Refund_Status, IP_Address)
                  VALUES ($bookingID, 'Customer', NOW(), '$reason_esc', $refund_amount, '$refund_status', '$ip')");

    // Insert into booking_updates table
    $conn->query("INSERT INTO booking_updates
                  (BookingID, Updated_By, Update_Type, Old_Value, New_Value, Update_Date, Reason, IP_Address)
                  VALUES ($bookingID, 'Customer', 'Status_Change', '$old_status', 'Cancelled', NOW(), '$reason_esc', '$ip')");

    // Optional: Stripe refund if advance was paid via Stripe
    if ($refund_amount > 0) {
        $pay = $conn->query("SELECT Stripe_Payment_Intent FROM payments
                             WHERE BookingID = $bookingID
                               AND Stripe_Payment_Intent IS NOT NULL
                               AND Stripe_Payment_Intent != ''
                             ORDER BY PaymentID DESC LIMIT 1")->fetch_assoc();

        if ($pay && strpos($pay['Stripe_Payment_Intent'], 'pi_') === 0) {
            require_once __DIR__ . '/config/stripe.php';
            try {
                $stripe->refunds->create([
                    'payment_intent' => $pay['Stripe_Payment_Intent'],
                    'amount' => (int) round($refund_amount * 100),
                ]);
                $conn->query("UPDATE cancelations SET Refund_Status = 'Refunded'
                              WHERE BookingID = $bookingID ORDER BY CancelationID DESC LIMIT 1");
            } catch (\Stripe\Exception\ApiErrorException $e) {
                // Keep refund status as Pending if API fails
            }
        }
    }

    header("Location: dashboard.php?msg=Booking #$bookingID cancelled successfully");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cancel Booking - NepalRent</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .cancel-box {
            max-width: 520px;
            margin: 50px auto;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 25px;
        }
        .cancel-box h2 {
            margin-top: 0;
            color: #245481;
        }
        .cancel-box p {
            font-size: 14px;
            color: #444;
            line-height: 1.6;
        }
        .cancel-box label {
            display: block;
            font-weight: 600;
            margin: 15px 0 6px;
            font-size: 14px;
        }
        .cancel-box textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .cancel-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }
        .btn-danger {
            background: #dc2626;
            color: #fff;
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-danger:hover { background: #b91c1c; }
        .btn-secondary {
            background: #64748b;
            color: #fff;
            padding: 10px 18px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="cancel-box">
        <h2>Cancel Booking #<?php echo $bookingID; ?></h2>
        <p><strong>Car:</strong> <?php echo $booking['Brand'] . ' ' . $booking['Model']; ?></p>
        <p><strong>Dates:</strong> <?php echo date('M d, Y', strtotime($booking['Start_Date'])); ?> to <?php echo date('M d, Y', strtotime($booking['End_Date'])); ?></p>
        <p><strong>Policy:</strong> 100% refund if cancelled 48+ hours before pickup. Otherwise no refund.</p>

        <form method="POST">
            <label>Reason for cancellation</label>
            <textarea name="reason" rows="3" placeholder="Optional reason..." required></textarea>

            <div class="cancel-actions">
                <button type="submit" name="confirm_cancel" class="btn-danger"
                        onclick="return confirm('Are you sure you want to cancel this booking?')">
                    Confirm Cancellation
                </button>
                <a href="dashboard.php" class="btn-secondary">Keep Booking</a>
            </div>
        </form>
    </div>
</body>
</html>