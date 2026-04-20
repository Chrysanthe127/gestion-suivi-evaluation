<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

header('Content-Type: application/json');

$response = ['success' => false];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["rapport_id"]) && isset($_POST["auditeur_id"]) && isset($_POST["evaluateur_id"])) {
    $rapport_id = intval($_POST["rapport_id"]);
    $auditeur_id = intval($_POST["auditeur_id"]);
    $evaluateur_id = intval($_POST["evaluateur_id"]);
    
    // Créer la table si elle n'existe pas
    $conn->query("CREATE TABLE IF NOT EXISTS rapport_evaluation_status (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rapport_id INT NOT NULL,
        auditeur_id INT NOT NULL,
        status ENUM('en_cours', 'termine') NOT NULL,
        FOREIGN KEY (rapport_id) REFERENCES rapports(id),
        FOREIGN KEY (auditeur_id) REFERENCES users(id)
    )");
    
    // Marquer le rapport comme "en cours" pour les deux auditeurs
    $stmt = $conn->prepare("INSERT INTO rapport_evaluation_status (rapport_id, auditeur_id, status) VALUES (?, ?, 'en_cours')");
    
    // Pour l'auditeur délégué
    $stmt->bind_param("ii", $rapport_id, $auditeur_id);
    $stmt->execute();
    
    // Pour l'auditeur qui a délégué
    $stmt->bind_param("ii", $rapport_id, $evaluateur_id);
    $stmt->execute();
    
    $stmt->close();
    
    // Enregistrer dans l'historique
    $conn->query("INSERT INTO historique (utilisateur_id, action, cible_type, cible_id, details) 
                 VALUES ($evaluateur_id, 'hide_report', 'rapport', $rapport_id, 
                 'Masquage du rapport pour les auditeurs $evaluateur_id et $auditeur_id')");
    
    $response['success'] = true;
}

echo json_encode($response);
?>