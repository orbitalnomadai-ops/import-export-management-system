<?php
require_once __DIR__ . '/includes/security.php';
iems_require_login();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];
$isAdmin = strtolower((string)$userType) === 'admin';
include "connect.php";
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$id = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid export identifier.');
}

// Only administrators or the employee who owns the export may edit it.
if ($isAdmin) {
    $ownerQuery = $conn->prepare('SELECT x.*, e.full_name AS emp_name FROM exports x LEFT JOIN tbl_employee e ON e.id = x.emp_name_id WHERE x.id = ? LIMIT 1');
    $ownerQuery->bind_param('i', $id);
} else {
    $ownerQuery = $conn->prepare('SELECT x.*, e.full_name AS emp_name FROM exports x INNER JOIN tbl_employee e ON e.id = x.emp_name_id WHERE x.id = ? AND e.email = ? LIMIT 1');
    $ownerQuery->bind_param('is', $id, $email);
}
$ownerQuery->execute();
$export = $ownerQuery->get_result()->fetch_assoc();
$ownerQuery->close();
if (!$export) {
    http_response_code(404);
    exit('Export not found or access denied.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    iems_verify_csrf();
    $postedId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $pacName = trim((string)($_POST['pacName'] ?? ''));
    $departure = filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $arrival = filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $numKg = filter_input(INPUT_POST, 'num_kg', FILTER_VALIDATE_FLOAT);
    $weightCategory = filter_input(INPUT_POST, 'weight_category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $waySending = trim((string)($_POST['way_sending'] ?? ''));
    $reName = trim((string)($_POST['reName'] ?? ''));
    $reCon = trim((string)($_POST['reCon'] ?? ''));
    $seName = trim((string)($_POST['seName'] ?? ''));
    $seCon = trim((string)($_POST['seCon'] ?? ''));

    if ($postedId !== $id || $pacName === '' || !$departure || !$arrival || $departure === $arrival || $numKg === false || $numKg <= 0 || !$weightCategory || !in_array($waySending, ['air', 'maritime', 'land'], true) || $reName === '' || $reCon === '' || $seName === '' || $seCon === '') {
        http_response_code(400);
        exit('Invalid export data.');
    }

    // Recalculate financial and duration fields from the trusted shipment tariff.
    $tariff = $conn->prepare('SELECT cost, duration FROM shipments WHERE departure_location_id = ? AND arrival_location_id = ? AND weight_category_id = ? LIMIT 1');
    $tariff->bind_param('iii', $departure, $arrival, $weightCategory);
    $tariff->execute();
    $tariffRow = $tariff->get_result()->fetch_assoc();
    $tariff->close();
    if (!$tariffRow) {
        http_response_code(400);
        exit('No shipment tariff exists for the selected route and weight category.');
    }
    $unitCost = (float)$tariffRow['cost'];
    // Preserve the existing application rule until the business owner confirms the tariff model.
    $totalCost = ($weightCategory === 1) ? $unitCost : $unitCost * (float)$numKg;
    $duration = (string)$tariffRow['duration'];

    if ($isAdmin) {
        $update = $conn->prepare('UPDATE exports SET pac_name=?, departure_location_id=?, arrival_location_id=?, num_kg=?, weight_category_id=?, unit_cost=?, total_cost=?, duration=?, way_sending=?, re_name=?, re_con=?, se_name=?, se_con=? WHERE id=?');
        $update->bind_param('siididdssssssi', $pacName, $departure, $arrival, $numKg, $weightCategory, $unitCost, $totalCost, $duration, $waySending, $reName, $reCon, $seName, $seCon, $id);
    } else {
        $update = $conn->prepare('UPDATE exports x INNER JOIN tbl_employee e ON e.id = x.emp_name_id SET x.pac_name=?, x.departure_location_id=?, x.arrival_location_id=?, x.num_kg=?, x.weight_category_id=?, x.unit_cost=?, x.total_cost=?, x.duration=?, x.way_sending=?, x.re_name=?, x.re_con=?, x.se_name=?, x.se_con=? WHERE x.id=? AND e.email=?');
        $update->bind_param('siididdssssssis', $pacName, $departure, $arrival, $numKg, $weightCategory, $unitCost, $totalCost, $duration, $waySending, $reName, $reCon, $seName, $seCon, $id, $email);
    }
    $update->execute();
    $update->close();
    $_SESSION['message'] = 'Export record updated.';
    header('Location: manage_exports.php');
    exit;
}

$locationsResult = $conn->query('SELECT id, name FROM locations');
$locations = $locationsResult->fetch_all(MYSQLI_ASSOC);
$weightCategoriesResult = $conn->query('SELECT id, description FROM weight_categories');
$weightCategories = $weightCategoriesResult->fetch_all(MYSQLI_ASSOC);
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Edit Export</title>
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
                    <h1 class="mt-4">Edit Export</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Edit Export</li>
                    </ol>
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-edit me-1"></i> Edit Export</span>
                            <a href="manage_exports.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <form action="" method="post">
<?php echo iems_csrf_field(); ?>
                                <input type="hidden" name="id" value="<?= (int)$export['id'] ?>">
                                <div class="mb-3">
                                    <label class="form-label">Name and nature of the package:</label>
                                    <input type="text" class="form-control" name="pacName" value="<?= $h($export['pac_name']) ?>" required>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Departure location:</label>
                                        <select name="departure" class="form-control" required>
                                            <?php foreach ($locations as $location) { ?>
                                                <option value="<?= (int)$location['id'] ?>" <?= (int)$export['departure_location_id'] === (int)$location['id'] ? 'selected' : '' ?>><?= $h($location['name']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Arrival location:</label>
                                        <select name="arrival" class="form-control" required>
                                            <?php foreach ($locations as $location) { ?>
                                                <option value="<?= (int)$location['id'] ?>" <?= (int)$export['arrival_location_id'] === (int)$location['id'] ? 'selected' : '' ?>><?= $h($location['name']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Number of kg:</label>
                                        <input type="number" class="form-control" name="num_kg" value="<?= $h($export['num_kg']) ?>" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Weight category:</label>
                                        <select name="weight_category" class="form-control" required>
                                            <?php foreach ($weightCategories as $weight_category) { ?>
                                                <option value="<?= (int)$weight_category['id'] ?>" <?= (int)$export['weight_category_id'] === (int)$weight_category['id'] ? 'selected' : '' ?>><?= $h($weight_category['description']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Unit Package cost/cost per kg:</label>
                                        <input type="number" class="form-control" disabled value="<?= $h($export['unit_cost'] ?? '') ?>" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Total cost:</label>
                                        <input type="number" class="form-control" disabled value="<?= $h($export['total_cost'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <div class="mb-3">
                                            <label class="form-label">Duration</label>
                                            <input type="text" class="form-control" disabled value="<?= $h($export['duration'] ?? '') ?>" required>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="mb-3">
                                            <label class="form-label">Employee name</label>
                                            <input type="text" class="form-control" value="<?= $h($export['emp_name'] ?? '') ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Way of sending</label>
                                        <select name="way_sending" class="form-control" required>
                                            <option value="air" <?php if ($export['way_sending'] == 'air') echo 'selected'; ?>>air</option>
                                            <option value="maritime" <?php if ($export['way_sending'] == 'maritime') echo 'selected'; ?>>maritime</option>
                                            <option value="land" <?php if ($export['way_sending'] == 'land') echo 'selected'; ?>>land</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Name of receiver</label>
                                        <input type="text" class="form-control" name="reName" value="<?= $h($export['re_name'] ?? '') ?>" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Contact of receiver</label>
                                        <input type="text" class="form-control" name="reCon" value="<?= $h($export['re_con'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Name of sender</label>
                                        <input type="text" class="form-control" name="seName" value="<?= $h($export['se_name'] ?? '') ?>" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Contact of sender</label>
                                        <input type="text" class="form-control" name="seCon" value="<?= $h($export['se_con'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer small text-muted"></div>
                    </div>
                </div>
            </main>
            <?php include './bars/footer.php'; ?>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="js/scripts.js"></script>
</body>
</html>
