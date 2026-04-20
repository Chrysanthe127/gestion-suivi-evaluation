<?php
session_start();
require_once '../includes/db.php';

// Vérifier l'accès pour commissaire générale (par rôle ou par nom de commissariat)
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "commissaire_generale") {
    // Vérifier par nom de commissariat si déjà en session
    $user_id = isset($_SESSION["user_id"]) ? $_SESSION["user_id"] : null;
    $access_granted = false;
    if ($user_id) {
        $stmt_check = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $row_check = $result_check->fetch_assoc();
        $stmt_check->close();
        if ($row_check && strtolower(trim($row_check['nom_commissariat'])) === 'commissaire générale') {
            $access_granted = true;
        }
    }
    if (!$access_granted) {
        header("Location: ../login.php");
        exit();
    }
}

// Récupération des informations de l'utilisateur connecté
$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

// Récupérer le commissariat associé
$stmt = $conn->prepare("
    SELECT nom_commissariat, description
    FROM commissariats
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$commissariat = $result->fetch_assoc();
$stmt->close();

// Récupérer la liste des recommandations attribuées au commissaire générale
$stmt_rec = $conn->prepare("
    SELECT r.id, r.titre, r.contenu, r.date_creation, r.statut
    FROM recommandations r
    JOIN recommandation_access ra ON r.id = ra.recommandation_id
    WHERE ra.user_id = ?
    ORDER BY r.date_creation DESC
");
$stmt_rec->bind_param("i", $user_id);
$stmt_rec->execute();
$result_rec = $stmt_rec->get_result();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Commissaire Générale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Variables CSS pour la cohérence du design */
        :root {
            /* Couleurs principales */
            --primary-50: #eff6ff;
            --primary-100: #dbeafe;
            --primary-500: #3b82f6;
            --primary-600: #2563eb;
            --primary-700: #1d4ed8;
            --primary-800: #1e40af;
            --primary-900: #1e3a8a;
            
            /* Couleurs neutres */
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            
            /* Couleurs de statut */
            --success-50: #f0fdf4;
            --success-500: #22c55e;
            --warning-50: #fffbeb;
            --warning-500: #f59e0b;
            --danger-50: #fef2f2;
            --danger-500: #ef4444;
            
            /* Espacements */
            --spacing-1: 0.25rem;
            --spacing-2: 0.5rem;
            --spacing-3: 0.75rem;
            --spacing-4: 1rem;
            --spacing-5: 1.25rem;
            --spacing-6: 1.5rem;
            --spacing-8: 2rem;
            --spacing-12: 3rem;
            --spacing-16: 4rem;
            
            /* Rayons de bordure */
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            
            /* Ombres */
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            
            /* Transitions */
            --transition-fast: 150ms ease-in-out;
            --transition-normal: 250ms ease-in-out;
        }

        /* Reset et base */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--primary-50) 100%);
            color: var(--gray-800);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Header moderne */
        header {
            background: linear-gradient(135deg, var(--primary-800) 0%, var(--primary-600) 100%);
            color: white;
            padding: var(--spacing-6) var(--spacing-8);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }

        .logout {
            position: absolute;
            top: var(--spacing-6);
            right: var(--spacing-8);
            color: white;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.1);
            padding: var(--spacing-2) var(--spacing-4);
            border-radius: var(--radius-md);
            font-weight: 500;
            transition: var(--transition-fast);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 2;
        }

        .logout:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        /* Container principal */
        .container {
            max-width: 1200px;
            margin: var(--spacing-8) auto;
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            position: relative;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-500), var(--primary-600), var(--primary-700));
        }

        /* Contenu du container */
        .container-content {
            padding: var(--spacing-8);
        }

        /* Titres */
        h1, h2, h3 {
            color: var(--gray-900);
            font-weight: 700;
            line-height: 1.2;
        }

        h2 {
            font-size: 1.75rem;
            margin-bottom: var(--spacing-6);
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }

        h2::before {
            content: '👋';
            font-size: 1.5rem;
        }

        /* Informations du commissariat */
        .commissariat-info {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: var(--spacing-6);
            margin-bottom: var(--spacing-8);
            position: relative;
        }

        .commissariat-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-500);
            border-radius: var(--radius-sm);
        }

        .commissariat-info p {
            margin: 0;
            color: var(--gray-700);
        }

        .commissariat-info strong {
            color: var(--gray-900);
            font-weight: 600;
        }

        .commissariat-info em {
            color: var(--gray-500);
            font-style: italic;
        }

        /* Boutons d'action */
        .actions-container {
            display: flex;
            gap: var(--spacing-4);
            margin-bottom: var(--spacing-8);
            flex-wrap: wrap;
        }

        .button {
            display: inline-flex;
            align-items: center;
            gap: var(--spacing-2);
            background: linear-gradient(135deg, var(--primary-500) 0%, var(--primary-600) 100%);
            color: white;
            padding: var(--spacing-3) var(--spacing-6);
            border-radius: var(--radius-md);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            transition: var(--transition-normal);
            box-shadow: var(--shadow-sm);
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: var(--transition-normal);
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .button:hover::before {
            left: 100%;
        }

        .button:active {
            transform: translateY(0);
        }

        /* Bouton secondaire */
        .button-secondary {
            background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }

        .button-secondary:hover {
            background: linear-gradient(135deg, var(--gray-200) 0%, var(--gray-300) 100%);
            color: var(--gray-800);
        }

        /* Tables modernes */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: var(--spacing-6);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }

        th {
            background: linear-gradient(135deg, var(--gray-800) 0%, var(--gray-700) 100%);
            color: white;
            padding: var(--spacing-4) var(--spacing-6);
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: relative;
        }

        th::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--primary-500);
        }

        td {
            padding: var(--spacing-4) var(--spacing-6);
            border-bottom: 1px solid var(--gray-200);
            background: white;
            transition: var(--transition-fast);
        }

        tr:hover td {
            background: var(--gray-50);
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* Badges de statut */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--spacing-1);
            padding: var(--spacing-1) var(--spacing-3);
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-badge.success {
            background: var(--success-50);
            color: var(--success-500);
            border: 1px solid var(--success-500);
        }

        .status-badge.warning {
            background: var(--warning-50);
            color: var(--warning-500);
            border: 1px solid var(--warning-500);
        }

        .status-badge.danger {
            background: var(--danger-50);
            color: var(--danger-500);
            border: 1px solid var(--danger-500);
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            animation: fadeIn 0.6s ease-out;
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                padding: var(--spacing-4);
                text-align: left;
            }
            
            header h1 {
                font-size: 1.5rem;
            }
            
            .logout {
                position: static;
                margin-top: var(--spacing-4);
                display: inline-block;
            }
            
            .container {
                margin: var(--spacing-4);
                border-radius: var(--radius-lg);
            }
            
            .container-content {
                padding: var(--spacing-4);
            }
            
            .actions-container {
                flex-direction: column;
            }
            
            .button {
                justify-content: center;
            }
            
            table {
                font-size: 0.875rem;
            }
            
            th, td {
                padding: var(--spacing-3) var(--spacing-4);
            }
        }

        @media (max-width: 480px) {
            header h1 {
                font-size: 1.25rem;
            }
            
            .container-content {
                padding: var(--spacing-3);
            }
            
            table {
                font-size: 0.8rem;
            }
            
            th, td {
                padding: var(--spacing-2) var(--spacing-3);
            }
        }

        /* Utilitaires */
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mb-4 { margin-bottom: var(--spacing-4); }
        .mb-6 { margin-bottom: var(--spacing-6); }
        .mt-4 { margin-top: var(--spacing-4); }
        .mt-6 { margin-top: var(--spacing-6); }

        /* États de chargement */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid var(--primary-200);
            border-top: 2px solid var(--primary-500);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

