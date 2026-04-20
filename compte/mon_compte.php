<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Récupérer les informations de l'utilisateur connecté
$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'utilisateur
$stmt_user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows === 0) {
    die('Utilisateur non trouvé');
}

$user = $result_user->fetch_assoc();
$stmt_user->close();

// Récupérer les informations supplémentaires selon le rôle
$commissariat_info = null;
$direction_info = null;
$auditeur_commissariats = [];

switch ($user['role']) {
    case 'commissaire':
    case 'commissaire_general':
        // Récupérer le commissariat associé
        $stmt_comm = $conn->prepare("SELECT id, nom_commissariat FROM commissariats WHERE user_id = ?");
        $stmt_comm->bind_param("i", $user_id);
        $stmt_comm->execute();
        $result_comm = $stmt_comm->get_result();
        $commissariat_info = $result_comm->fetch_assoc();
        $stmt_comm->close();
        break;
        
    case 'directeur':
        // Récupérer la direction associée
        $stmt_dir = $conn->prepare("SELECT d.id, d.nom_direction FROM directions d WHERE d.responsable_id = ?");
        $stmt_dir->bind_param("i", $user_id);
        $stmt_dir->execute();
        $result_dir = $stmt_dir->get_result();
        $direction_info = $result_dir->fetch_assoc();
        
        // Récupérer les commissariats associés
        $stmt_comm = $conn->prepare("SELECT c.id, c.nom_commissariat 
                                   FROM commissariat_directeur cd 
                                   JOIN commissariats c ON cd.commissariat_id = c.id 
                                   WHERE cd.directeur_id = ?");
        $stmt_comm->bind_param("i", $user_id);
        $stmt_comm->execute();
        $result_comm = $stmt_comm->get_result();
        $commissariat_info = $result_comm->fetch_all(MYSQLI_ASSOC);
        $stmt_comm->close();
        break;
        
    case 'auditeur':
        // Récupérer les commissariats associés
        $stmt_aud = $conn->prepare("SELECT c.id, c.nom_commissariat 
                                   FROM auditeur_commissariat ac 
                                   JOIN commissariats c ON ac.commissariat_id = c.id 
                                   WHERE ac.auditeur_id = ?");
        $stmt_aud->bind_param("i", $user_id);
        $stmt_aud->execute();
        $result_aud = $stmt_aud->get_result();
        $auditeur_commissariats = $result_aud->fetch_all(MYSQLI_ASSOC);
        $stmt_aud->close();
        break;
}

// Déterminer l'icône et la classe CSS selon le rôle
$role_icon = '';
$role_class = '';
switch($user['role']) {
    case 'admin_generale': 
        $role_icon = '👑';
        $role_class = 'badge-admin';
        break;
    case 'commissaire':
    case 'commissaire_general':
        $role_icon = '👮';
        $role_class = 'badge-commissaire';
        break;
    case 'directeur':
        $role_icon = '🎓';
        $role_class = 'badge-directeur';
        break;
    case 'auditeur':
        $role_icon = '🔍';
        $role_class = 'badge-auditeur';
        break;
    default:
        $role_icon = '👤';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon compte - <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/moncompte.css" rel="stylesheet">
    <style>
        
    </style>
</head>
<body>
    <div class="account-container">
        <div class="account-header">
            <a href="../dashboards/dashboard_auditeur.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
            <h1 class="account-title">
                <i class="fas fa-user-circle"></i> Mon compte
            </h1>
        </div>

        <div class="account-card">
            <div class="user-profile-header">
                <div class="avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-info">
                    <h2 class="user-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h2>
                    <span class="role-badge <?= $role_class ?>">
                        <?= $role_icon ?> <?= htmlspecialchars($user['role']) ?>
                    </span>
                </div>
            </div>

            <div class="account-details">
                <div class="details-grid">
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div class="detail-content">
                            <label>Nom complet</label>
                            <p><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-user-tag"></i>
                        </div>
                        <div class="detail-content">
                            <label>Nom d'utilisateur</label>
                            <p><?= htmlspecialchars($user['username']) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="detail-content">
                            <label>Email</label>
                            <p><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="detail-content">
                            <label>Téléphone</label>
                            <p><?= htmlspecialchars($user['telephone']) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-globe"></i>
                        </div>
                        <div class="detail-content">
                            <label>Pays</label>
                            <p><?= htmlspecialchars($user['pays']) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="detail-content">
                            <label>Mot de passe</label>
                            <p class="password-field"><?= htmlspecialchars($user['motdepasse_clair']) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="detail-content">
                            <label>Date de création</label>
                            <p><?= date('d/m/Y à H:i', strtotime($user['created_at'])) ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="detail-content">
                            <label>Statut du compte</label>
                            <p class="status-active">Actif</p>
                        </div>
                    </div>
                </div>

                <!-- Section des informations spécifiques au rôle -->
                <?php if ($user['role'] === 'commissaire' || $user['role'] === 'commissaire_general'): ?>
                    <?php if ($commissariat_info): ?>
                        <h3 class="section-title">Commissariat assigné</h3>
                        <div class="commissariat-item">
                            <strong><?= htmlspecialchars($commissariat_info['nom_commissariat']) ?></strong>
                        </div>
                    <?php else: ?>
                        <h3 class="section-title">Commissariat assigné</h3>
                        <p>Aucun commissariat assigné</p>
                    <?php endif; ?>
                
                <?php elseif ($user['role'] === 'directeur'): ?>
                    <?php if ($direction_info): ?>
                        <h3 class="section-title">Direction responsable</h3>
                        <div class="direction-item">
                            <strong><?= htmlspecialchars($direction_info['nom_direction']) ?></strong>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($commissariat_info)): ?>
                        <h3 class="section-title">Commissariats supervisés</h3>
                        <?php foreach ($commissariat_info as $comm): ?>
                            <div class="commissariat-item">
                                <strong><?= htmlspecialchars($comm['nom_commissariat']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                
                <?php elseif ($user['role'] === 'auditeur' && !empty($auditeur_commissariats)): ?>
                    <h3 class="section-title">Commissariats audités</h3>
                    <?php foreach ($auditeur_commissariats as $comm): ?>
                        <div class="commissariat-item">
                            <strong><?= htmlspecialchars($comm['nom_commissariat']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="account-actions">
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print"></i> Imprimer
                </button>
                <button class="btn btn-secondary" onclick="window.location.reload()">
                    <i class="fas fa-sync"></i> Actualiser
                </button>
            </div>
        </div>
    </div>

    <script>
        // Animation d'entrée
        document.addEventListener('DOMContentLoaded', function() {
            const items = document.querySelectorAll('.detail-item');
            items.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>