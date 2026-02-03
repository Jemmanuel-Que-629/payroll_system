<?php
// Unified backend for employee masterlist operations (HR only)

require_once __DIR__ . '/../../app/config.php';
protect_page(1); // function loaded via config/middleware

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['success' => false, 'message' => 'Method not allowed']);
	exit;
}

$action = $_POST['action'] ?? '';

function json_error(string $message, int $code = 400): void {
	http_response_code($code);
	echo json_encode(['success' => false, 'message' => $message]);
	exit;
}

/**
 * Validate government ID formats. Empty values are allowed; non-empty
 * values must match the required patterns.
 */
function validate_gov_ids(?string $sssNo, ?string $philhealthNo, ?string $pagibigNo, callable $onError): void {
	$sssNo = trim((string)$sssNo);
	$philhealthNo = trim((string)$philhealthNo);
	$pagibigNo = trim((string)$pagibigNo);

	$sssPattern = '/^\d{2}-\d{7}-\d$/';
	$philhealthPattern = '/^(?:\d{2}-\d{9}-\d|\d{12})$/';
	$pagibigPattern = '/^\d{4}-\d{4}-\d{4}$/';

	if ($sssNo !== '' && !preg_match($sssPattern, $sssNo)) {
		$onError('Invalid SSS number format. Expected XX-XXXXXXX-X (e.g. 12-3456789-0).');
	}
	if ($philhealthNo !== '' && !preg_match($philhealthPattern, $philhealthNo)) {
		$onError('Invalid PhilHealth number format. Use XX-XXXXXXX-X or 12 digits (e.g. 07-123456789-1 or 071234567891).');
	}
	if ($pagibigNo !== '' && !preg_match($pagibigPattern, $pagibigNo)) {
		$onError('Invalid Pag-IBIG number format. Expected XXXX-XXXX-XXXX (e.g. 1234-5678-9012).');
	}
}

