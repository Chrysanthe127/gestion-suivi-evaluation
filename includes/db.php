<?php
$host = "localhost";
$user = "root";           // à adapter selon ton environnement
$password = "";           // mot de passe MySQL
$database = "obr_suivi";  // nom de ta base de données

$conn = new mysqli($host, $user, $password, $database);

// Vérifie la connexion
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}
?>
