<?php
session_start();
include "db.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$message = "";
$import_summary = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    $errors = [];
    $imported = 0;
    $skipped = 0;
    $skipped_rows = [];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $filename = $file['tmp_name'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $filename);
        finfo_close($finfo);
        if (!in_array($mime, ['text/csv', 'text/plain', 'application/csv'])) {
            $message = "Invalid file type. Please upload a CSV file.";
        } else {
            $file_handle = fopen($filename, 'r');
            if ($file_handle) {
                $row_number = 0;
                while (($row = fgetcsv($file_handle, 1000, ',')) !== FALSE) {
                    $row_number++;
                    if ($row_number === 1) {
                        continue;
                    }
                    $category_name = isset($row[0]) ? trim($row[0]) : '';
                    $type = isset($row[1]) ? trim($row[1]) : '';
                    $amount = isset($row[2]) ? floatval($row[2]) : 0;
                    $date = isset($row[3]) ? trim($row[3]) : '';
                    $note = isset($row[4]) ? trim($row[4]) : '';
                    if (empty($category_name) || empty($type) || $amount <= 0 || empty($date)) {
                        $skipped++;
                        $skipped_rows[] = "Row $row_number: Missing or invalid data (category, type, amount, date required)";
                        continue;
                    }
                    if (!in_array($type, ['income', 'expense'])) {
                        $skipped++;
                        $skipped_rows[] = "Row $row_number: Invalid type '$type' (must be 'income' or 'expense')";
                        continue;
                    }
                    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
                    if (!$date_obj || $date_obj->format('Y-m-d') !== $date) {
                        $skipped++;
                        $skipped_rows[] = "Row $row_number: Invalid date format '$date' (use YYYY-MM-DD)";
                        continue;
                    }
                    $check_stmt = $conn->prepare("SELECT id FROM categories WHERE user_id = ? AND category_name = ? AND type = ?");
                    $check_stmt->bind_param("iss", $user_id, $category_name, $type);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    $category_id = null;
                    if ($check_result->num_rows > 0) {
                        $cat_row = $check_result->fetch_assoc();
                        $category_id = $cat_row['id'];
                    } else {
                        $insert_stmt = $conn->prepare("INSERT INTO categories (user_id, category_name, type) VALUES (?, ?, ?)");
                        $insert_stmt->bind_param("iss", $user_id, $category_name, $type);
                        if ($insert_stmt->execute()) {
                            $category_id = $insert_stmt->insert_id;
                        }
                        $insert_stmt->close();
                    }
                    $check_stmt->close();
                    if ($category_id) {
                        $trans_stmt = $conn->prepare("INSERT INTO transactions (user_id, type, category_id, amount, note, date) VALUES (?, ?, ?, ?, ?, ?)");
                        $trans_stmt->bind_param("isidss", $user_id, $type, $category_id, $amount, $note, $date);
                        if ($trans_stmt->execute()) {
                            $imported++;
                        } else {
                            $skipped++;
                            $skipped_rows[] = "Row $row_number: Database error while inserting transaction";
                        }
                        $trans_stmt->close();
                    } else {
                        $skipped++;
                        $skipped_rows[] = "Row $row_number: Failed to create/get category";
                    }
                }
                fclose($file_handle);
                $import_summary = [
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'errors' => $skipped_rows
                ];
                $message = "CSV import completed!";
            } else {
                $message = "Error reading CSV file.";
            }
        }
    } else {
        $message = "File upload error: " . $file['error'];
    }
}
$all_cats = [];
$stmt = $conn->prepare("SELECT id, category_name, type FROM categories WHERE user_id = ? ORDER BY category_name ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $all_cats[] = $r; }
$stmt->close();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_submit'])) {
    $type = isset($_POST['type']) ? $_POST['type'] : "";
    $cat = isset($_POST['category']) ? intval($_POST['category']) : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $note = isset($_POST['note']) ? trim($_POST['note']) : "";
    $date = isset($_POST['date']) ? trim($_POST['date']) : "";
    if ($type === "" || $cat === 0 || $amount <= 0 || $date === "") {
        $message = "Please fill all fields properly.";
    } else {
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, category_id, amount, note, date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isidss", $user_id, $type, $cat, $amount, $note, $date);
        if ($stmt->execute()) {
            $message = "Transaction added successfully!";
        } else {
            $message = "Error adding transaction.";
        }
        $stmt->close();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_category_name'], $_POST['new_category_type'])) {
    $new_cat_name = trim($_POST['new_category_name']);
    $new_cat_type = $_POST['new_category_type'];
    if ($new_cat_name !== "" && ($new_cat_type === "income" || $new_cat_type === "expense")) {
        try {
            $check_stmt = $conn->prepare("SELECT id FROM categories WHERE user_id = ? AND category_name = ? AND type = ?");
            $check_stmt->bind_param("iss", $user_id, $new_cat_name, $new_cat_type);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                echo json_encode(["success" => false, "msg" => "This category already exists."]);
            } else {
                $stmt = $conn->prepare("INSERT INTO categories (user_id, category_name, type) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $user_id, $new_cat_name, $new_cat_type);
                if ($stmt->execute()) {
                    $new_cat_id = $stmt->insert_id;
                    echo json_encode(["success" => true, "id" => $new_cat_id, "name" => $new_cat_name, "type" => $new_cat_type]);
                } else {
                    echo json_encode(["success" => false, "msg" => "Error creating category."]);
                }
                $stmt->close();
            }
            $check_stmt->close();
        } catch (mysqli_sql_exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo json_encode(["success" => false, "msg" => "This category already exists."]);
            } else {
                echo json_encode(["success" => false, "msg" => "Error creating category."]);
            }
        }
    } else {
        echo json_encode(["success" => false, "msg" => "Invalid category name or type."]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Add Transaction</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2b5876; --secondary: #60a5f6; --success: #10b981; --danger: #ef4444;
            --warning: #f59e0b; --dark: #0f172a; --light: #f4f9fb; --border: #e5e7eb;
        }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: var(--light); color: var(--dark); }
        .sidebar { position: fixed; left: 0; top: 0; width: 260px; height: 100vh; background: linear-gradient(135deg, var(--primary) 0%, #1e4d5b 100%); color: white; padding: 30px 20px; overflow-y: auto; z-index: 1000; }
        .sidebar-brand { font-size: 24px; font-weight: bold; margin-bottom: 40px; }
        .sidebar-brand span { display: inline-block; margin-right: 10px; }
        .sidebar-nav { list-style: none; margin-bottom: 40px; }
        .sidebar-nav li { margin-bottom: 15px; }
        .sidebar-nav a { color: rgba(255,255,255,0.8); text-decoration: none; display: block; padding: 10px 15px; border-radius: 8px; transition: 0.3s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar-user { border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px; margin-top: 40px; }
        .sidebar-user p { font-size: 12px; opacity: 0.7; margin-bottom: 8px; }
        .sidebar-user-name { font-weight: bold; margin-bottom: 12px; }
        .logout-btn { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; border: none; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-size: 13px; transition: 0.3s; width: 100%; text-align: center; text-decoration: none; display: block; font-weight: 600; }
        .logout-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(239,68,68,0.4); }
        .container { margin-left: 260px; padding: 40px; }
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 32px; margin-bottom: 8px; color: var(--dark); }
        .page-header p { font-size: 16px; color: #64748b; }
        .card { background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 20px; }
        .card-header { padding: 20px; border-bottom: 1px solid var(--border); }
        .card-header h2 { font-size: 18px; margin: 0; }
        .card > form, .card > div { padding: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--secondary); box-shadow: 0 0 0 3px rgba(96, 165, 246, 0.1); }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 500; cursor: pointer; transition: 0.3s; font-size: 14px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #1e4d5b; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(43, 88, 118, 0.3); }
        .btn-secondary { background: var(--secondary); color: white; }
        .btn-secondary:hover { background: #3b82f6; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-outline { background: transparent; border: 2px solid var(--border); color: var(--dark); }
        .btn-outline:hover { background: var(--light); }
        .msg-success { background: #d1fae5; color: #065f46; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--success); }
        .msg-error { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--danger); }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%; box-shadow: 0 20px 25px rgba(0,0,0,0.15); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h2 { margin: 0; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #999; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .sidebar { width: 100%; height: auto; position: relative; padding-bottom: 20px; } .container { margin-left: 0; padding: 20px; } .page-header h1 { font-size: 24px; } .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand">
        <span>💰</span> Finance
    </div>
    <ul class="sidebar-nav">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="add_transaction.php" class="active">Add Transaction</a></li>
        <li><a href="view_transactions.php">View History</a></li>
        <li><a href="categories.php">Categories</a></li>
        <li><a href="set_budget.php">Set Budget</a></li>
        <li><a href="budget_overview.php">Budget Overview</a></li>
        <li><a href="spending_chart.php">📊 Spending Chart</a></li>
        <li><a href="settings.php">⚙️ Settings</a></li>
    </ul>
    <div class="sidebar-user">
        <p>Logged in as</p>
        <div class="sidebar-user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>
<div class="container">
    <div class="page-header">
        <h1>Add Transaction</h1>
        <p>Record a new income or expense</p>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>📥 Bulk Import from CSV</h2>
        </div>
        <div style="padding: 20px;">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="csv_file">Select CSV File</label>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                    <small style="color: #6b7280; display: block; margin-top: 8px;">
                        CSV format: category_name, type (income/expense), amount, date (YYYY-MM-DD), note
                    </small>
                </div>
                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">📤 Import Transactions</button>
                </div>
            </form>
            <?php if ($import_summary): ?>
                <div style="margin-top: 20px; padding: 16px; border-radius: 8px; background: #f0fdf4; border-left: 4px solid var(--success);">
                    <h3 style="margin: 0 0 12px 0; color: var(--dark);">✓ Import Summary</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 12px;">
                        <div>
                            <div style="font-size: 12px; color: #6b7280; text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Imported</div>
                            <div style="font-size: 24px; font-weight: 800; color: var(--success);"><?php echo $import_summary['imported']; ?></div>
                        </div>
                        <div>
                            <div style="font-size: 12px; color: #6b7280; text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Skipped</div>
                            <div style="font-size: 24px; font-weight: 800; color: <?php echo $import_summary['skipped'] > 0 ? 'var(--warning)' : 'var(--success)'; ?>"><?php echo $import_summary['skipped']; ?></div>
                        </div>
                    </div>
                    <?php if (!empty($import_summary['errors'])): ?>
                        <div style="margin-top: 12px;">
                            <details style="cursor: pointer;">
                                <summary style="font-weight: 600; color: var(--dark); margin-bottom: 8px;">View Skipped Rows (<?php echo count($import_summary['errors']); ?>)</summary>
                                <div style="background: white; padding: 12px; border-radius: 6px; border: 1px solid var(--border); font-size: 13px;">
                                    <?php foreach ($import_summary['errors'] as $error): ?>
                                        <div style="padding: 6px 0; border-bottom: 1px solid var(--border); color: #7f1d1d;">
                                            • <?php echo htmlspecialchars($error); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>New Transaction</h2>
        </div>
        <?php if ($message !== ""): ?>
            <div style="margin-bottom:16px; padding:12px 16px; border-radius:8px; background:<?php echo (strpos($message,'success')!==false)?'#d1fae5':'#fee2e2'; ?>; color:<?php echo (strpos($message,'success')!==false)?'#065f46':'#7f1d1d'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="type">Type</label>
                <select id="type" name="type" required>
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                </select>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <div style="display: flex; gap: 8px; align-items: flex-end;">
                    <div style="flex: 1;">
                        <select id="category" name="category" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; transition: 0.3s;">
                            <option value="0">-- Select Category --</option>
                        </select>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="openAddCategoryModal()" style="white-space: nowrap; padding: 10px 14px;">+ New Category</button>
                </div>
            </div>
            <div class="form-group">
                <label for="amount">Amount</label>
                <input type="number" id="amount" name="amount" step="0.01" placeholder="0.00" required>
            </div>
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required>
            </div>
            <div class="form-group">
                <label for="note">Note (optional)</label>
                <textarea id="note" name="note" placeholder="Add a note about this transaction..." rows="4"></textarea>
            </div>
            <div class="actions">
                <button type="submit" name="transaction_submit" class="btn btn-success">✓ Add Transaction</button>
                <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
            </div>
        </form>
    </div>
</div>
<div class="modal" id="addCategoryModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Create New Category</h2>
            <button type="button" class="modal-close" onclick="closeAddCategoryModal()">×</button>
        </div>
        <div class="form-group">
            <label for="new_category_name">Category Name</label>
            <input type="text" id="new_category_name" placeholder="e.g., Freelance Income, Entertainment">
        </div>
        <div class="form-group">
            <label for="new_category_type">Type</label>
            <select id="new_category_type">
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>
        </div>
        <div id="addCatMsg" style="margin-bottom:16px; padding:12px 16px; border-radius:8px; background:#fee2e2; color:#991b1b; font-size:14px; display:none; border-left:4px solid var(--danger);"></div>
        <div style="display: flex; gap: 12px; margin-top: 20px;">
            <button type="button" onclick="submitNewCategory()" class="btn btn-primary" style="flex:1;">✓ Add Category</button>
            <button type="button" onclick="closeAddCategoryModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
        </div>
    </div>
</div>
<script>
let categories = <?php echo json_encode($all_cats); ?>;
const typeSelect = document.getElementById('type');
const categorySelect = document.getElementById('category');
function populateCategories() {
    const type = typeSelect.value;
    categorySelect.innerHTML = '<option value="0">-- Select Category --</option>';
    categories.filter(c => c.type === type).forEach(c => {
        let opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.category_name;
        categorySelect.appendChild(opt);
    });
}
typeSelect.addEventListener('change', populateCategories);
window.addEventListener('load', populateCategories);
const addCatModal = document.getElementById('addCategoryModal');
function openAddCategoryModal() { 
    addCatModal.classList.add('active'); 
    document.getElementById('new_category_name').focus();
}
function closeAddCategoryModal() { 
    addCatModal.classList.remove('active'); 
    document.getElementById('addCatMsg').style.display = 'none';
    document.getElementById('addCatMsg').textContent = '';
    document.getElementById('new_category_name').value = '';
}
function submitNewCategory() {
    const name = document.getElementById('new_category_name').value.trim();
    const type = document.getElementById('new_category_type').value;
    const msg = document.getElementById('addCatMsg');
    if(name === "") { 
        msg.textContent = "Please enter a category name."; 
        msg.style.display = 'block';
        return; 
    }
    fetch("", {
        method: "POST",
        headers: {"Content-Type":"application/x-www-form-urlencoded"},
        body: `new_category_name=${encodeURIComponent(name)}&new_category_type=${type}`
    }).then(res => res.json())
    .then(data => {
        if(data.success){
            categories.push({id: data.id, category_name: data.name, type: data.type});
            populateCategories();
            categorySelect.value = data.id;
            closeAddCategoryModal();
        } else {
            msg.textContent = data.msg;
            msg.style.display = 'block';
        }
    }).catch(err => {
        msg.textContent = "Error creating category.";
        msg.style.display = 'block';
    });
}
addCatModal.addEventListener('click', (e) => {
    if (e.target === addCatModal) closeAddCategoryModal();
});
document.getElementById('date').valueAsDate = new Date();
</script>
</body>
</html>
