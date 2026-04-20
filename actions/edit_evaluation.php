<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérification du rôle
$allowed_roles = ['auditeur', 'dg', 'admin_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$evalueur_id = $_SESSION['user_id'];
$evaluation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$success = '';
$error = '';

// Récupérer les informations de l’évaluation
$stmt = $conn->prepare("
    SELECT e.commentaire, e.note, r.titre AS rapport_titre
    FROM evaluations e
    JOIN rapports r ON e.rapport_id = r.id
    WHERE e.id = ? AND e.evalueur_id = ?
");
$stmt->bind_param("ii", $evaluation_id, $evalueur_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("⚠️ Évaluation introuvable ou accès refusé.");
}

$data = $result->fetch_assoc();

// Si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau_commentaire = trim($_POST['commentaire']);
    $nouvelle_note = intval($_POST['note']);

    if (!empty($nouveau_commentaire) && $nouvelle_note >= 1 && $nouvelle_note <= 10) {
        $update = $conn->prepare("UPDATE evaluations SET commentaire = ?, note = ?, date_evaluation = NOW() WHERE id = ? AND evalueur_id = ?");
        $update->bind_param("siii", $nouveau_commentaire, $nouvelle_note, $evaluation_id, $evalueur_id);

        if ($update->execute()) {
            $success = "✅ Évaluation mise à jour avec succès.";
            // Redirection possible :
            header("Location: see_evaluations.php?modifie=1");
            exit();
        } else {
            $error = "❌ Erreur lors de la mise à jour.";
        }
    } else {
        $error = "⚠️ Veuillez remplir tous les champs correctement.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier une évaluation</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background-color: #f9f9f9; }
        .form-container {
            background: white;
            max-width: 600px;
            margin: auto;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.07);
        }
        h2 { color: #2c3e50; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        textarea, input[type="number"] {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #2980b9;
            color: white;
            border: none;
            border-radius: 5px;
        }
        button:hover {
            background-color: #21618c;
        }
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<div class="form-container">
    <h2>✏️ Modifier l’évaluation du rapport :<br><em><?php echo htmlspecialchars($data['rapport_titre']); ?></em></h2>

    <?php if (!empty($error)) echo "<div class='message error'>$error</div>"; ?>
    <?php if (!empty($success)) echo "<div class='message success'>$success</div>"; ?>

    <form method="post">
        <label for="commentaire">Commentaire :</label>
        <textarea name="commentaire" id="commentaire" rows="5" required><?php echo htmlspecialchars($data['commentaire']); ?></textarea>

        <label for="note">Note (1 à 10) :</label>
        <input type="number" name="note" id="note" min="1" max="10" value="<?php echo intval($data['note']); ?>" required>

        <button type="submit">💾 Enregistrer les modifications</button>
    </form>
</div>

</body>
</html>
