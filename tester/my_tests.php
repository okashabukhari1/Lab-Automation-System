<?php
// tester/my_tests.php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Tester') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 20;
$offset = ($page - 1) * $records_per_page;

// Filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Build query
$where_conditions = ["tester_id = $user_id"];

if ($status_filter) {
    $where_conditions[] = "test_status = '" . $conn->real_escape_string($status_filter) . "'";
}

if ($date_filter) {
    $where_conditions[] = "DATE(test_date) = '" . $conn->real_escape_string($date_filter) . "'";
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count
$count_query = "SELECT COUNT(*) as total FROM tests WHERE $where_clause";
$total_records = $conn->query($count_query)->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get tests
$query = "SELECT t.*, p.product_name, tt.test_type_name 
          FROM tests t
          JOIN products p ON t.product_id = p.product_id
          JOIN test_types tt ON t.test_type_id = tt.test_type_id
          WHERE $where_clause
          ORDER BY t.test_date DESC, t.test_time DESC
          LIMIT $records_per_page OFFSET $offset";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tests - Lab Automation System</title>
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
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        
        .btn-back {
            background: #95a5a6;
            color: white;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .filters-section {
            background: white;
            padding: 20px 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filters-form {
            display: flex;
            gap: 15px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 13px;
            color: #2c3e50;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stats-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .stat-item {
            flex: 1;
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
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
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #2c3e50;
        }
        
        .pagination a:hover {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .pagination .active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Tester Panel</h2>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="my_tests.php" class="active">My Tests</a></li>
                <li><a href="new_test.php">Create New Test</a></li>
                <li><a href="pending_tests.php">Pending Tests</a></li>
                <li><a href="search_products.php">Search Products</a></li>
                <li><a href="search_tests.php">Search Tests</a></li>
                <li><a href="test_history.php">Test History</a></li>
                <li class="logout"><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
        <div class="page-header">
            <h1>My Tests</h1>
            <div class="header-actions">
                <a href="index.php" class="btn btn-back">← Dashboard</a>
                <a href="new_test.php" class="btn btn-primary">+ New Test</a>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <form method="GET" action="" class="filters-form">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Passed" <?php echo $status_filter == 'Passed' ? 'selected' : ''; ?>>Passed</option>
                        <option value="Failed" <?php echo $status_filter == 'Failed' ? 'selected' : ''; ?>>Failed</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Date</label>
                    <input type="date" name="date" value="<?php echo $date_filter; ?>">
                </div>

                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="my_tests.php" class="btn btn-back">Clear</a>
            </form>
        </div>

        <!-- Tests List -->
        <div class="content-section">
            <div class="stats-row">
                <div class="stat-item">
                    <div class="stat-label">Total Tests</div>
                    <div class="stat-value"><?php echo $total_records; ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Showing Page</div>
                    <div class="stat-value"><?php echo $page; ?> / <?php echo max(1, $total_pages); ?></div>
                </div>
            </div>

            <div class="table-responsive">
                <?php if ($result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Test ID</th>
                            <th>Product ID</th>
                            <th>Product Name</th>
                            <th>Test Type</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Criteria Met</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['test_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['product_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['test_type_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['test_date'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($row['test_time'])); ?></td>
                            <td>
                                <?php
                                $badge_class = 'badge-pending';
                                if ($row['test_status'] == 'Passed') $badge_class = 'badge-success';
                                elseif ($row['test_status'] == 'Failed') $badge_class = 'badge-danger';
                                elseif ($row['test_status'] == 'In Progress') $badge_class = 'badge-progress';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo $row['test_status']; ?></span>
                            </td>
                            <td><?php echo $row['test_criteria_met'] ? '✓' : '✗'; ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="view_test.php?id=<?php echo $row['test_id']; ?>" class="btn btn-sm btn-view">View</a>
                                    <a href="update_test.php?id=<?php echo $row['test_id']; ?>" class="btn btn-sm btn-edit">Edit</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=1<?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $date_filter ? '&date='.$date_filter : ''; ?>">First</a>
                        <a href="?page=<?php echo $page-1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $date_filter ? '&date='.$date_filter : ''; ?>">Previous</a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $date_filter ? '&date='.$date_filter : ''; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $date_filter ? '&date='.$date_filter : ''; ?>">Next</a>
                        <a href="?page=<?php echo $total_pages; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $date_filter ? '&date='.$date_filter : ''; ?>">Last</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="empty-state">
                    <h3>No tests found</h3>
                    <p>You haven't conducted any tests yet or no tests match your filters.</p>
                    <a href="new_test.php" class="btn btn-primary" style="margin-top: 20px;">Create First Test</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        </main>
    </div>
    <script src="../admin/assets/js/confirm.js"></script>
</body>
</html>