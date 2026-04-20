<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// ✅ Rôles autorisés
$allowed_roles = ['commissaire', 'commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services', 'auditeur', 'dg', 'admin_generale'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    echo "❌ Accès refusé.";
    exit();
}

if (!isset($_GET['id'])) {
    echo "Rapport introuvable.";
    exit();
}

$rapport_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// ✅ Nouvelle requête : récupère également le titre de la recommandation sélectionnée
if (in_array($role, ['commissaire', 'commissaire_generale', 'commissaire_adj'])) {
    // Commissaire : accès uniquement à ses rapports
    $stmt = $conn->prepare("
        SELECT r.titre, r.contenu, r.date_creation, r.statut, rec.titre AS reco_titre
        FROM rapports r
        LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
        WHERE r.id = ? AND r.commissaire_id = ?
    ");
    $stmt->bind_param("ii", $rapport_id, $user_id);
} else {
    // Admin, DG, auditeur, etc. : accès à tous les rapports
    $stmt = $conn->prepare("
        SELECT r.titre, r.contenu, r.date_creation, r.statut, rec.titre AS reco_titre
        FROM rapports r
        LEFT JOIN recommandations rec ON r.recommandation_id = rec.id
        WHERE r.id = ?
    ");
    $stmt->bind_param("i", $rapport_id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Rapport introuvable ou accès refusé.";
    exit();
}

$data = $result->fetch_assoc();
$stmt->close();

// ✅ Récupérer les évaluations liées à ce rapport (uniquement les auditeurs)
$evals = $conn->prepare("
    SELECT u.nom, u.prenom, e.note, e.commentaire, e.date_evaluation
    FROM evaluations e
    JOIN users u ON e.evalueur_id = u.id
    WHERE e.rapport_id = ? AND u.role = 'auditeur'
");
$evals->bind_param("i", $rapport_id);
$evals->execute();
$eval_result = $evals->get_result();
$evals->close();

// ✅ Préparation des totaux
$total_notes = 0;
$total_evaluations = 0;

// Fonction pour déterminer la mention en fonction du pourcentage
function getMention($pourcentage) {
    if ($pourcentage >= 90) return "Excellent / Distinction / Félicitations";
    if ($pourcentage >= 80) return "Très bien";
    if ($pourcentage >= 70) return "Bien";
    if ($pourcentage >= 60) return "Assez bien";
    if ($pourcentage >= 50) return "Passable";
    if ($pourcentage >= 40) return "Insuffisant ou Ajourné";
    if ($pourcentage >= 30) return "Faible";
    if ($pourcentage >= 20) return "Très faible";
    return "Nul ou Échec total";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail du rapport</title>
    <style>
        :root {
            --bleu-obr: #002147;
            --jaune-obr: #f0ad00;
            --gris-fond: #f4f8fa;
            --gris-texte: #444;
            --vert-clair: #e8f5e9;
            --rougefonce-obr: #b22222;
            --whitebleu: #eef2f5ff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--gris-fond);
            color: var(--gris-texte);
            padding: 40px 20px;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        .card {
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
            animation: fadeIn 0.4s ease-in-out;
        }

        .card h2 {
            color: var(--rougefonce-obr);
            margin-bottom: 15px;
            font-size: 1.8rem;
        }

        .info p {
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .top-buttons {
            text-align: right;
            margin-bottom: 15px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .top-buttons a, .top-buttons button {
            background-color: var(--rougefonce-obr);
            color: white;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            border: none;
            transition: background-color 0.3s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .top-buttons a:hover, .top-buttons button:hover {
            background-color: #8b0000;
        }

        .evaluation {
            background-color: var(--vert-clair);
            border-left: 5px solid var(--jaune-obr);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            transition: transform 0.2s ease;
        }

        .evaluation:hover {
            transform: translateY(-2px);
        }

        .evaluation strong {
            color: #000;
        }

        .stats {
            background-color: #fdf3dc;
            border: 1px solid var(--jaune-obr);
            border-radius: 8px;
            padding: 15px;
            font-weight: 500;
            margin-top: 25px;
        }

        .mention {
            font-weight: bold;
            margin-top: 10px;
            padding: 8px;
            border-radius: 5px;
            text-align: center;
        }

        .mention-excellent {
            background-color: #4CAF50;
            color: white;
        }

        .mention-tres-bien {
            background-color: #8BC34A;
            color: white;
        }

        .mention-bien {
            background-color: #CDDC39;
            color: #333;
        }

        .mention-assez-bien {
            background-color: #FFEB3B;
            color: #333;
        }

        .mention-passable {
            background-color: #FFC107;
            color: #333;
        }

        .mention-insuffisant {
            background-color: #FF9800;
            color: white;
        }

        .mention-faible {
            background-color: #FF5722;
            color: white;
        }

        .mention-tres-faible {
            background-color: #f44336;
            color: white;
        }

        .mention-nul {
            background-color: #9E9E9E;
            color: white;
        }

        @media (max-width: 600px) {
            .top-buttons {
                flex-direction: column;
                text-align: center;
            }

            .top-buttons a, .top-buttons button {
                width: 100%;
                margin-bottom: 10px;
            }
        }

        @media print {
            .top-buttons {
                display: none;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="top-buttons">
        <a href="javascript:history.back()">🔙 Retour</a>
        <button onclick="window.print()">🖨️ Imprimer</button>
    </div>

    <div class="card">
        <h2><?= htmlspecialchars($data['titre']); ?></h2>

        <div class="info">
            <p><strong>Date :</strong> <?= date("d/m/Y à H:i", strtotime($data['date_creation'])); ?></p>
            <p><strong>Statut :</strong> <?= $data['statut'] ? htmlspecialchars($data['statut']) : "En attente"; ?></p>
            <p><strong>Recommandation :</strong> <?= $data['reco_titre'] ? htmlspecialchars($data['reco_titre']) : "Aucune sélectionnée"; ?></p>
        </div>

        <p style="margin-top: 20px; line-height: 1.6;">
            <?= nl2br(htmlspecialchars($data['contenu'])); ?>
        </p>
    </div>

    <div class="card">
        <h3>✅ Évaluations des auditeurs</h3>

        <?php if ($eval_result->num_rows > 0): ?>
            <?php while ($row = $eval_result->fetch_assoc()):
                $total_evaluations++;
                $total_notes += $row['note'];
            ?>
               <div class="evaluation">
                    <p><strong>Auditeur :</strong> <?= htmlspecialchars($row['nom'] . ' ' . $row['prenom']); ?></p>
                    <p><strong>Commentaire :</strong> <?= nl2br(htmlspecialchars($row['commentaire'])); ?></p>
                </div> 
            <?php endwhile; ?>

            <?php
            $moyenne = $total_evaluations > 0 ? round(($total_notes / ($total_evaluations * 10)) * 100, 2) : 0;
            $mention = getMention($moyenne);
            $mention_class = '';
            
            // Déterminer la classe CSS en fonction de la mention
            if ($moyenne >= 90) $mention_class = 'mention-excellent';
            elseif ($moyenne >= 80) $mention_class = 'mention-tres-bien';
            elseif ($moyenne >= 70) $mention_class = 'mention-bien';
            elseif ($moyenne >= 60) $mention_class = 'mention-assez-bien';
            elseif ($moyenne >= 50) $mention_class = 'mention-passable';
            elseif ($moyenne >= 40) $mention_class = 'mention-insuffisant';
            elseif ($moyenne >= 30) $mention_class = 'mention-faible';
            elseif ($moyenne >= 20) $mention_class = 'mention-tres-faible';
            else $mention_class = 'mention-nul';
            ?>

            <div class="stats">
                <div class="mention <?= $mention_class; ?>">
                    Mention : <?= $mention; ?>
                </div>
            </div>
        <?php else: ?>
            <p>⚠️ Ce rapport n'a pas encore été évalué par les auditeurs.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>