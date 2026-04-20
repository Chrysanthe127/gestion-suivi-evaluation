<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Vérifier si le fichier historique existe avant de l'inclure
$historique_file = '/historique.php';
if (file_exists($historique_file)) {
    require_once $historique_file;
} else {
    // Fonction de fallback si le fichier n'existe pas
    function log_action($action, $user_id, $table_affectee = null, $id_entite = null, $anciennes_valeurs = null, $nouvelles_valeurs = null, $statut = 'succès', $details_erreur = null) {
        error_log("Fallback log: $action by user $user_id - $statut");
        return true;
    }
}

require_login();

// Vérifier que seul l'admin général peut accéder à cette page
if ($_SESSION['role'] !== 'admin_generale') {
    // Utilisation sécurisée de log_action avec vérification d'existence
    if (function_exists('log_action')) {
        log_action('TENTATIVE_ACCES_NON_AUTORISE', $_SESSION['user_id'], 'history_logs', null, null, 'échec', 'Tentative d\'accès non autorisée à l\'historique');
    }
    header('Location: ../dashboards/dashboard_admin_generale.php?error=Accès+non+autorisé');
    exit();
}

// Enregistrer l'accès à la page d'historique (avec vérification)
if (function_exists('log_action')) {
    log_action('CONSULTATION_HISTORIQUE', $_SESSION['user_id'], 'history_logs', null, null, 'succès', 'Consultation du journal des activités');
}

// [Le reste du code reste inchangé...]
// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 50;
$offset = ($page - 1) * $limit;

// Filtres
$filter_user = isset($_GET['filter_user']) ? intval($_GET['filter_user']) : null;
$filter_action = isset($_GET['filter_action']) ? sanitize($_GET['filter_action']) : '';
$filter_table = isset($_GET['filter_table']) ? sanitize($_GET['filter_table']) : '';
$filter_date_start = isset($_GET['date_start']) ? sanitize($_GET['date_start']) : '';
$filter_date_end = isset($_GET['date_end']) ? sanitize($_GET['date_end']) : '';
$filter_status = isset($_GET['filter_status']) ? sanitize($_GET['filter_status']) : '';

// Construire la requête SQL avec filtres
$sql = "SELECT SQL_CALC_FOUND_ROWS 
               h.*, 
               u.username, 
               u.nom, 
               u.prenom,
               u.role
        FROM historique h 
        LEFT JOIN users u ON h.user_id = u.id 
        WHERE 1=1";

$params = [];
$types = '';

// Appliquer les filtres
if ($filter_user) {
    $sql .= " AND h.user_id = ?";
    $params[] = $filter_user;
    $types .= 'i';
}

if (!empty($filter_action)) {
    $sql .= " AND h.action = ?";
    $params[] = $filter_action;
    $types .= 's';
}

if (!empty($filter_table)) {
    $sql .= " AND h.table_affectee = ?";
    $params[] = $filter_table;
    $types .= 's';
}

if (!empty($filter_date_start)) {
    $sql .= " AND DATE(h.date_action) >= ?";
    $params[] = $filter_date_start;
    $types .= 's';
}

if (!empty($filter_date_end)) {
    $sql .= " AND DATE(h.date_action) <= ?";
    $params[] = $filter_date_end;
    $types .= 's';
}

