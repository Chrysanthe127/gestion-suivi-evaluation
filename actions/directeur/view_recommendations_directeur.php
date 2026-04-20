<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
require_login();

// ✅ Vérifier si l'utilisateur est un directeur
$user_id = $_SESSION['user_id'];
if ($_SESSION['role'] !== 'directeur') {
    header("Location: ../login.php");
    exit();
}

// ✅ Récupérer le commissariat du directeur connecté via commissariat_directeur
$stmt_commissariat = $conn->prepare("
    SELECT c.id AS commissariat_id, c.nom_commissariat
    FROM commissariat_directeur cd
    JOIN commissariats c ON cd.commissariat_id = c.id
    WHERE cd.directeur_id = ?
");
$stmt_commissariat->bind_param("i", $user_id);
$stmt_commissariat->execute();
$result_commissariat = $stmt_commissariat->get_result();
$commissariat = $result_commissariat->fetch_assoc();
$stmt_commissariat->close();

if (!$commissariat) {
    echo "⚠️ Aucun commissariat lié à ce directeur.";
    exit();
}

$commissariat_id = $commissariat['commissariat_id'];

// ✅ Récupérer la direction du directeur connecté
$stmt_directions = $conn->prepare("
    SELECT d.id AS direction_id, d.nom_direction
    FROM directions d
    WHERE d.responsable_id = ?
");
$stmt_directions->bind_param("i", $user_id);
$stmt_directions->execute();
$result_directions = $stmt_directions->get_result();

$directions_ids = [];
while ($row = $result_directions->fetch_assoc()) {
    $directions_ids[] = $row['direction_id'];
}
$stmt_directions->close();

if (empty($directions_ids)) {
    echo "⚠️ Aucune direction assignée à ce directeur.";
    exit();
}

// ✅ Récupérer les recommandations
$placeholders = implode(',', array_fill(0, count($directions_ids), '?'));

$query = "
    SELECT rd.id, r.titre, r.contenu, r.date_creation,
           u.nom AS nom_commissaire, u.prenom AS prenom_commissaire,
           d.nom_direction
    FROM recommandation_direction rd
    JOIN recommandations r ON rd.recommandation_id = r.id
    JOIN users u ON rd.commissaire_id = u.id
    JOIN directions d ON rd.direction_id = d.id
    JOIN commissariat_directeur cd ON cd.directeur_id = ?
    WHERE rd.direction_id IN ($placeholders)
      AND cd.commissariat_id = ?
    ORDER BY rd.id DESC
";

$stmt_recs = $conn->prepare($query);
$types = str_repeat('i', count($directions_ids) + 2);
$params = array_merge([$user_id], $directions_ids, [$commissariat_id]);
$stmt_recs->bind_param($types, ...$params);
$stmt_recs->execute();
$result_recs = $stmt_recs->get_result();

// Compter les recommandations et rapports pour les badges
$recs_count = $result_recs->num_rows;
$rapports_count = 0; // À adapter selon votre structure

// Filtrage côté serveur
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search !== '') {
    // Fermer le précédent statement
    $stmt_recs->close();

    $search_like = '%' . $search . '%';
    $query = "
        SELECT rd.id, r.titre, r.contenu, r.date_creation,
               u.nom AS nom_commissaire, u.prenom AS prenom_commissaire,
               d.nom_direction
        FROM recommandation_direction rd
        JOIN recommandations r ON rd.recommandation_id = r.id
        JOIN users u ON rd.commissaire_id = u.id
        JOIN directions d ON rd.direction_id = d.id
        JOIN commissariat_directeur cd ON cd.directeur_id = ?
        WHERE rd.direction_id IN ($placeholders)
          AND cd.commissariat_id = ?
          AND (
              r.titre LIKE ?
              OR u.nom LIKE ?
              OR u.prenom LIKE ?
              OR d.nom_direction LIKE ?
          )
        ORDER BY rd.id DESC
    ";
    $types = str_repeat('i', count($directions_ids) + 2) . 'ssss';
    $params = array_merge([$user_id], $directions_ids, [$commissariat_id, $search_like, $search_like, $search_like, $search_like]);
    $stmt_recs = $conn->prepare($query);
    $stmt_recs->bind_param($types, ...$params);
    $stmt_recs->execute();
    $result_recs = $stmt_recs->get_result();
    $recs_count = $result_recs->num_rows;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>📋 Recommandations reçues - Directeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d5;
            --secondary: #3f37c9;
            --success: #10b981;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #4895ef;
            --light: #f8f9fa;
            --dark: #212529;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --shadow-sm: 0 1px 2px 0 rgba(0,0,0,0.05);
            --shadow: 0 1px 3px 0 rgba(0,0,0,0.1), 0 1px 2px 0 rgba(0,0,0,0.06);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            --rounded: 0.375rem;
            --rounded-lg: 0.5rem;
            --rounded-xl: 0.75rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: var(--gray-800);
            line-height: 1.6;
        }

        /* Navigation Bar */
        .top-navbar {
            background: white;
            border-bottom: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            color: var(--gray-600);
            padding: 0.75rem 1rem;
            border-radius: var(--rounded);
            transition: all 0.2s;
            position: relative;
        }

        .nav-link:hover {
            background-color: var(--gray-100);
            color: var(--primary);
        }

        .nav-link.active {
            background-color: var(--primary);
            color: white;
        }

        .nav-badge {
            background-color: var(--danger);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            min-width: 1.25rem;
            text-align: center;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-name {
            font-weight: 500;
            color: var(--gray-700);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background-color: var(--gray-100);
            color: var(--gray-700);
            text-decoration: none;
            border-radius: var(--rounded);
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background-color: var(--danger);
            color: white;
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .content-header {
            margin-bottom: 2rem;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background-color: var(--gray-100);
            color: var(--gray-700);
            text-decoration: none;
            border-radius: var(--rounded);
            margin-bottom: 1rem;
            transition: all 0.2s;
        }

        .back-button:hover {
            background-color: var(--gray-200);
        }

        .content-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .subtitle {
            color: var(--gray-600);
            font-size: 1.1rem;
        }

        /* Recommendations */
        .recommendations-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .recommendation-card {
            background: white;
            border-radius: var(--rounded-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
            transition: all 0.2s;
        }

        .recommendation-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .card-header h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-900);
            flex: 1;
        }

        .date-badge {
            background-color: var(--gray-100);
            color: var(--gray-600);
            padding: 0.25rem 0.75rem;
            border-radius: var(--rounded);
            font-size: 0.875rem;
            font-weight: 500;
        }

        .card-meta {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-600);
            font-size: 0.875rem;
        }

        .meta-item i {
            color: var(--gray-400);
        }

        .card-content {
            color: var(--gray-700);
            line-height: 1.6;
        }

        .card-content p {
            margin-bottom: 0;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            background: white;
            border-radius: var(--rounded-lg);
            border: 2px dashed var(--gray-300);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--gray-400);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: var(--gray-600);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .empty-state p {
            color: var(--gray-500);
        }

        /* Modal Styles */
        .modal-detail {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(33,37,41,0.25);
            z-index: 9999;
            align-items: flex-start;
            justify-content: center;
            overflow: auto;
            padding-top: 2rem;
        }

        .modal-content {
            background: #fff;
            border-radius: 0.75rem;
            max-width: 600px;
            width: 90%;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(67,97,238,0.15);
            position: relative;
            margin-top: 2rem;
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #888;
            cursor: pointer;
            z-index: 10;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 1.5rem;
            padding-right: 2rem;
        }

        .modal-meta {
            margin-bottom: 1.5rem;
            color: var(--gray-600);
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .modal-body {
            color: var(--gray-800);
            font-size: 1.05rem;
            line-height: 1.6;
        }

        .modal-body p {
            margin-bottom: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                height: auto;
                padding: 1rem;
                gap: 1rem;
            }
            
            .nav-menu {
                flex-direction: column;
                gap: 0.5rem;
                width: 100%;
            }
            
            .nav-link {
                width: 100%;
                justify-content: center;
            }
            
            .nav-user {
                width: 100%;
                justify-content: center;
            }
            
            .card-header {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .card-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .modal-content {
                width: 95%;
                padding: 1.5rem;
                margin-top: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Menu en haut -->
    <nav class="top-navbar">
        <div class="nav-container">
            <div class="nav-menu">
                <a href="../../dashboards/dashboard_directeur.php" class="nav-logo" style="display: flex; align-items: center; gap: 14px; padding: 0 0.5rem 0 0; text-decoration: none;">
                    <img src="../../assets/obr.png" alt="Logo OBR" style="height: 48px; width: 48px; border-radius: 10px; box-shadow: 0 2px 10px rgba(67,97,238,0.10); background: #fff; border: 2px solid white;">
                    <span style="font-family: 'Poppins', 'Inter', sans-serif; font-weight: 700; font-size: 1.25rem; color: #222; letter-spacing: 0.5px;">
                        Gestion <span style="color: #4361ee;">Suivi</span> <span style="color: #10b981;">OBR</span>
                    </span>
                </a>
                <a href="view_recommendations_directeur.php" class="nav-link active">
                    <i class="fas fa-thumbtack"></i>
                    <span>Recommandations</span>
                    <?php if ($recs_count > 0): ?>
                        <span class="nav-badge"><?= $recs_count ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="view_rapport_dir.php" class="nav-link">
                    <i class="fas fa-folder-open"></i>
                    <span>Rapports soumis</span>
                    <?php if ($rapports_count > 0): ?>
                        <span class="nav-badge"><?= $rapports_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
            
            <div class="nav-user">
                <a href="../../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <main class="main-content">
        <div class="content-header">
            <h1>📋 Recommandations reçues</h1>
            <p class="subtitle">Commissariat: <?php echo htmlspecialchars($commissariat['nom_commissariat']); ?></p>
        </div>

        <!-- Zone de recherche -->
        <form method="get" style="margin-bottom: 2rem; display: flex; gap: 1rem; align-items: center;">
            <input
                type="text"
                name="search"
                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                placeholder="Rechercher par titre, commissaire ou direction..."
                style="flex:1; padding: 0.75rem 1rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 1rem;"
            >
            <button
                type="submit"
                style="padding: 0.75rem 1.5rem; background: var(--primary); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; transition: background 0.2s;"
            >
                <i class="fas fa-search"></i> Rechercher
            </button>
        </form>

        <div class="recommendations-container">
            <?php if ($result_recs->num_rows > 0): ?>
                <?php while ($rec = $result_recs->fetch_assoc()): ?>
                    <div class="recommendation-card">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($rec['titre']); ?></h3>
                            <span class="date-badge">
                                <?php echo date("d/m/Y", strtotime($rec['date_creation'])); ?>
                            </span>
                        </div>
                        
                        <div class="card-meta">
                            <div class="meta-item">
                                <i class="fas fa-user"></i>
                                <span><?php echo htmlspecialchars($rec['nom_commissaire'] . ' ' . $rec['prenom_commissaire']); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-building"></i>
                                <span><?php echo htmlspecialchars($rec['nom_direction']); ?></span>
                            </div>
                        </div>
                        
                        <div class="card-content" style="max-height: 150px; overflow-y: auto; margin-top: 1rem;">
                           <!-- <p><?php echo nl2br(htmlspecialchars($rec['contenu'])); ?></p> -->
                            
                            <!-- Bouton pour ouvrir le modal -->
                            <button type="button"
                                onclick="openModal(<?= $rec['id'] ?>)"
                                style="margin-top: 1rem; background: var(--info); color: #fff; border: none; border-radius: 0.5rem; padding: 0.5rem 1.25rem; font-weight: 500; cursor: pointer; transition: background 0.2s;">
                                <i class="fas fa-eye"></i> Voir détails
                            </button>
                        </div>
                    </div>
                    
                    <!-- Modal de détails -->
                    <div id="modal-<?= $rec['id'] ?>" class="modal-detail">
                        <div class="modal-content">
                            <button class="modal-close" onclick="closeModal(<?= $rec['id'] ?>)">
                                <i class="fas fa-times"></i>
                            </button>
                            <h2 class="modal-title"><?= htmlspecialchars($rec['titre']) ?></h2>
                            <div class="modal-meta">
                                <strong>Commissaire :</strong> <?= htmlspecialchars($rec['nom_commissaire'] . ' ' . $rec['prenom_commissaire']) ?><br>
                                <strong>Direction :</strong> <?= htmlspecialchars($rec['nom_direction']) ?><br>
                                <strong>Date :</strong> <?= date("d/m/Y", strtotime($rec['date_creation'])) ?>
                            </div>
                            <div class="modal-body">
                                <strong>Contenu :</strong>
                                <p><?= nl2br(htmlspecialchars($rec['contenu'])) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucune recommandation reçue</h3>
                    <p>Vous n'avez aucune recommandation pour vos directions actuellement.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function openModal(id) {
            var modal = document.getElementById('modal-' + id);
            modal.style.display = 'flex';
            
            // Scroll vers le haut de la page pour voir le modal
            window.scrollTo({top: 0, behavior: 'smooth'});
            
            // Empêcher le défilement du body quand le modal est ouvert
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(id) {
            var modal = document.getElementById('modal-' + id);
            modal.style.display = 'none';
            
            // Réactiver le défilement du body
            document.body.style.overflow = 'auto';
        }
        
        // Fermer le modal si on clique en dehors du contenu
        document.addEventListener('click', function(e) {
            document.querySelectorAll('.modal-detail').forEach(function(modal) {
                if (modal.style.display === 'flex' && !modal.querySelector('.modal-content').contains(e.target) && !e.target.closest('button[onclick^="openModal"]')) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        });
        
        // Fermer avec la touche Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-detail').forEach(function(modal) {
                    if (modal.style.display === 'flex') {
                        modal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                    }
                });
            }
        });
    </script>
</body>
</html>