<?php
// supervisor/modules/products/list.php
require_once "../../auth/check-login.php";
require_once "../../auth/check-role.php";
require_once "../../../config/database.php";
require_once "../../../includes/functions.php";
$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Supervisor';

// Keep original logic for filtering by status
$status = $_GET['status'] ?? null;

$query = "SELECT p.*, pt.product_type_name
    FROM products p
    JOIN product_types pt ON p.product_type_id = pt.product_type_id";

if ($status) {
    $query .= " WHERE p.current_status = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $status);
} else {
    $stmt = $conn->prepare($query);
}

$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Supervisor</title>
    <style>
        /* Shared dashboard styles (kept concise) */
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
        .top-bar { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 20px; color: #2c3e50; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .logout-btn { background: #e74c3c; color: white; padding: 8px 14px; border-radius: 5px; text-decoration: none; }
        .content-section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .btn { padding: 8px 14px; background: #3498db; color: white; border-radius: 6px; text-decoration: none; display:inline-block; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; text-transform: uppercase; font-size: 13px; }
        .status-badge { padding: 6px 10px; border-radius: 14px; font-weight: 600; display: inline-block; }
        .status-passed { background: #d4edda; color: #155724; }
        .status-failed { background: #f8d7da; color: #721c24; }
        .status-testing { background: #d1ecf1; color: #0c5460; }
        .status-cpri { background: #fff3cd; color: #856404; }
        .status-re { background: #f0e6ff; color: #4b2c6f; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Supervisor Panel</h2>
                <p><?php echo htmlspecialchars($user_name); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="../../index.php">Dashboard</a></li>
                <li><a href="list.php" class="active">Products</a></li>
                <li><a href="tests.php">Tests</a></li>
                <li><a href="test_approval.php">Test Approval</a></li>
                <li><a href="../reports/index.php">Reports</a></li>
                <li><a href="../cpri/list.php">CPRI Submissions</a></li>
                <li><a href="../remanufacturing/list.php">Re-Manufacturing</a></li>
                <li><a href="../../../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>Products <?= $status ? "($status)" : "" ?></h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user_name); ?></span>
                    <a href="../../../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>

            <div class="content-section">
                <div style="margin-bottom:10px;"><a href="tests.php" class="btn">View Tests</a> <a href="test_approval.php" class="btn">Test Approvals</a></div>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$products): ?>
                        <tr><td colspan="5">No products found</td></tr>
                        <?php endif; ?>

                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['product_id']); ?></td>
                            <td><?php echo htmlspecialchars($p['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['product_type_name']); ?></td>
                            <td><span class="status-badge <?php echo htmlspecialchars($status_class = (isset($p['current_status'])?str_replace(' ','',strtolower($p['current_status'])):'')); ?>"><?php echo htmlspecialchars($p['current_status']); ?></span></td>
                            <td>
                                <form method="post" action="update-product-status.php" style="display:flex;gap:8px;align-items:center;">
                                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($p['product_id']); ?>">
                                    <select name="new_status" required style="padding:6px;border-radius:6px;border:1px solid #ddd;">
                                        <option value="">Change status</option>
                                        <option value="In Testing">In Testing</option>
                                        <option value="Passed">Passed</option>
                                        <option value="Failed">Failed</option>
                                        <option value="Sent to CPRI">Sent to CPRI</option>
                                        <option value="Re-Manufacturing">Re-Manufacturing</option>
                                    </select>
                                    <button type="submit" class="btn" style="background:#f39c12;border:none;">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="../../../admin/assets/js/confirm.js"></script>
</body>
</html>
