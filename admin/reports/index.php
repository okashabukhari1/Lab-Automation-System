<?php
// admin/reports/index.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../../login.php");
    exit();
}

$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Product Statistics
$product_stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN current_status = 'In Testing' THEN 1 ELSE 0 END) as in_testing,
    SUM(CASE WHEN current_status = 'Passed' THEN 1 ELSE 0 END) as passed,
    SUM(CASE WHEN current_status = 'Failed' THEN 1 ELSE 0 END) as failed,
    SUM(CASE WHEN current_status = 'Sent to CPRI' THEN 1 ELSE 0 END) as cpri,
    SUM(CASE WHEN current_status = 'Re-Manufacturing' THEN 1 ELSE 0 END) as remanufacturing
    FROM products
    WHERE DATE(created_at) BETWEEN ? AND ?";
$stmt = $conn->prepare($product_stats_query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$product_stats = $stmt->get_result()->fetch_assoc();

// Test Statistics
$test_stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN test_status = 'Passed' THEN 1 ELSE 0 END) as passed,
    SUM(CASE WHEN test_status = 'Failed' THEN 1 ELSE 0 END) as failed,
    SUM(CASE WHEN test_status IN ('Pending', 'In Progress') THEN 1 ELSE 0 END) as pending
    FROM tests
    WHERE DATE(test_date) BETWEEN ? AND ?";
$stmt = $conn->prepare($test_stats_query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$test_stats = $stmt->get_result()->fetch_assoc();

// Products by Type
$products_by_type_query = "SELECT pt.product_type_name, COUNT(p.product_id) as count
                          FROM product_types pt
                          LEFT JOIN products p ON pt.product_type_id = p.product_type_id 
                          AND DATE(p.created_at) BETWEEN ? AND ?
                          GROUP BY pt.product_type_id
                          ORDER BY count DESC";
$stmt = $conn->prepare($products_by_type_query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$products_by_type = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Tests by Type
$tests_by_type_query = "SELECT tt.test_type_name, COUNT(t.test_id) as count
                       FROM test_types tt
                       LEFT JOIN tests t ON tt.test_type_id = t.test_type_id 
                       AND DATE(t.test_date) BETWEEN ? AND ?
                       GROUP BY tt.test_type_id
                       ORDER BY count DESC";
$stmt = $conn->prepare($tests_by_type_query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$tests_by_type = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// CPRI Statistics
$cpri_stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN approval_status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN approval_status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN approval_status IN ('Submitted', 'Under Review') THEN 1 ELSE 0 END) as pending
    FROM cpri_submissions
    WHERE DATE(submission_date) BETWEEN ? AND ?";
$stmt = $conn->prepare($cpri_stats_query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$cpri_stats = $stmt->get_result()->fetch_assoc();

// Remanufacturing Statistics
$remanufacturing_stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status IN ('Pending', 'In Progress') THEN 1 ELSE 0 END) as pending,
    SUM(COALESCE(cost, 0)) as total_cost
    FROM remanufacturing_records
    WHERE DATE(remanufacturing_date) BETWEEN ? AND ?";
$stmt = $conn->prepare($remanufacturing_stats_query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$remanufacturing_stats = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            color: #333;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid #34495e;
        }
        
        .sidebar-header h2 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 13px;
            color: #bdc3c7;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #34495e;
            border-left: 3px solid #3498db;
        }
        
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
        }
        
        .top-bar {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .top-bar h1 {
            font-size: 24px;
            color: #2c3e50;
        }
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .date-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: flex-end;
        }
        
        .date-filter .form-group {
            flex: 1;
        }
        
        .date-filter label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .date-filter input {
            width: 100%;
            padding: 10px;
            border: 2px solid #ecf0f1;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th,
        table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        
        table th {
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="../index.php">Dashboard</a></li>
                <li><a href="../products/list.php">Products</a></li>
                <li><a href="../products/add.php">Add Product</a></li>
                <li><a href="../tests/list.php">Tests</a></li>
                <li><a href="../users/list.php">Users</a></li>
                <li><a href="../users/add.php">Add User</a></li>
                <li><a href="../cpri/list.php">CPRI Submissions</a></li>
                <li><a href="../remanufacturing/list.php">Re-Manufacturing</a></li>
                <li><a href="index.php" class="active">Reports</a></li>
                <li><a href="../search.php">Advanced Search</a></li>
                <li><a href="../config.php">System Config</a></li>
                <li><a href="../logs.php">Activity Logs</a></li>
                <li><a href="../../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>Reports & Analytics</h1>
            </div>

            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Date Range Filter</h2>
                <form method="GET" action="">
                    <div class="date-filter">
                        <div class="form-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Generate Report</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Product Statistics -->
            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Product Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Products</h3>
                        <div class="stat-value"><?php echo $product_stats['total']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>In Testing</h3>
                        <div class="stat-value"><?php echo $product_stats['in_testing']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Passed</h3>
                        <div class="stat-value"><?php echo $product_stats['passed']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Failed</h3>
                        <div class="stat-value"><?php echo $product_stats['failed']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Sent to CPRI</h3>
                        <div class="stat-value"><?php echo $product_stats['cpri']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Re-Manufacturing</h3>
                        <div class="stat-value"><?php echo $product_stats['remanufacturing']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Test Statistics -->
            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Test Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Tests</h3>
                        <div class="stat-value"><?php echo $test_stats['total']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Passed Tests</h3>
                        <div class="stat-value"><?php echo $test_stats['passed']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Failed Tests</h3>
                        <div class="stat-value"><?php echo $test_stats['failed']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Pending Tests</h3>
                        <div class="stat-value"><?php echo $test_stats['pending']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Products by Type -->
            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Products by Type</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product Type</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products_by_type as $type): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($type['product_type_name']); ?></td>
                            <td><?php echo $type['count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tests by Type -->
            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Tests by Type</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Test Type</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tests_by_type as $type): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($type['test_type_name']); ?></td>
                            <td><?php echo $type['count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- CPRI Statistics -->
            <div class="content-section">
                <h2 style="margin-bottom: 20px;">CPRI Submissions</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Submissions</h3>
                        <div class="stat-value"><?php echo $cpri_stats['total']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Approved</h3>
                        <div class="stat-value"><?php echo $cpri_stats['approved']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Rejected</h3>
                        <div class="stat-value"><?php echo $cpri_stats['rejected']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Pending</h3>
                        <div class="stat-value"><?php echo $cpri_stats['pending']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Remanufacturing Statistics -->
            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Re-Manufacturing Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Records</h3>
                        <div class="stat-value"><?php echo $remanufacturing_stats['total']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Completed</h3>
                        <div class="stat-value"><?php echo $remanufacturing_stats['completed']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Pending</h3>
                        <div class="stat-value"><?php echo $remanufacturing_stats['pending']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Cost</h3>
                        <div class="stat-value">Rs.<?php echo number_format($remanufacturing_stats['total_cost'], 2); ?></div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
