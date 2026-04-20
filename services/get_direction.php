<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if ($_SESSION['role'] !== 'admin_generale') {
    header('HTTP/1.1 403 Forbidden');
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit();
}

$direction_id = (int)$_GET['id'];

// Modifier la requête pour inclure date_modification
$stmt = $conn->prepare("SELECT id, nom_direction, description, date_creation, date_modification FROM directions WHERE id = ?");
$stmt->bind_param("i", $direction_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.1 404 Not Found');
    exit();
}

$direction = $result->fetch_assoc();
$stmt->close();

header('Content-Type: application/json');
echo json_encode($direction);
?>