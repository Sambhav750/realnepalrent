<?php
session_start();
include 'includes/header.php';
include 'config/db_connect.php';

if (!isset($_SESSION['CustomerID'])) {
    header("Location: login.php");
    exit();
}

$bookingID = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($bookingID == 0) {
    header("Location: dashboard.php");
    exit();
}

// Booking + car + customer (ownership enforced)
$sql = "SELECT b.*, c.Brand, c.Model, c.Car_Type, c.Fuel_Type, c.Price_Per_Day,
               cust.C_Name, cust.C_Email, cust.C_Phone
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


// Total actually paid = sum of all paid payments for this booking
$paid = $conn->query("SELECT IFNULL(SUM(Amount),0) FROM payments
                      WHERE BookingID = $bookingID AND Payment_Status = 'Paid'")->fetch_row()[0];

$advance     = $booking['Total_Price'] * 0.2;
$balance_due = $booking['Total_Price'] - $paid;

// Latest payment row (for the "Payment Information" block in the invoice)
$payment = $conn->query("SELECT * FROM payments
                         WHERE BookingID = $bookingID AND Payment_Status = 'Paid'
                         ORDER BY PaymentID DESC LIMIT 1")->fetch_assoc();
?>

<div class="container">
    <div class="invoice-container" id="invoice">

        <div class="invoice-header">
            <div>
                <h1>NepalRent</h1>
                <p>Kathmandu, Nepal<br>info@nepalrent.com · +977-XX-XXXXXXX</p>
            </div>
            <div class="invoice-meta">
                <h2>INVOICE</h2>
                <p><strong>Invoice #:</strong> INV-<?php echo str_pad($bookingID, 6, '0', STR_PAD_LEFT); ?></p>
                <p><strong>Date:</strong> <?php echo date('M d, Y'); ?></p>
                <p><strong>Status:</strong>
                    <?php if ($paid > 0): ?>
                        <span class="badge-paid">PAID</span>
                    <?php else: ?>
                        <span class="badge-unpaid">UNPAID</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <hr>

        <div class="invoice-parties">
            <div>
                <h3>Billed To</h3>
                <p>
                    <strong><?php echo htmlspecialchars($booking['C_Name']); ?></strong><br>
                    <?php echo htmlspecialchars($booking['C_Email']); ?><br>
                    <?php echo htmlspecialchars($booking['C_Phone'] ?: '—'); ?>
                </p>
            </div>
            <div>
                <h3>Booking Details</h3>
                <p>
                    <strong>Booking ID:</strong> #<?php echo $bookingID; ?><br>
                    <strong>Car:</strong> <?php echo $booking['Brand'] . ' ' . $booking['Model']; ?><br>
                    <strong>Type:</strong> <?php echo $booking['Car_Type']; ?> · <?php echo $booking['Fuel_Type']; ?><br>
                    <strong>Period:</strong> <?php echo date('M d, Y', strtotime($booking['Start_Date'])); ?> → <?php echo date('M d, Y', strtotime($booking['End_Date'])); ?> (<?php echo $booking['Total_Days']; ?> days)
                </p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="right">Rate</th>
                    <th class="right">Days</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo $booking['Brand'] . ' ' . $booking['Model']; ?> rental</td>
                    <td class="right">NPR <?php echo number_format($booking['Price_Per_Day']); ?></td>
                    <td class="right"><?php echo $booking['Total_Days']; ?></td>
                    <td class="right">NPR <?php echo number_format($booking['Total_Price']); ?></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="right"><strong>Total</strong></td>
                    <td class="right"><strong>NPR <?php echo number_format($booking['Total_Price']); ?></strong></td>
                </tr>
                <tr>
                    <td colspan="3" class="right">Total Paid</td>
                    <td class="right">NPR <?php echo number_format($paid); ?></td>
                </tr>
                <tr>
                    <td colspan="3" class="right"><strong>Balance Due at Pickup</strong></td>
                    <td class="right"><strong>NPR <?php echo number_format($balance_due); ?></strong></td>
                </tr>
            </tfoot>
        </table>

        <?php if ($payment && $payment['Payment_Status'] === 'Paid'): ?>
        <div class="payment-info">
            <h3>Payment Information</h3>
            <p>
                <strong>Method:</strong> <?php echo htmlspecialchars($payment['Payment_Method']); ?><br>
                <strong>Status:</strong> <?php echo htmlspecialchars($payment['Payment_Status']); ?><br>
                <?php if (!empty($payment['Stripe_Payment_Intent'])): ?>
                    <strong>Stripe Payment Intent:</strong> <code><?php echo htmlspecialchars($payment['Stripe_Payment_Intent']); ?></code><br>
                <?php endif; ?>
                <strong>Paid On:</strong> <?php echo date('M d, Y H:i', strtotime($payment['Payment_Date'] ?? 'now')); ?>
            </p>
        </div>
        <?php endif; ?>

        <div class="invoice-footer">
            <p><strong>Terms:</strong> 100% refund if cancelled 48+ hours before pickup. Late return charges may apply.</p>
            <p>Thank you for choosing NepalRent.</p>
        </div>

        <div class="invoice-actions no-print">
            <button onclick="window.print()" class="btn btn-primary">🖨 Print / Save as PDF</button>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>

    </div>
</div>

<style>
.invoice-container {
    max-width: 850px;
    margin: 30px auto;
    background: #fff;
    padding: 40px 45px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 20px;
}
.invoice-header h1 { margin: 0; color: var(--primary, #245481); }
.invoice-header p { margin: 4px 0; color: #64748b; font-size: 14px; }
.invoice-meta { text-align: right; }
.invoice-meta h2 { margin: 0 0 8px; letter-spacing: 2px; color: #334155; }
.invoice-meta p { margin: 2px 0; font-size: 14px; }
.badge-paid, .badge-unpaid {
    padding: 2px 10px; border-radius: 50px; font-size: 12px; font-weight: 700;
}
.badge-paid { background: #dcfce7; color: #166534; }
.badge-unpaid { background: #fef3c7; color: #92400e; }
hr { border: none; border-top: 1px solid #e2e8f0; margin: 25px 0; }
.invoice-parties { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
.invoice-parties h3 { font-size: 14px; text-transform: uppercase; color: #64748b; margin-bottom: 8px; }
.invoice-parties p { margin: 0; font-size: 14px; line-height: 1.7; }
.invoice-table { width: 100%; border-collapse: collapse; margin-top: 30px; font-size: 14px; }
.invoice-table th, .invoice-table td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
.invoice-table th { background: #f8fafc; font-weight: 600; }
.invoice-table .right { text-align: right; }
.invoice-table tfoot td { border-bottom: none; padding: 8px 12px; }
.payment-info {
    margin-top: 25px; background: #f8fafc; padding: 18px 20px;
    border-radius: 8px; border-left: 4px solid var(--primary, #245481);
}
.payment-info h3 { margin: 0 0 10px; font-size: 14px; text-transform: uppercase; color: #64748b; }
.payment-info p { margin: 0; font-size: 14px; line-height: 1.8; }
.invoice-footer { margin-top: 30px; padding-top: 20px; border-top: 1px dashed #cbd5e1; font-size: 13px; color: #64748b; }
.invoice-actions { margin-top: 30px; display: flex; gap: 12px; }
@media print {
    .no-print, .header, .footer, nav { display: none !important; }
    .invoice-container { box-shadow: none; border: none; margin: 0; padding: 0; }
    body { background: #fff !important; }
}
@media (max-width: 600px) {
    .invoice-parties { grid-template-columns: 1fr; }
    .invoice-container { padding: 25px 20px; }
}
</style>

<?php include 'includes/footer.php'; ?>