<?php
session_start();
require_once '../includes/db.php';

// Vérifier l'accès pour commissaire générale (par rôle ou par nom de commissariat)
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "commissaire_generale") {
    // Vérifier par nom de commissariat si déjà en session
    $user_id = isset($_SESSION["user_id"]) ? $_SESSION["user_id"] : null;
    $access_granted = false;
    if ($user_id) {
        $stmt_check = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $row_check = $result_check->fetch_assoc();
        $stmt_check->close();
        if ($row_check && strtolower(trim($row_check['nom_commissariat'])) === 'commissaire générale') {
            $access_granted = true;
        }
    }
    if (!$access_granted) {
        header("Location: ../login.php");
        exit();
    }
}

// Récupération des informations de l'utilisateur connecté
$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

// Récupérer les informations utilisateur (nom et prénom)
$stmt_user = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user_info = $result_user->fetch_assoc();
$stmt_user->close();

// Récupérer le commissariat associé
$stmt = $conn->prepare("
    SELECT nom_commissariat, description
    FROM commissariats
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$commissariat = $result->fetch_assoc();
$stmt->close();

// Récupérer la liste des recommandations attribuées au commissaire générale
$stmt_rec = $conn->prepare("
    SELECT r.id, r.titre, r.contenu, r.date_creation, r.statut
    FROM recommandations r
    JOIN recommandation_access ra ON r.id = ra.recommandation_id
    WHERE ra.user_id = ?
    ORDER BY r.date_creation DESC
");
$stmt_rec->bind_param("i", $user_id);
$stmt_rec->execute();
$result_rec = $stmt_rec->get_result();

// Récupérer les compteurs pour les statistiques
$stmt_stats = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM recommandations r JOIN recommandation_access ra ON r.id = ra.recommandation_id WHERE ra.user_id = ?) as total_recommandations,
        (SELECT COUNT(*) FROM rapports WHERE statut = 'valide') as rapports_valides,
        (SELECT COUNT(*) FROM evaluations) as total_evaluations
");
$stmt_stats->bind_param("i", $user_id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();
$stmt_stats->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Commissaire Générale</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/dashboardCommissaireGenerale.css" rel="stylesheet">
</head>
<body>
    <!-- Menu en haut pour mobile -->
    <nav class="mobile-nav">
        <div class="mobile-nav-container">
            <a href="dashboard_commissaire_generale.php" class="mobile-logo">
                <img src="../assets/obr.png" alt="Logo" class="mobile-logo-img">
                <span class="mobile-logo-text">OBR</span>
            </a>
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <div class="mobile-menu" id="mobileMenu">
            <a href="../actions/listes_recommendation.php" class="mobile-menu-item">
                <i class="fas fa-sticky-note"></i>
                <span>Recommandations</span>
            </a>
            <a href="../actions/all_evaluated_reports.php" class="mobile-menu-item">
                <i class="fas fa-file-alt"></i>
                <span>Rapports évalués</span>
            </a>
            <a href="../compte/mon_compte.php" class="mobile-menu-item">
                <i class="fas fa-user"></i>
                <span>Mon compte</span>
            </a>

           
            
            <a href="../logout.php" class="mobile-menu-item mobile-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>

           
            
        
            
            <div class="mobile-user-info">
                <div class="mobile-user-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="mobile-user-details">
                    
                    <strong>Commissaire Générale</strong>
                    <span>Administration OBR</span>
                </div>
            </div>
        </div>
    </nav>

    <!-- Menu à gauche pour desktop -->
    <nav class="desktop-sidebar">
        <div class="sidebar-header">
            <a href="dashboard_commissaire_generale.php" class="sidebar-logo">
                <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img">
                <span class="sidebar-logo-text">
                    Gestion <span>Suivi</span> OBR
                </span>
            </a>
        </div>
        
        <div class="sidebar-menu">
            <a href="../actions/listes_recommendation.php" class="sidebar-menu-item">
                <i class="fas fa-sticky-note"></i>
                <span>Recommandations</span>
            </a>
            <a href="../actions/all_evaluated_reports.php" class="sidebar-menu-item">
                <i class="fas fa-file-alt"></i>
                <span>Rapports évalués</span>
            </a>
            <a href="../logout.php" class="sidebar-menu-item sidebar-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
        
        <div class="sidebar-user-info">
            <div class="user-avatar">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="user-details">
                <strong>Commissaire Générale</strong>
                <span>Administration OBR</span>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="content-header">
            <h1>Tableau de Bord Commissaire Générale</h1>
            <p>Bienvenue, <?php echo htmlspecialchars($user_info['nom'] . ' ' . $user_info['prenom']); ?></p>
        </div>

        <!-- Cartes de statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div class="stat-content">
                    <?php
                    // Afficher le nombre total de recommandations créées par tous les auditeurs
                    $sql_total_auditeur_reco = "
                        SELECT COUNT(*) AS total
                        FROM recommandations r
                        JOIN users u ON r.auteur_id = u.id
                        WHERE u.role = 'auditeur'
                    ";
                    $result_total_auditeur_reco = $conn->query($sql_total_auditeur_reco);
                    $row_total_auditeur_reco = $result_total_auditeur_reco->fetch_assoc();
                    $total_auditeur_reco = $row_total_auditeur_reco ? $row_total_auditeur_reco['total'] : 0;
                    ?>
                    <h3><?php echo $total_auditeur_reco; ?></h3>
                    <p>Recommandations (auditeurs)</p>
                </div>
            </div>

         <!--   <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['rapports_valides']; ?></h3>
                    <p>Rapports validés</p>
                </div>
            </div> -->

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_evaluations']; ?></h3>
                    <p>Évaluations</p>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="quick-actions">
            <h2>Actions rapides</h2>
            <div class="actions-grid">
                <a href="../actions/listes_recommendation.php" class="action-btn">
                    <i class="fas fa-sticky-note"></i>
                    <span>Voir les recommandations</span>
                </a>
                <a href="../actions/all_evaluated_reports.php" class="action-btn">
                    <i class="fas fa-file-alt"></i>
                    <span>Rapports évalués</span>
                </a>
                <!--<a href="../actions/view_recommendations.php" class="action-btn">
                    <i class="fas fa-eye"></i>
                    <span>Recommandations attribuées</span>
                </a> -->
            </div>
        </div>

        <!-- Recommandations récentes -->
        <div class="recent-section">
            <div class="section-header">
                <h2><i class="fas fa-clock"></i> Recommandations Récentes</h2>
                <a href="../actions/listes_recommendation.php" class="view-all">Voir tout</a>
            </div>

            <?php if ($result_rec->num_rows > 0): ?>
                <div class="recommendations-grid">
                    <?php while ($rec = $result_rec->fetch_assoc()): ?>
                        <div class="recommendation-card">
                            <div class="card-header">
                                <h4><?php echo htmlspecialchars($rec['titre']); ?></h4>
                                <span class="status-badge <?php echo $rec['statut']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $rec['statut'])); ?>
                                </span>
                            </div>
                            <div class="card-content">
                                <p><?php echo htmlspecialchars(substr($rec['contenu'], 0, 150)); ?>...</p>
                            </div>
                            <div class="card-footer">
                                <span class="date">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('d/m/Y H:i', strtotime($rec['date_creation'])); ?>
                                </span>
                                <a href="../actions/view_recommendation_detail.php?id=<?php echo $rec['id']; ?>" class="view-btn">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Aucune recommandation disponible pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Gestion du menu mobile
    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mobileMenu = document.getElementById('mobileMenu');
        
        if (mobileMenuToggle && mobileMenu) {
            mobileMenuToggle.addEventListener('click', function() {
                mobileMenu.classList.toggle('active');
                mobileMenuToggle.classList.toggle('active');
            });
            
            // Fermer le menu en cliquant à l'extérieur
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.mobile-nav') && mobileMenu.classList.contains('active')) {
                    mobileMenu.classList.remove('active');
                    mobileMenuToggle.classList.remove('active');
                }
            });
            
            // Fermer le menu en appuyant sur la touche Échap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Eescape' && mobileMenu.classList.contains('active')) {
                    mobileMenu.classList.remove('active');
                    mobileMenuToggle.classList.remove('active');
                }
            });
        }
    });
    </script>
</body>
</html>