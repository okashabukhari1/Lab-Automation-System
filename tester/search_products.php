<?php
// tester/search_products.php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Tester') {
    header("Location: ../login.php");
    exit();
}

$search_results = array();
$search_performed = false;

// Handle search
if (isset($_GET['search']) || isset($_GET['product_type']) || isset($_GET['status'])) {
    $search_term = isset($_GET['search']) ? $_GET['search'] : '';
    $product_type = isset($_GET['product_type']) ? $_GET['product_type'] : null;
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    
    $search_results = searchProducts($conn, $search_term, $product_type, $status);
    $search_performed = true;
}

// Get product types for filter
$product_types = $conn->query("SELECT * FROM product_types WHERE is_active = 1 ORDER BY product_type_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Products - Lab Automation System</title>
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
        
        .search-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .search-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .search-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select {
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .search-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .results-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .results-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .results-header h2 {
            font-size: 20px;
            color: #2c3e50;
        }
        
        .results-count {
            color: #7f8c8d;
            font-size: 14px;
            margin-top: 5px;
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
        
        .badge-testing {
            background: #cce5ff;
            color: #004085;
        }
        
        .badge-passed {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-remanufacturing {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-cpri {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .btn-sm {
            padding: 6px 15px;
            font-size: 13px;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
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
                <p class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="my_tests.php">My Tests</a></li>
                <li><a href="new_test.php">Create New Test</a></li>
                <li><a href="pending_tests.php">Pending Tests</a></li>
                <li><a href="search_products.php" class="active">Search Products</a></li>
                <li><a href="search_tests.php">Search Tests</a></li>
                <li><a href="test_history.php">Test History</a></li>
                <li class="logout"><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
        <div class="page-header">
            <h1>Search Products</h1>
            <a href="index.php" class="btn-back">← Dashboard</a>
        </div>

        <!-- Search Form -->
        <div class="search-section">
            <form method="GET" action="" class="search-form">
                <div class="search-row">
                    <div class="form-group">
                        <label>Search Term</label>
                        <input type="text" name="search" placeholder="Product ID, Name, or Batch Number..." 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Product Type</label>
                        <select name="product_type">
                            <option value="">All Types</option>
                            <?php while ($type = $product_types->fetch_assoc()): ?>
                            <option value="<?php echo $type['product_type_id']; ?>" 
                                <?php echo (isset($_GET['product_type']) && $_GET['product_type'] == $type['product_type_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['product_type_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Statuses</option>
                            <option value="In Testing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'In Testing') ? 'selected' : ''; ?>>In Testing</option>
                            <option value="Passed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Passed') ? 'selected' : ''; ?>>Passed</option>
                            <option value="Failed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Failed') ? 'selected' : ''; ?>>Failed</option>
                            <option value="Re-Manufacturing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Re-Manufacturing') ? 'selected' : ''; ?>>Re-Manufacturing</option>
                            <option value="Sent to CPRI" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Sent to CPRI') ? 'selected' : ''; ?>>Sent to CPRI</option>
                        </select>
                    </div>
                </div>

                <div class="search-actions">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="search_products.php" class="btn btn-secondary">Clear</a>
                </div>
            </form>
        </div>

        <!-- Search Results -->
        <?php if ($search_performed): ?>
        <div class="results-section">
            <div class="results-header">
                <h2>Search Results</h2>
                <p class="results-count"><?php echo count($search_results); ?> product(s) found</p>
            </div>

            <?php if (count($search_results) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Product ID</th>
                            <th>Product Name</th>
                            <th>Type</th>
                            <th>Batch Number</th>
                            <th>Manufacturing Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($search_results as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['product_id']); ?></td>
                            <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($product['product_type_name']); ?></td>
                            <td><?php echo htmlspecialchars($product['batch_number']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($product['manufacturing_date'])); ?></td>
                            <td>
                                <?php
                                $badge_class = 'badge-testing';
                                if ($product['current_status'] == 'Passed') $badge_class = 'badge-passed';
                                elseif ($product['current_status'] == 'Failed') $badge_class = 'badge-failed';
                                elseif ($product['current_status'] == 'Re-Manufacturing') $badge_class = 'badge-remanufacturing';
                                elseif ($product['current_status'] == 'Sent to CPRI') $badge_class = 'badge-cpri';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo $product['current_status']; ?></span>
                            </td>
                            <td>
                                <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="btn btn-sm btn-view">View Details</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <h3>No products found</h3>
                <p>Try adjusting your search criteria.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>