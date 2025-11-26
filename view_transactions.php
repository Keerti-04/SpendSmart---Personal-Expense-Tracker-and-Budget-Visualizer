<?php
session_start();
include "db.php";
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$msg = "";
$category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$note_search = isset($_GET['note']) ? trim($_GET['note']) : '';
$filter_type = isset($_GET['type']) ? $_GET['type'] : 'all';
$filter_month = isset($_GET['month']) ? $_GET['month'] : date("Y-m");
$where = "t.user_id=$user_id"; // <- prefix user_id with t (transactions table)
if($filter_type === 'income' || $filter_type === 'expense'){
    $where .= " AND t.type='$filter_type'";
}
if($filter_month !== 'all'){
    $where .= " AND DATE_FORMAT(t.date, '%Y-%m')='$filter_month'";
}
if($category_filter !== 'all' && $category_filter !== ''){
    $cat_esc = mysqli_real_escape_string($conn, $category_filter);
    $where .= " AND c.category_name LIKE '%$cat_esc%'";
}
if($note_search !== ''){
    $note_esc = mysqli_real_escape_string($conn, $note_search);
    $where .= " AND t.note LIKE '%$note_esc%'";
}
$trans_query = "
    SELECT t.id, t.type, t.amount, t.note, t.date, c.category_name
    FROM transactions t
    LEFT JOIN categories c ON t.category_id=c.id
    WHERE $where
    ORDER BY t.date DESC
