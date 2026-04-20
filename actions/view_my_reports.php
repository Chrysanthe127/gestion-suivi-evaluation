<?php  
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Ajout du rôle "commissaire" qui correspond à la douane selon ta base
$allowed_roles = ['commissaire', 'commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 🔁 Définir la page de retour dynamiquement selon le rôle
$dashboard_page = "../dashboards/dashboard_";
if ($_SESSION['role'] == 'commissaire') {
    $dashboard_page .= "commissaire.php"; // redirect vers commissaire si commissaire
} else {
    $dashboard_page .= $_SESSION['role'] . ".php";
}

// 1) Récupérer le nombre total d'auditeurs
$stmt_auditeurs = $conn->prepare("SELECT COUNT(*) as total_auditeurs FROM users WHERE role = 'auditeur'");
$stmt_auditeurs->execute();
$res_auditeurs = $stmt_auditeurs->get_result()->fetch_assoc();
$total_auditeurs = (int)$res_auditeurs['total_auditeurs'];
$stmt_auditeurs->close();

// 2) Récupérer tous les rapports (envoyés ou non) triés par date décroissante
$stmt = $conn->prepare("
    SELECT r.id, r.titre, r.statut, r.date_creation,
           u.nom AS commissaire_nom, u.prenom AS commissaire_prenom
    FROM rapports r
    JOIN users u ON r.commissaire_id = u.id
    WHERE r.commissaire_id = ?
    ORDER BY r.date_creation DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rapports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 3) Récupérer le nombre d'évaluations par rapport
$stmt_eval_count = $conn->prepare("
    SELECT rapport_id, COUNT(*) AS nb_evals
    FROM evaluations
    GROUP BY rapport_id
");
$stmt_eval_count->execute();
$res_eval_count = $stmt_eval_count->get_result();

$evals_par_rapport = [];
while ($row = $res_eval_count->fetch_assoc()) {
    $evals_par_rapport[$row['rapport_id']] = (int)$row['nb_evals'];
}

// 4) Récupérer la somme des notes et le nombre d'évaluations par mois pour les rapports du commissaire
$stmt_notes_mensuelles = $conn->prepare("
    SELECT YEAR(e.date_evaluation) AS annee, MONTH(e.date_evaluation) AS mois,
           SUM(e.note) AS total_notes,
           COUNT(e.id) AS nombre_evaluations
    FROM rapports r
    JOIN evaluations e ON r.id = e.rapport_id
    WHERE r.commissaire_id = ?
    GROUP BY annee, mois
");
$stmt_notes_mensuelles->bind_param("i", $user_id);
$stmt_notes_mensuelles->execute();
$res_notes_mensuelles = $stmt_notes_mensuelles->get_result();

$notes_mensuelles = [];
while ($row = $res_notes_mensuelles->fetch_assoc()) {
    $key = $row['annee'] . '-' . str_pad($row['mois'], 2, '0', STR_PAD_LEFT);
    $notes_mensuelles[$key] = [
        'total_notes' => (float)$row['total_notes'],
        'nombre_evaluations' => (int)$row['nombre_evaluations'],
    ];
}

// 5) Grouper rapports par année-mois et compter les rapports envoyés uniquement pour le total
$rapports_par_mois = [];
$rapports_envoyes_par_mois = [];

foreach ($rapports as $r) {
    $date = new DateTime($r['date_creation']);
    $key = $date->format('Y-m');
    if (!isset($rapports_par_mois[$key])) {
    $rapports_par_mois[$key] = [];
    $rapports_envoyes_par_mois[$key] = 0;
    }
    $rapports_par_mois[$key][] = $r;

    // Comptage des rapports envoyés uniquement
    if ($r['statut'] === 'envoye_audit') {
        $rapports_envoyes_par_mois[$key]++;
    }
}

function formatMoisAnnee($annee, $mois) {
    $moisFrancais = [
        1 => "Janvier", 2 => "Février", 3 => "Mars", 4 => "Avril", 5 => "Mai", 6 => "Juin",
        7 => "Juillet", 8 => "Août", 9 => "Septembre", 10 => "Octobre", 11 => "Novembre", 12 => "Décembre"
    ];
    return $moisFrancais[(int)$mois] . " " . $annee;
}

// Récupérer les compteurs pour le menu
$nb_rapports_submis = count($rapports);
$nb_recommandations_recues = 0; // À adapter selon votre logique
$nb_rapports_directeurs_recus = 0; // À adapter selon votre logique
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes rapports soumis</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/viewMyReports.css" rel="stylesheet">
   
</head>

<body>
    <!-- Menu horizontal en haut -->
    <nav class="reports-nav">
        <div class="reports-nav-container">
            <div class="reports-nav-logo">
                <a href="<?php echo $dashboard_page; ?>" class="reports-logo-link">
                    <img src="../assets/obr.png" alt="Logo" class="reports-logo-img">
                    <span class="reports-logo-text">
                        Gestion <span>Suivi</span> OBR
                    </span>
                </a>
            </div>
            <div class="reports-nav-links">
                <a href="../actions/view_my_reports.php" class="reports-nav-btn active">
                    <i class="fas fa-folder-open"></i> Mes rapports (<?php echo $nb_rapports_submis; ?>)
                </a>
                <a href="../actions/view_recommendations.php" class="reports-nav-btn">
                    <i class="fas fa-sticky-note"></i> Recommandations (<?php echo $nb_recommandations_recues; ?>)
                </a>
                <a href="../actions/view_rapports_com_directeur.php" class="reports-nav-btn">
                    <i class="fas fa-chart-bar"></i> Rapports directeurs (<?php echo $nb_rapports_directeurs_recus; ?>)
                </a>
                <div class="reports-logout-container">
                    <a href="../logout.php" class="reports-nav-btn reports-logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
            <button class="reports-nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <div class="reports-main-content">
        <div class="reports-top-bar">
           <!-- <div class="reports-top-left">
                <a href="../dashboards/dashboard_<?php echo $_SESSION['role']; ?>.php" class="reports-btn reports-btn-back">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div> -->
            <div class="reports-search-box">
                <i class="fas fa-search reports-search-icon"></i>
                <input type="text" id="searchInput" onkeyup="rechercherRapport()" placeholder="Rechercher un rapport...">
            </div>
        </div>

        <h2 class="reports-h2"><i class="fas fa-folder-open"></i> Mes rapports soumis</h2>

        <!-- SOUMETTRE UN RAPPORT -->
        <!-- Bouton pour ouvrir la modale -->
        <div class="reports-submit-container">
            <button type="button" class="reports-btn reports-btn-submit" id="openSubmitModal">
            <i class="fas fa-upload"></i>
            <span>Soumettre un rapport</span>
            </button>
            </div>

            <?php
            // Traitement de la soumission du formulaire de la modale
            if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['titre'], $_POST['contenu'], $_POST['reponse_requise'])) {
                $titre = trim($_POST["titre"]);
                $contenu = trim($_POST["contenu"]);
                $recommandation_id = intval($_POST['reponse_requise']);
                $commissaire_id = $_SESSION["user_id"];

                if (!empty($titre) && !empty($contenu) && $recommandation_id > 0) {
                    // Vérifier que la recommandation est bien accessible à ce commissaire et non archivée
                    $stmt_check = $conn->prepare("SELECT 1 FROM recommandation_access ra JOIN recommandations r ON ra.recommandation_id = r.id WHERE ra.user_id = ? AND ra.recommandation_id = ? AND r.statut != 'archivee'");
                    $stmt_check->bind_param("ii", $commissaire_id, $recommandation_id);
                    $stmt_check->execute();
                    $stmt_check->store_result();
                    if ($stmt_check->num_rows > 0) {
                        $stmt_check->close();
                        // Insérer le rapport
                        $stmt = $conn->prepare("INSERT INTO rapports (titre, contenu, commissaire_id, recommandation_id, date_creation) VALUES (?, ?, ?, ?, NOW())");
                        $stmt->bind_param("ssii", $titre, $contenu, $commissaire_id, $recommandation_id);
                        if ($stmt->execute()) {
                            $stmt->close();
                            // Retirer la recommandation de la liste d'accès
                            $delete_access = $conn->prepare("DELETE FROM recommandation_access WHERE recommandation_id = ? AND user_id = ?");
                            $delete_access->bind_param("ii", $recommandation_id, $commissaire_id);
                            $delete_access->execute();
                            $delete_access->close();
                            header("Location: view_my_reports.php?success=" . urlencode("✅ Rapport soumis avec succès. La recommandation a été retirée."));
                            exit();
                        } else {
                            header("Location: view_my_reports.php?error=" . urlencode("❌ Erreur lors de la soumission."));
                            exit();
                        }
                    } else {
                        $stmt_check->close();
                        header("Location: view_my_reports.php?error=" . urlencode("❗ Recommandation invalide ou déjà utilisée."));
                        exit();
                    }
                } else {
                    header("Location: view_my_reports.php?error=" . urlencode("❗ Tous les champs sont obligatoires."));
                    exit();
                }
            }
            ?>

            <!-- Modale de soumission de rapport (formulaire intégré) -->
            <div id="submitModal" class="reports-modal">
                <div class="reports-modal-content">
                    <span class="reports-modal-close" id="closeSubmitModal">&times;</span>
                    <h3 class="reports-modal-title"><i class="fas fa-upload"></i> Soumettre un rapport</h3>
                    <?php
                    // Affichage des messages de succès/erreur si besoin
                    if (!empty($_GET['success'])) {
                        echo "<div class='message success'>" . htmlspecialchars($_GET['success']) . "</div>";
                    }
                    if (!empty($_GET['error'])) {
                        echo "<div class='message error'>" . htmlspecialchars($_GET['error']) . "</div>";
                    }

                    // Récupérer les recommandations pour ce commissaire (celles qui ne sont pas déjà utilisées)
                    $recommandations_modal = [];
                    $commissaire_id_modal = $_SESSION["user_id"];
                    $sql_modal = "
                        SELECT r.id, r.titre
                        FROM recommandations r
                        JOIN recommandation_access ra ON r.id = ra.recommandation_id
                        WHERE ra.user_id = ? AND r.statut != 'archivee'
                    ";
                    $stmt_modal = $conn->prepare($sql_modal);
                    $stmt_modal->bind_param("i", $commissaire_id_modal);
                    $stmt_modal->execute();
                    $result_modal = $stmt_modal->get_result();
                    while ($row = $result_modal->fetch_assoc()) {
                        $recommandations_modal[] = $row;
                    }
                    $stmt_modal->close();
                    ?>
                    <form method="post" action="">
                        <label for="titre">Titre du rapport :</label>
                        <input type="text" id="titre" name="titre" required>

                        <label for="contenu">Contenu :</label>
                        <textarea id="contenu" name="contenu" rows="6" required></textarea>

                        <label for="reponse_requise">Choisir la recommandation :</label>
                        <select name="reponse_requise" id="reponse_requise" required>
                            <option value="">-- Sélectionnez une recommandation --</option>
                            <?php foreach ($recommandations_modal as $rec): ?>
                                <option value="<?= $rec['id'] ?>"><?= htmlspecialchars($rec['titre']) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="reports-btn-submit-modal">
                            <i class="fas fa-paper-plane"></i> Soumettre
                        </button>
                    </form>
                    <?php // <-- Add this closing PHP tag to properly close the PHP block ?>
                </div>
            </div>

            <style>
            .reports-submit-container {
                display: flex;
                justify-content: flex-end;
                margin-bottom: 24px;
            }
            .reports-btn-submit {
                background: #b22222;
                color: #fff;
                font-weight: 600;
                padding: 10px 22px;
                border-radius: 6px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                box-shadow: 0 2px 8px rgba(30,136,229,0.08);
                transition: background 0.2s;
                border: none;
                cursor: pointer;
            }
            .reports-btn-submit:hover, .reports-btn-submit:focus {
                background: #1565c0;
                color: #fff;
                text-decoration: none;
            }
            .reports-btn-submit i {
                font-size: 1.1em;
            }

            /* Modale */
            .reports-modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0; top: 0;
                width: 100%; height: 100%;
                overflow: auto;
                background: rgba(30, 136, 229, 0.15);
            }
            .reports-modal-content {
                background: #fff;
                margin: 60px auto;
                padding: 32px 28px 24px 28px;
                border-radius: 10px;
                max-width: 400px;
                box-shadow: 0 8px 32px rgba(30,136,229,0.18);
                position: relative;
                text-align: center;
            }
            .reports-modal-close {
                position: absolute;
                top: 14px; right: 18px;
                font-size: 1.6em;
                color: #888;
                cursor: pointer;
                transition: color 0.2s;
            }
            .reports-modal-close:hover {
                color: #1e88e5;
            }
            .reports-modal-title {
                margin-bottom: 18px;
                font-size: 1.2em;
                color: #b22222;
                font-weight: 600;
            }
            .reports-btn-submit-modal {
                background: #b22222;
                color: #fff;
                font-weight: 600;
                padding: 10px 22px;
                border-radius: 6px;
                border: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                cursor: pointer;
                transition: background 0.2s;
                margin-top: 10px;
            }
            .reports-btn-submit-modal:hover, .reports-btn-submit-modal:focus {
                background: #1565c0;
                color: #fff;
            }
            .reports-modal-content label {
                display: block;
                text-align: left;
                margin-bottom: 6px;
                font-weight: 500;
                color: #333;
            }
            .reports-modal-content input[type="text"],
            .reports-modal-content textarea,
            .reports-modal-content select {
                width: 100%;
                padding: 8px 10px;
                margin-bottom: 14px;
                border: 1px solid #cfd8dc;
                border-radius: 5px;
                font-size: 1em;
                background: #f7fafd;
            }
            .message.success {
                background: #e8f5e9;
                color: #388e3c;
                padding: 8px 12px;
                border-radius: 5px;
                margin-bottom: 10px;
                font-size: 0.97em;
            }
            .message.error {
                background: #ffebee;
                color: #c62828;
                padding: 8px 12px;
                border-radius: 5px;
                margin-bottom: 10px;
                font-size: 0.97em;
            }
            </style>

            <script>
            // Ouvrir la modale
            document.getElementById('openSubmitModal').onclick = function() {
                document.getElementById('submitModal').style.display = 'block';
            };
            // Fermer la modale
            document.getElementById('closeSubmitModal').onclick = function() {
                document.getElementById('submitModal').style.display = 'none';
            };
            // Fermer si clic en dehors
            window.onclick = function(event) {
                let modal = document.getElementById('submitModal');
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            };
            </script>




        <?php
        if (count($rapports) === 0) {
            echo '<div class="reports-empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Aucun rapport soumis pour le moment.</p>
                  </div>';
        } else {
            foreach ($rapports_par_mois as $annee_mois => $rapports_mois) {
                list($annee, $mois) = explode('-', $annee_mois);

                $total_rapports_envoyes = $rapports_envoyes_par_mois[$annee_mois];
                $evals_complets = 0;

                foreach ($rapports_mois as $r) {
                    $id_rapport = $r['id'];
                    $nb_evals = $evals_par_rapport[$id_rapport] ?? 0;

                    if ($nb_evals > 0) {
                        $evals_complets++;
                    }
                }

                echo '<div class="reports-month-group">';
                echo '<div class="reports-month-title"><i class="fas fa-calendar"></i> ' . formatMoisAnnee($annee, $mois) . '</div>';

                // Affichage du total de pourcentage de notes
                echo '<div class="reports-totaux">';
                if (isset($notes_mensuelles[$annee_mois])) {
                    $total_notes = $notes_mensuelles[$annee_mois]['total_notes'];
                    $nombre_evaluations = $notes_mensuelles[$annee_mois]['nombre_evaluations'];
                    $pourcentage = $nombre_evaluations > 0 ? ($total_notes / ($nombre_evaluations * 10)) * 100 : 0;
                    echo '<div class="reports-stat-item"><i class="fas fa-chart-line"></i> Total des notes auditeurs : <strong>' . number_format($pourcentage, 2) . '%</strong></div>';
                } else {
                    echo '<div class="reports-stat-item"><i class="fas fa-chart-line"></i> Total des notes auditeurs : <strong>0%</strong></div>';
                }

                echo '<div class="reports-stat-item"><i class="fas fa-file-alt"></i> Rapports soumis : <strong>' . $total_rapports_envoyes . '</strong></div>';
                echo '<div class="reports-stat-item"><i class="fas fa-check-circle"></i> Rapports évalués : <strong>' . $evals_complets . '</strong></div>';
                echo '</div>';

                // Affichage tableau rapports
                echo '<div class="reports-table-container">';
                echo '<table class="reports-table">';
                echo '<thead><tr>
                        <th>Titre</th>
                        <th>Date de soumission</th>
                        <th>Statut</th>
                        <th>Action</th>
                      </tr></thead><tbody>';

                foreach ($rapports_mois as $row) {
                    $id = $row['id'];
                    $nb_evals = $evals_par_rapport[$id] ?? 0;
                    $est_evalue = ($nb_evals > 0);
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($row['titre']) . '</td>';
                    echo '<td>' . date("d/m/Y à H:i", strtotime($row['date_creation'])) . '</td>';

                    // Statut d'évaluation
                    echo '<td class="reports-statut ' . ($est_evalue ? 'reports-termine' : ($row['statut'] ? 'reports-attente' : 'reports-aucun')) . '">';
                    if ($est_evalue) {
                        echo '<i class="fas fa-check-circle"></i> Déjà évalué par l\'audit';
                    } elseif ($row['statut'] === 'envoye_audit') {
                        echo '<i class="fas fa-clock"></i> En attente d\'évaluation';
                    } else {
                        echo '<i class="fas fa-clock"></i> En attente d\'envoi à l\'audit';
                    }
                    echo '</td><td>';

                    // Actions selon statut
                    echo '<div class="reports-action-buttons">';
                    if (!$est_evalue) {
                        if ($row['statut'] === 'envoye_audit') {
                            echo '<a class="reports-btn-action reports-btn-cancel" href="cancel_submission.php?id=' . $row['id'] . '" onclick="return confirm(\'Annuler l\\\'envoi ?\');">
                                    <i class="fas fa-ban"></i> 
                                  </a>';
                        } else {
                            echo '<a class="reports-btn-action reports-btn-send" href="send_to_auditor.php?rapport_id=' . $row['id'] . '">
                                    <i class="fas fa-paper-plane"></i> 
                                  </a>';
                            echo '<a class="reports-btn-action reports-btn-edit" href="edit_report.php?id=' . $row['id'] . '">
                                    <i class="fas fa-edit"></i> 
                                  </a>';
                            echo '<a class="reports-btn-action reports-btn-delete" href="delete_report.php?id=' . $row['id'] . '" onclick="return confirm(\'Supprimer ?\');">
                                    <i class="fas fa-trash"></i> 
                                  </a>';
                        }
                    }
                    echo '<a class="reports-btn-action reports-btn-view" href="view_rapport_detail.php?id=' . $row['id'] . '">
                            <i class="fas fa-eye"></i> 
                          </a>';
                    echo '</div>';
                    echo '</td></tr>';
                }
                echo '</tbody></table>';
                echo '</div>';

                echo '</div>';
            }
        }
        ?>
    </div>

    <script>
    function rechercherRapport() {
        let input = document.getElementById("searchInput").value.toLowerCase();
        let rows = document.querySelectorAll(".reports-table tbody tr");
        rows.forEach(row => {
            let texte = row.innerText.toLowerCase();
            row.style.display = texte.includes(input) ? "" : "none";
        });
    }

    // Gestion de l'ouverture/fermeture du menu sur mobile
    document.addEventListener('DOMContentLoaded', function() {
        const navToggle = document.getElementById('navToggle');
        const navLinks = document.querySelector('.reports-nav-links');
        
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', function() {
                navLinks.classList.toggle('show');
            });
            
            // Fermer le menu en cliquant à l'extérieur
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.reports-nav-links') && !e.target.closest('#navToggle')) {
                    navLinks.classList.remove('show');
                }
            });
            
            // Fermer le menu en appuyant sur la touche Échap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    navLinks.classList.remove('show');
                }
            });
        }
    });
    </script>
</body>
</html>