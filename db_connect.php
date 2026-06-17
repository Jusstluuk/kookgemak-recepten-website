<?php
$host = "localhost";
$db   = "kookgemak"; // jouw database
$user = "root";       // meestal root op XAMPP
$pass = "";           // meestal leeg op XAMPP

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connectie mislukt: " . $conn->connect_error);
}
?>
