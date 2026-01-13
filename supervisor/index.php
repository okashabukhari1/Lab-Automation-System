<?php
// supervisor/index.php
session_start();
require_once "auth/check-login.php";  
require_once "auth/check-role.php";  // supervisor-only
require_once "../config/database.php";
require_once "../includes/functions.php";

$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Supervisor';

function safe_count($conn, $sql) {
    $res = $conn->query($sql);
    return $res ? (int)$res->fetch_assoc()['count'] : 0;
}

// Dashboard stats
$total_products = safe_count($conn, "SELECT COUNT(*) as count FROM products");
$total_tests = safe_count($conn, "SELECT COUNT(*) as count FROM tests");
$tests_today = safe_count($conn, "SELECT COUNT(*) as count FROM tests WHERE DATE(test_date) = CURDATE()");
$pending_approvals = safe_count($conn, "SELECT COUNT(*) as count FROM tests WHERE test_status NOT IN ('Passed','Failed')");

// Recent pending approvals (derived from test_status)
$pending_query = "SELECT t.test_id, p.product_name, tt.test_type_name, t.test_status, u.full_name AS tester, t.created_at
                  FROM tests t
                  JOIN products p ON t.product_id = p.product_id
                  JOIN test_types tt ON t.test_type_id = tt.test_type_id
                  LEFT JOIN users u ON t.tester_id = u.user_id
                  WHERE t.test_status NOT IN ('Passed','Failed')
                  ORDER BY t.created_at DESC
                  LIMIT 10";
$pending_res = $conn->query($pending_query);
$pending_tests = $pending_res ? $pending_res->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisor Dashboard - Lab Automation System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; color: #333; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #2c3e50; color: white; padding: 20px 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 0 20px 20px; border-bottom: 1px solid #34495e; }
        .sidebar-header h2 { font-size: 18px; margin-bottom: 5px; }
        .sidebar-header p { font-size: 13px; color: #bdc3c7; }
        .sidebar-menu { list-style: none; padding: 20px 0; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a { display: block; padding: 12px 20px; color: #ecf0f1; text-decoration: none; transition: background 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #34495e; border-left: 3px solid #3498db; }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px; border-radius: 8px; margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 24px; color: #2c3e50; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .logout-btn { background: #e74c3c; color: white; padding: 8px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .logout-btn:hover { background: #c0392b; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-left: 4px solid #3498db; }
        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.danger { border-left-color: #e74c3c; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.info { border-left-color: #3498db; }
        .stat-card h3 { font-size: 14px; color: #7f8c8d; margin-bottom: 10px; text-transform: uppercase; }
        .stat-card .stat-value { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .content-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #ecf0f1; }
        .section-header h2 { font-size: 20px; color: #2c3e50; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; transition: background 0.3s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        table th { background: #f8f9fa; color: #2c3e50; font-weight: 600; font-size: 13px; text-transform: uppercase; }
        table tr:hover { background: #f8f9fa; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .action-btns { display: flex; gap: 5px; }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        .btn-view { background: #3498db; color: white; }
        .btn-edit { background: #f39c12; color: white; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Supervisor Panel</h2>
                <p><?php echo htmlspecialchars($user_name); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php" class="active">Dashboard</a></li>
                <li><a href="modules/products/list.php">Products</a></li>
                <li><a href="modules/products/tests.php">Tests</a></li>
                <li><a href="modules/products/test_approval.php">Test Approval</a></li>
                <li><a href="modules/reports/index.php">Reports</a></li>
                <li><a href="modules/cpri/list.php">CPRI Submissions</a></li>
                <li><a href="modules/remanufacturing/list.php">Re-Manufacturing</a></li>
                <li><a href="auth/logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <h1>Supervisor Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user_name); ?></span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <div class="stat-value"><?php echo $total_products; ?></div>
                </div>
                <div class="stat-card info">
                    <h3>Total Tests</h3>
                    <div class="stat-value"><?php echo $total_tests; ?></div>
                </div>
                <div class="stat-card warning">
                    <h3>Tests Today</h3>
                    <div class="stat-value"><?php echo $tests_today; ?></div>
                </div>
                <div class="stat-card danger">
                    <h3>Pending Approvals</h3>
                    <div class="stat-value"><?php echo $pending_approvals; ?></div>
                </div>
            </div>

            <!-- Pending Approvals Section -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Pending Test Approvals</h2>
                    <a href="modules/products/test_approval.php" class="btn btn-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <?php if (count($pending_tests) === 0): ?>
                        <div class="empty-state">No pending approvals</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Test ID</th>
                                    <th>Product</th>
                                    <th>Test Type</th>
                                    <th>Tester</th>
                                    <th>Status</th>
                                    <th>Requested At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_tests as $t): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($t['test_id']); ?></td>
                                        <td><?php echo htmlspecialchars($t['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($t['test_type_name']); ?></td>
                                        <td><?php echo htmlspecialchars($t['tester']); ?></td>
                                        <td><span class="badge badge-pending"><?php echo htmlspecialchars($t['test_status']); ?></span></td>
                                        <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>



        </main>
    </div>
</body>
</html>
