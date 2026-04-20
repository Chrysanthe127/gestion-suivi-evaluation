<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier l'ID du rapport
if (!isset($_GET['id'])) {
    header("Location: view_my_reports.php?error=Aucun rapport spécifié");
    exit();
}

$rapport_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// 🔎 Récupérer la recommandation_id liée avant suppression
$stmt = $conn->prepare("SELECT recommandation_id FROM rapports WHERE id = ? AND commissaire_id = ?");
$stmt->bind_param("ii", $rapport_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    header("Location: view_my_reports.php?error=Rapport introuvable ou accès refusé");
    exit();
}

$stmt->bind_result($recommandation_id);
$stmt->fetch();
$stmt->close();

// ✅ Supprimer le rapport
$delete = $conn->prepare("DELETE FROM rapports WHERE id = ? AND commissaire_id = ?");
$delete->bind_param("ii", $rapport_id, $user_id);

if ($delete->execute()) {
    $delete->close();

    // ✅ Réinsérer l'accès à la recommandation pour ce commissaire uniquement
    if ($recommandation_id > 0) {
        // Vérifier si l'accès existe déjà pour éviter doublon
        $check_access = $conn->prepare("SELECT id FROM recommandation_access WHERE recommandation_id = ? AND user_id = ?");
        $check_access->bind_param("ii", $recommandation_id, $user_id);
        $check_access->execute();
        $check_access->store_result();

        if ($check_access->num_rows === 0) {
            // Insertion de l'accès car il n'existe pas encore
            $insert_access = $conn->prepare("INSERT INTO recommandation_access (recommandation_id, user_id, date_selection) VALUES (?, ?, NOW())");
            $insert_access->bind_param("ii", $recommandation_id, $user_id);
            $insert_access->execute();
            $insert_access->close();
        }
        $check_access->close();
    }

    // ✅ Redirection avec succès
    header("Location: view_my_reports.php?success=Rapport supprimé avec succès");
    exit();

} else {
    $delete->close();
    header("Location: view_my_reports.php?error=Échec de la suppression du rapport");
    exit();
}
?>
