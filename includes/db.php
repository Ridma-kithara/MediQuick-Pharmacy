<?php
// DATABASE CONNECTION
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "mediquick_db"; // our database name

// Create connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Use UTF-8 so Sinhala / special characters work correctly
mysqli_set_charset($conn, "utf8mb4");
?>
