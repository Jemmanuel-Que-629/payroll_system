<?php
// Protect page for Accounting role only
require_once '../../app/middleware/auth.php';
protect_page(2);

require_once '../../app/config.php';

// Handle create/update/archive request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// Archive request
	if (isset($_POST['archive_id'])) {
		$archiveId = (int)($_POST['archive_id'] ?? 0);
		$userId = $_SESSION['user_id'] ?? null;

		if ($archiveId <= 0 || $userId === null) {
			header('Location: rates.php?status=invalid');
			exit;
		}

		$stmt = $conn->prepare('UPDATE location_rates SET is_archived = 1, updated_at = NOW() WHERE location_rate_id = ?');
		if ($stmt) {
			$stmt->bind_param('i', $archiveId);
			if ($stmt->execute()) {
				$stmt->close();
				header('Location: rates.php?status=archived');
				exit;
			}
			$stmt->close();
		}

		header('Location: rates.php?status=server_error');
		exit;
	}

	// Create / update request
	$rateId = (int)($_POST['rate_id'] ?? 0);
	$newRate = trim($_POST['daily_rate'] ?? '');
	$reason = trim($_POST['reason'] ?? '');
	$locationName = trim($_POST['location_name'] ?? '');
	$userId = $_SESSION['user_id'] ?? null;

	if ($userId === null) {
		header('Location: rates.php?status=invalid');
		exit;
	}

	if ($newRate === '' || !is_numeric($newRate) || $newRate <= 0) {
		header('Location: rates.php?status=invalid_rate');
		exit;
	}

	if ($reason === '') {
		header('Location: rates.php?status=reason_required');
		exit;
	}

	$rateValue = (float)$newRate;

	// UPDATE existing rate
	if ($rateId > 0) {
		$stmt = $conn->prepare('UPDATE location_rates SET daily_rate = ?, last_updated_by = ?, last_update_reason = ?, updated_at = NOW() WHERE location_rate_id = ?');
		if ($stmt) {
			$stmt->bind_param('disi', $rateValue, $userId, $reason, $rateId);
			if ($stmt->execute()) {
				$stmt->close();
				header('Location: rates.php?status=updated');
				exit;
			}
			$stmt->close();
		}

		header('Location: rates.php?status=server_error');
		exit;
	}

	// CREATE new rate
	if ($locationName === '') {
		header('Location: rates.php?status=location_required');
		exit;
	}

	$stmt = $conn->prepare('INSERT INTO location_rates (location_name, daily_rate, last_updated_by, last_update_reason) VALUES (?, ?, ?, ?)');
	if ($stmt) {
		$stmt->bind_param('sdis', $locationName, $rateValue, $userId, $reason);
		if ($stmt->execute()) {
			$stmt->close();
			header('Location: rates.php?status=created');
			exit;
		}
		// Handle duplicate location name
		if ($stmt->errno === 1062) {
			$stmt->close();
			header('Location: rates.php?status=location_exists');
			exit;
		}
		$stmt->close();
	}

	header('Location: rates.php?status=server_error');
	exit;
}

