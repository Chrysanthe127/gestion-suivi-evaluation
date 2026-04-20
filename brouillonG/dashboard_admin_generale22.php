<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();
require_role('admin_generale');

// Récupérer le message de succès s'il existe
$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';

// Récupérer les informations de l'utilisateur connecté
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Stocker dans la session pour éviter de requêter la base à chaque fois
$_SESSION['nom'] = $user['nom'];
$_SESSION['prenom'] = $user['prenom'];


?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Administrateur Général</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--primary:#4361ee;--primary-light:#e0e7ff;--primary-dark:#3a56d5;--secondary:#3f37c9;--success:#4cc9f0;--danger:#f72585;--warning:#f8961e;--info:#4895ef;--dark:#212529;--light:#f8f9fa;--gray-100:#f3f4f6;--gray-200:#e5e7eb;--gray-300:#d1d5db;--gray-400:#9ca3af;--gray-500:#6b7280;--gray-600:#4b5563;--shadow-sm:0 1px 2px 0 rgba(0,0,0,0.05);--shadow:0 1px 3px 0 rgba(0,0,0,0.1),0 1px 2px 0 rgba(0,0,0,0.06);--shadow-md:0 4px 6px -1px rgba(0,0,0,0.1),0 2px 4px -1px rgba(0,0,0,0.06);--shadow-lg:0 10px 15px -3px rgba(0,0,0,0.1),0 4px 6px -2px rgba(0,0,0,0.05);--rounded-sm:.125rem;--rounded:.25rem;--rounded-md:.375rem;--rounded-lg:.5rem;--rounded-xl:.75rem}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Poppins',sans-serif;background:var(--gray-100);color:var(--gray-800);line-height:1.6;padding:2rem}
        .dashboard-container{max-width:1200px;margin:0 auto}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;padding-bottom:1rem;border-bottom:1px solid var(--gray-200)}
        .welcome-title{font-size:1rem;font-weight:600;color:var(--primary)}
        .logout-btn{display:inline-flex;align-items:center;padding:.75rem 1.25rem;background:var(--danger);color:#fff;border-radius:var(--rounded-md);text-decoration:none;font-weight:500;transition:.2s}
        .logout-btn:hover{background:#d31666;box-shadow:var(--shadow)}
        .logout-btn i{margin-right:.5rem}
        .card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.5rem}
        .card{background:#fff;border-radius:var(--rounded-lg);box-shadow:var(--shadow-md);padding:1.5rem;transition:.3s}
        .card:hover{transform:translateY(-5px);box-shadow:var(--shadow-lg)}
        .card-header{display:flex;align-items:center;margin-bottom:1rem;padding-bottom:1rem;border-bottom:1px solid var(--gray-200)}
        .card-icon{width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:var(--primary-light);color:var(--primary);border-radius:var(--rounded);margin-right:1rem;font-size:1.25rem}
        .card-title{font-size:1.25rem;font-weight:600;color:var(--primary)}
        .menu-list{list-style:none}
        .menu-item{margin-bottom:.75rem}
        .menu-link{display:flex;align-items:center;padding:.75rem 1rem;background:var(--gray-100);color:var(--gray-700);border-radius:var(--rounded);text-decoration:none;transition:.2s}
        .menu-link:hover{background:var(--primary-light);color:var(--primary)}
        .menu-link i{margin-right:.75rem;width:20px;text-align:center}
        .submenu,.sub-submenu{list-style:none;display:none;margin-left:1.5rem}
        .submenu{margin-top:.5rem}
        .menu-item.active .submenu,.submenu-item.active .sub-submenu{display:block}
        .submenu .menu-link,.sub-submenu .menu-link{padding:.5rem 1rem;font-size:.875rem}
        .submenu .menu-link{background:#fff;border-left:3px solid var(--primary-light)}
        .submenu .menu-link:hover{border-left-color:var(--primary)}
        .sub-submenu .menu-link{background:var(--gray-100);font-size:.8125rem;border-left:3px solid var(--gray-300)}
        .sub-submenu .menu-link:hover{border-left-color:var(--primary);background:var(--primary-light)}
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;justify-content:center;align-items:center}
        .modal-content{background:#fff;border-radius:var(--rounded-lg);box-shadow:var(--shadow-lg);width:80%;max-width:800px;max-height:90vh;overflow-y:auto;padding:2rem;position:relative}
        .close-modal {position: absolute;top: 1rem;right: 1rem;font-size: 1.5rem;color: #fff !important; /* Texte blanc */background: black !important;  /* Fond noir */cursor: pointer;border: none;border-radius: 50%;width: 30px;height: 30px;display: flex;align-items: center;justify-content: center;z-index: 1001; /* Au-dessus de tout */padding: 0;}
        .close-modal:hover{color:var(--danger)}
        .modal-title{margin-bottom:1.5rem;color:var(--primary);font-size:1.5rem;font-weight:600}
        .notification{position:fixed;top:20px;right:20px;padding:15px 25px;background:#4BB543;color:#fff;border-radius:var(--rounded-md);box-shadow:var(--shadow-lg);z-index:1100;display:flex;align-items:center;animation:slideIn .3s ease-out,fadeOut .5s ease-in 3s forwards}
        .notification i{margin-right:10px;font-size:1.2rem}
        .form-container{max-width:600px;background:#fff;padding:30px;margin:auto;border-radius:12px;box-shadow:0 8px 20px rgba(0,0,0,0.1)}
        .form-title{text-align:center;color:#002147;margin-bottom:30px}
        .form-label{display:block;margin:15px 0 5px;font-weight:600;color:#333}
        .form-input,.form-textarea{width:100%;padding:10px;border:1px solid #ccc;border-radius:6px;font-size:16px;transition:border-color .3s ease}
        .form-input:focus,.form-textarea:focus{border-color:#002147;outline:none}
        .btn{background:#002147;color:#fff;border:none;padding:12px 20px;font-size:16px;border-radius:6px;cursor:pointer;margin-top:20px;width:100%;transition:background-color .3s ease}
        .btn:hover{background:#001730}
        .btn-back{background:#6c757d;margin-top:10px}
        .btn-back:hover{background:#5a6268}
        .btn-group{display:flex;justify-content:space-between;margin-top:20px;gap:10px;align-items:center}
        .btn-group .btn{width:48%;margin-top:0;}
        .error-message{padding:12px;border-radius:6px;margin-top:20px;font-weight:bold;background:#f8d7da;color:#721c24}
        @keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
        @keyframes fadeOut{from{opacity:1}to{opacity:0}}
        @media(max-width:768px){.card-grid{grid-template-columns:1fr}body{padding:1rem}.modal-content{width:95%;padding:1rem}.notification{top:10px;right:10px;left:10px;width:auto}.btn-group{flex-direction:column}.btn-group .btn{width:100%}}
        
        /* Styles spécifiques pour le formulaire de création d'utilisateur */
        .register-container{max-width:800px;margin:0 auto}
        .register-card{background:#fff;border-radius:var(--rounded-lg);box-shadow:var(--shadow-md);padding:2rem;margin-bottom:2rem}
        .register-header{margin-bottom:1.5rem;text-align:center}
        .register-header h2{font-size:1.5rem;font-weight:600;color:var(--primary);display:flex;align-items:center;justify-content:center;gap:0.5rem}
        .register-form{display:grid;grid-template-columns:repeat(2,1fr);gap:1rem}
        .form-group{margin-bottom:1rem}
        .form-group.full-width{grid-column:span 2}
        .form-label{display:block;margin-bottom:0.5rem;font-size:0.875rem;font-weight:500;color:var(--gray-600)}
        .form-control{width:100%;padding:0.75rem;border:1px solid var(--gray-300);border-radius:var(--rounded-md);font-size:0.875rem}
        .form-control:focus{border-color:var(--primary);outline:none;box-shadow:0 0 0 3px rgba(67,97,238,0.1)}
        .alert{padding:1rem;border-radius:var(--rounded-md);margin-bottom:1.5rem;display:flex;align-items:center;gap:0.75rem}
        .alert-success{background-color:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
        .alert-error{background-color:#fef2f2;color:#991b1b;border:1px solid #fecaca}
        .back-btn{display:inline-flex;align-items:center;gap:0.5rem;color:var(--primary);text-decoration:none;font-weight:500;margin-bottom:1rem}
        @media(max-width:768px){.register-form{grid-template-columns:1fr}.form-group.full-width{grid-column:span 1}}

        /* Styles spécifiques pour le formulaire de direction */
    
    body { font-family: 'Roboto', sans-serif; background-color: #f2f7fa; margin: 0; padding: 40px 20px; }
    .container { max-width: 700px; background-color: #fff; padding: 30px; margin: auto; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    h2 { text-align: center; color: #002147; margin-bottom: 30px; }
    label { display: block; margin: 15px 0 5px; font-weight: 600; color: #333; }
    input[type="text"], input[type="date"], textarea, select {
        width: 100%; padding: 10px; font-size: 16px; border: 1px solid #ccc; border-radius: 6px; transition: border-color 0.3s ease;
    }
    input:focus, textarea:focus, select:focus {
        border-color: #002147; outline: none;
    }
    button {
        background-color: #002147; color: white; border: none; padding: 12px 20px; font-size: 16px;
        border-radius: 6px; cursor: pointer; margin-top: 20px; width: 100%; transition: background-color 0.3s ease;
    }
    button:hover { background-color: #001730; }
    .message { padding: 12px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; }
    .success { background-color: #d4edda; color: #155724; }
    .error { background-color: #f8d7da; color: #721c24; }
    @media (max-width: 600px) {
        .container { padding: 20px; }
        button { font-size: 14px; padding: 10px; }
    }


    

    </style>

    
</head>
<body>
    <div class="dashboard-container">
        <?php if (!empty($success)): ?>
            <div class="notification" id="successNotification">
                <i class="fas fa-check-circle"></i>
                <span><?= $success ?></span>
            </div>
            <script>setTimeout(()=>{document.getElementById('successNotification').style.display='none'},3000)</script>
        <?php endif; ?>

        <div class="header">
            <h1 class="welcome-title">Bienvenue <?php echo htmlspecialchars($_SESSION['nom']); ?> 
                                                <?php echo htmlspecialchars($_SESSION['prenom']); ?><br> Administrateur du Système</h1>

            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>

        <div class="card-grid">
            <!-- Carte Gestion des Utilisateurs -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-users-cog"></i></div>
                    <h2 class="card-title">Gestion des Utilisateurs</h2>
                </div>
                <ul class="menu-list">
                    <li class="menu-item has-submenu">
                        <a href="#" class="menu-link">
                            <i class="fas fa-users"></i>
                            <span>Gérer les utilisateurs</span>
                        </a>
                        <ul class="submenu">
                            <li class="menu-item">
                                <a href="#" class="menu-link open-register-modal">
                                    <i class="fas fa-user-plus"></i>
                                    <span>Créer un utilisateur</span>
                                </a>
                            </li>
                            <li class="menu-item">
                                <a href="../actions/list_users.php" class="menu-link">
                                    <i class="fas fa-list"></i>
                                    <span>Liste des utilisateurs</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>

            <!-- Carte Gestion des Services -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-building"></i></div>
                    <h2 class="card-title">Gestion des Services</h2>
                </div>
                <ul class="menu-list">
                    <li class="menu-item has-submenu">
                        <a href="#" class="menu-link">
                            <i class="fas fa-cogs"></i>
                            <span>Gérer les services</span>
                        </a>
                        <ul class="submenu">
                            <!-- Sous-menu Commissariat -->
                            <li class="submenu-item has-submenu">
                                <a href="#" class="menu-link">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Commissariats</span>
                                </a>
                                <ul class="sub-submenu">
                                    <li class="menu-item">
                                        <a href="#" class="menu-link open-commissariat-modal">
                                            <i class="fas fa-plus"></i>
                                            <span>Ajouter un commissariat</span>
                                        </a>
                                    </li>
                                    <li class="menu-item">
                                        <a href="../services/list_commissariats.php" class="menu-link">
                                            <i class="fas fa-list"></i>
                                            <span>Liste des commissariats</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            
                            <!-- Sous-menu Directions -->
                            <li class="submenu-item has-submenu">
                                <a href="#" class="menu-link">
                                    <i class="fas fa-sitemap"></i>
                                    <span>Directions</span>
                                </a>
                                <ul class="sub-submenu">
                                    <li class="menu-item">
                                        <a href="#" class="menu-link open-direction-modal">
                                            <i class="fas fa-plus"></i>
                                            <span>Ajouter une direction</span>
                                        </a>
                                    </li>
                                    <li class="menu-item">
                                        <a href="../services/list_directions.php" class="menu-link">
                                            <i class="fas fa-list"></i>
                                            <span>Liste des directions</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>

            <!-- Carte Actions Rapides -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-plus-circle"></i></div>
                    <h2 class="card-title">Actions Rapides</h2>
                </div>
                <ul class="menu-list">
                    <li class="menu-item">
                        <a href="#" class="menu-link open-commissariat-modal">
                            <i class="fas fa-shield-alt"></i>
                            <span>Ajouter un commissariat</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="#" class="menu-link open-direction-modal">
                            <i class="fas fa-sitemap"></i>
                            <span>Ajouter une direction</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="#" class="menu-link open-register-modal">
                            <i class="fas fa-user-plus"></i>
                            <span>Créer un utilisateur</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="../actions/historique.php" class="menu-link open-historique-modal">
                            <i class="fas fa-user-plus"></i>
                            <span>Voir historique</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Modal pour la création d'utilisateur -->
    <div class="modal" id="registerModal">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
           
            <div id="register-modal-content">
                <div class="register-container">
                    <?php
                    // Récupérer la liste des commissariats et directions
                    $stmt_commissariats = $conn->prepare("SELECT id, nom_commissariat FROM commissariats");
                    $stmt_commissariats->execute();
                    $result_commissariats = $stmt_commissariats->get_result();
                    
                    $stmt_directions = $conn->prepare("SELECT id, nom_direction FROM directions WHERE responsable_id IS NULL");
                    $stmt_directions->execute();
                    $result_directions = $stmt_directions->get_result();
                    ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?= $error ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="register-card">
                        <div class="register-header">
                           
                            <h2><i class="fas fa-user-plus"></i> Créer un nouvel utilisateur</h2>
                        </div>
                        
                        <form method="post" action="../register.php" class="register-form" id="userForm">
                            <div class="form-group">
                                <label for="nom" class="form-label">Nom</label>
                                <input type="text" id="nom" name="nom" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="prenom" class="form-label">Prénom</label>
                                <input type="text" id="prenom" name="prenom" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="text" id="telephone" name="telephone" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="pays" class="form-label">Pays</label>
                                <input type="text" id="pays" name="pays" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="username" class="form-label">Nom d'utilisateur</label>
                                <input type="text" id="username" name="username" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password" class="form-label">Mot de passe</label>
                                <input type="password" id="password" name="password" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="role" class="form-label">Rôle</label>
                                <select id="role" name="role" class="form-control" required>
                                    <option value="">-- Sélectionner --</option>
                                    <option value="auditeur">Auditeur</option>
                                    <option value="commissaire">Commissaire</option>
                                    <option value="commissaire_general">Commissaire Général</option>
                                    <option value="directeur">Directeur</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="commissariat_div">
                                <label for="commissariat_id" class="form-label">Commissariat</label>
                                <select id="commissariat_id" name="commissariat_id" class="form-control">
                                    <option value="">-- Sélectionner --</option>
                                    <?php while ($row = $result_commissariats->fetch_assoc()): ?>
                                        <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nom_commissariat']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group" id="direction_div">
                                <label for="direction_id" class="form-label">Direction</label>
                                <select id="direction_id" name="direction_id" class="form-control">
                                    <option value="">-- Sélectionner --</option>
                                    <?php while ($row = $result_directions->fetch_assoc()): ?>
                                        <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nom_direction']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group full-width">
                                <button type="submit" class="btn">
                                    <i class="fas fa-save"></i> Créer le compte
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour l'ajout de commissariat -->
    <div class="modal" id="commissariatModal">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2 class="modal-title">Ajouter un commissariat</h2>
            <div id="commissariat-modal-content">
                <div class="form-container">
                    <form id="commissariat-form" method="post" action="../services/add_commissariat.php">
                        <label class="form-label" for="nom_commissariat">Nom du commissariat :</label>
                        <input class="form-input" type="text" id="nom_commissariat" name="nom_commissariat" required>

                        <label class="form-label" for="description">Description :</label>
                        <textarea class="form-textarea" id="description" name="description" rows="4"></textarea>

                        <label class="form-label" for="date_creation">Date de création :</label>
                        <input class="form-input" type="date" id="date_creation" name="date_creation" required>

                        <div class="btn-group">
                            <button type="submit" class="btn">➕ Ajouter</button>
                           
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour l'ajout de direction -->
     <div class="modal" id="directionModal">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2 class="modal-title">Ajouter une direction</h2>
            <div id="direction-modal-content">
                <div class="container">
                <?php if (!empty($error)) echo "<div class='message error'>$error</div>"; ?>
                <?php if (!empty($success)) echo "<div class='message success'>$success</div>"; ?>

    <form id="direction-form" method="post" action="dashboard_admin_generale.php">

        <label for="nom_direction">Nom de la direction :</label>
        <input type="text" id="nom_direction" name="nom_direction" required>

        <label for="description">Description :</label>
        <textarea id="description" name="description" rows="4"></textarea>
        <label for="date_creation">Date de création :</label>
        <input type="date" id="date_creation" name="date_creation" required>

        <button type="submit">➕ Ajouter</button>
    </form>
</div>

<!-- PHP D' AJOUTER LE TRAITEMENT DU FORMULAIRE D'AJOUT DE DIRECTION -->

<?php

require_once '../includes/db.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';



if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom_direction = trim($_POST["nom_direction"]);
    $description = trim($_POST["description"]);
    
    $date_creation = $_POST["date_creation"];

    try {
        $insert = $conn->prepare("
            INSERT INTO directions (nom_direction, description, date_creation)
            VALUES (?, ?, ?)
        ");
        $insert->bind_param("sss", $nom_direction, $description,  $date_creation);

        if ($insert->execute()) {
            $success = "✅ Direction ajoutée avec succès.";
        } else {
            $error = "❌ Erreur lors de l'ajout de la direction.";
        }

        $insert->close();
    } catch (Exception $e) {
        $error = "❌ Exception : " . $e->getMessage();
    }
}


?>

<!-- Modal pour voir l'historique -->
    <div class="modal" id="historique">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2 class="modal-title">Historique</h2>
            <div id="historique-modal-content">
                <div class="form-container">
                    <a href="../actions/historique.php" class="btn">Voir l'historique</a>

                </div>
            </div>
        </div>
    </div>





<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Gestion des menus déroulants
        document.querySelectorAll('.menu-item.has-submenu, .submenu-item.has-submenu').forEach(item => {
            item.querySelector('.menu-link').addEventListener('click', function(e) {
                e.preventDefault();
                item.classList.toggle('active');
            });
        });

        // Fonction générique pour gérer les modales
        function setupModal(modalId, triggerClass, contentUrl, contentElementId) {
            const modal = document.getElementById(modalId);
            const closeModal = modal.querySelector('.close-modal');
            
            document.querySelectorAll(triggerClass).forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    modal.style.display = 'flex';
                    
                    if(contentUrl) {
                        fetch(contentUrl)
                            .then(response => response.text())
                            .then(data => {
                                document.getElementById(contentElementId).innerHTML = data;
                            })
                            .catch(error => {
                                document.getElementById(contentElementId).innerHTML = '<p>Erreur lors du chargement du formulaire.</p>';
                                console.error('Error:', error);
                            });
                    }
                });
            });

            closeModal.addEventListener('click', () => modal.style.display = 'none');
            modal.addEventListener('click', (e) => e.target === modal && (modal.style.display = 'none'));
            modal.querySelector('.modal-content').addEventListener('click', (e) => e.stopPropagation());
        }

        // Configurer les modales
        setupModal('registerModal', '.open-register-modal', null, 'register-modal-content');
        setupModal('commissariatModal', '.open-commissariat-modal', null, 'commissariat-modal-content');
        setupModal('directionModal', '.open-direction-modal', null, 'direction-modal-content');
        setupModal('historiqueModal', '.open-historique-modal', null, 'historique-modal-content');

        // Gestion dynamique des champs en fonction du rôle sélectionné
        const roleSelect = document.getElementById('role');
        const commissariatDiv = document.getElementById('commissariat_div');
        const directionDiv = document.getElementById('direction_div');
        const commissariatSelect = document.getElementById('commissariat_id');
        const directionSelect = document.getElementById('direction_id');

        if (roleSelect && commissariatDiv && directionDiv) {
            roleSelect.addEventListener('change', function() {
                const role = this.value;
                
                // Masquer tous les champs par défaut
                commissariatDiv.style.display = 'none';
                directionDiv.style.display = 'none';
                commissariatSelect.removeAttribute('required');
                directionSelect.removeAttribute('required');
                
                // Afficher les champs appropriés en fonction du rôle
                if (role === 'commissaire' || role === 'auditeur') {
                    commissariatDiv.style.display = 'block';
                    commissariatSelect.setAttribute('required', 'required');
                }
                
                if (role === 'directeur') {
                    commissariatDiv.style.display = 'block';
                    directionDiv.style.display = 'block';
                    commissariatSelect.setAttribute('required', 'required');
                    directionSelect.setAttribute('required', 'required');
                }
                
                if (role === 'commissaire_general' || role === 'admin') {
                    // Pas de champs spécifiques requis pour ces rôles
                }
            });
            
            // Déclencher l'événement change au chargement de la page
            roleSelect.dispatchEvent(new Event('change'));
        }

        // Fonction pour afficher les messages d'erreur dans une modale
        function showErrorModal(message) {
            // Créer ou réutiliser la modale d'erreur
            let errorModal = document.getElementById('errorModal');
            
            if (!errorModal) {
                errorModal = document.createElement('div');
                errorModal.id = 'errorModal';
                errorModal.style.position = 'fixed';
                errorModal.style.top = '0';
                errorModal.style.left = '0';
                errorModal.style.width = '100%';
                errorModal.style.height = '100%';
                errorModal.style.backgroundColor = 'rgba(0,0,0,0.5)';
                errorModal.style.display = 'flex';
                errorModal.style.justifyContent = 'center';
                errorModal.style.alignItems = 'center';
                errorModal.style.zIndex = '2000';
                
                const modalContent = document.createElement('div');
                modalContent.style.backgroundColor = 'white';
                modalContent.style.padding = '2rem';
                modalContent.style.borderRadius = '8px';
                modalContent.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
                modalContent.style.maxWidth = '500px';
                modalContent.style.width = '90%';
                modalContent.style.textAlign = 'center';
                
                const errorIcon = document.createElement('i');
                errorIcon.className = 'fas fa-exclamation-triangle';
                errorIcon.style.color = '#f72585';
                errorIcon.style.fontSize = '3rem';
                errorIcon.style.marginBottom = '1rem';
                
                const messageElement = document.createElement('p');
                messageElement.style.marginBottom = '1.5rem';
                messageElement.style.fontSize = '1.1rem';
                messageElement.style.color = '#721c24';
                
                const closeButton = document.createElement('button');
                closeButton.textContent = 'Fermer';
                closeButton.style.padding = '0.75rem 1.5rem';
                closeButton.style.backgroundColor = '#f72585';
                closeButton.style.color = 'white';
                closeButton.style.border = 'none';
                closeButton.style.borderRadius = '4px';
                closeButton.style.cursor = 'pointer';
                closeButton.style.fontSize = '1rem';
                
                modalContent.appendChild(errorIcon);
                modalContent.appendChild(messageElement);
                modalContent.appendChild(closeButton);
                errorModal.appendChild(modalContent);
                document.body.appendChild(errorModal);
                
                closeButton.addEventListener('click', () => {
                    errorModal.style.display = 'none';
                });
            }
            
            // Mettre à jour le message et afficher
            errorModal.querySelector('p').textContent = message;
            errorModal.style.display = 'flex';
            
            // Fermer automatiquement après 5 secondes
            setTimeout(() => {
                errorModal.style.display = 'none';
            }, 5000);
        }

        // Gestion de la soumission du formulaire
        const userForm = document.getElementById('userForm');
        if (userForm) {
            userForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Validation supplémentaire pour le rôle directeur
                const role = document.getElementById('role').value;
                if (role === 'directeur') {
                    const commissariat = document.getElementById('commissariat_id').value;
                    const direction = document.getElementById('direction_id').value;
                    
                    if (!commissariat || !direction) {
                        showErrorModal('Pour le rôle directeur, vous devez sélectionner un commissariat ET une direction');
                        return;
                    }
                }
                
                const formData = new FormData(userForm);
                
                fetch('../register.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erreur réseau');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Redirection vers le dashboard avec message de succès
                        window.location.href = 'dashboard_admin_generale.php?success=' + encodeURIComponent(data.message);
                    } else {
                        showErrorModal(data.message || 'Erreur lors de la création de l\'utilisateur');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showErrorModal('Une erreur est survenue lors de la communication avec le serveur');
                });
            });
        }
    });
</script>
    <script>
// Fonction pour afficher la notification modale
function showSuccessModal(message) {
    // Créer l'élément modal s'il n'existe pas déjà
    let modal = document.getElementById('successDirectionModal');
    
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'successDirectionModal';
        modal.style.position = 'fixed';
        modal.style.top = '0';
        modal.style.left = '0';
        modal.style.width = '100%';
        modal.style.height = '100%';
        modal.style.backgroundColor = 'rgba(0,0,0,0.5)';
        modal.style.display = 'flex';
        modal.style.justifyContent = 'center';
        modal.style.alignItems = 'center';
        modal.style.zIndex = '1000';
        
        const modalContent = document.createElement('div');
        modalContent.style.backgroundColor = 'white';
        modalContent.style.padding = '2rem';
        modalContent.style.borderRadius = '8px';
        modalContent.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
        modalContent.style.maxWidth = '400px';
        modalContent.style.textAlign = 'center';
        
        const messageElement = document.createElement('p');
        messageElement.style.marginBottom = '1.5rem';
        messageElement.style.fontSize = '1.1rem';
        
        const closeButton = document.createElement('button');
        closeButton.textContent = 'Fermer';
        closeButton.style.padding = '0.5rem 1rem';
        closeButton.style.backgroundColor = '#4361ee';
        closeButton.style.color = 'white';
        closeButton.style.border = 'none';
        closeButton.style.borderRadius = '4px';
        closeButton.style.cursor = 'pointer';
        
        modalContent.appendChild(messageElement);
        modalContent.appendChild(closeButton);
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        
        closeButton.addEventListener('click', () => {
            modal.style.display = 'none';
        });
    }
    
    // Mettre à jour le message et afficher
    modal.querySelector('p').textContent = message;
    modal.style.display = 'flex';
    
    // Fermer automatiquement après 3 secondes
    setTimeout(() => {
        modal.style.display = 'none';
    }, 3000);
}

// Utilisation après l'ajout d'une direction (à placer dans votre code PHP après l'insertion réussie)
<?php if (!empty($success)): ?>
    showSuccessModal("<?= addslashes($success) ?>");
<?php endif; ?>
</script>



</body>
</html>