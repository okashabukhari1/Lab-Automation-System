<?php
// tester/pending_tests.php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Tester') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$pending_tests = getPendingTests($conn, $user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Tests - Lab Automation System</title>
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
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #17a2b8;
        }
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .section-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .section-header h2 {
            font-size: 20px;
            color: #2c3e50;
        }
        
        .count-badge {
            display: inline-block;
            background: #f39c12;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            margin-left: 10px;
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
        
        .priority-high {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .btn {
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            font-size: 13px;
        }
        
        .btn-edit {
            background: #f39c12;
            color: white;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }
        
        .action-btns {
            display: flex;
            gap: 5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #27ae60;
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
                <li><a href="pending_tests.php" class="active">Pending Tests</a></li>
                <li><a href="search_products.php">Search Products</a></li>
                <li><a href="search_tests.php">Search Tests</a></li>
                <li><a href="test_history.php">Test History</a></li>
                <li class="logout"><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
        <div class="page-header">
            <h1>Pending Tests</h1>
            <a href="index.php" class="btn-back">← Dashboard</a>
        </div>

        <div class="alert-info">
            <strong>Note:</strong> These tests are pending completion or are currently in progress. Please update them as soon as testing is completed.
        </div>

        <div class="content-section">
            <div class="section-header">
                <h2>
                    My Pending Tests 
                    <span class="count-badge"><?php echo count($pending_tests); ?></span>
                </h2>
            </div>

            <?php if (count($pending_tests) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Test ID</th>
                            <th>Product ID</th>
                            <th>Product Name</th>
                            <th>Test Type</th>
                            <th>Test Date</th>
                            <th>Days Pending</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_tests as $test): ?>
                        <?php
                        $test_date = strtotime($test['test_date']);
                        $today = strtotime(date('Y-m-d'));
                        $days_pending = floor(($today - $test_date) / (60 * 60 * 24));
                        $is_priority = $days_pending > 3;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($test['test_id']); ?></td>
                            <td><?php echo htmlspecialchars($test['product_id']); ?></td>
                            <td><?php echo htmlspecialchars($test['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($test['test_type_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($test['test_date'])); ?></td>
                            <td class="<?php echo $is_priority ? 'priority-high' : ''; ?>">
                                <?php echo $days_pending; ?> days
                                <?php if ($is_priority): ?>
                                    <span style="font-size: 16px;">⚠</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $badge_class = $test['test_status'] == 'In Progress' ? 'badge-progress' : 'badge-pending';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo $test['test_status']; ?></span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="update_test.php?id=<?php echo $test['test_id']; ?>" class="btn btn-edit">Update</a>
                                    <a href="view_test.php?id=<?php echo $test['test_id']; ?>" class="btn btn-view">View</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <h3>✓ Great Job!</h3>
                <p>You have no pending tests at the moment.</p>
                <p style="margin-top: 20px;">
                    <a href="my_tests.php" class="btn btn-view">View All Tests</a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="../admin/assets/js/confirm.js"></script>
</body>
</html>