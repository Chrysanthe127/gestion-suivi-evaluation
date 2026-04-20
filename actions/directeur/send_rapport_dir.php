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
    SELECT r.id, r.titre, r.statut,
           cd.commissariat_id, c.nom_commissariat
    FROM rapports r
    INNER JOIN commissariat_directeur cd ON cd.directeur_id = r.directeur_id
    INNER JOIN commissariats c ON cd.commissariat_id = c.id
    WHERE r.id = ? AND r.directeur_id = ?
");
$stmt->bind_param("ii", $rapport_id, $directeur_id);
$stmt->execute();
$result = $stmt->get_result();
$rapport = $result->fetch_assoc();
$stmt->close();

if (!$rapport) {
    die("❌ Rapport introuvable ou vous n'êtes pas autorisé.");
}

// 🔎 Vérifier si déjà envoyé
if ($rapport['statut'] === 'envoye_commissaire') {
    header("Location: view_rapport_dir.php?message=already_sent");
    exit();
}

// 🔁 Mettre à jour le statut à 'envoye_commissaire'
$stmt_update = $conn->prepare("
    UPDATE rapports
    SET statut = 'envoye_commissaire', date_soumission = NOW()
    WHERE id = ?
");
$stmt_update->bind_param("i", $rapport_id);

if ($stmt_update->execute()) {
    // ✅ Rediriger avec succès
    header("Location: view_rapport_dir.php?message=sent_success&commissariat=" . urlencode($rapport['nom_commissariat']));
    exit();
} else {
    die("❌ Erreur lors de l'envoi : " . $conn->error);
}
$stmt_update->close();
?>