";
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $trans_result = mysqli_query($conn, $trans_query);
    if ($export_type === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="transactions.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date', 'Type', 'Category', 'Amount', 'Note']);
        while ($t = mysqli_fetch_assoc($trans_result)) {
            fputcsv($output, [
                $t['date'],
                ucfirst($t['type']),
                isset($t['category_name']) ? $t['category_name'] : '-',
                $t['amount'],
                $t['note']
            ]);
        }
        fclose($output);
        exit;
    } elseif ($export_type === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="transactions.pdf"');
        $pdf_content = "%PDF-1.4\n";
        $pdf_content .= "1 0 obj\n";
        $pdf_content .= "<<\n";
        $pdf_content .= "/Type /Catalog\n";
        $pdf_content .= "/Pages 2 0 R\n";
        $pdf_content .= ">>\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "2 0 obj\n";
        $pdf_content .= "<<\n";
        $pdf_content .= "/Type /Pages\n";
        $pdf_content .= "/Kids [3 0 R]\n";
        $pdf_content .= "/Count 1\n";
        $pdf_content .= ">>\n";
        $pdf_content .= "endobj\n";
        $content = "BT\n";
        $content .= "/F1 12 Tf\n";
        $content .= "50 750 Td\n";
        $content .= "(Transaction History) Tj\n";
        $content .= "0 -20 Td\n";
        $content .= "(Date - Type - Category - Amount - Note) Tj\n";
        $content .= "0 -20 Td\n";
        while ($t = mysqli_fetch_assoc($trans_result)) {
            $line = $t['date'] . ' - ' . ucfirst($t['type']) . ' - ' . (isset($t['category_name']) ? $t['category_name'] : '-') . ' - ' . $t['amount'] . ' - ' . $t['note'];
            $content .= "($line) Tj\n";
            $content .= "0 -15 Td\n";
        }
        $content .= "ET\n";
        $pdf_content .= "3 0 obj\n";
        $pdf_content .= "<<\n";
        $pdf_content .= "/Type /Page\n";
        $pdf_content .= "/Parent 2 0 R\n";
        $pdf_content .= "/MediaBox [0 0 612 792]\n";
        $pdf_content .= "/Contents 4 0 R\n";
        $pdf_content .= "/Resources << /Font << /F1 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> >> >>\n";
        $pdf_content .= ">>\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "4 0 obj\n";
        $pdf_content .= "<<\n";
        $pdf_content .= "/Length " . strlen($content) . "\n";
        $pdf_content .= ">>\n";
        $pdf_content .= "stream\n";
        $pdf_content .= $content;
        $pdf_content .= "endstream\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "xref\n";
        $pdf_content .= "0 5\n";
        $pdf_content .= "0000000000 65535 f \n";
        $pdf_content .= "0000000009 00000 n \n";
        $pdf_content .= "0000000058 00000 n \n";
        $pdf_content .= "0000000115 00000 n \n";
        $pdf_content .= "0000000274 00000 n \n";
        $pdf_content .= "trailer\n";
        $pdf_content .= "<<\n";
        $pdf_content .= "/Size 5\n";
        $pdf_content .= "/Root 1 0 R\n";
        $pdf_content .= ">>\n";
        $pdf_content .= "startxref\n";
        $pdf_content .= "0\n";
        $pdf_content .= "%%EOF\n";
        echo $pdf_content;
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    if ($stmt->execute()) {
        $msg = "Transaction deleted successfully.";
    } else {
        $msg = "Error deleting transaction.";
    }
    $stmt->close();
}
$trans_result = mysqli_query($conn, $trans_query);
$sum_query = "SELECT t.type, SUM(t.amount) as total FROM transactions t LEFT JOIN categories c ON t.category_id=c.id WHERE $where GROUP BY t.type";
$sum_result = mysqli_query($conn, $sum_query);
$totals = [];
while ($row = mysqli_fetch_assoc($sum_result)) {
    $totals[$row['type']] = $row['total'];
}
$months_result = mysqli_query($conn, "
    SELECT DISTINCT DATE_FORMAT(date,'%Y-%m') AS month
    FROM transactions
    WHERE user_id=$user_id
    ORDER BY month DESC
");
$months = [];
while($row = mysqli_fetch_assoc($months_result)) $months[] = $row['month'];
$categories_result = mysqli_query($conn, "SELECT id, category_name FROM categories WHERE user_id=$user_id ORDER BY category_name");
$categories = [];
while($row = mysqli_fetch_assoc($categories_result)){
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Transaction History</title>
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
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-income { background: #d1fae5; color: #065f46; }
        .badge-expense { background: #fee2e2; color: #991b1b; }
        .filter-group { display: flex; gap: 15px; margin-bottom: 20px; align-items: end; }
        .filter-group > div { flex: 1; }
        .filter-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        .filter-group select { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; }
        @media (max-width: 768px) { .sidebar { width: 100%; height: auto; position: relative; } .container { margin-left: 0; padding: 20px; } .page-header h1 { font-size: 24px; } table { font-size: 13px; } table th, table td { padding: 8px; } .filter-group { flex-direction: column; } }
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
        <li><a href="view_transactions.php" class="active">View History</a></li>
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
        <h1>Transaction History</h1>
        <p>View and manage your past transactions</p>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>Your Transactions</h2>
        </div>
        <?php if($msg !== ""): ?>
            <div style="margin-bottom:16px; padding:12px 16px; border-radius:8px; background:<?php echo (strpos($msg,'success')!==false)?'#d1fae5':'#fee2e2'; ?>; color:<?php echo (strpos($msg,'success')!==false)?'#065f46':'#7f1d1d'; ?>">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>
        <form method="GET" style="margin-bottom:20px; display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
            <div style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; flex:1;">
                <div>
                    <label for="type" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px;">Type</label>
                    <select id="type" name="type">
                        <option value="all" <?php if($filter_type==='all') echo 'selected'; ?>>All Transactions</option>
                        <option value="income" <?php if($filter_type==='income') echo 'selected'; ?>>Income Only</option>
                        <option value="expense" <?php if($filter_type==='expense') echo 'selected'; ?>>Expenses Only</option>
                    </select>
                </div>
                <div>
                    <label for="month" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px;">Month</label>
                    <select id="month" name="month">
                        <option value="all" <?php if($filter_month==='all') echo 'selected'; ?>>All Months</option>
                        <?php foreach($months as $m): ?>
                            <option value="<?php echo $m ?>" <?php if($filter_month===$m) echo 'selected'; ?>><?php echo $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="category" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px;">Category</label>
                    <input type="text" id="category" name="category" list="categories" placeholder="Search category..." value="<?php echo $category_filter === 'all' ? '' : htmlspecialchars($category_filter); ?>" style="width: 120px; padding: 8px; border: 1px solid var(--border); border-radius: 6px; font-size: 14px;">
                    <datalist id="categories">
                        <option value="all">All</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category_name']); ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label for="note" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px;">Note</label>
                    <input type="text" id="note" name="note" placeholder="Search note..." value="<?php echo htmlspecialchars($note_search); ?>" style="width: 120px; padding: 8px; border: 1px solid var(--border); border-radius: 6px; font-size: 14px;">
                </div>
            </div>
            <button type="submit" class="btn btn-secondary" style="margin-bottom:0;">🔍 Filter</button>
        </form>
        <?php if(mysqli_num_rows($trans_result)===0): ?>
            <div style="text-align: center; padding: 40px 20px; color: #6b7280;">
                <p>No transactions found.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Note</th>
                            <th style="width:160px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($t=mysqli_fetch_assoc($trans_result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($t['date']); ?></td>
                                <td>
                                    <span style="background: <?php echo $t['type'] === 'income' ? '#d1fae5' : '#fee2e2'; ?>; color: <?php echo $t['type'] === 'income' ? '#065f46' : '#7f1d1d'; ?>; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                        <?php echo ucfirst($t['type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars(isset($t['category_name']) ? $t['category_name'] : '-'); ?></td>
                                <td class="<?php echo $t['type']==='income'?'green':'red'; ?>">₹<?php echo number_format($t['amount'],2); ?></td>
                                <td style="font-size:13px; color:#6b7280;"><?php echo htmlspecialchars(strlen($t['note']) > 30 ? substr($t['note'], 0, 30) . '...' : $t['note']); ?></td>
                                <td style="display: flex; gap: 8px;">
                                    <a href="edit_transaction.php?id=<?php echo $t['id']; ?>" class="editBtn">✏️ Edit</a>
                                    <form method="POST" style="display:inline-block" onsubmit="return confirm('Delete this transaction?');">
                                        <input type="hidden" name="delete_id" value="<?php echo $t['id']; ?>">
                                        <button type="submit" class="deleteBtn">🗑️ Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if (!empty($totals)): ?>
            <div style="padding: 20px; border-top: 1px solid var(--border); background: var(--light); margin-top: 20px;">
                <strong>Totals:</strong>
                <?php if (isset($totals['income'])): ?> Income: ₹<?php echo number_format($totals['income'], 2); ?><?php endif; ?>
                <?php if (isset($totals['expense'])): ?> Expense: ₹<?php echo number_format($totals['expense'], 2); ?><?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="actions" style="margin-top: 24px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 12px;">
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="btn btn-outline">📊 Export CSV</a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>" class="btn btn-outline">📄 Export PDF</a>
            </div>
            <div style="display: flex; gap: 12px;">
                <a href="add_transaction.php" class="btn btn-secondary">+ Add Transaction</a>
                <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
