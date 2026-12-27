<?php
require_once __DIR__ . '/../includes/security.php';
iems_require_login();
iems_require_post();
require_once __DIR__ . '/../connect.php';

$fields = [
    'pacName' => trim((string)($_POST['pacName'] ?? '')),
    'departure' => filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
    'arrival' => filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
    'num_kg' => filter_input(INPUT_POST, 'num_kg', FILTER_VALIDATE_FLOAT),
    'weight_category' => filter_input(INPUT_POST, 'weight_category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
    'duration' => trim((string)($_POST['duration'] ?? '')),
    'date' => date('Y-m-d'),
    'way_sending' => trim((string)($_POST['way_sending'] ?? '')),
    'reName' => trim((string)($_POST['reName'] ?? '')),
    'reCon' => trim((string)($_POST['reCon'] ?? '')),
    'seName' => trim((string)($_POST['seName'] ?? '')),
    'seCon' => trim((string)($_POST['seCon'] ?? '')),
];

if ($fields['pacName'] === '' || !$fields['departure'] || !$fields['arrival'] || $fields['departure'] === $fields['arrival'] || $fields['num_kg'] === false || $fields['num_kg'] <= 0 || !$fields['weight_category'] || !in_array($fields['way_sending'], ['air', 'maritime', 'land'], true) || $fields['reName'] === '' || $fields['reCon'] === '' || $fields['seName'] === '' || $fields['seCon'] === '') {
    http_response_code(400);
    exit('Invalid export information.');
}

// Derive the employee, shipment price and duration from trusted database records.
// Çalışanı, gönderi fiyatını ve süreyi güvenilir veritabanı kayıtlarından al.
$employeeStmt = $conn->prepare('SELECT id FROM tbl_employee WHERE email = ? LIMIT 1');
$employeeStmt->bind_param('s', $_SESSION['email']);
$employeeStmt->execute();
$employee = $employeeStmt->get_result()->fetch_assoc();
$employeeStmt->close();
if (!$employee) {
    http_response_code(403);
    exit('The signed-in account is not linked to an employee record.');
}

$shipmentStmt = $conn->prepare('SELECT cost, duration FROM shipments WHERE departure_location_id = ? AND arrival_location_id = ? AND weight_category_id = ? LIMIT 1');
$shipmentStmt->bind_param('iii', $fields['departure'], $fields['arrival'], $fields['weight_category']);
$shipmentStmt->execute();
$shipment = $shipmentStmt->get_result()->fetch_assoc();
$shipmentStmt->close();
if (!$shipment) {
    http_response_code(400);
    exit('No shipment tariff exists for the selected route and weight category.');
}

$unitCost = (float)$shipment['cost'];
// Preserve the existing form's published rule: category ID 1 is a flat charge; other categories multiply by weight.
// Mevcut formdaki kuralı koru: 1 numaralı kategori sabit ücrettir; diğer kategoriler ağırlıkla çarpılır.
$totalCost = round(
    ((int)$fields['weight_category'] === 1) ? $unitCost : $unitCost * (float)$fields['num_kg'],
    2
);
$duration = (string)$shipment['duration'];
$employeeId = (int)$employee['id'];

$sql = 'INSERT INTO exports (pac_name, departure_location_id, arrival_location_id, num_kg, weight_category_id, unit_cost, total_cost, duration, date, emp_name_id, way_sending, re_name, re_con, se_name, se_con) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
$stmt = $conn->prepare($sql);
$stmt->bind_param('siididdssisssss', $fields['pacName'], $fields['departure'], $fields['arrival'], $fields['num_kg'], $fields['weight_category'], $unitCost, $totalCost, $duration, $fields['date'], $employeeId, $fields['way_sending'], $fields['reName'], $fields['reCon'], $fields['seName'], $fields['seCon']);
$stmt->execute();
$stmt->close();
$_SESSION['message'] = 'Export record saved.';
header('Location: ../manage_exports.php');
exit;
