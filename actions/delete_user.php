<?php
session_start();
require_once '../includes/db.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    $_SESSION['error'] = "Accès non autorisé";
    header("Location: list_users.php");
    exit();
}

if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    
    // Vérifier si l'utilisateur existe
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows === 0) {
        $_SESSION['error'] = "Utilisateur non trouvé";
        header("Location: list_users.php");
        exit();
    }
    
    // Commencer une transaction
    $conn->begin_transaction();
    
    try {
        // Supprimer les liens dans les tables associées
        $conn->query("DELETE FROM auditeur_commissariat WHERE auditeur_id = $user_id");
        $conn->query("DELETE FROM commissariat_directeur WHERE directeur_id = $user_id");
        
        // Réinitialiser les références dans les autres tables
        $conn->query("UPDATE commissariats SET user_id = NULL WHERE user_id = $user_id");
        $conn->query("UPDATE directions SET responsable_id = NULL WHERE responsable_id = $user_id");
        
        // Supprimer l'utilisateur
        $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $delete_stmt->bind_param("i", $user_id);
        $delete_stmt->execute();
        
        $conn->commit();
        $_SESSION['success'] = "Utilisateur supprimé avec succès";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Erreur lors de la suppression : " . $e->getMessage();
    }
    
    header("Location: list_users.php");
    exit();
} else {
    $_SESSION['error'] = "ID utilisateur non spécifié";
    header("Location: list_users.php");
    exit();
}
?>