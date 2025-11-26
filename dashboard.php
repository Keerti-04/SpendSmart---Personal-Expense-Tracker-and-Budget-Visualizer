<?php
session_start();
include "db.php";
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$current_month = date("m");
$current_year = date("Y");
$threshold_query = "SELECT alert_threshold FROM users WHERE id = $user_id";
$threshold_result = mysqli_query($conn, $threshold_query);
$threshold_row = mysqli_fetch_assoc($threshold_result);
$alert_threshold = isset($threshold_row['alert_threshold']) ? $threshold_row['alert_threshold'] : 80;
$income_query = "
    SELECT SUM(amount) AS total_income
    FROM transactions
    WHERE user_id = $user_id
      AND type='income'
      AND YEAR(date) = $current_year AND MONTH(date) = $current_month
";
$income_result = mysqli_query($conn, $income_query);
$income_row = mysqli_fetch_assoc($income_result);
$income = isset($income_row['total_income']) ? $income_row['total_income'] : 0;
$expense_query = "
    SELECT SUM(amount) AS total_expense
    FROM transactions
    WHERE user_id = $user_id
      AND type='expense'
      AND YEAR(date) = $current_year AND MONTH(date) = $current_month
";
$expense_result = mysqli_query($conn, $expense_query);
$expense_row = mysqli_fetch_assoc($expense_result);
$expense = isset($expense_row['total_expense']) ? $expense_row['total_expense'] : 0;
$budgets_query = "
    SELECT b.id, b.category_id, b.budget_amount, c.category_name
    FROM budgets b
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE b.user_id = $user_id AND b.month = $current_month
";
$budgets_result = mysqli_query($conn, $budgets_query);
$budgets = [];
while($row = mysqli_fetch_assoc($budgets_result)){
    $cat_id = $row['category_id'];
    $budgets[$cat_id] = [
        'amount' => $row['budget_amount'],
        'name' => $cat_id == 0 ? 'All Categories' : $row['category_name'],
        'spent' => 0, // placeholder
        'remaining' => 0
    ];
}
foreach($budgets as $cat_id => &$b){
    if($cat_id == 0){
        $spent_query = "
            SELECT SUM(amount) AS total
            FROM transactions
            WHERE user_id = $user_id AND type='expense' AND YEAR(date) = $current_year AND MONTH(date) = $current_month
        ";
    } else {
        $spent_query = "
            SELECT SUM(amount) AS total
            FROM transactions
            WHERE user_id = $user_id AND type='expense' AND category_id = $cat_id AND YEAR(date) = $current_year AND MONTH(date) = $current_month
        ";
    }
    $spent_result = mysqli_query($conn, $spent_query);
    $spent_row = mysqli_fetch_assoc($spent_result);
    $b['spent'] = isset($spent_row['total']) ? $spent_row['total'] : 0;
    $b['remaining'] = $b['amount'] - $b['spent'];
}
unset($b);
$total_budget = array_sum(array_column($budgets, 'amount'));
$total_remaining = array_sum(array_column($budgets, 'remaining'));
usort($budgets, function($a, $b) use ($alert_threshold) {
    $percentageA = ($a['amount'] > 0) ? ($a['spent'] / $a['amount']) * 100 : 0;
    $percentageB = ($b['amount'] > 0) ? ($b['spent'] / $b['amount']) * 100 : 0;
    $priorityA = ($percentageA >= 100) ? 0 : ($percentageA >= $alert_threshold ? 1 : 2);
    $priorityB = ($percentageB >= 100) ? 0 : ($percentageB >= $alert_threshold ? 1 : 2);
    if ($priorityA !== $priorityB) return $priorityA - $priorityB;
    return $percentageB - $percentageA;
});
$top_budgets = array_slice($budgets, 0, 3);
$total_budgets = count($budgets);
$has_more = $total_budgets > 3;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Dashboard</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --primary: #2b5876;
            --secondary: #60a5f6;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #0f172a;
            --light: #f4f9fb;
            --border: #e5e7eb;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--light);
            color: var(--dark);
            line-height: 1.6;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(135deg, var(--primary) 0%, #1e3a5f 100%);
            padding: 25px;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar-brand {
            font-size: 24px;
            font-weight: 800;
            color: white;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .sidebar-nav {
            list-style: none;
            flex: 1;
            overflow-y: auto;
            max-height: calc(100vh - 200px);
            padding-right: 5px;
        }
        .sidebar-nav li { margin-bottom: 12px; }
        .sidebar-nav a {
            display: block;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 12px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: rgba(255,255,255,0.15);
            color: white;
        }
        .sidebar-user {
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 20px;
            margin-top: 20px;
        }
        .sidebar-user p { color: rgba(255,255,255,0.7); font-size: 11px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .sidebar-user-name { color: white; font-weight: 700; margin-bottom: 12px; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
        .logout-btn {
            width: 100%;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
        }
        .logout-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(239,68,68,0.4); }
        .container {
            margin-left: 260px;
            padding: 40px;
            background: var(--light);
            min-height: 100vh;
        }
        .page-header {
            margin-bottom: 40px;
        }
        .page-header h1 {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 8px;
        }
        .page-header p {
            font-size: 16px;
            color: #6b7280;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .card-stat {
            background: white;
            padding: 28px;
            border-radius: 12px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            transition: all 0.3s;
        }
        .card-stat:hover {
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
            transform: translateY(-4px);
        }
        .card-stat-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9ca3af;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .amount {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
        }
        .amount.green { color: var(--success); }
        .amount.red { color: var(--danger); }
        .amount-meta {
            font-size: 13px;
            color: #9ca3af;
        }
        .card {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            padding: 32px;
            margin-bottom: 24px;
        }
        .card-header {
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--border);
        }
        .card-header h2 {
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
        }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary);
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #1e3a5f;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(43,88,118,0.2);
        }
        .btn-secondary { background: var(--secondary); }
        .btn-secondary:hover { background: #3b82f6; }
        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        .progress-bar {
            background: var(--border);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin: 12px 0;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        @media (max-width: 1024px) {
            .container { padding: 24px; }
            .page-header h1 { font-size: 28px; }
            .cards { grid-template-columns: repeat(2, 1fr); }
            .card { padding: 24px; }
        }
        @media (max-width: 768px) {
            .sidebar { width: 200px; }
            .container { margin-left: 200px; }
            .cards { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand">
        <span>💰</span> Finance
    </div>
    <ul class="sidebar-nav">
        <li><a href="dashboard.php" class="active">Dashboard</a></li>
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
    <div class="cards">
        <div class="card-stat">
            <div class="card-stat-label">Total Income</div>
            <div class="amount green">₹<?php echo number_format($income, 2); ?></div>
            <div class="amount-meta">This month</div>
        </div>
        <div class="card-stat">
            <div class="card-stat-label">Total Expense</div>
            <div class="amount red">₹<?php echo number_format($expense, 2); ?></div>
            <div class="amount-meta">This month</div>
        </div>
    </div>
    <div style="margin-bottom: 40px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding: 0 10px;">
            <h2 style="font-size: 20px; font-weight: 700; color: var(--dark); margin: 0;">Budget Status by Category</h2>
            <?php if($has_more): ?>
                <a href="budget_overview.php" style="font-size: 13px; color: var(--secondary); text-decoration: none; font-weight: 500;">View All Budgets →</a>
            <?php endif; ?>
        </div>
        <?php if(count($top_budgets) > 0): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <?php foreach($top_budgets as $b): 
                $percentage = ($b['amount'] > 0) ? ($b['spent'] / $b['amount']) * 100 : 0;
                $percentage = min($percentage, 100);
                $status = ($percentage >= 90) ? 'red' : ($percentage >= $alert_threshold ? 'warning' : 'green');
                $statusColor = ($status === 'red') ? '#ef4444' : ($status === 'warning' ? '#f59e0b' : '#10b981');
                $statusText = ($percentage >= 90) ? '⚠️ Critical' : ($percentage >= $alert_threshold ? '⚠️ Alert' : '✓ On Track');
            ?>
                <div style="background: white; padding: 20px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: all 0.3s;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--dark);"><?php echo htmlspecialchars($b['name']); ?></div>
                        <span style="font-size: 11px; font-weight: 600; color: <?php echo $statusColor; ?>; background: <?php echo $statusColor === '#ef4444' ? '#fee2e2' : ($statusColor === '#f59e0b' ? '#fef3c7' : '#d1fae5'); ?>; padding: 4px 8px; border-radius: 6px;">
                            <?php echo $statusText; ?>
                        </span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                        <div style="flex: 1; background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="background: <?php echo $statusColor; ?>; height: 100%; width: <?php echo $percentage; ?>%;"></div>
                        </div>
                        <div style="font-size: 16px; font-weight: 700; color: <?php echo $statusColor; ?>; min-width: 35px; text-align: right;">
                            <?php echo number_format($percentage, 0); ?>%
                        </div>
                    </div>
                    <div style="font-size: 12px; color: #6b7280;">
                        ₹<?php echo number_format($b['spent'], 0); ?> / ₹<?php echo number_format($b['amount'], 0); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if($has_more): ?>
        <div style="padding: 16px; text-align: center; margin-top: 16px;">
            <p style="font-size: 12px; color: #6b7280; margin-bottom: 8px;">
                Showing 3 of <?php echo $total_budgets; ?> budgets
            </p>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div style="padding: 40px; text-align: center;">
            <p style="color: #6b7280; margin-bottom: 20px;">No budgets set for this month yet</p>
            <a href="set_budget.php" class="btn btn-secondary">+ Create Budget</a>
        </div>
        <?php endif; ?>
    </div>
    <div class="actions">
        <a href="add_transaction.php" class="btn btn-secondary">+ Add Transaction</a>
        <a href="categories.php" class="btn btn-outline">📂 Manage Categories</a>
        <a href="set_budget.php" class="btn btn-outline">💰 Set Budget</a>
    </div>
</div>
</body>
</html>
