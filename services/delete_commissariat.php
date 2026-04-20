<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header("Location: login.php");
    exit();
}

// Vérifier que l'ID est présent et valide
if (!isset($_GET['id'])) {
    header("Location: list_commissariats.php?error=ID manquant");
    exit();
}

$id = intval($_GET['id']);
if ($id <= 0) {
    header("Location: list_commissariats.php?error=ID invalide");
    exit();
}

// Vérifier d'abord si le commissariat existe
try {
    $check_stmt = $conn->prepare("SELECT id FROM commissariats WHERE id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        header("Location: list_commissariats.php?error=Commissariat introuvable");
        exit();
    }
    
    $check_stmt->close();
} catch (Exception $e) {
    error_log("Erreur lors de la vérification du commissariat: " . $e->getMessage());
    header("Location: list_commissariats.php?error=Erreur de vérification");
    exit();
}

// Supprimer le commissariat
try {
    $delete_stmt = $conn->prepare("DELETE FROM commissariats WHERE id = ?");
    $delete_stmt->bind_param("i", $id);
    
    if ($delete_stmt->execute()) {
        // Succès - redirection avec message
        header("Location: list_commissariats.php?success=Commissariat supprimé avec succès");
    } else {
        // Échec - redirection avec message d'erreur
        header("Location: list_commissariats.php?error= cette commissariat est lie aux directions");
    }
    
    $delete_stmt->close();
} catch (Exception $e) {
    error_log(": cette commissariat est lie aux directions" . $e->getMessage());
    header("Location: list_commissariats.php?error=Erreur lors de la suppression");
} finally {
    $conn->close();
}
?>