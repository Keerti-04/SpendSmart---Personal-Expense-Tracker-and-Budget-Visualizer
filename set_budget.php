<?php
session_start();
include "db.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$msg = "";
$cats = [];
$stmt = $conn->prepare("SELECT id, category_name FROM categories WHERE user_id = ? AND type = 'expense' ORDER BY category_name ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $cats[] = $r;
$stmt->close();
$editing = false;
$edit_id = intval($_GET['id'] ?? 0);
$edit_row = null;
if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM budgets WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $edit_row = $res->fetch_assoc();
    $stmt->close();
    if ($edit_row) $editing = true;
    else $edit_id = 0;
}
function hasOverlap($conn, $user_id, $category_id, $s_date, $e_date, $exclude_id = 0) {
    $sql = "SELECT COUNT(*) AS cnt FROM budgets
            WHERE user_id = ? AND category_id = ?
              AND NOT (end_date < ? OR start_date > ?)";
    if ($exclude_id) {
        $sql .= " AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissi", $user_id, $category_id, $s_date, $e_date, $exclude_id);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiss", $user_id, $category_id, $s_date, $e_date);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $cnt = $res->fetch_assoc()['cnt'] ?? 0;
    $stmt->close();
    return $cnt > 0;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $budget_id = intval($_POST['budget_id'] ?? 0);
    $category = intval($_POST['category'] ?? 0); // 0 = all categories
    $amount = floatval($_POST['amount'] ?? 0);
    $period = $_POST['period'] ?? 'month';
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    $start_date = null;
    $end_date = null;
    $month_val = 0;
    if ($period === 'month') {
        $month_val = intval(date('m'));
        $year_val = intval(date('Y'));
        $start_date = sprintf("%04d-%02d-01", $year_val, $month_val);
        $end_date = date("Y-m-t", strtotime($start_date));
    } elseif ($period === 'week') {
        $today = new DateTime();
        $week_start = clone $today;
        $week_start->modify('Monday this week');
        $week_end = clone $today;
        $week_end->modify('Sunday this week');
        $start_date = $week_start->format('Y-m-d');
        $end_date = $week_end->format('Y-m-d');
        $month_val = intval($week_start->format('m'));
    } elseif ($period === 'year') {
        $year_val = intval(date('Y'));
        $start_date = sprintf("%04d-01-01", $year_val);
        $end_date = sprintf("%04d-12-31", $year_val);
        $month_val = 0;
    } elseif ($period === 'custom') {
        $s = trim($_POST['custom_start'] ?? '');
        $e = trim($_POST['custom_end'] ?? '');
        if (!$s || !$e) $msg = "Please provide both start and end dates.";
        else if (strtotime($e) < strtotime($s)) $msg = "End date must be after start date.";
        else {
            $start_date = $s;
            $end_date = $e;
            $month_val = intval(date("m", strtotime($start_date)));
        }
    } else {
        $msg = "Invalid period.";
    }
    if ($amount <= 0) $msg = $msg ?: "Budget amount must be greater than zero.";
    if (!$start_date || !$end_date) {  }
    if ($msg === "") {
        $overlap = hasOverlap($conn, $user_id, $category, $start_date, $end_date, $budget_id);
        if ($overlap) {
            $msg = "You already have a budget for this category that overlaps the chosen dates.";
        } else {
            if ($budget_id > 0) {
                $stmt = $conn->prepare("UPDATE budgets SET category_id=?, period=?, month=?, start_date=?, end_date=?, budget_amount=?, is_default=? WHERE id=? AND user_id=?");
                $stmt->bind_param("isissdiii", $category, $period, $month_val, $start_date, $end_date, $amount, $is_default, $budget_id, $user_id);
                if ($stmt->execute()) $msg = "Budget updated successfully.";
                else $msg = "Error updating budget.";
                $stmt->close();
            } else {
                $sql = "INSERT INTO budgets (user_id, category_id, period, month, start_date, end_date, budget_amount, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iisissdi", $user_id, $category, $period, $month_val, $start_date, $end_date, $amount, $is_default);
                if ($stmt->execute()) $msg = "Budget created successfully.";
                else $msg = "Error creating budget. (" . $conn->error . ")";
                $stmt->close();
            }
        }
    }
}
$existing_budgets = [];
$stmt = $conn->prepare("SELECT b.*, c.category_name FROM budgets b LEFT JOIN categories c ON b.category_id = c.id WHERE b.user_id = ? ORDER BY b.start_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $existing_budgets[] = $r;
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Set Budget</title>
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
        table { width: 100%; border-collapse: collapse; }
        table thead { background: var(--light); }
        table th { padding: 12px; text-align: left; font-weight: 600; border-bottom: 1px solid var(--border); }
        table td { padding: 12px; border-bottom: 1px solid var(--border); }
        table tbody tr:hover { background: #fafafa; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .hidden-row { display: none; }
        .action-buttons { display: flex; gap: 10px; }
        .action-buttons a, .action-buttons button { padding: 6px 12px; font-size: 12px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; background: var(--primary); color: white; }
        .action-buttons a:hover, .action-buttons button:hover { background: #1e4d5b; }
        @media (max-width: 768px) { .sidebar { width: 100%; height: auto; position: relative; } .container { margin-left: 0; padding: 20px; } .page-header h1 { font-size: 24px; } .form-row { grid-template-columns: 1fr; } table { font-size: 13px; } table th, table td { padding: 8px; } }
    </style>
    <script>
        function onPeriodChange(){
            const p = document.getElementById('period').value;
            document.getElementById('customRow').style.display = p==='custom' ? 'block' : 'none';
            document.getElementById('monthInfo').style.display = p==='month' ? 'block' : 'none';
            document.getElementById('weekInfo').style.display = p==='week' ? 'block' : 'none';
            document.getElementById('yearInfo').style.display = p==='year' ? 'block' : 'none';
        }
        function validateDates(){
            const startInput = document.getElementById('custom_start');
            const endInput = document.getElementById('custom_end');
            const period = document.getElementById('period').value;
            if(period === 'custom'){
                const startDate = new Date(startInput.value);
                const endDate = new Date(endInput.value);
                if(!startInput.value || !endInput.value){
                    alert('Please select both start and end dates');
                    return false;
                }
                if(startDate > endDate){
                    alert('Start date cannot be after end date');
                    startInput.focus();
                    return false;
                }
            }
            return true;
        }
        window.addEventListener('load', onPeriodChange);
        document.getElementById('custom_start') ? document.getElementById('custom_start').addEventListener('change', function(){
            const endInput = document.getElementById('custom_end');
            if(this.value && endInput.value){
                const startDate = new Date(this.value);
                const endDate = new Date(endInput.value);
                if(startDate > endDate){
                    this.value = '';
                }
            }
        }) : null;
        document.getElementById('custom_end') ? document.getElementById('custom_end').addEventListener('change', function(){
            const startInput = document.getElementById('custom_start');
            if(this.value && startInput.value){
                const startDate = new Date(startInput.value);
                const endDate = new Date(this.value);
                if(startDate > endDate){
                    this.value = '';
                }
            }
        }) : null;
    </script>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand">
        <span>💰</span> Finance
    </div>
    <ul class="sidebar-nav">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="add_transaction.php">Add Transaction</a></li>
        <li><a href="view_transactions.php">View History</a></li>
        <li><a href="categories.php">Categories</a></li>
        <li><a href="set_budget.php" class="active">Set Budget</a></li>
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
        <h1><?php echo $editing ? "Edit Budget" : "Create Budget"; ?></h1>
        <p>Set spending limits for your categories</p>
    </div>
    <div class="card">
        <div class="card-header">
            <h2><?php echo $editing ? "Modify Budget" : "New Budget"; ?></h2>
        </div>
        <?php if($msg!==""): ?>
            <div style="margin-bottom:16px; padding:12px 16px; border-radius:8px; background:<?php echo (strpos($msg,'success')!==false)?'#d1fae5':'#fee2e2'; ?>; color:<?php echo (strpos($msg,'success')!==false)?'#065f46':'#7f1d1d'; ?>">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>
        <form method="POST" onsubmit="return validateDates()">
            <input type="hidden" name="budget_id" value="<?php echo $editing ? intval($edit_row['id']) : 0; ?>">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="0">All Categories</option>
                    <?php foreach($cats as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($editing && $edit_row['category_id']==$c['id']) ? 'selected':''; ?>>
                            <?php echo htmlspecialchars($c['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Budget Amount (₹)</label>
                <input type="number" id="amount" name="amount" step="0.01" required value="<?php echo $editing ? htmlspecialchars($edit_row['budget_amount']) : ''; ?>" placeholder="0.00">
            </div>
            <div class="form-group">
                <label for="period">Period</label>
                <select id="period" name="period" onchange="onPeriodChange()" required>
                    <option value="month" <?php echo ($editing && $edit_row['period']=='month')?'selected':''; ?>>Month</option>
                    <option value="week" <?php echo ($editing && $edit_row['period']=='week')?'selected':''; ?>>Week</option>
                    <option value="year" <?php echo ($editing && $edit_row['period']=='year')?'selected':''; ?>>Year</option>
                    <option value="custom" <?php echo ($editing && $edit_row['period']=='custom')?'selected':''; ?>>Custom Range</option>
                </select>
            </div>
            <div id="monthInfo" style="display:none; padding:12px 16px; background:#e0f2fe; border-left:4px solid #0284c7; border-radius:6px; margin-top:12px; margin-bottom:12px;">
                <div style="font-size:14px; color:#0c4a6e;">
                    <strong>📅 Current Month Budget</strong><br>
                    <span style="font-size:12px;">Budget will be set for: <strong><?php echo date('F Y'); ?></strong></span><br>
                    <span style="font-size:12px;">From: <?php echo date('Y-m-01'); ?> to <?php echo date('Y-m-t'); ?></span>
                </div>
            </div>
            <div id="weekInfo" style="display:none; padding:12px 16px; background:#e0f2fe; border-left:4px solid #0284c7; border-radius:6px; margin-top:12px; margin-bottom:12px;">
                <div style="font-size:14px; color:#0c4a6e;">
                    <strong>📅 Current Week Budget</strong><br>
                    <?php 
                    $today = new DateTime();
                    $week_start = clone $today;
                    $week_start->modify('Monday this week');
                    $week_end = clone $today;
                    $week_end->modify('Sunday this week');
                    ?>
                    <span style="font-size:12px;">Budget will be set for: <strong><?php echo $week_start->format('M d') . ' - ' . $week_end->format('M d, Y'); ?></strong></span><br>
                    <span style="font-size:12px;">From: <?php echo $week_start->format('Y-m-d'); ?> to <?php echo $week_end->format('Y-m-d'); ?></span>
                </div>
            </div>
            <div id="yearInfo" style="display:none; padding:12px 16px; background:#e0f2fe; border-left:4px solid #0284c7; border-radius:6px; margin-top:12px; margin-bottom:12px;">
                <div style="font-size:14px; color:#0c4a6e;">
                    <strong>📅 Current Year Budget</strong><br>
                    <span style="font-size:12px;">Budget will be set for: <strong><?php echo date('Y'); ?></strong></span><br>
                    <span style="font-size:12px;">From: <?php echo date('Y'); ?>-01-01 to <?php echo date('Y'); ?>-12-31</span>
                </div>
            </div>
            <div id="customRow" style="display:none">
                <div style="display:flex; gap:12px; flex-direction:column;">
                    <div class="form-group">
                        <label for="custom_start">Start Date</label>
                        <input type="date" id="custom_start" name="custom_start" value="<?php echo $editing ? ($edit_row['start_date'] ?? '') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="custom_end">End Date</label>
                        <input type="date" id="custom_end" name="custom_end" value="<?php echo $editing ? ($edit_row['end_date'] ?? '') : ''; ?>">
                    </div>
                </div>
            </div>
            <div class="form-group" style="margin-top:16px;">
                <label style="display:flex; align-items:center; margin-top:0;">
                    <input type="checkbox" name="is_default" value="1" <?php echo ($editing && $edit_row['is_default']) ? 'checked':''; ?> style="width:auto; margin-right:8px;">
                    <span>Set as default (automatically apply to future periods)</span>
                </label>
            </div>
            <div class="actions" style="margin-top:24px;">
                <button type="submit" class="btn btn-success"><?php echo $editing ? "✓ Update Budget" : "✓ Create Budget"; ?></button>
                <a href="budget_overview.php" class="btn btn-outline">View All Budgets</a>
                <a href="dashboard.php" class="btn btn-outline">← Back</a>
            </div>
        </form>
    </div>
    <?php if (count($existing_budgets) > 0): ?>
    <div class="card" style="margin-top:24px;">
        <div class="card-header">
            <h2>Your Budgets</h2>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:16px;">
            <?php foreach($existing_budgets as $b): ?>
                <div style="padding:16px; border:1px solid var(--border); border-radius:var(--radius); background:white;">
                    <div style="font-weight:600; margin-bottom:8px; color:var(--dark);">
                        <?php echo $b['category_id']==0 ? "All Categories" : htmlspecialchars($b['category_name']); ?>
                    </div>
                    <div style="font-size:14px; color:#6b7280; margin-bottom:12px;">
                        <div>Period: <strong><?php echo ucfirst($b['period']); ?></strong></div>
                        <div>Dates: <?php echo htmlspecialchars($b['start_date']); ?> to <?php echo htmlspecialchars($b['end_date']); ?></div>
                        <div>Amount: <strong>₹<?php echo number_format($b['budget_amount'],2); ?></strong>
                            <?php if($b['is_default']) echo '<span style="background:#d1fae5; color:#065f46; padding:2px 6px; border-radius:4px; font-size:11px; margin-left:8px;">Default</span>'; ?>
                        </div>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <a href="set_budget.php?id=<?php echo $b['id']; ?>" class="btn btn-sm" style="flex:1; text-align:center; padding:8px;">✏️ Edit</a>
                        <form method="POST" style="display:flex; flex:1;" onsubmit="return confirm('Delete this budget?');">
                            <input type="hidden" name="delete_budget_id" value="<?php echo $b['id']; ?>">
                            <button type="submit" class="deleteBtn" style="flex:1;">🗑️ Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