// BULK IMPORT employees (CSV, all-or-nothing)
if ($action === 'import') {
	if (!isset($_FILES['employee_file']) || $_FILES['employee_file']['error'] !== UPLOAD_ERR_OK) {
		json_error('No file uploaded or upload error');
	}

	$tmpName = $_FILES['employee_file']['tmp_name'];
	$handle = fopen($tmpName, 'r');
	if (!$handle) {
		json_error('Unable to open uploaded file');
	}

	$header = fgetcsv($handle);
	if ($header === false) {
		fclose($handle);
		json_error('Empty file');
	}

	$map = [];
	foreach ($header as $idx => $col) {
		$key = strtolower(trim($col));
		$map[$key] = $idx;
	}

	$requiredCols = ['employee_code', 'first_name', 'last_name', 'employee_type'];
	foreach ($requiredCols as $col) {
		if (!array_key_exists($col, $map)) {
			fclose($handle);
			json_error("Missing required column: $col");
		}
	}

	global $conn;
	$conn->begin_transaction();

	$line = 1; // header consumed
	$inserted = 0;

	try {
		while (($row = fgetcsv($handle)) !== false) {
			$line++;
			if (count($row) === 1 && trim($row[0]) === '') {
				continue;
			}

			$get = function (string $name) use ($map, $row): string {
				if (!array_key_exists($name, $map)) return '';
				$idx = $map[$name];
				return isset($row[$idx]) ? trim($row[$idx]) : '';
			};

			$employeeCode  = $get('employee_code');
			$firstName     = $get('first_name');
			$middleName    = $get('middle_name');
			$lastName      = $get('last_name');
			$nameExt       = $get('name_extension');
			$employeeType  = strtoupper($get('employee_type'));
			$sex           = $get('sex');
			$civilStatus   = $get('civil_status');
			$birthday      = $get('birthday');
			$contactNumber = $get('contact_number');
			$email         = $get('email');
			$address       = $get('address');
			$dateHired     = $get('date_hired');
			$baseRate      = $get('base_rate');
			$sssNo         = $get('sss_no');
			$philhealthNo  = $get('philhealth_no');
			$pagibigNo     = $get('pagibig_no');
			$status        = $get('status') ?: 'Active';
			$locationName  = $get('location_name');

			if ($employeeCode === '' || $firstName === '' || $lastName === '' || $employeeType === '') {
				throw new Exception("Missing required fields at line $line");
			}

			$validTypes = ['GUARD', 'HR', 'ACCOUNTING', 'OIC'];
			if (!in_array($employeeType, $validTypes, true)) {
				throw new Exception("Invalid employee_type '$employeeType' at line $line");
			}

			// Check duplicate code
			$stmt = $conn->prepare('SELECT employee_id FROM employees WHERE employee_code = ? AND is_archived = 0');
			if (!$stmt) {
				throw new Exception('Database error: prepare failed (check employee_code)');
			}
			$stmt->bind_param('s', $employeeCode);
			$stmt->execute();
			$stmt->store_result();
			if ($stmt->num_rows > 0) {
				$stmt->close();
				throw new Exception("Duplicate employee_code '$employeeCode' at line $line");
			}
			$stmt->close();

			// Location lookup
			$locationRateId = null;
			if ($locationName !== '') {
				$stmt = $conn->prepare('SELECT location_rate_id FROM location_rates WHERE location_name = ? AND is_archived = 0');
				if (!$stmt) {
					throw new Exception('Database error: prepare failed (location lookup)');
				}
				$stmt->bind_param('s', $locationName);
				$stmt->execute();
				$stmt->bind_result($locId);
				if ($stmt->fetch()) {
					$locationRateId = $locId;
				} else {
					$stmt->close();
					throw new Exception("Unknown location_name '$locationName' at line $line");
				}
				$stmt->close();
			}

			$fullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($nameExt ? ' ' . $nameExt : ''));

			// Validate government IDs
			validate_gov_ids(
				$sssNo,
				$philhealthNo,
				$pagibigNo,
				function (string $msg) use ($line) {
					throw new Exception($msg . " at line $line");
				}
			);

			$baseRateVal  = ($baseRate === '' ? null : (float)$baseRate);
			$birthdayVal  = ($birthday === '' ? null : $birthday);
			$dateHiredVal = ($dateHired === '' ? null : $dateHired);

			$stmt = $conn->prepare('INSERT INTO employees (
				employee_code, full_name, first_name, middle_name, last_name, name_extension,
				sex, civil_status, birthday, contact_number, email, address,
				date_hired, employee_type,
				base_rate, sss_no, philhealth_no, pagibig_no, status, location_rate_id, is_archived
			) VALUES (
				?, ?, ?, ?, ?, ?,
				?, ?, ?, ?, ?, ?,
				?, ?,
				?, ?, ?, ?, ?, ?, 0
			)');
			if (!$stmt) {
				throw new Exception('Database error: prepare failed (insert employee)');
			}

			$stmt->bind_param(
				'ssssssssssssssssssssi',
				$employeeCode,
				$fullName,
				$firstName,
				$middleName,
				$lastName,
				$nameExt,
				$sex,
				$civilStatus,
				$birthdayVal,
				$contactNumber,
				$email,
				$address,
				$dateHiredVal,
				$employeeType,
				$baseRateVal,
				$sssNo,
				$philhealthNo,
				$pagibigNo,
				$status,
				$locationRateId
			);

			if (!$stmt->execute()) {
				$stmt->close();
				throw new Exception('Database error: execute failed (insert employee)');
			}
			$stmt->close();
			$inserted++;
		}

		$conn->commit();
		fclose($handle);

		echo json_encode([
			'success'  => true,
			'message'  => 'Employees imported successfully',
			'inserted' => $inserted,
		]);
		exit;
	} catch (Exception $e) {
		$conn->rollback();
		fclose($handle);
		json_error($e->getMessage());
	}
}

