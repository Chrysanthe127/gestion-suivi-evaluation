<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID invalide.");
}
$id = intval($_GET['id']);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);

    if (!empty($titre) && !empty($contenu)) {
        $stmt = $conn->prepare("UPDATE recommandations SET titre = ?, contenu = ? WHERE id = ?");
        $stmt->bind_param("ssi", $titre, $contenu, $id);
        if ($stmt->execute()) {
            header("Location: listes_recommendation.php?modifie=1");
            exit();
        } else {
            $message = "❌ Erreur lors de la mise à jour.";
        }
    } else {
        $message = "Veuillez remplir tous les champs.";
    }
}

// Charger les données existantes
$stmt = $conn->prepare("SELECT titre, contenu FROM recommandations WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Recommandation non trouvée.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier une recommandation</title>
    <style>
        body { font-family: Arial; background: #f4f7f9; padding: 30px; }
        .form { max-width: 600px; margin: auto; background: white; padding: 20px; border-radius: 10px; }
        label { font-weight: bold; }
        input[type=text], textarea {
            width: 100%; padding: 10px; margin-top: 8px; margin-bottom: 15px;
            border: 1px solid #ccc; border-radius: 5px;
        }
        button {
            background: #28a745; color: white; padding: 10px 20px; border: none;
            border-radius: 5px; cursor: pointer;
        }
        button:hover { background: #218838; }
    </style>
</head>
<body>

<div class="form">
    <h2>✏️ Modifier la recommandation</h2>

    <?php if ($message): ?>
        <p style="color: red;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="post">
        <label for="titre">Titre :</label>
        <input type="text" name="titre" id="titre" value="<?php echo htmlspecialchars($data['titre']); ?>" required>

        <label for="contenu">Contenu :</label>
        <textarea name="contenu" id="contenu" rows="6" required><?php echo htmlspecialchars($data['contenu']); ?></textarea>

        <button type="submit">💾 Enregistrer</button>
    </form>

    <a href="javascript:history.back()">🔙 Annuler</a>
</div>
</body>
</html>
