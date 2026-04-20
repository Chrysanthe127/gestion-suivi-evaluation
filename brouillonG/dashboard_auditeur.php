<?php  
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$allowed_roles = ['auditeur', 'dg'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$commissariat_nom = null;
$commissariat_id = null;
$user_id = $_SESSION['user_id'];

// 🔎 Commissariat de l’auditeur
$stmt = $conn->prepare("
    SELECT c.id, c.nom_commissariat 
    FROM auditeur_commissariat ac
    JOIN commissariats c ON c.id = ac.commissariat_id
    WHERE ac.auditeur_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $commissariat_id = $row['id'];
    $commissariat_nom = $row['nom_commissariat'];
}
$stmt->close();

// 🔍 Récupérer nom et prénom de l'utilisateur
$stmt = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($nom_user, $prenom_user);
$stmt->fetch();
$stmt->close();


// 🔔 Rapports non évalués de SON commissariat
$rapport_non_evalue = 0;
if ($commissariat_id) {
    $stmt = $conn->prepare("
        SELECT COUNT(r.id)
        FROM rapports r
        JOIN users u ON u.id = r.commissaire_id
        JOIN commissariats c ON c.user_id = u.id
        WHERE c.id = ?
        AND r.id NOT IN (
            SELECT rapport_id FROM evaluations WHERE evalueur_id = ?
        )
    ");
    $stmt->bind_param("ii", $commissariat_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($rapport_non_evalue);
    $stmt->fetch();
    $stmt->close();
}

// 🔔 Tous les rapports non évalués
$total_rapports_non_evalues = 0;
$stmt = $conn->prepare("
    SELECT COUNT(r.id)
    FROM rapports r
    WHERE r.id NOT IN (
        SELECT rapport_id FROM evaluations WHERE evalueur_id = ?
    )
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($total_rapports_non_evalues);
$stmt->fetch();
$stmt->close();

// 📊 Statistiques globales
// Total de rapports reçus
$stmt = $conn->prepare("SELECT COUNT(*) FROM rapports");
$stmt->execute();
$stmt->bind_result($total_rapports);
$stmt->fetch();
$stmt->close();

// Rapports évalués par moi
$stmt = $conn->prepare("SELECT COUNT(*) FROM evaluations WHERE evalueur_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($total_evalues_par_moi);
$stmt->fetch();
$stmt->close();

// Rapports évalués par tous les auditeurs
$stmt = $conn->prepare("SELECT COUNT(DISTINCT rapport_id) FROM evaluations");
$stmt->execute();
$stmt->bind_result($total_evalues_tous);
$stmt->fetch();
$stmt->close();

// 🔄 Recommandations créées par moi
$stmt = $conn->prepare("SELECT COUNT(*) FROM recommandations WHERE auteur_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($recommandations_par_moi);
$stmt->fetch();
$stmt->close();

// 🔄 Recommandations créées par TOUS les auditeurs
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM recommandations r
    JOIN users u ON r.auteur_id = u.id
    WHERE u.role = 'auditeur'
");
$stmt->execute();
$stmt->bind_result($recommandations_par_auditeurs);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Auditeur / Directeur Général</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f8ff; padding: 20px; }
        h2, h3 { color: #1e3c72; }
        ul { padding-left: 20px; line-height: 1.6; }
        ul li { color: #333; }
        .box {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            max-width: 650px;
            box-shadow: 0 0 10px rgba(0,0,0,0.08);
            margin-top: 80px;
        }
        .notification {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        a.button {
            display: inline-block;
            margin: 10px 5px;
            padding: 10px 15px;
            background-color: #1e3c72;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        a.button:hover { background-color: #122952; }
        .top-bar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            background-color: #1e3c72;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            position: fixed; top: 0; left: 0; right: 0;
        }
        .top-bar a {
            color: white;
            font-weight: bold;
            text-decoration: none;
            margin-left: 20px;
        }
        .top-bar a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="top-bar">
    <a href="../compte/compte_auditeur.php">👤 Mon compte</a>
    <a href="../logout.php">🚪 Déconnexion</a>
</div>

<div class="box">
    <h2>Bienvenue, <?= ucfirst($prenom_user) ?> <?= strtoupper($nom_user) ?></h2>

    <?php if ($commissariat_nom): ?>
        <p><strong>📍 Commissariat assigné :</strong> <?= htmlspecialchars($commissariat_nom); ?></p>
    <?php endif; ?>

    <?php if ($rapport_non_evalue > 0): ?>
        <div class="notification">
            🔔 Vous avez <strong><?= $rapport_non_evalue; ?> rapport(s)</strong> non évalué(s) du <strong><?= htmlspecialchars($commissariat_nom); ?></strong>.
        </div>
    <?php endif; ?>

    <?php if ($total_rapports_non_evalues > 0): ?>
        <div class="notification">
            🔔 Vous avez <strong><?= $total_rapports_non_evalues; ?> rapport(s)</strong> non évalué(s) dans l’ensemble des commissariats.
        </div>
    <?php endif; ?>

    <p>Vous avez accès aux fonctionnalités suivantes :</p>
    
    <a class="button" href="../gerer/gestion_recommandation.php">📝 Gérer des recommandations</a>
    <a class="button" href="../gerer/gestion_rapport_commissaire.php">📥 Gérer rapports des commissaires</a>

    <hr style="margin: 20px 0;">

    <h3>📊 Statistiques générales</h3>
    <ul>
        <li><strong>Total de rapports reçus :</strong> <?= $total_rapports; ?></li>
        <li><strong>Rapports évalués par vous :</strong> <?= $total_evalues_par_moi; ?></li>
        <li><strong>Rapports évalués par tous les auditeurs :</strong> <?= $total_evalues_tous; ?></li>
        <li><strong>Recommandations créées par vous :</strong> <?= $recommandations_par_moi; ?></li>
        <li><strong>Recommandations créées par tous les auditeurs :</strong> <?= $recommandations_par_auditeurs; ?></li>
    </ul>
</div>

</body>
</html>
