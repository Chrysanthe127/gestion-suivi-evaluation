<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit(); }

$user_id = $_SESSION['user_id'];
$is_commissaire_generale = false;

if ($_SESSION['role'] === 'commissaire') {
    $stmt_check = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($row_check) {
        $nom_commissariat = strtolower(str_replace(['é','è','ê','ë'],'e', $row_check['nom_commissariat']));
        if (strpos($nom_commissariat, 'generale') !== false) { $is_commissaire_generale = true; }
    }
}

if (!$is_commissaire_generale) { header('Location: ../login.php'); exit(); }

if (!isset($_GET['id'])) { header('Location: listes_recommendation.php?error=Aucune recommandation spécifiée'); exit(); }
$reco_id = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $commentaire = trim($_POST['commentaire']);
    if (!empty($commentaire)) {
        $stmt = $conn->prepare("UPDATE recommandations SET commentaire = ? WHERE id = ?");
        $stmt->bind_param("si", $commentaire, $reco_id);
        if ($stmt->execute()) { $success = "Commentaire ajouté avec succès."; } 
        else { $error = "Erreur lors de l'enregistrement du commentaire."; }
        $stmt->close();
    } else { $error = "Veuillez saisir un commentaire."; }
}

$stmt = $conn->prepare("SELECT titre, contenu FROM recommandations WHERE id = ?");
$stmt->bind_param("i", $reco_id);
$stmt->execute();
$result = $stmt->get_result();
$reco = $result->fetch_assoc();
$stmt->close();

if (!$reco) { header('Location: listes_recommendation.php?error=Recommandation introuvable'); exit(); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commenter une recommandation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>:root{--primary:#4361ee;--primary-hover:#3a56d4;--success:#4cc9f0;--danger:#f72585;--light:#f8f9fa;--dark:#212529;--gray:#6c757d;--border-radius:8px;--shadow:0 4px 6px rgba(0,0,0,0.05),0 1px 3px rgba(0,0,0,0.1);}*{margin:0;padding:0;box-sizing:border-box;}body{font-family:'Inter',sans-serif;background-color:#f5f7fb;color:var(--dark);line-height:1.6;padding:2rem;}.container{max-width:800px;margin:0 auto;}.card{background:white;padding:2rem;border-radius:var(--border-radius);box-shadow:var(--shadow);}.card-title{font-size:1.5rem;font-weight:600;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem;}.card-subtitle{font-size:1.1rem;color:var(--dark);margin-bottom:0.5rem;}.card-content{color:var(--gray);margin-bottom:1.5rem;line-height:1.7;}.form-group{margin-bottom:1.5rem;}label{display:block;margin-bottom:0.5rem;font-weight:500;color:var(--dark);}textarea{width:100%;padding:0.75rem;border:1px solid #e2e8f0;border-radius:var(--border-radius);font-family:inherit;resize:vertical;min-height:150px;transition:all 0.3s ease;}textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 2px rgba(67,97,238,0.2);}.btn{display:inline-flex;align-items:center;gap:0.5rem;padding:0.625rem 1.25rem;border-radius:var(--border-radius);font-weight:500;cursor:pointer;transition:all 0.3s ease;border:none;}.btn-primary{background-color:var(--primary);color:white;}.btn-primary:hover{background-color:var(--primary-hover);transform:translateY(-1px);}.btn-link{color:var(--primary);text-decoration:none;}.btn-link:hover{text-decoration:underline;}.message{padding:0.75rem;border-radius:var(--border-radius);margin-bottom:1rem;}.message-success{background-color:#d1fae5;color:#065f46;}.message-error{background-color:#fee2e2;color:#b91c1c;}.action-buttons{display:flex;gap:0.75rem;margin-top:1.5rem;}@media(max-width:768px){body{padding:1rem;}.card{padding:1.5rem;}.action-buttons{flex-direction:column;}.btn{width:100%;justify-content:center;}}</style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1 class="card-title"><i class="fas fa-comment-dots"></i> Commenter la recommandation</h1>
        <h3 class="card-subtitle"><?= htmlspecialchars($reco['titre']); ?></h3>
        <p class="card-content"><?= nl2br(htmlspecialchars($reco['contenu'])); ?></p>

        <?php if (isset($success)): ?>
            <div class="message message-success"><i class="fas fa-check-circle"></i> <?= $success; ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="message message-error"><i class="fas fa-exclamation-circle"></i> <?= $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="commentaire">Votre commentaire</label>
                <textarea id="commentaire" name="commentaire" required></textarea>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                <a href="listes_recommendation.php" class="btn btn-link"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>