<?php
require_once '../includes/db.php';

// Données du compte administrateur général à créer
$username = 'admin';
$password_plain = 'admin123';
$role = 'admin_generale';

// Vérifie si le compte existe déjà
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo "⚠️ Le compte administrateur existe déjà.";
} else {
    // Hasher le mot de passe
    $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

    // Créer le compte
    $insert = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $insert->bind_param("sss", $username, $password_hash, $role);

    if ($insert->execute()) {
        echo "✅ Compte administrateur créé avec succès !<br>";
        echo "🔐 Identifiants :<br>";
        echo "Username : <strong>$username</strong><br>";
        echo "Mot de passe : <strong>$password_plain</strong>";
    } else {
        echo "❌ Erreur lors de la création du compte.";
    }

    $insert->close();
}
$stmt->close();
?>
