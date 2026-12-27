<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];

include "connect.php";

$id = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid shipment identifier.');
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    iems_verify_csrf();
    $departure = filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $arrival = filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $weight_category = filter_input(INPUT_POST, 'weight_category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cost = filter_input(INPUT_POST, 'cost', FILTER_VALIDATE_FLOAT);
    $duration = trim((string)($_POST['duration'] ?? ''));
    if (!$departure || !$arrival || !$weight_category || $cost === false || $cost < 0 || $duration === '') {
        http_response_code(400);
        exit('Invalid shipment information.');
    }
    $stmt = $conn->prepare('UPDATE shipments SET departure_location_id=?, arrival_location_id=?, weight_category_id=?, cost=?, duration=? WHERE id=?');
    $stmt->bind_param('iiidsi', $departure, $arrival, $weight_category, $cost, $duration, $id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['message'] = 'Shipment updated successfully.';
}

$locations = $conn->query("SELECT id, name FROM locations");
$weight_categories = $conn->query("SELECT id, description FROM weight_categories");

// Fetch all locations into an array
$locations_array = [];
while ($location = $locations->fetch_assoc()) {
    $locations_array[] = $location;
}

// Close the locations result set
$locations->close();

$stmt = $conn->prepare('SELECT id, departure_location_id, arrival_location_id, weight_category_id, cost, duration FROM shipments WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    http_response_code(404);
    exit('Shipment not found.');
}

// Close the database connection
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
    <title>Shipment - Update</title>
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
                    <h1 class="mt-4">Shipment</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Shipment</li>
                    </ol>

                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-arrow-up me-1"></i> Shipment Update</span>
                            <a href="manage_shipment.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <form action="" method="post">
<?php echo iems_csrf_field(); ?>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="departure">Departure Location:</label>
                                        <select name="departure" class="form-control" id="departure">
                                            <?php foreach ($locations_array as $location) { ?>
                                                <option value="<?= (int)$location['id'] ?>" <?= (int)$location['id'] === (int)$row['departure_location_id'] ? 'selected' : '' ?>><?= iems_escape($location['name']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label for="arrival">Arrival Location:</label>
                                        <select name="arrival" class="form-control" id="arrival">
                                            <?php foreach ($locations_array as $location) { ?>
                                                <option value="<?= (int)$location['id'] ?>" <?= (int)$location['id'] === (int)$row['arrival_location_id'] ? 'selected' : '' ?>><?= iems_escape($location['name']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="weight_category">Weight Category:</label>
                                        <select name="weight_category" class="form-control" id="weight_category">
                                            <?php while ($weight_category = $weight_categories->fetch_assoc()) { ?>
                                                <option value="<?= (int)$weight_category['id'] ?>" <?= (int)$weight_category['id'] === (int)$row['weight_category_id'] ? 'selected' : '' ?>><?= iems_escape($weight_category['description']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="cost">Cost:</label>
                                        <input type="number" class="form-control" name="cost" value="<?php echo iems_escape($row['cost']); ?>" id="cost" required><br>
                                    </div>
                                    <div class="col">
                                        <label for="duration">Duration:</label>
                                        <input type="text" class="form-control" name="duration" value="<?php echo iems_escape($row['duration']); ?>" id="duration" required><br>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Update Shipment</button>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="js/scripts.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
    <script src="assets/demo/chart-area-demo.js"></script>
    <script src="assets/demo/chart-bar-demo.js"></script>
    <script src="assets/demo/chart-pie-demo.js"></script>
</body>

</html>
