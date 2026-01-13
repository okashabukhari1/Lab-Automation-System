<?php
// admin/tests/list.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../../login.php");
    exit();
}

// Filters
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';
$search_term = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$query = "SELECT t.*, p.product_name, p.current_status as product_status, tt.test_type_name, u.full_name as tester_name
          FROM tests t
          JOIN products p ON t.product_id = p.product_id
          JOIN test_types tt ON t.test_type_id = tt.test_type_id
          JOIN users u ON t.tester_id = u.user_id
          WHERE 1=1";

$params = [];
$types = [];

if (!empty($status_filter)) {
    $query .= " AND t.test_status = ?";
    $params[] = $status_filter;
    $types[] = 's';
}

if (!empty($type_filter)) {
    $query .= " AND t.test_type_id = ?";
    $params[] = $type_filter;
    $types[] = 'i';
}

if (!empty($search_term)) {
    $query .= " AND (t.test_id LIKE ? OR t.product_id LIKE ? OR p.product_name LIKE ?)";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types[] = 's';
    $types[] = 's';
    $types[] = 's';
}

if (!empty($date_from)) {
    $query .= " AND t.test_date >= ?";
    $params[] = $date_from;
    $types[] = 's';
}

if (!empty($date_to)) {
    $query .= " AND t.test_date <= ?";
    $params[] = $date_to;
    $types[] = 's';
}

$query .= " ORDER BY t.test_date DESC, t.test_time DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param(implode('', $types), ...$params);
}
$stmt->execute();
$tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle delete action (mark test status as Deleted)
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $delete_query = "UPDATE tests SET test_status = 'Deleted' WHERE test_id = ?";
    $stmt_del = $conn->prepare($delete_query);
    $stmt_del->bind_param("i", $delete_id);
    $stmt_del->execute();
    logActivity($conn, $_SESSION['user_id'], "Deleted test", "tests", $delete_id);
    header("Location: list.php?msg=deleted");
    exit;
}

// Get test types for filter
$test_types = $conn->query("SELECT * FROM test_types WHERE is_active = 1 ORDER BY test_type_name")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tests - Admin Panel</title>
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
        
        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .filter-group select,
        .filter-group input {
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
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-info {
            background: #cce5ff;
            color: #004085;
        }
        
        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }

        /* Option A: page-specific compact table styles */
        .table-compact table th,
        .table-compact table td {
            padding: 8px 10px;
            font-size: 13px;
        }

        .table-compact .col-id { width: 90px; }
        .table-compact .col-product { width: 120px; }
        .table-compact .col-name { width: 220px; }
        .table-compact .col-type { width: 140px; }
        .table-compact .col-date { width: 120px; }
        .table-compact .col-tester { width: 160px; }
        .table-compact .col-status { width: 110px; text-align: center; }
        .table-compact .col-actions { width: 160px; text-align: right; }

        .table-compact .action-group { display: inline-flex; gap: 6px; align-items: center; }

        .btn-edit {
            background: #f39c12;
            color: #fff;
        }

        .btn-delete {
            background: #e74c3c;
            color: #fff;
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
                <li><a href="list.php" class="active">Tests</a></li>
                <li><a href="../users/list.php">Users</a></li>
                <li><a href="../users/add.php">Add User</a></li>
                <li><a href="../cpri/list.php">CPRI Submissions</a></li>
                <li><a href="../remanufacturing/list.php">Re-Manufacturing</a></li>
                <li><a href="../reports/index.php">Reports</a></li>
                <li><a href="../search.php">Advanced Search</a></li>
                <li><a href="../config.php">System Config</a></li>
                <li><a href="../logs.php">Activity Logs</a></li>
                <li><a href="../../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>Tests Management</h1>
            </div>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                <div style="margin:12px 0;padding:12px;background:#dff0d8;color:#3c763d;border-radius:6px;">Test deleted successfully.</div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                <div style="margin:12px 0;padding:12px;background:#dff0d8;color:#3c763d;border-radius:6px;">Test updated successfully.</div>
            <?php endif; ?>

            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Filter Tests</h2>
                <form method="GET" action="">
                    <div class="filters">
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Test ID, Product ID, or Name">
                        </div>
                        <div class="filter-group">
                            <label>Test Status</label>
                            <select name="status">
                                <option value="">All Statuses</option>
                                <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="Passed" <?php echo $status_filter == 'Passed' ? 'selected' : ''; ?>>Passed</option>
                                <option value="Failed" <?php echo $status_filter == 'Failed' ? 'selected' : ''; ?>>Failed</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Test Type</label>
                            <select name="type">
                                <option value="">All Types</option>
                                <?php foreach ($test_types as $type): ?>
                                <option value="<?php echo $type['test_type_id']; ?>" <?php echo $type_filter == $type['test_type_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type['test_type_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="filter-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="filter-group" style="display: flex; align-items: flex-end;">
                            <button type="submit" class="btn btn-primary" style="width: 100%;">Filter</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="content-section">
                <h2 style="margin-bottom: 20px;">Tests List (<?php echo count($tests); ?>)</h2>
                <div class="table-responsive table-compact">
                    <?php if (count($tests) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th class="col-id">Test ID</th>
                                <th class="col-product">Product ID</th>
                                <th class="col-name">Product Name</th>
                                <th class="col-type">Test Type</th>
                                <th class="col-date">Test Date</th>
                                <th class="col-tester">Tester</th>
                                <th class="col-status">Status</th>
                                <th class="col-actions">Actions</th>
                            </tr>
                        </thead> 
                        
                        <tbody>
                            <?php foreach ($tests as $test): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($test['test_id']); ?></td>
                                <td><?php echo htmlspecialchars($test['product_id']); ?></td>
                                <td><?php echo htmlspecialchars($test['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($test['test_type_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($test['test_date'])); ?></td>
                                <td><?php echo htmlspecialchars($test['tester_name']); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-pending';
                                    if ($test['test_status'] == 'Passed') $badge_class = 'badge-success';
                                    elseif ($test['test_status'] == 'Failed') $badge_class = 'badge-danger';
                                    elseif ($test['test_status'] == 'In Progress') $badge_class = 'badge-info';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $test['test_status']; ?></span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="view.php?id=<?php echo $test['test_id']; ?>" class="btn btn-sm btn-view">View</a>
                                        <a href="edit.php?id=<?php echo $test['test_id']; ?>" class="btn btn-sm btn-edit">Edit</a>
                                        <a href="list.php?delete=<?php echo $test['test_id']; ?>" class="btn btn-sm btn-delete confirm-delete" data-msg="Are you sure you want to delete this test?">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p style="text-align: center; padding: 40px; color: #7f8c8d;">No tests found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/confirm.js"></script>
</body>
</html>
