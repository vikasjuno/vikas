<?php
/**
 * Common Functions for Closing System
 */

// Format currency
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

// Format date
function formatDate($date, $format = 'd-m-Y') {
    if (empty($date) || $date == '0000-00-00') return '-';
    return date($format, strtotime($date));
}

// Get month name by number
function getMonthName($month_number) {
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
    return $months[$month_number] ?? 'Unknown';
}

// Calculate difference color
function getDifferenceColor($difference) {
    if ($difference > 0) {
        return 'success'; // green
    } elseif ($difference < 0) {
        return 'danger'; // red
    } else {
        return 'secondary'; // gray
    }
}

// Get difference icon
function getDifferenceIcon($difference) {
    if ($difference > 0) {
        return '<i class="fas fa-arrow-up text-success"></i>';
    } elseif ($difference < 0) {
        return '<i class="fas fa-arrow-down text-danger"></i>';
    } else {
        return '<i class="fas fa-minus text-secondary"></i>';
    }
}

// Calculate percentage
function calculatePercentage($part, $total) {
    if ($total == 0) return 0;
    return round(($part / $total) * 100, 2);
}

// Get branch name by ID
function getBranchName($conn, $branch_id) {
    $sql = "SELECT city_name FROM branches WHERE id = $branch_id";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['city_name'];
    }
    return 'Unknown Branch';
}

// Get month name by ID
function getMonthNameById($conn, $month_id) {
    $sql = "SELECT month_year FROM financial_months WHERE id = $month_id";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['month_year'];
    }
    return 'Unknown Month';
}

// Get week label by ID
function getWeekLabel($conn, $week_id) {
    $sql = "SELECT week_label FROM weeks WHERE id = $week_id";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['week_label'];
    }
    return 'Unknown Week';
}

// Generate random color
function getRandomColor() {
    $colors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
    return $colors[array_rand($colors)];
}

// Sanitize input
function sanitizeInput($input) {
    global $conn;
    if (!$conn) {
        $conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
    }
    return $conn->real_escape_string(trim($input));
}

// Check if month is closed
function isMonthClosed($conn, $month_id) {
    $sql = "SELECT status FROM financial_months WHERE id = $month_id";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['status'] == 'closed';
    }
    return false;
}

// Get current financial month
function getCurrentFinancialMonth($conn) {
    $current_month = date('n');
    $current_year = date('Y');
    
    $sql = "SELECT * FROM financial_months 
            WHERE month_number = $current_month 
            AND year = $current_year 
            AND status = 'open' 
            LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Generate weeks for a month
function generateWeeksForMonth($month_id, $start_date, $end_date, $conn) {
    $weeks = [];
    $current = $start_date;
    $week_number = 1;
    
    while ($current <= $end_date) {
        $week_start = $current;
        $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
        
        if ($week_end > $end_date) {
            $week_end = $end_date;
        }
        
        $weeks[] = [
            'week_number' => $week_number,
            'start_date' => $week_start,
            'end_date' => $week_end,
            'label' => "Week $week_number"
        ];
        
        $current = date('Y-m-d', strtotime($week_end . ' +1 day'));
        $week_number++;
    }
    
    return $weeks;
}

// Get total for branch in month
function getBranchTotalForMonth($conn, $branch_id, $month_id) {
    $sql = "SELECT SUM(current_month_total) as total 
            FROM balance_entries 
            WHERE branch_id = $branch_id 
            AND month_id = $month_id";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }
    return 0;
}

// Get all branch totals for month
function getAllBranchTotals($conn, $month_id) {
    $sql = "SELECT b.branch_id, br.city_name, SUM(b.current_month_total) as total
            FROM balance_entries b
            JOIN branches br ON b.branch_id = br.id
            WHERE b.month_id = $month_id
            GROUP BY b.branch_id
            ORDER BY total DESC";
    $result = $conn->query($sql);
    
    $totals = [];
    while($row = $result->fetch_assoc()) {
        $totals[] = $row;
    }
    return $totals;
}

// Export data to array for Excel
function prepareDataForExport($conn, $month_id) {
    $data = [];
    
    // Get all entries for the month
    $sql = "SELECT b.*, m.month_year, w.week_label, br.city_name, br.branch_code
            FROM balance_entries b
            JOIN financial_months m ON b.month_id = m.id
            JOIN weeks w ON b.week_id = w.id
            JOIN branches br ON b.branch_id = br.id
            WHERE b.month_id = $month_id
            ORDER BY br.city_name, w.week_number";
    
    $result = $conn->query($sql);
    
    while($row = $result->fetch_assoc()) {
        $data[] = [
            'Branch Code' => $row['branch_code'],
            'City Name' => $row['city_name'],
            'Month' => $row['month_year'],
            'Week' => $row['week_label'],
            'Last Month Balance' => $row['last_month_balance'],
            'Branch 1' => $row['branch1_amount'],
            'Branch 2' => $row['branch2_amount'],
            'Branch 3' => $row['branch3_amount'],
            'Total This Month' => $row['current_month_total'],
            'Difference' => $row['difference'],
            'Status' => $row['is_increased'] ? 'Increased' : 'Decreased',
            'Next Month Balance' => $row['next_month_balance']
        ];
    }
    
    return $data;
}

// Send JSON response
function jsonResponse($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

// Redirect with message
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit();
}

// Show flash message
function showFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        
        echo "<div class='alert alert-$type alert-dismissible fade show'>";
        echo $message;
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}
?>