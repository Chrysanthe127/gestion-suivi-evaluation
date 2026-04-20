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

$commissariat_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM commissariats WHERE id = ?");
$stmt->bind_param("i", $commissariat_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.1 404 Not Found');
    exit();
}

$commissariat = $result->fetch_assoc();
$stmt->close();

header('Content-Type: application/json');
echo json_encode($commissariat);
?>