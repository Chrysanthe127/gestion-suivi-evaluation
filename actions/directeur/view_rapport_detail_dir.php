<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
require_login();

// ✅ Vérifier rôle directeur
if ($_SESSION['role'] !== 'directeur') {
    header("Location: ../../login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de rapport invalide.");
}

$rapport_id = (int)$_GET['id'];
$directeur_id = $_SESSION['user_id'];

// 🔎 Récupérer le rapport avec la date de validation commissaire
$stmt = $conn->prepare("
    SELECT r.*, rec.titre AS titre_recommandation
    FROM rapports r
    LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
    WHERE r.id = ? AND r.directeur_id = ?
");
$stmt->bind_param("ii", $rapport_id, $directeur_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Rapport non trouvé ou accès refusé.");
}

$rapport = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails du Rapport</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; }
        .container { max-width: 700px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1);}
        h2 { color: #003366; }
        .btn-retour {
            display: inline-block;
            margin-top: 20px;
            background: #007bff; color: white; padding: 10px 20px;
            border-radius: 5px; text-decoration: none;
        }
        .btn-retour:hover { background: #0056b3; }
        .field-label { font-weight: bold; margin-top: 10px; }
        .field-value { margin-bottom: 15px; white-space: pre-wrap; }
    </style>
</head>
<body>

<div class="container">
    <h2><?= htmlspecialchars($rapport['titre']); ?></h2>

    <div>
        <span class="field-label">Recommandation associée :</span>
        <div class="field-value"><?= htmlspecialchars($rapport['titre_recommandation'] ?? 'Aucune'); ?></div>
    </div>

    <div>
        <span class="field-label">Contenu :</span>
        <div class="field-value"><?= nl2br(htmlspecialchars($rapport['contenu'])); ?></div>
    </div>

    <div>
        <span class="field-label">Date de soumission :</span>
        <div class="field-value"><?= htmlspecialchars($rapport['date_soumission']); ?></div>
    </div>

    <div>
        <span class="field-label">Date et heure de validation par le commissaire :</span>
        <div class="field-value">
            <?= !empty($rapport['date_validation_commissaire'])
                ? date('d/m/Y H:i:s', strtotime($rapport['date_validation_commissaire']))
                : "❌ Non validé"; ?>
        </div>
    </div>

    <a href="view_rapport_dir.php" class="btn-retour">⬅️ Retour aux rapports</a>
</div>

</body>
</html>
