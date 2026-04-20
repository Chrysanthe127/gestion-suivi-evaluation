<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("❌ Recommandation introuvable.");
}

$reco_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];

// 🔒 Vérifier si user est commissaire générale
$is_commissaire_generale = false;

if ($current_role === 'commissaire') {
    $stmt_comm = $conn->prepare("
        SELECT nom_commissariat 
        FROM commissariats 
        WHERE user_id = ?
    ");
    $stmt_comm->bind_param("i", $current_user_id);
    $stmt_comm->execute();
    $result_comm = $stmt_comm->get_result()->fetch_assoc();
    $stmt_comm->close();

    if ($result_comm) {
        $nom_commissariat = strtolower(str_replace(['é','è','ê','ë'],'e', $result_comm['nom_commissariat']));
        $is_commissaire_generale = (strpos($nom_commissariat, 'generale') !== false);
    }
}

// 🔒 Préparer la requête de récupération de la recommandation
if (in_array($current_role, ['admin_generale', 'auditeur', 'dg']) || $is_commissaire_generale) {
    $sql = "
        SELECT r.titre, r.contenu, r.date_creation, r.commentaire,
               u.username AS auteur_username, u.nom AS auteur_nom, u.prenom AS auteur_prenom
        FROM recommandations r
        JOIN users u ON r.auteur_id = u.id
        WHERE r.id = ?
    ";
    $params = [$reco_id];
    $types = "i";
} else {
    $sql = "
        SELECT r.titre, r.contenu, r.date_creation, r.commentaire,
               u.username AS auteur_username, u.nom AS auteur_nom, u.prenom AS auteur_prenom
        FROM recommandations r
        JOIN users u ON r.auteur_id = u.id
        JOIN recommandation_access ra ON ra.recommandation_id = r.id
        WHERE r.id = ? AND ra.user_id = ?
    ";
    $params = [$reco_id, $current_user_id];
    $types = "ii";
}

// 🔎 Fonction utilitaire fetch_one
function fetch_one($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = ($result->num_rows > 0) ? $result->fetch_assoc() : null;
    $stmt->close();
    return $data;
}

$data = fetch_one($conn, $sql, $types, $params);

if (!$data) {
    die("❌ Vous n'êtes pas autorisé à voir cette recommandation ou elle n'existe pas.");
}

// 🔥 Fonction utilitaire fetch_all
function fetch_all($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $stmt->close();
    return $rows;
}

// 🔥 Liste des destinataires
$commissaires = fetch_all($conn,
    "SELECT u.id AS user_id, u.nom, u.prenom, ra.date_selection
     FROM recommandation_access ra
     JOIN users u ON ra.user_id = u.id
     WHERE ra.recommandation_id = ?",
    "i", [$reco_id]
);

// ✅ Liste des rapporteurs
$rapporteurs = fetch_all($conn,
    "SELECT DISTINCT u.nom, u.prenom, r.date_creation
     FROM rapports r
     JOIN users u ON r.commissaire_id = u.id
     WHERE r.recommandation_id = ? AND r.statut = 'envoye_audit'
     ORDER BY r.date_creation ASC",
    "i", [$reco_id]
);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail de la recommandation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #e0e7ff;
            --primary-dark: #3a56d5;
            --success: #10b981;
            --success-light: #d1fae5;
            --danger: #ef4444;
            --danger-light: #fee2e2;
            --warning: #f59e0b;
            --warning-light: #fef3c7;
            --info: #3b82f6;
            --info-light: #dbeafe;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --rounded-sm: 0.125rem;
            --rounded: 0.25rem;
            --rounded-md: 0.375rem;
            --rounded-lg: 0.5rem;
            --rounded-xl: 0.75rem;
            --rounded-2xl: 1rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--gray-100);
            color: var(--gray-800);
            line-height: 1.6;
            padding: 0;
            margin: 0;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
        }

        .page-title i {
            margin-right: 0.75rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.25rem;
            border-radius: var(--rounded-md);
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
            font-size: 0.875rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            box-shadow: var(--shadow);
        }

        .btn-secondary {
            background-color: var(--gray-300);
            color: var(--gray-800);
        }

        .btn-secondary:hover {
            background-color: var(--gray-400);
        }

        .btn i {
            margin-right: 0.5rem;
        }

        .card {
            background-color: white;
            border-radius: var(--rounded-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .card-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-bottom: 1rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
        }

        .meta-item i {
            margin-right: 0.5rem;
            color: var(--gray-500);
        }

        .card-content {
            color: var(--gray-700);
            line-height: 1.7;
            margin-bottom: 2rem;
        }

        .section {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-200);
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 0.75rem;
        }

        .comment-box {
            background-color: var(--gray-100);
            border-radius: var(--rounded-md);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .comment-content {
            line-height: 1.7;
            color: var(--gray-700);
            margin-bottom: 1rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: var(--rounded);
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
        }

        .action-btn i {
            margin-right: 0.5rem;
        }

        .edit-btn {
            background-color: var(--primary-light);
            color: var(--primary);
        }

        .edit-btn:hover {
            background-color: var(--primary);
            color: white;
        }

        .delete-btn {
            background-color: var(--danger-light);
            color: var(--danger);
        }

        .delete-btn:hover {
            background-color: var(--danger);
            color: white;
        }

        .cancel-btn {
            background-color: var(--warning-light);
            color: var(--warning);
        }

        .cancel-btn:hover {
            background-color: var(--warning);
            color: white;
        }

        .list {
            list-style: none;
            margin-top: 1rem;
        }

        .list-item {
            background-color: var(--gray-100);
            border-radius: var(--rounded-md);
            padding: 1rem;
            margin-bottom: 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s ease;
        }

        .list-item:hover {
            background-color: var(--gray-200);
        }

        .list-item-content {
            flex-grow: 1;
        }

        .list-item-meta {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-top: 0.25rem;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            background-color: var(--gray-100);
            border-radius: var(--rounded-md);
            color: var(--gray-600);
        }

        .empty-state i {
            font-size: 2rem;
            color: var(--gray-400);
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .top-bar {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .card {
                padding: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="top-bar">
        <h1 class="page-title"><i class="fas fa-file-alt"></i> Détail de la recommandation</h1>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?= htmlspecialchars($data['titre']); ?></h2>
            <div class="meta-info">
                <div class="meta-item">
                    <i class="fas fa-user"></i>
                    <span><?= htmlspecialchars($data['auteur_prenom'] . ' ' . $data['auteur_nom'] . ' (' . $data['auteur_username'] . ')'); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar"></i>
                    <span>Créée le <?= date("d/m/Y à H:i", strtotime($data['date_creation'])); ?></span>
                </div>
            </div>
        </div>

        <div class="card-content">
            <?= nl2br(htmlspecialchars($data['contenu'])); ?>
        </div>

        <?php if ((!empty($data['commentaire']) && $is_commissaire_generale) || $current_role === 'auditeur'): ?>
            <div class="section">
                <h3 class="section-title"><i class="fas fa-comment-dots"></i> Commentaire du Commissaire Général</h3>
                <div class="comment-box">
                    <div class="comment-content">
                        <?= nl2br(htmlspecialchars($data['commentaire'])); ?>
                    </div>
                    <?php if ($is_commissaire_generale): ?>
                        <div class="action-buttons">
                            <a href="../actionComm/edit_commentaire.php?id=<?= $reco_id; ?>" class="action-btn edit-btn">
                                <i class="fas fa-edit"></i> Modifier
                            </a>
                            <a href="../actionComm/delete_commentaire.php?id=<?= $reco_id; ?>" class="action-btn delete-btn" onclick="return confirm('Confirmer la suppression de ce commentaire ?');">
                                <i class="fas fa-trash"></i> Supprimer
                            </a>
                            <a href="../actionComm/cancel_commentaire.php?id=<?= $reco_id; ?>" class="action-btn cancel-btn" onclick="return confirm('Confirmer l\'annulation de ce commentaire ?');">
                                <i class="fas fa-ban"></i> Annuler
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="section">
            <h3 class="section-title"><i class="fas fa-users"></i> Destinataires sélectionnés</h3>
            <?php if (!empty($commissaires)): ?>
                <ul class="list">
                    <?php foreach ($commissaires as $c): ?>
                        <li class="list-item">
                            <div class="list-item-content">
                                <?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']); ?>
                                <div class="list-item-meta">
                                    Sélectionné le <?= date("d/m/Y à H:i", strtotime($c['date_selection'])); ?>
                                </div>
                            </div>
                            <?php if ($current_role === 'auditeur'): ?>
                                <a href="cancel_destination.php?reco_id=<?= $reco_id; ?>&user_id=<?= $c['user_id']; ?>" class="action-btn cancel-btn" onclick="return confirm('Confirmer l\'annulation de ce destinataire ?');">
                                    <i class="fas fa-user-minus"></i> Annuler
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-user-slash"></i>
                    <p>Aucun destinataire sélectionné actuellement</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="section">
            <h3 class="section-title"><i class="fas fa-file-upload"></i> Commissaires ayant soumis un rapport</h3>
            <?php if (!empty($rapporteurs)): ?>
                <ul class="list">
                    <?php foreach ($rapporteurs as $r): ?>
                        <li class="list-item">
                            <div class="list-item-content">
                                <?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']); ?>
                                <div class="list-item-meta">
                                    Rapport soumis le <?= date("d/m/Y à H:i", strtotime($r['date_creation'])); ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-excel"></i>
                    <p>Aucun rapport soumis pour cette recommandation</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>