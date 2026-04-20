<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rapport_id'], $_POST['delegue_id'])) {
    $rapport_id = intval($_POST['rapport_id']);
    $delegue_id = intval($_POST['delegue_id']);

    // Sécurité : vérifier que le délégué est bien un auditeur
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'auditeur'");
    $stmt->bind_param("i", $delegue_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->close();
        // Mise à jour du rapport
        $update = $conn->prepare("UPDATE rapports SET auditeur_delegue_id = ? WHERE id = ?");
        $update->bind_param("ii", $delegue_id, $rapport_id);
        if ($update->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
        }
        $update->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'ID invalide']);
    }
    exit;
}
echo json_encode(['success' => false, 'message' => 'Requête invalide']);
exit;


