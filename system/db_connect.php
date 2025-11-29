<?php
$servername = "localhost";
$username = "root";  // Change if you use a different DB user
$password = "";      // Add password if your DB has one
$database = "zppsu_ols"; // Name of your database

$conn = mysqli_connect($servername, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>

