<?php
require_once __DIR__ . '/includes/security.php';
iems_require_login();
iems_require_post();
require_once __DIR__ . '/connect.php';

$id = filter_input(INPUT_POST, 'userID', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid export identifier.');
}

$isAdmin = strtolower((string)($_SESSION['user_type'] ?? '')) === 'admin';
if ($isAdmin) {
    $stmt = $conn->prepare('SELECT x.*, e.full_name AS employee_name FROM exports x LEFT JOIN tbl_employee e ON e.id = x.emp_name_id WHERE x.id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
} else {
    $stmt = $conn->prepare('SELECT x.*, e.full_name AS employee_name FROM exports x INNER JOIN tbl_employee e ON e.id = x.emp_name_id WHERE x.id = ? AND e.email = ? LIMIT 1');
    $stmt->bind_param('is', $id, $_SESSION['email']);
}
$stmt->execute();
$export = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$export) {
    http_response_code(404);
    exit('Export record not found.');
}

$locations = $conn->query('SELECT id, name FROM locations');
$locationsArray = $locations->fetch_all(MYSQLI_ASSOC);
$locations->close();
$conn->close();
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>View Export</title>
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">
    <?php include './bars/navbar.php'; ?>
    <div id="layoutSidenav">
        <?php include './bars/sidebar.php'; ?>
        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="mt-4">View Export</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">View Export</li>
                    </ol>
                    <div class="card mb-4">
                        <div class="card-header"><i class="fas fa-eye me-1"></i> View Export</div>
                        <div class="card-body">
                            <form>
                                <div class="mb-3">
                                    <label class="form-label">Name and nature of the package:</label>
                                    <input type="text" class="form-control" value="<?= $h($export['pac_name'] ?? '') ?>" readonly>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Departure Location:</label>
                                        <select class="form-control" disabled>
                                            <?php foreach ($locationsArray as $location): ?>
                                                <option value="<?= (int)$location['id'] ?>" <?= (int)$location['id'] === (int)$export['departure_location_id'] ? 'selected' : '' ?>><?= $h($location['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Arrival Location:</label>
                                        <select class="form-control" disabled>
                                            <?php foreach ($locationsArray as $location): ?>
                                                <option value="<?= (int)$location['id'] ?>" <?= (int)$location['id'] === (int)$export['arrival_location_id'] ? 'selected' : '' ?>><?= $h($location['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col"><label class="form-label">Number of kg:</label><input class="form-control" value="<?= $h($export['num_kg'] ?? '') ?>" readonly></div>
                                    <div class="col"><label class="form-label">Weight category:</label><input class="form-control" value="<?= (int)($export['weight_category_id'] ?? 0) ?>" readonly></div>
                                    <div class="col"><label class="form-label">Unit Package cost/cost per kg:</label><input class="form-control" value="<?= $h($export['unit_cost'] ?? '') ?>" readonly></div>
                                    <div class="col"><label class="form-label">Total cost:</label><input class="form-control" value="<?= $h($export['total_cost'] ?? '') ?>" readonly></div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col"><label class="form-label">Duration:</label><input class="form-control" value="<?= $h($export['duration'] ?? '') ?>" readonly></div>
                                    <div class="col"><label class="form-label">Date of deposit:</label><input class="form-control" value="<?= $h($export['date'] ?? '') ?>" readonly></div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col"><label class="form-label">Employee name:</label><input class="form-control" value="<?= $h($export['employee_name'] ?? '') ?>" readonly></div>
                                    <div class="col"><label class="form-label">Way of sending:</label><input class="form-control" value="<?= $h($export['way_sending'] ?? '') ?>" readonly></div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col"><label class="form-label">Name of receiver:</label><input class="form-control" value="<?= $h($export['re_name'] ?? '') ?>" readonly></div>
                                    <div class="col"><label class="form-label">Contact of receiver:</label><input class="form-control" value="<?= $h($export['re_con'] ?? '') ?>" readonly></div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col"><label class="form-label">Name of sender:</label><input class="form-control" value="<?= $h($export['se_name'] ?? '') ?>" readonly></div>
                                    <div class="col"><label class="form-label">Contact of sender:</label><input class="form-control" value="<?= $h($export['se_con'] ?? '') ?>" readonly></div>
                                </div>
                                <div class="modal-footer"><a href="manage_exports.php" class="btn btn-secondary">Back</a></div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
            <?php include './bars/footer.php'; ?>
        </div>
    </div>
</body>
</html>
