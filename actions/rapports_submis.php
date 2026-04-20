<?php 
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Rôles autorisés
$allowed_roles = ['commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1) Nombre total d'auditeurs
$stmt_auditeurs = $conn->prepare("SELECT COUNT(*) as total_auditeurs FROM users WHERE role = 'auditeur'");
$stmt_auditeurs->execute();
$res_auditeurs = $stmt_auditeurs->get_result()->fetch_assoc();
$total_auditeurs = (int)$res_auditeurs['total_auditeurs'];

// 2) Rapports soumis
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

// 3) Évaluations par rapport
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

// 4) Somme des notes par mois
$stmt_notes_mensuelles = $conn->prepare("
    SELECT YEAR(e.date_evaluation) AS annee, MONTH(e.date_evaluation) AS mois,
           SUM(e.note) AS total_notes, COUNT(e.id) AS nombre_evaluations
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

// 5) Grouper rapports par mois
$rapports_par_mois = [];
foreach ($rapports as $r) {
    $date = new DateTime($r['date_creation']);
    $key = $date->format('Y-m');
    if (!isset($rapports_par_mois[$key])) {
        $rapports_par_mois[$key] = [];
    }
    $rapports_par_mois[$key][] = $r;
}

function formatMoisAnnee($annee, $mois) {
    $moisFrancais = [
        1 => "Janvier", 2 => "Février", 3 => "Mars", 4 => "Avril", 5 => "Mai", 6 => "Juin",
        7 => "Juillet", 8 => "Août", 9 => "Septembre", 10 => "Octobre", 11 => "Novembre", 12 => "Décembre"
    ];
    return $moisFrancais[(int)$mois] . " " . $annee;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes rapports soumis</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f2f9f5; padding: 30px; }
        h2 { color: #2e8b57; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .top-left { display: flex; gap: 10px; }
        .top-left a { background: #2e8b57; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 5px; font-size: 0.9em; }
        .top-left a:hover { background: #226644; }
        .search-box input { padding: 8px; width: 250px; border: 1px solid #ccc; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; background: #fff; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: left; }
        th { background: #e0f2e9; }
        .statut { font-weight: bold; }
        .termine { color: green; }
        .attente { color: orange; }
        .aucun { color: gray; }
        .btn-action { display: inline-block; margin: 2px 4px; padding: 6px 10px; font-size: 0.85em; background: #2e8b57; color: #fff; border-radius: 4px; text-decoration: none; }
        .btn-action:hover { background: #226644; }
        .btn-danger { background: #c0392b; }
        .btn-danger:hover { background: #922b21; }
        .btn-secondary { background: #2980b9; }
        .btn-secondary:hover { background: #1f618d; }
        .btn-cancel { background: #f39c12; }
        .btn-cancel:hover { background: #d68910; }
        .month-group { margin-top: 40px; }
        .month-title { font-size: 1.2em; color: #145214; margin-bottom: 10px; }
        .totaux { font-weight: bold; margin-bottom: 15px; color: #1a7f37; }
        .message-success { color: green; font-weight: bold; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="top-left">
        <a href="rapports_submis.php">🔙 Retour</a> <!-- ✅ Correction ICI -->
        <a href="../dashboards/dashboard_<?php echo $_SESSION['role']; ?>.php">🏠 Accueil</a>
    </div>
    <div class="search-box">
        <input type="text" id="searchInput" onkeyup="rechercherRapport()" placeholder="🔍 Rechercher un rapport...">
    </div>
</div>

<h2>📂 Mes rapports soumis</h2>

<?php if (isset($_GET['success'])): ?>
    <p class="message-success">✅ Action terminée avec succès !</p>
<?php endif; ?>

<?php
if (count($rapports) === 0) {
    echo '<p>⚠️ Aucun rapport soumis pour le moment.</p>';
} else {
    foreach ($rapports_par_mois as $annee_mois => $rapports_mois) {
        list($annee, $mois) = explode('-', $annee_mois);

        $total_rapports = count($rapports_mois);
        $evals_incomplets = 0;
        $evals_complets = 0;

        foreach ($rapports_mois as $r) {
            $id_rapport = $r['id'];
            $nb_evals = $evals_par_rapport[$id_rapport] ?? 0;

            if ($nb_evals === $total_auditeurs && $total_auditeurs > 0) {
                $evals_complets++;
            } elseif ($nb_evals > 0 && $nb_evals < $total_auditeurs) {
                $evals_incomplets++;
            }
        }

        echo '<div class="month-group">';
        echo '<div class="month-title">📅 ' . formatMoisAnnee($annee, $mois) . '</div>';

        if (isset($notes_mensuelles[$annee_mois])) {
            $total_notes = $notes_mensuelles[$annee_mois]['total_notes'];
            $nombre_evaluations = $notes_mensuelles[$annee_mois]['nombre_evaluations'];
            $pourcentage = $nombre_evaluations > 0 ? ($total_notes / ($nombre_evaluations * 10)) * 100 : 0;
            echo '<div class="totaux">';
            echo "🎯 Total des notes auditeurs : <strong>" . number_format($pourcentage, 2) . "%</strong><br>";
        } else {
            echo '<div class="totaux">';
            echo "🎯 Total des notes auditeurs : <strong>0%</strong><br>";
        }

        echo "Nombre total de rapports soumis : <strong>$total_rapports</strong><br>";
        echo "Rapports évalués incomplets : <strong>$evals_incomplets</strong><br>";
        echo "Rapports évalués complets : <strong>$evals_complets</strong>";
        echo '</div>';

        echo '<table>';
        echo '<thead><tr>
                <th>Titre</th>
                <th>Date</th>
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

            echo '<td class="statut ' . ($est_evalue ? 'termine' : ($row['statut'] ? 'attente' : 'aucun')) . '">';
            if ($est_evalue) {
                echo $nb_evals === $total_auditeurs ? "✅ Évalué complet" : "⚠️ Évalué partiel";
            } elseif ($row['statut']) {
                echo "🕒 " . htmlspecialchars($row['statut']);
            } else {
                echo "⏳ En attente";
            }
            echo '</td><td>';

            if (!$est_evalue) {
                if ($row['statut'] === 'envoye_audit') {
                    echo '<a class="btn-action btn-cancel" href="cancel_submission.php?id=' . $row['id'] . '" onclick="return confirm(\'Annuler ?\');">🛑 Annuler</a> ';
                } else {
                    echo '<a class="btn-action" href="send_to_auditor.php?rapport_id=' . $row['id'] . '">📤 Envoyer</a> ';
                    echo '<a class="btn-action btn-secondary" href="edit_report.php?id=' . $row['id'] . '">✏️ Modifier</a> ';
                    echo '<a class="btn-action btn-danger" href="delete_report.php?id=' . $row['id'] . '" onclick="return confirm(\'Supprimer ?\');">❌ Supprimer</a> ';
                }
            }
            echo '<a class="btn-action" href="view_rapport_detail.php?id=' . $row['id'] . '">👁 Voir plus</a>';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
?>

<script>
function rechercherRapport() {
    const input = document.getElementById("searchInput").value.toLowerCase();
    document.querySelectorAll("tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(input) ? "" : "none";
    });
}
</script>

</body>
</html>
