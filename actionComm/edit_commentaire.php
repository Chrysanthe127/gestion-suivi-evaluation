<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier si l'utilisateur est un commissaire général
$is_commissaire_generale = false;

if ($_SESSION['role'] === 'commissaire') {
    $user_id = $_SESSION['user_id'];
    $stmt_check = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($row_check) {
        $nom_commissariat = strtolower(str_replace(['é','è','ê','ë'],'e', $row_check['nom_commissariat']));
        if (strpos($nom_commissariat, 'generale') !== false) {
            $is_commissaire_generale = true;
        }
    }
}

// Vérifier si l'utilisateur a accès (seulement commissaire générale)
if ($_SESSION['role'] !== 'commissaire_generale' && !$is_commissaire_generale) {
    header("Location: ../login.php");
    exit();
}

// Vérification de l'ID de l'évaluation
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../dashboards/dashboard_commissaire_generale.php");
    exit();
}

$evaluation_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'];

// Requête pour récupérer les détails de l'évaluation
$sql_evaluation = "
SELECT 
    e.id, 
    e.cg_commentaire,
    e.rapport_id,
    r.titre as rapport_titre
FROM evaluations e
JOIN rapports r ON e.rapport_id = r.id
WHERE e.id = ?
";

$stmt = $conn->prepare($sql_evaluation);
$stmt->bind_param("i", $evaluation_id);
$stmt->execute();
$result_evaluation = $stmt->get_result();

if ($result_evaluation->num_rows === 0) {
    header("Location: ../dashboards/dashboard_commissaire_generale.php");
    exit();
}

$evaluation = $result_evaluation->fetch_assoc();
$stmt->close();

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau_commentaire = trim($_POST['commentaire']);
    
    if (!empty($nouveau_commentaire)) {
        $sql_update = "UPDATE evaluations SET cg_commentaire = ? WHERE id = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("si", $nouveau_commentaire, $evaluation_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Commentaire modifié avec succès.";
            header("Location: ../actions/view_rapport_detail_evaluation.php?id=" . $evaluation['rapport_id']);
            exit();
        } else {
            $error_message = "Erreur lors de la modification du commentaire.";
        }
        $stmt->close();
    } else {
        $error_message = "Le commentaire ne peut pas être vide.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier le commentaire - <?php echo htmlspecialchars($evaluation['rapport_titre']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f5f9fc;
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .form-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            min-height: 150px;
            resize: vertical;
        }
        .btn {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-right: 10px;
            border: none;
            cursor: pointer;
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
        .error {
            color: #e74c3c;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #fadbd8;
            border-radius: 4px;
        }
        .success {
            color: #27ae60;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #d5f4e6;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Modifier le commentaire</h1>
    <a href="../actions/view_rapport_detail_evaluation.php?id=<?php echo $evaluation['rapport_id']; ?>" class="btn btn-retour">🔙 Retour</a>
</div>

<div class="form-container">
    <p><strong>Rapport:</strong> <?php echo htmlspecialchars($evaluation['rapport_titre']); ?></p>
    
    <?php if (isset($error_message)): ?>
        <div class="error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="commentaire">Commentaire:</label>
            <textarea id="commentaire" name="commentaire" required><?php echo htmlspecialchars($evaluation['cg_commentaire']); ?></textarea>
        </div>
        
        <div>
            <button type="submit" class="btn btn-modifier">💾 Enregistrer les modifications</button>
            <a href="../actions/view_rapport_detail_evaluation.php?id=<?php echo $evaluation['rapport_id']; ?>" class="btn btn-retour">Annuler</a>
        </div>
    </form>
</div>

</body>
</html>