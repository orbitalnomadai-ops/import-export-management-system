<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../connect.php';

// Read bootstrap values from this one-time CLI environment, never from an HTTP request.
// İlk kurulum değerlerini HTTP isteğinden değil, tek kullanımlık komut satırı ortamından oku.
$required = [
    'IEMS_BOOTSTRAP_ADMIN_CODE',
    'IEMS_BOOTSTRAP_ADMIN_NAME',
    'IEMS_BOOTSTRAP_ADMIN_EMAIL',
    'IEMS_BOOTSTRAP_ADMIN_DOB',
    'IEMS_BOOTSTRAP_ADMIN_PASSWORD',
];
$values = [];
foreach ($required as $name) {
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        fwrite(STDERR, "Missing required environment variable: {$name}\n");
        exit(2);
    }
    $values[$name] = trim($value);
}

$email = filter_var($values['IEMS_BOOTSTRAP_ADMIN_EMAIL'], FILTER_VALIDATE_EMAIL);
$dob = DateTime::createFromFormat('!Y-m-d', $values['IEMS_BOOTSTRAP_ADMIN_DOB']);
$password = $values['IEMS_BOOTSTRAP_ADMIN_PASSWORD'];
if (!$email || !$dob || $dob->format('Y-m-d') !== $values['IEMS_BOOTSTRAP_ADMIN_DOB'] || strlen($password) < 12) {
    fwrite(STDERR, "Provide a valid email, DOB (YYYY-MM-DD), and password of at least 12 characters.\n");
    exit(2);
}

$lockResult = $conn->query("SELECT GET_LOCK('iems_initial_admin_bootstrap', 10) AS lock_acquired")->fetch_assoc();
if ((int)($lockResult['lock_acquired'] ?? 0) !== 1) {
    fwrite(STDERR, "Could not acquire the initial-admin setup lock. Try again.\n");
    exit(3);
}

try {
    $adminCheck = $conn->prepare("SELECT id FROM tbl_employee WHERE LOWER(emp_role) = 'admin' LIMIT 1");
    $adminCheck->execute();
    $existingAdmin = $adminCheck->get_result()->fetch_assoc();
    $adminCheck->close();
    if ($existingAdmin) {
        throw new RuntimeException('An administrator already exists. Bootstrap is disabled.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
        throw new RuntimeException('The password could not be hashed.');
    }

    $role = 'admin';
    $type = 'administrator';
    $insert = $conn->prepare('INSERT INTO tbl_employee (emp_code, full_name, email, dob, passwd, emp_type, emp_role) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $insert->bind_param(
        'sssssss',
        $values['IEMS_BOOTSTRAP_ADMIN_CODE'],
        $values['IEMS_BOOTSTRAP_ADMIN_NAME'],
        $email,
        $values['IEMS_BOOTSTRAP_ADMIN_DOB'],
        $passwordHash,
        $type,
        $role
    );
    $insert->execute();
    $insert->close();

    fwrite(STDOUT, "Initial administrator created. Remove the IEMS_BOOTSTRAP_ADMIN_* environment variables now.\n");
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
} finally {
    $conn->query("SELECT RELEASE_LOCK('iems_initial_admin_bootstrap')");
    $conn->close();
}
