<?php
// FILE LOCATION: modules/reports/export-excel.php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Build filters (SAME AS INDEX.PHP)
$where_conditions = [];
$params = [];
$types = '';

if (isset($_GET['month_id']) && !empty($_GET['month_id'])) {
    $where_conditions[] = "be.month_id = ?";
    $params[] = (int)$_GET['month_id'];
    $types .= 'i';
}

if (isset($_GET['week_id']) && !empty($_GET['week_id'])) {
    $where_conditions[] = "be.week_id = ?";
    $params[] = (int)$_GET['week_id'];
    $types .= 'i';
}

if (isset($_GET['branch_ids']) && is_array($_GET['branch_ids']) && count($_GET['branch_ids']) > 0) {
    $branch_placeholders = str_repeat('?,', count($_GET['branch_ids']) - 1) . '?';
    $where_conditions[] = "be.branch_id IN ($branch_placeholders)";
    foreach ($_GET['branch_ids'] as $bid) {
        $params[] = (int)$bid;
        $types .= 'i';
    }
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
          b.branch_name, b.branch_code, b.city_name,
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

$data_array = [];
if ($entries && $entries->num_rows > 0) {
    while($row = $entries->fetch_assoc()) {
        $data_array[] = $row;
        $total_last_balance += $row['last_month_balance'];
        $total_current_balance += $row['current_month_total'];
        $total_entries++;
    }
}

$total_difference = $total_current_balance - $total_last_balance;

// Set headers for Excel download
$filename = "Balance_Report_" . date('Y-m-d_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <style>
        table { border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px; }
        th { background-color: #4CAF50; color: white; font-weight: bold; }
        .header { background-color: #f2f2f2; font-weight: bold; padding: 10px; }
        .summary { background-color: #e3f2fd; font-weight: bold; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table border="1">
        <tr>
            <td colspan="14" class="header" style="text-align:center; font-size: 16px;">
                <b>Balance Entries Report</b><br>
                Generated: <?php echo date('d M Y h:i A'); ?>
            </td>
        </tr>
        <?php if (!empty($where_conditions)): ?>
        <tr>
            <td colspan="14" style="text-align:center;">
                <b>Applied Filters:</b>
                <?php
                $filters = [];
                if (isset($_GET['month_id']) && !empty($_GET['month_id'])) {
                    $month_result = $conn->query("SELECT month_year FROM financial_months WHERE id = " . (int)$_GET['month_id']);
                    if ($month_result && $month_result->num_rows > 0) {
                        $filters[] = "Month: " . $month_result->fetch_assoc()['month_year'];
                    }
                }
                if (isset($_GET['week_id']) && !empty($_GET['week_id'])) {
                    $week_result = $conn->query("SELECT week_label FROM weeks WHERE id = " . (int)$_GET['week_id']);
                    if ($week_result && $week_result->num_rows > 0) {
                        $filters[] = "Week: " . $week_result->fetch_assoc()['week_label'];
                    }
                }
                if (isset($_GET['branch_ids']) && is_array($_GET['branch_ids']) && count($_GET['branch_ids']) > 0) {
                    $filters[] = "Branches: " . count($_GET['branch_ids']) . " selected";
                }
                if (isset($_GET['status']) && !empty($_GET['status'])) {
                    $filters[] = "Status: " . ucfirst($_GET['status']);
                }
                echo !empty($filters) ? implode(' | ', $filters) : 'No filters applied';
                ?>
            </td>
        </tr>
        <?php endif; ?>
        <tr><td colspan="14">&nbsp;</td></tr>
        <tr style="background-color: #4a5568; color: white;">
            <th>S.No</th>
            <th>Entry ID</th>
            <th>Entry Date</th>
            <th>Month</th>
            <th>Week</th>
            <th>City</th>
            <th>Branch Code</th>
            <th>Branch Name</th>
            <th>Last Month Balance</th>
            <th>Current Month Total</th>
            <th>Difference</th>
            <th>Status</th>
            <th>Created By</th>
            <th>Created At</th>
        </tr>
        <?php if (!empty($data_array)): ?>
            <?php 
            $sno = 1;
            foreach ($data_array as $row): 
            ?>
                <tr>
                    <td style="text-align:center;"><?php echo $sno++; ?></td>
                    <td style="text-align:center;"><?php echo $row['id']; ?></td>
                    <td><?php echo date('d-M-Y', strtotime($row['entry_date'])); ?></td>
                    <td><?php echo $row['month_year']; ?></td>
                    <td><?php echo $row['week_label']; ?></td>
                    <td><?php echo $row['city_name']; ?></td>
                    <td style="text-align:center;"><?php echo $row['branch_code']; ?></td>
                    <td><?php echo $row['branch_name']; ?></td>
                    <td class="text-right"><?php echo number_format($row['last_month_balance'], 2); ?></td>
                    <td class="text-right"><?php echo number_format($row['current_month_total'], 2); ?></td>
                    <td class="text-right"><?php echo number_format($row['difference'], 2); ?></td>
                    <td style="text-align:center;"><?php echo $row['is_increased'] ? 'Increased' : 'Decreased'; ?></td>
                    <td><?php echo $row['created_by_name']; ?></td>
                    <td><?php echo date('d-M-Y h:i A', strtotime($row['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            
            <tr class="summary">
                <td colspan="8" style="text-align:right; font-weight:bold;">GRAND TOTAL:</td>
                <td class="text-right" style="font-weight:bold;"><?php echo number_format($total_last_balance, 2); ?></td>
                <td class="text-right" style="font-weight:bold;"><?php echo number_format($total_current_balance, 2); ?></td>
                <td class="text-right" style="font-weight:bold;"><?php echo number_format(abs($total_difference), 2); ?></td>
                <td colspan="3" style="text-align:center; font-weight:bold;"><?php echo $total_entries; ?> Entries</td>
            </tr>
            
            <tr><td colspan="14">&nbsp;</td></tr>
            
            <tr class="summary">
                <td colspan="7" style="font-weight:bold;">SUMMARY</td>
                <td colspan="7">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="7">Total Entries:</td>
                <td colspan="7" style="font-weight:bold;"><?php echo $total_entries; ?></td>
            </tr>
            <tr>
                <td colspan="7">Total Last Balance:</td>
                <td colspan="7" style="font-weight:bold;">₹<?php echo number_format($total_last_balance, 2); ?></td>
            </tr>
            <tr>
                <td colspan="7">Total Current Balance:</td>
                <td colspan="7" style="font-weight:bold;">₹<?php echo number_format($total_current_balance, 2); ?></td>
            </tr>
            <tr>
                <td colspan="7">Net Difference:</td>
                <td colspan="7" style="font-weight:bold;">₹<?php echo number_format(abs($total_difference), 2); ?> (<?php echo $total_difference >= 0 ? 'Increased' : 'Decreased'; ?>)</td>
            </tr>
        <?php else: ?>
            <tr>
                <td colspan="14" style="text-align:center;">No data found with applied filters</td>
            </tr>
        <?php endif; ?>
    </table>
</body>
</html>
<?php
$conn->close();
exit();
?>