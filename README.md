# 💰 Finance - Expense Tracker

A professional web-based expense tracking application built with PHP and MySQL. Manage your income, expenses, budgets, and visualize your spending with interactive charts.

## ✨ Features

### 📊 Dashboard
- Real-time overview of total income and expenses
- Top 3 budget priorities with visual progress indicators
- Budget status at a glance (Critical at 90%+, Alert, On Track)
- Monthly spending summary

### 💳 Transaction Management
- Add individual transactions (income/expense)
- **Bulk import transactions via CSV** - import hundreds of transactions at once
- Edit and delete transactions
- View transaction history with filtering
- Search and filter by category, month, date

### 💡 Budget Management
- Create budgets for specific categories or all categories
- Set budget periods (month, week, year, custom range)
- Track spending against budget limits
- Visual budget cards with progress bars
- Color-coded status indicators (Red: 90%+, Orange: Alert threshold, Green: Safe)

### 📈 Spending Analytics
- **Pie Chart** - Visualize spending distribution across categories
- **Bar Chart** - See category-wise spending amounts
- Toggle between chart types
- Filter by time period (Last 7 days, This month, Custom range)
- Category breakdown with percentages and amounts

### 🏷️ Category Management
- Create custom income and expense categories
- Filter categories by type (income/expense)
- Search categories
- Auto-create categories during transaction import

### ⚙️ Settings
- **Customizable alert threshold** (1-100%)
- Set when budgets should trigger alerts
- Real-time preview of alert behavior

### 🔐 Authentication
- User registration with secure password handling
- User login system
- Session management

## 🛠️ Tech Stack

- **Backend**: PHP 7.x+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Charts**: Chart.js
- **Styling**: Responsive design with inline CSS

## 📋 Requirements

- Apache/XAMPP web server
- PHP 7.x or higher
- MySQL 5.7 or higher
- Modern web browser

## 🚀 Installation

### 1. Setup Database

```sql
mysql -u root -p < ptr_db.sql
```

Or import `ptr_db.sql` through phpMyAdmin

### 2. Configure Database Connection

Edit `db.php` and update if needed:
```php
$host = "localhost";
$user = "root"; 
$pass = "";
$dbname = "ptr_db";
```

### 3. Start Web Server

```bash
# Using XAMPP
start xampp-control.exe

# Or via terminal
cd C:\xampp
apache_start.bat
mysql_start.bat
```

### 4. Access Application

Open your browser and navigate to:
```
http://localhost/PTR
```

## 📁 Project Structure

```
PTR/
├── dashboard.php              # Main dashboard
├── add_transaction.php        # Add/import transactions
├── view_transactions.php      # View and filter transactions
├── edit_transaction.php       # Edit transaction
├── categories.php             # Manage categories
├── add_category.php           # Add category (legacy)
├── set_budget.php             # Create/edit budgets
├── budget_overview.php        # View all budgets
├── spending_chart.php         # Pie & bar charts
├── settings.php               # User settings & alert threshold
├── login.php                  # User login
├── register.php               # User registration
├── logout.php                 # Logout handler
├── db.php                     # Database connection
├── style.css                  # Global styles
├── ptr_db.sql                 # Database schema
└── README.md                  # This file
```

## 📤 CSV Bulk Import Format

Create a CSV file with the following format:

```csv
category_name,type,amount,date,note
Groceries,expense,500.00,2024-11-25,Weekly shopping
Salary,income,50000.00,2024-11-01,Monthly salary
Entertainment,expense,1500.00,2024-11-20,Movie and dinner
Utilities,expense,2000.00,2024-11-15,Electricity
```

**Fields:**
- `category_name`: Category name (string)
- `type`: Either "income" or "expense"
- `amount`: Transaction amount (decimal)
- `date`: Date in YYYY-MM-DD format
- `note`: Optional transaction note

Upload via "📥 Bulk Import from CSV" button in Add Transaction page.

## 🎨 UI Features

- **Responsive Design**: Works on desktop, tablet, and mobile
- **Color-Coded Budgets**:
  - 🔴 Red: 90% and above (Critical)
  - 🟠 Orange: At alert threshold (Alert)
  - 🟢 Green: Below threshold (On Track)
- **Interactive Charts**: Hover for details
- **Search & Filter**: Quick access to data
- **Professional UI**: Modern gradient sidebar, clean cards, smooth transitions

## 💡 Key Workflows

### Adding Transactions
1. Click "➕ Add Transaction" from sidebar
2. Enter transaction details or upload CSV
3. Click "✓ Add Transaction"

### Creating a Budget
1. Click "💡 Budgets" → "Set Budget"
2. Select category and period
3. Enter budget amount
4. Click "✓ Create Budget"

### Viewing Charts
1. Click "📊 Spending Chart" from sidebar
2. Select time period (week/month/custom)
3. Toggle between Pie Chart and Bar Chart
4. Hover on slices/bars for details

### Customizing Alerts
1. Click "⚙️ Settings"
2. Adjust alert threshold slider (1-100%)
3. See live preview of alert behavior
4. Click "💾 Save Threshold"

## 🔒 Security Features

- SQL injection protection (prepared statements)
- Session-based authentication
- User-scoped data isolation
- Input validation and sanitization

## 📊 Chart Features

### Pie Chart
- Shows percentage distribution across categories
- Interactive legend
- Hover tooltips with amounts and percentages

### Bar Chart
- Horizontal bars for easy comparison
- Sorted by spending amount
- Grid lines for reference
- Currency formatting (₹)

## 🎯 Future Enhancements

- Monthly recurring transactions
- Transaction tags and labels
- Budget sharing
- Mobile app
- Data export (PDF/Excel)
- Advanced reporting
- Expense forecasting
- Multi-currency support

## 📝 License

This project is open source and available for personal and commercial use.

---

**Version**: 1.0.0  
**Last Updated**: November 2025
