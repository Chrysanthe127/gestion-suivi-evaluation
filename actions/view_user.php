<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

// Vérifier si l'ID utilisateur est présent
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID utilisateur invalide');
}

$user_id = intval($_GET['id']);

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
<style>
    .user-details-modal {
    font-family: 'Poppins', sans-serif;
    color: #333;
    line-height: 1.6;
    max-width: 600px;
    margin: 0 auto;
}

.info-group {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 15px;
    margin-bottom: 15px;
    padding: 12px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #4361ee;
    transition: all 0.3s ease;
}

.info-group:hover {
    background-color: #e9ecef;
    transform: translateX(5px);
}

.info-label {
    font-weight: 600;
    color: #495057;
    display: flex;
    align-items: center;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-value {
    color: #212529;
    font-size: 15px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
}

.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 500;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-admin {
    background-color: #6f42c1;
    color: white;
    box-shadow: 0 2px 4px rgba(111, 66, 193, 0.3);
}

.badge-commissaire {
    background-color: #fd7e14;
    color: white;
    box-shadow: 0 2px 4px rgba(253, 126, 20, 0.3);
}

.badge-directeur {
    background-color: #20c997;
    color: white;
    box-shadow: 0 2px 4px rgba(32, 201, 151, 0.3);
}

.badge-auditeur {
    background-color: #0dcaf0;
    color: white;
    box-shadow: 0 2px 4px rgba(13, 202, 240, 0.3);
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    color: #4361ee;
    margin: 20px 0 15px 0;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
    display: flex;
    align-items: center;
    gap: 8px;
}

.section-title::before {
    content: "📋";
    font-size: 16px;
}

.commissariat-item, .direction-item {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
}

.commissariat-item::before {
    content: "🏢";
    font-size: 16px;
}

.direction-item::before {
    content: "📊";
    font-size: 16px;
}

.commissariat-item:hover, .direction-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background-color: #4361ee;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn:hover {
    background-color: #3a56d4;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(67, 97, 238, 0.3);
}

.btn-primary {
    background-color: #4361ee;
}

.btn-primary:hover {
    background-color: #3a56d4;
}

/* Responsive design */
@media (max-width: 768px) {
    .info-group {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    
    .info-label {
        font-size: 13px;
    }
    
    .info-value {
        font-size: 14px;
    }
    
    .section-title {
        font-size: 16px;
    }
    
    .commissariat-item, .direction-item {
        padding: 10px 14px;
        font-size: 14px;
    }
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

.user-details-modal {
    animation: fadeIn 0.5s ease;
}

.info-group {
    animation: fadeIn 0.6s ease;
}

.info-group:nth-child(1) { animation-delay: 0.1s; }
.info-group:nth-child(2) { animation-delay: 0.2s; }
.info-group:nth-child(3) { animation-delay: 0.3s; }
.info-group:nth-child(4) { animation-delay: 0.4s; }
.info-group:nth-child(5) { animation-delay: 0.5s; }
.info-group:nth-child(6) { animation-delay: 0.6s; }
.info-group:nth-child(7) { animation-delay: 0.7s; }
.info-group:nth-child(8) { animation-delay: 0.8s; }

/* Effet de surbrillance pour les informations sensibles */
.info-group:nth-child(4) {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    border-left-color: #ffc107;
}

.info-group:nth-child(4) .info-label {
    color: #856404;
}

.info-group:nth-child(4) .info-value {
    color: #856404;
    font-weight: 600;
}

/* Style pour les sections vides */
.user-details-modal > p {
    text-align: center;
    color: #6c757d;
    font-style: italic;
    padding: 20px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border: 2px dashed #dee2e6;
}
</style>
<div class="user-details-modal">
    <div class="info-group">
        <div class="info-label">Nom complet</div>
        <div class="info-value"><?= htmlspecialchars($user['prenom'] . ' ' . htmlspecialchars($user['nom'])) ?></div>
    </div>
    
    <div class="info-group">
        <div class="info-label">Rôle</div>
        <div class="info-value">
            <span class="role-badge <?= $role_class ?>">
                <?= $role_icon . ' ' . htmlspecialchars($user['role']) ?>
            </span>
        </div>
    </div>
    
    <div class="info-group">
        <div class="info-label">Nom d'utilisateur</div>
        <div class="info-value"><?= htmlspecialchars($user['username']) ?></div>
    </div>

    <div class="info-group">
        <div class="info-label">Mot de passe</div>
        <div class="info-value"><?= htmlspecialchars($user['motdepasse_clair']) ?></div>
    </div>
    
    <div class="info-group">
        <div class="info-label">Email</div>
        <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
    </div>
    
    <div class="info-group">
        <div class="info-label">Téléphone</div>
        <div class="info-value"><?= htmlspecialchars($user['telephone']) ?></div>
    </div>
    
    <div class="info-group">
        <div class="info-label">Pays</div>
        <div class="info-value"><?= htmlspecialchars($user['pays']) ?></div>
    </div>
    
    <div class="info-group">
        <div class="info-label">Date de création</div>
        <div class="info-value"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></div>
    </div>
    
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
    
    <!--<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin_generale'): ?>
        <div class="info-group" style="grid-column: span 2; margin-top: 1rem;">
            <a href="edit_user.php?id=<?= $user_id ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Modifier cet utilisateur
            </a>
        </div>
    <?php endif; ?> -->
</div>