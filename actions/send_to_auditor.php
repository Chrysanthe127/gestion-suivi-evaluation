<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier l'ID du rapport
if (!isset($_GET['rapport_id'])) {
    header("Location: view_my_reports.php?error=Aucun rapport spécifié");
    exit();
}

$rapport_id = (int)$_GET['rapport_id'];
$user_id = $_SESSION['user_id'];

// 🔎 Récupérer la recommandation_id associée à ce rapport
$stmt = $conn->prepare("SELECT recommandation_id FROM rapports WHERE id = ? AND commissaire_id = ?");
$stmt->bind_param("ii", $rapport_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    // Rapport introuvable ou accès refusé
    header("Location: view_my_reports.php?error=Rapport introuvable ou accès refusé");
    exit();
}

$stmt->bind_result($recommandation_id);
$stmt->fetch();
$stmt->close();

// ✅ Mettre à jour le statut du rapport en 'envoye_audit'
$update = $conn->prepare("UPDATE rapports SET statut = 'envoye_audit' WHERE id = ? AND commissaire_id = ?");
$update->bind_param("ii", $rapport_id, $user_id);

if ($update->execute()) {
    $update->close();

    // ✅ Supprimer l'accès à la recommandation pour ce commissaire
    if ($recommandation_id > 0) {
        $delete_access = $conn->prepare("DELETE FROM recommandation_access WHERE recommandation_id = ? AND user_id = ?");
        $delete_access->bind_param("ii", $recommandation_id, $user_id);
        $delete_access->execute();
        $delete_access->close();
    }

    // ✅ Redirection avec succès
    header("Location: view_my_reports.php?success=Rapport envoyé avec succès");
    exit();

} else {
    $update->close();
    // Échec
    header("Location: view_my_reports.php?error=Échec de l'envoi du rapport");
    exit();
}
?>
