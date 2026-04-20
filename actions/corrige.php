<?php 
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Rôles autorisés
$allowed_roles = ['auditeur', 'dg'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';
$evalueur_id = $_SESSION["user_id"];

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
                    
                    // Journaliser la délégation
                    $conn->query("INSERT INTO historique (utilisateur_id, action, cible_type, cible_id, details) 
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

// 🔍 Rapports non évalués avec nouvelle logique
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
                   WHERE cible_type = 'rapport' 
                   AND cible_id = r.id 
                   AND action = 'delegation_pending'
                   AND utilisateur_id = ?
               ) THEN 1  -- En cours de délégation
               ELSE 0  -- Autres rapports
           END AS priorite
    FROM rapports r
    JOIN users u ON r.commissaire_id = u.id
    JOIN commissariats c ON c.user_id = u.id
    LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
    WHERE r.id NOT IN (
        SELECT rapport_id FROM evaluations WHERE evalueur_id = ?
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
            AND r.id NOT IN (
                SELECT rapport_id FROM evaluations 
                WHERE evalueur_id = r.auditeur_delegue_id
            )
        )
    )
    ORDER BY 
        priorite DESC,  -- Priorité la plus haute en premier
        CASE WHEN c.id = ? THEN 0 ELSE 1 END,  -- Rapports de mon commissariat d'abord
        r.date_creation DESC
");
$stmt->bind_param("iiiiiii", 
    $evalueur_id, $commissariat_id, $evalueur_id, 
    $evalueur_id, $evalueur_id, $commissariat_id,
    $commissariat_id);
$stmt->execute();
$rapports = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Évaluer un rapport</title>
    <link rel="stylesheet" href="../css/style.css">
