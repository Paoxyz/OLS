<?php
session_start();

// destroy all session data
session_unset();
session_destroy();

// Redirect specifically to the Admin Login page
header("Location: adminLogin.php");
exit();
?>