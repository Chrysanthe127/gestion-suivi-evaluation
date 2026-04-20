<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_login();

// Vérifier si l'ID est présent
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de commissariat invalide");
}

$commissariat_id = intval($_GET['id']);

// Récupérer les informations du commissariat
$commissariat = null;
$stmt = $conn->prepare("SELECT * FROM commissariats WHERE id = ?");
$stmt->bind_param("i", $commissariat_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Commissariat non trouvé");
}

$commissariat = $result->fetch_assoc();
$stmt->close();

// Traitement du formulaire
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_commissariat'])) {
    $nom = sanitize($_POST['nom_commissariat']);
    $description = sanitize($_POST['description']);
    $date_creation = sanitize($_POST['date_creation']);

    // Validation des données
    if (empty($nom)) {
        $error = "Le nom du commissariat est obligatoire";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE commissariats SET nom_commissariat = ?, description = ?, date_creation = ? WHERE id = ?");
            $stmt->bind_param("sssi", $nom, $description, $date_creation, $commissariat_id);
            
            if ($stmt->execute()) {
                $success = "Commissariat mis à jour avec succès";
            } else {
                $error = "Erreur lors de la mise à jour du commissariat";
            }
            
            $stmt->close();
        } catch (Exception $e) {
            $error = "Erreur de base de données: " . $e->getMessage();
        }
    }
}
?>

<div class="form-container">
    <?php if (!empty($error)): ?>
        <div class="message error"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="message success"><?= $success ?></div>
    <?php endif; ?>

    <form method="post" action="edit_commissariat.php?id=<?= $commissariat_id ?>">
        <label for="nom_commissariat">Nom du commissariat :</label>
        <input type="text" id="nom_commissariat" name="nom_commissariat" 
            value="<?= htmlspecialchars($commissariat['nom_commissariat']) ?>" required>

        <label for="description">Description :</label>
        <textarea id="description" name="description" rows="4"><?= htmlspecialchars($commissariat['description']) ?></textarea>

        <label for="date_creation">Date de création :</label>
        <input type="date" id="date_creation" name="date_creation" 
            value="<?= htmlspecialchars($commissariat['date_creation']) ?>" required>

        <button type="submit" name="update_commissariat">
            <i class="fas fa-save"></i> Enregistrer les modifications
        </button>
    </form>
</div>