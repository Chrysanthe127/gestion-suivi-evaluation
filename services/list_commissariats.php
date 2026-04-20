<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_login();

// Vérifier le rôle administrateur
if ($_SESSION['role'] !== 'admin_generale') {
    header("Location: ../login.php");
    exit();
}

// Initialisation des variables
$error = '';
$feedback = '';
$feedback_class = '';

// Traitement du formulaire d'ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_commissariat'])) {
    $nom_commissariat = trim($_POST['nom_commissariat']);
    $description = trim($_POST['description']);
    $date_creation = $_POST['date_creation'] . ' 00:00:00';

    // Validation
    if (empty($nom_commissariat)) {
        $error = "Le nom du commissariat est obligatoire";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO commissariats (nom_commissariat, description, date_creation) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $nom_commissariat, $description, $date_creation);
            
            if ($stmt->execute()) {
                header("Location: list_commissariats.php?success=Commissariat+ajouté+avec+succès");
                exit();
            } else {
                $error = "Erreur lors de l'ajout: " . $conn->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_commissariat'])) {
    $commissariat_id = intval($_POST['commissariat_id']);
    $nom_commissariat = trim($_POST['nom_commissariat']);
    $description = trim($_POST['description']);
    $date_creation = $_POST['date_creation'] . ' 00:00:00';

    if (empty($nom_commissariat)) {
        $error = "Le nom du commissariat est obligatoire";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE commissariats SET nom_commissariat = ?, description = ?, date_creation = ?, date_modification = NOW() WHERE id = ?");
            $stmt->bind_param("sssi", $nom_commissariat, $description, $date_creation, $commissariat_id);
            
            if ($stmt->execute()) {
                header("Location: list_commissariats.php?success=Commissariat+modifié+avec+succès");
                exit();
            } else {
                $error = "Erreur lors de la modification: " . $conn->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// Récupérer tous les commissariats avec les informations des directeurs et la date de modification
$sql = "SELECT c.*, u.nom as directeur_nom, u.prenom as directeur_prenom 
        FROM commissariats c 
        LEFT JOIN users u ON c.directeur_id = u.id 
        ORDER BY COALESCE(c.date_modification, c.date_creation) DESC";
$result = $conn->query($sql);

// Messages de feedback
if (isset($_GET['success'])) {
    $feedback = htmlspecialchars(urldecode($_GET['success']));
    $feedback_class = 'global-success';
} elseif (isset($_GET['error'])) {
    $feedback = htmlspecialchars(urldecode($_GET['error']));
    $feedback_class = 'global-error';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Commissariats | Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="../css/listcommissariat.css" rel="stylesheet">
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
                <a href="../actions/list_users.php">
                    <i class="fas fa-users"></i>
                    <span>Utilisateurs</span>
                </a>
            </li>
            <li>
                <a href="list_commissariats.php" class="active">
                    <i class="fas fa-building-shield"></i>
                    <span>Commissariats</span>
                </a>
            </li>
            <li>
                <a href="list_directions.php">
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
        <!-- Liste des commissariats -->
        <div class="header">
            <h1 class="page-title"><i class="fas fa-building-shield"></i> Liste des Commissariats</h1>
            <button class="btn btn-primary" id="openAddModal">
                <i class="fas fa-plus"></i> Nouveau Commissariat
            </button>
        </div>

        <?php if (!empty($feedback)): ?>
            <div class="global-message <?= $feedback_class ?>">
                <i class="fas <?= $feedback_class === 'global-success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                <?= $feedback ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="global-message global-error">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="searchInput" class="search-input" placeholder="Rechercher un commissariat...">
        </div>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-container">
                <table class="commissariats-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom du commissariat</th>
                            <!--<th>Description</th> -->
                            <th>Date de création</th>
                            <th>Dernière modification</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['nom_commissariat']) ?></td>
                                <!--<td>
                                    <?= !empty($row['description']) ? htmlspecialchars($row['description']) : '<span class="no-description">Aucune description</span>' ?>
                                </td> -->
                                <td><?= date('d/m/Y', strtotime($row['date_creation'])) ?></td>
                                <td>
                                    <?= $row['date_modification'] ? date('d/m/Y H:i', strtotime($row['date_modification'])) : 'Non modifié' ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="#" class="btn-action btn-view view-commissariat-btn" data-id="<?= $row['id'] ?>">
                                            <i class="fas fa-eye"></i> 
                                        </a>
                                        <a href="#" class="btn-action btn-edit edit-commissariat-btn" data-id="<?= $row['id'] ?>">
                                            <i class="fas fa-edit"></i> 
                                        </a>
                                        <a href="delete_commissariat.php?id=<?= $row['id'] ?>" 
                                           class="btn-action btn-delete" 
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce commissariat ? Cette action est irréversible.');">
                                            <i class="fas fa-trash-alt"></i> 
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-building"></i>
                <h3>Aucun commissariat enregistré</h3>
                <p>Commencez par ajouter un nouveau commissariat</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal pour ajouter un commissariat -->
    <div class="modal" id="addCommissariatModal">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2 class="modal-title"><i class="fas fa-plus"></i> Nouveau Commissariat</h2>
            <div class="modal-body">
                <form method="post" id="addCommissariatForm">
                    <div class="form-group">
                        <label for="add_nom_commissariat">Nom du commissariat *</label>
                        <input type="text" id="add_nom_commissariat" name="nom_commissariat" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="add_description">Description</label>
                        <textarea id="add_description" name="description" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="add_date_creation">Date de création *</label>
                        <input type="date" id="add_date_creation" name="date_creation" required class="form-control">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="add_commissariat" class="btn btn-primary">
                            <i class="fas fa-save"></i> Ajouter
                        </button>
                        <button type="button" class="btn btn-secondary close-modal">
                            <i class="fas fa-times"></i> 
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal pour modifier un commissariat -->
    <div class="modal" id="editCommissariatModal">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2 class="modal-title"><i class="fas fa-edit"></i> Modifier le Commissariat</h2>
            <div class="modal-body">
                <form method="post" id="editCommissariatForm">
                    <input type="hidden" name="commissariat_id" id="modalCommissariatId" value="">
                    
                    <div class="form-group">
                        <label for="modal_nom_commissariat">Nom du commissariat *</label>
                        <input type="text" id="modal_nom_commissariat" name="nom_commissariat" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_description">Description</label>
                        <textarea id="modal_description" name="description" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_date_creation">Date de création *</label>
                        <input type="date" id="modal_date_creation" name="date_creation" required class="form-control">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_commissariat" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer
                        </button>
                        <button type="button" class="btn btn-secondary close-modal">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal pour voir les détails d'un commissariat -->
    <div class="modal" id="viewCommissariatModal">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2 class="modal-title"><i class="fas fa-info-circle"></i> Détails du Commissariat</h2>
            <div class="modal-body" id="viewCommissariatDetails">
                <!-- Les détails seront chargés dynamiquement ici -->
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            const addModal = $('#addCommissariatModal');
            const editModal = $('#editCommissariatModal');
            const viewModal = $('#viewCommissariatModal');
            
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

            // Fonction de recherche
            $('#searchInput').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                $('.commissariats-table tbody tr').each(function() {
                    const rowText = $(this).text().toLowerCase();
                    $(this).toggle(rowText.includes(searchTerm));
                });
            });

            // Ouvrir le modal d'ajout
            $('#openAddModal').click(function() {
                // Set today's date as default
                $('#add_date_creation').val(new Date().toISOString().split('T')[0]);
                addModal.css('display', 'flex');
                $('body').css('overflow', 'hidden');
            });

            // Gestion du clic sur le bouton Voir détail
            $('.view-commissariat-btn').click(function(e) {
                e.preventDefault();
                const commissariatId = $(this).data('id');
                
                // Charger les données du commissariat
                $.ajax({
                    url: 'get_commissariat.php',
                    method: 'GET',
                    data: { id: commissariatId },
                    dataType: 'json',
                    success: function(data) {
                        if (data) {
                            // Formater les dates
                            const dateCreation = new Date(data.date_creation);
                            const formattedCreationDate = dateCreation.toLocaleDateString('fr-FR', {
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric'
                            });
                            
                            let formattedModificationDate = 'Non modifié';
                            if (data.date_modification) {
                                const dateModification = new Date(data.date_modification);
                                formattedModificationDate = dateModification.toLocaleDateString('fr-FR', {
                                    day: '2-digit',
                                    month: '2-digit',
                                    year: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                });
                            }
                            
                            // Construire le HTML des détails
                            const detailsHtml = `
                                <div class="detail-group">
                                    <span class="detail-label">ID:</span>
                                    <span class="detail-value">#${data.id}</span>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Nom du commissariat:</span>
                                    <span class="detail-value">${data.nom_commissariat}</span>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Description:</span>
                                    <span class="detail-value">${data.description || '<em class="no-description">Aucune description</em>'}</span>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Date de création:</span>
                                    <span class="detail-value">${formattedCreationDate}</span>
                                </div>
                                <div class="detail-group">
                                    <span class="detail-label">Dernière modification:</span>
                                    <span class="detail-value">${formattedModificationDate}</span>
                                </div>
                            `;
                            
                            // Injecter les détails dans le modal
                            $('#viewCommissariatDetails').html(detailsHtml);
                            
                            // Afficher le modal
                            viewModal.css('display', 'flex');
                            $('body').css('overflow', 'hidden');
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMessage = 'Erreur lors du chargement des données';
                        
                        if (xhr.status === 403) {
                            errorMessage = "Accès refusé. Vous n'avez pas les permissions nécessaires.";
                        } else if (xhr.status === 404) {
                            errorMessage = "Commissariat non trouvé.";
                        } else if (xhr.status === 400) {
                            errorMessage = "Requête invalide. Veuillez vérifier l'ID du commissariat.";
                        }
                        
                        $('#viewCommissariatDetails').html(`
                            <div class="global-message global-error">
                                <i class="fas fa-exclamation-circle"></i> ${errorMessage}
                            </div>
                        `);
                        
                        viewModal.css('display', 'flex');
                        $('body').css('overflow', 'hidden');
                    }
                });
            });

            // Gestion du clic sur le bouton Modifier
            $('.edit-commissariat-btn').click(function(e) {
                e.preventDefault();
                const commissariatId = $(this).data('id');
                
                // Charger les données du commissariat
                $.ajax({
                    url: 'get_commissariat.php',
                    method: 'GET',
                    data: { id: commissariatId },
                    dataType: 'json',
                    success: function(data) {
                        if (data) {
                            $('#modalCommissariatId').val(data.id);
                            $('#modal_nom_commissariat').val(data.nom_commissariat);
                            $('#modal_description').val(data.description);
                            $('#modal_date_creation').val(data.date_creation.substring(0, 10));
                            
                            // Afficher le modal
                            editModal.css('display', 'flex');
                            $('body').css('overflow', 'hidden');
                        }
                    },
                    error: function() {
                        alert('Erreur lors du chargement des données');
                    }
                });
            });

            // Fermeture des modals
            $('.close-modal').click(function() {
                addModal.css('display', 'none');
                editModal.css('display', 'none');
                viewModal.css('display', 'none');
                $('body').css('overflow', 'auto');
            });

            // Fermer en cliquant à l'extérieur
            $(window).click(function(e) {
                if ($(e.target).hasClass('modal')) {
                    addModal.css('display', 'none');
                    editModal.css('display', 'none');
                    viewModal.css('display', 'none');
                    $('body').css('overflow', 'auto');
                }
            });

            // Empêcher la fermeture en cliquant à l'intérieur
            $('.modal-content').click(function(e) {
                e.stopPropagation();
            });
        });
    </script>
</body>
</html>