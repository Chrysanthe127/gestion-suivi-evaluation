<?php
session_start();
require_once '../includes/db.php';

// Vérifier que l'utilisateur est connecté et est directeur
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "directeur") {
    header("Location: ../login.php");
    exit();
}

$directeur_id = $_SESSION["user_id"];
$nom_direction = $_SESSION["direction"] ?? 'Direction inconnue';

// Récupérer nom et prénom du directeur connecté
$stmt_user = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt_user->bind_param("i", $directeur_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
$stmt_user->close();

// Récupérer les recommandations de son commissariat
$stmt = $conn->prepare("
    SELECT r.id, r.titre
    FROM recommandations r
    ORDER BY r.id DESC
");
$stmt->execute();
$result_recommandations = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Directeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: "Roboto", Arial, sans-serif;
            margin: 0;
            display: flex;
            background: #f9f9f9;
        }
        .sidebar {
            width: 240px;
            background: #fff;
            border-right: 1px solid #ddd;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
        }
        .sidebar h2 {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #ddd;
            font-size: 18px;
            color: #333;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #030303;
            text-decoration: none;
            font-size: 14px;
        }
        .sidebar a i {
            margin-right: 20px;
            font-size: 18px;
            width: 20px;
        }
        .sidebar a:hover {
            background: #f2f2f2;
        }
        .sidebar hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 10px 0;
        }
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: calc(100% - 240px);
        }
        .main-content h1 {
            margin-top: 0;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Directeur</h2>
    <a href="../actions/directeur/view_recommendations_directeur.php"><i class="fas fa-thumbtack"></i> Voir recommandations</a>
    <a href="../actions/directeur/soumettre_rapport_dir.php"><i class="fas fa-upload"></i> Soumettre un rapport</a>
    <a href="../actions/directeur/view_rapport_dir.php"><i class="fas fa-folder-open"></i> Voir rapports soumis</a>
    <hr>
    <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
</div>

<div class="main-content">
    <h1>Bienvenue, <?= htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></h1>
    <p>Direction : <?= htmlspecialchars($nom_direction); ?></p>

    <!-- Ajoute ici tes sections recommandations et rapports -->
</div>

</body>
</html>
