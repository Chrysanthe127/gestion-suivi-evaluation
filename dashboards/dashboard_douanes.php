<?php
require_once '../includes/auth.php';
require_once '../includes/db.php'; // Connexion mysqli $conn
require_login();

// Vérifier si l'utilisateur est commissaire des douanes
$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'utilisateur + son commissariat
$stmt_user = $conn->prepare("
    SELECT u.nom, u.prenom, u.role, c.nom_commissariat
    FROM users u
    LEFT JOIN commissariats c ON c.user_id = u.id
    WHERE u.id = ?
");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
$stmt_user->close();

// Vérifier que c'est bien un commissaire des douanes
if ($user['role'] !== 'commissaire' || stripos($user['nom_commissariat'], 'douanes') === false) {
    echo "❌ Accès refusé. Vous n'êtes pas commissaire des douanes.";
    exit();
}

/*
 * Compter le nombre de recommandations reçues et NON encore utilisées dans un rapport 
 * qui a été envoyé à l’audit, pour que seules les recommandations réellement nouvelles apparaissent
 */
$stmt_rec_non_traitees = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM recommandations r
    JOIN recommandation_access ra ON r.id = ra.recommandation_id
    WHERE ra.user_id = ?
      AND r.id NOT IN (
        SELECT recommandation_id
        FROM rapports
        WHERE recommandation_id IS NOT NULL
          AND statut = 'envoye_audit'
      )
");
$stmt_rec_non_traitees->bind_param("i", $user_id);
$stmt_rec_non_traitees->execute();
$result_rec_non_traitees = $stmt_rec_non_traitees->get_result();
$row_rec_non_traitees = $result_rec_non_traitees->fetch_assoc();
$nb_recommandations_non_traitees = $row_rec_non_traitees['total'];
$stmt_rec_non_traitees->close();

// Compter le nombre total de recommandations reçues
$stmt_total_recues = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM recommandations r
    JOIN recommandation_access ra ON r.id = ra.recommandation_id
    WHERE ra.user_id = ?
");
$stmt_total_recues->bind_param("i", $user_id);
$stmt_total_recues->execute();
$result_total_recues = $stmt_total_recues->get_result();
$row_total_recues = $result_total_recues->fetch_assoc();
$nb_recommandations_recues = $row_total_recues['total'];
$stmt_total_recues->close();

// Compter le nombre total de rapports soumis
$stmt_submis = $conn->prepare("SELECT COUNT(*) AS total FROM rapports WHERE commissaire_id = ?");
$stmt_submis->bind_param("i", $user_id);
$stmt_submis->execute();
$result_submis = $stmt_submis->get_result();
$row_submis = $result_submis->fetch_assoc();
$nb_rapports_submis = $row_submis['total'];
$stmt_submis->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Commissaire des Douanes</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #e9f5ff; padding: 20px; }
        h2 { color: #004080; }
        .box {
            background-color: #ffffff;
            border-radius: 10px;
            padding: 20px;
            max-width: 800px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            position: relative;
        }
        .user-info {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: #004080;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-align: right;
        }
        .notification {
            background-color: #fffae6;
            border-left: 5px solid #ffc107;
            padding: 10px;
            margin-bottom: 15px;
            font-weight: bold;
        }
        a.button {
            display: inline-block;
            margin: 10px 5px;
            padding: 10px 15px;
            background-color: #004080;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        a.button:hover {
            background-color: #002a5e;
        }
        .stats {
            margin-top: 20px;
            background-color: #f0f8ff;
            padding: 10px;
            border-radius: 5px;
        }
        .stats p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="user-info">
            <?php
                echo htmlspecialchars($user['nom']) . ' ' . htmlspecialchars($user['prenom']) . '<br>';
                echo 'Rôle : ' . htmlspecialchars($user['role']) . '<br>';
                echo 'Commissariat : ' . (!empty($user['nom_commissariat']) ? htmlspecialchars($user['nom_commissariat']) : 'Aucun');
            ?>
        </div>

        <?php if ($nb_recommandations_non_traitees > 0): ?>
            <div class="notification">
                🛎️ Vous avez <?php echo $nb_recommandations_non_traitees; ?> nouvelle(s) recommandation(s) à traiter.
            </div>
        <?php endif; ?>

        <h2>Bienvenue, Commissaire des Douanes et Accises</h2>
        <p>Actions disponibles :</p>

        <a class="button" href="../actions/submit_report.php">📤 Soumettre un rapport</a>
        <a class="button" href="../actions/view_my_reports.php">📂 Voir mes rapports déjà soumis (<?php echo $nb_rapports_submis; ?>)</a>
        <a class="button" href="../actions/view_recommendations.php">📝 Voir les recommandations (<?php echo $nb_recommandations_recues; ?>)</a>
        <a class="button" href="../logout.php">🚪 Déconnexion</a>

        <div class="stats">
            <p>Total recommandations reçues : <?php echo $nb_recommandations_recues; ?></p>
       <!-- <p>Total recommandations non traitées : <?php echo $nb_recommandations_non_traitees; ?></p> -->
            <p>Total rapports soumis : <?php echo $nb_rapports_submis; ?></p>
        </div>
    </div>
</body>
</html>
