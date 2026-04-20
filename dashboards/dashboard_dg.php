<?php
require_once '../includes/auth.php';
require_login();
require_role('dg');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Directeur Général</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #fffdf2; padding: 20px; }
        h2 { color: #b22222; }
        .box {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            max-width: 700px;
            box-shadow: 0 0 10px rgba(0,0,0,0.07);
        }
        a.button {
            display: inline-block;
            margin: 10px 5px;
            padding: 10px 15px;
            background-color: #b22222;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        a.button:hover {
            background-color: #7c1616;
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>Bienvenue, Directeur Général</h2>
        <p>Vous avez une vue globale sur les éléments suivants :</p>

        <a class="button" href="../actions/submit_report.php">📁 Consulter tous les rapports</a>
        <a class="button" href="../actions/add_recommendation.php">📋 Voir les recommandations</a>
        <a class="button" href="../actions/evaluate_report.php">📊 Voir les évaluations</a>
        <a class="button" href="../actions/see_evaluations.php">🔎 Synthèse et suivi</a>
        <a class="button" href="../logout.php">🚪 Déconnexion</a>
    </div>
</body>
</html>
