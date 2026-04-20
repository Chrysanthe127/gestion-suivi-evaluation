<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if (!isset($_GET['id'])) {
    die("ID du rapport manquant.");
}

$rapport_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Vérifier que ce rapport appartient à l'utilisateur connecté et récupérer la recommandation liée
$stmt = $conn->prepare("SELECT recommandation_id FROM rapports WHERE id = ? AND commissaire_id = ?");
$stmt->bind_param("ii", $rapport_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    die("Rapport introuvable ou accès refusé.");
}

$stmt->bind_result($recommandation_id);
$stmt->fetch();
$stmt->close();

// Annuler l'envoi : remettre le statut à NULL
$update = $conn->prepare("UPDATE rapports SET statut = NULL WHERE id = ?");
$update->bind_param("i", $rapport_id);

if ($update->execute()) {
    $update->close();

    // ✅ Remettre l'accès à cette recommandation pour CE commissaire uniquement
    if ($recommandation_id > 0) {
        // Vérifier d'abord si l'accès existe déjà (pour éviter doublon)
        $check_access = $conn->prepare("SELECT id FROM recommandation_access WHERE recommandation_id = ? AND user_id = ?");
        $check_access->bind_param("ii", $recommandation_id, $user_id);
        $check_access->execute();
        $check_access->store_result();

        if ($check_access->num_rows === 0) {
            // L'accès n'existe pas : le réinsérer
            $insert_access = $conn->prepare("INSERT INTO recommandation_access (recommandation_id, user_id, date_selection) VALUES (?, ?, NOW())");
            $insert_access->bind_param("ii", $recommandation_id, $user_id);
            $insert_access->execute();
            $insert_access->close();
        }

        $check_access->close();
    }

    // ✅ Rediriger avec succès
    header("Location: view_my_reports.php?annule=1");
    exit();

} else {
    $update->close();
    echo "Erreur lors de l’annulation.";
}
?>
