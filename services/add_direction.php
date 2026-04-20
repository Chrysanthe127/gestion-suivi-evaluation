<?php
session_start();
require_once '../includes/db.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';



if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom_direction = trim($_POST["nom_direction"]);
    $description = trim($_POST["description"]);
    
    $date_creation = $_POST["date_creation"];

    try {
        $insert = $conn->prepare("
            INSERT INTO directions (nom_direction, description, date_creation)
            VALUES (?, ?, ?)
        ");
        $insert->bind_param("sss", $nom_direction, $description,  $date_creation);

        if ($insert->execute()) {
            $success = "✅ Direction ajoutée avec succès.";
        } else {
            $error = "❌ Erreur lors de l'ajout de la direction.";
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
    <title>Ajouter une direction</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
    <style>
    body { font-family: 'Roboto', sans-serif; background-color: #f2f7fa; margin: 0; padding: 40px 20px; }
    .container { max-width: 700px; background-color: #fff; padding: 30px; margin: auto; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    h2 { text-align: center; color: #002147; margin-bottom: 30px; }
    label { display: block; margin: 15px 0 5px; font-weight: 600; color: #333; }
    input[type="text"], input[type="date"], textarea, select {
        width: 100%; padding: 10px; font-size: 16px; border: 1px solid #ccc; border-radius: 6px; transition: border-color 0.3s ease;
    }
    input:focus, textarea:focus, select:focus {
        border-color: #002147; outline: none;
    }
    button {
        background-color: #002147; color: white; border: none; padding: 12px 20px; font-size: 16px;
        border-radius: 6px; cursor: pointer; margin-top: 20px; width: 100%; transition: background-color 0.3s ease;
    }
    button:hover { background-color: #001730; }
    .message { padding: 12px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; }
    .success { background-color: #d4edda; color: #155724; }
    .error { background-color: #f8d7da; color: #721c24; }
    @media (max-width: 600px) {
        .container { padding: 20px; }
        button { font-size: 14px; padding: 10px; }
    }
</style>

</head>
<body>

<div class="container">
   <!-- <h2>🏢 Ajouter une direction</h2> -->

    <?php if (!empty($error)) echo "<div class='message error'>$error</div>"; ?>
    <?php if (!empty($success)) echo "<div class='message success'>$success</div>"; ?>

    <form method="post" action="add_direction.php">

        <label for="nom_direction">Nom de la direction :</label>
        <input type="text" id="nom_direction" name="nom_direction" required>

        <label for="description">Description :</label>
        <textarea id="description" name="description" rows="4"></textarea>



        <label for="date_creation">Date de création :</label>
        <input type="date" id="date_creation" name="date_creation" required>

        <button type="submit">➕ Ajouter</button>
    </form>
</div>

</body>
</html>
