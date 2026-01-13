<?php
// supervisor/modules/cpri/list.php
require_once "../../auth/check-login.php";
require_once "../../auth/check-role.php";
require_once "../../../config/database.php";
require_once "../../../includes/functions.php";
$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Supervisor';

// Filters
$status_filter = $_GET['status'] ?? '';
$search_term = $_GET['search'] ?? '';

$query = "SELECT c.cpri_id, c.product_id, c.submission_date, c.cpri_reference_number,
                 c.approval_status, p.product_name, u.full_name AS submitted_by_name
          FROM cpri_submissions c
          JOIN products p ON c.product_id = p.product_id
          JOIN users u ON c.submitted_by = u.user_id
          WHERE 1=1";

$params = [];
$types = "";

if (!empty($status_filter)) {
    $query .= " AND c.approval_status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search_term)) {
    $query .= " AND (c.product_id LIKE ? OR p.product_name LIKE ? OR c.cpri_reference_number LIKE ?)";
    $like = "%$search_term%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$query .= " ORDER BY c.submission_date DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$submissions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CPRI Submissions - Supervisor</title>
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
        .top-bar { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 6px 18px rgba(0,0,0,0.06); display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 20px; color: #2c3e50; }
        .content-section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.04); }
        .filters { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:15px; }
        .filters input, .filters select { padding:10px; border:1px solid #ddd; border-radius:6px; }
        .filter-pill { display:inline-block; padding:8px 12px; background:#e9f5ff; color:#0b66d0; border-radius: 12px; margin-right:8px; font-weight:600; }
        .filter-pill.active { background:#0b66d0; color:#fff; }
        .reports-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-top: 12px; }
        table { width:100%; border-collapse:collapse; margin-top: 10px; }
        th, td { padding:12px 10px; border-bottom:1px solid #eee; text-align:left; vertical-align: middle; }
        th { background:#fff; border-bottom:2px solid #f0f2f5; text-transform:uppercase; font-size:13px; }
        .badge { padding:6px 10px; border-radius:12px; font-size:12px; font-weight:600; white-space:nowrap; }
        .badge-approved { background:#d4edda; color:#155724; }
        .badge-rejected { background:#f8d7da; color:#721c24; }
        .badge-pending { background:#cce5ff; color:#004085; }
        .btn { padding:8px 14px; background:#3498db; color:#fff; border-radius:6px; text-decoration:none; display:inline-block; }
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
                <li><a href="../products/list.php">Products</a></li>
                <li><a href="../products/tests.php">Tests</a></li>
                <li><a href="../products/test_approval.php">Test Approval</a></li>
                <li><a href="../reports/index.php">Reports</a></li>
                <li><a href="list.php" class="active">CPRI Submissions</a></li>
                <li><a href="../remanufacturing/list.php">Re-Manufacturing</a></li>
                <li><a href="../../../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>CPRI Submissions</h1>
                <div class="user-info">Welcome, <?php echo htmlspecialchars($user_name); ?> <a href="../../../logout.php" class="btn" style="margin-left:12px;background:#e74c3c;">Logout</a></div>
            </div>

            <div class="content-section">
                <form method="get" class="filters">
                    <input type="text" name="search" placeholder="Search Product / Ref" value="<?php echo htmlspecialchars($search_term); ?>">
                    <select name="status">
                        <option value="">All Statuses</option>
                        <?php
                        $statuses = ['Submitted','Under Review','Approved','Rejected','Resubmission Required'];
                        foreach ($statuses as $s) {
                            $sel = $status_filter === $s ? 'selected' : '';
                            echo "<option value=\"$s\" $sel>$s</option>";
                        }
                        ?>
                    </select>
                    <button class="btn" type="submit">Filter</button>
                </form>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>CPRI ID</th>
                                <th>Product</th>
                                <th>Submission Date</th>
                                <th>Reference</th>
                                <th>Status</th>
                                <th>Submitted By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$submissions): ?>
                                <tr><td colspan="6" style="text-align:center;color:#777;padding:20px;">No submissions found</td></tr>
                            <?php else: ?>
                                <?php foreach ($submissions as $row): ?>
                                    <?php
                                    $badge = 'badge-pending';
                                    if ($row['approval_status'] === 'Approved') $badge = 'badge-approved';
                                    elseif ($row['approval_status'] === 'Rejected' || $row['approval_status'] === 'Resubmission Required') $badge = 'badge-rejected';
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['cpri_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['product_id'] . ' - ' . $row['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['submission_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['cpri_reference_number'] ?? 'N/A'); ?></td>
                                        <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['approval_status']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['submitted_by_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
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
