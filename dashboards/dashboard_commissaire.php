<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$user_id = $_SESSION['user_id'];

// 🔍 Récupérer les infos de l'utilisateur
$stmt_user = $conn->prepare("
    SELECT u.nom, u.prenom, u.role, c.id AS commissariat_id, c.nom_commissariat
    FROM users u
    LEFT JOIN commissariats c ON c.user_id = u.id
    WHERE u.id = ?
");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
$stmt_user->close();

// 🔐 Vérifier le rôle
if (!in_array($user['role'], ['commissaire', 'commissaire_generale'])) {
    echo "❌ Accès refusé.";
    exit();
}

$commissariat_id = $user['commissariat_id'];
$nom_commissariat = $user['nom_commissariat'] ?? 'Commissariat inconnu';

// 🔥 Nombre de nouveaux rapports dans les 24h
$stmt_nouveaux_rapports = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rapports r
    INNER JOIN commissariat_directeur cd ON cd.directeur_id = r.directeur_id
    WHERE cd.commissariat_id = ?
      AND r.directeur_id IS NOT NULL
      AND (r.statut IS NULL OR r.statut != 'annule_par_directeur')
      AND r.date_soumission >= DATE_SUB(NOW(), INTERVAL 1 DAY)
      AND (r.statut != 'valide' OR r.commissaire_id != ?)
");
$stmt_nouveaux_rapports->bind_param("ii", $commissariat_id, $user_id);
$stmt_nouveaux_rapports->execute();
$result_nouveaux_rapports = $stmt_nouveaux_rapports->get_result();
$nb_nouveaux_rapports = $result_nouveaux_rapports->fetch_assoc()['total'];
$stmt_nouveaux_rapports->close();

// 📌 Recommandations NON utilisées
$stmt_rec = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM recommandations r
    JOIN recommandation_access ra ON r.id = ra.recommandation_id
    WHERE ra.user_id = ?
      AND r.id NOT IN (
        SELECT recommandation_id
        FROM rapports
        WHERE recommandation_id IS NOT NULL
          AND statut = 'envoye_audit'
          AND commissaire_id = ?
      )
");
$stmt_rec->bind_param("ii", $user_id, $user_id);
$stmt_rec->execute();
$nb_recommandations_non_traitees = $stmt_rec->get_result()->fetch_assoc()['total'];
$stmt_rec->close();

// 📌 Total recommandations reçues
$stmt_total_recues = $conn->prepare("
    SELECT COUNT(DISTINCT r.id) AS total
    FROM recommandations r
    LEFT JOIN recommandation_access ra ON r.id = ra.recommandation_id AND ra.user_id = ?
    LEFT JOIN rapports rep ON r.id = rep.recommandation_id AND rep.commissaire_id = ?
    WHERE ra.id IS NOT NULL OR rep.id IS NOT NULL
");
$stmt_total_recues->bind_param("ii", $user_id, $user_id);
$stmt_total_recues->execute();
$nb_recommandations_recues = $stmt_total_recues->get_result()->fetch_assoc()['total'];
$stmt_total_recues->close();

// 📌 Rapports soumis par ce commissaire
$stmt_submis = $conn->prepare("SELECT COUNT(*) AS total FROM rapports WHERE commissaire_id = ?");
$stmt_submis->bind_param("i", $user_id);
$stmt_submis->execute();
$nb_rapports_submis = $stmt_submis->get_result()->fetch_assoc()['total'];
$stmt_submis->close();

// 📌 Rapports reçus des directeurs du commissariat (CORRIGÉ)
$stmt_rapports_directeurs = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rapports r
    INNER JOIN commissariat_directeur cd ON cd.directeur_id = r.directeur_id
    WHERE cd.commissariat_id = ?
      AND r.directeur_id IS NOT NULL
      AND (r.statut = 'envoye_commissaire' OR r.statut = 'valide')
");
$stmt_rapports_directeurs->bind_param("i", $commissariat_id);
$stmt_rapports_directeurs->execute();
$nb_rapports_directeurs_recus = $stmt_rapports_directeurs->get_result()->fetch_assoc()['total'];
$stmt_rapports_directeurs->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($nom_commissariat); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/dashboardCommissaire.css" rel="stylesheet">
</head>
<body>
    <!-- Menu en haut pour mobile -->
    <nav class="mobile-nav">
        <div class="mobile-nav-container">
            <a href="dashboard_commissaire.php" class="mobile-logo">
                <img src="../assets/obr.png" alt="Logo" class="mobile-logo-img">
                <span class="mobile-logo-text">OBR</span>
            </a>
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <div class="mobile-menu" id="mobileMenu">
            <a href="../actions/submit_report.php" class="mobile-menu-item">
                <i class="fas fa-upload"></i>
                <span>Soumettre rapport</span>
            </a>
            <a href="../actions/view_my_reports.php" class="mobile-menu-item">
                <i class="fas fa-folder-open"></i>
                <span>Mes rapports (<?php echo $nb_rapports_submis; ?>)</span>
            </a>
            <a href="../actions/view_recommendations.php" class="mobile-menu-item">
                <i class="fas fa-sticky-note"></i>
                <span>Recommandations (<?php echo $nb_recommandations_recues; ?>)</span>
            </a>
            <a href="../actions/view_rapports_com_directeur.php" class="mobile-menu-item">
                <i class="fas fa-chart-bar"></i>
                <span>Rapports directeurs (<?php echo $nb_rapports_directeurs_recus; ?>)</span>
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
                    <strong><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></strong>
                    <span><?php echo htmlspecialchars($user['role']); ?></span>
                    <span><?php echo htmlspecialchars($nom_commissariat); ?></span>
                </div>
            </div>
        </div>
    </nav>

    <!-- Menu à gauche pour desktop -->
    <nav class="desktop-sidebar">
        <div class="sidebar-header">
            <a href="dashboard_commissaire.php" class="sidebar-logo">
                <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img">
                <span class="sidebar-logo-text">
                    Gestion <span>Suivi</span> OBR
                </span>
            </a>
        </div>
        
        <div class="sidebar-menu">
            <a href="../actions/submit_report.php" class="sidebar-menu-item">
                <i class="fas fa-upload"></i>
                <span>Soumettre rapport</span>
            </a>
            <a href="../actions/view_my_reports.php" class="sidebar-menu-item">
                <i class="fas fa-folder-open"></i>
                <span>Mes rapports (<?php echo $nb_rapports_submis; ?>)</span>
            </a>
            <a href="../actions/view_recommendations.php" class="sidebar-menu-item">
                <i class="fas fa-sticky-note"></i>
                <span>Recommandations (<?php echo $nb_recommandations_recues; ?>)</span>
            </a>
            <a href="../actions/view_rapports_com_directeur.php" class="sidebar-menu-item">
                <i class="fas fa-chart-bar"></i>
                <span>Rapports directeurs (<?php echo $nb_rapports_directeurs_recus; ?>)</span>
            </a>
            <a href="../logout.php" class="sidebar-menu-item sidebar-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
        
        <div class="sidebar-user-info">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <strong><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></strong>
                <span><?php echo htmlspecialchars($user['role']); ?></span>
                <span><?php echo htmlspecialchars($nom_commissariat); ?></span>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="content-header">
            <h1>Tableau de Bord</h1>
            <p>Bienvenue, <?php echo htmlspecialchars($nom_commissariat); ?></p>
        </div>

        <!-- Notifications -->
        <?php if ($nb_nouveaux_rapports > 0): ?>
            <div class="notification">
                <div class="notification-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="notification-content">
                    <h4>Nouveaux rapports</h4>
                    <p><?php echo $nb_nouveaux_rapports; ?> nouveau(x) rapport(s) reçu(s) dans les 24h</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($nb_recommandations_non_traitees > 0): ?>
            <div class="notification">
                <div class="notification-icon">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div class="notification-content">
                    <h4>Recommandations à traiter</h4>
                    <p><?php echo $nb_recommandations_non_traitees; ?> recommandation(s) en attente de traitement</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Cartes de statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $nb_recommandations_recues; ?></h3>
                    <p>Recommandations reçues</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $nb_rapports_submis; ?></h3>
                    <p>Rapports soumis</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $nb_rapports_directeurs_recus; ?></h3>
                    <p>Rapports directeurs</p>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="quick-actions">
            <h2>Actions rapides</h2>
            <div class="actions-grid">

           <!-- SOUMMETRE UN RAPPORT-->

                        <!-- Bouton pour ouvrir la modale -->
        <div class="reports-submit-container">
            <button type="button" class="reports-btn reports-btn-submit" id="openSubmitModal">
            <i class="fas fa-upload"></i>
            <span>Soumettre un rapport</span>
            </button>
            </div>

            <?php
            // Traitement de la soumission du formulaire de la modale
            if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['titre'], $_POST['contenu'], $_POST['reponse_requise'])) {
                $titre = trim($_POST["titre"]);
                $contenu = trim($_POST["contenu"]);
                $recommandation_id = intval($_POST['reponse_requise']);
                $commissaire_id = $_SESSION["user_id"];

                if (!empty($titre) && !empty($contenu) && $recommandation_id > 0) {
                    // Vérifier que la recommandation est bien accessible à ce commissaire et non archivée
                    $stmt_check = $conn->prepare("SELECT 1 FROM recommandation_access ra JOIN recommandations r ON ra.recommandation_id = r.id WHERE ra.user_id = ? AND ra.recommandation_id = ? AND r.statut != 'archivee'");
                    $stmt_check->bind_param("ii", $commissaire_id, $recommandation_id);
                    $stmt_check->execute();
                    $stmt_check->store_result();
                    if ($stmt_check->num_rows > 0) {
                        $stmt_check->close();
                        // Insérer le rapport
                        $stmt = $conn->prepare("INSERT INTO rapports (titre, contenu, commissaire_id, recommandation_id, date_creation) VALUES (?, ?, ?, ?, NOW())");
                        $stmt->bind_param("ssii", $titre, $contenu, $commissaire_id, $recommandation_id);
                        if ($stmt->execute()) {
                            $stmt->close();
                            // Retirer la recommandation de la liste d'accès
                            $delete_access = $conn->prepare("DELETE FROM recommandation_access WHERE recommandation_id = ? AND user_id = ?");
                            $delete_access->bind_param("ii", $recommandation_id, $commissaire_id);
                            $delete_access->execute();
                            $delete_access->close();
                            header("Location: view_my_reports.php?success=" . urlencode("✅ Rapport soumis avec succès. La recommandation a été retirée."));
                            exit();
                        } else {
                            header("Location: view_my_reports.php?error=" . urlencode("❌ Erreur lors de la soumission."));
                            exit();
                        }
                    } else {
                        $stmt_check->close();
                        header("Location: view_my_reports.php?error=" . urlencode("❗ Recommandation invalide ou déjà utilisée."));
                        exit();
                    }
                } else {
                    header("Location: view_my_reports.php?error=" . urlencode("❗ Tous les champs sont obligatoires."));
                    exit();
                }
            }
            ?>

            <!-- Modale de soumission de rapport (formulaire intégré) -->
            <div id="submitModal" class="reports-modal">
                <div class="reports-modal-content">
                    <span class="reports-modal-close" id="closeSubmitModal">&times;</span>
                    <h3 class="reports-modal-title"><i class="fas fa-upload"></i> Soumettre un rapport</h3>
                    <?php
                    // Affichage des messages de succès/erreur si besoin
                    if (!empty($_GET['success'])) {
                        echo "<div class='message success'>" . htmlspecialchars($_GET['success']) . "</div>";
                    }
                    if (!empty($_GET['error'])) {
                        echo "<div class='message error'>" . htmlspecialchars($_GET['error']) . "</div>";
                    }

                    // Récupérer les recommandations pour ce commissaire (celles qui ne sont pas déjà utilisées)
                    $recommandations_modal = [];
                    $commissaire_id_modal = $_SESSION["user_id"];
                    $sql_modal = "
                        SELECT r.id, r.titre
                        FROM recommandations r
                        JOIN recommandation_access ra ON r.id = ra.recommandation_id
                        WHERE ra.user_id = ? AND r.statut != 'archivee'
                    ";
                    $stmt_modal = $conn->prepare($sql_modal);
                    $stmt_modal->bind_param("i", $commissaire_id_modal);
                    $stmt_modal->execute();
                    $result_modal = $stmt_modal->get_result();
                    while ($row = $result_modal->fetch_assoc()) {
                        $recommandations_modal[] = $row;
                    }
                    $stmt_modal->close();
                    ?>
                    <form method="post" action="">
                        <label for="titre">Titre du rapport :</label>
                        <input type="text" id="titre" name="titre" required>

                        <label for="contenu">Contenu :</label>
                        <textarea id="contenu" name="contenu" rows="6" required></textarea>

                        <label for="reponse_requise">Choisir la recommandation :</label>
                        <select name="reponse_requise" id="reponse_requise" required>
                            <option value="">-- Sélectionnez une recommandation --</option>
                            <?php foreach ($recommandations_modal as $rec): ?>
                                <option value="<?= $rec['id'] ?>"><?= htmlspecialchars($rec['titre']) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="reports-btn-submit-modal">
                            <i class="fas fa-paper-plane"></i> Soumettre
                        </button>
                    </form>
                    <?php // <-- Add this closing PHP tag to properly close the PHP block ?>
                </div>
            </div>

            <style>
            .reports-submit-container {
                display: flex;
                justify-content: flex-end;
                margin-bottom: 24px;
            }
            .reports-btn-submit {
                background: white;
                color: #002147;
                font-size: 1rem;
                font-weight: 600;
                padding: 1.5rem 1rem;
                border-radius: 6px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                box-shadow: 0 2px 8px rgba(30,136,229,0.08);
                transition: background 0.2s;
                border: none;
                cursor: pointer;
            }
            .reports-btn-submit:hover, .reports-btn-submit:focus {
                background: #b22222;
                color: #fff;
                text-decoration: none;
            }
            .reports-btn-submit i {
                font-size: 1.1em;
            }

            /* Modale */
            .reports-modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0; top: 0;
                width: 100%; height: 100%;
                overflow: auto;
                background: rgba(30, 136, 229, 0.15);
            }
            .reports-modal-content {
                background: #fff;
                margin: 60px auto;
                padding: 32px 28px 24px 28px;
                border-radius: 10px;
                max-width: 400px;
                box-shadow: 0 8px 32px rgba(30,136,229,0.18);
                position: relative;
                text-align: center;
            }
            .reports-modal-close {
                position: absolute;
                top: 14px; right: 18px;
                font-size: 1.6em;
                color: #888;
                cursor: pointer;
                transition: color 0.2s;
            }
            .reports-modal-close:hover {
                color: #1e88e5;
            }
            .reports-modal-title {
                margin-bottom: 18px;
                font-size: 1.2em;
                color: #b22222;
                font-weight: 600;
            }
            .reports-btn-submit-modal {
                background: #b22222;
                color: #fff;
                font-weight: 600;
                padding: 10px 22px;
                border-radius: 6px;
                border: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                cursor: pointer;
                transition: background 0.2s;
                margin-top: 10px;
            }
            .reports-btn-submit-modal:hover, .reports-btn-submit-modal:focus {
                background: #1565c0;
                color: #fff;
            }
            .reports-modal-content label {
                display: block;
                text-align: left;
                margin-bottom: 6px;
                font-weight: 500;
                color: #333;
            }
            .reports-modal-content input[type="text"],
            .reports-modal-content textarea,
            .reports-modal-content select {
                width: 100%;
                padding: 8px 10px;
                margin-bottom: 14px;
                border: 1px solid #cfd8dc;
                border-radius: 5px;
                font-size: 1em;
                background: #f7fafd;
            }
            .message.success {
                background: #e8f5e9;
                color: #388e3c;
                padding: 8px 12px;
                border-radius: 5px;
                margin-bottom: 10px;
                font-size: 0.97em;
            }
            .message.error {
                background: #ffebee;
                color: #c62828;
                padding: 8px 12px;
                border-radius: 5px;
                margin-bottom: 10px;
                font-size: 0.97em;
            }
            </style>

            <script>
            // Ouvrir la modale
            document.getElementById('openSubmitModal').onclick = function() {
                document.getElementById('submitModal').style.display = 'block';
            };
            // Fermer la modale
            document.getElementById('closeSubmitModal').onclick = function() {
                document.getElementById('submitModal').style.display = 'none';
            };
            // Fermer si clic en dehors
            window.onclick = function(event) {
                let modal = document.getElementById('submitModal');
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            };
            </script>



                <a href="../actions/view_my_reports.php" class="action-btn">
                    <i class="fas fa-eye"></i>
                    <span>Voir mes rapports</span>
                </a>
                <a href="../actions/view_recommendations.php" class="action-btn">
                    <i class="fas fa-sticky-note"></i>
                    <span>Voir les recommandations</span>
                </a>
                <a href="../actions/view_rapports_com_directeur.php" class="action-btn">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports des directeurs</span>
                </a>
            </div>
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
                if (e.key === 'Escape' && mobileMenu.classList.contains('active')) {
                    mobileMenu.classList.remove('active');
                    mobileMenuToggle.classList.remove('active');
                }
            });
        }
    });
    </script>
</body>
</html>