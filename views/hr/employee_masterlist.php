<?php
// Protect this page (via config.php which loads auth) and load DB config
require_once __DIR__ . '/../../app/config.php';
protect_page(1);

// Fetch employees (masterlist) with their default location
$employees = [];
$types = [];

$sql = "SELECT e.*, lr.location_name
        FROM employees e
        LEFT JOIN location_rates lr ON e.location_rate_id = lr.location_rate_id
        WHERE e.is_archived = 0
        ORDER BY e.employee_id";

if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
        if (!empty($row['employee_type'])) {
            $types[$row['employee_type']] = true; // collect distinct types for filter dropdown
        }
    }
    $result->free();
}

// Fetch active locations for Default Location dropdown in the employee modal
$locationRates = [];
$locSql = "SELECT location_rate_id, location_name, daily_rate FROM location_rates WHERE is_archived = 0 ORDER BY location_name";
if ($locResult = $conn->query($locSql)) {
    while ($loc = $locResult->fetch_assoc()) {
        $locationRates[] = $loc;
    }
    $locResult->free();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Masterlist | HR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .page-title { font-weight: 600; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../global/header.php'; ?>
<?php include __DIR__ . '/../../global/sidebar.php'; ?>

<div id="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="page-title mb-0">Employee Masterlist</h4>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-danger btn-sm" id="btnArchiveAll">
                    <i class="fa-solid fa-box-archive me-1"></i> Archive All
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="btnBulkImport">
                    <i class="fa-solid fa-file-import me-1"></i> Bulk Import
                </button>
                <button type="button" class="btn btn-success btn-sm" id="btnAddEmployee">
                    <i class="fa-solid fa-user-plus me-1"></i> Add Employee
                </button>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="typeFilter" class="form-label small text-muted">Filter by Employee Type</label>
                        <select id="typeFilter" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <?php foreach (array_keys($types) as $typeName): ?>
                                <option value="<?= htmlspecialchars($typeName) ?>"><?= htmlspecialchars($typeName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="employeesTable" class="table table-striped table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Employee Code</th>
                                <th>Full Name</th>
                                <th>Type</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th style="width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                                <?php
                                    $fullName = $emp['full_name'] ?? trim(($emp['first_name'] ?? '') . ' ' . ($emp['middle_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                                ?>
                                <tr data-employee-id="<?= htmlspecialchars($emp['employee_id']) ?>">
                                    <td><?= htmlspecialchars($emp['employee_code']) ?></td>
                                    <td><?= htmlspecialchars($fullName) ?></td>
                                    <td><?= htmlspecialchars($emp['employee_type']) ?></td>
                                    <td><?= htmlspecialchars($emp['location_name'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($emp['status'] ?? '') ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit me-1">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-warning btn-archive me-1">
                                            <i class="fa-solid fa-box-archive"></i> Archive
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php include __DIR__ . '/../modals/employee_modals.php'; ?>

<!-- Bulk Import Modal -->
<div class="modal fade" id="employeeImportModal" tabindex="-1" aria-labelledby="employeeImportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="employeeImportModalLabel">Bulk Import Employees</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
                <form id="employeeImportForm" enctype="multipart/form-data" action="import" method="post">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="employee_file" class="form-label">CSV File</label>
                        <input type="file" class="form-control" id="employee_file" name="employee_file" accept=".csv" required>
                        <div class="form-text" style="color: red;">
                            Use the template below. Import is all-or-nothing: if any row fails, nothing is saved.
                        </div>
                        <div class="mt-2">
                            <a href="../../uploads/employee_import_template.csv" class="btn btn-outline-primary btn-sm" download>
                                <i class="fa-solid fa-download me-1"></i>
                                Download template (with sample row)
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(function () {
        const table = $('#employeesTable').DataTable({
            pageLength: 10,
            order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: 5 }
            ]
        });

        $('#typeFilter').on('change', function () {
            const value = this.value;
            if (value) {
                table.column(2).search('^' + value + '$', true, false).draw();
            } else {
                table.column(2).search('').draw();
            }
        });

        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        const EMPLOYEE_DRAFT_KEY = 'employeeFormDraft';

        function postEmployeeAction(payload) {
            return $.post('../../backend/employee/unified_employee_process.php', payload, null, 'json');
        }

        $('#employeesTable').on('click', '.btn-delete', function () {
            // Hard delete not exposed in UI anymore
        });

        $('#employeesTable').on('click', '.btn-archive', function () {
            const row = $(this).closest('tr');
            const employeeId = row.data('employee-id');
            if (!employeeId) return;

            Swal.fire({
                icon: 'question',
                title: 'Archive employee?',
                text: 'You can restore archived employees later.',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, archive',
            }).then((result) => {
                if (!result.isConfirmed) return;

                postEmployeeAction({ action: 'archive', employee_id: employeeId })
                    .done(function (resp) {
                        if (resp && resp.success) {
                            table.row(row).remove().draw();
                            Toast.fire({ icon: 'success', title: resp.message || 'Employee archived' });
                        } else {
                            Swal.fire('Error', resp.message || 'Failed to archive employee.', 'error');
                        }
                    })
                    .fail(function () {
                        Swal.fire('Error', 'Server error while archiving employee.', 'error');
                    });
            });
        });

        // Multi-step form helpers for Add/Edit Employee
        const totalEmployeeSteps = 3;

        function showEmployeeStep(step) {
            $('.employee-step').addClass('d-none');
            $('#employee_step_' + step).removeClass('d-none');

            $('#employeePrevStep').prop('disabled', step === 1);
            if (step === totalEmployeeSteps) {
                $('#employeeNextStep').addClass('d-none');
                $('#employeeSaveBtn').removeClass('d-none');
            } else {
                $('#employeeNextStep').removeClass('d-none');
                $('#employeeSaveBtn').addClass('d-none');
            }

            let label = '';
            if (step === 1) label = 'Step 1 of 3: Basic Information';
            if (step === 2) label = 'Step 2 of 3: Job & Contact';
            if (step === 3) label = 'Step 3 of 3: Personal & Government IDs';
            $('#employeeStepLabel').text(label);
        }

        let currentEmployeeStep = 1;

        function resetEmployeeSteps() {
            currentEmployeeStep = 1;
            showEmployeeStep(currentEmployeeStep);
        }

        function updateBaseRateFromTypeAndLocation() {
            const type = $('#employee_type').val();
            const $selectedLocation = $('#location_rate_id').find('option:selected');
            const dailyRate = $selectedLocation.data('daily-rate');

            if (type === 'GUARD' || type === 'OIC') {
                if (dailyRate !== undefined && dailyRate !== null && dailyRate !== '') {
                    $('#base_rate').val(dailyRate);
                } else {
                    $('#base_rate').val('');
                }
                $('#base_rate').prop('readonly', true).addClass('bg-light');
            } else {
                $('#base_rate').prop('readonly', false).removeClass('bg-light');
            }
        }

        function maskSssInput(value) {
            // Allow digits and dashes, just clamp length; let backend regex enforce exact pattern
            const cleaned = value.replace(/[^0-9-]/g, '');
            return cleaned.slice(0, 12); // "12-3456789-0" is 12 characters
        }

        function maskPhilhealthInput(value) {
            const digits = value.replace(/\D/g, '').slice(0, 12); // 12 digits total
            // Format as XX-XXXXXXXXX-X when using dashes
            let out = '';
            if (digits.length > 0) {
                out = digits.slice(0, 2);
            }
            if (digits.length >= 3) {
                out += '-' + digits.slice(2, Math.min(11, digits.length));
            }
            if (digits.length === 12) {
                out += '-' + digits.slice(11);
            }
            return out;
        }

        function maskPagibigInput(value) {
            const digits = value.replace(/\D/g, '').slice(0, 12); // 12 digits total
            let out = '';
            if (digits.length > 0) {
                out = digits.slice(0, Math.min(4, digits.length));
            }
            if (digits.length >= 5) {
                out += '-' + digits.slice(4, Math.min(8, digits.length));
            }
            if (digits.length >= 9) {
                out += '-' + digits.slice(8);
            }
            return out;
        }

        function saveEmployeeDraft() {
            // Only persist draft for Add flow, not Edit
            if ($('#employee_action').val() !== 'create') return;

            const data = $('#employeeForm').serializeArray();
            const fields = {};
            data.forEach(item => {
                fields[item.name] = item.value;
            });
            const payload = {
                fields: fields,
                currentStep: currentEmployeeStep
            };
            try {
                sessionStorage.setItem(EMPLOYEE_DRAFT_KEY, JSON.stringify(payload));
            } catch (e) {
                // ignore storage errors
            }
        }

        function loadEmployeeDraft() {
            let draft; 
            try {
                const raw = sessionStorage.getItem(EMPLOYEE_DRAFT_KEY);
                if (!raw) return false;
                draft = JSON.parse(raw);
            } catch (e) {
                return false;
            }

            if (!draft || !draft.fields) return false;

            Object.keys(draft.fields).forEach(name => {
                const $field = $('[name="' + name + '"]');
                if ($field.length) {
                    $field.val(draft.fields[name]);
                }
            });

            currentEmployeeStep = draft.currentStep || 1;
            showEmployeeStep(currentEmployeeStep);
            updateBaseRateFromTypeAndLocation();
            return true;
        }

        // Open Add Employee modal
        $('#btnAddEmployee').on('click', function () {
            $('#employeeModalLabel').text('Add Employee');
            $('#employee_action').val('create');
            const loaded = loadEmployeeDraft();
            if (!loaded) {
                $('#employeeForm')[0].reset();
                $('#employee_id').val('');
                resetEmployeeSteps();
            }
            updateBaseRateFromTypeAndLocation();
            $('#employeeModal').modal('show');
        });

        $('#employeePrevStep').on('click', function () {
            if (currentEmployeeStep > 1) {
                currentEmployeeStep--;
                showEmployeeStep(currentEmployeeStep);
            }
        });

        $('#employeeNextStep').on('click', function () {
            // Simple validation for step 1 required fields
            if (currentEmployeeStep === 1) {
                const code = $('#employee_code').val().trim();
                const first = $('#first_name').val().trim();
                const last = $('#last_name').val().trim();
                const type = $('#employee_type').val().trim();
                if (!code || !first || !last || !type) {
                    Swal.fire('Validation', 'Employee code, first name, last name, and type are required.', 'warning');
                    return;
                }
            }

            if (currentEmployeeStep < totalEmployeeSteps) {
                currentEmployeeStep++;
                showEmployeeStep(currentEmployeeStep);
            }
        });

        $('#employee_type, #location_rate_id').on('change', function () {
            updateBaseRateFromTypeAndLocation();
        });

        // Input masks for government IDs
        $('#sss_no').on('input', function () {
            const masked = maskSssInput(this.value);
            this.value = masked;
        });

        $('#philhealth_no').on('input', function () {
            const masked = maskPhilhealthInput(this.value);
            this.value = masked;
        });

        $('#pagibig_no').on('input', function () {
            const masked = maskPagibigInput(this.value);
            this.value = masked;
        });

        // Persist form draft on input changes
        $('#employeeForm').on('input change', 'input, select, textarea', function () {
            saveEmployeeDraft();
        });

        // Populate and open Edit Employee modal (placeholder behavior)
        $('#employeesTable').on('click', '.btn-edit', function () {
            const row = $(this).closest('tr');
            const employeeId = row.data('employee-id');
            if (!employeeId) return;

            postEmployeeAction({ action: 'get', employee_id: employeeId })
                .done(function (resp) {
                    if (!resp || !resp.success || !resp.data) {
                        Swal.fire('Error', resp && resp.message ? resp.message : 'Failed to load employee details.', 'error');
                        return;
                    }

                    const emp = resp.data;
                    $('#employeeModalLabel').text('Edit Employee');
                    $('#employee_action').val('update');
                    $('#employee_id').val(emp.employee_id || '');

                    $('#employee_code').val(emp.employee_code || '');
                    $('#first_name').val(emp.first_name || '');
                    $('#middle_name').val(emp.middle_name || '');
                    $('#last_name').val(emp.last_name || '');
                    $('#name_extension').val(emp.name_extension || '');
                    $('#employee_type').val(emp.employee_type || '');

                    $('#location_rate_id').val(emp.location_rate_id || '');
                    $('#contact_number').val(emp.contact_number || '');
                    $('#email').val(emp.email || '');
                    $('#date_hired').val(emp.date_hired || '');

                    $('#sex').val(emp.sex || '');
                    $('#civil_status').val(emp.civil_status || '');
                    $('#birthday').val(emp.birthday || '');
                    $('#base_rate').val(emp.base_rate !== null && emp.base_rate !== undefined ? emp.base_rate : '');
                    $('#sss_no').val(emp.sss_no || '');
                    $('#philhealth_no').val(emp.philhealth_no || '');
                    $('#pagibig_no').val(emp.pagibig_no || '');
                    $('#address').val(emp.address || '');

                    currentEmployeeStep = 1;
                    showEmployeeStep(currentEmployeeStep);
                    updateBaseRateFromTypeAndLocation();

                    $('#employeeModal').modal('show');
                })
                .fail(function () {
                    Swal.fire('Error', 'Server error while loading employee details.', 'error');
                });
        });

        // Submit Add/Edit form
        $('#employeeForm').on('submit', function (e) {
            e.preventDefault();

            // Front-end validation for government ID formats
            const empType = $('#employee_type').val();
            const locationId = $('#location_rate_id').val();
            const contact = $('#contact_number').val().trim();
            const sss = $('#sss_no').val().trim();
            const phil = $('#philhealth_no').val().trim();
            const pagibig = $('#pagibig_no').val().trim();

            const contactPattern = /^09\d{2}[-\s]?\d{3}[-\s]?\d{4}$/;
            const sssPattern = /^\d{2}-\d{7}-\d$/;
            const philPattern = /^(?:\d{2}-\d{9}-\d|\d{12})$/;
            const pagibigPattern = /^\d{4}-\d{4}-\d{4}$/;

            if ((empType === 'GUARD' || empType === 'OIC') && !locationId) {
                Swal.fire('Validation', 'Default Location is required for GUARD and OIC employees.', 'warning');
                return;
            }
            if (contact && !contactPattern.test(contact)) {
                Swal.fire('Validation', 'Invalid contact number format. Use 11-digit mobile starting with 09 (e.g. 0917-123-4567 or 09171234567).', 'warning');
                return;
            }
            if (sss && !sssPattern.test(sss)) {
                Swal.fire('Validation', 'Invalid SSS number format. Expected XX-XXXXXXX-X (e.g. 12-3456789-0).', 'warning');
                return;
            }
            if (phil && !philPattern.test(phil)) {
                Swal.fire('Validation', 'Invalid PhilHealth number format. Use XX-XXXXXXX-X or 12 digits (e.g. 07-123456789-1 or 071234567891).', 'warning');
                return;
            }
            if (pagibig && !pagibigPattern.test(pagibig)) {
                Swal.fire('Validation', 'Invalid Pag-IBIG number format. Expected XXXX-XXXX-XXXX (e.g. 1234-5678-9012).', 'warning');
                return;
            }

            const formData = $(this).serialize();

            postEmployeeAction(formData)
                .done(function (resp) {
                    if (resp && resp.success) {
                        $('#employeeModal').modal('hide');
                        try { sessionStorage.removeItem(EMPLOYEE_DRAFT_KEY); } catch (e) {}
                        Toast.fire({ icon: 'success', title: resp.message || 'Saved successfully' });
                        setTimeout(() => location.reload(), 700);
                    } else {
                        Swal.fire('Error', resp.message || 'Failed to save employee.', 'error');
                    }
                })
                .fail(function (xhr) {
                    let msg = 'Server error while saving employee.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            const parsed = JSON.parse(xhr.responseText);
                            if (parsed && parsed.message) msg = parsed.message;
                        } catch (e) {
                            // keep default msg if not JSON
                        }
                    }
                    Swal.fire('Error', msg, 'error');
                });
        });

        // Archive all employees
        $('#btnArchiveAll').on('click', function () {
            Swal.fire({
                icon: 'warning',
                title: 'Archive ALL employees?',
                text: 'This will mark all employees as inactive and archived.',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, archive all',
            }).then((result) => {
                if (!result.isConfirmed) return;

                postEmployeeAction({ action: 'archive_all' })
                    .done(function (resp) {
                        if (resp && resp.success) {
                            Toast.fire({ icon: 'success', title: resp.message || 'All employees archived' });
                            setTimeout(() => location.reload(), 800);
                        } else {
                            Swal.fire('Error', resp.message || 'Failed to archive all employees.', 'error');
                        }
                    })
                    .fail(function () {
                        Swal.fire('Error', 'Server error while archiving all employees.', 'error');
                    });
            });
        });

        // Bulk import employees (CSV)
        $('#btnBulkImport').on('click', function () {
            $('#employeeImportForm')[0].reset();
            $('#employeeImportModal').modal('show');
        });

        $('#employeeImportForm').on('submit', function (e) {
            e.preventDefault();

            const fileInput = document.getElementById('employee_file');
            if (!fileInput.files.length) {
                Swal.fire('Validation', 'Please choose a CSV file to upload.', 'warning');
                return;
            }

            const formData = new FormData(this);
            formData.set('action', 'import');

            $.ajax({
                url: '../../backend/employee/unified_employee_process.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json'
            })
            .done(function (resp) {
                if (resp && resp.success) {
                    $('#employeeImportModal').modal('hide');
                    Toast.fire({ icon: 'success', title: resp.message || 'Employees imported' });
                    setTimeout(() => location.reload(), 800);
                } else {
                    Swal.fire('Import Failed', resp.message || 'Failed to import employees.', 'error');
                }
            })
            .fail(function () {
                Swal.fire('Error', 'Server error while importing employees.', 'error');
            });
        });
    });
</script>

</body>
</html>
