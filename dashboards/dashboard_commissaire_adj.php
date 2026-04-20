<?php
require_once '../includes/auth.php';
require_login();
require_role('commissaire_adj');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Commissaire Général Adjoint</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8faff; padding: 20px; }
        h2 { color: #5a0066; }
        .box {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            max-width: 600px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        a.button {
            display: inline-block;
            margin: 10px 5px;
            padding: 10px 15px;
            background-color: #5a0066;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        a.button:hover {
            background-color: #3b0046;
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>Bienvenue, Commissaire Général Adjoint</h2>
        <p>Actions disponibles :</p>

        <a class="button" href="../actions/submit_report.php">📤 Soumettre un rapport</a>
        <a class="button" href="../actions/view_my_reports.php">📂 Voir mes rapports soumis</a>
        <a class="button" href="../actions/view_recommendations.php">📝 Voir les recommandations</a>
        <!--  <a class="button" href="../actions/send_all_to_auditor.php">➡️ Envoyer un rapport à l’auditeur</a> -->
        <a class="button" href="../logout.php">🚪 Déconnexion</a>
    </div>
</body>
</html>
