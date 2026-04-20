<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier rôle ou commissariat contenant 'generale'
$allowed_roles = ['auditeur', 'dg', 'admin_generale', 'commissaire_generale'];
$is_commissaire_generale = false;
$is_auditeur = ($_SESSION['role'] === 'auditeur');

// Vérification pour les commissaires qui ont "generale" dans leur nom de commissariat
if ($_SESSION['role'] === 'commissaire') {
    $user_id = $_SESSION['user_id'];
    $stmt_check = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($row_check) {
        $nom_commissariat = strtolower(str_replace(['é','è','ê','ë'],'e', $row_check['nom_commissariat'])); // normaliser accents
        if (strpos($nom_commissariat, 'generale') !== false) {
            $is_commissaire_generale = true;
        }
    }
}

// Vérifier si l'utilisateur a accès
if (!in_array($_SESSION['role'], $allowed_roles) && !$is_commissaire_generale) {
    header("Location: ../login.php");
    exit();
}

// Vérification de l'ID du rapport
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Redirection différente selon le rôle
    if ($_SESSION['role'] === 'commissaire_generale' || $is_commissaire_generale) {
        header("Location: ../dashboards/dashboard_commissaire_generale.php");
    } else {
        header("Location: mes_evaluations.php");
    }
    exit();
}

$rapport_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'];

// Requête pour récupérer les détails du rapport
$sql_rapport = "
SELECT 
    r.id, 
    r.titre, 
    r.contenu, 
    r.date_creation,
    u.nom AS auteur_nom, 
    u.prenom AS auteur_prenom,
    c.nom_commissariat,
    rec.titre AS recommandation_titre,
    rec.contenu AS recommandation_contenu
FROM rapports r
JOIN users u ON r.commissaire_id = u.id
LEFT JOIN commissariats c ON u.id = c.user_id
LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
WHERE r.id = ?
";

$stmt = $conn->prepare($sql_rapport);
$stmt->bind_param("i", $rapport_id);
$stmt->execute();
$result_rapport = $stmt->get_result();

if ($result_rapport->num_rows === 0) {
    // Redirection différente selon le rôle
    if ($_SESSION['role'] === 'commissaire_generale' || $is_commissaire_generale) {
        header("Location: ../dashboards/dashboard_commissaire_generale.php");
    } else {
        header("Location: mes_evaluations.php");
    }
    exit();
}

$rapport = $result_rapport->fetch_assoc();
$stmt->close();

// Requête pour récupérer toutes les évaluations du rapport
$sql_evaluations = "
SELECT 
    e.id AS evaluation_id,
    e.commentaire,
    e.cg_commentaire,
    e.note,
    e.date_evaluation,
    eu.id AS evaluateur_id,
    eu.nom AS evaluateur_nom,
    eu.prenom AS evaluateur_prenom,
    eu.role AS evaluateur_role,
    ac.commissariat_id,
    c.nom_commissariat AS evaluateur_commissariat
FROM evaluations e
JOIN users eu ON e.evalueur_id = eu.id
LEFT JOIN auditeur_commissariat ac ON eu.id = ac.auditeur_id
LEFT JOIN commissariats c ON ac.commissariat_id = c.id
WHERE e.rapport_id = ?
ORDER BY e.date_evaluation DESC
";