<style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #f4faff; }
        .rapport {
            background-color: white;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 10px;
            box-shadow: 0 0 8px rgba(0,0,0,0.05);
            transition: all 0.5s ease;
        }
        .rapport.hidden {
            opacity: 0;
            height: 0;
            padding: 0;
            margin: 0;
            overflow: hidden;
        }
        textarea, input[type="number"], select {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            margin-bottom: 10px;
        }
        button {
            background-color: #28a745;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background-color: #1e7e34;
        }
        .message {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        .nav-btns {
            margin-bottom: 20px;
        }
        .nav-btns a {
            display: inline-block;
            margin-right: 10px;
            padding: 8px 12px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .nav-btns a:hover {
            background-color: #0056b3;
        }
        .meta { font-size: 0.95em; color: #555; }
        .note-disabled {
            background-color: #eee;
            color: #777;
            padding: 10px;
            border-radius: 5px;
            font-style: italic;
        }
        /* Styles pour les priorités */
        .priority-4 { /* Délégué à moi */
            border-left: 5px solid #28a745;
            background-color: #e8f4ee;
        }
        .priority-3 { /* Délégué à autre */
            border-left: 5px solid #17a2b8;
            background-color: #e2f3f7;
        }
        .priority-2 { /* Mon commissariat */
            border-left: 5px solid #007bff;
            background-color: #e7f1ff;
        }
        .priority-1 { /* En cours de délégation */
            border-left: 5px solid #ffc107;
            background-color: #fff3cd;
        }
        .priority-0 { /* Autres */
            border-left: 5px solid #6c757d;
        }
        .priority-label {
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8em;
            margin-bottom: 8px;
            display: inline-block;
        }
        .label-4 { background-color: #28a745; color: white; }
        .label-3 { background-color: #17a2b8; color: white; }
        .label-2 { background-color: #007bff; color: white; }
        .label-1 { background-color: #ffc107; color: #212529; }
        /* Style pour les options désactivées */
        select option:disabled {
            color: #999;
            background-color: #f5f5f5;
        }
    </style>
</head>
<body>

<div class="nav-btns">
    <a href="javascript:history.back()">🔙 Retour</a>
    <a href="../dashboards/dashboard_auditeur.php">🏠 Accueil</a>
</div>

<h2>📊 Évaluer les Rapports</h2>

<?php if (!empty($error)) echo "<div class='message error'>" . htmlspecialchars($error) . "</div>"; ?>
<?php if (!empty($success)) echo "<div class='message success'>" . htmlspecialchars($success) . "</div>"; ?>

<?php if ($rapports->num_rows > 0): ?>
    <?php while ($rapport = $rapports->fetch_assoc()): ?>
    <?php
        $deja_delegate = $rapport['auditeur_delegue_id'] !== null;
        $est_delegue_au_moi = ($rapport['auditeur_delegue_id'] == $evalueur_id);
        $peut_evaluer = ($rapport['rapport_commissariat_id'] == $commissariat_id) || $est_delegue_au_moi;
        $en_cours_delegation = ($rapport['priorite'] == 1);
        $mon_commissariat = ($rapport['rapport_commissariat_id'] == $commissariat_id);
        
        // Déterminer le label de priorité
        $priority_labels = [
            4 => ['label' => '🔄 Auditeur qui suit les rapports de ' . htmlspecialchars($rapport['nom_commissariat']) . '  Délégué à vous ', 'class' => 'label-4'],
            3 => [
                'label' => '↗️ Délégué à l\'auditeur ' 

                    . (function() use ($conn, $rapport) {
                        $auditeur_nom = '';
                        $auditeur_prenom = '';
                        if ($rapport['auditeur_delegue_id']) {
                            $stmt = $conn->prepare("SELECT nom, prenom FROM users WHERE id = ?");
                            $stmt->bind_param("i", $rapport['auditeur_delegue_id']);
                            $stmt->execute();
                            $stmt->bind_result($auditeur_nom, $auditeur_prenom);
                            $stmt->fetch();
                            $stmt->close();
                        }
                        return htmlspecialchars(trim($auditeur_prenom . ' ' . $auditeur_nom));
                    })(),
                'class' => 'label-3'
            ],
            2 => ['label' => '🏢 Votre commissariat', 'class' => 'label-2'],
            1 => ['label' => '⏳ En cours de délégation', 'class' => 'label-1'],
            0 => ['label' => '', 'class' => '']
        ];
        $current_priority = $rapport['priorite'];
    ?>

    <div class="rapport priority-<?= $current_priority ?>" data-rapport-id="<?= $rapport['id'] ?>">
        <?php if ($current_priority > 0): ?>
            <div class="priority-label <?= $priority_labels[$current_priority]['class'] ?>">
                <?= $priority_labels[$current_priority]['label'] ?>
            </div>
        <?php endif; ?>

        <h3><?= htmlspecialchars($rapport['titre']) ?></h3>
        <p class="meta">
            <strong>Commissaire :</strong> <?= htmlspecialchars($rapport['nom'] . ' ' . $rapport['prenom']) ?><br>
            <strong>Commissariat :</strong> <?= htmlspecialchars($rapport['nom_commissariat'] ?? 'Non attribué') ?><br>
            <strong>Recommandation :</strong> <?= htmlspecialchars($rapport['titre_recommandation'] ?? 'Aucune sélectionnée') ?><br>
            <strong>Date :</strong> <?= date("d/m/Y", strtotime($rapport['date_creation'])) ?>
        </p>
        <p><?= nl2br(htmlspecialchars($rapport['contenu'])) ?></p>

        <?php if ($peut_evaluer): ?>
            <form method="post" class="evaluation-form" data-rapport-id="<?= $rapport['id'] ?>">
                <input type="hidden" name="rapport_id" value="<?= htmlspecialchars($rapport['id']) ?>">

                <label>🗨️ Commentaire :</label>
                <textarea name="commentaire" rows="3" required></textarea>

                <label>🔢 Note (1 à 10) :</label>
                <input type="number" name="note" min="1" max="10" required>

                <?php if ($mon_commissariat): ?>
                    <label>👤 Sélectionner un auditeur délégué (optionnel) :</label>
                    <select name="auditeur_delegue_id"
                            id="select-delegue-<?= $rapport['id'] ?>"
                            onchange="handleDelegationChange(<?= $rapport['id'] ?>, this.value)">
                        <option value="">-- Aucun --</option>
                        <?php foreach ($auditeurs_commissariat as $a): 
                            // Vérifier uniquement si l'auditeur est déjà délégué pour CE rapport spécifique
                            $stmt = $conn->prepare("SELECT 1 FROM rapports WHERE auditeur_delegue_id = ? AND id = ?");
                            $stmt->bind_param("ii", $a['id'], $rapport['id']);
                            $stmt->execute();
                            $deja_delegue_pour_ce_rapport = $stmt->get_result()->num_rows > 0;
                            $stmt->close();
                        ?>
                            <option value="<?= htmlspecialchars($a['id']) ?>" <?= $deja_delegue_pour_ce_rapport ? 'disabled' : '' ?>>
                                <?php
                                // Récupérer le commissariat de cet auditeur
                                $commissariat_nom = '';
                                $stmt_comm = $conn->prepare("SELECT c.nom_commissariat FROM auditeur_commissariat ac JOIN commissariats c ON ac.commissariat_id = c.id WHERE ac.auditeur_id = ?");
                                $stmt_comm->bind_param("i", $a['id']);
                                $stmt_comm->execute();
                                $stmt_comm->bind_result($commissariat_nom);
                                $stmt_comm->fetch();
                                $stmt_comm->close();
                                ?>
                                <?= htmlspecialchars($commissariat_nom) ?> - <?= htmlspecialchars($a['prenom'] . ' ' . $a['nom']) ?>
                                <?= $deja_delegue_pour_ce_rapport ? ' (déjà délégué pour ce rapport)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div id="delegation-actions-<?= $rapport['id'] ?>" style="display: none; margin-top: 10px;">
                        <button type="button" onclick="confirmDelegation(<?= $rapport['id'] ?>)" 
                                style="background-color: #17a2b8;">
                            ✅ Confirmer la délégation
                        </button>
                        <button type="button" onclick="cancelDelegation(<?= $rapport['id'] ?>)" 
                                style="background-color: #6c757d; margin-left: 10px;">
                            ❌ Annuler
                        </button>
                    </div>
                <?php endif; ?>

                <button type="submit" style="margin-top: 15px;">
                    💾 Enregistrer l'évaluation
                </button>

                <?php if ($deja_delegate && $mon_commissariat): ?>
                    <a href="cancel_send_audit.php?rapport_id=<?= $rapport['id'] ?>"
                       style="display:inline-block; margin-top:8px; background-color:#dc3545; color:white; padding:8px 12px; border-radius:5px; text-decoration:none;"
                       onclick="return confirm('Voulez-vous vraiment annuler la délégation de ce rapport ?');">
                        🚫 Annuler la délégation
                    </a>
                <?php endif; ?>
            </form>
        <?php else: ?>
            <div class="note-disabled">
                Vous ne pouvez pas évaluer ce rapport car il ne relève pas de votre commissariat et il n'est pas délégué.
            </div>
        <?php endif; ?>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>✅ Vous avez évalué tous les rapports disponibles.</p>
<?php endif; ?>

<script>
// Gestion dynamique de la délégation
function handleDelegationChange(rapportId, auditeurId) {
    const actionsDiv = document.getElementById(`delegation-actions-${rapportId}`);
    
    if (auditeurId) {
        actionsDiv.style.display = 'block';
        // Marquer comme en cours de délégation
        fetch('mark_pending_delegation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `rapport_id=${rapportId}`
        });
    } else {
        actionsDiv.style.display = 'none';
        // Supprimer le statut en cours de délégation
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

// Supprimer la fonction disableAlreadyDelegatedOptions() car nous ne voulons plus désactiver globalement

// Appeler la fonction au chargement de la page
document.addEventListener('DOMContentLoaded', function() {    
    const container = document.querySelector('body');
    const rapports = Array.from(document.querySelectorAll('.rapport'));
    
    // Trier par priorité (au cas où le tri SQL ne serait pas suffisant)
    rapports.sort((a, b) => {
        const prioA = parseInt(a.className.match(/priority-(\d)/)[1]);
        const prioB = parseInt(b.className.match(/priority-(\d)/)[1]);
        return prioB - prioA;
    });
    
    // Réinsérer dans le DOM dans le nouvel ordre
    rapports.forEach(rapport => {
        container.appendChild(rapport);
    });
});

// Intercepter la soumission du formulaire d'évaluation
document.querySelectorAll('.evaluation-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const rapportId = this.dataset.rapportId;
        const auditeurDelegueId = formData.get('auditeur_delegue_id');
        
        // Masquer immédiatement le rapport avec une animation
        const rapportDiv = document.querySelector(`.rapport[data-rapport-id="${rapportId}"]`);
        if (rapportDiv) {
            rapportDiv.classList.add('hidden');
            
            // Supprimer complètement l'élément après l'animation
            setTimeout(() => {
                rapportDiv.remove();
                
                // Afficher un message si plus aucun rapport n'est visible
                if (document.querySelectorAll('.rapport:not(.hidden)').length === 0) {
                    const noReportsMsg = document.createElement('p');
                    noReportsMsg.textContent = '✅ Vous avez évalué tous les rapports disponibles.';
                    document.querySelector('h2').insertAdjacentElement('afterend', noReportsMsg);
                }
            }, 500);
        }
        
        // Envoyer l'évaluation au serveur
        fetch('evaluate_report.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            // Vérifier si l'évaluation a réussi
            if (!html.includes('✅ Évaluation enregistrée avec succès')) {
                // Afficher les erreurs s'il y en a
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