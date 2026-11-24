<?php
session_start();
include 'includes/header.php';
include 'config/db_connect.php';

if (!isset($_SESSION['CustomerID'])) {
    header("Location: login.php");
    exit();
}

$bookingID = isset($_GET['bookingID']) ? intval($_GET['bookingID']) : 0;
if ($bookingID == 0) {
    header("Location: index.php");
    exit();
}

$sql = "SELECT b.*, c.Brand, c.Model, c.Car_Type, c.Price_Per_Day, cust.C_Name, cust.C_Email, cust.C_Phone
        FROM bookings b
        JOIN cars c ON b.CarID = c.CarID
        JOIN customers cust ON b.CustomerID = cust.CustomerID
        WHERE b.BookingID = $bookingID AND b.CustomerID = " . $_SESSION['CustomerID'];
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: dashboard.php");
    exit();
}

$booking = $result->fetch_assoc();
$advance_amount = $booking['Total_Price'] * 0.2;

if (($booking['Payment_Status'] ?? 'Unpaid') === 'Paid') {
    header("Location: payment_success.php?bookingID=$bookingID");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['make_payment'])) {
    require_once __DIR__ . '/config/stripe.php';

    try {
        $amount_in_paisa = (int) round($advance_amount * 100);
        $base = 'http://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/');

        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [[
                'price_data' => [
                    'currency' => 'npr',
                    'product_data' => [
                        'name'        => 'Advance Payment - Booking #' . $bookingID,
                        'description' => $booking['Brand'] . ' ' . $booking['Model'],
                    ],
                    'unit_amount' => $amount_in_paisa,
                ],
                'quantity' => 1,
            ]],
            'customer_email' => $booking['C_Email'],
            'success_url' => $base . '/payment_success.php?bookingID=' . $bookingID . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => $base . '/payment.php?bookingID=' . $bookingID . '&cancelled=1',
            'metadata' => [
                'booking_id'  => $bookingID,
                'customer_id' => $_SESSION['CustomerID'],
            ],
        ]);

        $sess_id = $conn->real_escape_string($session->id);
        $conn->query("UPDATE bookings SET Stripe_Session_ID = '$sess_id', Payment_Status = 'Unpaid' WHERE BookingID = $bookingID");
        $conn->query("INSERT INTO payments (BookingID, Amount, Payment_Type, Payment_Method, Payment_Status, Stripe_Session_ID)
                      VALUES ($bookingID, $advance_amount, 'Advance', 'Stripe', 'Pending', '$sess_id')");

        header('Location: ' . $session->url, true, 303);
        exit();

    } catch (\Stripe\Exception\ApiErrorException $e) {
        $error = "Stripe error: " . $e->getMessage();
    }
}
?>

<div class="payment-page">

    <h1>Payment</h1>

    <?php if (isset($_GET['cancelled'])): ?>
        <div class="msg msg-error">Payment was cancelled. You can try again.</div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="msg msg-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="payment-box">

        <!-- Left: Booking Details -->
        <div class="box-left">
            <h3>Booking Details</h3>

            <p><b>Booking ID:</b> #<?php echo $bookingID; ?></p>
            <p><b>Customer:</b> <?php echo htmlspecialchars($booking['C_Name']); ?></p>
            <p><b>Car:</b> <?php echo $booking['Brand'] . ' ' . $booking['Model']; ?></p>
            <p><b>Type:</b> <?php echo $booking['Car_Type']; ?></p>
            <p><b>Pickup:</b> <?php echo date('M d, Y', strtotime($booking['Start_Date'])); ?></p>
            <p><b>Return:</b> <?php echo date('M d, Y', strtotime($booking['End_Date'])); ?></p>
            <p><b>Total Days:</b> <?php echo $booking['Total_Days']; ?></p>

            <hr>

            <p><b>Total Price:</b> NPR <?php echo number_format($booking['Total_Price']); ?></p>
            <p><b>Advance (20%):</b> NPR <?php echo number_format($advance_amount); ?></p>
            <p class="amount-line"><b>Amount to Pay:</b> NPR <?php echo number_format($advance_amount); ?></p>
        </div>

        <!-- Right: Payment Form -->
        <div class="box-right">
            <h3>Pay with Stripe</h3>
            <p>You will be redirected to Stripe's secure checkout page.</p>

            <form method="POST">
                <button type="submit" name="make_payment" class="pay-btn">
                    Pay NPR <?php echo number_format($advance_amount); ?> with Stripe
                </button>
            </form>

            <div class="test-info">
                <b>Test Card:</b><br>
                Card: 4242 4242 4242 4242<br>
                Expiry: any future date<br>
                CVC: any 3 digits<br>
                ZIP: any
            </div>
        </div>

    </div>

    <p class="back-link"><a href="dashboard.php">&larr; Back to Dashboard</a></p>

</div>

<style>
.payment-page {
    max-width: 900px;
    margin: 30px auto;
    padding: 0 15px;
}

.payment-page h1 {
    text-align: center;
    color: #333;
    margin-bottom: 20px;
}

.msg {
    padding: 12px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.msg-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.payment-box {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.box-left,
.box-right {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    flex: 1;
    min-width: 280px;
}

.box-left h3,
.box-right h3 {
    margin-top: 0;
    margin-bottom: 15px;
    color: #245481;
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
}

.box-left p {
    margin: 8px 0;
    font-size: 14px;
    color: #333;
}

.box-left hr {
    border: none;
    border-top: 1px solid #eee;
    margin: 15px 0;
}

.amount-line {
    font-size: 16px;
    color: #245481;
}

.box-right p {
    font-size: 14px;
    color: #666;
    margin-bottom: 15px;
}

.pay-btn {
    width: 100%;
    padding: 14px;
    background: #245481;
    color: #fff;
    border: none;
    border-radius: 5px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.pay-btn:hover {
    background: #1e3a5f;
}

.test-info {
    margin-top: 20px;
    padding: 12px;
    background: #f5f5f5;
    border: 1px dashed #ccc;
    border-radius: 5px;
    font-size: 13px;
    color: #555;
    line-height: 1.6;
}

.back-link {
    text-align: center;
    margin-top: 20px;
}

.back-link a {
    color: #245481;
    text-decoration: none;
    font-size: 14px;
}

.back-link a:hover {
    text-decoration: underline;
}
</style>

<?php include 'includes/footer.php'; ?>