<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Définir les rôles autorisés
$allowed_roles = ['commissaire', 'commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

// ✅ Vérifier que l'ID du rapport est présent
if (!isset($_GET['id'])) {
    die("Aucun ID de rapport fourni.");
}

$rapport_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];
$error = '';

// ✅ Vérifier que le rapport appartient à l'utilisateur et qu'il n'est pas évalué ou déjà envoyé à l'audit
$stmt = $conn->prepare("
    SELECT r.titre, r.contenu, r.statut, e.id AS est_evalue
    FROM rapports r
    LEFT JOIN evaluations e ON r.id = e.rapport_id
    WHERE r.id = ? AND r.commissaire_id = ?
");
$stmt->bind_param("ii", $rapport_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Rapport introuvable ou accès refusé.");
}

$data = $result->fetch_assoc();
$stmt->close();

// ✅ Vérifier si le rapport est évalué
if ($data['est_evalue']) {
    die("❌ Ce rapport a déjà été évalué. Vous ne pouvez plus le modifier.");
}

// ✅ Vérifier si le rapport a déjà été envoyé à l'audit
if ($data['statut'] === 'envoye_audit') {
    die("❌ Ce rapport a déjà été envoyé à l'audit. Vous ne pouvez plus le modifier.");
}

// ✅ Traitement de la mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);

    if (empty($titre) || empty($contenu)) {
        $error = "Tous les champs sont obligatoires.";
    } else {
        $update = $conn->prepare("UPDATE rapports SET titre = ?, contenu = ? WHERE id = ?");
        $update->bind_param("ssi", $titre, $contenu, $rapport_id);
        if ($update->execute()) {
            $update->close();
            header("Location: view_my_reports.php?modifie=1");
            exit();
        } else {
            $error = "Erreur lors de la mise à jour.";
            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un rapport</title>
    <style>
        :root {
            --rougefonce-obr: #b22222;
            --whitebleu: #eef2f5ff;
            --bleu-obr: #002147;
            --jaune-obr: #f0ad00;
            --gris-fond: #f7fafd;
            --gris-bordure: #ddd;
            --ombre-douce: rgba(0, 0, 0, 0.05);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--gris-fond);
            padding: 30px;
        }

        .form-box {
            max-width: 700px;
            margin: auto;
            background: var(--rougefonce-obr);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 10px var(--ombre-douce);
            border: 1px solid var(--gris-bordure);
        }

        h2 {
            color: white;
            margin-bottom: 20px;
        }

        label {
            font-weight: 600;
            display: block;
            margin-top: 15px;
        }

        textarea,
        input[type="text"] {
            width: 100%;
            padding: 12px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1em;
        }

        .btn {
            background-color:white;
            color: var(--rougefonce-obr);
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            margin-top: 20px;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: var(--rougefonce-obr);
            color: var(--whitebleu-obr);
        }

        .btn-secondary {
            background-color: var(--jaune-obr);
            color: black;
            margin-left: 10px;
        }

        .btn-secondary:hover {
            background-color: #d99900;
        }

        .error {
            color: red;
            margin: 10px 0;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>✏️ Modifier un rapport</h2>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST">
            <label for="titre">Titre du rapport :</label>
            <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($data['titre']); ?>" required>

            <label for="contenu">Contenu :</label>
            <textarea id="contenu" name="contenu" rows="10" required><?php echo htmlspecialchars($data['contenu']); ?></textarea>

            <button type="submit" class="btn">💾 Enregistrer</button>
            <a href="view_my_reports.php" class="btn btn-secondary">↩️ Retour</a>
        </form>
    </div>
</body>
</html>
