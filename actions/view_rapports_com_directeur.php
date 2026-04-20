<?php 
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Vérifier rôle commissaire ou commissaire_generale
if (!in_array($_SESSION['role'], ['commissaire', 'commissaire_generale'])) {
    header("Location: ../login.php");
    exit();
}

$commissaire_id = $_SESSION['user_id'];

// 🔎 Récupérer le commissariat du commissaire connecté
$stmt_comm = $conn->prepare("
    SELECT c.id
    FROM commissariats c
    WHERE c.user_id = ?
");
$stmt_comm->bind_param("i", $commissaire_id);
$stmt_comm->execute();
$result_comm = $stmt_comm->get_result();
$commissariat = $result_comm->fetch_assoc();
$stmt_comm->close();

if (!$commissariat) {
    die("❌ Commissariat introuvable pour ce commissaire.");
}

$commissariat_id = $commissariat['id'];

// 🔎 Récupérer les rapports envoyés ou validés des directeurs liés à ce commissariat
$stmt = $conn->prepare("
    SELECT r.id, r.titre, r.date_creation, u.nom, u.prenom, r.statut
    FROM rapports r
    INNER JOIN users u ON r.directeur_id = u.id
    INNER JOIN commissariat_directeur cd ON cd.directeur_id = r.directeur_id
    WHERE cd.commissariat_id = ?
      AND (r.statut = 'envoye_commissaire' OR r.statut = 'valide')
    ORDER BY r.date_creation DESC
");
$stmt->bind_param("i", $commissariat_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Récupérer les compteurs pour le menu
$nb_rapports_submis = 0;
$nb_recommandations_recues = 0;
$nb_rapports_directeurs_recus = $result->num_rows;
$dashboard_page = "../dashboards/dashboard_commissaire.php";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Rapports des Directeurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/viewDirecteurReports.css" rel="stylesheet">
</head>
<body>
    <!-- Menu horizontal en haut -->
    <nav class="directeur-nav">
        <div class="directeur-nav-container">
            <div class="directeur-nav-logo">
                <a href="<?php echo $dashboard_page; ?>" class="directeur-logo-link">
                    <img src="../assets/obr.png" alt="Logo" class="directeur-logo-img">
                    <span class="directeur-logo-text">
                        Gestion <span>Suivi</span> OBR
                    </span>
                </a>
            </div>
            <div class="directeur-nav-links">
                <a href="../actions/view_my_reports.php" class="directeur-nav-btn">
                    <i class="fas fa-folder-open"></i> Mes rapports (<?php echo $nb_rapports_submis; ?>)
                </a>
                <a href="../actions/view_recommendations.php" class="directeur-nav-btn">
                    <i class="fas fa-sticky-note"></i> Recommandations (<?php echo $nb_recommandations_recues; ?>)
                </a>
                <a href="../actions/view_rapports_com_directeur.php" class="directeur-nav-btn active">
                    <i class="fas fa-chart-bar"></i> Rapports directeurs (<?php echo $nb_rapports_directeurs_recus; ?>)
                </a>
                <div class="directeur-logout-container">
                    <a href="../logout.php" class="directeur-nav-btn directeur-logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
            <button class="directeur-nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <div class="directeur-main-content">
        <!--<div class="directeur-top-bar">
            <a href="../dashboards/dashboard_commissaire.php" class="directeur-btn directeur-btn-retour">
                <i class="fas fa-arrow-left"></i> Accueil
            </a>
        </div> -->

        <h2 class="directeur-h2"><i class="fas fa-chart-bar"></i> Rapports des directeurs de votre commissariat</h2>

        <?php if ($result->num_rows > 0): ?>
            <div class="directeur-table-container">
                <table class="directeur-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Titre du rapport</th>
                            <th>Directeur</th>
                            <th>Date de création</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['id']; ?></td>
                                <td><?= htmlspecialchars($row['titre']); ?></td>
                                <td><?= htmlspecialchars($row['nom'] . ' ' . $row['prenom']); ?></td>
                                <td><?= date("d/m/Y H:i", strtotime($row['date_creation'])); ?></td>
                                <td>
                                    <?php if ($row['statut'] === 'valide'): ?>
                                        <span class="directeur-badge directeur-badge-valide">
                                            <i class="fas fa-check-circle"></i> Validé
                                        </span>
                                    <?php else: ?>
                                        <span class="directeur-badge directeur-badge-attente">
                                            <i class="fas fa-clock"></i> En attente
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view_rapport_detail_com_dir.php?id=<?= $row['id']; ?>" class="directeur-btn-view">
                                        <i class="fas fa-eye"></i> 
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="directeur-empty-state">
                <i class="fas fa-inbox"></i>
                <p>Aucun rapport trouvé pour votre commissariat.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
    // Gestion de l'ouverture/fermeture du menu sur mobile
    document.addEventListener('DOMContentLoaded', function() {
        const navToggle = document.getElementById('navToggle');
        const navLinks = document.querySelector('.directeur-nav-links');
        
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', function() {
                navLinks.classList.toggle('show');
            });
            
            // Fermer le menu en cliquant à l'extérieur
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.directeur-nav-links') && !e.target.closest('#navToggle')) {
                    navLinks.classList.remove('show');
                }
            });
            
            // Fermer le menu en appuyant sur la touche Échap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    navLinks.classList.remove('show');
                }
            });
        }
    });
    </script>
</body>
</html>