// FETCH single employee details for editing
if ($action === 'get') {
	$employeeId = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
	if (!$employeeId) {
		json_error('Invalid employee ID');
	}

	global $conn;
	$stmt = $conn->prepare('SELECT * FROM employees WHERE employee_id = ? AND is_archived = 0');
	if (!$stmt) {
		json_error('Database error: prepare failed');
	}
	$stmt->bind_param('i', $employeeId);
	$stmt->execute();
	$result = $stmt->get_result();
	$employee = $result ? $result->fetch_assoc() : null;
	$stmt->close();

	if (!$employee) {
		json_error('Employee not found', 404);
	}

	echo json_encode([
		'success' => true,
		'data'    => $employee,
	]);
	exit;
}

// CREATE employee
if ($action === 'create') {
	global $conn;

	$employeeCode   = trim($_POST['employee_code'] ?? '');
	$firstName      = trim($_POST['first_name'] ?? '');
	$middleName     = trim($_POST['middle_name'] ?? '');
	$lastName       = trim($_POST['last_name'] ?? '');
	$nameExtension  = trim($_POST['name_extension'] ?? '');
	$employeeType   = trim($_POST['employee_type'] ?? '');
	$sex            = trim($_POST['sex'] ?? '');
	$civilStatus    = trim($_POST['civil_status'] ?? '');
	$birthday       = trim($_POST['birthday'] ?? '');
	$contactNumber  = trim($_POST['contact_number'] ?? '');
	$email          = trim($_POST['email'] ?? '');
	$address        = trim($_POST['address'] ?? '');
	$dateHired      = trim($_POST['date_hired'] ?? '');
	$baseRate       = trim($_POST['base_rate'] ?? '');
	$locationRateId = isset($_POST['location_rate_id']) && $_POST['location_rate_id'] !== ''
		? (int)$_POST['location_rate_id']
		: null;
	$sssNo          = trim($_POST['sss_no'] ?? '');
	$philhealthNo   = trim($_POST['philhealth_no'] ?? '');
	$pagibigNo      = trim($_POST['pagibig_no'] ?? '');
	$status         = 'Active';

	if (!$employeeCode || !$firstName || !$lastName || !$employeeType) {
		json_error('Employee code, first name, last name, and employee type are required');
	}

	$fullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($nameExtension ? ' ' . $nameExtension : ''));

	// Validate contact number if provided
	if ($contactNumber !== '') {
		if (!preg_match('/^09\d{2}[-\s]?\d{3}[-\s]?\d{4}$/', $contactNumber)) {
			json_error('Invalid contact number format. Use 11-digit mobile starting with 09 (e.g. 0917-123-4567 or 09171234567).');
		}
	}

	// Validate government IDs
	validate_gov_ids(
		$sssNo,
		$philhealthNo,
		$pagibigNo,
		function (string $msg) {
			json_error($msg);
		}
	);

	// Ensure employee_code is unique
	$check = $conn->prepare('SELECT employee_id FROM employees WHERE employee_code = ? AND is_archived = 0');
	if (!$check) {
		json_error('Database error: prepare failed');
	}
	$check->bind_param('s', $employeeCode);
	$check->execute();
	$check->store_result();
	if ($check->num_rows > 0) {
		$check->close();
		json_error('Employee code already exists');
	}
	$check->close();

	// Ensure SSS number is unique (if provided)
	if ($sssNo !== '') {
		$checkSss = $conn->prepare('SELECT employee_id FROM employees WHERE sss_no = ? AND is_archived = 0');
		if (!$checkSss) {
			json_error('Database error: prepare failed');
		}
		$checkSss->bind_param('s', $sssNo);
		$checkSss->execute();
		$checkSss->store_result();
		if ($checkSss->num_rows > 0) {
			$checkSss->close();
			json_error('SSS number already exists for another employee');
		}
		$checkSss->close();
	}

	// Ensure PhilHealth number is unique (if provided)
	if ($philhealthNo !== '') {
		$checkPhil = $conn->prepare('SELECT employee_id FROM employees WHERE philhealth_no = ? AND is_archived = 0');
		if (!$checkPhil) {
			json_error('Database error: prepare failed');
		}
		$checkPhil->bind_param('s', $philhealthNo);
		$checkPhil->execute();
		$checkPhil->store_result();
		if ($checkPhil->num_rows > 0) {
			$checkPhil->close();
			json_error('PhilHealth number already exists for another employee');
		}
		$checkPhil->close();
	}

	// Ensure Pag-IBIG number is unique (if provided)
	if ($pagibigNo !== '') {
		$checkPagibig = $conn->prepare('SELECT employee_id FROM employees WHERE pagibig_no = ? AND is_archived = 0');
		if (!$checkPagibig) {
			json_error('Database error: prepare failed');
		}
		$checkPagibig->bind_param('s', $pagibigNo);
		$checkPagibig->execute();
		$checkPagibig->store_result();
		if ($checkPagibig->num_rows > 0) {
			$checkPagibig->close();
			json_error('Pag-IBIG number already exists for another employee');
		}
		$checkPagibig->close();
	}

	$birthdayVal  = ($birthday === '' ? null : $birthday);
	$dateHiredVal = ($dateHired === '' ? null : $dateHired);
	$baseRateVal  = ($baseRate === '' ? null : (float)$baseRate);

	// For GUARD and OIC, base_rate comes from selected location's daily_rate
	$upperType = strtoupper($employeeType);
	if ($upperType === 'GUARD' || $upperType === 'OIC') {
		if (!$locationRateId) {
			json_error('Default Location is required for GUARD and OIC employees.');
		}
		$stmtRate = $conn->prepare('SELECT daily_rate FROM location_rates WHERE location_rate_id = ? AND is_archived = 0');
		if (!$stmtRate) {
			json_error('Database error: prepare failed (location rate lookup)');
		}
		$stmtRate->bind_param('i', $locationRateId);
		$stmtRate->execute();
		$stmtRate->bind_result($dailyRate);
		if ($stmtRate->fetch()) {
			$baseRateVal = (float)$dailyRate;
		} else {
			$stmtRate->close();
			json_error('Invalid default location selected for GUARD/OIC employee.');
		}
		$stmtRate->close();
	}

	$stmt = $conn->prepare('INSERT INTO employees (
		employee_code, full_name, first_name, middle_name, last_name, name_extension,
		sex, civil_status, birthday, contact_number, email, address,
		date_hired, employee_type,
		base_rate, sss_no, philhealth_no, pagibig_no, status, location_rate_id, is_archived
	) VALUES (
		?, ?, ?, ?, ?, ?,
		?, ?, ?, ?, ?, ?,
		?, ?,
		?, ?, ?, ?, ?, ?, 0
	)');
	if (!$stmt) {
		json_error('Database error: prepare failed');
	}

	$stmt->bind_param(
		'ssssssssssssssssssssi',
		$employeeCode,
		$fullName,
		$firstName,
		$middleName,
		$lastName,
		$nameExtension,
		$sex,
		$civilStatus,
		$birthdayVal,
		$contactNumber,
		$email,
		$address,
		$dateHiredVal,
		$employeeType,
		$baseRateVal,
		$sssNo,
		$philhealthNo,
		$pagibigNo,
		$status,
		$locationRateId
	);

	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed (create employee)');
	}
	$newId = $stmt->insert_id;
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee created', 'employee_id' => $newId]);
	exit;
}

