<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];

include "connect.php";

$id = $_GET['userID'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    iems_verify_csrf(); 


    $description = $_POST['description']; 

    $sql = "UPDATE weight_categories SET description = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $description, $id);

    if ($stmt->execute()) {
        echo "<script>alert('Weight category updated successfully.');</script>";
    } else {
        echo "<script>alert('Error updating weight category: ' . $conn->error');</script>";
    }

    $stmt->close();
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
    <title>Update Weight Category</title>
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
                    <h1 class="mt-4">Update Weight Category</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Update Weight Category</li>
                    </ol>

                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-weight-hanging me-1"></i> Update Weight Category</span>
                            <a href="manage_weight_category.php" class="btn btn-primary">View</a>
                        </div>
                        <div class="card-body">
                            <?php
                            include "connect.php";

                            $weightCategoryId = $_GET['userID'];
                            $sql = "SELECT * FROM weight_categories WHERE id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param('i', $weightCategoryId);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $weightCategory = $result->fetch_assoc();

                            $conn->close();
                            ?>

                            <form action="" method="post">
<?php echo iems_csrf_field(); ?>

                                <input type="hidden" name="id" value="<?= (int)$weightCategory['id'] ?>">
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <input type="text" class="form-control" name="description" value="<?= iems_escape($weightCategory['description']) ?>" required>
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