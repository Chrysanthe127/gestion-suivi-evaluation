<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$eval_id = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : null;

if (!$eval_id) {
    die("❌ Commentaire introuvable.");
}

$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];
$is_commissaire_generale = false;

// ✅ Fonction utilitaire pour vérifier commissaire générale
function check_commissaire_generale($conn, $user_id, $role) {
    if ($role === 'commissaire') {
        return true;
    } elseif ($role === 'commissaire') {
        $stmt = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($result && strpos(strtolower($result['nom_commissariat']), 'generale') !== false) {
            return true;
        }
    }
    return false;
}

$is_commissaire_generale = check_commissaire_generale($conn, $current_user_id, $current_role);

if (!$is_commissaire_generale) {
    die("❌ Accès refusé.");
}

// 🔎 Récupérer commentaire actuel
$stmt = $conn->prepare("SELECT cg_commentaire FROM evaluations WHERE id = ?");
$stmt->bind_param("i", $eval_id);
$stmt->execute();
$eval = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$eval) {
    die("❌ Commentaire introuvable.");
}

$old_commentaire = $eval['cg_commentaire'];
$error = '';

// ✅ Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_commentaire = trim($_POST['cg_commentaire'] ?? '');

    if ($new_commentaire === '') {
        $error = "❌ Le commentaire ne peut pas être vide.";
    } else {
        $stmt = $conn->prepare("UPDATE evaluations SET cg_commentaire = ? WHERE id = ?");
        $stmt->bind_param("si", $new_commentaire, $eval_id);
        if ($stmt->execute()) {
            header("Location: ../rapports/view_rapport_detail_evaluation.php?id=$eval_id&success=comment_updated");
            exit();
        } else {
            $error = "❌ Erreur lors de la mise à jour.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>✏️ Modifier commentaire Commissaire Générale</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7fb; padding: 30px; }
        .box { max-width: 600px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #2c3e50; }
        textarea { width: 100%; height: 150px; padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
        button { background: #28a745; color: white; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer; }
        button:hover { background: #218838; }
        .error { color: red; margin-bottom: 10px; }
        a { text-decoration: none; color: #007bff; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="box">
    <h2>✏️ Modifier le commentaire</h2>

    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
        <label for="cg_commentaire">Commentaire :</label><br>
        <textarea name="cg_commentaire" id="cg_commentaire" required><?= htmlspecialchars($old_commentaire); ?></textarea><br><br>
        <button type="submit">✅ Enregistrer</button>
        <a href="javascript:history.back()">🔙 Annuler</a>
    </form>
</div>

</body>
</html>
