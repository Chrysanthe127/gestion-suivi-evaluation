<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$user_id = $_SESSION['user_id'];

// ✅ Vérifier si l'utilisateur est un commissaire
$allowed_roles = ['commissaire', 'commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

// ✅ Vérifier les données POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['recommandation_id'], $_POST['directeur_id']) && is_numeric($_POST['recommandation_id']) && is_numeric($_POST['directeur_id'])) {

        $recommandation_id = intval($_POST['recommandation_id']);
        $directeur_id = intval($_POST['directeur_id']);

        // 🔍 Vérifier que la recommandation existe et est accessible par ce commissaire
        $stmt_check = $conn->prepare("
            SELECT r.id
            FROM recommandations r
            LEFT JOIN recommandation_access ra ON r.id = ra.recommandation_id AND ra.user_id = ?
            WHERE r.id = ? AND (ra.id IS NOT NULL)
        ");
        $stmt_check->bind_param("ii", $user_id, $recommandation_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows === 0) {
            $stmt_check->close();
            die("❌ Recommandation introuvable ou non autorisée.");
        }
        $stmt_check->close();

        // ✅ Insérer l'envoi dans la table rapports (ou recommandation_envoyee)
        $stmt_insert = $conn->prepare("
            INSERT INTO rapports (recommandation_id, commissaire_id, directeur_id, date_soumission)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt_insert->bind_param("iii", $recommandation_id, $user_id, $directeur_id);

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            header("Location: view_recommendations.php?success=1");
            exit();
        } else {
            $stmt_insert->close();
            die("❌ Erreur lors de l'envoi de la recommandation.");
        }

    } else {
        die("❌ Données invalides.");
    }
} else {
    header("Location: recommandations_commissaire.php");
    exit();
}
