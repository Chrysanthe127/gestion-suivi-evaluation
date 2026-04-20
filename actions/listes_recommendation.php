<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérifier rôle ou commissariat contenant 'generale'
$allowed_roles = ['admin_generale', 'auditeur'];
$is_commissaire_generale = false;
$is_auditeur = ($_SESSION['role'] === 'auditeur');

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
            $nom_commissariat = strtolower($row_check['nom_commissariat']);
            $nom_commissariat = str_replace(['é','è','ê','ë'],'e', $nom_commissariat); // normaliser accents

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

// 🔑 Déterminer la page d'accueil selon rôle ou commissariat
if ($_SESSION['role'] === 'auditeur') {
    $home_page = "../dashboards/dashboard_auditeur.php";
} elseif ($is_commissaire_generale) {
    $home_page = "../dashboards/dashboard_commissaire_generale.php";
} else {
    $home_page = "../dashboards/dashboard_admin_generale.php"; // par défaut
}

// Requête : récupérer toutes les recommandations même sans destinataire
$sql = "
SELECT r.id, r.titre, r.contenu, r.date_creation, u.nom AS auteur_nom, u.prenom AS auteur_prenom,
       (SELECT COUNT(*) FROM recommandation_access ra WHERE ra.recommandation_id = r.id) AS nb_destinataires
FROM recommandations r
JOIN users u ON r.auteur_id = u.id
ORDER BY r.date_creation DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Toutes les recommandations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/listeRecommendations.css" rel="stylesheet">
    <script>
        function filterRecommendations() {
            const input = document.getElementById("searchInput").value.toLowerCase();
            const rows = document.querySelectorAll(".recommendations-table tbody tr");

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? "" : "none";
            });
        }
    </script>
</head>
<body>

