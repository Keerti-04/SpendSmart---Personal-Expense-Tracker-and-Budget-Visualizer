<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require 'db.php';
$user_id = $_SESSION['user_id'];
$alert_result = $conn->query("SELECT alert_threshold FROM users WHERE id = $user_id");
$alert_threshold = $alert_result->fetch_assoc()['alert_threshold'] ?? 80;
$period = $_GET['period'] ?? 'month';
$start_date = '';
$end_date = '';
$today = date('Y-m-d');
switch($period) {
    case 'week':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = $today;
        break;
    case 'custom':
        $start_date = $_GET['start_date'] ?? $today;
        $end_date = $_GET['end_date'] ?? $today;
        break;
    case 'month':
    default:
        $start_date = date('Y-m-01');
        $end_date = $today;
}
$query = "
    SELECT 
        c.category_name,
        SUM(t.amount) as total_amount
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = $user_id 
    AND t.type = 'expense'
    AND t.date BETWEEN '$start_date' AND '$end_date'
    GROUP BY c.category_name
    ORDER BY total_amount DESC
";
$result = $conn->query($query);
$categories = [];
$amounts = [];
$total_spending = 0;
while($row = $result->fetch_assoc()) {
    $categories[] = $row['category_name'];
    $amounts[] = (float)$row['total_amount'];
    $total_spending += (float)$row['total_amount'];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spending Chart - Finance</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2b5876;
            --secondary: #60a5f6;
            --dark: #1f2937;
            --light: #f9fafb;
            --border: #e5e7eb;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: var(--light);
            color: var(--dark);
        }
        .container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1e3a5f 0%, #0f172a 100%);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .sidebar-logo {
            padding: 24px 20px;
            font-size: 20px;
            font-weight: 800;
            color: white;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-nav {
            padding: 20px 0;
            margin-bottom: 120px;
        }
        .nav-item {
            padding: 14px 20px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            font-size: 14px;
        }
        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .nav-item.active {
            background: var(--secondary);
            color: white;
            font-weight: 600;
        }
        .sidebar-user {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 16px;
            background: rgba(0,0,0,0.2);
        }
        .user-info {
            color: rgba(255,255,255,0.9);
            font-size: 13px;
            margin-bottom: 12px;
            font-weight: 600;
        }
        .logout-btn {
            width: 100%;
            padding: 10px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
        }
        .logout-btn:hover {
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 40px;
        }
        .page-header {
            margin-bottom: 30px;
        }
        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 8px;
        }
        .page-subtitle {
            font-size: 14px;
            color: #6b7280;
        }
        .controls {
            background: white;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid var(--border);
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .control-row {
            display: flex;
            gap: 16px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .control-group {
            flex: 1;
            min-width: 200px;
        }
        .control-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .control-input, .control-select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        .control-input:focus, .control-select:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(96, 165, 246, 0.1);
        }
        .control-button {
            padding: 10px 20px;
            background: var(--secondary);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        .control-button:hover {
            background: #3b82f6;
        }
        .chart-toggle-btn {
            padding: 10px 18px;
            background: #f3f4f6;
            color: #6b7280;
            border: 2px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
        }
        .chart-toggle-btn:hover {
            background: #e5e7eb;
            border-color: var(--secondary);
        }
        .chart-toggle-btn.active {
            background: var(--secondary);
            color: white;
            border-color: var(--secondary);
        }
        .chart-section {
            background: white;
            padding: 32px;
            border-radius: 12px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .chart-container {
            position: relative;
            max-width: 500px;
            margin: 0 auto;
            min-height: 400px;
        }
        .chart-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 32px;
            padding-top: 32px;
            border-top: 1px solid var(--border);
        }
        .stat-card {
            padding: 16px;
            background: #f9fafb;
            border-radius: 10px;
            border: 1px solid var(--border);
        }
        .stat-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .empty-state-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        .category-list {
            margin-top: 24px;
            border-top: 1px solid var(--border);
            padding-top: 24px;
        }
        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 13px;
        }
        .category-name {
            font-weight: 600;
            color: var(--dark);
        }
        .category-amount {
            color: var(--secondary);
            font-weight: 700;
        }
        .category-percentage {
            color: #6b7280;
            font-size: 12px;
        }
        @media (max-width: 768px) {
            .sidebar { width: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            .control-row { flex-direction: column; }
            .control-group { min-width: 100%; }
            .page-title { font-size: 22px; }
            .chart-container { max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="sidebar">
        <div class="sidebar-logo">💰 Finance</div>
        <div class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
            <a href="add_transaction.php" class="nav-item">➕ Add Transaction</a>
            <a href="view_transactions.php" class="nav-item">📋 Transactions</a>
            <a href="categories.php" class="nav-item">🏷️ Categories</a>
            <a href="set_budget.php" class="nav-item">💡 Budgets</a>
            <a href="budget_overview.php" class="nav-item">📈 Budget Overview</a>
            <a href="spending_chart.php" class="nav-item active">📊 Spending Chart</a>
            <a href="settings.php" class="nav-item">⚙️ Settings</a>
        </div>
        <div class="sidebar-user">
            <div class="user-info"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">📊 Spending Chart</h1>
            <p class="page-subtitle">Visualize your spending distribution across categories</p>
        </div>
        <div class="controls">
            <form method="GET" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap;" onsubmit="return validateChartDates()">
                <div class="control-group">
                    <label class="control-label">Select Period</label>
                    <select name="period" class="control-select" onchange="handlePeriodChange(this.value)">
                        <option value="week" <?php echo $period === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                        <option value="month" <?php echo $period === 'month' ? 'selected' : ''; ?>>This Month</option>
                        <option value="custom" <?php echo $period === 'custom' ? 'selected' : ''; ?>>Custom Date Range</option>
                    </select>
                </div>
                <div class="control-group" id="startDateGroup" style="<?php echo $period !== 'custom' ? 'display: none;' : ''; ?>">
                    <label class="control-label">Start Date</label>
                    <input type="date" id="chartStartDate" name="start_date" class="control-input" value="<?php echo $start_date; ?>">
                </div>
                <div class="control-group" id="endDateGroup" style="<?php echo $period !== 'custom' ? 'display: none;' : ''; ?>">
                    <label class="control-label">End Date</label>
                    <input type="date" id="chartEndDate" name="end_date" class="control-input" value="<?php echo $end_date; ?>">
                </div>
                <button type="submit" class="control-button">🔍 View Chart</button>
            </form>
        </div>
        <div class="chart-section">
            <?php if(count($categories) > 0): ?>
                <div style="display: flex; gap: 12px; margin-bottom: 24px; justify-content: center;">
                    <button type="button" id="pieChartBtn" class="chart-toggle-btn active" onclick="showChart('pie')">📊 Pie Chart</button>
                    <button type="button" id="barChartBtn" class="chart-toggle-btn" onclick="showChart('bar')">📈 Bar Chart</button>
                </div>
                <div id="pieChartContainer" class="chart-container">
                    <canvas id="spendingChart"></canvas>
                </div>
                <div id="barChartContainer" class="chart-container" style="display: none;">
                    <canvas id="spendingBarChart"></canvas>
                </div>
                <div class="chart-stats">
                    <div class="stat-card">
                        <div class="stat-label">Total Spending</div>
                        <div class="stat-value">₹<?php echo number_format($total_spending, 0); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Categories</div>
                        <div class="stat-value"><?php echo count($categories); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Period</div>
                        <div class="stat-value"><?php 
                            echo $period === 'week' ? '7 Days' : ($period === 'month' ? 'Month' : 'Custom');
                        ?></div>
                    </div>
                </div>
                <div class="category-list">
                    <h3 style="font-size: 16px; font-weight: 700; color: var(--dark); margin-bottom: 16px;">Category Breakdown</h3>
                    <?php for($i = 0; $i < count($categories); $i++): 
                        $percentage = ($amounts[$i] / $total_spending) * 100;
                    ?>
                        <div class="category-item">
                            <div>
                                <span class="category-name"><?php echo htmlspecialchars($categories[$i]); ?></span>
                                <span class="category-percentage"> • <?php echo number_format($percentage, 1); ?>%</span>
                            </div>
                            <span class="category-amount">₹<?php echo number_format($amounts[$i], 0); ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📊</div>
                    <div class="empty-state-title">No Spending Data</div>
                    <p style="font-size: 14px;">No expense transactions found for the selected period.</p>
                    <a href="add_transaction.php" style="margin-top: 16px; display: inline-block; padding: 10px 20px; background: var(--secondary); color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">Add Transaction</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
    function handlePeriodChange(period) {
        const startDateGroup = document.getElementById('startDateGroup');
        const endDateGroup = document.getElementById('endDateGroup');
        if (period === 'custom') {
            startDateGroup.style.display = 'block';
            endDateGroup.style.display = 'block';
        } else {
            startDateGroup.style.display = 'none';
            endDateGroup.style.display = 'none';
        }
    }
    function validateChartDates() {
        const period = document.querySelector('select[name="period"]').value;
        if (period === 'custom') {
            const startInput = document.getElementById('chartStartDate');
            const endInput = document.getElementById('chartEndDate');
            if (!startInput.value || !endInput.value) {
                alert('Please select both start and end dates');
                return false;
            }
            const startDate = new Date(startInput.value);
            const endDate = new Date(endInput.value);
            if (startDate > endDate) {
                alert('Start date cannot be after end date');
                startInput.focus();
                return false;
            }
        }
        return true;
    }
    document.addEventListener('DOMContentLoaded', function() {
        const startInput = document.getElementById('chartStartDate');
        const endInput = document.getElementById('chartEndDate');
        const periodSelect = document.querySelector('select[name="period"]');
        function autoSubmit() {
            if (periodSelect.value === 'custom' && startInput.value && endInput.value) {
                document.querySelector('form').submit();
            }
        }
        if (startInput) {
            startInput.addEventListener('change', function() {
                if (this.value && endInput.value) {
                    const startDate = new Date(this.value);
                    const endDate = new Date(endInput.value);
                    if (startDate > endDate) {
                        this.value = '';
                        return;
                    }
                }
                autoSubmit();
            });
        }
        if (endInput) {
            endInput.addEventListener('change', function() {
                if (this.value && startInput.value) {
                    const startDate = new Date(startInput.value);
                    const endDate = new Date(this.value);
                    if (startDate > endDate) {
                        this.value = '';
                        return;
                    }
                }
                autoSubmit();
            });
        }
    });
    <?php if(count($categories) > 0): ?>
        const chartColors = [
            '#60a5f6', '#34d399', '#fbbf24', '#f87171', '#a78bfa',
            '#38bdf8', '#2dd4bf', '#fca5a5', '#86efac', '#fdba74',
            '#f472b6', '#7c3aed', '#06b6d4', '#84cc16', '#f97316'
        ];
        let pieChart = null;
        let barChart = null;
        let currentChart = 'pie';
        const piectx = document.getElementById('spendingChart').getContext('2d');
        pieChart = new Chart(piectx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($categories); ?>,
                datasets: [{
                    data: <?php echo json_encode($amounts); ?>,
                    backgroundColor: chartColors.slice(0, <?php echo count($categories); ?>),
                    borderColor: 'white',
                    borderWidth: 3,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 13,
                                weight: '600'
                            },
                            padding: 16,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                return context.label + ': ₹' + context.parsed.toLocaleString('en-IN') + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
        const barctx = document.getElementById('spendingBarChart').getContext('2d');
        barChart = new Chart(barctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($categories); ?>,
                datasets: [{
                    label: 'Spending Amount (₹)',
                    data: <?php echo json_encode($amounts); ?>,
                    backgroundColor: chartColors.slice(0, <?php echo count($categories); ?>),
                    borderRadius: 8,
                    borderSkipped: false,
                    hoverBackgroundColor: '#1f2937',
                    transition: {
                        duration: 300
                    }
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: {
                                size: 13,
                                weight: '600'
                            },
                            padding: 16
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                return '₹' + context.parsed.x.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    },
                    y: {
                        grid: {
                            display: false,
                            drawBorder: false
                        }
                    }
                }
            }
        });
        function showChart(chartType) {
            const pieContainer = document.getElementById('pieChartContainer');
            const barContainer = document.getElementById('barChartContainer');
            const pieBtn = document.getElementById('pieChartBtn');
            const barBtn = document.getElementById('barChartBtn');
            if (chartType === 'pie') {
                pieContainer.style.display = 'block';
                barContainer.style.display = 'none';
                pieBtn.classList.add('active');
                barBtn.classList.remove('active');
                currentChart = 'pie';
                pieChart.resize();
            } else {
                pieContainer.style.display = 'none';
                barContainer.style.display = 'block';
                barBtn.classList.add('active');
                pieBtn.classList.remove('active');
                currentChart = 'bar';
                barChart.resize();
            }
        }
    <?php endif; ?>
</script>
</body>
</html>