if (!empty($filter_status)) {
    $sql .= " AND h.statut = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$sql .= " ORDER BY h.date_action DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Exécuter la requête
try {
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Récupérer le nombre total de résultats
    $total_result = $conn->query("SELECT FOUND_ROWS()")->fetch_row()[0];
    $total_pages = ceil($total_result / $limit);
    
} catch (Exception $e) {
    error_log("Erreur lors de la récupération de l'historique: " . $e->getMessage());
    $history = [];
    $total_pages = 1;
    $total_result = 0;
}

// Récupérer la liste des utilisateurs pour le filtre
$users = [];
try {
    $user_stmt = $conn->prepare("SELECT id, username, nom, prenom FROM users ORDER BY nom, prenom");
    $user_stmt->execute();
    $users = $user_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log("Erreur lors de la récupération des utilisateurs: " . $e->getMessage());
}

// Récupérer la liste des tables uniques
$tables = [];
try {
    $table_stmt = $conn->prepare("SELECT DISTINCT table_affectee FROM historique ORDER BY table_affectee");
    $table_stmt->execute();
    $tables = $table_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log("Erreur lors de la récupération des tables: " . $e->getMessage());
}

// Récupérer la liste des actions uniques
$actions = [];
try {
    $action_stmt = $conn->prepare("SELECT DISTINCT action FROM historique ORDER BY action");
    $action_stmt->execute();
    $actions = $action_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log("Erreur lors de la récupération des actions: " . $e->getMessage());
}

// Récupérer la liste des statuts uniques
$statuses = [];
try {
    $status_stmt = $conn->prepare("SELECT DISTINCT statut FROM historique ORDER BY statut");
    $status_stmt->execute();
    $statuses = $status_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log("Erreur lors de la récupération des statuts: " . $e->getMessage());
}

// Fermer la connexion
$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal des Activités | Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="../css/history_logs.css" rel="stylesheet">
    <style>
        /* [Le CSS reste exactement le même que précédemment] */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 1800px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        
        /* ... [Tout le CSS précédent] ... */
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-history"></i> Journal des Activités</h1>
            <div class="header-actions">
                <a href="../dashboards/dashboard_admin_generale.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="export_history.php?<?= http_build_query($_GET) ?>" class="btn btn-success" id="export-btn">
                    <i class="fas fa-file-export"></i> Exporter
                </a>
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>

        <!-- Résumé des filtres -->
        <?php if ($filter_user || $filter_action || $filter_table || $filter_date_start || $filter_date_end || $filter_status): ?>
        <div class="filter-summary">
            <div class="filter-summary-content">
                <strong>Filtres appliqués:</strong>
                <?php if ($filter_user): ?>
                    <span class="filter-tag">
                        <i class="fas fa-user"></i> Utilisateur: <?= htmlspecialchars($users[array_search($filter_user, array_column($users, 'id'))]['username'] ?? $filter_user) ?>
                    </span>
                <?php endif; ?>
                <?php if ($filter_action): ?>
                    <span class="filter-tag">
                        <i class="fas fa-bolt"></i> Action: <?= htmlspecialchars($filter_action) ?>
                    </span>
                <?php endif; ?>
                <?php if ($filter_table): ?>
                    <span class="filter-tag">
                        <i class="fas fa-table"></i> Table: <?= htmlspecialchars($filter_table) ?>
                    </span>
                <?php endif; ?>
                <?php if ($filter_status): ?>
                    <span class="filter-tag">
                        <i class="fas fa-<?= $filter_status === 'succès' ? 'check-circle' : ($filter_status === 'échec' ? 'times-circle' : 'exclamation-circle') ?>"></i>
                        Statut: <?= htmlspecialchars($filter_status) ?>
                    </span>
                <?php endif; ?>
                <?php if ($filter_date_start || $filter_date_end): ?>
                    <span class="filter-tag">
                        <i class="fas fa-calendar"></i> Période: 
                        <?= $filter_date_start ? htmlspecialchars($filter_date_start) : 'Début' ?> 
                        - 
                        <?= $filter_date_end ? htmlspecialchars($filter_date_end) : 'Fin' ?>
                    </span>
                <?php endif; ?>
            </div>
            <span class="pagination-info">
                <?= $total_result ?> résultat<?= $total_result !== 1 ? 's' : '' ?>
            </span>
        </div>
        <?php endif; ?>

        <!-- Filtres -->
        <div class="filters">
            <h3><i class="fas fa-filter"></i> Filtres de recherche</h3>
            <form method="GET" action="" id="filter-form">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="filter_user">Utilisateur</label>
                        <select id="filter_user" name="filter_user">
                            <option value="">Tous les utilisateurs</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= $user['id'] ?>" <?= $filter_user == $user['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user['nom'] . ' ' . $user['prenom'] . ' (' . $user['username'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_action">Action</label>
                        <select id="filter_action" name="filter_action">
                            <option value="">Toutes les actions</option>
                            <?php foreach ($actions as $action): ?>
                                <option value="<?= $action['action'] ?>" <?= $filter_action == $action['action'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($action['action']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_table">Table concernée</label>
                        <select id="filter_table" name="filter_table">
                            <option value="">Toutes les tables</option>
                            <?php foreach ($tables as $table): ?>
                                <option value="<?= $table['table_affectee'] ?>" <?= $filter_table == $table['table_affectee'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($table['table_affectee']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_status">Statut</label>
                        <select id="filter_status" name="filter_status">
                            <option value="">Tous les statuts</option>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?= $status['statut'] ?>" <?= $filter_status == $status['statut'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($status['statut'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date_start">Date début</label>
                        <input type="date" id="date_start" name="date_start" value="<?= $filter_date_start ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="date_end">Date fin</label>
                        <input type="date" id="date_end" name="date_end" value="<?= $filter_date_end ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="limit">Résultats par page</label>
                        <select id="limit" name="limit" onchange="this.form.submit()">
                            <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                            <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                            <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                            <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Appliquer les filtres
                    </button>
                    <a href="history_logs.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Réinitialiser
                    </a>
                    <button type="button" class="btn btn-success" onclick="exportHistory()">
                        <i class="fas fa-download"></i> Exporter
                    </button>
                </div>
            </form>
        </div>

        <!-- Tableau des logs -->
        <div class="table-container">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date/Heure</th>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Action</th>
                        <th>Table</th>
                        <th>ID Entité</th>
                        <th>Détails</th>
                        <th>Statut</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($history)): ?>
                        <?php foreach ($history as $log): ?>
                            <tr class="status-<?= $log['statut'] ?>">
                                <td>
                                    <div class="tooltip" data-tooltip="<?= date('d/m/Y H:i:s', strtotime($log['date_action'])) ?>">
                                        <?= date('d/m/Y', strtotime($log['date_action'])) ?><br>
                                        <small><?= date('H:i:s', strtotime($log['date_action'])) ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?= htmlspecialchars($log['nom'] . ' ' . $log['prenom']) ?><br>
                                    <small style="color: #6c757d;">@<?= htmlspecialchars($log['username']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($log['role']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $log['statut'] ?>">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($log['table_affectee']) ?></td>
                                <td><?= $log['id_entite'] ? '#' . $log['id_entite'] : 'N/A' ?></td>
                                <td>
                                    <div class="details-content">
                                        <?php 
                                        // Essayer de parser les valeurs JSON
                                        $old_values = $log['anciennes_valeurs'];
                                        $new_values = $log['nouvelles_valeurs'];
                                        
                                        if ($old_values && json_decode($old_values)) {
                                            echo '<strong>Ancien:</strong>';
                                            echo '<pre>' . json_encode(json_decode($old_values, true), JSON_PRETTY_PRINT) . '</pre>';
                                        } elseif ($old_values) {
                                            echo '<strong>Ancien:</strong> ' . htmlspecialchars(substr($old_values, 0, 200));
                                            if (strlen($old_values) > 200) echo '...';
                                        }
                                        
                                        if ($new_values && json_decode($new_values)) {
                                            echo '<strong>Nouveau:</strong>';
                                            echo '<pre>' . json_encode(json_decode($new_values, true), JSON_PRETTY_PRINT) . '</pre>';
                                        } elseif ($new_values) {
                                            echo '<strong>Nouveau:</strong> ' . htmlspecialchars(substr($new_values, 0, 200));
                                            if (strlen($new_values) > 200) echo '...';
                                        }
                                        
                                        if ($log['details_erreur']) {
                                            echo '<strong>Erreur:</strong> ' . htmlspecialchars($log['details_erreur']);
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $log['statut'] ?>">
                                        <i class="fas fa-<?= $log['statut'] === 'succès' ? 'check-circle' : ($log['statut'] === 'échec' ? 'times-circle' : 'exclamation-circle') ?>"></i>
                                        <?= htmlspecialchars($log['statut']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($log['ip_address']) ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 50px; color: #adb5bd; margin-bottom: 15px;"></i>
                                <h3 style="color: #6c757d;">Aucun log trouvé</h3>
                                <p style="color: #6c757d;">Aucune activité ne correspond à vos critères de recherche.</p>
                                <?php if ($filter_user || $filter_action || $filter_table || $filter_date_start || $filter_date_end): ?>
                                    <a href="history_logs.php" class="btn btn-primary" style="margin-top: 15px;">
                                        <i class="fas fa-times"></i> Réinitialiser les filtres
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <div class="pagination-controls">
                    <?php if ($page > 1): ?>
                        <a href="?page=1&<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pagination-btn" title="Première page">
                            <i class="fas fa-fast-backward"></i>
                        </a>
                        <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="pagination-btn" title="Page précédente">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    <?php else: ?>
                        <span class="pagination-btn disabled"><i class="fas fa-fast-backward"></i></span>
                        <span class="pagination-btn disabled"><i class="fas fa-chevron-left"></i> Précédent</span>
                    <?php endif; ?>
                    
                    <?php
                    // Afficher un sous-ensemble de pages autour de la page courante
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $start_page + 4);
                    $start_page = max(1, $end_page - 4);
                    
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <a href="?page=<?= $i ?>&<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="pagination-btn <?= $i == $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="pagination-btn" title="Page suivante">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="?page=<?= $total_pages ?>&<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pagination-btn" title="Dernière page">
                            <i class="fas fa-fast-forward"></i>
                        </a>
                    <?php else: ?>
                        <span class="pagination-btn disabled">Suivant <i class="fas fa-chevron-right"></i></span>
                        <span class="pagination-btn disabled"><i class="fas fa-fast-forward"></i></span>
                    <?php endif; ?>
                </div>
                
                <div class="pagination-info">
                    Page <?= $page ?> sur <?= $total_pages ?> • 
                    <?= $total_result ?> résultat<?= $total_result !== 1 ? 's' : '' ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Fonction pour exporter l'historique
        function exportHistory() {
            if (confirm('Voulez-vous exporter l\'historique avec les filtres actuels ?')) {
                window.location.href = 'export_history.php?' + new URLSearchParams(window.location.search).toString();
            }
        }
        
        // Confirmation avant export
        document.getElementById('export-btn')?.addEventListener('click', function(e) {
            if (!confirm('Voulez-vous exporter l\'historique avec les filtres actuels ?')) {
                e.preventDefault();
            }
        });
        
        // Auto-submit des filtres quand les dates changent
        document.getElementById('date_start')?.addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });
        
        document.getElementById('date_end')?.addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });
        
        // Chargement des indicateurs
        document.getElementById('filter-form')?.addEventListener('submit', function() {
            document.body.style.cursor = 'wait';
        });
        
        // Raccourci clavier: Ctrl+F pour focus sur les filtres
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.querySelector('.filters input, .filters select')?.focus();
            }
        });
    </script>
</body>
</html>