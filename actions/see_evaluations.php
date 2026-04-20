<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$allowed_roles = ['auditeur', 'dg', 'admin_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$evalueur_id = $_SESSION['user_id'];
$is_auditeur = ($_SESSION['role'] === 'auditeur');

$sql = "
SELECT e.id AS eval_id, e.commentaire, e.note, e.date_evaluation,
       u.username AS evaluateur,
       r.id AS rapport_id,
       r.titre AS rapport_titre,
       ru.nom AS auteur_nom,
       ru.prenom AS auteur_prenom,
       c.nom_commissariat AS auteur_commissariat
FROM evaluations e
JOIN users u ON e.evalueur_id = u.id
JOIN rapports r ON e.rapport_id = r.id
JOIN users ru ON r.commissaire_id = ru.id
LEFT JOIN commissariats c ON ru.id = c.user_id
WHERE e.evalueur_id = ?
ORDER BY e.date_evaluation DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $evalueur_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes évaluations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/seeEvaluations.css" rel="stylesheet">
</head>
<body>

<div class="container">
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
                <a href="../actions/see_evaluations.php" class="menu-btn active">
                    <i class="fas fa-file-alt"></i> Mes évaluations
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn">
                    <i class="fas fa-folder-open"></i> Tous les rapports
                </a>
                <a href="../logout.php" class="menu-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="main-content">
        <div class="header">
            <h2><i class="fas fa-check-circle"></i> Mes évaluations</h2>
            
            <div class="top-actions">
              
                
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchInput" class="search-input" placeholder="Rechercher une évaluation..." onkeyup="filterEvaluations()">
                </div>
            </div>
        </div>

        <div class="table-container">
            <?php if ($result->num_rows > 0): ?>
                <table class="evaluations-table">
                    <thead>
                        <tr>
                            <th>Titre du rapport</th>
                            <th>Auteur</th>
                            <th>Commissariat</th>
                            <th>Date d'évaluation</th>
                            <th>Note</th>
                            <th>Commentaire</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="rapport-title"><?php echo htmlspecialchars($row['rapport_titre']); ?></div>
                                </td>
                                <td>
                                    <div class="auteur-info">
                                        <?php echo htmlspecialchars($row['auteur_prenom'] . ' ' . $row['auteur_nom']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="commissariat-info">
                                        <?php echo htmlspecialchars($row['auteur_commissariat'] ?? 'Non attribué'); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="date-info">
                                        <?php echo date("d/m/Y", strtotime($row['date_evaluation'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="note-badge">
                                        <?php echo $row['note']; ?>/10
                                    </div>
                                </td>
                                <td>
                                    <div class="commentaire-preview">
                                        <?php 
                                        $commentaire = htmlspecialchars($row['commentaire']);
                                        echo strlen($commentaire) > 50 ? substr($commentaire, 0, 50) . '...' : $commentaire;
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view_rapport_detail_evaluation_one%20_auditor.php?id=<?php echo $row['rapport_id']; ?>" class="action-btn view-btn">
                                            <i class="fas fa-eye"></i> Voir
                                        </a>
                                        <a href="edit_evaluation.php?id=<?php echo $row['eval_id']; ?>" class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="cancel_evaluation.php?id=<?php echo $row['eval_id']; ?>" class="action-btn cancel-btn" onclick="return confirm('Confirmer l\'annulation ?');">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Vous n'avez pas encore évalué de rapport.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function filterEvaluations() {
        let input = document.getElementById("searchInput").value.toLowerCase();
        let rows = document.querySelectorAll(".evaluations-table tbody tr");

        rows.forEach(row => {
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(input) ? "" : "none";
        });
    }
</script>
</body>
</html>