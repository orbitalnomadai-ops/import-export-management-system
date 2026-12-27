<?php
require_once __DIR__ . '/includes/security.php';
iems_require_login();
require_once __DIR__ . '/connect.php';
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
$departure = filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$arrival = filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$weightCategory = filter_input(INPUT_POST, 'weightCategory', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$departure || !$arrival || !$weightCategory) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid shipment selection.']);
    exit;
}
$stmt = $conn->prepare('SELECT cost, duration FROM shipments WHERE departure_location_id = ? AND arrival_location_id = ? AND weight_category_id = ? LIMIT 1');
$stmt->bind_param('iii', $departure, $arrival, $weightCategory);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
echo json_encode($row ? ['cost' => (float)$row['cost'], 'duration' => $row['duration']] : ['cost' => 0, 'duration' => 'N/A']);
