<?php
// Protect this page (via config.php which loads auth) and load DB config
require_once __DIR__ . '/../../app/config.php';
protect_page(1);

// Fetch employees with their roles
$employees = [];
$roles = [];

$sql = "SELECT u.user_id, u.first_name, u.middle_name, u.last_name, u.email, u.phone_number, r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        ORDER BY u.user_id";

if ($result = $conn->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
        $roles[$row['role_name']] = true; // collect distinct roles for filter dropdown
    }
    $result->free();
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
            <button type="button" class="btn btn-success btn-sm" id="btnAddEmployee">
                <i class="fa-solid fa-user-plus me-1"></i> Add Employee
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="roleFilter" class="form-label small text-muted">Filter by Role</label>
                        <select id="roleFilter" class="form-select form-select-sm">
                            <option value="">All Roles</option>
                            <?php foreach (array_keys($roles) as $roleName): ?>
                                <option value="<?= htmlspecialchars($roleName) ?>"><?= htmlspecialchars(ucfirst($roleName)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="employeesTable" class="table table-striped table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th style="width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                                <?php
                                    $fullName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['middle_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                                ?>
                                <tr data-user-id="<?= htmlspecialchars($emp['user_id']) ?>">
                                    <td><?= htmlspecialchars($fullName) ?></td>
                                    <td><?= htmlspecialchars($emp['email']) ?></td>
                                    <td><?= htmlspecialchars($emp['phone_number'] ?? '') ?></td>
                                    <td><?= htmlspecialchars(ucfirst($emp['role_name'])) ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit me-1">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-warning btn-archive me-1">
                                            <i class="fa-solid fa-box-archive"></i> Archive
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete">
                                            <i class="fa-solid fa-trash"></i> Delete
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

<?php include __DIR__ . '/../../views/modals/employee_modals.php'; ?>

<script>
    $(function () {
        const table = $('#employeesTable').DataTable({
            pageLength: 10,
            order: [[0, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: 4 }
            ]
        });

        $('#roleFilter').on('change', function () {
            const value = this.value;
            if (value) {
                table.column(3).search('^' + value + '$', true, false).draw();
            } else {
                table.column(3).search('').draw();
            }
        });

        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        function postEmployeeAction(payload) {
            return $.post('../../backend/employee/unified_employee_process.php', payload, null, 'json');
        }

        $('#employeesTable').on('click', '.btn-delete', function () {
            const row = $(this).closest('tr');
            const userId = row.data('user-id');
            if (!userId) return;

            Swal.fire({
                icon: 'warning',
                title: 'Delete employee?',
                text: 'This action cannot be undone.',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete',
            }).then((result) => {
                if (!result.isConfirmed) return;

                postEmployeeAction({ action: 'delete', user_id: userId })
                .done(function (resp) {
                    if (resp && resp.success) {
                        table.row(row).remove().draw();
                        Toast.fire({ icon: 'success', title: resp.message || 'Employee deleted' });
                    } else {
                        Swal.fire('Error', resp.message || 'Failed to delete employee.', 'error');
                    }
                })
                .fail(function () {
                    Swal.fire('Error', 'Server error while deleting employee.', 'error');
                });
            });
        });

        $('#employeesTable').on('click', '.btn-archive', function () {
            const row = $(this).closest('tr');
            const userId = row.data('user-id');
            if (!userId) return;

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

                postEmployeeAction({ action: 'archive', user_id: userId })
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

        // Open Add Employee modal
        $('#btnAddEmployee').on('click', function () {
            $('#employeeForm')[0].reset();
            $('#employee_id').val('');
            $('#employeeModalLabel').text('Add Employee');
            $('#employee_action').val('create');
            $('#employeeModal').modal('show');
        });

        // Populate and open Edit Employee modal
        $('#employeesTable').on('click', '.btn-edit', function () {
            const row = $(this).closest('tr');
            const userId = row.data('user-id');
            const fullName = row.find('td').eq(0).text().trim().split(' ');
            const email = row.find('td').eq(1).text().trim();
            const phone = row.find('td').eq(2).text().trim();
            const role = row.find('td').eq(3).text().trim().toLowerCase();

            $('#employee_id').val(userId);
            $('#email').val(email);
            $('#phone_number').val(phone);
            $('#first_name').val(fullName[0] || '');
            $('#last_name').val(fullName.slice(1).join(' '));
            $('#role_id').val(role === 'hr' ? 1 : 2);
            $('#password').val('');

            $('#employeeModalLabel').text('Edit Employee');
            $('#employee_action').val('update');
            $('#employeeModal').modal('show');
        });

        // Submit Add/Edit form
        $('#employeeForm').on('submit', function (e) {
            e.preventDefault();
            const formData = $(this).serialize();

            postEmployeeAction(formData)
                .done(function (resp) {
                    if (resp && resp.success) {
                        $('#employeeModal').modal('hide');
                        Toast.fire({ icon: 'success', title: resp.message || 'Saved successfully' });
                        // For simplicity, reload to reflect changes
                        setTimeout(() => location.reload(), 700);
                    } else {
                        Swal.fire('Error', resp.message || 'Failed to save employee.', 'error');
                    }
                })
                .fail(function () {
                    Swal.fire('Error', 'Server error while saving employee.', 'error');
                });
        });
    });
</script>

</body>
</html>
