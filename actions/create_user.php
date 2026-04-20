<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();
require_role('admin_generale');

$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $role = $_POST["role"];

    if (!empty($username) && !empty($password) && !empty($role)) {
        // Vérifie si l'utilisateur existe déjà
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Ce nom d'utilisateur est déjà utilisé.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $insert->bind_param("sss", $username, $hashed_password, $role);

            if ($insert->execute()) {
                $success = "Utilisateur créé avec succès.";
            } else {
                $error = "Erreur lors de la création du compte.";
            }

            $insert->close();
        }

        $stmt->close();
    } else {
        $error = "Tous les champs sont obligatoires.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer un utilisateur</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #fefefe; }
        .form-box {
            background-color: white;
            max-width: 500px;
            margin: auto;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 8px rgba(0,0,0,0.05);
        }
        input, select {
            width: 100%;
            padding: 8px;
            margin: 10px 0;
        }
        button {
            background-color: #006699;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
        }
        button:hover {
            background-color: #004466;
        }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>Créer un nouvel utilisateur</h2>

        <?php if ($success) echo "<p style='color:green;'>$success</p>"; ?>
        <?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>

        <form method="post">
            <label>Nom d'utilisateur :</label>
            <input type="text" name="username" required>

            <label>Mot de passe :</label>
            <input type="password" name="password" required>

            <label>Rôle :</label>
            <select name="role" required>
                <option value="commissaire_generale">Commissaire Générale</option>
                <option value="commissaire_adj">Commissaire Général Adjoint</option>
                <option value="enquete">Commissaire Enquêtes/Renseignements</option>
                <option value="taxes">Commissaire Taxes Internes</option>
                <option value="douanes">Commissaire Douanes</option>
                <option value="services">Commissaire Services Généraux</option>
                <option value="auditeur">Auditeur</option>
                <option value="dg">Directeur Général</option>
            </select>

            <button type="submit">➕ Créer le compte</button>
        </form>
    </div>
</body>
</html>
