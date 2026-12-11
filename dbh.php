<?php
// ============================================================
// DATABASE CONNECTION FILE (dbh.php)
// Every page includes this file so it can talk to the database.
// The open connection is stored in the variable $conn.
// ============================================================

// MySQL server address (localhost = this computer / XAMPP)
$host = "localhost";

// MySQL username for XAMPP (default is root)
$user = "root";

// MySQL password for XAMPP (default is empty)
$pass = "";

// The database name used by this website
$dbname = "terra_strides_db";

// Open the connection using the mysqli library
$conn = mysqli_connect($host, $user, $pass, $dbname);

// If the connection failed, stop the whole page and show the error
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Set the character set so special characters save correctly in MySQL
mysqli_set_charset($conn, "utf8mb4");
