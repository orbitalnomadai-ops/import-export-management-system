<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];
 


require_once __DIR__ . '/connect.php';

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$query = "SELECT * FROM `tbl_employee` ORDER BY emp_code DESC limit 1";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_array($result);

if (empty($row)) {
    $lastid = isset($row['emp_code']) ? count($row['emp_code']) : 0;
} else {
    $lastid = $row['emp_code'];
}

if ($lastid == " ") {
    $empcode = "EMP0001";
} else {
    $empcode = substr($lastid, 6);
    $empcode = intval($empcode);
    $empcode = "EMP000" . ($empcode + 1);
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
    <title>Employee - Add employee</title>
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
                    <h1 class="mt-4">Employee</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.html">Dashboard</a></li>
                        <li class="breadcrumb-item active">Add employee</li>
                    </ol>

                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-chart-area me-1"></i> Employee Registration</span>
                            <a href="manage_employee.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <form action="./controller/registerController.php" method="post" id="insertForm">
<?php echo iems_csrf_field(); ?>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Emp Code</label>
                                        <input type="text" class="form-control" name="empCode" value="<?php echo $empcode; ?>" readonly>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="empEmail" placeholder="Email" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Full name</label>
                                    <input type="text" class="form-control" name="empName" placeholder="Full name" required>
                                </div> 

                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Date of Birth</label>
                                        <input type="date" class="form-control" name="empDob" placeholder="DOB" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Employee type</label>
                                        <select name="empType" class="form-control" required>
                                            <option value="">Please make a choice</option>
                                            <option value="Part-time employee">Part-time employee</option>
                                            <option value="Intern">Intern</option>
                                            <option value="Holiday worker">Holiday worker</option>
                                            <option value="Permanent position">Permanent position</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Password</label>
                                        <input type="password" class="form-control" name="empPass" placeholder="Password" required>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Role</label>
                                        <input class="form-control" type="text" value="Employee (assigned by the server)" readonly>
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