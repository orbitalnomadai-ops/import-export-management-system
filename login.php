<?php
require_once __DIR__ . '/includes/security.php';
// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    iems_verify_csrf();
    require_once __DIR__ . '/connect.php';
    $useremail = filter_input(INPUT_POST, 'userEmail', FILTER_VALIDATE_EMAIL);
    $password = $_POST['userPass'] ?? '';
    if (!$useremail || !is_string($password) || $password === '') {
        $_SESSION['error'] = 'Invalid email or password.';
        header('Location: login.php');
        exit();
    }

    $query = "SELECT id, email, passwd, emp_role FROM tbl_employee WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $useremail);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        // Verify password
        if (password_verify($password, $row['passwd'])) {
            // Password is correct, set session variables
            session_regenerate_id(true);
            unset($_SESSION['iems_csrf_token']);
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['user_type'] = $row['emp_role'];

            // Redirect to dashboard
            header('Location: dashboard.php');
            exit();
        } else {
            // Invalid password
            $_SESSION['error'] = 'Invalid email or password.';
        }
    } else {
        // No user found with the given email
        $_SESSION['error'] = 'Invalid email or password.';
    }

    // Close statement and database connection
    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    // Redirect back to login page with error message
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IEMS login</title>
    <link rel="stylesheet" type="text/css" href="css/login.css">
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
 
</head>

<body id="loginbody">
    <div class="container">
        <div class="loginHeader">
        </div>
    </div>

    <div class="wrapper">
        <?php
        // Display error message if set
        if (isset($_SESSION['error'])) {
            echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                <strong>' . htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong>
                
            </div>';
            unset($_SESSION['error']); // Clear the session variable
        }
        // <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        //             <span aria-hidden="true">&times;</span>
        //         </button>
        ?>
        <form action="" method="POST">
<?php echo iems_csrf_field(); ?>
            <h1>IEMS Login</h1>
            <div class="input-box">
                <input type="email" placeholder="Username" name="userEmail" required>
            </div>
            <div class="input-box">
                <input type="password" placeholder="Password" name="userPass" required>
            </div>
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
    </div>

    <!-- Bootstrap JS (Optional, for Bootstrap features like modals, tooltips, etc.) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>

</html>
