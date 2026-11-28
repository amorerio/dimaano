<?php
// Database connection. PAYROLL_DB can override the database name (useful for testing/staging).
$dbName = getenv('PAYROLL_DB');
$dbName = ($dbName === false || $dbName === '') ? 'payroll' : $dbName;

$conn = mysqli_connect("localhost", "root", "", $dbName);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');
