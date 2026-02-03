<?php
// Modal for adding or editing location rates (used in views/accounting/rates.php)
?>

<div class="modal fade" id="rateEditModal" tabindex="-1" aria-labelledby="rateEditModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="rateEditForm">
        <div class="modal-header">
          <h5 class="modal-title" id="rateEditModalLabel">Edit Location Rate</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="rate_id" id="modal_rate_id">

          <div class="mb-3">
            <label class="form-label small text-muted text-uppercase fw-semibold">Location</label>
            <input type="text" class="form-control" name="location_name" id="modal_location_name" readonly>
          </div>

          <div class="mb-3">
            <label for="modal_daily_rate" class="form-label small text-muted text-uppercase fw-semibold">Daily Rate (PHP)</label>
            <input type="number" step="0.01" min="0" class="form-control" name="daily_rate" id="modal_daily_rate" required>
          </div>

          <div class="mb-3">
            <label for="modal_reason" class="form-label small text-muted text-uppercase fw-semibold">Reason for Change</label>
            <textarea class="form-control" name="reason" id="modal_reason" rows="3" placeholder="Enter reason for updating this rate" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
