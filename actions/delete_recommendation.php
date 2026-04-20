<?php 
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID invalide.");
}
$id = intval($_GET['id']);

// D'abord, supprimer les lignes dans recommandation_access qui référencent cette recommandation
$stmt_access = $conn->prepare("DELETE FROM recommandation_access WHERE recommandation_id = ?");
$stmt_access->bind_param("i", $id);
$stmt_access->execute();
$stmt_access->close();

// Puis, supprimer la recommandation elle-même
$stmt = $conn->prepare("DELETE FROM recommandations WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    header("Location: listes_recommendation.php?supprime=1");
    exit();
} else {
    die("Erreur lors de la suppression : " . $stmt->error);
}
?>
