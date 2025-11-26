<?php
session_start();
include "db.php";
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}
$user_id = $_SESSION['user_id'];
$msg = "";
$search_query = trim($_GET['search'] ?? '');
$threshold_query = "SELECT alert_threshold FROM users WHERE id = $user_id";
$threshold_result = mysqli_query($conn, $threshold_query);
$threshold_row = mysqli_fetch_assoc($threshold_result);
$alert_threshold = $threshold_row['alert_threshold'] ?? 80;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM budgets WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $del_id, $user_id);
    if ($stmt->execute()) $msg = "Budget deleted.";
    else $msg = "Error deleting budget.";
    $stmt->close();
}
$query = "SELECT b.*, c.category_name FROM budgets b LEFT JOIN categories c ON b.category_id = c.id WHERE b.user_id = ? ";
if ($search_query !== '') {
    $query .= "AND (c.category_name LIKE ? OR b.period LIKE ?) ";
}
$query .= "ORDER BY b.start_date DESC";
if ($search_query !== '') {
    $like_query = "%" . $search_query . "%";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $like_query, $like_query);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$res = $stmt->get_result();
$budgets = [];
while ($r = $res->fetch_assoc()) $budgets[] = $r;
$stmt->close();
foreach ($budgets as &$b) {
    $s = $b['start_date'];
    $e = $b['end_date'];
    if (!$s || !$e) { $b['spent'] = 0; $b['remaining'] = $b['budget_amount']; continue; }
    if (intval($b['category_id']) === 0) {
        $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id=? AND type='expense' AND date BETWEEN ? AND ?");
        $stmt->bind_param("iss", $user_id, $s, $e);
    } else {
        $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id=? AND type='expense' AND category_id=? AND date BETWEEN ? AND ?");
        $stmt->bind_param("iiss", $user_id, $b['category_id'], $s, $e);
    }
    $stmt->execute();
    $r2 = $stmt->get_result()->fetch_assoc();
    $spent = $r2['total'] ?? 0;
    $stmt->close();
    $b['spent'] = floatval($spent);
    $b['remaining'] = floatval($b['budget_amount']) - $b['spent'];
}
unset($b);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Budget Overview</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2b5876; --secondary: #60a5f6; --success: #10b981; --danger: #ef4444;
            --warning: #f59e0b; --dark: #0f172a; --light: #f4f9fb; --border: #e5e7eb;
        }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: var(--light); color: var(--dark); }
        .sidebar { position: fixed; left: 0; top: 0; width: 260px; height: 100vh; background: linear-gradient(135deg, var(--primary) 0%, #1e4d5b 100%); color: white; padding: 25px; display: flex; flex-direction: column; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; }
        .sidebar-brand { font-size: 24px; font-weight: 800; color: white; margin-bottom: 30px; display: flex; align-items: center; gap: 8px; }
        .sidebar-nav { list-style: none; flex: 1; overflow-y: auto; }
        .sidebar-nav li { margin-bottom: 12px; }
        .sidebar-nav a { display: block; color: rgba(255,255,255,0.8); text-decoration: none; padding: 12px 16px; border-radius: 8px; transition: all 0.3s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.15); color: white; }
        .sidebar-user { border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px; margin-top: 20px; }
        .sidebar-user p { color: rgba(255,255,255,0.7); font-size: 11px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .sidebar-user-name { color: white; font-weight: 700; margin-bottom: 12px; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
        .logout-btn { width: 100%; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; border: none; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px; transition: all 0.3s; text-decoration: none; display: block; text-align: center; box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3); }
        .logout-btn:hover { box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4); }
        .container { margin-left: 260px; padding: 40px; }
        .page-header { margin-bottom: 40px; text-align: center; }
        .page-header h1 { font-size: 36px; font-weight: 800; color: var(--dark); margin-bottom: 8px; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .page-header p { font-size: 18px; color: #64748b; }
        .search-section { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 24px; }
        .search-form { display: flex; gap: 12px; align-items: center; }
        .search-input { flex: 1; padding: 12px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; }
        .search-btn { padding: 12px 20px; background: var(--secondary); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .actions { display: flex; gap: 12px; margin-bottom: 24px; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #1e4d5b; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(43,88,118,0.3); }
        .btn-outline { background: transparent; border: 2px solid var(--border); color: var(--dark); }
        .btn-outline:hover { background: var(--light); }
        .budgets-container { 
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
            gap: 20px; 
            align-items: start; 
        }
        .budget-card { 
            background: white; 
            border-radius: 12px; 
            padding: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04); 
            border: 1px solid var(--border); 
            transition: all 0.3s ease; 
            position: relative; 
            overflow: hidden; 
            display: flex; 
            flex-direction: column;
            justify-content: space-between; 
            height: 100%; 
        }
        .budget-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, <?php echo $statusColor ?? '#10b981'; ?> 0%, <?php echo $statusColor ?? '#10b981'; ?>80 100%); }
        .budget-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.1); }
        .budget-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .budget-title { font-size: 16px; font-weight: 800; color: var(--dark); line-height: 1.3; } 
        .budget-status { padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; white-space: nowrap; }
        .budget-meta { font-size: 11px; color: #94a3b8; margin-top: 4px; }
        .progress-section { margin-bottom: 16px; }
        .progress-label { display: flex; justify-content: space-between; font-size: 11px; font-weight: 600; margin-bottom: 4px; color: #64748b; }
        .progress-bar { background: #e5e7eb; height: 6px; border-radius: 3px; overflow: hidden; } 
        .progress-fill { height: 100%; transition: width 0.5s ease; }
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(2, 1fr);
            gap: 12px; 
            margin-bottom: 16px; 
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
        }
        .stat-item { text-align: center; }
        .stat-item { border-right: none; } 
        .stat-label { font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 600; margin-bottom: 4px; }
        .stat-value { font-size: 16px; font-weight: 800; color: var(--dark); } 
        .budget-actions { display: flex; gap: 8px; }
        .btn-mini { flex: 1; justify-content: center; padding: 8px 12px; font-size: 12px; border-radius: 6px; border: none; cursor: pointer; transition: 0.2s; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; text-decoration: none;}
        .btn-edit { background: #f1f5f9; color: var(--primary); }
        .btn-edit:hover { background: #e2e8f0; color: var(--dark); }
        .btn-delete { background: #fef2f2; color: var(--danger); }
        .btn-delete:hover { background: #fee2e2; color: #991b1b; }
        .empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
        .empty-state h3 { font-size: 24px; margin-bottom: 16px; color: var(--dark); }
        .empty-state p { font-size: 16px; margin-bottom: 24px; }
        @media (max-width: 1024px) {
            .budgets-container { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); }
        }
        @media (max-width: 768px) { 
            .sidebar { width: 100%; height: auto; position: relative; padding-bottom: 20px; } 
            .container { margin-left: 0; padding: 20px; } 
            .page-header h1 { font-size: 28px; } 
            .search-form { flex-direction: column; } 
            .budgets-container { gap: 12px; grid-template-columns: 1fr;  } 
        }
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
        <li><a href="budget_overview.php" class="active">Budget Overview</a></li>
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
        <h1 style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">📊 Budget Overview</h1>
        <p style="color: #64748b; font-size: 16px; margin-top: 4px;">Track your spending limits</p>
    </div>
    <div class="card" style="background: transparent; box-shadow: none; border: none; padding: 0;">
        <div class="actions">
            <a href="set_budget.php" class="btn btn-primary">+ Create New Budget</a>
            <a href="dashboard.php" class="btn btn-outline">← Dashboard</a>
        </div>
        <?php if($msg!==""): ?>
            <div style="margin-bottom:16px; padding:10px 14px; border-radius:8px; font-size:14px; background:<?php echo (strpos($msg,'deleted')!==false)?'#d1fae5':'#fee2e2'; ?>; color:<?php echo (strpos($msg,'deleted')!==false)?'#065f46':'#7f1d1d'; ?>">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>
        <div class="search-section" style="padding: 16px; margin-bottom: 20px;">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="🔍 Search budgets..." value="<?php echo htmlspecialchars($search_query); ?>" class="search-input">
                <button type="submit" class="search-btn" style="padding: 10px 20px;">Search</button>
                <?php if ($search_query !== ''): ?>
                    <a href="budget_overview.php" class="btn btn-outline" style="padding: 10px 16px;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <?php if(count($budgets)===0): ?>
            <div class="empty-state" style="background: white; border-radius: 12px; padding: 40px;">
                <h3>No Budgets Yet</h3>
                <p>You haven't created any budgets yet. Start tracking your spending!</p>
                <a href="set_budget.php" class="btn btn-primary">Create Your First Budget</a>
            </div>
        <?php else: ?>
            <div class="budgets-container">
                <?php foreach($budgets as $b): 
                    $rem = $b['remaining'];
                    $amt = floatval($b['budget_amount']);
                    $spent = floatval($b['spent']);
                    $percentage = ($amt > 0) ? min(($spent / $amt) * 100, 100) : 0;
                    if ($percentage >= 90) { 
                        $status = 'red';
                        $statusText = 'Critical';
                        $statusColor = '#ef4444';
                        $bgColor = '#fee2e2';
                    } elseif ($percentage >= $alert_threshold) { 
                        $status = 'warning';
                        $statusText = 'Alert';
                        $statusColor = '#f59e0b';
                        $bgColor = '#fef3c7';
                    } else { 
                        $status = 'safe';
                        $statusText = 'On Track';
                        $statusColor = '#10b981';
                        $bgColor = '#d1fae5';
                    }
                ?>
                    <div class="budget-card">
                        <div class="budget-header">
                            <div>
                                <div class="budget-title"><?php echo $b['category_id']==0 ? '📊 All Categories' : htmlspecialchars($b['category_name']); ?></div>
                                <div class="budget-meta"><?php echo ucfirst($b['period']); ?><br><?php echo date('M d', strtotime($b['start_date'])); ?> - <?php echo date('M d', strtotime($b['end_date'])); ?></div>
                            </div>
                            <div class="budget-status" style="background: <?php echo $bgColor; ?>; color: <?php echo $statusColor; ?>;"><?php echo $statusText; ?></div>
                        </div>
                        <div class="progress-section">
                            <div class="progress-label">
                                <span>Progress</span>
                                <span><?php echo number_format($percentage, 0); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%; background: linear-gradient(90deg, <?php echo $statusColor; ?> 0%, <?php echo $statusColor; ?>80 100%);"></div>
                            </div>
                        </div>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-label">Spent</div>
                                <div class="stat-value">₹<?php echo number_format($spent, 0); ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Budget</div>
                                <div class="stat-value">₹<?php echo number_format($amt, 0); ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Left</div>
                                <div class="stat-value" style="color: <?php echo $rem < 0 ? '#ef4444' : '#10b981'; ?>">₹<?php echo number_format($rem, 0); ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Days Left</div>
                                <?php 
                                    $now = time(); 
                                    $end = strtotime($b['end_date']);
                                    $daysLeft = ceil(($end - $now) / (60 * 60 * 24));
                                ?>
                                <div class="stat-value" style="font-size: 16px;"><?php echo max(0, $daysLeft); ?></div>
                            </div>
                        </div>
                        <div class="budget-actions">
                            <a href="set_budget.php?id=<?php echo $b['id']; ?>" class="btn-mini btn-edit">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete this budget?');" style="display:inline; flex:1;">
                                <input type="hidden" name="delete_id" value="<?php echo $b['id']; ?>">
                                <button type="submit" class="btn-mini btn-delete" style="width:100%">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>