// UPDATE employee
if ($action === 'update') {
	global $conn;

	$employeeId    = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
	$employeeCode  = trim($_POST['employee_code'] ?? '');
	$firstName     = trim($_POST['first_name'] ?? '');
	$middleName    = trim($_POST['middle_name'] ?? '');
	$lastName      = trim($_POST['last_name'] ?? '');
	$nameExtension = trim($_POST['name_extension'] ?? '');
	$employeeType  = trim($_POST['employee_type'] ?? '');
	$sex           = trim($_POST['sex'] ?? '');
	$civilStatus   = trim($_POST['civil_status'] ?? '');
	$birthday      = trim($_POST['birthday'] ?? '');
	$contactNumber = trim($_POST['contact_number'] ?? '');
	$email         = trim($_POST['email'] ?? '');
	$address       = trim($_POST['address'] ?? '');
	$dateHired     = trim($_POST['date_hired'] ?? '');
	$baseRate      = trim($_POST['base_rate'] ?? '');
	$locationRateId = isset($_POST['location_rate_id']) && $_POST['location_rate_id'] !== ''
		? (int)$_POST['location_rate_id']
		: null;
	$sssNo        = trim($_POST['sss_no'] ?? '');
	$philhealthNo = trim($_POST['philhealth_no'] ?? '');
	$pagibigNo    = trim($_POST['pagibig_no'] ?? '');
	$status       = trim($_POST['status'] ?? 'Active');

	if (!$employeeId || !$employeeCode || !$firstName || !$lastName || !$employeeType) {
		json_error('Employee ID, employee code, first name, last name, and employee type are required');
	}

	// Validate contact number if provided
	if ($contactNumber !== '') {
		if (!preg_match('/^09\d{2}[-\s]?\d{3}[-\s]?\d{4}$/', $contactNumber)) {
			json_error('Invalid contact number format. Use 11-digit mobile starting with 09 (e.g. 0917-123-4567 or 09171234567).');
		}
	}

	// Validate government IDs
	validate_gov_ids(
		$sssNo,
		$philhealthNo,
		$pagibigNo,
		function (string $msg) {
			json_error($msg);
		}
	);

	$fullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($nameExtension ? ' ' . $nameExtension : ''));

	$birthdayVal  = ($birthday === '' ? null : $birthday);
	$dateHiredVal = ($dateHired === '' ? null : $dateHired);
	$baseRateVal  = ($baseRate === '' ? null : (float)$baseRate);

	// For GUARD and OIC, base_rate comes from selected location's daily_rate
	$upperType = strtoupper($employeeType);
	if ($upperType === 'GUARD' || $upperType === 'OIC') {
		if (!$locationRateId) {
			json_error('Default Location is required for GUARD and OIC employees.');
		}
		$stmtRate = $conn->prepare('SELECT daily_rate FROM location_rates WHERE location_rate_id = ? AND is_archived = 0');
		if (!$stmtRate) {
			json_error('Database error: prepare failed (location rate lookup)');
		}
		$stmtRate->bind_param('i', $locationRateId);
		$stmtRate->execute();
		$stmtRate->bind_result($dailyRate);
		if ($stmtRate->fetch()) {
			$baseRateVal = (float)$dailyRate;
		} else {
			$stmtRate->close();
			json_error('Invalid default location selected for GUARD/OIC employee.');
		}
		$stmtRate->close();
	}

	// Ensure employee_code is unique for other employees
	$check = $conn->prepare('SELECT employee_id FROM employees WHERE employee_code = ? AND employee_id != ? AND is_archived = 0');
	if (!$check) {
		json_error('Database error: prepare failed');
	}
	$check->bind_param('si', $employeeCode, $employeeId);
	$check->execute();
	$check->store_result();
	if ($check->num_rows > 0) {
		$check->close();
		json_error('Employee code already exists for another employee');
	}
	$check->close();

	// Ensure SSS number is unique for other employees (if provided)
	if ($sssNo !== '') {
		$checkSss = $conn->prepare('SELECT employee_id FROM employees WHERE sss_no = ? AND employee_id != ? AND is_archived = 0');
		if (!$checkSss) {
			json_error('Database error: prepare failed');
		}
		$checkSss->bind_param('si', $sssNo, $employeeId);
		$checkSss->execute();
		$checkSss->store_result();
		if ($checkSss->num_rows > 0) {
			$checkSss->close();
			json_error('SSS number already exists for another employee');
		}
		$checkSss->close();
	}

	// Ensure PhilHealth number is unique for other employees (if provided)
	if ($philhealthNo !== '') {
		$checkPhil = $conn->prepare('SELECT employee_id FROM employees WHERE philhealth_no = ? AND employee_id != ? AND is_archived = 0');
		if (!$checkPhil) {
			json_error('Database error: prepare failed');
		}
		$checkPhil->bind_param('si', $philhealthNo, $employeeId);
		$checkPhil->execute();
		$checkPhil->store_result();
		if ($checkPhil->num_rows > 0) {
			$checkPhil->close();
			json_error('PhilHealth number already exists for another employee');
		}
		$checkPhil->close();
	}

	// Ensure Pag-IBIG number is unique for other employees (if provided)
	if ($pagibigNo !== '') {
		$checkPagibig = $conn->prepare('SELECT employee_id FROM employees WHERE pagibig_no = ? AND employee_id != ? AND is_archived = 0');
		if (!$checkPagibig) {
			json_error('Database error: prepare failed');
		}
		$checkPagibig->bind_param('si', $pagibigNo, $employeeId);
		$checkPagibig->execute();
		$checkPagibig->store_result();
		if ($checkPagibig->num_rows > 0) {
			$checkPagibig->close();
			json_error('Pag-IBIG number already exists for another employee');
		}
		$checkPagibig->close();
	}

	$stmt = $conn->prepare('UPDATE employees SET
		employee_code = ?, full_name = ?, first_name = ?, middle_name = ?, last_name = ?, name_extension = ?,
		sex = ?, civil_status = ?, birthday = ?, contact_number = ?, email = ?, address = ?,
		date_hired = ?, employee_type = ?,
		base_rate = ?, sss_no = ?, philhealth_no = ?, pagibig_no = ?, status = ?, location_rate_id = ?
		WHERE employee_id = ?');
	if (!$stmt) {
		json_error('Database error: prepare failed (update employee)');
	}

	$stmt->bind_param(
		'sssssssssssssssssssii',
		$employeeCode,
		$fullName,
		$firstName,
		$middleName,
		$lastName,
		$nameExtension,
		$sex,
		$civilStatus,
		$birthdayVal,
		$contactNumber,
		$email,
		$address,
		$dateHiredVal,
		$employeeType,
		$baseRateVal,
		$sssNo,
		$philhealthNo,
		$pagibigNo,
		$status,
		$locationRateId,
		$employeeId
	);

	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed (update employee)');
	}
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee updated']);
	exit;
}

