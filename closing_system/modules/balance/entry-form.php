<?php
// FILE LOCATION: modules/balance/entry-form.php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$last_month_balance = 0;
$branch_name = '';
$last_entry_date = '';
$last_entry_month = '';
$last_entry_week = '';

$selected_branch_id = isset($_GET['branch_id']) ? intval($_GET['branch_id']) : 0;

if ($selected_branch_id > 0) {

    // Branch name
    $branch_sql = $conn->prepare("SELECT branch_name FROM branches WHERE id = ?");
    $branch_sql->bind_param("i", $selected_branch_id);
    $branch_sql->execute();
    $branch_result = $branch_sql->get_result();
    if ($branch_row = $branch_result->fetch_assoc()) {
        $branch_name = $branch_row['branch_name'];
    }

    // LAST ENTRY (Month + Week included)
    $sql = "
        SELECT 
            be.current_month_total,
            be.entry_date,
            fm.month_year,
            CONCAT(w.week_label, ' (', w.week_name, ')') AS week_name
        FROM balance_entries be
        LEFT JOIN financial_months fm ON fm.id = be.month_id
        LEFT JOIN weeks w ON w.id = be.week_id
        WHERE be.branch_id = ?
        ORDER BY be.entry_date DESC, be.id DESC
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_branch_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $last_month_balance = $row['current_month_total'];
        $last_entry_date = $row['entry_date'];
        $last_entry_month = $row['month_year'];
        $last_entry_week = $row['week_name'];
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="page-header d-flex justify-content-between align-items-center mb-3">
        <h4><i class="bi bi-plus-circle"></i> New Balance Entry</h4>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="save-entry.php" id="entryForm">
                <div class="row">

                    <!-- Month -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Select Month *</label>
                        <select class="form-select" name="month_id" id="month_id" required>
                            <option value="">Choose Month</option>
                            <?php
                            $months = $conn->query("SELECT * FROM financial_months WHERE status='open' ORDER BY year DESC, month_number DESC");
                            while($m = $months->fetch_assoc()):
                            ?>
                                <option value="<?= $m['id']; ?>">
                                    <?= $m['month_year']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Week -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Select Week *</label>
                        <select class="form-select" name="week_id" id="week_id" required>
                            <option value="">Choose Week</option>
                        </select>
                    </div>

                    <!-- Branch -->
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Select Branch *</label>
                        <select class="form-select" name="branch_id" id="branch_id" required onchange="loadPreviousData()">
                            <option value="">Choose Branch</option>
                            <?php
                            $branches = $conn->query("SELECT * FROM branches WHERE status='active' ORDER BY branch_name");
                            while($br = $branches->fetch_assoc()):
                                $selected = ($selected_branch_id == $br['id']) ? 'selected' : '';
                            ?>
                                <option value="<?= $br['id']; ?>" <?= $selected; ?>>
                                    <?= $br['branch_code'].' - '.$br['branch_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Entry Date -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Entry Date *</label>
                        <input type="date" class="form-control" name="entry_date"
                               value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <!-- Last Balance -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Month Balance *</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" class="form-control"
                                   value="<?= $last_month_balance; ?>" readonly>
                        </div>
                    </div>

                    <!-- 🔥 COMMERCIAL SUMMARY (IMPLANTED) -->
                    <?php if ($selected_branch_id > 0 && $last_month_balance > 0): ?>
                    <div class="col-md-12 mb-3">
                        <div class="card border-0 bg-light">
                            <div class="card-body py-2">

                                <!-- Line 1 -->
                                <div class="d-flex justify-content-between flex-wrap">
                                    <div class="fw-semibold">
                                        <?= htmlspecialchars($branch_name); ?>
                                    </div>
                                    <div class="fw-bold text-success">
                                        ₹<?= number_format($last_month_balance, 2); ?>
                                        <span class="text-muted fw-normal small">(Last Balance)</span>
                                    </div>
                                </div>

                                <!-- Line 2 -->
                                <div class="text-muted small mt-1 d-flex flex-wrap gap-3">
                                    <span>Entry: <?= date('d M Y', strtotime($last_entry_date)); ?></span>
                                    <span>Month: <?= $last_entry_month; ?></span>
                                    <span>Week: <?= $last_entry_week; ?></span>
                                </div>

                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-12"><hr></div>

                    <!-- Current Month -->
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Current Month Total *</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">₹</span>
                            <input type="number" step="0.01"
                                   class="form-control"
                                   name="current_month_total"
                                   required>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes"></textarea>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-save"></i> Save Entry
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('month_id').addEventListener('change', function() {
    const monthId = this.value;
    const weekSelect = document.getElementById('week_id');
    weekSelect.innerHTML = '<option value="">Loading...</option>';

    if (monthId) {
        fetch(`../../api/get-weeks.php?month_id=${monthId}`)
            .then(res => res.json())
            .then(data => {
                weekSelect.innerHTML = '<option value="">Choose Week</option>';
                data.forEach(w => {
                    weekSelect.innerHTML += `<option value="${w.id}">
                        ${w.week_label} - ${w.week_name}
                    </option>`;
                });
            });
    }
});

function loadPreviousData() {
    const branchId = document.getElementById('branch_id').value;
    if (branchId) {
        window.location.href = `?branch_id=` + branchId;
    }
}
</script>

<?php
$conn->close();
require_once __DIR__ . '/../../includes/footer.php';
?>
