<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("❌ Commentaire introuvable.");
}

$eval_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];

// Vérifier si commissaire générale
$is_commissaire_generale = false;

if ($current_role === 'commissaire') {
    $stmt_comm = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
    $stmt_comm->bind_param("i", $current_user_id);
    $stmt_comm->execute();
    $row_comm = $stmt_comm->get_result()->fetch_assoc();
    $stmt_comm->close();

    if ($row_comm && strpos(strtolower($row_comm['nom_commissariat']), 'generale') !== false) {
        $is_commissaire_generale = true;
    }
}

if (!$is_commissaire_generale) {
    die("❌ Accès refusé.");
}

// Mettre à jour le commentaire comme annulé
$cancel_message = "Commentaire annulé par le commissaire générale.";

$stmt = $conn->prepare("UPDATE evaluations SET cg_commentaire = ? WHERE id = ?");
$stmt->bind_param("si", $cancel_message, $eval_id);
if ($stmt->execute()) {
    header("Location: ../actions/view_rapport_detail_evaluation.php?id=$eval_id&success=comment_cancelled");
    exit();
} else {
    echo "❌ Erreur lors de l’annulation.";
}
$stmt->close();
?>
