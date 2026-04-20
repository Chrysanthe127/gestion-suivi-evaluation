<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Vérifier que l'utilisateur est commissaire
if ($_SESSION['role'] !== 'commissaire') {
    header("Location: ../login.php");
    exit();
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';

$commissaire_id = $_SESSION["user_id"];

// 🔎 Recommandations liées à ce commissaire
$recommandations = [];
$sql = "
SELECT r.id, r.titre
FROM recommandations r
JOIN recommandation_access ra ON r.id = ra.recommandation_id
WHERE ra.user_id = ? AND r.statut != 'archivee'
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $commissaire_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recommandations[] = $row;
}
$stmt->close();

// 🔄 Traitement de soumission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titre = trim($_POST["titre"]);
    $contenu = trim($_POST["contenu"]);
    $recommandation_id = isset($_POST['reponse_requise']) ? intval($_POST['reponse_requise']) : 0;

    if (!empty($titre) && !empty($contenu) && $recommandation_id > 0) {
        $stmt = $conn->prepare("INSERT INTO rapports (titre, contenu, commissaire_id, recommandation_id, date_creation) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssii", $titre, $contenu, $commissaire_id, $recommandation_id);
        if ($stmt->execute()) {
            $stmt->close();
            $delete_access = $conn->prepare("DELETE FROM recommandation_access WHERE recommandation_id = ? AND user_id = ?");
            $delete_access->bind_param("ii", $recommandation_id, $commissaire_id);
            $delete_access->execute();
            $delete_access->close();
            header("Location: submit_report.php?success=✅ Rapport soumis avec succès. La recommandation a été retirée.");
            exit();
        } else {
            header("Location: submit_report.php?error=❌ Erreur lors de la soumission.");
            exit();
        }
    } else {
        $error = "❗ Tous les champs sont obligatoires.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>📤 Soumettre un rapport</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/submitReport.css">
    <style>
        
    </style>
</head>
<body>

<div class="top-buttons">
    <a href="../dashboards/dashboard_commissaire.php"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<div class="form-box">
    <h2><i class="fas fa-paper-plane"></i> Soumettre un Rapport</h2>

    <?php if (!empty($error)) echo "<div class='message error'>$error</div>"; ?>
    <?php if (!empty($success)) echo "<div class='message success'>$success</div>"; ?>

    <form method="post" action="">
        <label for="titre">Titre du rapport :</label>
        <input type="text" id="titre" name="titre" required>

        <label for="contenu">Contenu :</label>
        <textarea id="contenu" name="contenu" rows="6" required></textarea>

        <label for="reponse_requise">Choisir la recommandation :</label>
        <select name="reponse_requise" id="reponse_requise" required>
            <option value="">-- Sélectionnez une recommandation --</option>
            <?php foreach ($recommandations as $rec): ?>
                <option value="<?= $rec['id'] ?>"><?= htmlspecialchars($rec['titre']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit"><i class="fas fa-paper-plane"></i> Soumettre</button>
    </form>
</div>

</body>
</html>
