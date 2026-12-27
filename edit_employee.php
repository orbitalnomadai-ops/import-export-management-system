<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];
 
include "connect.php";

$empid = $_GET['userID'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    iems_verify_csrf();

    // Validate and sanitize user inputs
    $type = $_POST['empType'];
    $role = $_POST['empRole'];

    $updateQuery = "UPDATE `tbl_employee` 
                    SET `emp_type`=?, `emp_role`=? 
                    WHERE id=?";

    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "ssi", $type, $role, $empid);
    $runQuery = mysqli_stmt_execute($stmt);

    if ($runQuery) {
        $_SESSION['message'] = 'Data successfully updated.';
    } else {
        $error = mysqli_error($conn);
        $_SESSION['message'] = 'Failed to update data. Error: ' . $error;
    }
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: http://localhost/import_export/manage_employee.php');
    exit();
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
    <title>Employee - Edit employee</title>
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
                        <div class="card-header">
                            <i class="fas fa-chart-area me-1"></i>
                            Employee Registration
                        </div>
                        <div class="card-body">
                        <?php
                            $view = "SELECT `id`, `emp_code`, `full_name`, `email`, `emp_type`, `emp_role` 
                                    FROM `tbl_employee` 
                                    WHERE id = ?";
                            $stmt = mysqli_prepare($conn, $view);
                            mysqli_stmt_bind_param($stmt, "i", $empid);
                            mysqli_stmt_execute($stmt);
                            $result = mysqli_stmt_get_result($stmt);
                            while ($row = mysqli_fetch_assoc($result)) {
                            ?>
                            <form action="" method="post" id="insertForm">
<?php echo iems_csrf_field(); ?>
                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Emp Code</label>
                                        <input type="text" class="form-control" name="empCode" value="<?php echo htmlspecialchars($row['emp_code']); ?>" readonly>
                                    </div>
                                    <div class="col">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="empEmail" value="<?php echo htmlspecialchars($row['email']); ?>" readonly>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Full name</label>
                                    <input type="text" class="form-control" name="empName" value="<?php echo htmlspecialchars($row['full_name']); ?>" readonly>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label">Employee type</label>
                                        <select name="empType" class="form-control" required>
                                            <option value="<?php echo htmlspecialchars($row['emp_type']); ?>"><?php echo htmlspecialchars($row['emp_type']); ?></option>
                                            <option value="Part-time employee">Part-time employee</option>
                                            <option value="Intern">Intern</option>
                                            <option value="Holiday worker">Holiday worker</option>
                                            <option value="Permanent position">Permanent position</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3"> 
                                    <div class="col">
                                        <label class="form-label">Role</label>
                                        <select name="empRole" class="form-control" required>
                                            <option value="">Please make a choice</option>
                                            <option value="admin">Admin</option>
                                            <option value="employee">Employee</option>
                                        </select>
                                    </div> 
                                </div>
                                
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>

                            </form>
                            <?php
                            }
                            mysqli_stmt_close($stmt);
                            ?>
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
