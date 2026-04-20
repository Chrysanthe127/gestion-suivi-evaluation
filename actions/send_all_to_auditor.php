<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Rôles autorisés à envoyer au service d’audit
$allowed_roles = ['commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["rapport_id"])) {
    $rapport_id = intval($_POST["rapport_id"]);
    $stmt = $conn->prepare("UPDATE rapports SET statut = 'envoye_audit' WHERE id = ?");
    $stmt->bind_param("i", $rapport_id);

    if ($stmt->execute()) {
        $success = "Le rapport a été envoyé au service d’audit.";
    } else {
        $error = "Erreur lors de l’envoi.";
    }

    $stmt->close();
}

// Récupération des rapports de ce commissaire
$commissaire_id = $_SESSION['user_id'];
$rapports = $conn->prepare("SELECT id, titre, date_creation, statut FROM rapports WHERE commissaire_id = ? AND (statut IS NULL OR statut != 'envoye_audit')");
$rapports->bind_param("i", $commissaire_id);
$rapports->execute();
$result = $rapports->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Envoyer un rapport à l’auditeur</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f7fcff; padding: 20px; }
        .rapport {
            background-color: #fff;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 10px;
            box-shadow: 0 0 8px rgba(0,0,0,0.05);
        }
        form button {
            background-color: #007acc;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
        }
        form button:hover {
            background-color: #005c99;
        }
    </style>
</head>
<body>
    <h2>Rapports à transmettre à l’auditeur</h2>

    <?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>
    <?php if ($success) echo "<p style='color:green;'>$success</p>"; ?>

    <?php while ($rapport = $result->fetch_assoc()): ?>
        <div class="rapport">
            <h3><?php echo htmlspecialchars($rapport['titre']); ?></h3>
            <p><strong>Date :</strong> <?php echo date("d/m/Y", strtotime($rapport['date_creation'])); ?></p>
            <form method="post">
                <input type="hidden" name="rapport_id" value="<?php echo $rapport['id']; ?>">
                <button type="submit">📤 Envoyer à l’audit</button>
            </form>
        </div>
    <?php endwhile; ?>

    <?php
    $rapports->close();
    ?>
</body>
</html>
