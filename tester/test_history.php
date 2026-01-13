<?php
// tester/test_history.php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Tester') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get date range
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN test_status = 'Passed' THEN 1 ELSE 0 END) as passed,
                SUM(CASE WHEN test_status = 'Failed' THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN test_status = 'Pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN test_status = 'In Progress' THEN 1 ELSE 0 END) as in_progress
                FROM tests 
                WHERE tester_id = ? AND test_date BETWEEN ? AND ?";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get tests by month
$monthly_query = "SELECT 
                  DATE_FORMAT(test_date, '%Y-%m') as month,
                  COUNT(*) as total,
                  SUM(CASE WHEN test_status = 'Passed' THEN 1 ELSE 0 END) as passed,
                  SUM(CASE WHEN test_status = 'Failed' THEN 1 ELSE 0 END) as failed
                  FROM tests
                  WHERE tester_id = ? AND test_date BETWEEN ? AND ?
                  GROUP BY DATE_FORMAT(test_date, '%Y-%m')
                  ORDER BY month DESC";
$stmt = $conn->prepare($monthly_query);
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$monthly_result = $stmt->get_result();

// Get tests by type
$type_query = "SELECT 
               tt.test_type_name,
               COUNT(*) as total,
               SUM(CASE WHEN t.test_status = 'Passed' THEN 1 ELSE 0 END) as passed,
               SUM(CASE WHEN t.test_status = 'Failed' THEN 1 ELSE 0 END) as failed
               FROM tests t
               JOIN test_types tt ON t.test_type_id = tt.test_type_id
               WHERE t.tester_id = ? AND t.test_date BETWEEN ? AND ?
               GROUP BY tt.test_type_name
               ORDER BY total DESC";
$stmt = $conn->prepare($type_query);
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$type_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test History - Lab Automation System</title>
    <link rel="stylesheet" href="../admin/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .page-header {
            background: white;
            padding: 20px 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h1 {
            font-size: 24px;
            color: #2c3e50;
        }
        
        .btn-back {
            background: #95a5a6;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
        
        .filter-section {
            background: white;
            padding: 20px 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 13px;
        }
        
        .form-group input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        
        .stat-card.info {
            border-left-color: #3498db;
        }
        
        .stat-card h3 {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card .percentage {
            font-size: 14px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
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
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-fill {
            height: 100%;
            background: #27ae60;
            transition: width 0.3s;
        }
        
        .progress-fill.danger {
            background: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Tester Panel</h2>
                <p class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="my_tests.php">My Tests</a></li>
                <li><a href="new_test.php">Create New Test</a></li>
                <li><a href="pending_tests.php">Pending Tests</a></li>
                <li><a href="search_products.php">Search Products</a></li>
                <li><a href="search_tests.php">Search Tests</a></li>
                <li><a href="test_history.php" class="active">Test History</a></li>
                <li class="logout"><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
        <div class="page-header">
            <h1>Test History & Analytics</h1>
            <a href="index.php" class="btn-back">← Dashboard</a>
        </div>

        <!-- Date Filter -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
                </div>
                <button type="submit" class="btn-primary">Apply</button>
            </form>
        </div>

        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card info">
                <h3>Total Tests</h3>
                <div class="value"><?php echo $stats['total']; ?></div>
                <div class="percentage">
                    <?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>
                </div>
            </div>
            
            <div class="stat-card success">
                <h3>Passed Tests</h3>
                <div class="value"><?php echo $stats['passed']; ?></div>
                <div class="percentage">
                    <?php echo $stats['total'] > 0 ? round(($stats['passed'] / $stats['total']) * 100, 1) : 0; ?>% pass rate
                </div>
            </div>
            
            <div class="stat-card danger">
                <h3>Failed Tests</h3>
                <div class="value"><?php echo $stats['failed']; ?></div>
                <div class="percentage">
                    <?php echo $stats['total'] > 0 ? round(($stats['failed'] / $stats['total']) * 100, 1) : 0; ?>% failure rate
                </div>
            </div>
            
            <div class="stat-card warning">
                <h3>Pending Tests</h3>
                <div class="value"><?php echo $stats['pending'] + $stats['in_progress']; ?></div>
                <div class="percentage">
                    In Progress: <?php echo $stats['in_progress']; ?>
                </div>
            </div>
        </div>

        <!-- Monthly Breakdown -->
        <div class="content-section">
            <h2 class="section-title">Monthly Breakdown</h2>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Total Tests</th>
                        <th>Passed</th>
                        <th>Failed</th>
                        <th>Pass Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $monthly_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('F Y', strtotime($row['month'] . '-01')); ?></td>
                        <td><?php echo $row['total']; ?></td>
                        <td style="color: #27ae60; font-weight: 600;"><?php echo $row['passed']; ?></td>
                        <td style="color: #e74c3c; font-weight: 600;"><?php echo $row['failed']; ?></td>
                        <td>
                            <?php 
                            $pass_rate = $row['total'] > 0 ? ($row['passed'] / $row['total']) * 100 : 0;
                            echo round($pass_rate, 1) . '%';
                            ?>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $pass_rate; ?>%;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Test Type Breakdown -->
        <div class="content-section">
            <h2 class="section-title">Performance by Test Type</h2>
            <table>
                <thead>
                    <tr>
                        <th>Test Type</th>
                        <th>Total Tests</th>
                        <th>Passed</th>
                        <th>Failed</th>
                        <th>Success Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $type_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['test_type_name']); ?></td>
                        <td><?php echo $row['total']; ?></td>
                        <td style="color: #27ae60; font-weight: 600;"><?php echo $row['passed']; ?></td>
                        <td style="color: #e74c3c; font-weight: 600;"><?php echo $row['failed']; ?></td>
                        <td>
                            <?php 
                            $success_rate = $row['total'] > 0 ? ($row['passed'] / $row['total']) * 100 : 0;
                            echo round($success_rate, 1) . '%';
                            ?>
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $success_rate < 70 ? 'danger' : ''; ?>" 
                                     style="width: <?php echo $success_rate; ?>%;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>