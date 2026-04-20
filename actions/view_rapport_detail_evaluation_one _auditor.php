<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$allowed_roles = ['auditeur', 'dg', 'admin_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

// Vérifier que l'ID du rapport est présent et valide
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: mes_evaluations.php");
    exit();
}

$rapport_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Récupérer les détails du rapport et toutes ses évaluations
$sql = "
SELECT 
    r.id AS rapport_id, 
    r.titre, 
    r.contenu, 
    r.date_creation,
    u.nom AS auteur_nom, 
    u.prenom AS auteur_prenom,
    c.nom_commissariat,
    e.id AS evaluation_id,
    e.commentaire,
    e.note,
    e.date_evaluation,
    rec.titre AS recommandation_titre,
    rec.contenu AS recommandation_contenu,
    eu.id AS evaluateur_id,
    eu.nom AS evaluateur_nom,
    eu.prenom AS evaluateur_prenom
FROM rapports r
JOIN users u ON r.commissaire_id = u.id
LEFT JOIN commissariats c ON u.id = c.user_id
LEFT JOIN evaluations e ON r.id = e.rapport_id
LEFT JOIN users eu ON e.evalueur_id = eu.id
LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
WHERE r.id = ?
ORDER BY e.date_evaluation DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $rapport_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: mes_evaluations.php");
    exit();
}

// Récupérer les données du rapport (première ligne)
$rapport = $result->fetch_assoc();

// Stocker toutes les évaluations
$evaluations = [];
if ($rapport['evaluation_id']) {
    $evaluations[] = $rapport;
    while ($row = $result->fetch_assoc()) {
        $evaluations[] = $row;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail du rapport évalué</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background-color: #f2f7fa; max-width: 900px; margin: 0 auto; }
        .rapport-container { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        h1 { color: #0a4d8c; margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        .meta-info { font-size: 0.9em; color: #555; margin-bottom: 20px; }
        .meta-info span { display: inline-block; margin-right: 20px; }
        .contenu { line-height: 1.6; margin-bottom: 30px; white-space: pre-line; }
        .evaluation-section { background-color: #f9f9f9; border-radius: 8px; padding: 20px; margin-top: 30px; border-left: 4px solid #2980b9; }
        .evaluation-section h2 { margin-top: 0; color: #2980b9; }
        .note { font-size: 1.2em; font-weight: bold; color: #27ae60; margin: 10px 0; }
        .commentaire { background-color: white; padding: 15px; border-radius: 5px; border: 1px solid #eee; }
        .recommandation { margin-top: 30px; padding: 20px; background-color: #e8f4f8; border-radius: 8px; }
        .recommandation h2 { margin-top: 0; color: #16a085; }
        .action-buttons { margin-top: 20px; display: flex; gap: 15px; }
        .action-buttons a { display: inline-block; padding: 10px 15px; border-radius: 5px; text-decoration: none; font-weight: bold; }
        .btn-modifier { background-color: #3498db; color: white; }
        .btn-modifier:hover { background-color: #2980b9; }
        .btn-retour { background-color: #95a5a6; color: white; }
        .btn-retour:hover { background-color: #7f8c8d; }
        .btn-annuler { background-color: #e74c3c; color: white; }
        .btn-annuler:hover { background-color: #c0392b; }
        .evaluation-item { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .evaluation-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
    </style>
</head>
<body>

<div class="rapport-container">
    <div class="top-buttons">
        <a href="javascript:history.back()" class="btn-retour">🔙 Retour</a>
        <a href="../dashboards/dashboard_auditeur.php" class="btn-retour">🏠 Accueil</a>
    </div>

    <h1><?= htmlspecialchars($rapport['titre']); ?></h1>
    
    <div class="meta-info">
        <span><strong>Auteur :</strong> <?= htmlspecialchars($rapport['auteur_nom'] . ' ' . $rapport['auteur_prenom']); ?></span>
        <span><strong>Commissariat :</strong> <?= htmlspecialchars($rapport['nom_commissariat'] ?? 'Non attribué'); ?></span>
        <span><strong>Date création :</strong> <?= date("d/m/Y", strtotime($rapport['date_creation'])); ?></span>
    </div>
    
    <div class="contenu"><?= nl2br(htmlspecialchars($rapport['contenu'])); ?></div>
    
    <?php if (!empty($rapport['recommandation_titre'])): ?>
    <div class="recommandation">
        <h2>📌 Recommandation associée</h2>
        <h3><?= htmlspecialchars($rapport['recommandation_titre']); ?></h3>
        <p><?= nl2br(htmlspecialchars($rapport['recommandation_contenu'])); ?></p>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($evaluations)): ?>
    <div class="evaluation-section">
        <h2>📝 Évaluations</h2>
        
        <?php foreach ($evaluations as $evaluation): ?>
        <div class="evaluation-item">
            <div class="meta-info">
                <span><strong>Évaluateur :</strong> <?= htmlspecialchars($evaluation['evaluateur_prenom'] . ' ' . $evaluation['evaluateur_nom']); ?></span>
                <span><strong>Date évaluation :</strong> <?= date("d/m/Y", strtotime($evaluation['date_evaluation'])); ?></span>
            </div>
            
            <div class="note">Note : <?= $evaluation['note']; ?>/10</div>
            
            <div class="commentaire">
                <h3>Commentaire :</h3>
                <p><?= nl2br(htmlspecialchars($evaluation['commentaire'])); ?></p>
            </div>

            <?php if (isset($evaluation['evaluateur_id']) && $evaluation['evaluateur_id'] == $user_id): ?>
            <div class="action-buttons">
                <a href="edit_evaluation.php?id=<?= $evaluation['evaluation_id']; ?>" class="btn-modifier">✏️ Modifier</a>
                <a href="cancel_evaluation.php?id=<?= $evaluation['evaluation_id']; ?>" 
                   class="btn-annuler" 
                   onclick="return confirm('Êtes-vous sûr de vouloir annuler cette évaluation ?');">
                   🗑️ Annuler
                </a>
            </div>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

</body>
</html>
