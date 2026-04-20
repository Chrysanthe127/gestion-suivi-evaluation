<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$user_id = $_SESSION['user_id'];

$allowed_roles = ['commissaire', 'commissaire_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$dashboard_page = "../dashboards/dashboard_" . ($_SESSION['role'] == 'commissaire' ? "commissaire.php" : $_SESSION['role'] . ".php");

// 🔹 Commissariat
$stmt_commissariat = $conn->prepare("SELECT id, nom_commissariat FROM commissariats WHERE user_id = ?");
$stmt_commissariat->bind_param("i", $user_id);
$stmt_commissariat->execute();
$result_commissariat = $stmt_commissariat->get_result();
$commissariat = $result_commissariat->fetch_assoc();
$stmt_commissariat->close();

$commissariat_id = $commissariat['id'] ?? null;

// 🔹 Directions liées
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

// 🔹 Recommandations
$stmt = $conn->prepare("
    SELECT DISTINCT r.id, r.titre, r.contenu, r.date_creation,
           u.nom, u.prenom
    FROM recommandations r
    JOIN users u ON r.auteur_id = u.id
    LEFT JOIN recommandation_access ra ON r.id = ra.recommandation_id AND ra.user_id = ?
    LEFT JOIN rapports rep ON r.id = rep.recommandation_id AND rep.commissaire_id = ?
    WHERE ra.id IS NOT NULL OR rep.id IS NOT NULL
    ORDER BY r.date_creation DESC
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Récupérer les compteurs pour le menu
$nb_rapports_submis = 0;
$nb_recommandations_recues = $result->num_rows;
$nb_rapports_directeurs_recus = 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📋 Mes recommandations reçues</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
    --rougefonce-obr: #b22222;
    --rougefonce2-obr: #b22222cc;
    --black-obr: rgba(0, 0, 0, 0.692);
    --bleu-obr: #002147;
    --jaune-obr: #f0ad00;
    --gris-fond: #f8f9fa;
    --gris-bouton: #6c757d;
    --gris-bouton-hover: #5a6268;
    --whitebleu: #eef2f5;
    --success-color: #28a745;
    --error-color: #dc3545;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background-color: var(--gris-fond);
    color: var(--bleu-obr);
    line-height: 1.6;
    padding: 0;
    padding-top: 80px;
}

/* Menu horizontal en haut */
.recommendations-nav {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: linear-gradient(135deg, var(--rougefonce-obr) 0%, #9a1c1c 100%);
    color: white;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
    padding: 0.5rem 0;
}

.recommendations-nav-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 1.5rem;
    max-width: 1400px;
    margin: 0 auto;
}

.recommendations-nav-logo {
    display: flex;
    align-items: center;
}

.recommendations-logo-link {
    display: flex;
    align-items: center;
    text-decoration: none;
    transition: transform 0.3s ease;
}

.recommendations-logo-link:hover {
    transform: translateY(-2px);
}

.recommendations-logo-img {
    height: 48px;
    width: 48px;
    margin-right: 12px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    background: #fff;
    padding: 4px;
    transition: all 0.3s ease;
}

.recommendations-logo-link:hover .recommendations-logo-img {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    transform: rotate(5deg);
}

.recommendations-logo-text {
    font-family: 'Inter', sans-serif;
    font-weight: 700;
    font-size: 1.35rem;
    color: #fff;
    letter-spacing: 0.5px;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
}

.recommendations-logo-text span {
    color: var(--jaune-obr);
}

.recommendations-nav-links {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.recommendations-nav-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    color: white;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    border-radius: 6px;
    position: relative;
    overflow: hidden;
    white-space: nowrap;
}

.recommendations-nav-btn::before {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 3px;
    background-color: var(--jaune-obr);
    transition: all 0.3s ease;
    transform: translateX(-50%);
}

.recommendations-nav-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

.recommendations-nav-btn:hover::before {
    width: 80%;
}

.recommendations-nav-btn.active {
    background-color: rgba(255, 255, 255, 0.15);
}

.recommendations-nav-btn.active::before {
    width: 80%;
    background-color: var(--jaune-obr);
}

.recommendations-nav-btn i {
    font-size: 1rem;
    min-width: 20px;
    text-align: center;
}

/* Style spécifique pour le bouton de déconnexion */
.recommendations-logout-container {
    margin-left: auto;
    display: flex;
    align-items: center;
}

.recommendations-logout-btn {
    background-color: rgba(0, 33, 71, 0.25);
    border: 1px solid rgba(255, 255, 255, 0.15);
    margin-left: 1rem;
}

.recommendations-logout-btn:hover {
    background-color: rgba(0, 33, 71, 0.4);
}

.recommendations-nav-toggle {
    display: none;
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 4px;
    transition: background-color 0.3s ease;
}

.recommendations-nav-toggle:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

/* Contenu principal */
.recommendations-main-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
    min-height: 100vh;
}

