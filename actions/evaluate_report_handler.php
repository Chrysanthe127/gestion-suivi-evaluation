<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

$evalueur_id = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["rapport_id"])) {
    $rapport_id = intval($_POST["rapport_id"]);
    $commentaire = trim($_POST["commentaire"]);
    $note = intval($_POST["note"]);
    $auditeur_delegue_id = isset($_POST['auditeur_delegue_id']) && is_numeric($_POST['auditeur_delegue_id']) ? intval($_POST['auditeur_delegue_id']) : null;

    if (!empty($commentaire) && $note >= 1 && $note <= 10) {
        // Vérifier que l'auditeur a le droit d'évaluer ce rapport
        $check_access = $conn->prepare("
            SELECT r.id FROM rapports r
            JOIN users u ON r.commissaire_id = u.id
            JOIN commissariats c ON c.user_id = u.id
            WHERE r.id = ? AND (c.id = (SELECT commissariat_id FROM auditeur_commissariat WHERE auditeur_id = ?) OR r.auditeur_delegue_id = ?)
        ");
        $check_access->bind_param("iii", $rapport_id, $evalueur_id, $evalueur_id);
        $check_access->execute();
        $check_access->store_result();

        if ($check_access->num_rows === 0) {
            $response['message'] = "Vous n'avez pas la permission d'évaluer ce rapport.";
        } else {
            // Vérifier si l'évaluation existe déjà
            $check = $conn->prepare("SELECT id FROM evaluations WHERE rapport_id = ? AND evalueur_id = ?");
            $check->bind_param("ii", $rapport_id, $evalueur_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows === 0) {
                // Si un délégué est choisi, mettre à jour le rapport
                if ($auditeur_delegue_id) {
                    $update = $conn->prepare("UPDATE rapports SET auditeur_delegue_id = ? WHERE id = ?");
                    $update->bind_param("ii", $auditeur_delegue_id, $rapport_id);
                    $update->execute();
                    $update->close();
                    
                    // Journaliser la délégation
                    $conn->query("INSERT INTO historique (utilisateur_id, action, cible_type, cible_id, details) 
                                 VALUES ($evalueur_id, 'delegation', 'rapport', $rapport_id, 
                                 'Délégation à l\\'auditeur $auditeur_delegue_id')");
                }

                $stmt = $conn->prepare("INSERT INTO evaluations (rapport_id, evalueur_id, commentaire, note, date_evaluation) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("iisi", $rapport_id, $evalueur_id, $commentaire, $note);

                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = "Évaluation enregistrée avec succès.";
                } else {
                    $response['message'] = "Erreur lors de l'enregistrement.";
                }
                $stmt->close();
            } else {
                $response['message'] = "Vous avez déjà évalué ce rapport.";
            }
            $check->close();
        }
        $check_access->close();
    } else {
        $response['message'] = "Tous les champs sont obligatoires avec une note entre 1 et 10.";
    }
} else {
    $response['message'] = "Requête invalide.";
}

echo json_encode($response);