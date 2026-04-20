<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_login();

// Vérifier que l'utilisateur est admin
if ($_SESSION['role'] !== 'admin_generale') {
    header('Location: ../login.php');
    exit();
}

// Vérifier l'ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID invalide";
    header('Location: list_directions.php');
    exit();
}

$direction_id = intval($_GET['id']);

try {
    // Vérifier si la direction existe
    $stmt = $conn->prepare("SELECT id FROM directions WHERE id = ?");
    $stmt->bind_param("i", $direction_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        $_SESSION['error'] = "Direction introuvable";
        header('Location: list_directions.php');
        exit();
    }

    // Supprimer la direction
    $stmt = $conn->prepare("DELETE FROM directions WHERE id = ?");
    $stmt->bind_param("i", $direction_id);
    $stmt->execute();

    $_SESSION['success'] = "Direction supprimée avec succès";
    
} catch (Exception $e) {
    $_SESSION['error'] = "Erreur lors de la suppression: " . $e->getMessage();
} finally {
    $stmt->close();
    $conn->close();
    header('Location: list_directions.php');
    exit();
}