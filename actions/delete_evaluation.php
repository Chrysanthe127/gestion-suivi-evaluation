<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Autoriser uniquement certains rôles
$allowed_roles = ['auditeur', 'dg', 'admin_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$evaluation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Si l'utilisateur est admin ou dg, il peut tout supprimer
if ($_SESSION['role'] === 'admin_generale' || $_SESSION['role'] === 'dg') {
    $stmt = $conn->prepare("DELETE FROM evaluations WHERE id = ?");
    $stmt->bind_param("i", $evaluation_id);
} else {
    // Sinon, il ne peut supprimer que ses propres évaluations
    $stmt = $conn->prepare("DELETE FROM evaluations WHERE id = ? AND evalueur_id = ?");
    $stmt->bind_param("ii", $evaluation_id, $user_id);
}

if ($stmt->execute()) {
    $stmt->close();
    header("Location: see_evaluations.php?supprime=1");
    exit();
} else {
    $stmt->close();
    header("Location: see_evaluations.php?erreur=echec_suppression");
    exit();
}
?>
