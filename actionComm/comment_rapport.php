<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { die("❌ Rapport introuvable."); }

$rapport_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];
$is_commissaire_generale = false;

if ($current_role === 'commissaire') {
    $stmt_comm = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
    $stmt_comm->bind_param("i", $current_user_id);
    $stmt_comm->execute();
    $result_comm = $stmt_comm->get_result()->fetch_assoc();
    $stmt_comm->close();

    if ($result_comm) {
        $nom_commissariat = strtolower(str_replace(['é','è','ê','ë'],'e', $result_comm['nom_commissariat']));
        $is_commissaire_generale = (strpos($nom_commissariat, 'generale') !== false);
    }
}

if (!$is_commissaire_generale) { die("❌ Vous n'êtes pas autorisé à commenter ce rapport."); }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $commentaire = trim($_POST['commentaire']);
    
    if (!empty($commentaire)) {
        // Insérer uniquement le commentaire du commissaire générale dans cg_commentaire
        // Note mise à 1 pour respecter la contrainte CHECK (note entre 1 et 10)
        $stmt = $conn->prepare("INSERT INTO evaluations (rapport_id, evalueur_id, commentaire, cg_commentaire, note, date_evaluation) VALUES (?, ?, '', ?, 1, NOW())");
        $stmt->bind_param("iis", $rapport_id, $current_user_id, $commentaire);
        
        if ($stmt->execute()) {
            header("Location: ../actions/all_evaluated_reports.php?success=comment_added");
            exit();
        } else {
            $error = "❌ Erreur lors de l'enregistrement du commentaire : " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "❌ Le commentaire ne peut pas être vide.";
    }
}

$stmt_rapport = $conn->prepare("SELECT titre FROM rapports WHERE id = ?");
$stmt_rapport->bind_param("i", $rapport_id);
$stmt_rapport->execute();
$result_rapport = $stmt_rapport->get_result()->fetch_assoc();
$stmt_rapport->close();

if (!$result_rapport) { die("❌ Rapport introuvable."); }
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commenter le rapport</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>:root{--primary:#4361ee;--primary-hover:#3a56d4;--success:#4cc9f0;--danger:#f72585;--light:#f8f9fa;--dark:#212529;--gray:#6c757d;--border-radius:8px;--shadow:0 4px 6px rgba(0,0,0,0.05),0 1px 3px rgba(0,0,0,0.1);}*{margin:0;padding:0;box-sizing:border-box;}body{font-family:'Inter',sans-serif;background-color:#f5f7fb;color:var(--dark);line-height:1.6;padding:2rem;}.container{max-width:600px;margin:0 auto;}.card{background:white;padding:2rem;border-radius:var(--border-radius);box-shadow:var(--shadow);}.card-title{font-size:1.5rem;font-weight:600;margin-bottom:1.5rem;display:flex;align-items:center;gap:0.5rem;}.form-group{margin-bottom:1.5rem;}label{display:block;margin-bottom:0.5rem;font-weight:500;color:var(--dark);}textarea{width:100%;padding:0.75rem;border:1px solid #e2e8f0;border-radius:var(--border-radius);font-family:inherit;resize:vertical;min-height:150px;transition:all 0.3s ease;}textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 2px rgba(67,97,238,0.2);}.btn{display:inline-flex;align-items:center;gap:0.5rem;padding:0.625rem 1.25rem;border-radius:var(--border-radius);font-weight:500;cursor:pointer;transition:all 0.3s ease;border:none;}.btn-primary{background-color:var(--primary);color:white;}.btn-primary:hover{background-color:var(--primary-hover);transform:translateY(-1px);}.btn-danger{background-color:var(--danger);color:white;}.btn-danger:hover{background-color:#e5177d;transform:translateY(-1px);}.action-buttons{display:flex;gap:0.75rem;margin-top:1.5rem;}.error{color:#e63946;margin-bottom:1rem;padding:0.75rem;background-color:#ffeaed;border-radius:var(--border-radius);}@media(max-width:768px){body{padding:1rem;}.card{padding:1.5rem;}.action-buttons{flex-direction:column;}.btn{width:100%;justify-content:center;}}</style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1 class="card-title"><i class="fas fa-comment-dots"></i> Commenter le rapport : <?= htmlspecialchars($result_rapport['titre']); ?></h1>

        <?php if (!empty($error)) echo "<div class='error'><i class='fas fa-exclamation-circle'></i> $error</div>"; ?>

        <form method="POST">
            <div class="form-group">
                <label for="commentaire">Votre commentaire</label>
                <textarea id="commentaire" name="commentaire" required></textarea>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Enregistrer</button>
                <a href="../actions/all_evaluated_reports.php?id=<?= $rapport_id; ?>" class="btn btn-danger"><i class="fas fa-times"></i> Annuler</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>