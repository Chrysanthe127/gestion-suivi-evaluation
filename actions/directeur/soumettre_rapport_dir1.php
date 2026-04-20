<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
require_login();

// ✅ Vérifier rôle directeur
if ($_SESSION['role'] !== 'directeur') {
    header("Location: ../../login.php");
    exit();
}

$directeur_id = $_SESSION['user_id'];

// 🔁 Traitement soumission rapport
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titre = trim($_POST["titre"]);
    $contenu = trim($_POST["contenu"]);
    $recommandation_id = isset($_POST["recommandation_id"]) ? intval($_POST["recommandation_id"]) : 0;

    // Validation des données
    if (empty($titre) || empty($contenu) || $recommandation_id <= 0) {
        header("Location: dashboard_directeur.php?error=1&message=Tous+les+champs+sont+obligatoires");
        exit();
    }

    try {
        // ✅ Insérer le rapport avec statut 'soumis_directeur'
        $stmt = $conn->prepare("
            INSERT INTO rapports (recommandation_id, titre, contenu, directeur_id, statut)
            VALUES (?, ?, ?, ?, 'soumis_directeur')
        ");
        $stmt->bind_param("issi", $recommandation_id, $titre, $contenu, $directeur_id);

        if ($stmt->execute()) {
            // Fermer la connexion avant la redirection
            $stmt->close();
            $conn->close();
            
            // Redirection vers le dashboard avec message de succès
            header("Location: dashboard_directeur.php?success=1&message=Rapport+soumis+avec+succès");
            exit();
        } else {
            header("Location: dashboard_directeur.php?error=1&message=Erreur+lors+de+la+soumission+du+rapport");
            exit();
        }
    } catch (Exception $e) {
        header("Location: dashboard_directeur.php?error=1&message=Erreur+système:+".urlencode($e->getMessage()));
        exit();
    }
} else {
    // Si ce n'est pas une méthode POST, rediriger
    header("Location: dashboard_directeur.php");
    exit();
}
?>