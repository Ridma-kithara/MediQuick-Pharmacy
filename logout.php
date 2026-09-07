<?php
// ============================================================
// LOGOUT - destroy session and go to home page
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_unset();
session_destroy();
header("Location: index.php");
exit;
?>
