<?php
// historique.php
/**
 * Fonction pour logger une action dans l'historique
 */
function log_action(
    string $action, 
    $user_id, 
    ?string $table_affectee = null, 
    ?int $id_entite = null,
    ?array $anciennes_valeurs = null,
    ?array $nouvelles_valeurs = null,
    string $statut = 'succès',
    ?string $details_erreur = null
): bool {
    global $conn;
    
    // Vérifier si la connexion à la base de données est disponible
    if (!isset($conn)) {
        require_once 'db.php';
    }
    
    // Vérifier si la table historique existe
    $table_exists = false;
    try {
        $result = $conn->query("SHOW TABLES LIKE 'historique'");
        $table_exists = $result->num_rows > 0;
    } catch (Exception $e) {
        error_log("Erreur vérification table historique: " . $e->getMessage());
        return false;
    }
    
    // Si la table n'existe pas, on ne peut pas logger
    if (!$table_exists) {
        error_log("Table historique n'existe pas - impossible de logger l'action: " . $action);
        return false;
    }
    
    // Préparer les valeurs pour la base de données
    $anciennes_json = $anciennes_valeurs ? json_encode($anciennes_valeurs, JSON_UNESCAPED_UNICODE) : null;
    $nouvelles_json = $nouvelles_valeurs ? json_encode($nouvelles_valeurs, JSON_UNESCAPED_UNICODE) : null;
    
    // Récupérer l'adresse IP et le user agent
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Inconnu';
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO historique 
            (user_id, action, table_affectee, id_entite, anciennes_valeurs, nouvelles_valeurs, ip_address, user_agent, statut, details_erreur)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt === false) {
            error_log("Erreur préparation requête historique: " . $conn->error);
            return false;
        }
        
        $stmt->bind_param(
            "issiisssss", 
            $user_id, 
            $action, 
            $table_affectee, 
            $id_entite, 
            $anciennes_json, 
            $nouvelles_json, 
            $ip_address, 
            $user_agent, 
            $statut, 
            $details_erreur
        );
        
        return $stmt->execute();
    } catch (Exception $e) {
        // Fallback en cas d'erreur (log dans un fichier)
        error_log("Erreur journalisation: " . $e->getMessage());
        return false;
    }
}
?>