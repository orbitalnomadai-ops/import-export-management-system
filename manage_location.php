<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();

// Check if the user is logged in
if (!isset($_SESSION['email'])) {
    header('Location:  http://localhost/import_export/login.php');
    exit();
}


// Display the dashboard for the logged-in user
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];


include "./connect.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    iems_verify_csrf();
    $departure = filter_input(INPUT_POST, 'departure', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $arrival = filter_input(INPUT_POST, 'arrival', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $weightCategory = filter_input(INPUT_POST, 'weight_category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cost = filter_input(INPUT_POST, 'cost', FILTER_VALIDATE_FLOAT);
    $duration = trim((string)($_POST['duration'] ?? ''));

    if (!$departure || !$arrival || $departure === $arrival || !$weightCategory || $cost === false || $cost < 0 || $duration === '') {
        $_SESSION['message'] = 'Invalid shipment information.';
    } else {
        $stmt = $conn->prepare('INSERT INTO shipments (departure_location_id, arrival_location_id, weight_category_id, cost, duration) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('iiids', $departure, $arrival, $weightCategory, $cost, $duration);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = 'New shipment added successfully.';
    }
    header('Location: manage_location.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Employee - Management</title>

    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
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
                        <li class="breadcrumb-item"><a href="index.html">Dashboard</a></li>
                        <li class="breadcrumb-item active">Country management</li>
                    </ol>
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-table me-1"></i> Country table</span>
                            <a href="add_location.php" class="btn btn-primary">New</a>
                        </div>
                        <div class="card-body">
                            <?php
                            if (isset($_SESSION['message'])) {
                                echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                                   <strong>' . htmlspecialchars((string)$_SESSION['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong> 
                                   </button>
                               </div>';
                                unset($_SESSION['message']); // Clear the session variable

                            }
                            ?>
                            <div class="table-responsiveness">
                                <table id="datatablesSimple">
                                    <thead>
                                        <tr>
                                            <th>Action</th>
                                            <th>SN</th>
                                            <th>Location name</th>
                                            <th>Country</th>
                                        </tr>
                                    </thead> 
                                    <tbody>
                                        <?php
                                        $query = "SELECT `id`, `name`, `country` 
                                        FROM `locations` ORDER BY id DESC";
                                        $result = mysqli_query($conn, $query);
                                        if (!$result) {
                                            die('Query execution failed: ' . mysqli_error($conn));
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
                                                            <div>
                                                                <form action="delete_location.php" method="post">
<?php echo iems_csrf_field(); ?>
                                                                    <input type="hidden" name="userID" value="<?php echo iems_escape($row['id']) ?>">
                                                                    <button onclick="return confirm('Are you sure want to delete this record?');" class="btn btn-light" type="submit">
                                                                        <i class="fa fa-trash" style="color: #ff1a1a;" aria-hidden="true"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $serial;
                                                        $serial++; ?></td>
                                                    <td><?php echo iems_escape($row['name']); ?></td>
                                                    <td><?php echo iems_escape($row['country']); ?></td>
                                                </tr>
                                        <?php
                                            }
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            <?php include './bars/footer.php'; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <script src="js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
    <script src="js/datatables-simple-demo.js"></script>
</body>

</html>