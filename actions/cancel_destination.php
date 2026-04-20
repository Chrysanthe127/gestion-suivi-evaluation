<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier que l'utilisateur a un rôle autorisé à annuler un destinataire
$allowed_roles = ['admin_generale', 'auditeur', 'dg'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

// Vérifier que reco_id et user_id sont fournis
if (!isset($_GET['reco_id']) || !is_numeric($_GET['reco_id']) ||
    !isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    die("❌ Paramètres invalides.");
}

$reco_id = intval($_GET['reco_id']);
$user_id = intval($_GET['user_id']);

// Supprimer le destinataire de la table recommandation_access
$stmt = $conn->prepare("
    DELETE FROM recommandation_access 
    WHERE recommandation_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $reco_id, $user_id);

if ($stmt->execute()) {
    // Redirection avec succès
    header("Location: view_recommendation_detail.php?id=" . $reco_id . "&success=1");
    exit();
} else {
    die("❌ Erreur lors de l'annulation du destinataire.");
}
?>
