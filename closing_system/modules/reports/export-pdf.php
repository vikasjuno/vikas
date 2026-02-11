<?php
// FILE LOCATION: modules/reports/print-report.php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Build filters
$where_conditions = [];
$params = [];
$types = '';

if (isset($_GET['month_id']) && $_GET['month_id'] !== '') {
    $where_conditions[] = "be.month_id = ?";
    $params[] = (int)$_GET['month_id'];
    $types .= 'i';
}

if (isset($_GET['week_id']) && $_GET['week_id'] !== '') {
    $where_conditions[] = "be.week_id = ?";
    $params[] = (int)$_GET['week_id'];
    $types .= 'i';
}

if (isset($_GET['branch_id']) && $_GET['branch_id'] !== '') {
    $where_conditions[] = "be.branch_id = ?";
    $params[] = (int)$_GET['branch_id'];
    $types .= 'i';
}

if (isset($_GET['status']) && $_GET['status'] !== '') {
    $status_value = $_GET['status'] === 'increased' ? 1 : 0;
    $where_conditions[] = "be.is_increased = ?";
    $params[] = $status_value;
    $types .= 'i';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$query = "SELECT be.*, 
          fm.month_year, 
          w.week_label, 
          b.branch_name, b.branch_code,
          u.full_name as created_by_name
          FROM balance_entries be
          LEFT JOIN financial_months fm ON be.month_id = fm.id
          LEFT JOIN weeks w ON be.week_id = w.id
          LEFT JOIN branches b ON be.branch_id = b.id
          LEFT JOIN users u ON be.created_by = u.id
          $where_clause
          ORDER BY be.entry_date DESC, be.id DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $entries = $stmt->get_result();
} else {
    $entries = $conn->query($query);
}

// Calculate totals
$total_last_balance = 0;
$total_current_balance = 0;
$total_entries = 0;
$total_increased = 0;
$total_decreased = 0;

$data_array = [];
if ($entries && $entries->num_rows > 0) {
    while($row = $entries->fetch_assoc()) {
        $data_array[] = $row;
        $total_last_balance += $row['last_month_balance'];
        $total_current_balance += $row['current_month_total'];
        $total_entries++;
        if ($row['is_increased']) {
            $total_increased++;
        } else {
            $total_decreased++;
        }
    }
}