$stmt = $conn->prepare($sql_evaluations);
$stmt->bind_param("i", $rapport_id);
$stmt->execute();
$result_evaluations = $stmt->get_result();
$evaluations = $result_evaluations->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails des évaluations - <?php echo htmlspecialchars($rapport['titre']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f5f9fc;
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .rapport-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .rapport-title {
            color: #1a5276;
            margin-top: 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 0.9em;
            color: #555;
        }
        .meta-info span {
            display: flex;
            align-items: center;
        }
        .contenu {
            line-height: 1.6;
            white-space: pre-line;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .recommandation {
            margin-top: 20px;
            padding: 15px;
            background-color: #eaf2f8;
            border-radius: 5px;
        }
        .evaluations-section {
            margin-top: 30px;
        }
        .evaluation-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid #3498db;
        }
        .evaluateur-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }
        .evaluateur-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .evaluateur-details {
            flex-grow: 1;
        }
        .evaluateur-nom {
            font-weight: bold;
            margin-bottom: 2px;
        }
        .evaluateur-role {
            font-size: 0.8em;
            color: #7f8c8d;
        }
        .evaluation-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 10px;
            font-size: 0.9em;
            color: #555;
        }
        .note {
            font-weight: bold;
            color: #27ae60;
            font-size: 1.1em;
        }
        .commentaire {
            margin-top: 15px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-right: 10px;
            font-size: 0.9em;
        }
        .btn-retour {
            background-color: #95a5a6;
            color: white;
        }
        .btn-retour:hover {
            background-color: #7f8c8d;
        }
        .btn-modifier {
            background-color: #3498db;
            color: white;
        }
        .btn-modifier:hover {
            background-color: #2980b9;
        }
        .btn-annuler {
            background-color: #e74c3c;
            color: white;
        }
        .btn-annuler:hover {
            background-color: #c0392b;
        }
        .no-evaluations {
            text-align: center;
            padding: 30px;
            color: #7f8c8d;
            font-style: italic;
        }
        
        /* Style pour le bouton d'accueil spécifique au commissaire générale */
        .btn-accueil {
            background-color: #9b59b6;
            color: white;
        }
        .btn-accueil:hover {
            background-color: #8e44ad;
        }
        
        /* Styles pour différencier les évaluations */
        .evaluation-auditeur {
            border-left-color: #3498db;
        }
        .evaluation-commissaire {
            border-left-color: #9b59b6;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Détails des évaluations</h1>
    <div>
       
        <?php if ($_SESSION['role'] === 'commissaire_generale' || $is_commissaire_generale): ?>
            <a href="../actions/all_evaluated_reports.php" class="btn btn-accueil">🔙 Retour</a>
        <?php elseif ($_SESSION['role'] === 'auditeur'): ?>
            <a href="../actions/all_evaluated_reports.php" class="btn btn-accueil">🔙 Retour</a>
        <?php elseif ($_SESSION['role'] === 'dg'): ?>
            <a href="../dashboards/dashboard_dg.php" class="btn btn-accueil">🏠 Accueil</a>
        <?php elseif ($_SESSION['role'] === 'admin_generale'): ?>
            <a href="../dashboards/dashboard_admin.php" class="btn btn-accueil">🏠 Accueil</a>
        <?php endif; ?>
    </div>
</div>

<div class="rapport-card">
    <h2 class="rapport-title"><?php echo htmlspecialchars($rapport['titre']); ?></h2>
    
    <div class="meta-info">
        <span><strong>📝 Auteur :</strong> <?php echo htmlspecialchars($rapport['auteur_nom'] . ' ' . $rapport['auteur_prenom']); ?></span>
        <span><strong>🏢 Commissariat :</strong> <?php echo htmlspecialchars($rapport['nom_commissariat'] ?? 'Non attribué'); ?></span>
        <span><strong>📅 Date création :</strong> <?php echo date("d/m/Y H:i", strtotime($rapport['date_creation'])); ?></span>
    </div>
    
    <div class="contenu">
        <?php echo nl2br(htmlspecialchars($rapport['contenu'])); ?>
    </div>
    
    <?php if (!empty($rapport['recommandation_titre'])): ?>
    <div class="recommandation">
        <h3>📌 Recommandation associée</h3>
        <h4><?php echo htmlspecialchars($rapport['recommandation_titre']); ?></h4>
        <p><?php echo nl2br(htmlspecialchars($rapport['recommandation_contenu'])); ?></p>
    </div>
    <?php endif; ?>
</div>

<div class="evaluations-section">
    <h2>📊 Évaluations du rapport</h2>
    
    <?php if (count($evaluations) > 0): ?>
        <?php foreach ($evaluations as $evaluation): ?>
        <?php
            $is_commissaire_eval = ($evaluation['evaluateur_role'] === 'commissaire' || $evaluation['evaluateur_role'] === 'commissaire_generale');
            $is_auditeur_eval = ($evaluation['evaluateur_role'] === 'auditeur');
            $show_buttons = ($evaluation['evaluateur_id'] == $current_user_id);
        ?>
        
        <div class="evaluation-card <?php echo $is_commissaire_eval ? 'evaluation-commissaire' : 'evaluation-auditeur'; ?>">
            <div class="evaluateur-info">
                <div class="evaluateur-avatar">
                    <?php echo strtoupper(substr($evaluation['evaluateur_prenom'], 0, 1) . strtoupper(substr($evaluation['evaluateur_nom'], 0, 1))); ?>
                </div>
                <div class="evaluateur-details">
                    <div class="evaluateur-nom">
                        <?php echo htmlspecialchars($evaluation['evaluateur_prenom'] . ' ' . $evaluation['evaluateur_nom']); ?>
                        <?php if ($evaluation['evaluateur_commissariat']): ?>
                            <span style="font-weight:normal">(<?php echo htmlspecialchars($evaluation['evaluateur_commissariat']); ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div class="evaluateur-role">
                        <?php echo ucfirst(str_replace('_', ' ', $evaluation['evaluateur_role'])); ?>
                    </div>
                </div>
            </div>
            
            <div class="evaluation-meta">
                <span><strong>📅 Date évaluation :</strong> <?php echo date("d/m/Y H:i", strtotime($evaluation['date_evaluation'])); ?></span>
                
                <?php if (($is_commissaire_generale || $_SESSION['role'] === 'commissaire_generale') && $is_auditeur_eval): ?>
                    <!-- Commissaire générale voit la note des auditeurs -->
                    <span class="note">Note : <?php echo $evaluation['note']; ?>/10</span>
                <?php elseif ($is_auditeur && $is_auditeur_eval): ?>
                    <!-- Auditeur voit la note des autres auditeurs -->
                    <span class="note">Note : <?php echo $evaluation['note']; ?>/10</span>
                <?php elseif ($is_auditeur && $is_commissaire_eval): ?>
                    <!-- Auditeur ne voit pas la note du commissaire générale -->
                <?php endif; ?>
            </div>
            
            <div class="commentaire">
                <h4>Commentaire :</h4>
                <?php if ($is_commissaire_eval): ?>
                    <!-- Commentaire du commissaire générale -->
                    <p><?php echo nl2br(htmlspecialchars($evaluation['cg_commentaire'])); ?></p>
                <?php else: ?>
                    <!-- Commentaire de l'auditeur -->
                    <p><?php echo nl2br(htmlspecialchars($evaluation['commentaire'])); ?></p>
                <?php endif; ?>
            </div>
            
            <?php if ($show_buttons): ?>
            <div style="margin-top: 15px;">
                <?php if ($is_commissaire_eval): ?>
                    <!-- Boutons pour le commissaire générale (modifier/annuler son commentaire) -->
                    <a href="../actionComm/edit_commentaire.php?id=<?php echo $evaluation['evaluation_id']; ?>" class="btn btn-modifier">✏️ Modifier</a>
                    <a href="../actionComm/cancel_commentaire.php?id=<?php echo $evaluation['evaluation_id']; ?>" 
                       class="btn btn-annuler" 
                       onclick="return confirm('Êtes-vous sûr de vouloir annuler cette évaluation ?');">
                       🗑️ Annuler
                    </a>
                <?php else: ?>
                    <!-- Boutons pour l'auditeur (modifier/annuler son évaluation) -->
                    <a href="../actions/edit_evaluation.php?id=<?php echo $evaluation['evaluation_id']; ?>" class="btn btn-modifier">✏️ Modifier</a>
                    <a href="../actions/cancel_evaluation.php?id=<?php echo $evaluation['evaluation_id']; ?>" 
                       class="btn btn-annuler" 
                       onclick="return confirm('Êtes-vous sûr de vouloir annuler cette évaluation ?');">
                       🗑️ Annuler
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="no-evaluations">
            <p>Ce rapport n'a pas encore été évalué.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>