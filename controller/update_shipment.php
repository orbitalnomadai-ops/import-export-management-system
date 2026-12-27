<?php
require_once __DIR__ . '/../includes/security.php';
iems_require_admin();
iems_require_post();
require_once __DIR__ . '/../connect.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$departure = filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$arrival = filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$weightCategory = filter_input(INPUT_POST, 'weight_category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$cost = filter_input(INPUT_POST, 'cost', FILTER_VALIDATE_FLOAT);
$duration = trim((string)($_POST['duration'] ?? ''));

if (!$id || !$departure || !$arrival || !$weightCategory || $cost === false || $cost < 0 || $duration === '') {
    http_response_code(400);
    exit('Invalid shipment data.');
}
$stmt = $conn->prepare('UPDATE shipments SET departure_location_id = ?, arrival_location_id = ?, weight_category_id = ?, cost = ?, duration = ? WHERE id = ?');
$stmt->bind_param('iiidsi', $departure, $arrival, $weightCategory, $cost, $duration, $id);
$stmt->execute();
$_SESSION['message'] = 'Shipment update processed.';
$stmt->close();
header('Location: ../manage_shipment.php');
exit;
