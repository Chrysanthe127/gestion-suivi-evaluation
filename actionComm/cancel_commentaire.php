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

// Requête pour récupérer les détails de l'évaluation
$sql_evaluation = "
SELECT 
    e.id, 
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

// Vérifier si la confirmation a été reçue
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    // Supprimer le commentaire du commissaire général
    $sql_update = "DELETE FROM evaluations WHERE id = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("i", $evaluation_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Commentaire annulé avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de l'annulation du commentaire.";
    }
    $stmt->close();
    
    header("Location: ../actions/view_rapport_detail_evaluation.php?id=" . $evaluation['rapport_id']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Annuler le commentaire - <?php echo htmlspecialchars($evaluation['rapport_titre']); ?></title>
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
        .confirmation-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-right: 10px;
        }
        .btn-retour {
            background-color: #95a5a6;
            color: white;
        }
        .btn-retour:hover {
            background-color: #7f8c8d;
        }
        .btn-confirm {
            background-color: #e74c3c;
            color: white;
        }
        .btn-confirm:hover {
            background-color: #c0392b;
        }
        .warning {
            color: #e67e22;
            font-size: 1.2em;
            margin: 20px 0;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Annuler le commentaire</h1>
    <a href="view_rapport_detail_evaluation.php?id=<?php echo $evaluation['rapport_id']; ?>" class="btn btn-retour">🔙 Retour</a>
</div>

<div class="confirmation-container">
    <div class="warning">
        ⚠️ Êtes-vous sûr de vouloir annuler votre commentaire sur le rapport "<?php echo htmlspecialchars($evaluation['rapport_titre']); ?>"?
    </div>
    <p>Cette action supprimera définitivement votre commentaire.</p>
    
    <div>
        <a href="cancel_commentaire.php?id=<?php echo $evaluation_id; ?>&confirm=yes" class="btn btn-confirm">🗑️ Oui, annuler le commentaire</a>
        <a href="view_rapport_detail_evaluation.php?id=<?php echo $evaluation['rapport_id']; ?>" class="btn btn-retour">Non, retourner aux détails</a>
    </div>
</div>

</body>
</html>