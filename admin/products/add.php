<?php
// admin/products/add.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: ../../login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_type_id = $_POST['product_type_id'];
    $product_name = $_POST['product_name'];
    $product_code = $_POST['product_code'];
    $revision_number = $_POST['revision_number'];
    $manufacturing_number = $_POST['manufacturing_number'];
    $batch_number = $_POST['batch_number'] ?? null;
    $manufacturing_date = $_POST['manufacturing_date'];
    $quantity = $_POST['quantity'] ?? 1;
    $specifications = $_POST['specifications'] ?? null;
    $remarks = $_POST['remarks'] ?? null;
    
    // Generate Product ID: product_code(6) + revision(2) + manufacturing_number(2) = 10 digits
    $product_id = str_pad($product_code, 6, '0', STR_PAD_LEFT) . 
                  str_pad($revision_number, 2, '0', STR_PAD_LEFT) . 
                  str_pad($manufacturing_number, 2, '0', STR_PAD_LEFT);
    
    // Check if product ID already exists
    $check_query = "SELECT product_id FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("s", $product_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        $error = "Product ID already exists. Please check your product code, revision, and manufacturing number.";
    } else {
        $insert_query = "INSERT INTO products (product_id, product_type_id, product_name, product_code, revision_number, 
                        manufacturing_number, batch_number, manufacturing_date, quantity, specifications, 
                        current_status, remarks, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'In Testing', ?, ?)";
        
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("sissssssissi", $product_id, $product_type_id, $product_name, $product_code, 
                          $revision_number, $manufacturing_number, $batch_number, $manufacturing_date, 
                          $quantity, $specifications, $remarks, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], "Added new product", "products", $product_id);
            $success = "Product added successfully! Product ID: $product_id";
            // Clear form
            $_POST = array();
        } else {
            $error = "Error adding product: " . $conn->error;
        }
    }
}

// Get product types
$product_types = $conn->query("SELECT * FROM product_types WHERE is_active = 1 ORDER BY product_type_name")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Admin Panel</title>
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
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #ecf0f1;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            padding: 12px 24px;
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
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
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
                <li><a href="list.php">Products</a></li>
                <li><a href="add.php" class="active">Add Product</a></li>
                <li><a href="../tests/list.php">Tests</a></li>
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
                <h1>Add New Product</h1>
                <a href="list.php" class="btn btn-secondary">Back to List</a>
            </div>

            <div class="content-section">
                <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Product Type *</label>
                        <select name="product_type_id" required>
                            <option value="">Select Product Type</option>
                            <?php foreach ($product_types as $type): ?>
                            <option value="<?php echo $type['product_type_id']; ?>" <?php echo (isset($_POST['product_type_id']) && $_POST['product_type_id'] == $type['product_type_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['product_type_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="product_name" value="<?php echo htmlspecialchars($_POST['product_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Code (6 digits) *</label>
                            <input type="text" name="product_code" value="<?php echo htmlspecialchars($_POST['product_code'] ?? ''); ?>" 
                                   maxlength="6" pattern="[0-9]{1,6}" required>
                            <div class="help-text">Numeric code, will be padded to 6 digits</div>
                        </div>

                        <div class="form-group">
                            <label>Revision Number (2 digits) *</label>
                            <input type="text" name="revision_number" value="<?php echo htmlspecialchars($_POST['revision_number'] ?? '01'); ?>" 
                                   maxlength="2" pattern="[0-9]{1,2}" required>
                            <div class="help-text">Will be padded to 2 digits</div>
                        </div>

                        <div class="form-group">
                            <label>Manufacturing Number (2 digits) *</label>
                            <input type="text" name="manufacturing_number" value="<?php echo htmlspecialchars($_POST['manufacturing_number'] ?? ''); ?>" 
                                   maxlength="2" pattern="[0-9]{1,2}" required>
                            <div class="help-text">Will be padded to 2 digits</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Generated Product ID</label>
                        <input type="text" value="<?php 
                            if (isset($_POST['product_code']) && isset($_POST['revision_number']) && isset($_POST['manufacturing_number'])) {
                                echo str_pad($_POST['product_code'], 6, '0', STR_PAD_LEFT) . 
                                     str_pad($_POST['revision_number'], 2, '0', STR_PAD_LEFT) . 
                                     str_pad($_POST['manufacturing_number'], 2, '0', STR_PAD_LEFT);
                            } else {
                                echo 'Enter values above to generate';
                            }
                        ?>" readonly style="background: #ecf0f1;">
                        <div class="help-text">Auto-generated: Product Code(6) + Revision(2) + Manufacturing Number(2) = 10 digits</div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Batch Number</label>
                            <input type="text" name="batch_number" value="<?php echo htmlspecialchars($_POST['batch_number'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Manufacturing Date *</label>
                            <input type="date" name="manufacturing_date" value="<?php echo htmlspecialchars($_POST['manufacturing_date'] ?? date('Y-m-d')); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Quantity *</label>
                            <input type="number" name="quantity" value="<?php echo htmlspecialchars($_POST['quantity'] ?? '1'); ?>" min="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Specifications</label>
                        <textarea name="specifications" rows="4"><?php echo htmlspecialchars($_POST['specifications'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Remarks</label>
                        <textarea name="remarks" rows="3"><?php echo htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Product</button>
                        <a href="list.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
