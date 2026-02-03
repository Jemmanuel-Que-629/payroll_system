<?php
// Employee-related Bootstrap modals (Add/Edit)
?>

<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="employeeModalLabel">Add Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="employeeForm">
        <div class="modal-body">
          <input type="hidden" name="action" id="employee_action" value="create">
          <input type="hidden" name="employee_id" id="employee_id" value="">

          <!-- Simple step indicator -->
          <div class="mb-3">
            <small id="employeeStepLabel" class="text-muted">Step 1 of 3: Basic Information</small>
          </div>

          <div class="row g-3 employee-step" id="employee_step_1">
            <div class="col-md-4">
              <label for="employee_code" class="form-label">Employee Code</label>
              <input type="text" class="form-control" id="employee_code" name="employee_code" placeholder="e.g. EMP-001" required>
            </div>
            <div class="col-md-4">
              <label for="first_name" class="form-label">First Name</label>
              <input type="text" class="form-control" id="first_name" name="first_name" required>
            </div>
            <div class="col-md-4">
              <label for="last_name" class="form-label">Last Name</label>
              <input type="text" class="form-control" id="last_name" name="last_name" required>
            </div>
            <div class="col-md-4">
              <label for="middle_name" class="form-label">Middle Name</label>
              <input type="text" class="form-control" id="middle_name" name="middle_name">
            </div>
            <div class="col-md-4">
              <label for="name_extension" class="form-label">Name Extension</label>
              <select class="form-select" id="name_extension" name="name_extension">
                <option value="">None</option>
                <option value="Jr.">Jr.</option>
                <option value="Sr.">Sr.</option>
                <option value="II">II</option>
                <option value="III">III</option>
                <option value="IV">IV</option>
                <option value="V">V</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="employee_type" class="form-label">Employee Type</label>
              <select class="form-select" id="employee_type" name="employee_type" required>
                <option value="">Select type</option>
                <option value="GUARD">GUARD</option>
                <option value="HR">HR</option>
                <option value="ACCOUNTING">ACCOUNTING</option>
                <option value="OIC">OIC</option>
              </select>
            </div>
          </div>

          <div class="row g-3 employee-step d-none" id="employee_step_2">
            <div class="col-md-4">
              <label for="location_rate_id" class="form-label">Default Location (optional)</label>
              <select class="form-select" id="location_rate_id" name="location_rate_id">
                <option value="">Select location</option>
                <?php if (!empty($locationRates)): ?>
                  <?php foreach ($locationRates as $loc): ?>
                    <option value="<?= htmlspecialchars($loc['location_rate_id']) ?>" data-daily-rate="<?= htmlspecialchars($loc['daily_rate']) ?>"><?= htmlspecialchars($loc['location_name']) ?></option>
                  <?php endforeach; ?>
                <?php else: ?>
                  <option value="">No locations available</option>
                <?php endif; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label for="contact_number" class="form-label">Contact Number</label>
              <input type="text" class="form-control" id="contact_number" name="contact_number" placeholder="0917-123-4567">
            </div>
            <div class="col-md-4">
              <label for="email" class="form-label">Email</label>
              <input type="email" class="form-control" id="email" name="email">
            </div>
            <div class="col-md-4">
              <label for="date_hired" class="form-label">Date Hired</label>
              <input type="date" class="form-control" id="date_hired" name="date_hired">
            </div>
          </div>

          <div class="row g-3 employee-step d-none" id="employee_step_3">
            <div class="col-md-4">
              <label for="sex" class="form-label">Sex</label>
              <select class="form-select" id="sex" name="sex">
                <option value="">Select</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="civil_status" class="form-label">Civil Status</label>
              <select class="form-select" id="civil_status" name="civil_status">
                <option value="">Select</option>
                <option value="Single">Single</option>
                <option value="Married">Married</option>
                <option value="Widowed">Widowed</option>
                <option value="Separated">Separated</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="birthday" class="form-label">Birthday</label>
              <input type="date" class="form-control" id="birthday" name="birthday">
            </div>

            <div class="col-md-4">
              <label for="base_rate" class="form-label">Base Rate</label>
              <input type="number" step="0.01" class="form-control" id="base_rate" name="base_rate">
            </div>
            <div class="col-md-4">
              <label for="sss_no" class="form-label">SSS No.</label>
              <input type="text" class="form-control" id="sss_no" name="sss_no" placeholder="12-3456789-0">
              <div class="form-text">Format: XX-XXXXXXX-X</div>
            </div>
            <div class="col-md-4">
              <label for="philhealth_no" class="form-label">PhilHealth No.</label>
              <input type="text" class="form-control" id="philhealth_no" name="philhealth_no" placeholder="07-123456789-1">
              <div class="form-text">Format: XX-XXXXXXXXX-X</div>
            </div>
            <div class="col-md-4">
              <label for="pagibig_no" class="form-label">Pag-IBIG No.</label>
              <input type="text" class="form-control" id="pagibig_no" name="pagibig_no" placeholder="1234-5678-9012">
              <div class="form-text">Format: XXXX-XXXX-XXXX</div>
            </div>

            <div class="col-md-8">
              <label for="address" class="form-label">Address</label>
              <textarea class="form-control" id="address" name="address" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer d-flex justify-content-between">
          <div>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
          <div>
            <button type="button" class="btn btn-outline-secondary me-2" id="employeePrevStep" disabled>Back</button>
            <button type="button" class="btn btn-primary" id="employeeNextStep">Next</button>
            <button type="submit" class="btn btn-success d-none" id="employeeSaveBtn">Save</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
