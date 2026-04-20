<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if ($_SESSION['role'] !== 'admin_generale') {
    header('Location: ../login.php');
    exit();
}

// Recherche
$search = '';
if (isset($_GET['q'])) {
    $search = trim($_GET['q']);
    $search_sql = "%" . $conn->real_escape_string($search) . "%";
    $stmt = $conn->prepare("
        SELECT id, nom, prenom, role, username, email
        FROM users
        WHERE nom LIKE ? OR prenom LIKE ? OR username LIKE ? OR role LIKE ? OR email LIKE ?
        ORDER BY id DESC
    ");
    $stmt->bind_param("sssss", $search_sql, $search_sql, $search_sql, $search_sql, $search_sql);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT id, nom, prenom, role, username, email FROM users ORDER BY id DESC");
}

// Afficher le message de succès
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
    echo "<div class='alert alert-success' style='margin: 15px; padding: 12px 16px; border-radius: 6px; background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; display: flex; align-items: center; gap: 10px;'>
            <i class='fas fa-check-circle'></i>
            {$success_message}
          </div>";
}

// Afficher les messages de session (erreur et succès)
$session_success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$session_error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Effacer les messages de session après les avoir récupérés
if (isset($_SESSION['success'])) unset($_SESSION['success']);
if (isset($_SESSION['error'])) unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des utilisateurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/list_users.css" rel="stylesheet">
    <style>
    

    </style>
