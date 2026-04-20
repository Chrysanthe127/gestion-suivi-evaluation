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

// 🔎 Vérifier si un ID a été passé
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: view_rapport_dir.php?error=1&message=ID+de+rapport+manquant");
    exit();
}

$rapport_id = intval($_GET['id']);

// 🔎 Vérifier que le rapport existe et appartient à ce directeur
$stmt = $conn->prepare("
    SELECT id, statut
    FROM rapports
    WHERE id = ? AND directeur_id = ?
");
$stmt->bind_param("ii", $rapport_id, $directeur_id);
$stmt->execute();
$result = $stmt->get_result();
$rapport = $result->fetch_assoc();
$stmt->close();

if (!$rapport) {
    header("Location: view_rapport_dir.php?error=1&message=Rapport+introuvable+ou+accès+refusé");
    exit();
}

// 🔎 Vérifier si déjà envoyé au commissaire
if ($rapport['statut'] === 'envoye_commissaire') {
    header("Location: view_rapport_dir.php?error=1&message=Impossible+de+supprimer+un+rapport+déjà+envoyé+au+commissaire");
    exit();
}

// 🔁 Supprimer le rapport
$stmt_delete = $conn->prepare("
    DELETE FROM rapports
    WHERE id = ? AND directeur_id = ?
");
$stmt_delete->bind_param("ii", $rapport_id, $directeur_id);

if ($stmt_delete->execute()) {
    // Toujours rediriger vers view_rapport_dir.php avec un message de succès
    header("Location: view_rapport_dir.php?success=1&message=Rapport+supprimé+avec+succès");
    exit();
} else {
    header("Location: view_rapport_dir.php?error=1&message=Erreur+lors+de+la+suppression+du+rapport");
    exit();
}

$stmt_delete->close();
?>