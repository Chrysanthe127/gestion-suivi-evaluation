<?php
session_start();
require_once '../includes/db.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header("Location: login.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom_commissariat = trim($_POST["nom_commissariat"]);
    $description = trim($_POST["description"]);
    $date_creation = $_POST["date_creation"];

    try {
        $insert = $conn->prepare("
            INSERT INTO commissariats (nom_commissariat, description, date_creation)
            VALUES (?, ?, ?)
        ");
        $insert->bind_param("sss", $nom_commissariat, $description, $date_creation);

        if ($insert->execute()) {
            // Redirection vers le dashboard avec message de succès
            header("Location: ../dashboards/dashboard_admin_generale.php?success=Commissariat+ajouté+avec+succès");
            exit();
        } else {
            $error = "❌ Erreur lors de l'ajout du commissariat.";
        }

        $insert->close();
    } catch (Exception $e) {
        $error = "❌ Exception : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un commissariat</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">

</head>
<body>
    <div class="container">
        <h2>🏢 Ajouter un commissariat</h2>

        <?php if (!empty($error)) echo "<div class='message error'>$error</div>"; ?>

        <form method="post" action="add_commissariat.php">
            <label for="nom_commissariat">Nom du commissariat :</label>
            <input type="text" id="nom_commissariat" name="nom_commissariat" required>

            <label for="description">Description :</label>
            <textarea id="description" name="description" rows="4"></textarea>

            <label for="date_creation">Date de création :</label>
            <input type="date" id="date_creation" name="date_creation" required>

            <button type="submit">➕ Ajouter</button>
        </form>
    </div>
</body>
</html>