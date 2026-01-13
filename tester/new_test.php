<?php
// tester/new_test.php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Tester') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'];
    $test_type_id = $_POST['test_type_id'];
    $test_date = $_POST['test_date'];
    $test_time = $_POST['test_time'];
    $test_status = $_POST['test_status'];
    $observed_results = $_POST['observed_results'];
    $test_remarks = $_POST['test_remarks'];
    $test_criteria_met = isset($_POST['test_criteria_met']) ? 1 : 0;
    
    // Get product details
    $product = getProductById($conn, $product_id);
    
    // Get test type details
    $test_type_query = "SELECT * FROM test_types WHERE test_type_id = ?";
    $stmt = $conn->prepare($test_type_query);
    $stmt->bind_param("i", $test_type_id);
    $stmt->execute();
    $test_type = $stmt->get_result()->fetch_assoc();
    
    // Generate Test ID
    $testing_code = $test_type['test_type_code'];
    $test_id = generateTestID($conn, $product['product_code'], $product['revision_number'], $testing_code);
    
    // Get roll number from test_id
    $roll_number = substr($test_id, -2);
    
    // Insert test record
    $insert_query = "INSERT INTO tests (test_id, product_id, test_type_id, product_code, revision_number, 
                     testing_code, roll_number, test_date, test_time, tester_id, test_status, 
                     observed_results, test_criteria_met, test_remarks) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("ssissssssissis", 
        $test_id, $product_id, $test_type_id, $product['product_code'], 
        $product['revision_number'], $testing_code, $roll_number, 
        $test_date, $test_time, $user_id, $test_status, 
        $observed_results, $test_criteria_met, $test_remarks
    );
    
    if ($stmt->execute()) {
        // Add test parameters if provided
        if (isset($_POST['param_name']) && is_array($_POST['param_name'])) {
            for ($i = 0; $i < count($_POST['param_name']); $i++) {
                if (!empty($_POST['param_name'][$i])) {
                    $param_query = "INSERT INTO test_parameters (test_id, parameter_name, expected_value, 
                                   actual_value, unit, is_within_range, remarks) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)";
                    
                    $param_stmt = $conn->prepare($param_query);
                    $is_within_range = isset($_POST['param_within_range'][$i]) ? 1 : 0;
                    
                    $param_stmt->bind_param("sssssss", 
                        $test_id,
                        $_POST['param_name'][$i],
                        $_POST['param_expected'][$i],
                        $_POST['param_actual'][$i],
                        $_POST['param_unit'][$i],
                        $is_within_range,
                        $_POST['param_remarks'][$i]
                    );
                    $param_stmt->execute();
                }
            }
        }
        
        // Update product status
        updateProductStatus($conn, $product_id);
        
        // Log activity
        logActivity($conn, $user_id, "Created new test: $test_id", "tests", $test_id);
        
        $success_message = "Test created successfully! Test ID: $test_id";
    } else {
        $error_message = "Error creating test: " . $conn->error;
    }
}

