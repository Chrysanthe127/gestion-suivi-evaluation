<?php 
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$allowed_roles = ['auditeur', 'dg'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';
$evalueur_id = $_SESSION["user_id"];
$is_auditeur = ($_SESSION['role'] === 'auditeur');

// 🔍 Commissariat de l'auditeur connecté
$commissariat_id = null;
$stmt = $conn->prepare("SELECT commissariat_id FROM auditeur_commissariat WHERE auditeur_id = ?");
$stmt->bind_param("i", $evalueur_id);
$stmt->execute();
$stmt->bind_result($commissariat_id);
$stmt->fetch();
$stmt->close();

if (!$commissariat_id) {
    die("❌ Aucun commissariat assigné à cet auditeur.");
}

// 🔍 Liste de tous les auditeurs sauf l'utilisateur connecté
$auditeurs_commissariat = [];
$stmt = $conn->prepare("
    SELECT u.id, u.nom, u.prenom 
    FROM users u 
    WHERE u.role = 'auditeur' 
    AND u.id != ?
");
$stmt->bind_param("i", $evalueur_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $auditeurs_commissariat[] = $row;
}
$stmt->close();

// ✅ Enregistrement d'une évaluation
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["rapport_id"])) {
    $rapport_id = intval($_POST["rapport_id"]);
    $commentaire = trim($_POST["commentaire"]);
    $note = intval($_POST["note"]);
    $auditeur_delegue_id = isset($_POST['auditeur_delegue_id']) && is_numeric($_POST['auditeur_delegue_id']) ? intval($_POST['auditeur_delegue_id']) : null;

    if (!empty($commentaire) && $note >= 1 && $note <= 10) {
        // Vérifier que l'auditeur a le droit d'évaluer ce rapport
        $check_access = $conn->prepare("
            SELECT r.id, r.auditeur_delegue_id FROM rapports r
            JOIN users u ON r.commissaire_id = u.id
            JOIN commissariats c ON c.user_id = u.id
            WHERE r.id = ? AND (c.id = ? OR r.auditeur_delegue_id = ?)
        ");
        $check_access->bind_param("iii", $rapport_id, $commissariat_id, $evalueur_id);
        $check_access->execute();
        $check_access->bind_result($rapport_id_check, $current_delegue_id);
        $check_access->fetch();
        $check_access->close();

        if (!$rapport_id_check) {
            $error = "❌ Vous n'avez pas la permission d'évaluer ce rapport.";
        } else {
            // Vérifier si l'évaluation existe déjà
            $check = $conn->prepare("SELECT id FROM evaluations WHERE rapport_id = ? AND evalueur_id = ?");
            $check->bind_param("ii", $rapport_id, $evalueur_id);
            $check->execute();
            $check->store_result();

            if ($check->num_rows === 0) {
                // Si un délégué est choisi et différent de l'actuel
                if ($auditeur_delegue_id && $auditeur_delegue_id != $current_delegue_id) {
                    // Mettre à jour le rapport avec le nouvel auditeur délégué
                    $update = $conn->prepare("UPDATE rapports SET auditeur_delegue_id = ? WHERE id = ?");
                    $update->bind_param("ii", $auditeur_delegue_id, $rapport_id);
                    $update->execute();
                    $update->close();
                    
                    // Journaliser la délégation (CORRIGÉ)
                    $conn->query("INSERT INTO historique (user_id, action, table_affectee, id_entite, anciennes_valeurs) 
                                 VALUES ($evalueur_id, 'delegation', 'rapport', $rapport_id, 
                                 'Délégation à l\\'auditeur $auditeur_delegue_id')");
                    
                    // Si le rapport était précédemment délégué à quelqu'un d'autre
                    if ($current_delegue_id && $current_delegue_id != $auditeur_delegue_id) {
                        // Supprimer toute évaluation existante du précédent auditeur
                        $conn->query("DELETE FROM evaluations WHERE rapport_id = $rapport_id AND evalueur_id = $current_delegue_id");
                    }
                }

                $stmt = $conn->prepare("INSERT INTO evaluations (rapport_id, evalueur_id, commentaire, note, date_evaluation) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("iisi", $rapport_id, $evalueur_id, $commentaire, $note);

                if ($stmt->execute()) {
                    $success = "✅ Évaluation enregistrée avec succès.";
                } else {
                    $error = "❌ Erreur lors de l'enregistrement.";
                }
                $stmt->close();
            } else {
                $error = "⚠️ Vous avez déjà évalué ce rapport.";
            }
            $check->close();
        }
    } else {
        $error = "❗ Tous les champs sont obligatoires avec une note entre 1 et 10.";
    }
}

// 🔍 Rapports non évalués (MODIFICATION PRINCIPALE - CORRIGÉ)
$stmt = $conn->prepare("
    SELECT r.id, r.titre, r.contenu, r.date_creation,
           u.nom, u.prenom, c.id AS rapport_commissariat_id, c.nom_commissariat,
           rec.titre AS titre_recommandation,
           r.auditeur_delegue_id,
           CASE 
               WHEN r.auditeur_delegue_id = ? THEN 4  -- Délégué à moi (priorité max)
               WHEN r.auditeur_delegue_id IS NOT NULL THEN 3  -- Délégué à quelqu'un d'autre
               WHEN c.id = ? THEN 2  -- Rapport de mon commissariat
               WHEN EXISTS (
                   SELECT 1 FROM historique 
                   WHERE table_affectee = 'rapport' 
                   AND id_entite = r.id 
                   AND action = 'delegation_pending'
                   AND user_id = ?
               ) THEN 1  -- En cours de délégation
               ELSE 0  -- Autres rapports
           END AS priorite
    FROM rapports r
    JOIN users u ON r.commissaire_id = u.id
    JOIN commissariats c ON c.user_id = u.id
    LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
    WHERE r.id NOT IN (
        SELECT rapport_id FROM evaluations
    )
    AND (
        -- Soit le rapport n'est pas délégué
        r.auditeur_delegue_id IS NULL
        -- Soit il est délégué à l'utilisateur actuel
        OR r.auditeur_delegue_id = ?
        -- Soit il est délégué à quelqu'un d'autre mais l'utilisateur actuel est l'évaluateur principal
        OR (
            r.auditeur_delegue_id IS NOT NULL 
            AND c.id = ?
        )
    )
    ORDER BY 
        priorite DESC,
        CASE WHEN c.id = ? THEN 0 ELSE 1 END,
        r.date_creation DESC
");
$stmt->bind_param("iiiiii", 
    $evalueur_id, $commissariat_id, $evalueur_id,
    $evalueur_id, $commissariat_id,
    $commissariat_id);
$stmt->execute();
$rapports = $stmt->get_result();

// Fonction helper pour obtenir le nom d'un auditeur
function get_auditeur_name($conn, $auditeur_id) {
    if (!$auditeur_id) return 'un auditeur';
    $stmt = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
    $stmt->bind_param("i", $auditeur_id);
    $stmt->execute();
    $stmt->bind_result($nom, $prenom);
    $stmt->fetch();
    $stmt->close();
    return htmlspecialchars(trim($prenom . ' ' . $nom));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Évaluer un rapport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../css/evaluateReport.css" rel="stylesheet">
</head>
<body>

<div class="container">
    <?php if ($is_auditeur): ?>
        <!-- Menu visible uniquement par l'auditeur -->
        <div class="menu-fixed">
            <div class="menu-content">
                <a href="../dashboards/dashboard_auditeur.php" class="sidebar-logo" style="display: flex; align-items: center; gap: 12px; padding: 12px 0; text-decoration: none;">
                    <img src="../assets/obr.png" alt="Logo" class="sidebar-logo-img" style="height: 42px; width: 42px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: #fff;">
                    <span class="sidebar-logo-text" style="font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 1.18rem; color: #222;">
                        Gestion <span style="color: #0d6efd;">Suivi</span> <span style="color: #198754;">OBR</span>
                    </span>
                </a>
                <a href="../actions/listes_recommendation.php" class="menu-btn">
                    <i class="fas fa-list-check"></i> Recommandations
                </a>
                <a href="../actions/evaluate_report.php" class="menu-btn active">
                    <i class="fas fa-star"></i> Évaluer rapports
                </a>
                <a href="../actions/see_evaluations.php" class="menu-btn">
                    <i class="fas fa-file-alt"></i> Mes évaluations
                </a>
                <a href="../actions/all_evaluated_reports.php" class="menu-btn">
                    <i class="fas fa-folder-open"></i> Tous les rapports
                </a>
                <a href="../logout.php" class="menu-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="main-content">
        <div class="header">
            <h2><i class="fas fa-star"></i> Évaluer les Rapports</h2>
            
            <div class="top-actions">
                
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($rapports->num_rows > 0): ?>
            <div class="rapports-grid">
                <?php while ($rapport = $rapports->fetch_assoc()): ?>
                <?php
                    $deja_delegate = $rapport['auditeur_delegue_id'] !== null;
                    $est_delegue_au_moi = ($rapport['auditeur_delegue_id'] == $evalueur_id);
                    $peut_evaluer = ($rapport['rapport_commissariat_id'] == $commissariat_id) || $est_delegue_au_moi;
                    $en_cours_delegation = ($rapport['priorite'] == 1);
                    $mon_commissariat = ($rapport['rapport_commissariat_id'] == $commissariat_id);
                    
                    // Déterminer le label de priorité
                    $priority_labels = [
                        4 => ['label' => '🔄 Délégué à vous', 'class' => 'label-4'],
                        3 => ['label' => '↗️ Délégué à ' . get_auditeur_name($conn, $rapport['auditeur_delegue_id']), 'class' => 'label-3'],
                        2 => ['label' => '🏢 Votre commissariat', 'class' => 'label-2'],
                        1 => ['label' => '⏳ En cours de délégation', 'class' => 'label-1'],
                        0 => ['label' => '', 'class' => '']
                    ];
                    $current_priority = $rapport['priorite'];
                ?>

                <div class="rapport-card priority-<?= $current_priority ?>" data-rapport-id="<?= $rapport['id'] ?>">
                    <?php if ($current_priority > 0): ?>
                        <div class="priority-label <?= $priority_labels[$current_priority]['class'] ?>">
                            <?= $priority_labels[$current_priority]['label'] ?>
                        </div>
                    <?php endif; ?>

                    <h3 class="rapport-title"><?= htmlspecialchars($rapport['titre']) ?></h3>
                    
                    <div class="rapport-meta">
                        <div class="meta-item">
                            <i class="fas fa-user"></i>
                            <span><?= htmlspecialchars($rapport['nom'] . ' ' . $rapport['prenom']) ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-building"></i>
                            <span><?= htmlspecialchars($rapport['nom_commissariat'] ?? 'Non attribué') ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-file-alt"></i>
                            <span><?= htmlspecialchars($rapport['titre_recommandation'] ?? 'Aucune sélectionnée') ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span><?= date("d/m/Y", strtotime($rapport['date_creation'])) ?></span>
                        </div>
                    </div>

                    <div class="rapport-content">
                        <?= nl2br(htmlspecialchars($rapport['contenu'])) ?>
                    </div>

                    <?php if ($peut_evaluer): ?>
                        <form method="post" class="evaluation-form" data-rapport-id="<?= $rapport['id'] ?>">
                            <input type="hidden" name="rapport_id" value="<?= htmlspecialchars($rapport['id']) ?>">

                            <div class="form-group">
                                <label><i class="fas fa-comment"></i> Commentaire :</label>
                                <textarea name="commentaire" rows="3" required></textarea>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-star"></i> Note (1 à 10) :</label>
                                <input type="number" name="note" min="1" max="10" required>
                            </div>

                            <?php if ($mon_commissariat): ?>
                                <div class="form-group">
                                    <label><i class="fas fa-user-friends"></i> Sélectionner un auditeur délégué (optionnel) :</label>
                                    <select name="auditeur_delegue_id"
                                            id="select-delegue-<?= $rapport['id'] ?>"
                                            onchange="handleDelegationChange(<?= $rapport['id'] ?>, this.value)">
                                        <option value="">-- Aucun --</option>
                                        <?php foreach ($auditeurs_commissariat as $a): 
                                            $stmt = $conn->prepare("SELECT 1 FROM rapports WHERE auditeur_delegue_id = ? AND id = ?");
                                            $stmt->bind_param("ii", $a['id'], $rapport['id']);
                                            $stmt->execute();
                                            $deja_delegue_pour_ce_rapport = $stmt->get_result()->num_rows > 0;
                                            $stmt->close();
                                        ?>
                                            <option value="<?= htmlspecialchars($a['id']) ?>" <?= $deja_delegue_pour_ce_rapport ? 'disabled' : '' ?>>
                                                <?= htmlspecialchars($a['prenom'] . ' ' . $a['nom']) ?>
                                                <?= $deja_delegue_pour_ce_rapport ? ' (déjà délégué pour ce rapport)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <div id="delegation-actions-<?= $rapport['id'] ?>" class="delegation-actions" style="display: none;">
                                        <button type="button" onclick="confirmDelegation(<?= $rapport['id'] ?>)" class="btn btn-confirm">
                                            <i class="fas fa-check"></i> Confirmer la délégation
                                        </button>
                                        <button type="button" onclick="cancelDelegation(<?= $rapport['id'] ?>)" class="btn btn-cancel">
                                            <i class="fas fa-times"></i> Annuler
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-submit">
                                <i class="fas fa-save"></i> Enregistrer l'évaluation
                            </button>

                            <?php if ($deja_delegate && $mon_commissariat): ?>
                                <a href="cancel_send_audit.php?rapport_id=<?= $rapport['id'] ?>" class="btn btn-cancel-delegation"
                                   onclick="return confirm('Voulez-vous vraiment annuler la délégation de ce rapport ?');">
                                    <i class="fas fa-ban"></i> Annuler la délégation
                                </a>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        <div class="note-disabled">
                            <i class="fas fa-info-circle"></i> Vous ne pouvez pas évaluer ce rapport.
                        </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <p>✅ Vous avez évalué tous les rapports disponibles.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Gestion dynamique de la délégation
function handleDelegationChange(rapportId, auditeurId) {
    const actionsDiv = document.getElementById(`delegation-actions-${rapportId}`);
    
    if (auditeurId) {
        actionsDiv.style.display = 'block';
        fetch('mark_pending_delegation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `rapport_id=${rapportId}`
        });
    } else {
        actionsDiv.style.display = 'none';
        fetch('cancel_pending_delegation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `rapport_id=${rapportId}`
        });
    }
}

function confirmDelegation(rapportId) {
    const select = document.getElementById(`select-delegue-${rapportId}`);
    const auditeurId = select.value;
    
    if (!auditeurId) {
        alert("Veuillez sélectionner un auditeur");
        return;
    }

    if (confirm("Confirmez-vous la délégation de ce rapport ?")) {
        fetch('deleguer_auditeur.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `rapport_id=${rapportId}&delegue_id=${auditeurId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert("Erreur: " + (data.message || "Échec de la délégation"));
            }
        });
    }
}

function cancelDelegation(rapportId) {
    const select = document.getElementById(`select-delegue-${rapportId}`);
    select.value = "";
    handleDelegationChange(rapportId, "");
}

// Trier les rapports par priorité au chargement
document.addEventListener('DOMContentLoaded', function() {    
    const container = document.querySelector('.rapports-grid');
    const rapports = Array.from(document.querySelectorAll('.rapport-card'));
    
    rapports.sort((a, b) => {
        const prioA = parseInt(a.className.match(/priority-(\d)/)[1]);
        const prioB = parseInt(b.className.match(/priority-(\d)/)[1]);
        return prioB - prioA;
    });
    
    rapports.forEach(rapport => {
        container.appendChild(rapport);
    });
});

// Gestion de la soumission du formulaire
document.querySelectorAll('.evaluation-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const rapportId = this.dataset.rapportId;
        
        const rapportDiv = document.querySelector(`.rapport-card[data-rapport-id="${rapportId}"]`);
        if (rapportDiv) {
            rapportDiv.classList.add('hidden');
            
            setTimeout(() => {
                rapportDiv.remove();
                
                if (document.querySelectorAll('.rapport-card:not(.hidden)').length === 0) {
                    const noReportsMsg = document.createElement('div');
                    noReportsMsg.className = 'empty-state';
                    noReportsMsg.innerHTML = '<i class="fas fa-check-circle"></i><p>✅ Vous avez évalué tous les rapports disponibles.</p>';
                    document.querySelector('.rapports-grid').appendChild(noReportsMsg);
                }
            }, 500);
        }
        
        fetch('evaluate_report.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            if (!html.includes('✅ Évaluation enregistrée avec succès')) {
                const errorMatch = html.match(/<div class='message error'>(.*?)<\/div>/);
                if (errorMatch) {
                    alert(errorMatch[1]);
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Une erreur est survenue lors de l\'envoi de l\'évaluation');
        });
    });
});
</script>
</body>
</html>