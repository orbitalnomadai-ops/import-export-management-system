<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];

include "./connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    iems_verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $country = trim((string)($_POST['country'] ?? ''));
    if ($name === '' || $country === '') {
        $_SESSION['message'] = 'Location name and country are required.';
    } else {
        $stmt = $conn->prepare('INSERT INTO locations (name, country) VALUES (?, ?)');
        $stmt->bind_param('ss', $name, $country);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = 'New location added successfully.';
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
                    <h1 class="mt-4">Country</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.php">Dashhboard</a></li>
                        <li class="breadcrumb-item active">Country</li>
                    </ol>

                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-arrow-up me-1"></i> Country Registration</span> 
                            <a href="manage_location.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <form action="" method="post" id="insertForm">
<?php echo iems_csrf_field(); ?>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="name">Location Name:</label>
                                        <input type="text" class="form-control" name="name" id="name" required><br>
                                    </div>
                                    <div class="col">
                                        <label for="country">Country:</label>
                                        <input class="form-control" type="text" name="country" id="country" required><br>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>

                            </form>
                        </div>
                        <div class="card-footer small text-muted">

                        </div>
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