</head>
<body>
    <!-- Menu en haut -->
    <div class="top-menu">
        <a href="../dashboards/dashboard_admin_generale.php" class="menu-logo">
            <img src="../assets/obr.png" alt="Logo" class="menu-logo-img">
            <span class="menu-logo-text">
                Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
            </span>
        </a>
        
        <div class="menu-toggle" id="menuToggle">
            <span></span>
            <span></span>
            <span></span>
        </div>
        
        <ul class="nav-menu" id="navMenu">
            <li>
                <a href="../actions/list_users.php" class="active">
                    <i class="fas fa-users"></i>
                    <span>Utilisateurs</span>
                </a>
            </li>
            <li>
                <a href="../services/list_commissariats.php">
                    <i class="fas fa-building-shield"></i>
                    <span>Commissariats</span>
                </a>
            </li>
            <li>
                <a href="../services/list_directions.php">
                    <i class="fas fa-sitemap"></i>
                    <span>Directions</span>
                </a>
            </li>
            <li>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </li>
        </ul>
    </div>
    
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-users"></i> Liste des utilisateurs</h2>
            
            <div class="top-actions">
                <div class="btn-group">
                    
                    <button class="btn btn-primary" id="openCreateModal">
                        <i class="fas fa-plus"></i> Nouvel utilisateur
                    </button>
                </div>
                <form method="get" action="" class="search-form">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="q" class="search-input" placeholder="Rechercher..." value="<?= htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>

        <?php if (!empty($session_success)): ?>
            <div class='alert alert-success' style='margin: 15px; padding: 12px 16px; border-radius: 6px; background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; display: flex; align-items: center; gap: 10px;'>
                <i class='fas fa-check-circle'></i>
                <?= htmlspecialchars($session_success) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($session_error)): ?>
            <div class='alert alert-error' style='margin: 15px; padding: 12px 16px; border-radius: 6px; background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; display: flex; align-items: center; gap: 10px;'>
                <i class='fas fa-exclamation-circle'></i>
                <?= htmlspecialchars($session_error) ?>
            </div>
        <?php endif; ?>

        <?php if ($result->num_rows > 0): ?>
            <div class="table-container">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Rôle</th>
                            <th>Nom d'utilisateur</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['nom']) ?></td>
                                <td><?= htmlspecialchars($row['prenom']) ?></td>
                                <td><span class="role-badge"><?= htmlspecialchars($row['role']) ?></span></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="action-btn view-btn view-user-btn" data-id="<?= $row['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn edit-btn edit-user-btn" data-id="<?= $row['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="delete_user.php?id=<?= $row['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-results">
                <p><i class="fas fa-exclamation-circle"></i> Aucun utilisateur trouvé</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL POUR VOIR LA DÉTAIL D'UTILISATEUR -->
    <div class="modal" id="viewUserModal">
        <div class="modal-wrapper">
            <div class="modal-content">
                <button class="close-modal">&times;</button>
                <h2 class="modal-title"><i class="fas fa-user"></i> Détails de l'utilisateur</h2>
                <div class="modal-body" id="view-user-content">
                    <!-- Le contenu sera chargé via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour modifier l'utilisateur -->
    <div class="modal" id="editUserModal">
        <div class="modal-wrapper">
            <div class="modal-content">
                <button class="close-modal">&times;</button>
                <h2 class="modal-title"><i class="fas fa-edit"></i> Modifier l'utilisateur</h2>
                <div class="modal-body" id="edit-user-content">
                    <!-- Le contenu sera chargé via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour créer un nouvel utilisateur -->
    <div class="modal" id="createUserModal">
        <div class="modal-wrapper">
            <div class="modal-content">
                <button class="close-modal">&times;</button>
                <h2 class="modal-title"><i class="fas fa-user-plus"></i> Créer un nouvel utilisateur</h2>
                <div class="modal-body" id="create-user-content">
                    <!-- Le contenu sera chargé via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Gestion du menu hamburger
            $('#menuToggle').click(function() {
                $('#navMenu').toggleClass('active');
            });
            
            // Fermer le menu quand on clique à l'extérieur
            $(document).click(function(e) {
                if (!$(e.target).closest('#navMenu, #menuToggle').length) {
                    $('#navMenu').removeClass('active');
                }
            });

            // Ouvrir le modal de création
            $('#openCreateModal').click(function() {
                $('#createUserModal').css('display', 'block');
                $('body').css('overflow', 'hidden');
                
                // Charger le formulaire de création via AJAX
                $('#create-user-content').load('create_user_form.php', function(response, status, xhr) {
                    if (status == "error") {
                        $('#create-user-content').html('<p>Erreur lors du chargement du formulaire.</p>');
                    }
                });
            });

            // Gestion de la modale pour voir l'utilisateur
            $('.view-user-btn').click(function(e) {
                e.preventDefault();
                const userId = $(this).data('id');
                $('#viewUserModal').css('display', 'block');
                $('body').css('overflow', 'hidden');
                
                // Charger le contenu via AJAX
                $('#view-user-content').load(`view_user.php?id=${userId}`, function(response, status, xhr) {
                    if (status == "error") {
                        $('#view-user-content').html('<p>Erreur lors du chargement des détails.</p>');
                    }
                });
            });

            // Gestion de la modale pour modifier l'utilisateur
            $('.edit-user-btn').click(function(e) {
                e.preventDefault();
                const userId = $(this).data('id');
                $('#editUserModal').css('display', 'block');
                $('body').css('overflow', 'hidden');
                
                // Charger le contenu via AJAX
                $('#edit-user-content').load(`edit_user.php?id=${userId}`, function(response, status, xhr) {
                    if (status == "error") {
                        $('#edit-user-content').html('<p>Erreur lors du chargement du formulaire.</p>');
                    }
                });
            });

            // Fermer les modales
            $('.close-modal').click(function() {
                $(this).closest('.modal').css('display', 'none');
                $('body').css('overflow', 'auto');
            });

            // Fermer les modales en cliquant à l'extérieur
            $(document).on('click', '.modal', function(e) {
                if ($(e.target).hasClass('modal')) {
                    $(this).css('display', 'none');
                    $('body').css('overflow', 'auto');
                }
            });

            // Empêcher la fermeture en cliquant à l'intérieur du contenu
            $('.modal-content').click(function(e) {
                e.stopPropagation();
            });

            // Gestion de la soumission du formulaire de modification
            $(document).on('submit', '#editUserForm', function(e) {
                e.preventDefault();
                
                const form = this;
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                const modalBody = $('#edit-user-content');
                
                // Afficher l'indicateur de chargement
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
                submitBtn.disabled = true;
                
                const formData = $(this).serialize();
                
                $.ajax({
                    url: 'update_user.php',
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        const result = JSON.parse(response);
                        if (result.success) {
                            // Fermer la modale et rediriger vers list_users.php avec message
                            $('#editUserModal').css('display', 'none');
                            window.location.href = 'list_users.php?success=' + encodeURIComponent(result.message);
                        } else {
                            // Afficher le message d'erreur dans la modale
                            modalBody.prepend('<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' + result.message + '</div>');
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        }
                    },
                    error: function() {
                        modalBody.prepend('<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Erreur lors de la modification</div>');
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }
                });
            });

            // Gestion de la soumission du formulaire de création
            $(document).on('submit', '#createUserForm', function(e) {
                e.preventDefault();
                
                const form = this;
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                const modalBody = $('#create-user-content');
                
                // Afficher l'indicateur de chargement
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Création...';
                submitBtn.disabled = true;
                
                const formData = $(this).serialize();
                
                $.ajax({
                    url: 'create_user_form.php', // CORRECTION: Utiliser create_user_form.php au lieu de register.php
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        // Rediriger vers la même page pour afficher le message de session
                        $('#createUserModal').css('display', 'none');
                        window.location.reload();
                    },
                    error: function() {
                        modalBody.prepend('<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Erreur lors de la création</div>');
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }
                });
            });
        });
    </script>
</body>
</html>