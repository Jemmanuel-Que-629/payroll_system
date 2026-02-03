<?php
// Bulk employee import (CSV, all-or-nothing) for HR

require_once __DIR__ . '/../../app/config.php';
protect_page(1);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['employee_file']) || $_FILES['employee_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$tmpName = $_FILES['employee_file']['tmp_name'];

$handle = fopen($tmpName, 'r');
if (!$handle) {
    echo json_encode(['success' => false, 'message' => 'Unable to open uploaded file']);
    exit;
}

// Expect a header row
$header = fgetcsv($handle);
if ($header === false) {
    fclose($handle);
    echo json_encode(['success' => false, 'message' => 'Empty file']);
    exit;
}

// Normalize header names to lower-case
$map = [];
foreach ($header as $idx => $col) {
    $key = strtolower(trim($col));
    $map[$key] = $idx;
}

$requiredCols = ['employee_code','first_name','last_name','employee_type'];
foreach ($requiredCols as $col) {
    if (!array_key_exists($col, $map)) {
        fclose($handle);
        echo json_encode(['success' => false, 'message' => "Missing required column: $col"]);
        exit;
    }
}

$conn->begin_transaction();

$line = 1; // already consumed header
$inserted = 0;

try {
    while (($row = fgetcsv($handle)) !== false) {
        $line++;
        if (count($row) === 1 && trim($row[0]) === '') {
            continue; // skip empty lines
        }

        $get = function(string $name) use ($map, $row): string {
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
        $position      = $get('position');
        $department    = $get('department');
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

        // Validate employee_type
        $validTypes = ['GUARD','HR','ACCOUNTING','OIC'];
        if (!in_array($employeeType, $validTypes, true)) {
            throw new Exception("Invalid employee_type '$employeeType' at line $line");
        }

        // Ensure employee_code is globally unique among non-archived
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

        // Resolve location_rate_id if location_name provided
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

        $baseRateVal  = ($baseRate === '' ? null : (float)$baseRate);
        $birthdayVal  = ($birthday === '' ? null : $birthday);
        $dateHiredVal = ($dateHired === '' ? null : $dateHired);

        $stmt = $conn->prepare('INSERT INTO employees (
            employee_code, full_name, first_name, middle_name, last_name, name_extension,
            sex, civil_status, birthday, contact_number, email, address,
            date_hired, employee_type, position, department,
            base_rate, sss_no, philhealth_no, pagibig_no, status, location_rate_id, is_archived
        ) VALUES (
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, 0
        )');
        if (!$stmt) {
            throw new Exception('Database error: prepare failed (insert employee)');
        }

        $stmt->bind_param(
            'sssssssssssssssssssssi',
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
            $position,
            $department,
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
        'success' => true,
        'message' => 'Employees imported successfully',
        'inserted' => $inserted
    ]);
    exit;
} catch (Exception $e) {
    $conn->rollback();
    fclose($handle);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
