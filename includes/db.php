<?php
// DATABASE CONNECTION
// Defaults target a local XAMPP MySQL/MariaDB install. Override with environment
// variables in any shared or hosted deployment instead of editing this file.
$db_host = getenv("MEDIQUICK_DB_HOST") ?: "localhost";
$db_user = getenv("MEDIQUICK_DB_USER") ?: "root";
$db_pass = getenv("MEDIQUICK_DB_PASS") !== false ? getenv("MEDIQUICK_DB_PASS") : "";
$db_name = getenv("MEDIQUICK_DB_NAME") ?: "mediquick_db";

// Create connection
$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check connection without exposing server details to visitors
if (!$conn) {
    error_log("MediQuick database connection failed: " . mysqli_connect_error());
    die("Database connection failed. Please check the database configuration.");
}

// Use UTF-8 so Sinhala / special characters work correctly
mysqli_set_charset($conn, "utf8mb4");
?>
