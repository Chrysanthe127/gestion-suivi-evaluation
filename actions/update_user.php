<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if ($_SESSION['role'] !== 'admin_generale') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_POST['user_id'];
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $telephone = trim($_POST['telephone']);
    $email = trim($_POST['email']);
    $pays = trim($_POST['pays']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $commissariat_id = !empty($_POST['commissariat_id']) ? (int)$_POST['commissariat_id'] : null;
    $direction_id = !empty($_POST['direction_id']) ? (int)$_POST['direction_id'] : null;

    // Validation des champs obligatoires
    if (empty($nom) || empty($prenom) || empty($username) || empty($role)) {
        $response['message'] = "Tous les champs obligatoires doivent être remplis";
        echo json_encode($response);
        exit();
    }

    // Validation spécifique pour les directeurs
    if ($role === 'directeur' && (empty($commissariat_id) || empty($direction_id))) {
        $response['message'] = "Pour le rôle directeur, vous devez sélectionner un commissariat ET une direction";
        echo json_encode($response);
        exit();
    }

    // Vérifier si le nom d'utilisateur existe déjà pour un autre utilisateur
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->bind_param("si", $username, $user_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $response['message'] = "Ce nom d'utilisateur est déjà utilisé par un autre utilisateur";
        echo json_encode($response);
        exit();
    }
    $stmt->close();

    $conn->begin_transaction();

    try {
        // Mettre à jour les informations de base de l'utilisateur
        $stmt = $conn->prepare("UPDATE users SET nom=?, prenom=?, telephone=?, email=?, pays=?, username=?, role=? WHERE id=?");
        $stmt->bind_param("sssssssi", $nom, $prenom, $telephone, $email, $pays, $username, $role, $user_id);
        $stmt->execute();
        $stmt->close();

        // Gestion des relations selon le rôle
        if (in_array($role, ['commissaire', 'directeur'])) {
            // Retirer l'utilisateur de toutes les directions
            $conn->query("UPDATE directions SET responsable_id = NULL WHERE responsable_id = $user_id");
            
            // Assigner à la nouvelle direction si spécifiée
            if ($direction_id) {
                $stmt = $conn->prepare("UPDATE directions SET responsable_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $user_id, $direction_id);
                $stmt->execute();
                $stmt->close();
            }
        }

        if ($role === 'commissaire') {
            // Retirer l'utilisateur de tous les commissariats
            $conn->query("UPDATE commissariats SET user_id = NULL WHERE user_id = $user_id");
            
            // Assigner au nouveau commissariat si spécifié
            if ($commissariat_id) {
                $stmt = $conn->prepare("UPDATE commissariats SET user_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $user_id, $commissariat_id);
                $stmt->execute();
                $stmt->close();
            }
        }

        if ($role === 'auditeur') {
            // Supprimer toutes les associations existantes
            $conn->query("DELETE FROM auditeur_commissariat WHERE auditeur_id = $user_id");
            
            // Créer une nouvelle association si un commissariat est spécifié
            if ($commissariat_id) {
                $conn->query("CREATE TABLE IF NOT EXISTS auditeur_commissariat (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    auditeur_id INT NOT NULL,
                    commissariat_id INT NOT NULL
                )");

                $stmt = $conn->prepare("INSERT INTO auditeur_commissariat (auditeur_id, commissariat_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $user_id, $commissariat_id);
                $stmt->execute();
                $stmt->close();
            }
        }

        $conn->commit();
        $response['success'] = true;
        $response['message'] = "Utilisateur modifié avec succès";
        
    } catch (Exception $e) {
        $conn->rollback();
        $response['message'] = "Erreur lors de la modification: " . $e->getMessage();
    }

    echo json_encode($response);
    exit();
} else {
    $response['message'] = "Méthode non autorisée";
    echo json_encode($response);
    exit();
}
?>