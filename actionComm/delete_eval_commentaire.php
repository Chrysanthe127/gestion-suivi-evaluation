<?php
require_once '../includes/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("❌ ID invalide.");
}

$eval_id = intval($_GET['id']);

// 🔥 Supprimer (vider) le commentaire cg_commentaire
$stmt = $conn->prepare("UPDATE evaluations SET cg_commentaire = '' WHERE id = ?");
$stmt->bind_param("i", $eval_id);

if ($stmt->execute()) {
    echo "✅ Commentaire supprimé avec succès.";
} else {
    echo "❌ Erreur lors de la suppression.";
}

$stmt->close();
$conn->close();
?>