$total_difference = $total_current_balance - $total_last_balance;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Balance Report - Print</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.3;
            color: #000;
        }
        
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
        }
        
        .header h1 {
            margin: 0 0 5px 0;
            font-size: 22px;
            color: #000;
        }
        
        .header p {
            margin: 3px 0;
            font-size: 10px;
        }
        
        .summary-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            gap: 10px;
        }
        
        .summary-box {
            flex: 1;
            border: 2px solid #000;
            padding: 8px;
            text-align: center;
        }
        
        .summary-box h3 {
            font-size: 9px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .summary-box .value {
            font-size: 16px;
            font-weight: bold;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: left;
        }
        
        th {
            background-color: #333;
            color: white;
            font-weight: bold;
            font-size: 9px;
            text-align: center;
        }
        
        td {
            font-size: 9px;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .total-row {
            background-color: #e0e0e0;
            font-weight: bold;
        }
        
        .status-increased {
            color: #22c55e;
            font-weight: bold;
        }
        
        .status-decreased {
            color: #ef4444;
            font-weight: bold;
        }
        
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            border-top: 1px solid #000;
            padding-top: 10px;
        }
        
        .no-print {
            margin: 20px 0;
            text-align: center;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 10px 30px; font-size: 16px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
            🖨️ Print / Save as PDF
        </button>
        <button onclick="window.close()" style="padding: 10px 30px; font-size: 16px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            ✖ Close
        </button>
    </div>

    <div class="header">
        <h1>BALANCE ENTRIES REPORT</h1>
        <p><strong>Generated on:</strong> <?php echo date('d M Y h:i A'); ?></p>
        <?php if (!empty($where_conditions)): ?>
            <p style="font-size: 9px;">
                <strong>Filters Applied:</strong>
                <?php
                $filters = [];
                if (isset($_GET['month_id']) && $_GET['month_id'] !== '') {
                    $month_result = $conn->query("SELECT month_year FROM financial_months WHERE id = " . (int)$_GET['month_id']);
                    if ($month_result && $month_result->num_rows > 0) {
                        $filters[] = "Month: " . $month_result->fetch_assoc()['month_year'];
                    }
                }
                if (isset($_GET['week_id']) && $_GET['week_id'] !== '') {
                    $week_result = $conn->query("SELECT week_label FROM weeks WHERE id = " . (int)$_GET['week_id']);
                    if ($week_result && $week_result->num_rows > 0) {
                        $filters[] = "Week: " . $week_result->fetch_assoc()['week_label'];
                    }
                }
                if (isset($_GET['branch_id']) && $_GET['branch_id'] !== '') {
                    $branch_result = $conn->query("SELECT branch_name FROM branches WHERE id = " . (int)$_GET['branch_id']);
                    if ($branch_result && $branch_result->num_rows > 0) {
                        $filters[] = "Branch: " . $branch_result->fetch_assoc()['branch_name'];
                    }
                }
                if (isset($_GET['status']) && $_GET['status'] !== '') {
                    $filters[] = "Status: " . ucfirst($_GET['status']);
                }
                echo implode(' | ', $filters);
                ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="summary-section">
        <div class="summary-box">
            <h3>Total Entries</h3>
            <div class="value"><?php echo $total_entries; ?></div>
        </div>
        <div class="summary-box">
            <h3>Last Balance</h3>
            <div class="value">₹<?php echo number_format($total_last_balance, 2); ?></div>
        </div>
        <div class="summary-box">
            <h3>Current Balance</h3>
            <div class="value">₹<?php echo number_format($total_current_balance, 2); ?></div>
        </div>
        <div class="summary-box">
            <h3>Net Difference</h3>
            <div class="value <?php echo $total_difference >= 0 ? 'status-increased' : 'status-decreased'; ?>">
                <?php echo $total_difference >= 0 ? '↑' : '↓'; ?> ₹<?php echo number_format(abs($total_difference), 2); ?>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 3%;">S.No</th>
                <th style="width: 4%;">ID</th>
                <th style="width: 8%;">Date</th>
                <th style="width: 10%;">Month</th>
                <th style="width: 7%;">Week</th>
                <th style="width: 15%;">Branch</th>
                <th style="width: 12%;">Last Balance</th>
                <th style="width: 12%;">Current Total</th>
                <th style="width: 12%;">Difference</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 9%;">Created By</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($data_array)): ?>
                <?php 
                $sno = 1;
                foreach ($data_array as $row): 
                ?>
                    <tr>
                        <td class="text-center"><?php echo $sno++; ?></td>
                        <td class="text-center"><strong>#<?php echo $row['id']; ?></strong></td>
                        <td><?php echo date('d-M-Y', strtotime($row['entry_date'])); ?></td>
                        <td><?php echo $row['month_year']; ?></td>
                        <td><?php echo $row['week_label']; ?></td>
                        <td><strong><?php echo $row['branch_code']; ?></strong> - <?php echo $row['branch_name']; ?></td>
                        <td class="text-right">₹<?php echo number_format($row['last_month_balance'], 2); ?></td>
                        <td class="text-right">₹<?php echo number_format($row['current_month_total'], 2); ?></td>
                        <td class="text-right <?php echo $row['is_increased'] ? 'status-increased' : 'status-decreased'; ?>">
                            ₹<?php echo number_format($row['difference'], 2); ?>
                        </td>
                        <td class="text-center"><?php echo $row['is_increased'] ? 'Increased ↑' : 'Decreased ↓'; ?></td>
                        <td><?php echo $row['created_by_name']; ?></td>
                    </tr>
                <?php endforeach; ?>
                
                <tr class="total-row">
                    <td colspan="6" class="text-right"><strong>GRAND TOTAL:</strong></td>
                    <td class="text-right"><strong>₹<?php echo number_format($total_last_balance, 2); ?></strong></td>
                    <td class="text-right"><strong>₹<?php echo number_format($total_current_balance, 2); ?></strong></td>
                    <td class="text-right"><strong>₹<?php echo number_format(abs($total_difference), 2); ?></strong></td>
                    <td colspan="2" class="text-center"><strong><?php echo $total_entries; ?> Entries</strong></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="11" class="text-center" style="padding: 20px;">No data found for the selected filters</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p><strong>Status Summary:</strong> Increased: <?php echo $total_increased; ?> (<?php echo $total_entries > 0 ? round(($total_increased/$total_entries)*100, 1) : 0; ?>%) | Decreased: <?php echo $total_decreased; ?> (<?php echo $total_entries > 0 ? round(($total_decreased/$total_entries)*100, 1) : 0; ?>%)</p>
        <p style="margin-top: 5px;">This is a computer-generated report | Generated by: <?php echo $_SESSION['username'] ?? 'System User'; ?></p>
    </div>

    <script>
        // Auto-print on page load (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
<?php
$conn->close();
?>