<?php
session_start();
include "db.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$msg = "";
$stmt = $conn->prepare("SELECT type, COUNT(*) as count FROM categories WHERE user_id = ? GROUP BY type");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$counts = ['income' => 0, 'expense' => 0];
while ($row = $res->fetch_assoc()) {
    $counts[$row['type']] = $row['count'];
}
$stmt->close();
$filter_type = $_GET['type'] ?? 'all';
$search_query = trim($_GET['search'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("SELECT COUNT(*) FROM transactions WHERE category_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $count = $res->fetch_row()[0];
    $stmt->close();
    if ($count > 0) {
        $msg = "Cannot delete category: it has transactions.";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $delete_id, $user_id);
        if ($stmt->execute()) {
            $msg = "Category deleted.";
        } else {
            $msg = "Error deleting category.";
        }
        $stmt->close();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $id = intval($_POST['edit_id']);
    $new_name = trim($_POST['edit_name']);
    $new_type = $_POST['edit_type'] ?? '';
    if ($new_name === "" || ($new_type !== 'income' && $new_type !== 'expense')) {
        $msg = "Name and type cannot be empty.";
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE category_name=? AND user_id=? AND id!=?");
        $stmt->bind_param("sii", $new_name, $user_id, $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res->fetch_row()[0];
        $stmt->close();
        if ($exists > 0) {
            $msg = "Category already exists.";
        } else {
            $stmt = $conn->prepare("UPDATE categories SET category_name=?, type=? WHERE id=? AND user_id=?");
            $stmt->bind_param("ssii", $new_name, $new_type, $id, $user_id);
            if ($stmt->execute()) {
                $msg = "Category updated successfully.";
            } else {
                $msg = "Error updating category.";
            }
            $stmt->close();
        }
    }
}
$cats = [];
$query = "SELECT id, category_name, type FROM categories WHERE user_id=? ";
if ($filter_type !== 'all') {
    $query .= "AND type=? ";
}
if ($search_query !== '') {
    $query .= "AND category_name LIKE ? ";
}
$query .= "ORDER BY category_name ASC";
$stmt = $conn->prepare($query);
if ($filter_type !== 'all' && $search_query !== '') {
    $like_query = "%" . $search_query . "%";
    $stmt->bind_param("iss", $user_id, $filter_type, $like_query);
} elseif ($filter_type !== 'all') {
    $stmt->bind_param("is", $user_id, $filter_type);
} elseif ($search_query !== '') {
    $like_query = "%" . $search_query . "%";
    $stmt->bind_param("is", $user_id, $like_query);
} else {
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $cats[] = $r;
}
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Manage Categories</title>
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
        .btn-small { padding: 6px 12px; font-size: 12px; }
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
        .action-buttons { display: flex; gap: 10px; }
        .action-buttons a, .action-buttons button { padding: 6px 12px; font-size: 12px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; }
        .edit-btn { background: var(--secondary); color: white; }
        .edit-btn:hover { background: #3b82f6; }
        .delete-btn { background: var(--danger); color: white; }
        .delete-btn:hover { background: #dc2626; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%; box-shadow: 0 20px 25px rgba(0,0,0,0.15); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h2 { margin: 0; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #999; }
        @media (max-width: 768px) { .sidebar { width: 100%; height: auto; position: relative; padding-bottom: 20px; } .container { margin-left: 0; padding: 20px; } .page-header h1 { font-size: 24px; } table { font-size: 13px; } table th, table td { padding: 8px; } }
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
        <li><a href="categories.php" class="active">Categories</a></li>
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
        <h1>Manage Categories</h1>
        <p>Create and organize your transaction categories</p>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>Your Categories (Income: <?php echo $counts['income']; ?>, Expense: <?php echo $counts['expense']; ?>)</h2>
        </div>
        <?php if ($msg !== ""): ?>
            <div style="margin-bottom:16px; padding:12px 16px; border-radius:8px; background:<?php echo (strpos($msg,'success')!==false || strpos($msg,'deleted')!==false)?'#d1fae5':'#fee2e2'; ?>; color:<?php echo (strpos($msg,'success')!==false || strpos($msg,'deleted')!==false)?'#065f46':'#7f1d1d'; ?>">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>
        <div style="padding: 20px; border-bottom: 1px solid var(--border);">
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <input type="text" name="search" placeholder="🔍 Search categories..." value="<?php echo htmlspecialchars($search_query); ?>" style="flex: 1; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px;">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($filter_type); ?>">
                <button type="submit" style="padding: 10px 16px; background: var(--secondary); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 500;">Search</button>
                <?php if ($search_query !== ''): ?>
                    <a href="categories.php?type=<?php echo htmlspecialchars($filter_type); ?>" style="padding: 10px 16px; background: var(--border); color: var(--dark); border: none; border-radius: 8px; cursor: pointer; text-decoration: none; font-weight: 500;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <label style="font-weight: 500; color: var(--dark);">Filter:</label>
            <a href="categories.php?type=all<?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>" class="btn btn-small" style="padding: 8px 16px; background: <?php echo $filter_type === 'all' ? 'var(--primary)' : 'var(--light)'; ?>; color: <?php echo $filter_type === 'all' ? 'white' : 'var(--dark)'; ?>; text-decoration: none;">All</a>
            <a href="categories.php?type=income<?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>" class="btn btn-small" style="padding: 8px 16px; background: <?php echo $filter_type === 'income' ? '#10b981' : 'var(--light)'; ?>; color: <?php echo $filter_type === 'income' ? 'white' : 'var(--dark)'; ?>; text-decoration: none;">📈 Income</a>
            <a href="categories.php?type=expense<?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>" class="btn btn-small" style="padding: 8px 16px; background: <?php echo $filter_type === 'expense' ? '#ef4444' : 'var(--light)'; ?>; color: <?php echo $filter_type === 'expense' ? 'white' : 'var(--dark)'; ?>; text-decoration: none;">📉 Expense</a>
        </div>
        <?php if (count($cats) === 0): ?>
            <div style="text-align: center; padding: 40px 20px; color: #6b7280;">
                <p style="font-size: 16px; margin-bottom: 16px;">No categories yet. Let's create your first one!</p>
                <a class="btn btn-secondary" href="add_category.php">+ Add Your First Category</a>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th>Type</th>
                            <th style="width:220px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cats as $c): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($c['category_name']); ?></td>
                                <td>
                                    <span style="background: <?php echo $c['type'] === 'income' ? '#d1fae5' : '#fee2e2'; ?>; color: <?php echo $c['type'] === 'income' ? '#065f46' : '#7f1d1d'; ?>; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                        <?php echo ucfirst($c['type']); ?>
                                    </span>
                                </td>
                                <td style="display: flex; gap: 8px;">
                                    <button type="button" class="editBtn" 
                                        data-id="<?php echo $c['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($c['category_name']); ?>"
                                        data-type="<?php echo $c['type']; ?>">✏️ Edit</button>
                                    <form method="POST" style="display:inline-block" onsubmit="return confirm('Are you sure? This action cannot be undone.');">
                                        <input type="hidden" name="delete_id" value="<?php echo $c['id']; ?>">
                                        <button type="submit" class="deleteBtn">🗑️ Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="actions" style="margin-top: 24px;">
            <a class="btn btn-secondary" href="add_category.php">+ Add New Category</a>
            <a class="btn btn-outline" href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</div>
<div class="modal-bg" id="editModal">
    <div class="modal-box">
        <h3>Edit Category</h3>
        <form method="POST">
            <div class="form-group">
                <label for="edit_name">Category Name</label>
                <input type="text" id="edit_name" name="edit_name" placeholder="e.g., Groceries" required>
            </div>
            <div class="form-group">
                <label for="edit_type">Type</label>
                <select id="edit_type" name="edit_type" required>
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                </select>
            </div>
            <input type="hidden" name="edit_id" id="edit_id">
            <div class="modal-flex">
                <button type="submit" class="btn btn-success" style="flex:1;">✓ Save</button>
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>
<script>
const modal = document.getElementById('editModal');
document.querySelectorAll('.editBtn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('edit_id').value = btn.dataset.id;
        document.getElementById('edit_name').value = btn.dataset.name;
        document.getElementById('edit_type').value = btn.dataset.type;
        modal.classList.add('active');
    });
});
function closeModal() {
    modal.classList.remove('active');
}
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});
</script>
</body>
</html>
