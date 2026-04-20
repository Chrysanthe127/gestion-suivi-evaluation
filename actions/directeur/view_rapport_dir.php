<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
require_login();

// ✅ Vérifier rôle directeur
if ($_SESSION['role'] !== 'directeur') {
    header("Location: ../../login.php");
    exit();
}

$directeur_id = $_SESSION['user_id'];

// 🔎 Récupérer les rapports soumis par ce directeur
$stmt = $conn->prepare("
    SELECT r.id, r.titre, r.contenu, r.date_creation, r.statut, r.date_validation_commissaire,
           rec.titre AS titre_recommandation
    FROM rapports r
    LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
    WHERE r.directeur_id = ?
    ORDER BY r.date_creation DESC
");
$stmt->bind_param("i", $directeur_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Compter les rapports pour les badges
$rapports_count = $result->num_rows;
$recs_count = 0;

// Vérifier les messages de succès/erreur
$success_message = '';
$error_message = '';

if (isset($_GET['success']) && $_GET['success'] == '1' && isset($_GET['message'])) {
    $success_message = urldecode($_GET['message']);
}

if (isset($_GET['error']) && $_GET['error'] == '1' && isset($_GET['message'])) {
    $error_message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>📂 Mes rapports soumis - Directeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/directeur_rapports.css">
    <style>
        /* Styles pour les notifications */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease-out;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .notification-success {
            background-color: #10b981;
            color: white;
        }
        
        .notification-error {
            background-color: #f87171;
            color: white;
        }
        
        .notification i {
            font-size: 1.2rem;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
        
        .btn-soumettre-rapport {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(90deg, #007bff 0%, #0056b3 100%);
            color: #fff !important;
            padding: 10px 22px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: background 0.2s, box-shadow 0.2s, transform 0.2s;
            margin-left: 18px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            gap: 10px;
        }
        
        .btn-soumettre-rapport:hover, .btn-soumettre-rapport:focus {
            background: linear-gradient(90deg, #0056b3 0%, #007bff 100%);
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            transform: translateY(-2px) scale(1.03);
            color: #fff !important;
            text-decoration: none;
        }
        
        .btn-soumettre-rapport i {
            font-size: 1.2em;
            margin-right: 6px;
        }
    </style>
</head>
<body>
    <!-- Menu en haut -->
    <nav class="top-navbar">
        <div class="nav-container">
            <div class="nav-menu">
                <a href="../../dashboards/dashboard_directeur.php" class="nav-logo">
                    <img src="../../assets/obr.png" alt="Logo OBR">
                    <span>Gestion <span>Suivi</span> <span>OBR</span></span>
                </a>
                <a href="view_recommendations_directeur.php" class="nav-link">
                    <i class="fas fa-thumbtack"></i>
                    <span>Recommandations</span>
                    <?php if ($recs_count > 0): ?>
                        <span class="nav-badge"><?= $recs_count ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="view_rapport_dir.php" class="nav-link active">
                    <i class="fas fa-folder-open"></i>
                    <span>Rapports soumis</span>
                    <?php if ($rapports_count > 0): ?>
                        <span class="nav-badge"><?= $rapports_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
            
            <div class="nav-user">
                <a href="../../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <main class="main-content">
        <?php if (!empty($success_message)): ?>
            <div class="notification notification-success" id="successNotification">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success_message); ?></span>
            </div>
            
            <script>
                // Masquer automatiquement la notification après 5 secondes
                setTimeout(() => {
                    const notification = document.getElementById('successNotification');
                    if (notification) {
                        notification.style.animation = 'fadeOut 0.5s ease-in forwards';
                        setTimeout(() => notification.remove(), 500);
                    }
                }, 5000);
            </script>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="notification notification-error" id="errorNotification">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error_message); ?></span>
            </div>
            
            <script>
                // Masquer automatiquement la notification après 5 secondes
                setTimeout(() => {
                    const notification = document.getElementById('errorNotification');
                    if (notification) {
                        notification.style.animation = 'fadeOut 0.5s ease-in forwards';
                        setTimeout(() => notification.remove(), 500);
                    }
                }, 5000);
            </script>
        <?php endif; ?>

        <div class="content-header">
            <h1>📂 Mes rapports soumis</h1>
        </div>

        <a href="#" class="btn-soumettre-rapport" id="openSoumettreRapportModal">
            <i class="fas fa-upload"></i>
            <span>Soumettre rapport</span>
        </a>

        <!-- Modale de soumission de rapport -->
        <div id="soumettreRapportModal" class="custom-modal">
            <div class="modal-content">
                <button class="modal-close" id="closeSoumettreRapportModal">&times;</button>
                <h2>📝 Soumettre un rapport</h2>
                <form method="post" action="soumettre_rapport_dir2.php">
                    <div class="form-group">
                        <label>Titre du rapport :</label>
                        <input type="text" name="titre" required>
                    </div>
                    <div class="form-group">
                        <label>Contenu :</label>
                        <textarea name="contenu" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Recommandation associée :</label>
                        <select name="recommandation_id" required>
                            <option value="">-- Sélectionner une recommandation --</option>
                            <?php
                            $stmt_comm = $conn->prepare("
                                SELECT c.id, c.nom_commissariat
                                FROM commissariat_directeur cd
                                JOIN commissariats c ON cd.commissariat_id = c.id
                                WHERE cd.directeur_id = ?
                            ");
                            $stmt_comm->bind_param("i", $directeur_id);
                            $stmt_comm->execute();
                            $result_comm = $stmt_comm->get_result();
                            $commissariat = $result_comm->fetch_assoc();
                            $stmt_comm->close();

                            if ($commissariat) {
                                $commissariat_id = $commissariat['id'];
                                $stmt_rec = $conn->prepare("
                                    SELECT r.id, r.titre
                                    FROM recommandations r
                                    JOIN recommandation_direction rd ON r.id = rd.recommandation_id
                                    JOIN directions d ON rd.direction_id = d.id
                                    JOIN commissariat_directeur cd ON cd.directeur_id = d.responsable_id
                                    WHERE d.responsable_id = ?
                                      AND cd.commissariat_id = ?
                                      AND r.id NOT IN (
                                          SELECT recommandation_id
                                          FROM rapports
                                          WHERE directeur_id = ?
                                            AND statut = 'envoye_commissaire'
                                      )
                                ");
                                $stmt_rec->bind_param("iii", $directeur_id, $commissariat_id, $directeur_id);
                                $stmt_rec->execute();
                                $result_recommandations = $stmt_rec->get_result();
                                while ($row = $result_recommandations->fetch_assoc()) {
                                    echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['titre']) . '</option>';
                                }
                                $stmt_rec->close();
                            }
                            ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Soumettre</button>
                </form>
            </div>
        </div>

        <div class="rapports-container">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="rapport-card" data-statut="<?= htmlspecialchars($row['statut']); ?>">
                        <div class="rapport-header">
                            <h3><?= htmlspecialchars($row['titre']); ?></h3>
                            <span class="date-badge">
                                <?= date("d/m/Y H:i", strtotime($row['date_creation'])); ?>
                            </span>
                        </div>
                        
                        <div class="rapport-meta">
                            <div class="meta-item">
                                <i class="fas fa-file-alt"></i>
                                <span><?= htmlspecialchars($row['titre_recommandation'] ?? 'Aucune recommandation'); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-circle"></i>
                                <span class="statut-badge statut-<?= htmlspecialchars($row['statut'] ?? 'non_defini'); ?>">
                                    <?= htmlspecialchars($row['statut'] ?? 'Non défini'); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="actions">
                            <!-- Voir plus -->
                            <button type="button" class="action-btn voir-plus" onclick="openModal('rapportModal', <?= $row['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>

                            <!-- Modifier -->
                            <button type="button" class="action-btn modifier" onclick="openModal('editRapportModal', <?= $row['id']; ?>)">
                                <i class="fas fa-edit"></i> 
                            </button>

                            <!-- Annuler -->
                            <?php if ($row['statut'] === 'envoye_commissaire'): ?>
                                <a href="cancel_send_rapport_dir.php?id=<?= $row['id']; ?>" class="action-btn annuler" onclick="return confirm('Confirmer l\'annulation de l\'envoi ?');">
                                    <i class="fas fa-times"></i> 
                                </a>
                            <?php endif; ?>

                            <!-- Envoyer -->
                            <?php if ($row['statut'] !== 'envoye_commissaire' && $row['statut'] !== 'valide'): ?>
                                <a href="send_rapport_dir.php?id=<?= $row['id']; ?>" class="action-btn envoyer" onclick="return confirm('Confirmer l\'envoi au commissaire ?');">
                                    <i class="fas fa-paper-plane"></i> 
                                </a>
                            <?php elseif ($row['statut'] === 'envoye_commissaire'): ?>
                                <span class="status-sent">
                                    <i class="fas fa-check-circle"></i> Envoyé
                                </span>
                            <?php endif; ?>

                            <!-- Supprimer -->
                            <?php if ($row['statut'] !== 'valide'): ?>
                                <a href="delete_rapport_dir.php?id=<?= $row['id']; ?>" class="action-btn supprimer" onclick="return confirm('❌ Confirmer la suppression ?');">
                                    <i class="fas fa-trash"></i> 
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Modale Voir plus -->
                    <div id="rapportModal-<?= $row['id']; ?>" class="custom-modal">
                        <div class="modal-content">
                            <button class="modal-close" onclick="closeModal('rapportModal', <?= $row['id']; ?>)">&times;</button>
                            <h2><?= htmlspecialchars($row['titre']); ?></h2>
                            
                            <div class="modal-section">
                                <h3>Recommandation associée</h3>
                                <p><?= htmlspecialchars($row['titre_recommandation'] ?? 'Aucune'); ?></p>
                            </div>
                            
                            <div class="modal-section">
                                <h3>Contenu</h3>
                                <p><?= nl2br(htmlspecialchars($row['contenu'])); ?></p>
                            </div>
                            
                            <div class="modal-section">
                                <h3>Date de soumission</h3>
                                <p><?= date("d/m/Y H:i", strtotime($row['date_creation'])); ?></p>
                            </div>
                            
                            <div class="modal-section">
                                <h3>Validation par le commissaire</h3>
                                <p>
                                    <?php if (!empty($row['date_validation_commissaire'])): ?>
                                        ✅ Validé le <?= date('d/m/Y H:i:s', strtotime($row['date_validation_commissaire'])) ?>
                                    <?php else: ?>
                                        ❌ Non validé
                                    <?php endif; ?>
                                </p>
                            </div>
                            
                            <button class="btn-secondary" onclick="closeModal('rapportModal', <?= $row['id']; ?>)">
                                <i class="fas fa-arrow-left"></i> Retour
                            </button>
                        </div>
                    </div>

                    <!-- Modale Modifier -->
                    <div id="editRapportModal-<?= $row['id']; ?>" class="custom-modal">
                        <div class="modal-content">
                            <button class="modal-close" onclick="closeModal('editRapportModal', <?= $row['id']; ?>)">&times;</button>
                            <h2>📝 Modifier le rapport</h2>
                            
                            <form method="post" action="edit_rapport_dir.php?id=<?= $row['id']; ?>&redirect=1">
                                <div class="form-group">
                                    <label>Titre du rapport :</label>
                                    <input type="text" name="titre" required value="<?= htmlspecialchars($row['titre']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Contenu :</label>
                                    <textarea name="contenu" required><?= htmlspecialchars($row['contenu']); ?></textarea>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn-primary">
                                        <i class="fas fa-save"></i> Mettre à jour
                                    </button>
                                    <button type="button" class="btn-secondary" onclick="closeModal('editRapportModal', <?= $row['id']; ?>)">
                                        <i class="fas fa-times"></i> Annuler
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucun rapport soumis</h3>
                    <p>Vous n'avez soumis aucun rapport pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="../../js/directeur_rapports.js"></script>
    <script>
        // Gestion de la modale de soumission
        document.addEventListener('DOMContentLoaded', function() {
            const soumettreModal = document.getElementById('soumettreRapportModal');
            const openBtn = document.getElementById('openSoumettreRapportModal');
            const closeBtn = document.getElementById('closeSoumettreRapportModal');
            
            if (openBtn && soumettreModal) {
                openBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    soumettreModal.style.display = 'flex';
                    document.body.style.overflow = 'hidden';
                });
            }
            
            if (closeBtn && soumettreModal) {
                closeBtn.addEventListener('click', function() {
                    soumettreModal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                });
            }
            
            // Fermer les modales en cliquant à l'extérieur
            document.querySelectorAll('.custom-modal').forEach(function(modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        modal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                    }
                });
            });
        });

        // Fonctions pour ouvrir/fermer les modales
        function openModal(modalType, id) {
            const modal = document.getElementById(`${modalType}-${id}`);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(modalType, id) {
            const modal = document.getElementById(`${modalType}-${id}`);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }
    </script>
</body>
</html>