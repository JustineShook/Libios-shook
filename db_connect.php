<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "jobportaldb"; // change this if your database name is different

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

