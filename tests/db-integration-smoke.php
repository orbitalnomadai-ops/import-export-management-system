<?php

declare(strict_types=1);

require_once __DIR__ . '/../connect.php';

// Verify the clean-install schema and exercise core relations inside a rollback-only transaction.
// Temiz kurulum şemasını doğrula ve temel ilişkileri yalnızca geri alınacak bir işlem içinde dene.
$requiredTables = ['tbl_employee', 'locations', 'weight_categories', 'shipments', 'exports'];
$tableResult = $conn->query("SHOW TABLES");
$existingTables = [];
while ($row = $tableResult->fetch_array(MYSQLI_NUM)) {
    $existingTables[] = $row[0];
}
foreach ($requiredTables as $table) {
    if (!in_array($table, $existingTables, true)) {
        throw new RuntimeException("Required table is missing: {$table}");
    }
}

$adminCheck = $conn->prepare("SELECT id, passwd FROM tbl_employee WHERE emp_role = 'admin' LIMIT 1");
$adminCheck->execute();
$admin = $adminCheck->get_result()->fetch_assoc();
$adminCheck->close();
if (!$admin || !password_verify((string)getenv('IEMS_BOOTSTRAP_ADMIN_PASSWORD'), $admin['passwd'])) {
    throw new RuntimeException('CLI bootstrap did not create the expected hashed administrator.');
}

$conn->begin_transaction();
try {
    $location = $conn->prepare('INSERT INTO locations (name, country) VALUES (?, ?)');
    $fromName = 'Test Departure';
    $toName = 'Test Arrival';
    $country = 'Test Country';
    $location->bind_param('ss', $fromName, $country);
    $location->execute();
    $fromId = $conn->insert_id;
    $location->bind_param('ss', $toName, $country);
    $location->execute();
    $toId = $conn->insert_id;
    $location->close();

    $category = $conn->prepare('INSERT INTO weight_categories (description) VALUES (?)');
    $categoryName = 'Test Per Kilogram';
    $category->bind_param('s', $categoryName);
    $category->execute();
    $categoryId = $conn->insert_id;
    $category->close();

    $cost = 12.50;
    $duration = '2 days';
    $shipment = $conn->prepare('INSERT INTO shipments (departure_location_id, arrival_location_id, weight_category_id, cost, duration) VALUES (?, ?, ?, ?, ?)');
    $shipment->bind_param('iiids', $fromId, $toId, $categoryId, $cost, $duration);
    $shipment->execute();
    $shipment->close();

    // The tariff key must reject a second row for the same route and category.
    // Tarife anahtarı aynı rota ve kategori için ikinci kaydı reddetmelidir.
    $duplicateRejected = false;
    try {
        $duplicateShipment = $conn->prepare('INSERT INTO shipments (departure_location_id, arrival_location_id, weight_category_id, cost, duration) VALUES (?, ?, ?, ?, ?)');
        $duplicateShipment->bind_param('iiids', $fromId, $toId, $categoryId, $cost, $duration);
        $duplicateShipment->execute();
        $duplicateShipment->close();
    } catch (mysqli_sql_exception $expected) {
        $duplicateRejected = ((int)$expected->getCode() === 1062);
    }
    if (!$duplicateRejected) {
        throw new RuntimeException('The database did not reject a duplicate route/category tariff.');
    }

    $package = 'Synthetic test package';
    $weight = 4.25;
    $unitCost = $cost;
    $totalCost = round($cost * $weight, 2);
    $today = date('Y-m-d');
    $employeeId = (int)$admin['id'];
    $mode = 'air';
    $receiver = 'Receiver Example';
    $receiverContact = '+10000000000';
    $sender = 'Sender Example';
    $senderContact = '+10000000001';
    $export = $conn->prepare('INSERT INTO exports (pac_name, departure_location_id, arrival_location_id, num_kg, weight_category_id, unit_cost, total_cost, duration, date, emp_name_id, way_sending, re_name, re_con, se_name, se_con) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $export->bind_param('siididdssisssss', $package, $fromId, $toId, $weight, $categoryId, $unitCost, $totalCost, $duration, $today, $employeeId, $mode, $receiver, $receiverContact, $sender, $senderContact);
    $export->execute();
    $exportId = $conn->insert_id;
    $export->close();

    $verify = $conn->prepare('SELECT x.total_cost, e.email FROM exports x INNER JOIN tbl_employee e ON e.id = x.emp_name_id WHERE x.id = ? LIMIT 1');
    $verify->bind_param('i', $exportId);
    $verify->execute();
    $saved = $verify->get_result()->fetch_assoc();
    $verify->close();
    if (!$saved || abs((float)$saved['total_cost'] - $totalCost) > 0.001 || $saved['email'] !== 'phase3-admin@example.invalid') {
        throw new RuntimeException('Export insert/join smoke test failed.');
    }

    echo "Import/Export database integration smoke test passed; synthetic transaction will be rolled back.\n";
} finally {
    $conn->rollback();
    $conn->close();
}
