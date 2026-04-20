<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Vérification des droits d'accès (seul l'admin peut voir l'historique complet)
if ($_SESSION['role'] !== 'admin_generale') {
    header('Location: ../unauthorized.php');
    exit();
}

// Pagination
$per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Filtres
$filters = [];
$where = '';
$params = [];
$types = '';

if (isset($_GET['user_id']) && !empty($_GET['user_id'])) {
    $filters[] = 'h.utilisateur_id = ?';
    $params[] = (int)$_GET['user_id'];
    $types .= 'i';
}

if (isset($_GET['action']) && !empty($_GET['action'])) {
    $filters[] = 'h.action LIKE ?';
    $params[] = '%' . trim($_GET['action']) . '%';
    $types .= 's';
}

if (isset($_GET['cible_type']) && !empty($_GET['cible_type'])) {
    $filters[] = 'h.cible_type = ?';
    $params[] = trim($_GET['cible_type']);
    $types .= 's';
}

if (!empty($filters)) {
    $where = 'WHERE ' . implode(' AND ', $filters);
}

// Requête principale
$query = "SELECT h.*, u.nom, u.prenom 
          FROM historique h
          LEFT JOIN users u ON h.utilisateur_id = u.id
          $where
          ORDER BY h.date_action DESC
          LIMIT ?, ?";

$params[] = $offset;
$params[] = $per_page;
$types .= 'ii';

$stmt = $conn->prepare($query);

if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Compte total pour la pagination
$count_query = "SELECT COUNT(*) as total FROM historique h $where";
$count_stmt = $conn->prepare($count_query);

if (!empty($types)) {
    // On retire les 2 derniers paramètres (limit et offset)
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($types, 0, -2);
    
    if (!empty($count_types)) {
        $count_stmt->bind_param($count_types, ...$count_params);
    }
}

$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_row = $total_result->fetch_assoc();
$total = $total_row['total'];
$total_pages = ceil($total / $per_page);

// Récupérer la liste des utilisateurs pour le filtre
$users = $conn->query("SELECT id, nom, prenom FROM users ORDER BY nom, prenom");
$actions = $conn->query("SELECT DISTINCT action FROM historique ORDER BY action");
$cible_types = $conn->query("SELECT DISTINCT cible_type FROM historique WHERE cible_type IS NOT NULL ORDER BY cible_type");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique des actions</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #e0e7ff;
            --primary-dark: #3a56d5;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --dark: #212529;
            --light: #f8f9fa;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --shadow-sm: 0 1px 2px 0 rgba(0,0,0,0.05);
            --shadow: 0 1px 3px 0 rgba(0,0,0,0.1), 0 1px 2px 0 rgba(0,0,0,0.06);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            --rounded-sm: .125rem;
            --rounded: .25rem;
            --rounded-md: .375rem;
            --rounded-lg: .5rem;
            --rounded-xl: .75rem;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--gray-100);
            color: var(--dark);
            line-height: 1.6;
            padding: 1.5rem;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        h1 {
            color: var(--primary);
            margin-bottom: 1.5rem;
            font-size: 1.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filters {
            background: white;
            padding: 1.5rem;
            border-radius: var(--rounded-lg);
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-600);
        }
        
        select, input {
            width: 100%;
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--rounded-md);
            font-size: 0.875rem;
            transition: border-color 0.2s;
        }
        
        select:focus, input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: var(--rounded-md);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            box-shadow: var(--shadow);
        }
        
        .btn-outline {
            background: transparent;
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary-light);
        }
        
        .table-container {
            background: white;
            border-radius: var(--rounded-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        
        th {
            background: var(--gray-100);
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr:hover {
            background: var(--gray-100);
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: var(--rounded-sm);
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-primary {
            background: var(--primary-light);
            color: var(--primary);
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 1.5rem;
            gap: 0.5rem;
        }
        
        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: var(--rounded);
            background: white;
            color: var(--gray-700);
            text-decoration: none;
            font-weight: 500;
            box-shadow: var(--shadow-sm);
        }
        
        .pagination a:hover {
            background: var(--primary-light);
            color: var(--primary);
        }
        
        .pagination .current {
            background: var(--primary);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--gray-400);
        }
        
        .text-muted {
            color: var(--gray-500);
            font-size: 0.875rem;
        }
        
        .action-cell {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .filters {
                padding: 1rem;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            th, td {
                padding: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <h1><i class="fas fa-history"></i> Historique des actions</h1>
        <a href="../dashboards/dashboard_admin_generale.php" class="btn btn-outline" style="margin-left: auto;">
                <i class="fas fa-arrow-left"></i> Retour au dashboard
            </a>
        
        <div class="filters">
            <form method="get" class="filter-form">
                <div class="form-group">
                    <label for="user_id">Utilisateur</label>
                    <select id="user_id" name="user_id">
                        <option value="">Tous les utilisateurs</option>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <option value="<?= $user['id'] ?>" <?= isset($_GET['user_id']) && $_GET['user_id'] == $user['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['nom'] . ' ' . $user['prenom']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="action">Action</label>
                    <select id="action" name="action">
                        <option value="">Toutes les actions</option>
                        <?php while ($action = $actions->fetch_assoc()): ?>
                            <option value="<?= $action['action'] ?>" <?= isset($_GET['action']) && $_GET['action'] == $action['action'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($action['action']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="cible_type">Type de cible</label>
                    <select id="cible_type" name="cible_type">
                        <option value="">Tous les types</option>
                        <?php while ($type = $cible_types->fetch_assoc()): ?>
                            <option value="<?= $type['cible_type'] ?>" <?= isset($_GET['cible_type']) && $_GET['cible_type'] == $type['cible_type'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['cible_type']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filtrer
                    </button>
                    <a href="historique.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>
        
        <div class="table-container">
            <?php if ($result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date/Heure</th>
                            <th>Utilisateur</th>
                            <th>Rôle</th>
                            <th>Action</th>
                            <th>Cible</th>
                            <th>Détails</th>
                            <th>IP/Navigateur</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($row['date_action'])) ?>
                                    <div class="text-muted">
                                        <?= $row['ip_address'] ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['nom']): ?>
                                        <?= htmlspecialchars($row['prenom'] . ' ' . $row['nom']) ?>
                                        <div class="text-muted">
                                            ID: <?= $row['utilisateur_id'] ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Utilisateur supprimé</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?= htmlspecialchars($row['role_utilisateur']) ?>
                                    </span>
                                </td>
                                <td class="action-cell">
                                    <?= htmlspecialchars($row['action']) ?>
                                </td>
                                <td>
                                    <?php if ($row['cible_type'] && $row['cible_id']): ?>
                                        <span class="badge badge-info">
                                            <?= htmlspecialchars($row['cible_type']) ?> #<?= $row['cible_id'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['details']) ?>
                                </td>
                                <td>
                                    <div class="text-muted" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= htmlspecialchars($row['navigateur']) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                            <i class="fas fa-angle-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    for ($i = $start; $i <= $end; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                            <i class="fas fa-angle-right"></i>
                        </a>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucune action enregistrée</h3>
                    <p>Aucune donnée ne correspond à vos critères de recherche.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>