<?php
// Protect page for Accounting role only
require_once '../../app/middleware/auth.php';
protect_page(2);

require_once '../../app/config.php';

// Fetch archived location rates
$archivedRates = [];
$result = $conn->query('SELECT location_name, daily_rate, last_update_reason, updated_at, created_at FROM location_rates WHERE is_archived = 1 ORDER BY location_name ASC');
if ($result) {
	while ($row = $result->fetch_assoc()) {
		$archivedRates[] = $row;
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Archived Location Rates | Accounting</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
	<style>
		body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
		.card { border-radius: 1rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.05); }
		.table thead th { background-color: #6c757d; color: #fff; border: none; }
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
				<h4 class="fw-bold mb-0">Archived Location Rates</h4>
				<p class="text-muted small mb-0">Historical list of archived location rates.</p>
			</div>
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
								<th scope="col" style="width: 180px;">Created At</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($archivedRates)): ?>
								<tr>
									<td colspan="5" class="text-center text-muted py-4">No archived rates at the moment.</td>
								</tr>
							<?php else: ?>
								<?php foreach ($archivedRates as $rate): ?>
									<tr>
										<td class="fw-semibold"><?php echo htmlspecialchars($rate['location_name']); ?></td>
										<td><?php echo number_format((float)$rate['daily_rate'], 2); ?></td>
										<td class="text-muted small"><?php echo $rate['last_update_reason'] ? htmlspecialchars($rate['last_update_reason']) : '—'; ?></td>
										<td class="text-muted small"><?php echo $rate['updated_at'] ? htmlspecialchars($rate['updated_at']) : '—'; ?></td>
										<td class="text-muted small"><?php echo $rate['created_at'] ? htmlspecialchars($rate['created_at']) : '—'; ?></td>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