<header>
    <h1>🛡️ Dashboard Commissaire Générale</h1>
    <a href="../logout.php" class="logout">Se déconnecter</a>
</header>

<div class="container">
    <div class="container-content">
        <h2>Bienvenue, <?= htmlspecialchars($username); ?></h2>

        <?php if ($commissariat): ?>
            <div class="commissariat-info">
                <p><strong>Commissariat :</strong> <?= htmlspecialchars($commissariat['nom_commissariat']); ?></p>
                <p><strong>Description :</strong> <?= htmlspecialchars($commissariat['description']); ?></p>
            </div>
        <?php else: ?>
            <div class="commissariat-info">
                <p><em>Commissariat non attribué.</em></p>
            </div>
        <?php endif; ?>

        <div class="actions-container">
            <a href="../actions/listes_recommendation.php" class="button">
                📝 Gérer toutes les recommandations
            </a>
            <a href="../actions/all_evaluated_reports.php" class="button">
                📑 Gérer tous les rapports évalués
            </a>
        </div>

        <?php if ($result_rec->num_rows > 0): ?>
            <h3 style="margin-bottom: var(--spacing-4); color: var(--gray-800);">📋 Recommandations Récentes</h3>
            <table>
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Date de création</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($rec = $result_rec->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($rec['titre']); ?></strong>
                                <br>
                                <small style="color: var(--gray-500);">
                                    <?= htmlspecialchars(substr($rec['contenu'], 0, 100)); ?>...
                                </small>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($rec['date_creation'])); ?></td>
                            <td>
                                <?php
                                $statusClass = '';
                                switch($rec['statut']) {
                                    case 'approuve':
                                        $statusClass = 'success';
                                        break;
                                    case 'en_attente':
                                        $statusClass = 'warning';
                                        break;
                                    case 'rejete':
                                        $statusClass = 'danger';
                                        break;
                                    default:
                                        $statusClass = 'warning';
                                }
                                ?>
                                <span class="status-badge <?= $statusClass; ?>">
                                    <?= ucfirst(str_replace('_', ' ', $rec['statut'])); ?>
                                </span>
                            </td>
                            <td>
                                <a href="../actions/view_recommendation.php?id=<?= $rec['id']; ?>" 
                                   class="button button-secondary" style="font-size: 0.75rem; padding: var(--spacing-1) var(--spacing-2);">
                                    👁️ Voir
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: var(--spacing-8); color: var(--gray-500);">
                <p>📋 Aucune recommandation disponible pour le moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Ajouter des interactions modernes
document.addEventListener('DOMContentLoaded', function() {
    // Animation au survol des boutons
    const buttons = document.querySelectorAll('.button');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Animation des lignes de tableau
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach((row, index) => {
        row.style.animationDelay = `${index * 0.1}s`;
        row.style.animation = 'fadeIn 0.6s ease-out forwards';
    });
});
</script>

</body>
</html>