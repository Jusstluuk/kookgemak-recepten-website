<?php
// favoriet.php — AJAX endpoint: toggle favoriet voor ingelogde gebruiker
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'error' => 'not_logged_in']);
    exit();
}

$input      = json_decode(file_get_contents('php://input'), true);
$gerecht_id = isset($input['gerecht_id']) ? (int)$input['gerecht_id'] : 0;

if ($gerecht_id <= 0) {
    echo json_encode(['ok' => false, 'error' => 'invalid_id']);
    exit();
}

require 'db_login.php'; // connectie naar login-database (heeft de favorieten tabel)

$user_id = (int)$_SESSION['user_id'];

// Check of het al een favoriet is
$check = $conn->prepare("SELECT id FROM favorieten WHERE user_id = ? AND gerecht_id = ?");
$check->bind_param("ii", $user_id, $gerecht_id);
$check->execute();
$exists = $check->get_result()->fetch_assoc();
$check->close();

if ($exists) {
    // Verwijder favoriet
    $del = $conn->prepare("DELETE FROM favorieten WHERE user_id = ? AND gerecht_id = ?");
    $del->bind_param("ii", $user_id, $gerecht_id);
    $del->execute();
    $del->close();
    echo json_encode(['ok' => true, 'action' => 'removed']);
} else {
    // Voeg toe
    $ins = $conn->prepare("INSERT INTO favorieten (user_id, gerecht_id) VALUES (?, ?)");
    $ins->bind_param("ii", $user_id, $gerecht_id);
    $ins->execute();
    $ins->close();
    echo json_encode(['ok' => true, 'action' => 'added']);
}

$conn->close();