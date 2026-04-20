<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Seuls les auditeurs peuvent accéder à cette fonctionnalité
if ($_SESSION['role'] !== 'auditeur') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$rapport_id = isset($_GET['rapport_id']) ? intval($_GET['rapport_id']) : null;

if (!$rapport_id) {
    $_SESSION['error'] = "ID de rapport manquant";
    header("Location: evaluer_rapport.php");
    exit();
}

// Vérifier que l'auditeur est bien celui qui a délégué le rapport
$stmt = $conn->prepare("
    SELECT id 
    FROM rapports 
    WHERE id = ? 
    AND auditeur_delegue_id IS NOT NULL
    AND commissaire_id IN (
        SELECT user_id 
        FROM commissariats 
        WHERE id IN (
            SELECT commissariat_id 
            FROM auditeur_commissariat 
            WHERE auditeur_id = ?
        )
    )
");
$stmt->bind_param("ii", $rapport_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $_SESSION['error'] = "Vous n'avez pas les droits pour annuler cette délégation";
    header("Location: evaluer_rapport.php");
    exit();
}
$stmt->close();

// Annuler la délégation
$conn->begin_transaction();

try {
    // 1. Supprimer la délégation
    $update = $conn->prepare("UPDATE rapports SET auditeur_delegue_id = NULL WHERE id = ?");
    $update->bind_param("i", $rapport_id);
    $update->execute();
    
    // 2. Supprimer les évaluations faites par le délégué (optionnel)
    $delete = $conn->prepare("DELETE FROM evaluations WHERE rapport_id = ? AND evalueur_id = (SELECT auditeur_delegue_id FROM rapports WHERE id = ?)");
    $delete->bind_param("ii", $rapport_id, $rapport_id);
    $delete->execute();
    
    // 3. Journaliser l'action
    $log = $conn->prepare("INSERT INTO historique (utilisateur_id, action, cible_type, cible_id, details) VALUES (?, 'annulation_delegation', 'rapport', ?, 'Annulation délégation évaluation')");
    $log->bind_param("ii", $user_id, $rapport_id);
    $log->execute();
    
    $conn->commit();
    $_SESSION['success'] = "La délégation a été annulée avec succès";
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Erreur lors de l'annulation : " . $e->getMessage();
}

header("Location: evaluate_report.php");
exit();
?>