<?php
session_start();
require_once 'includes/db.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    $_SESSION['error'] = "Accès non autorisé";
    header("Location: ../dashboards/dashboard_admin_generale.php");
    exit();
}

$role = isset($_POST["role"]) ? $_POST["role"] : '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = trim($_POST["nom"]);
    $prenom = trim($_POST["prenom"]);
    $telephone = trim($_POST["telephone"]);
    $email = trim($_POST["email"]);
    $pays = trim($_POST["pays"]);
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $role = $_POST["role"];

    $commissariat_id = !empty($_POST["commissariat_id"]) ? $_POST["commissariat_id"] : NULL;
    $direction_id = !empty($_POST["direction_id"]) ? $_POST["direction_id"] : NULL;

    // Validation des champs obligatoires
    if (empty($nom) || empty($prenom) || empty($username) || empty($password) || empty($role)) {
        $_SESSION['error'] = "Tous les champs obligatoires doivent être remplis";
        header("Location: ../dashboards/dashboard_admin_generale.php");
        exit();
    }

    // Validation spécifique pour les directeurs
    if ($role === 'directeur' && (empty($commissariat_id) || empty($direction_id))) {
        $_SESSION['error'] = "Pour le rôle directeur, vous devez sélectionner un commissariat ET une direction";
        header("Location: ../dashboards/dashboard_admin_generale.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['error'] = "Ce nom d'utilisateur existe déjà";
        header("Location: ../dashboards/dashboard_admin_generale.php");
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $conn->begin_transaction();

    try {
        $insert = $conn->prepare("INSERT INTO users (nom, prenom, telephone, pays, username, email, password, motdepasse_clair, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->bind_param("sssssssss", $nom, $prenom, $telephone, $pays, $username, $email, $hashed_password, $password, $role);
        $insert->execute();
        $user_id = $insert->insert_id;

        if ($role === 'directeur') {
            if ($direction_id) {
                $update_direction = $conn->prepare("UPDATE directions SET responsable_id = ? WHERE id = ?");
                $update_direction->bind_param("ii", $user_id, $direction_id);
                $update_direction->execute();
                $update_direction->close();
            }
            if ($commissariat_id) {
                $check_table = $conn->query("SHOW TABLES LIKE 'commissariat_directeur'");
                if ($check_table->num_rows == 0) {
                    $conn->query("CREATE TABLE commissariat_directeur (id INT AUTO_INCREMENT PRIMARY KEY, commissariat_id INT NOT NULL, directeur_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
                }
                $insert_commissariat_directeur = $conn->prepare("INSERT INTO commissariat_directeur (commissariat_id, directeur_id) VALUES (?, ?)");
                $insert_commissariat_directeur->bind_param("ii", $commissariat_id, $user_id);
                $insert_commissariat_directeur->execute();
                $insert_commissariat_directeur->close();
            }
        }

        if ($role === 'commissaire') {
            if ($commissariat_id) {
                $update_commissaire = $conn->prepare("UPDATE commissariats SET user_id = ? WHERE id = ?");
                $update_commissaire->bind_param("ii", $user_id, $commissariat_id);
                $update_commissaire->execute();
                $update_commissaire->close();
            }
            if ($direction_id) {
                $update_direction = $conn->prepare("UPDATE directions SET responsable_id = ? WHERE id = ?");
                $update_direction->bind_param("ii", $user_id, $direction_id);
                $update_direction->execute();
                $update_direction->close();
            }
        }

        if ($role === 'auditeur') {
            if ($commissariat_id) {
                $conn->query("CREATE TABLE IF NOT EXISTS auditeur_commissariat (id INT AUTO_INCREMENT PRIMARY KEY, auditeur_id INT NOT NULL, commissariat_id INT NOT NULL)");
                $insert_link = $conn->prepare("INSERT INTO auditeur_commissariat (auditeur_id, commissariat_id) VALUES (?, ?)");
                $insert_link->bind_param("ii", $user_id, $commissariat_id);
                $insert_link->execute();
                $insert_link->close();
            }
        }

        $conn->commit();
        $_SESSION['success'] = "Utilisateur créé avec succès";
        header("Location: ./dashboards/dashboard_admin_generale.php");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Erreur lors de la création : " . $e->getMessage();
        header("Location: ./dashboards/dashboard_admin_generale.php");
        exit();
    }
} else {
    $_SESSION['error'] = "Méthode non autorisée";
    header("Location: ./dashboards/dashboard_admin_generale.php");
    exit();
}
?>