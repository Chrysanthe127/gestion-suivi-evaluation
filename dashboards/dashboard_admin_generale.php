<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();
require_role('admin_generale');

// Régénération de l'ID de session pour prévenir les attaques de fixation
session_regenerate_id(true);

// Définir les en-têtes de sécurité
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// Générer un token CSRF s'il n'existe pas
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Récupérer le message de succès s'il existe
$success = isset($_GET['success']) ? htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8') : '';

// Récupérer les messages de session (erreur et succès)
$session_success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$session_error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Effacer les messages de session après les avoir récupérés
if (isset($_SESSION['success'])) unset($_SESSION['success']);
if (isset($_SESSION['error'])) unset($_SESSION['error']);

// Récupérer les informations de l'utilisateur connecté
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id) {
    die("ID utilisateur invalide");
}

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
    <link href="../css/dashboardAdminGenerale.css" rel="stylesheet">
    <style>
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            max-width: 400px;
        }
        
        .notification.success {
            background-color: #28a745;
        }
        
        .notification.error {
            background-color: #dc3545;
        }
        
        .notification i {
            font-size: 1.2rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php if (!empty($success)): ?>
            <div class="notification success" id="successNotification">
                <i class="fas fa-check-circle"></i>
                <span><?= $success ?></span>
            </div>
            <script>setTimeout(()=>{document.getElementById('successNotification').style.display='none'},3000)</script>
        <?php endif; ?>
        
        <?php if (!empty($session_success)): ?>
            <div class="notification success" id="sessionSuccessNotification">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($session_success, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <script>setTimeout(()=>{document.getElementById('sessionSuccessNotification').style.display='none'},3000)</script>
        <?php endif; ?>
        
        <?php if (!empty($session_error)): ?>
            <div class="notification error" id="sessionErrorNotification">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($session_error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <script>setTimeout(()=>{document.getElementById('sessionErrorNotification').style.display='none'},5000)</script>
        <?php endif; ?>

        <div class="header">
             <a href="../dashboards/dashboard_admin_generale.php" class="sidebar-logo" style="display: flex; align-items: center; gap: 12px; padding: 12px 0; text-decoration: none;">
                    <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="height: 42px; width: 42px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: #fff;">
                    <span class="sidebar-logo-text" style="font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 1.18rem; color: #222;">
                        Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
                    </span>
            </a>

            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>

         <h1 class="welcome-title">Bienvenue <?php echo htmlspecialchars($_SESSION['nom'], ENT_QUOTES, 'UTF-8'); ?> 
                                                <?php echo htmlspecialchars($_SESSION['prenom'], ENT_QUOTES, 'UTF-8'); ?><br> Administrateur du Système</h1>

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
                        <a href="../includes/history_logs.php" class="menu-link open-historique-modal">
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
                    
                    <div class="register-card">
                        <div class="register-header">
                            <h2><i class="fas fa-user-plus"></i> Créer un nouvel utilisateur</h2>
                        </div>
                        
                        <form method="post" action="../register.php" class="register-form" id="userForm">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="form-group">
                                <label for="nom" class="form-label">Nom</label>
                                <input type="text" id="nom" name="nom" class="form-control" required pattern="[A-Za-zÀ-ÿ\s\-]+" title="Seules les lettres, espaces et traits d'union sont autorisés">
                            </div>
                            
                            <div class="form-group">
                                <label for="prenom" class="form-label">Prénom</label>
                                <input type="text" id="prenom" name="prenom" class="form-control" required pattern="[A-Za-zÀ-ÿ\s\-]+" title="Seules les lettres, espaces et traits d'union sont autorisés">
                            </div>
                            
                            <div class="form-group">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="text" id="telephone" name="telephone" class="form-control" pattern="[0-9+\-\s]+" title="Format de téléphone valide requis">
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="pays" class="form-label">Pays</label>
                                <input type="text" id="pays" name="pays" class="form-control" pattern="[A-Za-zÀ-ÿ\s\-]+" title="Seules les lettres, espaces et traits d'union sont autorisés">
                            </div>
                            
                            <div class="form-group">
                                <label for="username" class="form-label">Nom d'utilisateur</label>
                                <input type="text" id="username" name="username" class="form-control" required pattern="[A-Za-z0-9_\-]+" title="Seules les lettres, chiffres, tirets et underscores sont autorisés">
                            </div>
                            
                            <div class="form-group">
                                <label for="password" class="form-label">Mot de passe</label>
                                <input type="password" id="password" name="password" class="form-control" required minlength="8" title="Le mot de passe doit contenir au moins 8 caractères">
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
                                        <option value="<?= htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['nom_commissariat'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group" id="direction_div">
                                <label for="direction_id" class="form-label">Direction</label>
                                <select id="direction_id" name="direction_id" class="form-control">
                                    <option value="">-- Sélectionner --</option>
                                    <?php while ($row = $result_directions->fetch_assoc()): ?>
                                        <option value="<?= htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['nom_direction'], ENT_QUOTES, 'UTF-8') ?></option>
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
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <label class="form-label" for="nom_commissariat">Nom du commissariat :</label>
                        <input class="form-input" type="text" id="nom_commissariat" name="nom_commissariat" required pattern="[A-Za-zÀ-ÿ0-9\s\-]+" title="Caractères alphanumériques, espaces et traits d'union uniquement">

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
                <?php if (!empty($error)) echo "<div class='message error'>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</div>"; ?>
                <?php if (!empty($success)) echo "<div class='message success'>" . htmlspecialchars($success, ENT_QUOTES, 'UTF-8') . "</div>"; ?>

    <form id="direction-form" method="post" action="dashboard_admin_generale.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <label for="nom_direction">Nom de la direction :</label>
        <input type="text" id="nom_direction" name="nom_direction" required pattern="[A-Za-zÀ-ÿ0-9\s\-]+" title="Caractères alphanumériques, espaces et traits d'union uniquement">

        <label for="description">Description :</label>
        <textarea id="description" name="description" rows="4"></textarea>
        
        <label for="date_creation">Date de création :</label>
        <input type="date" id="date_creation" name="date_creation" required>

        <button type="submit">➕ Ajouter</button>
    </form>
</div>

<!-- PHP D' AJOUTER LE TRAITEMENT DU FORMULAIRE D'AJOUT DE DIRECTION -->

<?php
// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Vérification du token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Token CSRF invalide");
    }
    
    $nom_direction = trim($_POST["nom_direction"]);
    $description = trim($_POST["description"]);
    $date_creation = $_POST["date_creation"];

    try {
        $insert = $conn->prepare("
            INSERT INTO directions (nom_direction, description, date_creation)
            VALUES (?, ?, ?)
        ");
        $insert->bind_param("sss", $nom_direction, $description, $date_creation);

        if ($insert->execute()) {
            $success = "✅ Direction ajoutée avec succès.";
        } else {
            $error = "❌ Erreur lors de l'ajout de la direction.";
        }

        $insert->close();
    } catch (Exception $e) {
        $error = "❌ Exception : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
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
                
                // Soumission standard du formulaire (redirection classique)
                userForm.submit();
            });
        }
    });
</script>

</body>
</html>