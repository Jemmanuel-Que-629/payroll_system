<?php
// Protect page for Accounting role only
require_once '../../app/middleware/auth.php';
protect_page(2);

require_once '../../app/config.php';
require_once '../../backend/payroll/unified_payroll_process.php';

// Create a PDO connection for the PayrollCalculator (it uses PDO-style APIs)
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    error_log('PDO connection failed: ' . $e->getMessage());
    die('Database connection error.');
}

// Determine payroll period (default: current month)
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t', strtotime($startDate));

$viewingText = date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll | Accounting</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
        .card { border-radius: 1rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.05); }
        .earnings-header { background-color: #d4edda; }
        .deductions-header { background-color: #f8d7da; }
        .amount-cell { white-space: nowrap; }
    </style>
</head>
<body>

<?php include '../../global/header.php'; ?>
<?php include '../../global/sidebar.php'; ?>

<div id="main-content">
    <div class="container-fluid">

        <!-- Page Title / Context -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Payroll</h4>
                <p class="text-muted small mb-0">Review payroll details for the selected period.</p>
            </div>
            <div class="text-end small text-muted">
                <span class="me-1">Period:</span>
                <strong><?php echo htmlspecialchars($viewingText); ?></strong>
            </div>
        </div>

        <!-- Payroll Table Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0 text-center" style="font-size: 1.5rem; font-weight: bold;">
                    <i class="material-icons align-middle me-2">payments</i>
                    Payroll For <?php echo htmlspecialchars($viewingText); ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="payrollTable" class="table table-striped table-bordered">
                        <thead>
                            <tr class="table-primary">
                                <th class="align-middle" rowspan="2">Name</th>
                                <th class="text-center align-middle bg-success text-white" colspan="10">Earnings</th>
                                <th class="text-center align-middle bg-danger text-white" colspan="11">Deductions</th>
                                <th class="align-middle text-center" rowspan="2">Net Salary</th>
                                <th class="align-middle text-center" rowspan="2">Actions</th>
                            </tr>
                            <tr>
                                <!-- Earnings sub-headers -->
                                <th class="earnings-header">REG HRS</th>
                                <th class="earnings-header">REG OT</th>
                                <th class="earnings-header">SUN/RD/SPCL. HOL.</th>
                                <th class="earnings-header">SPCL. HOL. OT</th>
                                <th class="earnings-header">LEGAL HOLIDAY</th>
                                <th class="earnings-header">NIGHT DIFF</th>
                                <th class="earnings-header">UNIFORM/OTHER ALLOWANCE</th>
                                <th class="earnings-header">CTP ALLOWANCE</th>
                                <th class="earnings-header">RETROACTIVE</th>
                                <th class="earnings-header font-weight-bold">GROSS PAY</th>
                                
                                <!-- Deductions sub-headers -->
                                <th class="deductions-header">TAX W/HELD</th>
                                <th class="deductions-header">SSS</th>
                                <th class="deductions-header">PHILHEALTH</th>
                                <th class="deductions-header">PAG-IBIG</th>
                                <th class="deductions-header">SSS LOAN</th>
                                <th class="deductions-header">PAG-IBIG LOAN</th>
                                <th class="deductions-header">LATE/UNDERTIME</th>
                                <th class="deductions-header">CASH ADVANCES</th>
                                <th class="deductions-header">CASH BOND</th>
                                <th class="deductions-header">OTHERS</th>
                                <th class="deductions-header font-weight-bold">TOTAL DEDUCTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        // Only get guards (existing logic; adjust as needed later)
                        $sql = "SELECT u.user_id, u.first_name, u.middle_name, u.last_name, \
                                CONCAT(u.first_name, ' ', \
                                CASE WHEN u.middle_name IS NOT NULL AND u.middle_name != '' \
                                    THEN CONCAT(UPPER(LEFT(u.middle_name, 1)), '. ') \
                                    ELSE '' END, \
                                u.last_name) AS name, r.role_name AS department\n+                                FROM users u\n+                                JOIN roles r ON u.role_id = r.role_id";

                        // Add location filter if specified
                        $selectedLocation = isset($_GET['location']) ? $_GET['location'] : '';
                        if (!empty($selectedLocation)) {
                            $sql .= " JOIN guard_locations gl ON u.user_id = gl.user_id AND gl.location_name = :location_name AND gl.is_active = 1";
                        }

                        $sql .= " WHERE r.role_name = 'Security Guard' AND u.status = 'Active'\n+                                  ORDER BY u.last_name ASC, u.first_name ASC";

                        $stmt = $pdo->prepare($sql);

                        // Bind location parameter if needed
                        if (!empty($selectedLocation)) {
                            $stmt->bindParam(':location_name', $selectedLocation);
                        }

                        $stmt->execute();
                        $calculator = new PayrollCalculator($pdo);

                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            // Check for attendance in the selected period
                            $attendance_check_sql = "SELECT COUNT(*) FROM attendance WHERE User_ID = :user_id AND DATE(time_in) BETWEEN :start_date AND :end_date";
                            $attendance_check_stmt = $pdo->prepare($attendance_check_sql);
                            $attendance_check_stmt->bindParam(':user_id', $row['user_id'], PDO::PARAM_INT);
                            $attendance_check_stmt->bindParam(':start_date', $startDate);
                            $attendance_check_stmt->bindParam(':end_date', $endDate);
                            $attendance_check_stmt->execute();
                            $attendance_count = $attendance_check_stmt->fetchColumn();

                            $payroll_data = $calculator->calculatePayroll(
                                $row['user_id'], 
                                $startDate, 
                                $endDate
                            );
                            
                            // Get saved cash advance from database
                            $cash_advance_sql = "SELECT Cash_Advances FROM payroll WHERE User_ID = :user_id AND Period_Start = :start_date AND Period_End = :end_date";
                            $cash_advance_stmt = $pdo->prepare($cash_advance_sql);
                            $cash_advance_stmt->bindParam(':user_id', $row['user_id'], PDO::PARAM_INT);
                            $cash_advance_stmt->bindParam(':start_date', $startDate);
                            $cash_advance_stmt->bindParam(':end_date', $endDate);
                            $cash_advance_stmt->execute();
                            $cash_advance_result = $cash_advance_stmt->fetch(PDO::FETCH_ASSOC);
                            $saved_cash_advance = $cash_advance_result ? $cash_advance_result['Cash_Advances'] : 0;
                            
                            echo "<tr>";
                            echo "<td class='employee-name'>" . htmlspecialchars($row['name']) . "</td>";
                            
                            // If no attendance, display all columns as ₱0.00 (and 0.00 for input)
                            if ($attendance_count == 0) {
                                for ($i = 0; $i < 10; $i++) {
                                    echo "<td class='amount-cell'>₱0.00</td>";
                                }
                                for ($i = 0; $i < 7; $i++) {
                                    echo "<td class='amount-cell'>₱0.00</td>";
                                }
                                echo "<td><input type='number' class='form-control cash-advance-input' data-user-id='" . $row['user_id'] . "' value='" . number_format($saved_cash_advance, 2, '.', '') . "' min='0' max='1000' step='0.01'></td>";
                                if (!empty($payroll_data['cash_bond_limit_reached']) && $payroll_data['cash_bond_limit_reached']) {
                                    echo "<td class='amount-cell'>₱0.00 <span class='badge bg-success'>Limit Reached</span></td>";
                                } else {
                                    echo "<td class='amount-cell'>₱0.00</td>";
                                }
                                echo "<td class='amount-cell'>₱0.00</td>"; // Others
                                echo "<td class='amount-cell total-deductions'>₱0.00</td>";
                                echo "<td class='amount-cell net-pay'>₱0.00</td>";
                            } else if (empty($payroll_data['gross_pay']) || $payroll_data['gross_pay'] == 0 || empty($payroll_data['net_pay']) || $payroll_data['net_pay'] == 0) {
                                // If gross pay or net pay is empty or zero, display all columns as ₱0.00 (and 0.00 for input)
                                for ($i = 0; $i < 10; $i++) {
                                    echo "<td class='amount-cell'>₱0.00</td>";
                                }
                                for ($i = 0; $i < 7; $i++) {
                                    echo "<td class='amount-cell'>₱0.00</td>";
                                }
                                echo "<td><input type='number' class='form-control cash-advance-input' data-user-id='" . $row['user_id'] . "' value='" . number_format($saved_cash_advance, 2, '.', '') . "' min='0' max='1000' step='0.01'></td>";
                                if (!empty($payroll_data['cash_bond_limit_reached']) && $payroll_data['cash_bond_limit_reached']) {
                                    echo "<td class='amount-cell'>₱0.00 <span class='badge bg-success'>Limit Reached</span></td>";
                                } else {
                                    echo "<td class='amount-cell'>₱0.00</td>";
                                }
                                echo "<td class='amount-cell'>₱0.00</td>"; // Others
                                echo "<td class='amount-cell total-deductions'>₱0.00</td>";
                                echo "<td class='amount-cell net-pay'>₱0.00</td>";
                            } else {
                                // Earnings columns
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['regular_hours_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['ot_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['special_holiday_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['special_holiday_ot_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['legal_holiday_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['night_diff_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['uniform_allowance'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['ctp_allowance'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['retroactive_pay'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell gross-pay'>₱" . number_format($payroll_data['gross_pay'] ?? 0, 2) . "</td>";
                                
                                // Deductions columns
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['tax'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['sss'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['philhealth'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['pagibig'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['sss_loan'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['pagibig_loan'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['late_undertime'] ?? 0, 2) . "</td>";
                                echo "<td><input type='number' class='form-control cash-advance-input' data-user-id='" . $row['user_id'] . "' value='" . number_format($saved_cash_advance, 2, '.', '') . "' min='0' max='1000' step='0.01'></td>";
                                
                                if (!empty($payroll_data['cash_bond_limit_reached']) && $payroll_data['cash_bond_limit_reached']) {
                                    echo "<td class='amount-cell'>₱0.00 <span class='badge bg-success'>Limit Reached</span></td>";
                                } else {
                                    echo "<td class='amount-cell'>₱" . number_format($payroll_data['cash_bond'] ?? 0, 2) . "</td>";
                                }
                                
                                echo "<td class='amount-cell'>₱" . number_format($payroll_data['other_deductions'] ?? 0, 2) . "</td>";
                                echo "<td class='amount-cell total-deductions'>₱" . number_format($payroll_data['total_deductions'] ?? 0, 2) . "</td>";
                                
                                // Total Net Salary
                                echo "<td class='amount-cell net-pay fw-bold'>₱" . number_format($payroll_data['net_pay'] ?? 0, 2) . "</td>";
                            }
                            
                            // Actions column with improved payslip button
                            echo "<td class='text-center'>
                                <button class='btn btn-success btn-sm payslip-btn' data-user-id='" . $row['user_id'] . "'>
                                    <i class='material-icons align-middle fs-6'>description</i> Payslip
                                </button>
                            </td>";
                            echo "</tr>";
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
