<?php
session_start();
include 'includes/header.php';
include 'config/db_connect.php';

if (!isset($_SESSION['CustomerID'])) {
    header("Location: login.php");
    exit();
}

$bookingID = isset($_GET['bookingID']) ? intval($_GET['bookingID']) : 0;
$sessionId = $_GET['session_id'] ?? '';

if ($bookingID == 0) {
    header("Location: dashboard.php");
    exit();
}

$sql = "SELECT b.*, c.Brand, c.Model, c.Car_Type
        FROM bookings b
        JOIN cars c ON b.CarID = c.CarID
        WHERE b.BookingID = $bookingID AND b.CustomerID = " . $_SESSION['CustomerID'];
$booking = $conn->query($sql)->fetch_assoc();

if (!$booking) {
    header("Location: dashboard.php");
    exit();
}

$verified = false;
$message  = '';

if ($sessionId !== '') {
    require_once __DIR__ . '/config/stripe.php';
    try {
        $session = $stripe->checkout->sessions->retrieve($sessionId, [
            'expand' => ['payment_intent'],
        ]);

        if ((string)($session->metadata->booking_id ?? '') === (string)$bookingID
            && $session->status === 'complete'
            && $session->payment_status === 'paid') {

            $verified = true;
            $sess_id  = $conn->real_escape_string($sessionId);
            $pi_id    = $conn->real_escape_string($session->payment_intent->id ?? '');

            $conn->query("UPDATE bookings
                          SET Payment_Status = 'Paid', Booking_Status = 'Confirmed'
                          WHERE BookingID = $bookingID AND Payment_Status <> 'Paid'");

            $conn->query("UPDATE payments
                          SET Payment_Status = 'Paid', Stripe_Payment_Intent = '$pi_id'
                          WHERE BookingID = $bookingID AND Stripe_Session_ID = '$sess_id'");

            $message = "Your booking is now confirmed.";
        } else {
            $message = "Payment not yet completed. Please wait and refresh.";
        }
    } catch (\Stripe\Exception\ApiErrorException $e) {
        $message = "Could not verify payment: " . $e->getMessage();
    }
} else {
    $message = "Missing payment session.";
}

$advance = $booking['Total_Price'] * 0.2;
?>

<div class="result-page">

    <?php if ($verified): ?>

        <div class="result-box success-box">
            <div class="big-icon">&#10004;</div>
            <h1>Payment Successful</h1>
            <p class="msg-text"><?php echo htmlspecialchars($message); ?></p>

            <div class="details">
                <p><b>Booking ID:</b> #<?php echo $bookingID; ?></p>
                <p><b>Car:</b> <?php echo $booking['Brand'] . ' ' . $booking['Model']; ?></p>
                <p><b>Pickup:</b> <?php echo date('M d, Y', strtotime($booking['Start_Date'])); ?></p>
                <p><b>Return:</b> <?php echo date('M d, Y', strtotime($booking['End_Date'])); ?></p>
                <hr>
                <p><b>Total Price:</b> NPR <?php echo number_format($booking['Total_Price']); ?></p>
                <p><b>Advance Paid:</b> NPR <?php echo number_format($advance); ?></p>
                <p><b>Balance at Pickup:</b> NPR <?php echo number_format($booking['Total_Price'] - $advance); ?></p>
                <p class="paid-tag">Status: PAID</p>
            </div>

            <div class="buttons">
                <a href="dashboard.php" class="btn-primary">Go to Dashboard</a>
                <a href="invoice.php?id=<?php echo $bookingID; ?>" class="btn-secondary">View Invoice</a>
            </div>
        </div>

    <?php else: ?>

        <div class="result-box failure-box">
            <div class="big-icon">&#10006;</div>
            <h1>Payment Not Verified</h1>
            <p class="msg-text"><?php echo htmlspecialchars($message); ?></p>

            <div class="details">
                <p>If you already completed payment, please wait a few seconds and refresh this page.</p>
                <p>If the problem continues, contact us with booking #<?php echo $bookingID; ?>.</p>
            </div>

            <div class="buttons">
                <a href="dashboard.php" class="btn-primary">Go to Dashboard</a>
                <a href="payment.php?bookingID=<?php echo $bookingID; ?>" class="btn-secondary">Try Again</a>
            </div>
        </div>

    <?php endif; ?>

</div>

<style>
.result-page {
    max-width: 550px;
    margin: 40px auto;
    padding: 0 15px;
}

.result-box {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 30px;
    text-align: center;
}

.success-box {
    border-top: 4px solid #16a34a;
}

.failure-box {
    border-top: 4px solid #dc2626;
}

.big-icon {
    width: 70px;
    height: 70px;
    line-height: 70px;
    border-radius: 50%;
    font-size: 34px;
    margin: 0 auto 15px;
    font-weight: bold;
}

.success-box .big-icon {
    background: #dcfce7;
    color: #16a34a;
}

.failure-box .big-icon {
    background: #fee2e2;
    color: #dc2626;
}

.result-box h1 {
    margin: 0 0 10px;
    font-size: 22px;
}

.success-box h1 {
    color: #16a34a;
}

.failure-box h1 {
    color: #dc2626;
}

.msg-text {
    color: #666;
    font-size: 14px;
    margin-bottom: 20px;
}

.details {
    background: #f9f9f9;
    border: 1px solid #eee;
    border-radius: 5px;
    padding: 15px;
    text-align: left;
    margin-bottom: 20px;
}

.details p {
    margin: 6px 0;
    font-size: 14px;
    color: #333;
}

.details hr {
    border: none;
    border-top: 1px solid #ddd;
    margin: 10px 0;
}

.paid-tag {
    background: #dcfce7;
    color: #166534;
    padding: 4px 10px;
    border-radius: 4px;
    display: inline-block;
    font-size: 13px;
    font-weight: bold;
}

.buttons {
    margin-top: 20px;
}

.btn-primary,
.btn-secondary {
    display: inline-block;
    padding: 10px 20px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    margin: 5px;
}

.btn-primary {
    background: #245481;
    color: #fff;
    border: 1px solid #245481;
}

.btn-primary:hover {
    background: #1e3a5f;
}

.btn-secondary {
    background: #fff;
    color: #245481;
    border: 1px solid #245481;
}

.btn-secondary:hover {
    background: #f0f4f8;
}
</style>

<?php include 'includes/footer.php'; ?>