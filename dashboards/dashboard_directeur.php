<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Vérifier que l'utilisateur est connecté et est directeur
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "directeur") {
    header("Location: ../login.php");
    exit();
}

$directeur_id = $_SESSION["user_id"];
$nom_direction = $_SESSION["direction"] ?? 'Direction inconnue';

// 🔁 Traitement soumission rapport (intégré directement)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['soumettre_rapport'])) {
    $titre = trim($_POST["titre"]);
    $contenu = trim($_POST["contenu"]);
    $recommandation_id = isset($_POST["recommandation_id"]) ? intval($_POST["recommandation_id"]) : 0;

    // Validation des données
    if (empty($titre) || empty($contenu) || $recommandation_id <= 0) {
        $message_erreur = "Tous les champs sont obligatoires";
        $has_error = true;
    } else {
        try {
            // ✅ Insérer le rapport avec statut 'soumis_directeur'
            $stmt = $conn->prepare("
                INSERT INTO rapports (recommandation_id, titre, contenu, directeur_id, statut)
                VALUES (?, ?, ?, ?, 'soumis_directeur')
            ");
            $stmt->bind_param("issi", $recommandation_id, $titre, $contenu, $directeur_id);

            if ($stmt->execute()) {
                $message_succes = "Rapport soumis avec succès";
                $has_success = true;
                
                // Rafraîchir la page pour mettre à jour les statistiques
                header("Location: dashboard_directeur.php?success=1&message=Rapport+soumis+avec+succès");
                exit();
            } else {
                $message_erreur = "Erreur lors de la soumission du rapport";
                $has_error = true;
            }
            $stmt->close();
        } catch (Exception $e) {
            $message_erreur = "Erreur système: " . $e->getMessage();
            $has_error = true;
        }
    }
}

