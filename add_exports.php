<?php
require_once __DIR__ . '/includes/security.php';
iems_require_login();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

date_default_timezone_set('Africa/Douala');

include "connect.php";

// Fetch locations
$locations_sql = "SELECT id, name FROM locations";
$locations_result = $conn->query($locations_sql);

// Store locations in an array
$locations = [];
while ($location = $locations_result->fetch_assoc()) {
    $locations[] = $location;
}

// Fetch employees
$employees_stmt = $conn->prepare('SELECT id, full_name, email FROM tbl_employee WHERE email = ? LIMIT 1');
$employees_stmt->bind_param('s', $email);
$employees_stmt->execute();
$employees_result = $employees_stmt->get_result();

// Fetch weight categories
$weight_categories_sql = "SELECT id, description FROM weight_categories";
$weight_categories_result = $conn->query($weight_categories_sql);

$employees_stmt->close();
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
    <title>Exports - Add Exports</title>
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
                    <h1 class="mt-4">Exports</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Add exports</li>
                    </ol>
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-arrow-up me-1"></i> Export Registration</span>
                            <a href="manage_exports.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <form action="./controller/insertExport.php" method="post" id="insertForm">
<?php echo iems_csrf_field(); ?>
                                <div class="mb-3">
                                    <label class="form-label">Name and nature of the package:</label>
                                    <input type="text" class="form-control" name="pacName" placeholder="" required>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Departure location:</label>
                                        <select id="departure" name="departure" class="form-control" required>
                                            <?php foreach ($locations as $location) { ?>
                                                <option value="<?= (int)$location['id'] ?>"><?= $h($location['name']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Arrival location:</label>
                                        <select id="arrival" name="arrival" class="form-control" required>
                                            <?php foreach ($locations as $location) { ?>
                                                <option value="<?= (int)$location['id'] ?>"><?= $h($location['name']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Number of kg:</label>
                                        <input type="number" id="num_kg" class="form-control" name="num_kg" value="0" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Weight category:</label>
                                        <select id="weight_category" name="weight_category" class="form-control" required>
                                            <?php while ($weight_category = $weight_categories_result->fetch_assoc()) { ?>
                                                <option value="<?= (int)$weight_category['id'] ?>"><?= $h($weight_category['description']) ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Unit Package cost/cost per kg:</label>
                                        <input type="number" id="unit_cost" class="form-control" name="unit_cost" required readonly>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Total cost:</label>
                                        <input type="number" id="total_cost" class="form-control" name="total" required readonly>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <div class="mb-3">
                                            <label class="form-label">Duration</label>
                                            <input type="text" id="duration" class="form-control" name="duration" placeholder="" required readonly>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="mb-3">
                                            <label class="form-label">Today's date</label>
                                            <input type="text" class="form-control" id="date" name="date" value="<?php echo date('d-m-Y'); ?>" readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <div class="mb-3">
                                            <label class="form-label">Employee name</label>
                                            <select name="emp_name" class="form-control" required>
                                                <?php while ($employee = $employees_result->fetch_assoc()) { ?>
                                                    <option value="<?= (int)$employee['id'] ?>"><?= $h($employee['full_name']) ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Way of sending</label>
                                        <select name="way_sending" class="form-control" required>
                                            <option value="air">air</option>
                                            <option value="maritime">maritime</option>
                                            <option value="land">land</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Name of receiver</label>
                                        <input type="text" class="form-control" name="reName" placeholder="" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Contact of receiver</label>
                                        <input type="text" class="form-control" name="reCon" placeholder="" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Name of sender</label>
                                        <input type="text" class="form-control" name="seName" placeholder="" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Contact of sender</label>
                                        <input type="text" class="form-control" name="seCon" placeholder="" required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Save</button>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
    <script src="assets/demo/chart-area-demo.js"></script>
    <script src="assets/demo/chart-bar-demo.js"></script>
    <script src="assets/demo/chart-pie-demo.js"></script>
    <script>
        $(document).ready(function() {
            function updateCostAndDuration() {
                var departure = $('#departure').val();
                var arrival = $('#arrival').val();
                var weightCategory = $('#weight_category').val();
                var numKg = $('#num_kg').val();

                if (departure && arrival && weightCategory) {
                    $.ajax({
                        url: './getShipmentCost.php',
                        type: 'POST',
                        data: {
                            departure: departure,
                            arrival: arrival,
                            weightCategory: weightCategory
                        },
                        success: function(response) {
                            var data = JSON.parse(response);
                            var unitCost = data.cost;
                            var duration = data.duration;

                            $('#unit_cost').val(unitCost);
                            $('#duration').val(duration);

                            // Calculate the total cost
                            var totalCost = unitCost * numKg;
                            if (weightCategory == '1') { // Assuming the smallest weight category has ID '1'
                                totalCost = unitCost;
                            }
                            $('#total_cost').val(totalCost);
                        }
                    });
                }
            }

            $('#departure, #arrival, #weight_category, #num_kg').on('change', function() {
                updateCostAndDuration();
            });
        });
    </script>
</body>
</html>
