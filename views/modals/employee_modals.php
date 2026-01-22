<?php
// Employee-related Bootstrap modals (Add/Edit)
?>

<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="employeeModalLabel">Add Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="employeeForm">
        <div class="modal-body">
          <input type="hidden" name="action" id="employee_action" value="create">
          <input type="hidden" name="user_id" id="employee_id" value="">

          <div class="row g-3">
            <div class="col-md-6">
              <label for="first_name" class="form-label">First Name</label>
              <input type="text" class="form-control" id="first_name" name="first_name" required>
            </div>
            <div class="col-md-6">
              <label for="last_name" class="form-label">Last Name</label>
              <input type="text" class="form-control" id="last_name" name="last_name" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label">Email</label>
              <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="col-md-6">
              <label for="phone_number" class="form-label">Phone</label>
              <input type="text" class="form-control" id="phone_number" name="phone_number">
            </div>
            <div class="col-md-6">
              <label for="role_id" class="form-label">Role</label>
              <select class="form-select" id="role_id" name="role_id" required>
                <option value="1">HR</option>
                <option value="2">Accounting</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label">Password <span class="text-muted" id="password_hint">(required for new employee)</span></label>
              <input type="password" class="form-control" id="password" name="password">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>