// Fetch all active (non-archived) location rates
$rates = [];
$result = $conn->query('SELECT location_rate_id AS id, location_name, daily_rate, last_update_reason, updated_at FROM location_rates WHERE is_archived = 0 ORDER BY location_name ASC');
if ($result) {
	while ($row = $result->fetch_assoc()) {
		$rates[] = $row;
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Rate Per Location | Accounting</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<style>
		body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
		.card { border-radius: 1rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.05); }
		.table thead th { background-color: #198754; color: #fff; border: none; }
		.table tbody tr:last-child td { border-bottom: 0; }
	</style>
</head>
<body>

<?php include '../../global/header.php'; ?>
<?php include '../../global/sidebar.php'; ?>

<div id="main-content">
	<div class="container-fluid">
		<div class="d-flex justify-content-between align-items-center mb-4">
			<div>
				<h4 class="fw-bold mb-0">Rate Per Location</h4>
				<p class="text-muted small mb-0">View and update daily rates by location. Changes require a reason.</p>
			</div>
			<button type="button" class="btn btn-success" id="btnAddRate" data-bs-toggle="modal" data-bs-target="#rateEditModal">
				<span class="material-symbols-outlined align-middle">add</span>
				<span class="ms-1 align-middle">Add Location</span>
			</button>
		</div>

		<div class="card">
			<div class="card-body">
				<div class="table-responsive">
					<table class="table align-middle">
						<thead>
							<tr>
								<th scope="col">Location</th>
								<th scope="col" style="width: 180px;">Daily Rate (PHP)</th>
								<th scope="col">Reason for Last Change</th>
								<th scope="col" style="width: 180px;">Last Updated</th>
								<th scope="col" style="width: 120px;">Action</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($rates)): ?>
								<tr>
									<td colspan="5" class="text-center text-muted py-4">No rates configured yet.</td>
								</tr>
							<?php else: ?>
								<?php foreach ($rates as $rate): ?>
									<tr>
										<td class="fw-semibold"><?php echo htmlspecialchars($rate['location_name']); ?></td>
										<td><?php echo number_format((float)$rate['daily_rate'], 2); ?></td>
										<td class="text-muted small"><?php echo $rate['last_update_reason'] ? htmlspecialchars($rate['last_update_reason']) : '—'; ?></td>
										<td class="text-muted small"><?php echo $rate['updated_at'] ? htmlspecialchars($rate['updated_at']) : '—'; ?></td>
										<td>
											<div class="d-flex gap-2">
												<button type="button"
													class="btn btn-outline-primary btn-sm flex-fill btn-edit-rate"
													data-bs-toggle="modal"
													data-bs-target="#rateEditModal"
													data-id="<?php echo (int)$rate['id']; ?>"
													data-location="<?php echo htmlspecialchars($rate['location_name']); ?>"
													data-rate="<?php echo htmlspecialchars($rate['daily_rate']); ?>"
													data-reason="<?php echo htmlspecialchars($rate['last_update_reason'] ?? ''); ?>">
													<span class="material-symbols-outlined" style="font-size:18px; vertical-align:middle;">edit</span>
												</button>
												<form method="POST" class="flex-fill d-inline" onsubmit="return confirmArchive(event);">
													<input type="hidden" name="archive_id" value="<?php echo (int)$rate['id']; ?>">
													<button type="submit" class="btn btn-outline-warning btn-sm w-100">
														<span class="material-symbols-outlined" style="font-size:18px; vertical-align:middle;">archive</span>
													</button>
												</form>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<?php include '../modals/accounting_rate_modal.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		const params = new URLSearchParams(window.location.search);
		const status = params.get('status');
		if (!status) return;

		let title = '';
		let icon = '';

		if (status === 'updated') {
			title = 'Rate updated successfully';
			icon = 'success';
		} else if (status === 'created') {
			title = 'Location rate added successfully';
			icon = 'success';
		} else if (status === 'archived') {
			title = 'Location rate archived successfully';
			icon = 'success';
		} else if (status === 'invalid_rate') {
			title = 'Please enter a valid rate.';
			icon = 'warning';
		} else if (status === 'reason_required') {
			title = 'Please provide a reason for the change.';
			icon = 'warning';
		} else if (status === 'server_error') {
			title = 'Server error. Please try again.';
			icon = 'error';
		} else if (status === 'location_required') {
			title = 'Please enter a location name.';
			icon = 'warning';
		} else if (status === 'location_exists') {
			title = 'A rate for this location already exists.';
			icon = 'error';
		} else if (status === 'invalid') {
			title = 'Invalid request.';
			icon = 'error';
		}

		if (!title || !icon) return;

		const Toast = Swal.mixin({
			toast: true,
			position: 'top-end',
			showConfirmButton: false,
			timer: 3000,
			timerProgressBar: true,
		});

		Toast.fire({ icon, title });
	});

	// Wire up Edit buttons to populate modal
	const editButtons = document.querySelectorAll('.btn-edit-rate');
	const addButton = document.getElementById('btnAddRate');
	const modalTitle = document.getElementById('rateEditModalLabel');
	const submitBtn = document.querySelector('#rateEditForm button[type="submit"]');
	const locationInput = document.getElementById('modal_location_name');
	const rateInput = document.getElementById('modal_daily_rate');
	const reasonInput = document.getElementById('modal_reason');

	editButtons.forEach(btn => {
		btn.addEventListener('click', () => {
			const id = btn.getAttribute('data-id');
			const locationName = btn.getAttribute('data-location');
			const rate = btn.getAttribute('data-rate');
			const reason = btn.getAttribute('data-reason') || '';

			modalTitle.textContent = 'Edit Location Rate';
			submitBtn.textContent = 'Save Changes';
			locationInput.readOnly = true;
			locationInput.classList.add('bg-light');

			document.getElementById('modal_rate_id').value = id;
			locationInput.value = locationName;
			rateInput.value = rate;
			reasonInput.value = reason;
		});
	});

	if (addButton) {
		addButton.addEventListener('click', () => {
			modalTitle.textContent = 'Add Location Rate';
			submitBtn.textContent = 'Add Rate';
			locationInput.readOnly = false;
			locationInput.classList.remove('bg-light');

			document.getElementById('modal_rate_id').value = '';
			locationInput.value = '';
			rateInput.value = '';
			reasonInput.value = '';
		});
	}

	// SweetAlert confirmation before archiving
	window.confirmArchive = function (event) {
		event.preventDefault();
		const form = event.target;
		Swal.fire({
			title: 'Archive this rate?',
			text: 'This location rate will be moved to archives but can remain in history.',
			icon: 'warning',
			showCancelButton: true,
			confirmButtonColor: '#ffc107',
			cancelButtonColor: '#6c757d',
			confirmButtonText: 'Yes, archive it'
		}).then((result) => {
			if (result.isConfirmed) {
				form.submit();
			}
		});
		return false;
	}
</script>

</body>
</html>

