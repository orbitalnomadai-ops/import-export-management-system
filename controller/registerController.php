<?php
require_once __DIR__ . '/../includes/security.php';
iems_require_admin();
iems_require_post();
$email = $_SESSION['email'];
$userType = $_SESSION['user_type'];
 

    require_once __DIR__ . '/../connect.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {

        // Validate and sanitize user inputs
        $code = $_POST['empCode'];
        $name = $_POST['empName'];
        $email = $_POST['empEmail'];
        $dob = $_POST['empDob']; 
        $role = 'employee';
        $type = $_POST['empType'];
        $pass = $_POST['empPass'];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['message'] = 'Invalid email address.';
        header('Location: ../manage_employee.php');
        exit();
    }

    // Password Hashing using bcrypt
    $hashedPass = password_hash($pass, PASSWORD_DEFAULT);

    // Check if email already exists
    $checkQuery = "SELECT * FROM `tbl_employee` WHERE email = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $rowCount = mysqli_stmt_num_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($rowCount > 0) {
        $_SESSION['message'] = 'User already exists.';
        header('Location: http://localhost/import_export/manage_employee.php');
        exit();
    } else {
        // Insert new user using prepared statement
        $insertQuery = "INSERT INTO `tbl_employee`(`id`, `emp_code`, `full_name`, `email`, `dob`, `passwd`, `emp_type`, `emp_role`)  
                       VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insertQuery);
        mysqli_stmt_bind_param($stmt, "sssssss", $code, $name, $email, $dob, $hashedPass, $type, $role);
        $runQuery = mysqli_stmt_execute($stmt);

        if ($runQuery) {
            $_SESSION['message'] = 'Data successfully saved.';
            header('Location: http://localhost/import_export/manage_employee.php');
            exit();
        } else {
            $_SESSION['message'] = 'Failed to save employee. Check the server log for details.';
            header('Location: http://localhost/import_export/manage_employee.php');
            exit();
        }
    }
}
?>