<div class="container">
    <?php if ($is_commissaire_generale): ?>
        <!-- Menu visible uniquement par le commissaire générale -->
        <div class="menu-fixed">
            <div class="menu-content">
                <a href="../dashboards/dashboard_commissaire_generale.php" class="sidebar-logo" style="display: flex; align-items: center; gap: 12px; padding: 12px 0; text-decoration: none;">
                    <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="height: 42px; width: 42px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: #fff;">
                    <span class="sidebar-logo-text" style="font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 1.18rem; color: #222;">
                        Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
                    </span>
                </a>
                <a href="../actions/listes_recommendation.php" class="menu-btn active">
                    <i class="fas fa-list-check"></i> Recommandations
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn">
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
                <a href="../actions/listes_recommendation.php" class="menu-btn active">
                    <i class="fas fa-list-check"></i> Recommandations
                </a>
                <a href="../actions/evaluate_report.php" class="menu-btn">
                    <i class="fas fa-star"></i> Évaluer rapports
                </a>
                <a href="../actions/see_evaluations.php" class="menu-btn">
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
        <div class="top-bar">
            <div>
                <h1 class="page-title"><i class="fas fa-list-check"></i> Toutes les recommandations</h1>
            </div>
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Rechercher..." onkeyup="filterRecommendations()">
            </div>
        </div>

       <!-- <div class="top-bar">
            <div>
                <a href="<?php echo $home_page; ?>" class="btn btn-primary">
                    <i class="fas fa-home"></i> Accueil
                </a>
            </div>
        </div> -->




          <!--MODALE DE CREATION DE RECOMMANDATION-->

             <!-- Bouton pour ouvrir la modale -->
        <?php if ($is_auditeur): ?>
            <button id="openRecommandationModal" 
                style="
                display: flex;
                align-items: center;
                gap: 8px;
                margin-top: 18px;
                background: linear-gradient(90deg, #10b981 0%, #0d6efd 100%);
                color: #fff;
                border: none;
                border-radius: 8px;
                padding: 10px 22px;
                font-size: 1.08rem;
                font-family: 'Poppins', sans-serif;
                font-weight: 600;
                box-shadow: 0 2px 8px rgba(16,185,129,0.08);
                cursor: pointer;
                transition: background 0.2s, box-shadow 0.2s, transform 0.1s;
                "
                onmouseover="this.style.background='linear-gradient(90deg, #0d6efd 0%, #10b981 100%)'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 16px rgba(13,110,253,0.12)';"
                onmouseout="this.style.background='linear-gradient(90deg, #10b981 0%, #0d6efd 100%)'; this.style.transform='none'; this.style.boxShadow='0 2px 8px rgba(16,185,129,0.08)';"
            >
                <i class="fas fa-plus-circle" style="font-size: 1.25em;"></i> Nouvelle recommandation
            </button>
        <?php endif; ?>

        <!-- Modale de création de recommandation -->
        <div id="recommandationModal" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100vw; height:100vh; background:rgba(0,0,0,0.25); align-items:center; justify-content:center;">
        <div style="background:#fff; border-radius:12px; max-width:480px; width:95%; margin:auto; box-shadow:0 8px 32px rgba(0,0,0,0.18); padding:2rem 1.5rem; position:relative;">
            <button id="closeRecommandationModal" style="position:absolute; top:12px; right:16px; background:none; border:none; font-size:1.5rem; color:#888; cursor:pointer;">
            <i class="fas fa-times"></i>
            </button>
            <?php
            // Réutilisation du code PHP pour la logique de création de recommandation
            $success = '';
            $error = '';
            // Récupérer la liste des commissaires
            $commissaires = $conn->query("
            SELECT u.id, u.nom, u.prenom, u.role, c.nom_commissariat
            FROM users u
            LEFT JOIN commissariats c ON c.user_id = u.id
            WHERE u.role IN ('commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services', 'commissaire')
            ORDER BY u.nom ASC
            ");
            if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['modal_recommandation'])) {
            $titre = trim($_POST["titre"]);
            $contenu = trim($_POST["contenu"]);
            $auteur_id = $_SESSION["user_id"];
            $cibles = isset($_POST['cibles']) ? $_POST['cibles'] : [];
            // Vérifier si une recommandation identique existe déjà
            $stmt_check = $conn->prepare("SELECT COUNT(*) FROM recommandations WHERE titre = ? AND contenu = ? AND auteur_id = ?");
            $stmt_check->bind_param("ssi", $titre, $contenu, $auteur_id);
            $stmt_check->execute();
            $stmt_check->bind_result($count_exist);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count_exist > 0) {
                $error = "⚠️ Une recommandation identique a déjà été créée.";
            } elseif (!empty($titre) && !empty($contenu) && !empty($cibles)) {
                $stmt = $conn->prepare("INSERT INTO recommandations (titre, contenu, auteur_id, date_creation) VALUES (?, ?, ?, NOW())");
                $stmt->bind_param("ssi", $titre, $contenu, $auteur_id);
                if ($stmt->execute()) {
                $recommandation_id = $stmt->insert_id;
                $access_stmt = $conn->prepare("INSERT INTO recommandation_access (recommandation_id, user_id) VALUES (?, ?)");
                foreach ($cibles as $user_target_id) {
                    $access_stmt->bind_param("ii", $recommandation_id, $user_target_id);
                    $access_stmt->execute();
                }
                $access_stmt->close();
                $success = "✅ Recommandation ajoutée et assignée avec succès.";
                } else {
                $error = "❌ Erreur lors de l'ajout de la recommandation.";
                }
                $stmt->close();
            } else {
                $error = "⚠️ Veuillez remplir tous les champs et sélectionner au moins un commissaire.";
            }
            }
            ?>
            <?php if (!empty($error)): ?>
            <div style="background:#fee2e2; color:#ef4444; border-radius:6px; padding:10px 14px; margin-bottom:1rem; font-size:0.97rem;">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
            <div style="background:#d1fae5; color:#10b981; border-radius:6px; padding:10px 14px; margin-bottom:1rem; font-size:0.97rem;">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
            <?php endif; ?>
            <form method="post" action="" autocomplete="off">
            <input type="hidden" name="modal_recommandation" value="1">
            <div style="margin-bottom:1rem;">
                <label for="titre" style="font-weight:500; margin-bottom:0.3rem; display:block;">Titre</label>
                <input type="text" id="titre" name="titre" required style="width:100%; padding:8px 12px; border:1px solid #d1d5db; border-radius:6px;">
            </div>
            <div style="margin-bottom:1rem;">
                <label for="contenu" style="font-weight:500; margin-bottom:0.3rem; display:block;">Contenu</label>
                <textarea id="contenu" name="contenu" required style="width:100%; min-height:90px; padding:8px 12px; border:1px solid #d1d5db; border-radius:6px;"></textarea>
            </div>
            <div style="margin-bottom:1rem;">
                <label style="font-weight:500; margin-bottom:0.3rem; display:block;">Destinataires</label>
                <div style="margin-bottom:0.5rem;">
                <input type="checkbox" id="selectAllModal" onclick="toggleAllModal(this)">
                <label for="selectAllModal" style="font-size:0.97rem; cursor:pointer;">Sélectionner tous les commissaires</label>
                </div>
                <div style="max-height:160px; overflow-y:auto; border:1px solid #e5e7eb; border-radius:6px; background:#f3f4f6; padding:8px;">
                <?php if ($commissaires): while ($comm = $commissaires->fetch_assoc()): ?>
                    <div style="display:flex; align-items:center; margin-bottom:6px;">
                    <input type="checkbox" id="comm_modal_<?= $comm['id'] ?>" name="cibles[]" value="<?= $comm['id'] ?>">
                    <label for="comm_modal_<?= $comm['id'] ?>" style="margin-left:8px; cursor:pointer;">
                        <?= htmlspecialchars($comm['prenom'].' '.$comm['nom']) ?>
                        <small style="display:block; color:#6b7280; font-size:0.8em;">
                        <?= htmlspecialchars($comm['nom_commissariat'] ?? 'Pas de commissariat attribué') ?>
                        </small>
                    </label>
                    </div>
                <?php endwhile; endif; ?>
                </div>
            </div>
            <button type="submit" style="width:100%; background:#10b981; color:#fff; font-weight:600; border:none; border-radius:6px; padding:10px 0; font-size:1.08rem; cursor:pointer;">
                <i class="fas fa-paper-plane"></i> Envoyer la recommandation
            </button>
            </form>
        </div>
        </div>
        <script>
        // Ouvrir la modale
        document.getElementById('openRecommandationModal').onclick = function() {
            document.getElementById('recommandationModal').style.display = 'flex';
        };
        // Fermer la modale
        document.getElementById('closeRecommandationModal').onclick = function() {
            document.getElementById('recommandationModal').style.display = 'none';
        };
        // Fermer la modale si on clique en dehors du contenu
        document.getElementById('recommandationModal').onclick = function(e) {
            if (e.target === this) this.style.display = 'none';
        };
        // Sélectionner tous les commissaires dans la modale
        function toggleAllModal(source) {
            const checkboxes = document.querySelectorAll('#recommandationModal input[type="checkbox"][name="cibles[]"]');
            checkboxes.forEach(cb => { cb.checked = source.checked; });
        }
        // Afficher la modale automatiquement si une recommandation existe déjà (message d'erreur)
        <?php if (!empty($error)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('recommandationModal').style.display = 'flex';
        });
        <?php endif; ?>
        // Afficher la modale automatiquement si succès (optionnel, à commenter si non voulu)
        <?php if (!empty($success)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('recommandationModal').style.display = 'flex';
        });
        <?php endif; ?>
        </script>
    

        <div class="table-container">
            <?php if ($result->num_rows > 0): ?>
                <table class="recommendations-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Titre & Auteur</th>
                            <th style="width: 35%;">Contenu</th>
                            <th style="width: 15%;">Date</th>
                            <th style="width: 15%;">Destinataires</th>
                            <th style="width: 10%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="reco-title"><?php echo htmlspecialchars($row['titre']); ?></div>
                                    <div class="reco-meta">
                                        <span class="reco-meta-item">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars($row['auteur_prenom'] . " " . htmlspecialchars($row['auteur_nom'])); ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="reco-content"><?php echo nl2br(htmlspecialchars(mb_strimwidth($row['contenu'], 0, 150, '...'))); ?></div>
                                </td>
                                <td>
                                    <div class="reco-meta">
                                        <span class="reco-meta-item">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('d/m/Y', strtotime($row['date_creation'])); ?>
                                        </span>
                                        <span class="reco-meta-item">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('H:i', strtotime($row['date_creation'])); ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="reco-meta">
                                        <span class="reco-meta-item">
                                            <i class="fas fa-users"></i>
                                            <?php if ($row['nb_destinataires'] > 0): ?>
                                                <?php echo $row['nb_destinataires']; ?> destinataire(s)
                                            <?php else: ?>
                                                <span class="no-destinataires">Aucun destinataire</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view_recommendation_detail.php?id=<?php echo $row['id']; ?>" class="action-btn view-btn">
                                            <i class="fas fa-eye"></i> 
                                        </a>
                                        <?php if ($is_commissaire_generale): ?>
                                            <a href="comment_recommendation.php?id=<?php echo $row['id']; ?>" class="action-btn comment-btn">
                                                <i class="fas fa-comment"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="edit_recommendation.php?id=<?php echo $row['id']; ?>" class="action-btn edit-btn">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete_recommendation.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette recommandation ?');" class="action-btn delete-btn">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Aucune recommandation trouvée</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>