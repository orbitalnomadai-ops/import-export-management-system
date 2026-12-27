<?php
require_once __DIR__ . '/includes/security.php';
iems_require_login();

// Check if the user is logged in
if (!isset($_SESSION['email'])) {
    header('Location:  http://localhost/import_export/login.php');
    exit();
}

// Display the dashboard for the logged-in user
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];
$isAdmin = strtolower((string)$userType) === 'admin';
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

include "connect.php";

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Exports - Manage</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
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
                        <li class="breadcrumb-item"><a href="index.html">Dashboard</a></li>
                        <li class="breadcrumb-item active">Exports table</li>
                    </ol>
                    <div class="card mb-4">

                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-table me-1"></i> Exports table</span>
                            <a href="add_exports.php" class="btn btn-primary">New</a>
                        </div>
                        <div class="card-body">
                            <?php
                            if (isset($_SESSION['message'])) {
                                echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                                   <strong>' . htmlspecialchars((string)$_SESSION['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong> 
                                   </div>';
                                unset($_SESSION['message']); // Clear the session variable

                            }
                            ?>
                            <table id="datatablesSimple">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>SN</th>
                                        <th>Package Name</th>
                                        <th>Number of Kg</th>
                                        <th>Weight Category</th>
                                        <th>Total Cost</th>
                                        <th>Duration</th>
                                        <th>Way of Sending</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sql = "SELECT exports.*, 
                                locations_departure.name AS departure_name, 
                                locations_arrival.name AS arrival_name, 
                                weight_categories.description AS weight_description, 
                                tbl_employee.full_name AS emp_name 
                                        FROM exports 
                                        JOIN locations AS locations_departure ON exports.departure_location_id = locations_departure.id 
                                        JOIN locations AS locations_arrival ON exports.arrival_location_id = locations_arrival.id 
                                        JOIN weight_categories ON exports.weight_category_id = weight_categories.id 
                                        JOIN tbl_employee ON exports.emp_name_id = tbl_employee.id";
                                    if ($isAdmin) {
                                        $sql .= " ORDER BY exports.id DESC";
                                        $result = $conn->query($sql);
                                    } else {
                                        $sql .= " WHERE tbl_employee.email = ? ORDER BY exports.id DESC";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param('s', $email);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                    }
                                    if (!$result) {
                                        http_response_code(500);
                                        exit('Unable to load export records.');
                                    }
                                    $num_rows = mysqli_num_rows($result);

                                    if ($num_rows == 0) {
                                        echo '<tr><td colspan="7">No Data found</td></tr>';
                                    } else {
                                        $serial = 1;

                                        while ($row = mysqli_fetch_assoc($result)) {
                                    ?>

                                            <tr>
                                                <td>
                                                    <div class="d-flex">
                                                        <div class="me-2">
                                                            <a href="contact_partner.php?userID=<?= (int)$row['id'] ?>" class="btn btn-light">
                                                                <i class="fa fa-message" style="color: #74C0FC;" aria-hidden="true"></i>
                                                            </a>
                                                        </div>
                                                        <?php if ($isAdmin): ?>
                                                        <div>
                                                            <form action="delete_export.php" method="post">
<?php echo iems_csrf_field(); ?>
                                                                <input type="hidden" name="userID" value="<?= (int)$row['id'] ?>">
                                                                <button onclick="return confirm('Are you sure want to delete this record?');" class="btn btn-light" type="submit">
                                                                    <i class="fa fa-trash" style="color: #ff1a1a;" aria-hidden="true"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="d-flex mt-2">
                                                        <div class="me-2">
                                                            <form action="view_export.php" method="post">
<?php echo iems_csrf_field(); ?>
                                                                <input type="hidden" name="userID" value="<?= (int)$row['id'] ?>">
                                                                <button class="btn btn-light" type="submit"><i class="fa fa-street-view" style="color: #B197FC;"></i></button>
                                                            </form>
                                                        </div>
                                                    </div>

                        </div>
                        </td>
                        <td><?php echo $serial;
                                            $serial++; ?></td>
                        <td><?= $h($row['pac_name']) ?></td>
                        <td><?= $h($row['num_kg']) ?></td>
                        <td><?= $h($row['weight_description']) ?></td>
                        <td><?= $h($row['total_cost']) ?></td>
                        <td><?= $h($row['duration']) ?></td>
                        <td><?= $h($row['way_sending']) ?></td>
                        </tr>
                <?php
                                        }
                                    } ?>
                </tbody>
                </table>
                    </div>
                </div>
        </div>
        </main>
        <?php include './bars/footer.php'; ?>
    </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
    <script src="js/datatables-simple-demo.js"></script>
</body>

</html>