// Récupérer nom et prénom du directeur connecté
$stmt_user = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt_user->bind_param("i", $directeur_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
$stmt_user->close();

// Récupérer le nombre de nouvelles recommandations non traitées
$stmt_new_recs = $conn->prepare("
    SELECT COUNT(rd.id) AS count
    FROM recommandation_direction rd
    JOIN directions d ON rd.direction_id = d.id
    WHERE d.responsable_id = ?
    AND rd.recommandation_id NOT IN (
        SELECT r.recommandation_id 
        FROM rapports r 
        WHERE r.directeur_id = ?
    )
");
$stmt_new_recs->bind_param("ii", $directeur_id, $directeur_id);
$stmt_new_recs->execute();
$result_new_recs = $stmt_new_recs->get_result();
$new_recs = $result_new_recs->fetch_assoc();
$new_recs_count = $new_recs['count'];
$stmt_new_recs->close();

// Récupérer le nombre total de rapports soumis
$stmt_total_rapports = $conn->prepare("
    SELECT COUNT(id) AS count FROM rapports WHERE directeur_id = ?
");
$stmt_total_rapports->bind_param("i", $directeur_id);
$stmt_total_rapports->execute();
$result_total_rapports = $stmt_total_rapports->get_result();
$total_rapports = $result_total_rapports->fetch_assoc();
$rapports_count = $total_rapports['count'];
$stmt_total_rapports->close();

// Récupérer le nombre total de recommandations reçues
$stmt_total_recs = $conn->prepare("
    SELECT COUNT(rd.id) AS count
    FROM recommandation_direction rd
    JOIN directions d ON rd.direction_id = d.id
    WHERE d.responsable_id = ?
");
$stmt_total_recs->bind_param("i", $directeur_id);
$stmt_total_recs->execute();
$result_total_recs = $stmt_total_recs->get_result();
$total_recs = $result_total_recs->fetch_assoc();
$recs_count = $total_recs['count'];
$stmt_total_recs->close();

// Récupérer le nombre de rapports envoyés au commissaire
$stmt_rapports_envoyes = $conn->prepare("
    SELECT COUNT(id) AS count FROM rapports 
    WHERE directeur_id = ? AND statut = 'envoye_commissaire'
");
$stmt_rapports_envoyes->bind_param("i", $directeur_id);
$stmt_rapports_envoyes->execute();
$result_rapports_envoyes = $stmt_rapports_envoyes->get_result();
$rapports_envoyes = $result_rapports_envoyes->fetch_assoc();
$rapports_envoyes_count = $rapports_envoyes['count'];
$stmt_rapports_envoyes->close();

// Récupérer le nombre de rapports validés
$stmt_rapports_valides = $conn->prepare("
    SELECT COUNT(id) AS count FROM rapports 
    WHERE directeur_id = ? AND statut = 'valide'
");
$stmt_rapports_valides->bind_param("i", $directeur_id);
$stmt_rapports_valides->execute();
$result_rapports_valides = $stmt_rapports_valides->get_result();
$rapports_valides = $result_rapports_valides->fetch_assoc();
$rapports_valides_count = $rapports_valides['count'];
$stmt_rapports_valides->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Directeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboardDirecteur.css">
    <style>
        body {
            font-family: "Roboto", Arial, sans-serif;
            margin: 0;
            display: flex;
            background: #f9f9f9;
        }
        .sidebar {
            width: 240px;
            background: #fff;
            border-right: 1px solid #ddd;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
        }
        .sidebar h2 {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #ddd;
            font-size: 18px;
            color: #333;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #030303;
            text-decoration: none;
            font-size: 14px;
        }
        .sidebar a i {
            margin-right: 20px;
            font-size: 18px;
            width: 20px;
        }
        .sidebar a:hover {
            background: #f2f2f2;
        }
        .sidebar hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 10px 0;
        }
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: calc(100% - 240px);
        }
        .main-content h1 {
            margin-top: 0;
        }
        .notification {
            background-color: #ffcc00;
            color: #333;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: inline-block;
            font-weight: bold;
        }
        .badge {
            background-color: #007bff;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            margin-left: 8px;
        }
        .stats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            flex: 1;
            min-width: 200px;
            text-align: center;
        }
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #003366;
            margin: 10px 0;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .stats-title {
            color: #003366;
            margin-bottom: 20px;
            border-bottom: 2px solid #003366;
            padding-bottom: 10px;
        }
        
        /* Styles pour les messages d'alerte */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            font-weight: bold;
        }
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .alert-error {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .alert-info {
            color: #0c5460;
            background-color: #d1ecf1;
            border-color: #bee5eb;
        }
        
        /* Styles pour la modale */
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }
        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 24px;
            font-weight: bold;
            background: none;
            border: none;
            cursor: pointer;
            color: #999;
        }
        .modal-close:hover {
            color: #333;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-primary:hover {
            background-color: #0069d9;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <a href="../dashboards/dashboard_directeur.php" class="sidebar-logo" style="display: flex; align-items: center; gap: 12px; padding: 12px 0; text-decoration: none;">
        <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="height: 42px; width: 42px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: #fff;">
        <span class="sidebar-logo-text" style="font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 1.18rem; color: #222;">
            Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
        </span>
    </a>
    
    <a href="../actions/directeur/view_recommendations_directeur.php">
        <i class="fas fa-thumbtack"></i> Voir recommandations
        <?php if ($recs_count > 0): ?>
            <span class="badge"><?= $recs_count ?></span>
        <?php endif; ?>
    </a>
    <a href="#" class="btn-soumettre-rapport" id="openSoumettreRapportModal">
        <i class="fas fa-upload"></i>
        <span>Soumettre rapport</span>
    </a>
    <a href="../actions/directeur/view_rapport_dir.php">
        <i class="fas fa-folder-open"></i> Voir rapports soumis
        <?php if ($rapports_count > 0): ?>
            <span class="badge"><?= $rapports_count ?></span>
        <?php endif; ?>
    </a>
    <hr>
    <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
</div>

<div class="main-content">
    <h1>Bienvenue, <?= htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></h1>
    <p>Direction : <?= htmlspecialchars($nom_direction); ?></p>

    <?php
    // Afficher les messages de succès ou d'erreur
    if (isset($_GET['success']) && $_GET['success'] == 1 && isset($_GET['message'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars(urldecode($_GET['message'])) . '</div>';
    }
    if (isset($_GET['error']) && $_GET['error'] == 1 && isset($_GET['message'])) {
        echo '<div class="alert alert-error">' . htmlspecialchars(urldecode($_GET['message'])) . '</div>';
    }
    
    // Afficher les messages de traitement en direct
    if (isset($has_error) && $has_error && isset($message_erreur)) {
        echo '<div class="alert alert-error">' . htmlspecialchars($message_erreur) . '</div>';
    }
    if (isset($has_success) && $has_success && isset($message_succes)) {
        echo '<div class="alert alert-success">' . htmlspecialchars($message_succes) . '</div>';
    }
    ?>

    <?php if ($new_recs_count > 0): ?>
        <div class="notification">
            <i class="fas fa-bell"></i> Vous avez reçu <?= $new_recs_count ?> nouvelle(s) recommandation(s) non traitée(s)
        </div>
    <?php endif; ?>

    <!-- Modale de soumission de rapport -->
    <div id="soumettreRapportModal" class="custom-modal">
        <div class="modal-content">
            <button class="modal-close" id="closeSoumettreRapportModal">&times;</button>
            <h2>📝 Soumettre un rapport</h2>
            <form method="post" action="">
                <input type="hidden" name="soumettre_rapport" value="1">
                <div class="form-group">
                    <label>Titre du rapport :</label>
                    <input type="text" name="titre" required>
                </div>
                <div class="form-group">
                    <label>Contenu :</label>
                    <textarea name="contenu" required></textarea>
                </div>
                <div class="form-group">
                    <label>Recommandation associée :</label>
                    <select name="recommandation_id" required>
                        <option value="">-- Sélectionner une recommandation --</option>
                        <?php
                        $stmt_comm = $conn->prepare("
                            SELECT c.id, c.nom_commissariat
                            FROM commissariat_directeur cd
                            JOIN commissariats c ON cd.commissariat_id = c.id
                            WHERE cd.directeur_id = ?
                        ");
                        $stmt_comm->bind_param("i", $directeur_id);
                        $stmt_comm->execute();
                        $result_comm = $stmt_comm->get_result();
                        $commissariat = $result_comm->fetch_assoc();
                        $stmt_comm->close();

                        if ($commissariat) {
                            $commissariat_id = $commissariat['id'];
                            $stmt_rec = $conn->prepare("
                                SELECT r.id, r.titre
                                FROM recommandations r
                                JOIN recommandation_direction rd ON r.id = rd.recommandation_id
                                JOIN directions d ON rd.direction_id = d.id
                                JOIN commissariat_directeur cd ON cd.directeur_id = d.responsable_id
                                WHERE d.responsable_id = ?
                                  AND cd.commissariat_id = ?
                                  AND r.id NOT IN (
                                      SELECT recommandation_id
                                      FROM rapports
                                      WHERE directeur_id = ?
                                        AND statut = 'envoye_commissaire'
                                  )
                            ");
                            $stmt_rec->bind_param("iii", $directeur_id, $commissariat_id, $directeur_id);
                            $stmt_rec->execute();
                            $result_recommandations = $stmt_rec->get_result();
                            while ($row = $result_recommandations->fetch_assoc()) {
                                echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['titre']) . '</option>';
                            }
                            $stmt_rec->close();
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Soumettre</button>
            </form>
        </div>
    </div>

    <h2 class="stats-title">Statistiques</h2>
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-label">Recommandations reçues</div>
            <div class="stat-value"><?= $recs_count ?></div>
            <i class="fas fa-envelope-open-text" style="font-size: 24px; color: #28a745;"></i>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Nouvelles recommandations</div>
            <div class="stat-value"><?= $new_recs_count ?></div>
            <i class="fas fa-bell" style="font-size: 24px; color: #ffc107;"></i>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Rapports soumis</div>
            <div class="stat-value"><?= $rapports_count ?></div>
            <i class="fas fa-file-upload" style="font-size: 24px; color: #17a2b8;"></i>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Rapports envoyés</div>
            <div class="stat-value"><?= $rapports_envoyes_count ?></div>
            <i class="fas fa-paper-plane" style="font-size: 24px; color: #007bff;"></i>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Rapports validés</div>
            <div class="stat-value"><?= $rapports_valides_count ?></div>
            <i class="fas fa-check-circle" style="font-size: 24px; color: #28a745;"></i>
        </div>
    </div>
</div>

<script>
    // Gestion de la modale de soumission
    document.addEventListener('DOMContentLoaded', function() {
        const soumettreModal = document.getElementById('soumettreRapportModal');
        const openBtn = document.getElementById('openSoumettreRapportModal');
        const closeBtn = document.getElementById('closeSoumettreRapportModal');
        
        if (openBtn && soumettreModal) {
            openBtn.addEventListener('click', function(e) {
                e.preventDefault();
                soumettreModal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            });
        }
        
        if (closeBtn && soumettreModal) {
            closeBtn.addEventListener('click', function() {
                soumettreModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            });
        }
        
        // Fermer les modales en cliquant à l'extérieur
        document.querySelectorAll('.custom-modal').forEach(function(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        });
    });

    // Fonctions pour ouvrir/fermer les modales
    function openModal(modalType, id) {
        const modal = document.getElementById(`${modalType}-${id}`);
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    function closeModal(modalType, id) {
        const modal = document.getElementById(`${modalType}-${id}`);
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }
    
    // Fermer automatiquement les messages d'alerte après 5 secondes
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.display = 'none';
        });
    }, 5000);
</script>

</body>
</html>