// ARCHIVE employee (soft delete)
if ($action === 'archive') {
	global $conn;
	$employeeId = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
	if (!$employeeId) {
		json_error('Invalid employee ID');
	}

	$stmt = $conn->prepare('UPDATE employees SET is_archived = 1, status = "Inactive" WHERE employee_id = ?');
	if (!$stmt) {
		json_error('Database error: prepare failed');
	}
	$stmt->bind_param('i', $employeeId);
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee archived']);
	exit;
}

// ARCHIVE ALL employees (soft delete all)
if ($action === 'archive_all') {
	global $conn;
	$stmt = $conn->prepare('UPDATE employees SET is_archived = 1, status = "Inactive" WHERE is_archived = 0');
	if (!$stmt) {
		json_error('Database error: prepare failed');
	}
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$affected = $stmt->affected_rows;
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'All employees archived', 'affected' => $affected]);
	exit;
}

// DELETE employee (hard delete) - not used in UI, kept for completeness
if ($action === 'delete') {
	global $conn;
	$employeeId = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
	if (!$employeeId) {
		json_error('Invalid employee ID');
	}

	$stmt = $conn->prepare('DELETE FROM employees WHERE employee_id = ?');
	if (!$stmt) {
		json_error('Database error: prepare failed');
	}
	$stmt->bind_param('i', $employeeId);
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee deleted']);
	exit;
}

// Unknown action
json_error('Unknown action');