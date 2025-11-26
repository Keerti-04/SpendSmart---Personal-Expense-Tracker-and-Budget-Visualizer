<?php
session_start();
include "db.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$msg = "";
$transaction_id = intval($_GET['id'] ?? 0);
if ($transaction_id <= 0) {
    header("Location: view_transactions.php");
    exit;
}
$stmt = $conn->prepare("SELECT * FROM transactions WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $transaction_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
$transaction = $res->fetch_assoc();
$stmt->close();
if (!$transaction) {
    header("Location: view_transactions.php");
    exit;
}
$all_cats = [];
$stmt = $conn->prepare("SELECT id, category_name, type FROM categories WHERE user_id=? ORDER BY category_name ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $all_cats[] = $r; }
$stmt->close();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? "";
    $cat = intval($_POST['category'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $note = trim($_POST['note'] ?? "");
    $date = trim($_POST['date'] ?? "");
    if ($type === "" || $cat === 0 || $amount <= 0 || $date === "") {
        $msg = "Please fill all fields properly.";
    } else {
        $stmt = $conn->prepare("UPDATE transactions SET type=?, category_id=?, amount=?, note=?, date=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sidssii", $type, $cat, $amount, $note, $date, $transaction_id, $user_id);
        if ($stmt->execute()) {
            $msg = "Transaction updated successfully!";
            $transaction['type'] = $type;
            $transaction['category_id'] = $cat;
            $transaction['amount'] = $amount;
            $transaction['note'] = $note;
            $transaction['date'] = $date;
        } else {
            $msg = "Error updating transaction.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Edit Transaction</title>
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
        <li><a href="add_transaction.php">Add Transaction</a></li>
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
        <h1>Edit Transaction</h1>
        <p>Update transaction details</p>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>Modify Transaction</h2>
        </div>
        <?php if ($msg !== ""): ?>
            <div style="margin-bottom:16px; padding:12px 16px; border-radius:8px; background:<?php echo (strpos($msg,'success')!==false)?'#d1fae5':'#fee2e2'; ?>; color:<?php echo (strpos($msg,'success')!==false)?'#065f46':'#7f1d1d'; ?>">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="type">Type</label>
                <select id="type" name="type" required>
                    <option value="income" <?php if($transaction['type']=='income') echo 'selected'; ?>>Income</option>
                    <option value="expense" <?php if($transaction['type']=='expense') echo 'selected'; ?>>Expense</option>
                </select>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="0">-- Select Category --</option>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Amount</label>
                <input type="number" id="amount" name="amount" step="0.01" value="<?php echo htmlspecialchars($transaction['amount']); ?>" required>
            </div>
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($transaction['date']); ?>" required>
            </div>
            <div class="form-group">
                <label for="note">Note (optional)</label>
                <textarea id="note" name="note" rows="4"><?php echo htmlspecialchars($transaction['note']); ?></textarea>
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-success">✓ Update Transaction</button>
                <a href="view_transactions.php" class="btn btn-outline">← Back to History</a>
            </div>
        </form>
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
        if (c.id == <?php echo $transaction['category_id']; ?>) opt.selected = true;
        categorySelect.appendChild(opt);
    });
}
typeSelect.addEventListener('change', populateCategories);
window.addEventListener('load', populateCategories);
</script>
</body>
</html>
