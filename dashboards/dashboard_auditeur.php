<?php  
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$allowed_roles = ['auditeur', 'dg'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$commissariat_nom = null;
$commissariat_id = null;
$user_id = $_SESSION['user_id'];

// 🔎 Commissariat de l'auditeur
$stmt = $conn->prepare("
    SELECT c.id, c.nom_commissariat 
    FROM auditeur_commissariat ac
    JOIN commissariats c ON c.id = ac.commissariat_id
    WHERE ac.auditeur_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $commissariat_id = $row['id'];
    $commissariat_nom = $row['nom_commissariat'];
}
$stmt->close();

// 🔍 Récupérer nom et prénom de l'utilisateur
$stmt = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($nom_user, $prenom_user);
$stmt->fetch();
$stmt->close();

// 🔔 Nombre de rapports délégués par d'autres auditeurs
$rapports_delegues_count = 0;
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM rapports r
    WHERE r.auditeur_delegue_id = ?
    AND r.id NOT IN (
        SELECT rapport_id FROM evaluations
    )
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($rapports_delegues_count);
$stmt->fetch();
$stmt->close();

// 🔔 Rapports non évalués de SON commissariat
$rapport_non_evalue = 0;
if ($commissariat_id) {
    $stmt = $conn->prepare("
        SELECT COUNT(r.id)
        FROM rapports r
        JOIN users u ON u.id = r.commissaire_id
        JOIN commissariats c ON c.user_id = u.id
        WHERE c.id = ?
        AND r.id NOT IN (
            SELECT rapport_id FROM evaluations
        )
        AND r.auditeur_delegue_id IS NULL
    ");
    $stmt->bind_param("i", $commissariat_id);
    $stmt->execute();
    $stmt->bind_result($rapport_non_evalue);
    $stmt->fetch();
    $stmt->close();
}

// 🔔 Tous les rapports non évalués (même nombre pour tous les auditeurs)
$total_rapports_non_evalues = 0;
$stmt = $conn->prepare("
    SELECT COUNT(r.id)
    FROM rapports r
    WHERE r.id NOT IN (
        SELECT rapport_id FROM evaluations
    )
");
$stmt->execute();
$stmt->bind_result($total_rapports_non_evalues);
$stmt->fetch();
$stmt->close();

// 📊 Statistiques globales
// Total de rapports reçus
$stmt = $conn->prepare("SELECT COUNT(*) FROM rapports");
$stmt->execute();
$stmt->bind_result($total_rapports);
$stmt->fetch();
$stmt->close();

// Rapports évalués par moi
$stmt = $conn->prepare("SELECT COUNT(*) FROM evaluations WHERE evalueur_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($total_evalues_par_moi);
$stmt->fetch();
$stmt->close();

// Rapports évalués par tous les auditeurs
$stmt = $conn->prepare("SELECT COUNT(DISTINCT rapport_id) FROM evaluations");
$stmt->execute();
$stmt->bind_result($total_evalues_tous);
$stmt->fetch();
$stmt->close();

// 🔄 Recommandations créées par moi
$stmt = $conn->prepare("SELECT COUNT(*) FROM recommandations WHERE auteur_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($recommandations_par_moi);
$stmt->fetch();
$stmt->close();

// 🔄 Recommandations créées par TOUS les auditeurs
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM recommandations r
    JOIN users u ON r.auteur_id = u.id
    WHERE u.role = 'auditeur'
");
$stmt->execute();
$stmt->bind_result($recommandations_par_auditeurs);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Auditeur / Directeur Général</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboardAuditeur.css">
   <style>

</style>

</head>
<body>

<!-- Sidebar Navigation -->
<div class="sidebar">
    <div class="sidebar-header" style="padding: 30px 0 20px 0; text-align: center; background: #fff; border-bottom: 1px solid #e0e0e0;">
        <a href="dashboard_auditeur.php" class="sidebar-logo" style="display: flex; flex-direction: column; align-items: center; text-decoration: none;">
            <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="width: 60px; height: 60px; object-fit: contain; margin-bottom: 10px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); background: #f9f9f9;">
            <span class="sidebar-logo-text" style="font-size: 1.25rem; font-weight: bold; color: #222;">
                Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
            </span>
        </a>
       
        </div>

        







    <ul class="sidebar-menu">
        <li>
            <a href="#" class="active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Tableau de bord</span>
            </a>
        </li>
<li>
    <a href="#" onclick="return false;">
        <i class="fas fa-edit"></i>
        <span>Gérer recommandations</span>
        <i class="fas fa-chevron-down" style="margin-left: auto;"></i>
    </a>
    <ul class="submenu">
        <li>
            <!-- Bouton pour ouvrir la modale -->
        <button id="openRecommandationModal" style="margin-top: 18px; background: #ffff; border: none; border-radius: 6px; padding: 2px 10px; font-size: 1rem; cursor: pointer;">
            <i class="fas fa-plus-circle"></i> Nouvelle recommandation
        </button>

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
    
        </li>
        <li>
            <a href="../actions/listes_recommendation.php">📋 Toutes recommandations</a>
        </li>
    </ul>
</li>
        <li>
                <a href="#" onclick="return false;">
        <i class="fas fa-edit"></i>
        <span>Rapports commissaires</span>
        <i class="fas fa-chevron-down" style="margin-left: auto;"></i>
    </a>
    <ul class="submenu">
        <li>
            <a href="../actions/evaluate_report.php">📥 Voir rapports des commissaires</a>
        </li>
        <li>
            <a href="../actions/see_evaluations.php">✅ Rapports déjà évalués</a>
        </li>
        <li>
            <a href="../actions/all_evaluated_reports.php">✅ Toutes rapports déjà évalués</a>
        </li>

    </ul>
</li>
        <li>
            <a href="../compte/mon_compte.php">
                <i class="fas fa-user"></i>
                <span>Mon compte</span>
            </a>
        </li>
        <li>
            <a href="../logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="top-bar">
        <a href="../compte/mon_compte.php">
            <i class="fas fa-user-circle"></i>
            <span><?= ucfirst($prenom_user) ?> <?= strtoupper($nom_user) ?></span>
        </a>
    </div>

    <div class="card">
        <h2>Bienvenue, <?= ucfirst($prenom_user) ?> <?= strtoupper($nom_user) ?></h2>
        
        <?php if ($commissariat_nom): ?>
            <p><strong>📍 Commissariat assigné :</strong> <?= htmlspecialchars($commissariat_nom); ?></p>
        <?php endif; ?>

        <?php if ($rapports_delegues_count > 0): ?>
            <div class="notification notification-delegue">
                <i class="fas fa-exchange-alt"></i> Vous avez <strong><?= $rapports_delegues_count; ?> rapport(s)</strong> délégué(s) par d'autres auditeurs
                <br><small>Note: Ces rapports sont inclus dans le total global des rapports non évalués</small>
            </div>
        <?php endif; ?>

        <?php if ($rapport_non_evalue > 0): ?>
            <div class="notification notification-warning">
                <i class="fas fa-bell"></i> Vous avez <strong><?= $rapport_non_evalue; ?> rapport(s)</strong> non évalué(s) du <strong><?= htmlspecialchars($commissariat_nom); ?></strong>.
                <br><small>Note: Ces rapports sont inclus dans le total global des rapports non évalués</small>
            </div>
        <?php endif; ?>

        <?php if ($total_rapports_non_evalues > 0): ?>
            <div class="notification notification-warning">
                <i class="fas fa-bell"></i> Total global: <strong><?= $total_rapports_non_evalues; ?> rapport(s)</strong> non évalué(s) dans l'ensemble des commissariats.
                <br><small>Note: Ce total inclut tous les rapports non évalués, y compris ceux délégués</small>
            </div>
        <?php endif; ?>

        <!--<h3>Actions rapides</h3>
        
        <a href="../gerer/gestion_recommandation.php" class="btn">
            <i class="fas fa-edit"></i>
            <span>Gérer des recommandations</span>
        </a>
        
        <a href="../actions/add_recommendation.php" class="btn">
            <i class="fas fa-plus"></i>
            <span>Créer des recommandations</span>
        </a>
        
        <a href="../actions/listes_recommendation.php" class="btn">
            <i class="fas fa-list"></i>
            <span>Toutes recommandations</span>
        </a>
        
        <a href="../gerer/gestion_rapport_commissaire.php" class="btn">
            <i class="fas fa-file-alt"></i>
            <span>Gérer rapports commissaires</span>
        </a> -->

        <hr class="divider">

        <h3>📊 Statistiques générales</h3>
        <ul class="stats-list">
            <li><strong>Total de rapports reçus :</strong> <?= $total_rapports; ?></li>
            <li><strong>Rapports évalués par vous :</strong> <?= $total_evalues_par_moi; ?></li>
            <li><strong>Rapports évalués par tous les auditeurs :</strong> <?= $total_evalues_tous; ?></li>
            <li><strong>Recommandations créées par vous :</strong> <?= $recommandations_par_moi; ?></li>
            <li><strong>Recommandations créées par tous les auditeurs :</strong> <?= $recommandations_par_auditeurs; ?></li>
        </ul>
    </div>
</div>

<script>
// Script pour gérer l'affichage des sous-menus
document.addEventListener('DOMContentLoaded', function() {
    const menuItems = document.querySelectorAll('.sidebar-menu > li');
    
    menuItems.forEach(item => {
        const submenu = item.querySelector('.submenu');
        if (submenu) {
            const mainLink = item.querySelector('a');
            
            mainLink.addEventListener('click', function(e) {
                // Empêche la navigation si on clique sur un élément avec sous-menu
                if (e.currentTarget.getAttribute('href') === '#') {
                    e.preventDefault();
                }
                
                // Ferme tous les autres sous-menus
                document.querySelectorAll('.submenu').forEach(sm => {
                    if (sm !== submenu) {
                        sm.classList.remove('active');
                    }
                });
                
                // Active/désactive le sous-menu courant
                submenu.classList.toggle('active');
            });
        }
    });
});
</script>

</body>
</html>