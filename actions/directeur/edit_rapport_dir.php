<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
require_login();

if ($_SESSION['role'] !== 'directeur') {
    header("Location: ../../login.php");
    exit();
}

$directeur_id = $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de rapport invalide.");
}

$rapport_id = (int)$_GET['id'];

$error = '';
$success = '';
// Récupérer le rapport à modifier
$stmt = $conn->prepare("SELECT * FROM rapports WHERE id = ? AND directeur_id = ?");
$stmt->bind_param("ii", $rapport_id, $directeur_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Rapport non trouvé ou accès refusé.");
}

$rapport = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);

    if (empty($titre) || empty($contenu)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $conn->prepare("UPDATE rapports SET titre = ?, contenu = ? WHERE id = ? AND directeur_id = ?");
        $stmt->bind_param("ssii", $titre, $contenu, $rapport_id, $directeur_id);
        if ($stmt->execute()) {
    // Redirection avec message de succès
    header("Location: view_rapport_dir.php?success=1&message=Modification+réussie");
    exit();
} else {
    // Redirection avec message d'erreur
    header("Location: view_rapport_dir.php?error=1&message=Erreur+lors+de+la+modification");
    exit();
} 
        $stmt->close();
    }
}
?>
