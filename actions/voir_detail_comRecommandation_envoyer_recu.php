<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier le rôle (commissaire ou commissaire général)
if (!in_array($_SESSION['role'], ['commissaire', 'commissaire_generale'])) {
    header("Location: ../login.php");
    exit();
}

// Vérifier l'ID de la recommandation
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "ID de recommandation invalide";
    header("Location: view_recommendations.php");
    exit();
}

$recommandation_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Récupérer les détails de la recommandation
$stmt_recommandation = $conn->prepare("
    SELECT r.id, r.titre, r.contenu, r.date_creation, 
           u.nom AS auteur_nom, u.prenom AS auteur_prenom,
           r.statut, r.commentaire
    FROM recommandations r
    JOIN users u ON r.auteur_id = u.id
    WHERE r.id = ?
    AND (EXISTS (
        SELECT 1 FROM recommandation_access ra 
        WHERE ra.recommandation_id = r.id AND ra.user_id = ?
    ) OR EXISTS (
        SELECT 1 FROM rapports rep 
        WHERE rep.recommandation_id = r.id AND rep.commissaire_id = ?
    ))
");
$stmt_recommandation->bind_param("iii", $recommandation_id, $user_id, $user_id);
$stmt_recommandation->execute();
$result_recommandation = $stmt_recommandation->get_result();

if ($result_recommandation->num_rows === 0) {
    $_SESSION['error_message'] = "Recommandation non trouvée ou accès refusé";
    header("Location: view_recommendations.php");
    exit();
}

$recommandation = $result_recommandation->fetch_assoc();
$stmt_recommandation->close();

// Récupérer le commissariat de l'utilisateur
$stmt_commissariat = $conn->prepare("
    SELECT c.id, c.nom_commissariat 
    FROM commissariats c
    WHERE c.user_id = ?
");
$stmt_commissariat->bind_param("i", $user_id);
$stmt_commissariat->execute();
$result_commissariat = $stmt_commissariat->get_result();
$commissariat = $result_commissariat->fetch_assoc();
$stmt_commissariat->close();

$commissariat_id = $commissariat['id'] ?? null;

// Récupérer les directions liées à ce commissariat
$directions = [];
if ($commissariat_id) {
    $stmt_directions = $conn->prepare("
        SELECT d.id AS direction_id, d.nom_direction,
               u.nom AS nom_directeur, u.prenom AS prenom_directeur
        FROM commissariat_directeur cd
        JOIN directions d ON cd.directeur_id = d.responsable_id
        JOIN users u ON d.responsable_id = u.id
        WHERE cd.commissariat_id = ?
    ");
    $stmt_directions->bind_param("i", $commissariat_id);
    $stmt_directions->execute();
    $result_directions = $stmt_directions->get_result();
    while ($row = $result_directions->fetch_assoc()) {
        $directions[] = $row;
    }
    $stmt_directions->close();
}

// Traitement de l'envoi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier le token CSRF (à implémenter)
    
    $direction_id = (int)$_POST['direction_id'];
    
    // Vérifier que la direction appartient bien au commissariat
    $valid_direction = false;
    foreach ($directions as $dir) {
        if ($dir['direction_id'] == $direction_id) {
            $valid_direction = true;
            break;
        }
    }
    
    if (!$valid_direction) {
        $_SESSION['error_message'] = "Direction invalide";
        header("Location: voir_detail_comRecommandation_envoyer_recu.php?id=".$recommandation_id);
        exit();
    }
    
    // Enregistrer l'envoi dans la base de données
    $conn->begin_transaction();
    try {
        // Vérifier si la liaison existe déjà
        $stmt_check = $conn->prepare("
            SELECT 1 FROM recommandation_direction
            WHERE recommandation_id = ? AND direction_id = ?
        ");
        $stmt_check->bind_param("ii", $recommandation_id, $direction_id);
        $stmt_check->execute();
        
        if ($stmt_check->get_result()->num_rows === 0) {
            // Créer la liaison
            $stmt_insert = $conn->prepare("
                INSERT INTO recommandation_direction 
                (recommandation_id, direction_id, commissaire_id, date_envoi)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt_insert->bind_param("iii", $recommandation_id, $direction_id, $user_id);
            $stmt_insert->execute();
            $stmt_insert->close();
            
            $_SESSION['success_message'] = "Recommandation envoyée avec succès";
        } else {
            $_SESSION['error_message'] = "Cette recommandation a déjà été envoyée à cette direction";
        }
        
        $stmt_check->close();
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "Erreur lors de l'envoi: " . $e->getMessage();
    }
    
    header("Location: voir_detail_comRecommandation_envoyer_recu.php?id=".$recommandation_id);
    exit();
}

// Récupérer l'historique des envois
$stmt_historique = $conn->prepare("
    SELECT rd.date_envoi, d.nom_direction, 
           u.nom AS directeur_nom, u.prenom AS directeur_prenom
    FROM recommandation_direction rd
    JOIN directions d ON rd.direction_id = d.id
    JOIN users u ON d.responsable_id = u.id
    WHERE rd.recommandation_id = ?
    ORDER BY rd.date_envoi DESC
");
$stmt_historique->bind_param("i", $recommandation_id);
$stmt_historique->execute();
$historique = $stmt_historique->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_historique->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails recommandation - <?php echo htmlspecialchars($recommandation['titre']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bleu-obr: #002147;
            --rougefonce-obr: #b22222;
            --jaune-obr: #f0ad00;
            --gris-fond: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 30px;
            background-color: var(--gris-fond);
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            color: var(--rougefonce-obr);
            margin-top: 0;
        }

        .btn-retour {
            display: inline-block;
            margin-bottom: 20px;
            background-color: var(--rougefonce-obr);
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .btn-retour:hover {
            background-color: #8b0000;
        }

        .recommandation-meta {
            color: #666;
            margin-bottom: 20px;
            font-size: 0.9em;
        }

        .recommandation-contenu {
            margin: 30px 0;
            line-height: 1.6;
        }

        .section-title {
            color: var(--rougefonce-obr);
            border-bottom: 2px solid var(--jaune-obr);
            padding-bottom: 5px;
            margin: 30px 0 15px;
        }

        .form-envoi {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: var(--rougefonce-obr);
        }

        select, button {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            width: 100%;
            max-width: 400px;
        }

        button {
            background-color: var(--rougefonce-obr);
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #8b0000;
        }

        .historique-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .historique-item:last-child {
            border-bottom: none;
        }

        .historique-date {
            font-weight: bold;
            color: var(--bleu-obr);
        }

        .historique-direction {
            margin-top: 5px;
        }

        .success, .error {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .no-directions {
            color: var(--rougefonce-obr);
            font-weight: bold;
            padding: 15px;
            background: #fff8e1;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="view_recommendations.php" class="btn-retour">⬅ Retour aux recommandations</a>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
        <?php endif; ?>

        <h1><?php echo htmlspecialchars($recommandation['titre']); ?></h1>

        <div class="recommandation-meta">
            <p><strong>Auteur :</strong> <?php echo htmlspecialchars($recommandation['auteur_nom'] . ' ' . $recommandation['auteur_prenom']); ?></p>
            <p><strong>Date de création :</strong> <?php echo date('d/m/Y H:i', strtotime($recommandation['date_creation'])); ?></p>
            <p><strong>Statut :</strong> <?php echo htmlspecialchars($recommandation['statut'] ?? 'Non spécifié'); ?></p>
        </div>

        <div class="recommandation-contenu">
            <?php echo nl2br(htmlspecialchars($recommandation['contenu'])); ?>
        </div>

        <?php if (!empty($recommandation['commentaire'])): ?>
            <div class="recommandation-commentaire">
                <h3 class="section-title">Commentaire</h3>
                <p><?php echo nl2br(htmlspecialchars($recommandation['commentaire'])); ?></p>
            </div>
        <?php endif; ?>

        <h3 class="section-title">Envoyer à une direction</h3>

        <?php if (!empty($directions)): ?>
            <form method="POST" class="form-envoi">
                <div class="form-group">
                    <label for="direction_id">Direction destinataire :</label>
                    <select name="direction_id" id="direction_id" required>
                        <option value="">-- Sélectionner une direction --</option>
                        <?php foreach ($directions as $direction): ?>
                            <option value="<?php echo $direction['direction_id']; ?>">
                                <?php echo htmlspecialchars($direction['nom_direction'] . ' - ' . $direction['nom_directeur'] . ' ' . $direction['prenom_directeur']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Envoyer la recommandation</button>
            </form>
        <?php else: ?>
            <div class="no-directions">
                ⚠️ Aucune direction disponible pour l'envoi. Votre commissariat n'a pas de directions associées.
            </div>
        <?php endif; ?>

        <?php if (!empty($historique)): ?>
            <h3 class="section-title">Historique des envois</h3>
            <div class="historique-list">
                <?php foreach ($historique as $envoi): ?>
                    <div class="historique-item">
                        <div class="historique-date">
                            <?php echo date('d/m/Y H:i', strtotime($envoi['date_envoi'])); ?>
                        </div>
                        <div class="historique-direction">
                            <strong>Direction :</strong> <?php echo htmlspecialchars($envoi['nom_direction']); ?><br>
                            <strong>Directeur :</strong> <?php echo htmlspecialchars($envoi['directeur_nom'] . ' ' . $envoi['directeur_prenom']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>