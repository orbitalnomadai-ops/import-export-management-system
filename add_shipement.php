<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];

include "./connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    iems_verify_csrf();
    $departure = filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $arrival = filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $weight_category = filter_input(INPUT_POST, 'weight_category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cost = filter_input(INPUT_POST, 'cost', FILTER_VALIDATE_FLOAT);
    $duration = trim((string)($_POST['duration'] ?? ''));
    if (!$departure || !$arrival || !$weight_category || $cost === false || $cost < 0 || $duration === '') {
        $_SESSION['message'] = 'Invalid shipment information.';
    } else {
        $stmt = $conn->prepare('INSERT INTO shipments (departure_location_id, arrival_location_id, weight_category_id, cost, duration) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('iiids', $departure, $arrival, $weight_category, $cost, $duration);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = 'New shipment added successfully.';
    }
}

// Fetch locations and weight categories
$locations = [];
$weight_categories = [];

$sql = "SELECT id, name FROM locations";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $locations[] = $row;
    }
}

$sql = "SELECT id, description FROM weight_categories";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $weight_categories[] = $row;
    }
}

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
    <title>Shipment - Registration</title>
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
                            <span><i class="fas fa-arrow-up me-1"></i> Shipment Registration</span>
                            <a href="manage_shipment.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <form action="" method="post">
<?php echo iems_csrf_field(); ?>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="departure">Departure Location:</label>
                                        <select name="departure" class="form-control" id="departure">
                                            <?php
                                            if (!empty($locations)) {
                                                foreach ($locations as $location) {
                                                    echo "<option value='" . $location['id'] . "'>" . $location['name'] . "</option>";
                                                }
                                            } else {
                                                echo "<option value=''>No locations available</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label for="arrival">Arrival Location:</label>
                                        <select name="arrival" class="form-control" id="arrival">
                                            <?php
                                            if (!empty($locations)) {
                                                foreach ($locations as $location) {
                                                    echo "<option value='" . $location['id'] . "'>" . $location['name'] . "</option>";
                                                }
                                            } else {
                                                echo "<option value=''>No locations available</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="weight_category">Weight Category:</label>
                                        <select name="weight_category" class="form-control" id="weight_category">
                                            <?php
                                            if (!empty($weight_categories)) {
                                                foreach ($weight_categories as $category) {
                                                    echo "<option value='" . $category['id'] . "'>" . $category['description'] . "</option>";
                                                }
                                            } else {
                                                echo "<option value=''>No weight categories available</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="cost">Cost:</label>
                                        <input type="number" class="form-control" name="cost" id="cost" required><br>
                                    </div>
                                    <div class="col">
                                        <label for="duration">Duration:</label>
                                        <input type="text" class="form-control" name="duration" id="duration" required><br>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Add Shipment</button>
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
