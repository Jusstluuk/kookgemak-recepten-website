<?php
session_start();

// Alleen admin mag deze pagina gebruiken
if (!isset($_SESSION['username']) || strtolower($_SESSION['username']) !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

if (!isset($_GET['id'])) {
    die("Geen ID opgegeven!");
}

$id = (int)$_GET['id'];

// Verwijder het recept uit de database
$stmt = $conn->prepare("DELETE FROM gerechten WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: admin.php");
    exit();
} else {
    $stmt->close();
    $conn->close();
    die("Er is iets misgegaan bij het verwijderen.");
}
?>