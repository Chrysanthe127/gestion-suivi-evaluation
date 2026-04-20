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
    die("❌ ID de rapport manquant.");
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
    die("❌ Rapport introuvable ou vous n'êtes pas autorisé.");
}

// 🔎 Vérifier si le rapport est déjà annulé ou jamais envoyé
if ($rapport['statut'] !== 'envoye_commissaire') {
    header("Location: view_rapport_dir.php?message=not_sent");
    exit();
}

// 🔁 Annuler l'envoi en remettant le statut à 'soumis_directeur'
$stmt_update = $conn->prepare("
    UPDATE rapports
    SET statut = 'soumis_directeur', date_soumission = NULL
    WHERE id = ?
");
$stmt_update->bind_param("i", $rapport_id);

if ($stmt_update->execute()) {
    // ✅ Rediriger avec succès
    header("Location: view_rapport_dir.php?message=cancel_success");
    exit();
} else {
    die("❌ Erreur lors de l'annulation : " . $conn->error);
}
$stmt_update->close();
?>