// Get all products
$products = getAllProducts($conn);
$test_types = getAllTestTypes($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Test - Lab Automation System</title>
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
            max-width: 1200px;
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
            transition: background 0.3s;
        }
        
        .btn-back:hover {
            background: #7f8c8d;
        }
        
        .alert {
            padding: 15px 20px;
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
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .form-section:last-child {
            border-bottom: none;
        }
        
        .form-section h2 {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
        }
        
        .parameters-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        .parameter-row {
            display: grid;
            grid-template-columns: 2fr 1.5fr 1.5fr 1fr 1fr 2fr 50px;
            gap: 10px;
            margin-bottom: 15px;
            align-items: end;
        }
        
        .parameter-row input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
        }
        
        .btn-remove {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-add {
            background: #27ae60;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-add:hover {
            background: #229954;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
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
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .required {
            color: #e74c3c;
        }
        
        .product-info {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            display: none;
        }
        
        .product-info.show {
            display: block;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: 600;
            color: #2c3e50;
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
                <li><a href="my_tests.php">My Tests</a></li>
                <li><a href="new_test.php" class="active">Create New Test</a></li>
                <li><a href="pending_tests.php">Pending Tests</a></li>
                <li><a href="search_products.php">Search Products</a></li>
                <li><a href="search_tests.php">Search Tests</a></li>
                <li><a href="test_history.php">Test History</a></li>
                <li class="logout"><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
        <div class="page-header">
            <h1>Create New Test</h1>
            <a href="index.php" class="btn-back">← Back to Dashboard</a>
        </div>

        <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="" id="testForm">
                <!-- Basic Information -->
                <div class="form-section">
                    <h2>Basic Information</h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Product <span class="required">*</span></label>
                            <select name="product_id" id="product_id" required onchange="showProductInfo()">
                                <option value="">Select Product</option>
                                <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['product_id']; ?>" 
                                    data-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                    data-type="<?php echo htmlspecialchars($product['product_type_name']); ?>"
                                    data-batch="<?php echo htmlspecialchars($product['batch_number']); ?>"
                                    data-status="<?php echo $product['current_status']; ?>">
                                    <?php echo $product['product_id'] . ' - ' . htmlspecialchars($product['product_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="productInfo" class="product-info"></div>
                        </div>

                        <div class="form-group">
                            <label>Test Type <span class="required">*</span></label>
                            <select name="test_type_id" required>
                                <option value="">Select Test Type</option>
                                <?php foreach ($test_types as $type): ?>
                                <option value="<?php echo $type['test_type_id']; ?>">
                                    <?php echo htmlspecialchars($type['test_type_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Test Date <span class="required">*</span></label>
                            <input type="date" name="test_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Test Time <span class="required">*</span></label>
                            <input type="time" name="test_time" value="<?php echo date('H:i'); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Test Status <span class="required">*</span></label>
                            <select name="test_status" required>
                                <option value="Pending">Pending</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Passed">Passed</option>
                                <option value="Failed">Failed</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" name="test_criteria_met" id="test_criteria_met">
                                <label for="test_criteria_met">Test Criteria Met</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Test Results -->
                <div class="form-section">
                    <h2>Test Results</h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Observed Results</label>
                            <textarea name="observed_results" placeholder="Enter observed results..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>Test Remarks</label>
                            <textarea name="test_remarks" placeholder="Enter remarks..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Test Parameters -->
                <div class="form-section">
                    <h2>Test Parameters (Optional)</h2>
                    <div class="parameters-section">
                        <div id="parametersContainer">
                            <div class="parameter-row">
                                <input type="text" name="param_name[]" placeholder="Parameter Name">
                                <input type="text" name="param_expected[]" placeholder="Expected Value">
                                <input type="text" name="param_actual[]" placeholder="Actual Value">
                                <input type="text" name="param_unit[]" placeholder="Unit">
                                <input type="checkbox" name="param_within_range[]" title="Within Range">
                                <input type="text" name="param_remarks[]" placeholder="Remarks">
                                <button type="button" class="btn-remove" onclick="removeParameter(this)">×</button>
                            </div>
                        </div>
                        <button type="button" class="btn-add" onclick="addParameter()">+ Add Parameter</button>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='index.php'">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Test</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showProductInfo() {
            const select = document.getElementById('product_id');
            const option = select.options[select.selectedIndex];
            const infoDiv = document.getElementById('productInfo');
            
            if (option.value) {
                const html = `
                    <div class="info-row">
                        <span class="info-label">Product Name:</span>
                        <span>${option.dataset.name}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Product Type:</span>
                        <span>${option.dataset.type}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Batch Number:</span>
                        <span>${option.dataset.batch}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Current Status:</span>
                        <span>${option.dataset.status}</span>
                    </div>
                `;
                infoDiv.innerHTML = html;
                infoDiv.classList.add('show');
            } else {
                infoDiv.classList.remove('show');
            }
        }

        function addParameter() {
            const container = document.getElementById('parametersContainer');
            const newRow = document.createElement('div');
            newRow.className = 'parameter-row';
            newRow.innerHTML = `
                <input type="text" name="param_name[]" placeholder="Parameter Name">
                <input type="text" name="param_expected[]" placeholder="Expected Value">
                <input type="text" name="param_actual[]" placeholder="Actual Value">
                <input type="text" name="param_unit[]" placeholder="Unit">
                <input type="checkbox" name="param_within_range[]" title="Within Range">
                <input type="text" name="param_remarks[]" placeholder="Remarks">
                <button type="button" class="btn-remove" onclick="removeParameter(this)">×</button>
            `;
            container.appendChild(newRow);
        }

        function removeParameter(button) {
            const container = document.getElementById('parametersContainer');
            if (container.children.length > 1) {
                button.parentElement.remove();
            } else {
                alert('At least one parameter row is required');
            }
        }
    </script>
</body>
</html>