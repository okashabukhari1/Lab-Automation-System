<?php
// tester/index.php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a Tester
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Tester') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];

// Fetch dashboard statistics
$stats = getTesterStats($conn, $user_id);
$recent_tests = getRecentTests($conn, $user_id, 10);
$pending_tests = getPendingTests($conn, $user_id);

// Get counts
$total_tests_query = "SELECT COUNT(*) as count FROM tests WHERE tester_id = ?";
$stmt = $conn->prepare($total_tests_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_tests = $stmt->get_result()->fetch_assoc()['count'];

$today_tests_query = "SELECT COUNT(*) as count FROM tests WHERE tester_id = ? AND DATE(test_date) = CURDATE()";
$stmt = $conn->prepare($today_tests_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$today_tests = $stmt->get_result()->fetch_assoc()['count'];

$passed_query = "SELECT COUNT(*) as count FROM tests WHERE tester_id = ? AND test_status = 'Passed'";
$stmt = $conn->prepare($passed_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$passed_tests = $stmt->get_result()->fetch_assoc()['count'];

$failed_query = "SELECT COUNT(*) as count FROM tests WHERE tester_id = ? AND test_status = 'Failed'";
$stmt = $conn->prepare($failed_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$failed_tests = $stmt->get_result()->fetch_assoc()['count'];

// include '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tester Dashboard - Lab Automation System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .top-bar h1 {
            font-size: 24px;
            color: #2c3e50;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .logout-btn:hover {
            background: #c0392b;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }
        
        .stat-card.success {
            border-left-color: #27ae60;
        }
        
        .stat-card.danger {
            border-left-color: #e74c3c;
        }
        
        .stat-card.warning {
            border-left-color: #f39c12;
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .section-header h2 {
            font-size: 20px;
            color: #2c3e50;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .table-responsive {
            overflow-x: auto;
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
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-progress {
            background: #cce5ff;
            color: #004085;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-btns {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }
        
        .btn-edit {
            background: #f39c12;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Tester Panel</h2>
                <p><?php echo htmlspecialchars($user_name); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php" class="active">Dashboard</a></li>
                <li><a href="my_tests.php">My Tests</a></li>
                <li><a href="new_test.php">Create New Test</a></li>
                <li><a href="pending_tests.php">Pending Tests</a></li>
                <li><a href="search_products.php">Search Products</a></li>
                <li><a href="search_tests.php">Search Tests</a></li>
                <li><a href="test_history.php">Test History</a></li>
                <li class="logout"><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <h1>Tester Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user_name); ?></span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Tests Conducted</h3>
                    <div class="stat-value"><?php echo $total_tests; ?></div>
                </div>
                <div class="stat-card warning">
                    <h3>Tests Today</h3>
                    <div class="stat-value"><?php echo $today_tests; ?></div>
                </div>
                <div class="stat-card success">
                    <h3>Passed Tests</h3>
                    <div class="stat-value"><?php echo $passed_tests; ?></div>
                </div>
                <div class="stat-card danger">
                    <h3>Failed Tests</h3>
                    <div class="stat-value"><?php echo $failed_tests; ?></div>
                </div>
            </div>

            <!-- Pending Tests Section -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Pending Tests</h2>
                    <a href="pending_tests.php" class="btn btn-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <?php if (count($pending_tests) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Test ID</th>
                                <th>Product ID</th>
                                <th>Product Name</th>
                                <th>Test Type</th>
                                <th>Test Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($pending_tests, 0, 5) as $test): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($test['test_id']); ?></td>
                                <td><?php echo htmlspecialchars($test['product_id']); ?></td>
                                <td><?php echo htmlspecialchars($test['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($test['test_type_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($test['test_date'])); ?></td>
                                <td><span class="badge badge-pending"><?php echo $test['test_status']; ?></span></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="update_test.php?id=<?php echo $test['test_id']; ?>" class="btn btn-sm btn-edit">Update</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state">
                        <p>No pending tests found.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Tests Section -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Recent Tests</h2>
                    <a href="my_tests.php" class="btn btn-primary">View All Tests</a>
                </div>
                <div class="table-responsive">
                    <?php if (count($recent_tests) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Test ID</th>
                                <th>Product ID</th>
                                <th>Product Name</th>
                                <th>Test Type</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_tests as $test): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($test['test_id']); ?></td>
                                <td><?php echo htmlspecialchars($test['product_id']); ?></td>
                                <td><?php echo htmlspecialchars($test['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($test['test_type_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($test['test_date'])); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-pending';
                                    if ($test['test_status'] == 'Passed') $badge_class = 'badge-success';
                                    elseif ($test['test_status'] == 'Failed') $badge_class = 'badge-danger';
                                    elseif ($test['test_status'] == 'In Progress') $badge_class = 'badge-progress';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $test['test_status']; ?></span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="view_test.php?id=<?php echo $test['test_id']; ?>" class="btn btn-sm btn-view">View</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state">
                        <p>No recent tests found.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="../admin/assets/js/confirm.js"></script>
</body>
</html>