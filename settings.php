<?php
session_start();
include "db.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$message = "";
$stmt = $conn->prepare("SELECT alert_threshold FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$alert_threshold = isset($user['alert_threshold']) ? $user['alert_threshold'] : 80;
$stmt->close();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_threshold = isset($_POST['alert_threshold']) ? intval($_POST['alert_threshold']) : 80;
    if ($new_threshold < 1 || $new_threshold > 100) {
        $message = "Alert threshold must be between 1% and 100%.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET alert_threshold = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_threshold, $user_id);
        if ($stmt->execute()) {
            $alert_threshold = $new_threshold;
            $message = "Settings updated successfully!";
        } else {
            $message = "Error updating settings.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Settings</title>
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
        .sidebar-user-name { font-weight: bold; margin-bottom: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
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
        .form-group input, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: var(--secondary); box-shadow: 0 0 0 3px rgba(96, 165, 246, 0.1); }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 500; cursor: pointer; transition: 0.3s; font-size: 14px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #1e4d5b; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(43, 88, 118, 0.3); }
        .btn-outline { background: transparent; border: 2px solid var(--border); color: var(--dark); }
        .btn-outline:hover { background: var(--light); }
        .msg-success { background: #d1fae5; color: #065f46; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--success); }
        .msg-error { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--danger); }
        .info-box { padding: 16px; background: #f0f9ff; border-left: 4px solid #0284c7; border-radius: 6px; margin-bottom: 20px; }
        .info-box p { font-size: 14px; color: #0c4a6e; margin: 0; }
        .threshold-display { display: flex; align-items: center; gap: 16px; margin-top: 12px; }
        .threshold-value { font-size: 28px; font-weight: bold; color: var(--primary); }
        .threshold-label { font-size: 12px; color: #6b7280; }
        @media (max-width: 768px) { .sidebar { width: 100%; height: auto; position: relative; padding-bottom: 20px; } .container { margin-left: 0; padding: 20px; } .page-header h1 { font-size: 24px; } }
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
        <li><a href="settings.php" class="active">⚙️ Settings</a></li>
    </ul>
    <div class="sidebar-user">
        <p>Logged in as</p>
        <div class="sidebar-user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>
<div class="container">
    <div class="page-header">
        <h1>Settings</h1>
        <p>Configure your app preferences</p>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>Budget Alert Threshold</h2>
        </div>
        <?php if ($message !== ""): ?>
            <div style="margin: 20px 20px 0 20px;">
                <div style="padding: 12px 16px; border-radius: 8px; background: <?php echo (strpos($message, 'success') !== false) ? '#d1fae5' : '#fee2e2'; ?>; color: <?php echo (strpos($message, 'success') !== false) ? '#065f46' : '#991b1b'; ?>; border-left: 4px solid <?php echo (strpos($message, 'success') !== false) ? '#10b981' : '#ef4444'; ?>;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            </div>
        <?php endif; ?>
        <div style="padding: 20px;">
            <div class="info-box">
                <p><strong>📊 How it works:</strong> When a budget reaches your alert threshold percentage, it will be highlighted as a warning on your dashboard. Set it lower for earlier alerts, higher for more flexibility.</p>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label for="alert_threshold">Alert Threshold Percentage (%)</label>
                    <input type="number" id="alert_threshold" name="alert_threshold" min="1" max="100" value="<?php echo intval($alert_threshold); ?>" required>
                    <div class="threshold-display">
                        <div>
                            <div class="threshold-value" id="displayValue"><?php echo intval($alert_threshold); ?>%</div>
                            <div class="threshold-label">Current Setting</div>
                        </div>
                        <div style="color: #6b7280; font-size: 14px;">
                            <p>When spending reaches <strong><?php echo intval($alert_threshold); ?>%</strong> of your budget, you'll see a warning indicator.</p>
                            <p style="margin-top: 8px; font-size: 12px; color: #9ca3af;">
                                <strong>Recommended:</strong> 70-80% for cautious planning, 90%+ for flexible budgeting
                            </p>
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" class="btn btn-primary">💾 Save Settings</button>
                    <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('alert_threshold').addEventListener('input', function(e) {
    document.getElementById('displayValue').textContent = this.value + '%';
});
</script>
</body>
</html>
