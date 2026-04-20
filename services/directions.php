<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>gestion_services des directions</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f8ff;
            padding: 20px;
        }
        h2 {
            color: #1e3c72;
        }
        .box {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            max-width: 650px;
            margin: auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.08);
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
        a.button:hover {
            background-color: #122952;
        }
        .top-buttons {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 650px;
            margin: auto;
            margin-bottom: 20px;
        }
        .top-buttons a {
            background-color: #007bff;
            color: white;
            padding: 8px 14px;
            border-radius: 5px;
            text-decoration: none;
        }
        .top-buttons a:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

<div class="top-buttons">
    <a href="javascript:history.back()">🔙 Retour</a>
    <a href="../dashboards/dashboard_<?php echo $_SESSION['role']; ?>.php">🏠 Accueil</a>
</div>

<div class="box">
    <h2>Bienvenue dans la page de gestion des directions</h2>
    <a class="button" href="../services/add_direction.php">Ajouter une direction</a>
    <a class="button" href="../services/list_directions.php">➕ Liste services des directions</a>
</div>

</body>
</html>
