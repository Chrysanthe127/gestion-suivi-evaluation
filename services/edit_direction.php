<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_login();

// Vérification de l'ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: list_directions.php?error=ID invalide");
    exit();
}

$direction_id = intval($_GET['id']);

// Récupération des données actuelles
$stmt = $conn->prepare("SELECT * FROM directions WHERE id = ?");
$stmt->bind_param("i", $direction_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: list_directions.php?error=Direction introuvable");
    exit();
}

$current_data = $result->fetch_assoc();
$stmt->close();

// Traitement du formulaire
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_direction'])) {
    $new_nom = trim($_POST['nom_direction']);
    $new_description = trim($_POST['description']);
    $new_date = $_POST['date_creation'] . ' 00:00:00'; // Format DATETIME

    // Validation
    if (empty($new_nom)) {
        $error = "Le nom de la direction est obligatoire";
    } else {
        try {
            // Vérifier si des changements existent
            $has_changes = ($new_nom != $current_data['nom_direction'] || 
                          $new_description != $current_data['description'] || 
                          $new_date != $current_data['date_creation']);

            if (!$has_changes) {
                $error = "Aucune modification détectée";
            } else {
                $stmt = $conn->prepare("UPDATE directions SET 
                                      nom_direction = ?, 
                                      description = ?, 
                                      date_creation = ?,
                                      date_modification = NOW() 
                                      WHERE id = ?");
                $stmt->bind_param("sssi", $new_nom, $new_description, $new_date, $direction_id);
                
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        header("Location: list_directions.php?success=Direction modifiée avec succès");
                        exit();
                    } else {
                        $error = "Aucune ligne affectée - vérifiez l'ID";
                    }
                } else {
                    $error = "Erreur SQL: " . $conn->error;
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Direction</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 20px;
        }
        .form-container {
            max-width: 600px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }
        input[type="text"],
        input[type="date"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 16px;
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
            border: none;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background-color: #0069d9;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            margin-left: 10px;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2><i class="fas fa-edit"></i> Modifier la direction</h2>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="nom_direction">Nom de la direction *</label>
                <input type="text" id="nom_direction" name="nom_direction" 
                    value="<?= htmlspecialchars($current_data['nom_direction']) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description"><?= htmlspecialchars($current_data['description']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="date_creation">Date de création *</label>
                <input type="date" id="date_creation" name="date_creation" 
                    value="<?= htmlspecialchars(substr($current_data['date_creation'], 0, 10)) ?>" required>
            </div>
            
            <div>
                <button type="submit" name="update_direction" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <a href="list_directions.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Annuler
                </a>
            </div>
        </form>
    </div>
</body>
</html>