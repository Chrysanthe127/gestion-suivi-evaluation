<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier rôle ou commissariat contenant 'generale'
$allowed_roles = ['admin_generale', 'dg', 'auditeur', 'commissaire_generale'];
$is_commissaire_generale = false;
$is_auditeur = ($_SESSION['role'] === 'auditeur');
$is_dg = ($_SESSION['role'] === 'dg');
$is_admin_generale = ($_SESSION['role'] === 'admin_generale');
$is_commissaire_generale_role = ($_SESSION['role'] === 'commissaire_generale');

if (!in_array($_SESSION['role'], $allowed_roles)) {
    if ($_SESSION['role'] === 'commissaire') {
        $user_id = $_SESSION['user_id'];
        $stmt_check = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $row_check = $result_check->fetch_assoc();
        $stmt_check->close();

        if ($row_check) {
            $nom_commissariat = strtolower(str_replace(['é','è','ê','ë'],'e', $row_check['nom_commissariat'])); // normaliser accents

            if (strpos($nom_commissariat, 'generale') !== false) {
                $is_commissaire_generale = true;
            } else {
                header('Location: ../login.php');
                exit();
            }
        } else {
            header('Location: ../login.php');
            exit();
        }
    } else {
        header('Location: ../login.php');
        exit();
    }
}

// Si l'utilisateur a le rôle commissaire_generale, on active le flag
if ($is_commissaire_generale_role) {
    $is_commissaire_generale = true;
}

// ✅ Requête mise à jour pour récupérer le nom du commissariat de l'auteur
$sql = "
SELECT DISTINCT r.id AS rapport_id, r.titre AS rapport_titre, ru.nom, ru.prenom, ru.role, c.nom_commissariat
FROM rapports r
JOIN evaluations e ON e.rapport_id = r.id
JOIN users ru ON r.commissaire_id = ru.id
LEFT JOIN commissariats c ON ru.id = c.user_id
ORDER BY r.date_creation DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports évalués</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/allEvaluatedReport.css" rel="stylesheet">
</head>
<body>

<div class="container">
    <?php if ($is_commissaire_generale || $is_commissaire_generale_role): ?>
        <!-- Menu visible par le commissaire générale (par rôle ou par nom de commissariat) -->
        <div class="menu-fixed">
            <div class="menu-content">
                <a href="../dashboards/dashboard_commissaire_generale.php" class="sidebar-logo" style="display: flex; align-items: center; gap: 12px; padding: 12px 0; text-decoration: none;">
                    <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="height: 42px; width: 42px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: #fff;">
                    <span class="sidebar-logo-text" style="font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 1.18rem; color: #222;">
                        Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
                    </span>
                </a>
                <a href="../actions/listes_recommendation.php" class="menu-btn">
                    <i class="fas fa-list-check"></i> Recommandations
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn active">
                    <i class="fas fa-file-alt"></i> Rapports évalués
                </a>
                <a href="../logout.php" class="menu-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($is_auditeur): ?>
        <!-- Menu visible uniquement par l'auditeur -->
        <div class="menu-fixed">
            <div class="menu-content">
                <a href="../dashboards/dashboard_auditeur.php" class="sidebar-logo" style="display: flex; align-items: center; gap: 12px; padding: 12px 0; text-decoration: none;">
                    <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="height: 42px; width: 42px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: #fff;">
                    <span class="sidebar-logo-text" style="font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 1.18rem; color: #222;">
                        Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
                    </span>
                </a>
                <a href="../actions/listes_recommendation.php" class="menu-btn">
                    <i class="fas fa-list-check"></i> Recommandations
                </a>
                <a href="../actions/evaluate_report.php" class="menu-btn">
                    <i class="fas fa-star"></i> Évaluer rapports
                </a>
                <a href="../actions/see_evaluations.php" class="menu-btn">
                    <i class="fas fa-file-alt"></i> Mes évaluations
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn active">
                    <i class="fas fa-folder-open"></i> Tous les rapports
                </a>
                <a href="../logout.php" class="menu-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($is_dg): ?>
        <!-- Menu visible uniquement par le DG -->
        <div class="menu-fixed">
            <div class="menu-content">
                <a href="../dashboards/dashboard_dg.php" class="menu-btn">
                    <i class="fas fa-home"></i> Tableau de bord
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn active">
                    <i class="fas fa-file-alt"></i> Rapports évalués
                </a>
                <a href="../logout.php" class="menu-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($is_admin_generale): ?>
        <!-- Menu visible par l'admin générale -->
        <div class="menu-fixed">
            <div class="menu-content">
                <a href="../dashboards/dashboard_admin.php" class="menu-btn">
                    <i class="fas fa-home"></i> Tableau de bord
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn active">
                    <i class="fas fa-file-alt"></i> Rapports évalués
                </a>
                <a href="../logout.php" class="menu-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="main-content">
        <div class="header">
            <h2><i class="fas fa-file-alt"></i> Rapports évalués par tous les auditeurs</h2>
            
            <div class="top-actions">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchInput" class="search-input" placeholder="Rechercher un rapport..." onkeyup="filterReports()">
                </div>
            </div>
        </div>

        <div class="rapports-list">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="rapport-card">
                        <div class="rapport-header">
                            <h3 class="rapport-title"><?php echo htmlspecialchars($row['rapport_titre']); ?></h3>
                            
                            <div class="card-actions">
                                <a href="view_rapport_detail_evaluation.php?id=<?php echo $row['rapport_id']; ?>" class="action-btn action-btn-primary">
                                    <i class="fas fa-eye"></i> 
                                </a>

                                <?php if ($is_commissaire_generale || $is_commissaire_generale_role): ?>
                                    <a href="../actionComm/comment_rapport.php?id=<?php echo $row['rapport_id']; ?>" class="action-btn action-btn-warning">
                                        <i class="fas fa-comment"></i> 
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="rapport-meta">
                            <span class="meta-item">
                                <i class="fas fa-building"></i>
                                <?php echo htmlspecialchars($row['nom_commissariat'] ?? 'Commissariat non attribué'); ?>
                            </span>
                            
                            <span class="meta-item">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($row['prenom'] . ' ' . $row['nom']); ?>
                                (<?php echo ucfirst(str_replace('_', ' ', $row['role'])); ?>)
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <p class="empty-text">Aucun rapport évalué pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function filterReports() {
        let input = document.getElementById('searchInput');
        let filter = input.value.toLowerCase();
        let rapports = document.querySelectorAll('.rapport-card');

        rapports.forEach(function(rapport) {
            let text = rapport.innerText.toLowerCase();
            rapport.style.display = text.includes(filter) ? '' : 'none';
        });
    }
</script>
</body>
</html>