<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
require_login();

// ✅ Vérifier rôle directeur
if ($_SESSION['role'] !== 'directeur') {
    header("Location: ../../login.php");
    exit();
}

$directeur_id = $_SESSION['user_id'];
$success = '';
$error = '';

// 🔎 Récupérer commissariat lié à ce directeur
$stmt_comm = $conn->prepare("
    SELECT c.id, c.nom_commissariat
    FROM commissariat_directeur cd
    JOIN commissariats c ON cd.commissariat_id = c.id
    WHERE cd.directeur_id = ?
");
$stmt_comm->bind_param("i", $directeur_id);
$stmt_comm->execute();
$result_comm = $stmt_comm->get_result();
$commissariat = $result_comm->fetch_assoc();
$stmt_comm->close();

if (!$commissariat) {
    die("⚠️ Vous n'êtes associé à aucun commissariat.");
}

$commissariat_id = $commissariat['id'];

// 🔎 Récupérer recommandations disponibles (non utilisées dans un rapport envoyé)
$stmt_rec = $conn->prepare("
    SELECT r.id, r.titre
    FROM recommandations r
    JOIN recommandation_direction rd ON r.id = rd.recommandation_id
    JOIN directions d ON rd.direction_id = d.id
    JOIN commissariat_directeur cd ON cd.directeur_id = d.responsable_id
    WHERE d.responsable_id = ?
      AND cd.commissariat_id = ?
      AND r.id NOT IN (
          SELECT recommandation_id
          FROM rapports
          WHERE directeur_id = ?
            AND statut = 'envoye_commissaire'
      )
");
$stmt_rec->bind_param("iii", $directeur_id, $commissariat_id, $directeur_id);
$stmt_rec->execute();
$result_recommandations = $stmt_rec->get_result();
$stmt_rec->close();

// 🔁 Traitement soumission rapport
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titre = trim($_POST["titre"]);
    $contenu = trim($_POST["contenu"]);
    $recommandation_id = intval($_POST["recommandation_id"]);

    if (!empty($titre) && !empty($contenu) && $recommandation_id > 0) {
        // ✅ Insérer le rapport avec statut 'soumis_directeur'
        $stmt_insert = $conn->prepare("
            INSERT INTO rapports (recommandation_id, titre, contenu, directeur_id, statut)
            VALUES (?, ?, ?, ?, 'soumis_directeur')
        ");
        $stmt_insert->bind_param("issi", $recommandation_id, $titre, $contenu, $directeur_id);

        if ($stmt_insert->execute()) {
            // ✅ Rediriger vers la liste des rapports du directeur
            header("Location: soumettre_rapport_dir.php?success=1");
            exit();
        } else {
            $error = "❌ Erreur lors de la soumission : " . $conn->error;
        }
        $stmt_insert->close();
    } else {
        $error = "❌ Tous les champs sont requis.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Soumettre un rapport</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 30px; }
        .container { max-width: 700px; background: white; padding: 30px; margin: auto; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #003366; }
        .form-group { margin-bottom: 15px; }
        label { font-weight: bold; }
        input[type="text"], textarea, select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
        textarea { resize: vertical; min-height: 150px; }
        button {
            background: #007bff; color: white; border: none;
            padding: 10px 20px; border-radius: 5px; cursor: pointer;
            font-size: 1em;
        }
        button:hover { background: #0056b3; }
        .message { margin-bottom: 20px; padding: 10px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .back-btn {
            display: inline-block; margin-bottom: 20px;
            background-color: #FF0000; color: white;
            padding: 10px 18px; border-radius: 4px;
            text-decoration: none; font-weight: bold;
        }
        .back-btn:hover { background-color: #CC0000; }
    </style>
</head>
<body>

<div class="container">

    <a href="../../dashboards/dashboard_directeur.php" class="back-btn">🔙 Retour à l'accueil</a>

    <h2>📝 Soumettre un rapport</h2>

    <?php if (!empty($success)): ?>
        <div class="message success"><?= $success; ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="message error"><?= $error; ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <div class="form-group">
            <label>Titre du rapport :</label>
            <input type="text" name="titre" required>
        </div>

        <div class="form-group">
            <label>Contenu :</label>
            <textarea name="contenu" required></textarea>
        </div>

        <div class="form-group">
            <label>Recommandation associée :</label>
            <select name="recommandation_id" required>
                <option value="">-- Sélectionner une recommandation --</option>
                <?php while ($row = $result_recommandations->fetch_assoc()): ?>
                    <option value="<?= $row['id']; ?>">
                        <?= htmlspecialchars($row['titre']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit">Soumettre</button>
    </form>

</div>

</body>
</html>
