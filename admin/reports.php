<?php
session_start();

if (!isset($_SESSION['AdminID'])) {
    header("Location: login.php");
    exit();
}

include '../config/db_connect.php';

// ---------- DATE FILTER ----------
$from = (isset($_GET['from']) && $_GET['from'] != '') ? $_GET['from'] : '';
$to   = (isset($_GET['to'])   && $_GET['to']   != '') ? $_GET['to']   : '';

$where = "1=1";
if ($from != '') {
    $where .= " AND b.Start_Date >= '$from'";
}
if ($to != '') {
    $where .= " AND b.End_Date <= '$to'";
}

// ---------- SUMMARY CARDS ----------
$total_bookings = $conn->query("SELECT COUNT(*) FROM bookings b WHERE $where")->fetch_row()[0];

$total_revenue = $conn->query("
    SELECT IFNULL(SUM(p.Amount), 0)
    FROM payments p
    JOIN bookings b ON p.BookingID = b.BookingID
    WHERE p.Payment_Status = 'Paid' AND $where
")->fetch_row()[0];

$advance_paid_count = $conn->query("
    SELECT COUNT(*) FROM bookings b
    WHERE b.Payment_Status = 'Paid' AND $where
")->fetch_row()[0];

$not_paid_count = $conn->query("
    SELECT COUNT(*) FROM bookings b
    WHERE (b.Payment_Status IS NULL OR b.Payment_Status != 'Paid') AND $where
")->fetch_row()[0];

$total_customers = $conn->query("SELECT COUNT(*) FROM customers")->fetch_row()[0];
$total_cars      = $conn->query("SELECT COUNT(*) FROM cars")->fetch_row()[0];

// ---------- BOOKINGS BY STATUS ----------
$by_status = $conn->query("
    SELECT Booking_Status, COUNT(*) AS cnt
    FROM bookings b
    WHERE $where
    GROUP BY Booking_Status
");

// ---------- REVENUE BY MONTH ----------
// Uses b.Booking_Date for grouping. If you add a Payment_Date column later,
// replace b.Booking_Date with p.Payment_Date in this query.
$by_month = $conn->query("
    SELECT DATE_FORMAT(b.Booking_Date, '%Y-%m') AS month,
           COUNT(*) AS num_payments,
           SUM(p.Amount) AS revenue
    FROM payments p
    JOIN bookings b ON p.BookingID = b.BookingID
    WHERE p.Payment_Status = 'Paid' AND $where
    GROUP BY DATE_FORMAT(b.Booking_Date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");

// ---------- REVENUE BY PAYMENT METHOD ----------
$by_method = $conn->query("
    SELECT Payment_Method,
           COUNT(*) AS cnt,
           SUM(Amount) AS total
    FROM payments p
    JOIN bookings b ON p.BookingID = b.BookingID
    WHERE p.Payment_Status = 'Paid' AND $where
    GROUP BY Payment_Method
    ORDER BY total DESC
");

// ---------- TOP CARS ----------
$top_cars = $conn->query("
    SELECT c.Brand, c.Model, c.Car_Type,
           COUNT(b.BookingID) AS total_bookings,
           IFNULL(SUM(b.Total_Price), 0) AS total_revenue
    FROM cars c
    LEFT JOIN bookings b
        ON c.CarID = b.CarID
        AND b.Booking_Status != 'Cancelled'
        AND $where
    GROUP BY c.CarID
    ORDER BY total_bookings DESC
    LIMIT 10
");

// ---------- RECENT PAYMENTS ----------
$recent_payments = $conn->query("
    SELECT p.*, b.BookingID, cu.C_Name, ca.Brand, ca.Model
    FROM payments p
    JOIN bookings b ON p.BookingID = b.BookingID
    JOIN customers cu ON b.CustomerID = cu.CustomerID
    JOIN cars ca ON b.CarID = ca.CarID
    ORDER BY p.PaymentID DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reports - NepalRent</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary: #245481;
        }

        .admin-body {
            display: flex;
            min-height: 100vh;
            background: #f4f6f9;
        }

        .sidebar {
            width: 250px;
            background: #1a1a2e;
            color: white;
            padding: 20px 0;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
        }

        .sidebar .logo {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #333;
            margin-bottom: 20px;
            display: grid;
        }

        .sidebar .logo h2 { color: var(--primary); margin: 0; }
        .sidebar .logo p  { color: #888; font-size: 12px; margin: 5px 0 0; }

        .sidebar ul { list-style: none; padding: 0; margin: 0; }

        .sidebar ul li {
            padding: 12px 25px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }

        .sidebar ul li:hover  { background: #2a2a4e; border-left-color: var(--primary); }
        .sidebar ul li.active { background: #2a2a4e; border-left-color: var(--primary); }

        .sidebar ul li a {
            color: #ccc;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar ul li a:hover { color: white; }
        .sidebar ul li a .icon { font-size: 18px; width: 25px; }

        .sidebar .logout-link {
            margin-top: 30px;
            border-top: 1px solid #333;
            padding-top: 15px;
        }
        .sidebar .logout-link a { color: #ef4444; }

        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 25px;
        }

        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .main-header h1 { font-size: 24px; margin: 0; }
        .main-header .admin-info { color: #888; font-size: 14px; }

        /* Filter bar */
        .filter-bar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .filter-bar label {
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }
        .filter-bar input[type="date"] {
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary   { background: var(--primary); color: white; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-secondary { background: #64748b; color: white; }
        .btn-secondary:hover { background: #475569; }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stat-card .number {
            font-size: 26px;
            font-weight: bold;
            color: var(--primary);
        }
        .stat-card .label {
            color: #888;
            font-size: 14px;
            margin-top: 5px;
        }

        /* Report section */
        .report-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow-x: auto;
        }
        .report-section h3 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 16px;
            color: var(--primary);
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        table th {
            background: #f4f6f9;
            text-align: left;
            padding: 10px 12px;
            font-weight: 600;
        }
        table td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
        }
        table tr:hover td {
            background: #f9f9f9;
        }

        .no-data {
            text-align: center;
            color: #888;
            padding: 20px;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending   { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #dcfce7; color: #166534; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .status-paid      { background: #dcfce7; color: #166534; }
        .status-unpaid    { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
    <div class="admin-body">

        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h2>NepalRent</h2>
                <p>Admin Panel</p>
            </div>
            <ul>
                <li><a href="index.php"><span class="icon"></span><span>Dashboard</span></a></li>
                <li><a href="cars.php"><span class="icon"></span><span>Cars</span></a></li>
                <li><a href="bookings.php"><span class="icon"></span><span>Bookings</span></a></li>
                <li><a href="customers.php"><span class="icon"></span><span>Customers</span></a></li>
                <li class="active"><a href="reports.php"><span class="icon"></span><span>Reports</span></a></li>
                <li class="logout-link"><a href="logout.php"><span class="icon"></span><span>Logout</span></a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">

            <div class="main-header">
                <h1>Reports &amp; Analytics</h1>
                <span class="admin-info">Welcome, <?php echo $_SESSION['AdminUsername']; ?></span>
            </div>

            <!-- Date Filter -->
            <form method="GET" class="filter-bar">
                <label>From:</label>
                <input type="date" name="from" value="<?php echo $from; ?>">
                <label>To:</label>
                <input type="date" name="to" value="<?php echo $to; ?>">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                <a href="reports.php" class="btn btn-secondary">Reset</a>
            </form>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="number"><?php echo $total_bookings; ?></div>
                    <div class="label">Total Bookings</div>
                </div>
                <div class="stat-card">
                    <div class="number">NPR <?php echo number_format($total_revenue); ?></div>
                    <div class="label">Revenue Collected</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $advance_paid_count; ?></div>
                    <div class="label">Advance Paid</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $not_paid_count; ?></div>
                    <div class="label">Not Paid Yet</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $total_customers; ?></div>
                    <div class="label">Total Customers</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $total_cars; ?></div>
                    <div class="label">Total Cars</div>
                </div>
            </div>

            <!-- Bookings by Status -->
            <div class="report-section">
                <h3>Bookings by Status</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($by_status->num_rows == 0): ?>
                            <tr><td colspan="2" class="no-data">No bookings found.</td></tr>
                        <?php else: ?>
                            <?php while ($row = $by_status->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($row['Booking_Status']); ?>">
                                            <?php echo $row['Booking_Status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $row['cnt']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Revenue by Month -->
            <div class="report-section">
                <h3>Revenue by Month (last 12 months)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Payments</th>
                            <th>Revenue (NPR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($by_month->num_rows == 0): ?>
                            <tr><td colspan="3" class="no-data">No paid payments in this range.</td></tr>
                        <?php else: ?>
                            <?php while ($row = $by_month->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['month']; ?></td>
                                    <td><?php echo $row['num_payments']; ?></td>
                                    <td>NPR <?php echo number_format($row['revenue']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Revenue by Payment Method -->
            <div class="report-section">
                <h3>Revenue by Payment Method</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th>Payments</th>
                            <th>Total (NPR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($by_method->num_rows == 0): ?>
                            <tr><td colspan="3" class="no-data">No payment data available.</td></tr>
                        <?php else: ?>
                            <?php while ($row = $by_method->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['Payment_Method'] ? $row['Payment_Method'] : 'Unknown'; ?></td>
                                    <td><?php echo $row['cnt']; ?></td>
                                    <td>NPR <?php echo number_format($row['total']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Top 10 Cars -->
            <div class="report-section">
                <h3>Top 10 Most Booked Cars</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Type</th>
                            <th>Bookings</th>
                            <th>Booked Value (NPR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($top_cars->num_rows == 0): ?>
                            <tr><td colspan="5" class="no-data">No cars found.</td></tr>
                        <?php else: ?>
                            <?php while ($row = $top_cars->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['Brand']; ?></td>
                                    <td><?php echo $row['Model']; ?></td>
                                    <td><?php echo $row['Car_Type']; ?></td>
                                    <td><?php echo $row['total_bookings']; ?></td>
                                    <td>NPR <?php echo number_format($row['total_revenue']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Recent Payments -->
            <div class="report-section">
                <h3>Recent Payments</h3>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Car</th>
                            <th>Amount (NPR)</th>
                            <th>Method</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_payments->num_rows == 0): ?>
                            <tr><td colspan="6" class="no-data">No payments recorded yet.</td></tr>
                        <?php else: ?>
                            <?php while ($row = $recent_payments->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $row['PaymentID']; ?></td>
                                    <td><?php echo $row['C_Name']; ?></td>
                                    <td><?php echo $row['Brand'] . ' ' . $row['Model']; ?></td>
                                    <td><?php echo number_format($row['Amount']); ?></td>
                                    <td><?php echo $row['Payment_Method'] ? $row['Payment_Method'] : 'Unknown'; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($row['Payment_Status']); ?>">
                                            <?php echo $row['Payment_Status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>
</html>