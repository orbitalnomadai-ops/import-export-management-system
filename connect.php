<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host = getenv('IEMS_DB_HOST');
$user = getenv('IEMS_DB_USER');
$password = getenv('IEMS_DB_PASSWORD');
$database = getenv('IEMS_DB_NAME') ?: 'import_export';
if ($host === false || $host === '' || $user === false || $user === '' || $password === false) {
    throw new RuntimeException('Database configuration is missing. Set IEMS_DB_HOST, IEMS_DB_USER and IEMS_DB_PASSWORD.');
}
$conn = new mysqli($host, $user, $password, $database);
$conn->set_charset('utf8mb4');
