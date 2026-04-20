<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Vérifier si l'utilisateur est un commissaire
$user_id = $_SESSION['user_id'];
$allowed_roles = ['commissaire', 'commissaire_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

// ✅ Vérifier si les données POST sont présentes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recommandation_id = isset($_POST['recommandation_id']) ? intval($_POST['recommandation_id']) : 0;
    $direction_id = isset($_POST['direction_id']) ? intval($_POST['direction_id']) : 0;

    if ($recommandation_id > 0 && $direction_id > 0) {

        // 🔎 Vérifier que la recommandation est bien accessible par ce commissaire
        $stmt_check = $conn->prepare("
            SELECT r.id
            FROM recommandations r
            LEFT JOIN recommandation_access ra ON r.id = ra.recommandation_id
            WHERE (ra.user_id = ? OR EXISTS (
                SELECT 1 FROM rapports rep WHERE rep.recommandation_id = r.id AND rep.commissaire_id = ?
            ))
            AND r.id = ?
        ");
        $stmt_check->bind_param("iii", $user_id, $user_id, $recommandation_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            // ✅ Insérer l'envoi dans recommandation_direction
            $stmt_insert = $conn->prepare("
                INSERT INTO recommandation_direction (recommandation_id, direction_id, commissaire_id)
                VALUES (?, ?, ?)
            ");
            $stmt_insert->bind_param("iii", $recommandation_id, $direction_id, $user_id);

            if ($stmt_insert->execute()) {
                $stmt_insert->close();
                $success = "✅ Recommandation envoyée avec succès.";
            } else {
                $error = "❌ Erreur lors de l'envoi : " . $conn->error;
            }

        } else {
            $error = "❌ Vous n'avez pas accès à cette recommandation.";
        }

        $stmt_check->close();

    } else {
        $error = "❌ Données invalides.";
    }

} else {
    $error = "❌ Méthode invalide.";
}

// ✅ Redirection vers la page des recommandations avec message
session_start();
if (isset($success)) {
    $_SESSION['success_message'] = $success;
} else {
    $_SESSION['error_message'] = $error;
}
header("Location: view_recommendations.php");
exit();
?>
