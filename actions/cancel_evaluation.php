<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Seuls auditeur, dg, admin peuvent annuler une évaluation
$allowed_roles = ['auditeur', 'dg', 'admin_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$evaluation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Vérifier que cette évaluation appartient bien à l'utilisateur connecté
$check = $conn->prepare("SELECT id FROM evaluations WHERE id = ? AND evalueur_id = ?");
$check->bind_param("ii", $evaluation_id, $user_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    // Soit l'évaluation n'existe pas, soit elle ne vous appartient pas
    $check->close();
    header("Location: see_evaluations.php?erreur=acces_refuse");
    exit();
}
$check->close();

// Supprimer l’évaluation
$delete = $conn->prepare("DELETE FROM evaluations WHERE id = ? AND evalueur_id = ?");
$delete->bind_param("ii", $evaluation_id, $user_id);

if ($delete->execute()) {
    $delete->close();
    header("Location: see_evaluations.php?annule=1");
    exit();
} else {
    $delete->close();
    header("Location: see_evaluations.php?erreur=echec_annulation");
    exit();
}
?>
