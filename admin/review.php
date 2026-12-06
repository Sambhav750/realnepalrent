<?php
session_start();

if (!isset($_SESSION['AdminID'])) {
    header("Location: login.php");
    exit();
}

include '../config/db_connect.php';

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM reviews WHERE ReviewID = $id");
    header("Location: reviews.php?msg=Review deleted");
    exit();
}

// Optional: hide a review (admin moderation)
if (isset($_GET['hide']) && is_numeric($_GET['hide'])) {
    $id = intval($_GET['hide']);
    $conn->query("UPDATE reviews SET Is_Approved = 0 WHERE ReviewID = $id");
    header("Location: reviews.php?msg=Review hidden");
    exit();
}

// Optional: restore a hidden review
if (isset($_GET['show']) && is_numeric($_GET['show'])) {
    $id = intval($_GET['show']);
    $conn->query("UPDATE reviews SET Is_Approved = 1 WHERE ReviewID = $id");
    header("Location: reviews.php?msg=Review shown");
    exit();
}

$sql = "SELECT r.*, c.C_Name, c.C_Email, car.Brand, car.Model
        FROM reviews r
        JOIN customers c ON r.CustomerID = c.CustomerID
        JOIN cars car ON r.CarID = car.CarID
        ORDER BY r.Review_Date DESC";
$reviews = $conn->query($sql);

$total_count  = $conn->query("SELECT COUNT(*) FROM reviews")->fetch_row()[0];
$hidden_count = $conn->query("SELECT COUNT(*) FROM reviews WHERE Is_Approved = 0")->fetch_row()[0];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Reviews - NepalRent</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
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
        .sidebar ul li:hover,
        .sidebar ul li.active {
            background: #2a2a4e;
            border-left-color: var(--primary);
        }
        .sidebar ul li a {
            color: #ccc;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar ul li a:hover { color: white; }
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

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow-x: auto;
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
        table tr:hover td { background: #f9f9f9; }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-visible { background: #dcfce7; color: #166534; }
        .status-hidden  { background: #fee2e2; color: #991b1b; }

        .btn-small {
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 4px;
        }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-warning:hover { background: #d97706; }
        .btn-success { background: #22c55e; color: white; }
        .btn-success:hover { background: #16a34a; }
        .btn-danger  { background: #ef4444; color: white; }
        .btn-danger:hover  { background: #dc2626; }

        .stars {
            color: #f59e0b;
            font-size: 16px;
            letter-spacing: 2px;
        }

        .alert {
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .no-data {
            text-align: center;
            color: #888;
            padding: 30px;
        }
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
                <li><a href="reports.php"><span class="icon"></span><span>Reports</span></a></li>
                <li class="active"><a href="reviews.php"><span class="icon"></span><span>Reviews</span></a></li>
                <li class="logout-link"><a href="logout.php"><span class="icon"></span><span>Logout</span></a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="main-header">
                <h1>Customer Reviews</h1>
                <span class="admin-info">Welcome, <?php echo $_SESSION['AdminUsername']; ?></span>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
            <?php endif; ?>

            <!-- Summary -->
            <div style="margin-bottom:15px; font-size:14px; color:#555;">
                <strong><?php echo $total_count; ?></strong> total reviews
                <?php if ($hidden_count > 0): ?>
                    · <strong style="color:#dc2626;"><?php echo $hidden_count; ?></strong> hidden
                <?php endif; ?>
            </div>

            <!-- Reviews Table -->
            <div class="table-container">
                <?php if ($reviews->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Car</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $reviews->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $row['ReviewID']; ?></td>
                                    <td>
                                        <strong><?php echo $row['C_Name']; ?></strong>
                                        <br><small style="color:#888;"><?php echo $row['C_Email']; ?></small>
                                    </td>
                                    <td><?php echo $row['Brand'] . ' ' . $row['Model']; ?></td>
                                    <td>
                                        <span class="stars">
                                            <?php
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo ($i <= $row['Rating']) ? '★' : '☆';
                                            }
                                            ?>
                                        </span>
                                        <br><small style="color:#888;"><?php echo $row['Rating']; ?> / 5</small>
                                    </td>
                                    <td style="max-width:280px;">
                                        <?php echo htmlspecialchars($row['Comment']); ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['Review_Date'])); ?></td>
                                    <td>
                                        <?php if ($row['Is_Approved']): ?>
                                            <span class="status-badge status-visible">Visible</span>
                                        <?php else: ?>
                                            <span class="status-badge status-hidden">Hidden</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['Is_Approved']): ?>
                                            <a href="reviews.php?hide=<?php echo $row['ReviewID']; ?>"
                                               class="btn-small btn-warning"
                                               onclick="return confirm('Hide this review from the site?')">Hide</a>
                                        <?php else: ?>
                                            <a href="reviews.php?show=<?php echo $row['ReviewID']; ?>"
                                               class="btn-small btn-success">Show</a>
                                        <?php endif; ?>
                                        <a href="reviews.php?delete=<?php echo $row['ReviewID']; ?>"
                                           class="btn-small btn-danger"
                                           onclick="return confirm('Delete this review permanently?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">No reviews yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>