.recommendations-top-buttons {
    margin-bottom: 2rem;
}

.recommendations-btn-back {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background-color: var(--rougefonce2-obr);
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.recommendations-btn-back:hover {
    background-color: #9a1c1c;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.recommendations-h2 {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--black-obr);
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* Cartes de recommandations */
.recommendations-card {
    background: white;
    border-radius: 12px;
    margin-bottom: 2rem;
    padding: 1.5rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.recommendations-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

.recommendations-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.recommendations-card-header h3 {
    color: var(--black-obr);
    font-size: 1.25rem;
    font-weight: 600;
    margin: 0;
}

.recommendations-btn-view-more {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background-color: var(--rougefonce2-obr);
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.recommendations-btn-view-more:hover {
    background-color: var(--bleu-obr);
    transform: translateX(4px);
}

.recommendations-card-meta {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.recommendations-author, .recommendations-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: var(--gris-bouton);
}

.recommendations-author i, .recommendations-date i {
    color: var(--rougefonce-obr);
}

.recommendations-card-content {
    margin-bottom: 1.5rem;
    line-height: 1.7;
}

.recommendations-card-content p {
    color: #444;
}

/* Formulaire d'envoi */
.recommendations-direction-form {
    border-top: 1px solid #eee;
    padding-top: 1.5rem;
}

.recommendations-form-group {
    margin-bottom: 1rem;
}

.recommendations-form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--rougefonce-obr);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.recommendations-form-group select {
    width: 100%;
    max-width: 400px;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.recommendations-form-group select:focus {
    outline: none;
    border-color: var(--rougefonce-obr);
    box-shadow: 0 0 0 3px rgba(178, 34, 34, 0.1);
}

.recommendations-btn-send {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background-color: var(--rougefonce-obr);
    color: white;
    border: none;
    border-radius: 6px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
}

.recommendations-btn-send:hover {
    background-color: #9a1c1c;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

/* État sans direction */
.recommendations-no-direction {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 1rem;
    background-color: #fff3cd;
    color: #856404;
    border-radius: 6px;
    margin-top: 1rem;
    font-weight: 500;
}

/* État vide */
.recommendations-empty-state {
    text-align: center;
    padding: 3rem;
    background-color: white;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.recommendations-empty-state i {
    font-size: 3rem;
    color: var(--gris-bouton);
    margin-bottom: 1rem;
}

.recommendations-empty-state p {
    color: var(--gris-bouton);
    font-size: 1.125rem;
}

/* Messages */
.recommendations-message {
    padding: 1rem 1.5rem;
    border-radius: 8px;
    margin: 1.5rem 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
}

.recommendations-message.success {
    background-color: #d4edda;
    color: var(--success-color);
    border: 1px solid #c3e6cb;
}

.recommendations-message.error {
    background-color: #f8d7da;
    color: var(--error-color);
    border: 1px solid #f5c6cb;
}

/* Responsive */
@media (max-width: 1024px) {
    .recommendations-main-content {
        padding: 1.5rem;
    }
    
    .recommendations-nav-container {
        padding: 0 1rem;
    }
    
    .recommendations-nav-links {
        gap: 0.5rem;
    }
    
    .recommendations-nav-btn {
        padding: 0.6rem 0.8rem;
        font-size: 0.9rem;
    }
    
    .recommendations-logo-text {
        font-size: 1.2rem;
    }
}

@media (max-width: 900px) {
    .recommendations-nav-links {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: linear-gradient(135deg, var(--rougefonce-obr) 0%, #9a1c1c 100%);
        flex-direction: column;
        gap: 0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        display: none;
        padding: 0.5rem 0;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .recommendations-nav-links.show {
        display: flex;
    }
    
    .recommendations-nav-btn {
        width: 100%;
        padding: 1rem 1.5rem;
        border-radius: 0;
        justify-content: flex-start;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .recommendations-nav-btn::before {
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        height: 100%;
        transform: none;
    }
    
    .recommendations-nav-btn:hover::before,
    .recommendations-nav-btn.active::before {
        width: 4px;
        height: 100%;
    }
    
    .recommendations-logout-container {
        margin-left: 0;
        width: 100%;
    }
    
    .recommendations-logout-btn {
        margin-left: 0;
        width: 100%;
        border-radius: 0;
    }
    
    .recommendations-nav-toggle {
        display: block;
    }
    
    .recommendations-logo-text {
        font-size: 1.1rem;
    }
    
    .recommendations-card-header {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 768px) {
    body {
        padding-top: 70px;
    }
    
    .recommendations-main-content {
        padding: 1rem;
    }
    
    .recommendations-card-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .recommendations-form-group select {
        max-width: 100%;
    }
}

@media (max-width: 480px) {
    .recommendations-nav-container {
        padding: 0 0.75rem;
    }
    
    .recommendations-logo-img {
        height: 40px;
        width: 40px;
        margin-right: 8px;
    }
    
    .recommendations-logo-text {
        font-size: 1rem;
    }
    
    .recommendations-main-content {
        padding: 0.75rem;
    }
    
    .recommendations-h2 {
        font-size: 1.5rem;
    }
    
    .recommendations-empty-state {
        padding: 2rem 1rem;
    }
    
    .recommendations-empty-state i {
        font-size: 2.5rem;
    }
}
    </style>
</head>
<body>
    <!-- Menu horizontal en haut -->
    <nav class="recommendations-nav">
        <div class="recommendations-nav-container">
            <div class="recommendations-nav-logo">
                <a href="<?php echo $dashboard_page; ?>" class="recommendations-logo-link">
                    <img src="../assets/obr.png" alt="Logo" class="recommendations-logo-img">
                    <span class="recommendations-logo-text">
                        Gestion <span>Suivi</span> OBR
                    </span>
                </a>
            </div>
            <div class="recommendations-nav-links">
                <a href="../actions/view_my_reports.php" class="recommendations-nav-btn">
                    <i class="fas fa-folder-open"></i> Mes rapports (<?php echo $nb_rapports_submis; ?>)
                </a>
                <a href="../actions/view_recommendations.php" class="recommendations-nav-btn active">
                    <i class="fas fa-sticky-note"></i> Recommandations (<?php echo $nb_recommandations_recues; ?>)
                </a>
                <a href="../actions/view_rapports_com_directeur.php" class="recommendations-nav-btn">
                    <i class="fas fa-chart-bar"></i> Rapports directeurs (<?php echo $nb_rapports_directeurs_recus; ?>)
                </a>
                <div class="recommendations-logout-container">
                    <a href="../logout.php" class="recommendations-nav-btn recommendations-logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
            <button class="recommendations-nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <div class="recommendations-main-content">
        <h2 class="recommendations-h2"><i class="fas fa-sticky-note"></i> Mes recommandations reçues</h2>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="recommendations-card">
                    <div class="recommendations-card-header">
                        <h3><?php echo htmlspecialchars($row['titre']); ?></h3>
                        <a class="recommendations-btn-view-more" href="voir_detail_comRecommandation_envoyer_recu.php?id=<?php echo $row['id']; ?>">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>

                    <div class="recommendations-card-meta">
                        <span class="recommendations-author">
                            <i class="fas fa-user"></i> 
                            <?php echo htmlspecialchars($row['nom'] . ' ' . $row['prenom']); ?>
                        </span>
                        <span class="recommendations-date">
                            <i class="fas fa-calendar"></i> 
                            <?php echo date("d/m/Y", strtotime($row['date_creation'])); ?>
                        </span>
                    </div>

                    <div class="recommendations-card-content">
                        <p><?php echo nl2br(htmlspecialchars($row['contenu'])); ?></p>
                    </div>

                    <?php if (!empty($directions)): ?>
                        <form action="envoyer_rec_direction.php" method="POST" class="recommendations-direction-form">
                            <input type="hidden" name="recommandation_id" value="<?php echo htmlspecialchars($row['id']); ?>">
                            <div class="recommendations-form-group">
                                <label for="direction_<?php echo $row['id']; ?>">
                                    <i class="fas fa-paper-plane"></i> Choisir le directeur destinataire :
                                </label>
                                <select id="direction_<?php echo $row['id']; ?>" name="direction_id" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php foreach ($directions as $dir): ?>
                                        <option value="<?php echo htmlspecialchars($dir['direction_id']); ?>">
                                            <?php echo htmlspecialchars(
                                                $dir['nom_direction'] . " - " .
                                                trim($dir['nom_directeur'] . ' ' . $dir['prenom_directeur'])
                                            ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="recommendations-btn-send">
                                <i class="fas fa-paper-plane"></i> Envoyer
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="recommendations-no-direction">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Aucun directeur lié à votre commissariat pour l'envoi.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="recommendations-empty-state">
                <i class="fas fa-inbox"></i>
                <p>Aucune recommandation reçue pour le moment.</p>
            </div>
        <?php endif; ?>

        <?php
        if (isset($_SESSION['success_message'])) {
            echo "<div class='recommendations-message success'><i class='fas fa-check-circle'></i> ".$_SESSION['success_message']."</div>";
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            echo "<div class='recommendations-message error'><i class='fas fa-exclamation-circle'></i> ".$_SESSION['error_message']."</div>";
            unset($_SESSION['error_message']);
        }
        ?>
    </div>

    <script>
    // Gestion de l'ouverture/fermeture du menu sur mobile
    document.addEventListener('DOMContentLoaded', function() {
        const navToggle = document.getElementById('navToggle');
        const navLinks = document.querySelector('.recommendations-nav-links');
        
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', function() {
                navLinks.classList.toggle('show');
            });
            
            // Fermer le menu en cliquant à l'extérieur
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.recommendations-nav-links') && !e.target.closest('#navToggle')) {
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