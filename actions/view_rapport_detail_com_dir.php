<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Vérifier si l'utilisateur est commissaire ou commissaire_generale
if (!in_array($_SESSION['role'], ['commissaire', 'commissaire_generale'])) {
    header("Location: ../login.php");
    exit();
}

// 🔎 Vérifier l'ID passé en GET
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("❌ ID du rapport invalide.");
}

$rapport_id = intval($_GET['id']);

// 🔎 Récupérer les détails du rapport avec nom_direction, directeur et commissariat
$stmt = $conn->prepare("
    SELECT r.id, r.titre, r.contenu, r.date_soumission, r.statut, r.date_validation_commissaire, 
           d.nom_direction, u.nom, u.prenom, c.nom_commissariat
    FROM rapports r
    LEFT JOIN users u ON r.directeur_id = u.id
    LEFT JOIN directions d ON d.responsable_id = u.id
    LEFT JOIN commissariat_directeur cd ON cd.directeur_id = u.id
    LEFT JOIN commissariats c ON cd.commissariat_id = c.id
    WHERE r.id = ?
");
$stmt->bind_param("i", $rapport_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows == 0) {
    die("❌ Rapport non trouvé.");
}

$rapport = $result->fetch_assoc();

// ✅ Traitement de la validation ou annulation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'valider') {
        $date_now = date('Y-m-d H:i:s');
        $stmt_update = $conn->prepare("
            UPDATE rapports
            SET statut = 'valide', date_validation_commissaire = ?
            WHERE id = ?
        ");
        $stmt_update->bind_param("si", $date_now, $rapport_id);

        if ($stmt_update->execute()) {
            $message_success = "✅ Rapport validé avec succès le ".date('d/m/Y H:i:s', strtotime($date_now)).".";
            $rapport['statut'] = 'valide';
            $rapport['date_validation_commissaire'] = $date_now;
        } else {
            $message_error = "❌ Erreur lors de la validation du rapport.";
        }
        $stmt_update->close();
    }

    if ($action === 'annuler_validation') {
        $stmt_update = $conn->prepare("
            UPDATE rapports
            SET statut = 'envoye_commissaire', date_validation_commissaire = NULL
            WHERE id = ?
        ");
        $stmt_update->bind_param("i", $rapport_id);

        if ($stmt_update->execute()) {
            $message_success = "✅ Validation annulée. Le rapport est de nouveau en attente.";
            $rapport['statut'] = 'envoye_commissaire';
            $rapport['date_validation_commissaire'] = NULL;
        } else {
            $message_error = "❌ Erreur lors de l'annulation de la validation.";
        }
        $stmt_update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails du Rapport</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 30px; }
        .container { max-width: 800px; background: white; padding: 30px; margin: auto; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #003366; }
        .info { margin-bottom: 20px; }
        .info p { margin: 5px 0; }
        .content { background: #f0f8ff; padding: 15px; border-radius: 5px; }
        .btn-retour, .btn-valider, .btn-annuler {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .btn-retour { background: #007bff; }
        .btn-retour:hover { background: #0056b3; }
        .btn-valider { background: #28a745; }
        .btn-valider:hover { background: #218838; }
        .btn-annuler { background: #dc3545; }
        .btn-annuler:hover { background: #c82333; }
        .message-success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .message-error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container">
    <h2>📄 Détails du Rapport</h2>

    <?php if (!empty($message_success)): ?>
        <div class="message-success"><?= $message_success; ?></div>
    <?php endif; ?>

    <?php if (!empty($message_error)): ?>
        <div class="message-error"><?= $message_error; ?></div>
    <?php endif; ?>

    <div class="info">
        <p><strong>Titre :</strong> <?= htmlspecialchars($rapport['titre']); ?></p>
        <p><strong>Soumis par :</strong> 
            <?= htmlspecialchars($rapport['nom'] . ' ' . $rapport['prenom']) . ' | ' . htmlspecialchars($rapport['nom_direction'] ?? 'Direction non renseignée'); ?>
        </p>
        <p><strong>Commissariat :</strong> <?= htmlspecialchars($rapport['nom_commissariat'] ?? 'Non renseigné'); ?></p>
        <p><strong>Date de soumission :</strong> <?= $rapport['date_soumission']; ?></p>
        <p><strong>Statut :</strong> <?= ($rapport['statut'] === 'valide') ? '✅ Validé' : '⏳ En attente'; ?></p>
        <p><strong>Date de validation :</strong> <?= !empty($rapport['date_validation_commissaire']) ? date('d/m/Y H:i:s', strtotime($rapport['date_validation_commissaire'])) : 'Non validé'; ?></p>
    </div>

    <div class="content">
        <?= nl2br(htmlspecialchars($rapport['contenu'])); ?>
    </div>

    <form method="post" action="">
        <?php if ($rapport['statut'] !== 'valide'): ?>
            <input type="hidden" name="action" value="valider">
            <button type="submit" class="btn-valider">✅ Valider ce rapport</button>
        <?php else: ?>
            <input type="hidden" name="action" value="annuler_validation">
            <button type="submit" class="btn-annuler" onclick="return confirm('❌ Confirmer l\'annulation de la validation ?');">🚫 Annuler validation</button>
        <?php endif; ?>
    </form>

    <a href="view_rapports_com_directeur.php" class="btn-retour">⬅️ Retour à la liste</a>
</div>

</body>
</html>
