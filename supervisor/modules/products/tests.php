<?php
// supervisor/modules/products/tests.php
require_once "../../auth/check-login.php";
require_once "../../auth/check-role.php";
require_once "../../../config/database.php";
require_once "../../../includes/functions.php";
$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Supervisor';

// FILTERS
$filter_test_status = $_GET['test_status'] ?? 'all';
$filter_product_status = $_GET['product_status'] ?? 'all';
$filter_test_status = trim($filter_test_status);
$filter_product_status = trim($filter_product_status);

$conditions = [];
if($filter_test_status !== 'all') {
    $status_esc = $conn->real_escape_string($filter_test_status);
    $conditions[] = "t.test_status = '$status_esc'";
}
if($filter_product_status !== 'all') {
    $status_esc = $conn->real_escape_string($filter_product_status);
    $conditions[] = "p.current_status = '$status_esc'";
}
$where = count($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// MAIN QUERY with derived approval_status
$sql = "
SELECT 
    t.test_id,
    t.test_date,
    t.test_time,
    t.test_status,
    t.observed_results,
    t.test_remarks,
    t.approval_date,
    p.product_name,
    p.current_status AS product_status,
    tt.test_type_name,
    u.full_name AS tester_name,
    CASE 
        WHEN t.test_status = 'Passed' THEN 'Approved'
        WHEN t.test_status = 'Failed' THEN 'Rejected'
        ELSE 'Pending'
    END AS approval_status
FROM tests t
JOIN products p ON t.product_id = p.product_id
JOIN test_types tt ON t.test_type_id = tt.test_type_id
LEFT JOIN users u ON t.tester_id = u.user_id
$where
ORDER BY t.test_date DESC, t.test_time DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Product Tests - Supervisor</title>
<style>
    /* Shared dashboard styles */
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
    .top-bar { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 6px 18px rgba(0,0,0,0.06); display: flex; justify-content: space-between; align-items: center; }
    .top-bar h1 { font-size: 20px; color: #2c3e50; }
    .content-section { background: white; padding: 20px 22px; border-radius: 8px; box-shadow: 0 1px 0 rgba(0,0,0,0.02); }
    .filter-pill { display:inline-block; padding:8px 14px; background:#e9f5ff; color:#0b66d0; border-radius: 14px; margin-right:8px; text-decoration:none; border:1px solid transparent; font-weight:600; }
    .filter-pill.active { background:#0b66d0; color:#fff; }
    .btn { padding: 8px 14px; background: #007bff; color: #fff; border-radius: 6px; text-decoration:none; display:inline-block; border:none; cursor:pointer; }
    .btn-sm { padding:4px 8px; font-size:13px; border-radius:6px; }
    .btn-success { background: #28a745; }
    .btn-danger { background: #dc3545; }
    .btn:hover { opacity: 0.95; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { padding: 12px 10px; border-bottom: 1px solid #ecf0f1; vertical-align: middle; }
    th { background: #fff; border-bottom: 2px solid #f0f2f5; text-transform: uppercase; font-size: 13px; text-align: center; }

    /* Column widths and alignment */
    th.col-id, td.col-id { width: 140px; text-align: left; }
    th.col-product, td.col-product { width: 340px; text-align: left; }
    th.col-product-status, td.col-product-status { width: 140px; text-align: center; }
    th.col-testtype, td.col-testtype { width: 140px; text-align: left; }
    th.col-date, td.col-date { width: 120px; text-align: left; }
    th.col-tester, td.col-tester { width: 160px; text-align: left; }
    th.col-teststatus, td.col-teststatus { width: 120px; text-align: center; }
    th.col-observed, td.col-observed { width: 180px; text-align: left; }
    th.col-remarks, td.col-remarks { width: 180px; text-align: left; }
    th.col-approval, td.col-approval { width: 120px; text-align: center; }

    .product-cell { max-width: 340px; white-space: normal; word-break: break-word; line-height:1.3; }
    .badge { display: inline-block; padding: 6px 10px; border-radius: 12px; color: white; font-weight: 700; font-size:13px; white-space:nowrap; min-width:72px; text-align:center; }
    .Pending { background: #f0ad4e; }
    .InProgress { background: #17a2b8; }
    .Passed { background: #27ae60; }
    .Failed { background: #e74c3c; }
    .approval-actions { display:flex; gap:8px; justify-content:center; align-items:center; }

    @media (max-width:1100px){
        th.col-product, td.col-product { width: 240px; }
        .product-cell { max-width:240px; }
    }

    @media (max-width:768px){ .top-bar { flex-direction:column; gap:10px } }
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
                <li><a href="list.php">Products</a></li>
                <li><a href="tests.php" class="active">Tests</a></li>
                <li><a href="test_approval.php">Test Approval</a></li>
                <li><a href="../reports/index.php">Reports</a></li>
                <li><a href="../cpri/list.php">CPRI Submissions</a></li>
                <li><a href="../remanufacturing/list.php">Re-Manufacturing</a></li>
                <li><a href="../../../logout.php">Logout</a></li>
            </ul>
        </aside>
        <main class="main-content">
            <div class="top-bar">
                <h1>Product Tests</h1>
                <div class="user-info">Welcome, <?php echo htmlspecialchars($user_name); ?> <a href="../../../logout.php" class="logout-btn" style="margin-left:12px;text-decoration:none;padding:8px 12px;background:#e74c3c;color:#fff;border-radius:6px;">Logout</a></div>
            </div>
            <div class="content-section">
                <div style="margin-bottom:12px;">
                    <!-- Filters -->
                    <div style="margin-bottom:10px;">
                        <strong>Test Status: </strong>
                        <?php
                        $test_statuses = ['all','Pending','In Progress','Passed','Failed'];
                        foreach ($test_statuses as $s) {
                            $active = ($filter_test_status === $s) ? 'active' : '';
                            $url = "?test_status=$s&product_status=$filter_product_status";
                            echo "<a class='filter-pill $active' href='$url'>$s</a>";
                        }
                        ?>
                    </div>
                    <div>
                        <strong>Product Status: </strong>
                        <?php
                        $product_statuses = ['all','In Testing','Passed','Failed','Re-Manufacturing','Sent to CPRI'];
                        foreach ($product_statuses as $s) {
                            $active = ($filter_product_status === $s) ? 'active' : '';
                            $url = "?test_status=$filter_test_status&product_status=$s";
                            echo "<a class='filter-pill $active' href='$url'>$s</a>";
                        }
                        ?>
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-id">Test ID</th>
                                <th class="col-product">Product</th>
                                <th class="col-product-status">Product Status</th>
                                <th class="col-testtype">Test Type</th>
                                <th class="col-date">Date</th>
                                <th class="col-tester">Tester</th>
                                <th class="col-teststatus">Test Status</th>
                                <th class="col-observed">Observed</th>
                                <th class="col-remarks">Remarks</th>
                                <th class="col-approval">Approval</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($r = $result->fetch_assoc()): 
                                    $testStatusClass = str_replace(" ","",$r['test_status']);
                                    $productStatusClass = str_replace(" ","",$r['product_status']);
                                ?>
                                    <tr>
                                        <td class="col-id"><?php echo htmlspecialchars($r['test_id']); ?></td>
                                        <td class="col-product"><div class="product-cell"><?php echo htmlspecialchars($r['product_name']); ?></div></td>
                                        <td class="col-product-status"><span class="badge <?php echo htmlspecialchars($productStatusClass); ?>"><?php echo htmlspecialchars($r['product_status']); ?></span></td>
                                        <td class="col-testtype"><?php echo htmlspecialchars($r['test_type_name']); ?></td>
                                        <td class="col-date"><?php echo htmlspecialchars($r['test_date']); ?></td>
                                        <td class="col-tester"><?php echo htmlspecialchars($r['tester_name'] ?? '-'); ?></td>
                                        <td class="col-teststatus"><span class="badge <?php echo htmlspecialchars($testStatusClass); ?>"><?php echo htmlspecialchars($r['test_status']); ?></span></td>
                                        <td class="col-observed"><?php echo htmlspecialchars($r['observed_results'] ?? '-'); ?></td>
                                        <td class="col-remarks"><?php echo htmlspecialchars($r['test_remarks'] ?? '-'); ?></td>
                                        <td class="col-approval">
                                            <?php if($r['approval_status'] === 'Pending'): ?>
                                                <div class="approval-actions">
                                                    <form method="post" action="update-test-approval.php" style="display:inline;">
                                                        <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($r['test_id']); ?>">
                                                        <button type="submit" name="action" value="Approved" class="btn btn-sm btn-success">Approve</button>
                                                    </form>
                                                    <form method="post" action="update-test-approval.php" style="display:inline;">
                                                        <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($r['test_id']); ?>">
                                                        <button type="submit" name="action" value="Rejected" class="btn btn-sm btn-danger">Reject</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($r['approval_status']); ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="10">NO TESTS FOUND</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="../../../admin/assets/js/confirm.js"></script>
</body>
</html>

<?php 
// Connection is managed by config/database.php, no need to close
?>
