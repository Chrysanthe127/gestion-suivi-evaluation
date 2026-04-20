<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

// Rôles autorisés
$allowed_roles = ['auditeur', 'dg', 'admin_generale', 'commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// 🔎 Récupérer la liste des commissaires avec leur commissariat
$commissaires = $conn->query("
    SELECT u.id, u.nom, u.prenom, u.role, c.nom_commissariat
    FROM users u
    LEFT JOIN commissariats c ON c.user_id = u.id
    WHERE u.role IN ('commissaire_generale', 'commissaire_adj', 'enquete', 'taxes', 'douanes', 'services', 'commissaire')
    ORDER BY u.nom ASC
");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titre = trim($_POST["titre"]);
    $contenu = trim($_POST["contenu"]);
    $auteur_id = $_SESSION["user_id"];
    $cibles = isset($_POST['cibles']) ? $_POST['cibles'] : [];

    if (!empty($titre) && !empty($contenu) && !empty($cibles)) {
        $stmt = $conn->prepare("INSERT INTO recommandations (titre, contenu, auteur_id, date_creation) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("ssi", $titre, $contenu, $auteur_id);

        if ($stmt->execute()) {
            $recommandation_id = $stmt->insert_id;

            $access_stmt = $conn->prepare("INSERT INTO recommandation_access (recommandation_id, user_id) VALUES (?, ?)");
            foreach ($cibles as $user_target_id) {
                $access_stmt->bind_param("ii", $recommandation_id, $user_target_id);
                $access_stmt->execute();
            }
            $access_stmt->close();

            $success = "✅ Recommandation ajoutée et assignée avec succès.";
        } else {
            $error = "❌ Erreur lors de l'ajout de la recommandation.";
        }
        $stmt->close();
    } else {
        $error = "⚠️ Veuillez remplir tous les champs et sélectionner au moins un commissaire.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une recommandation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #e0e7ff;
            --primary-dark: #3a56d5;
            --success: #10b981;
            --success-light: #d1fae5;
            --danger: #ef4444;
            --danger-light: #fee2e2;
            --warning: #f59e0b;
            --warning-light: #fef3c7;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --rounded-sm: 0.125rem;
            --rounded: 0.25rem;
            --rounded-md: 0.375rem;
            --rounded-lg: 0.5rem;
            --rounded-xl: 0.75rem;
            --rounded-2xl: 1rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--gray-100);
            color: var(--gray-800);
            line-height: 1.6;
            padding: 0;
            margin: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: var(--rounded-md);
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
            font-size: 0.875rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            box-shadow: var(--shadow);
        }

        .btn i {
            margin-right: 0.5rem;
        }

        .card {
            background-color: white;
            border-radius: var(--rounded-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .card-header {
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .card-header h2 {
            color: var(--primary);
            font-size: 1.5rem;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--rounded-md);
            font-family: inherit;
            font-size: 0.875rem;
            transition: border-color 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .checkbox-container {
            border: 1px solid var(--gray-200);
            border-radius: var(--rounded-md);
            padding: 1rem;
            max-height: 300px;
            overflow-y: auto;
            background-color: var(--gray-100);
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--gray-200);
        }

        .checkbox-item:last-child {
            border-bottom: none;
        }

        .checkbox-item label {
            margin-left: 0.75rem;
            cursor: pointer;
            flex-grow: 1;
        }

        .checkbox-item small {
            display: block;
            color: var(--gray-500);
            font-size: 0.75rem;
            margin-top: 0.25rem;
        }

        .select-all {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .select-all label {
            margin-left: 0.75rem;
            cursor: pointer;
        }

        .btn-submit {
            width: 100%;
            padding: 1rem;
            background-color: var(--success);
            color: white;
            font-weight: 600;
            font-size: 1rem;
            border-radius: var(--rounded-md);
            transition: all 0.2s ease;
        }

        .btn-submit:hover {
            background-color: #0d9e6e;
            box-shadow: var(--shadow);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--rounded-md);
            margin-bottom: 1.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        .alert-success {
            background-color: var(--success-light);
            color: var(--success);
        }

        .alert-danger {
            background-color: var(--danger-light);
            color: var(--danger);
        }

        .alert i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .card {
                padding: 1.5rem;
            }
        }
    </style>
    <script>
        function toggleAll(source) {
            const checkboxes = document.querySelectorAll('.checkbox-item input[type="checkbox"]');
            checkboxes.forEach(checkbox => { 
                checkbox.checked = source.checked;
                // Trigger change event to update UI if needed
                const event = new Event('change');
                checkbox.dispatchEvent(event);
            });
        }
    </script>
</head>
<body>

<div class="container">
    <div class="top-bar">
        <h1>Nouvelle Recommandation</h1>
        <a href="../dashboards/dashboard_<?php echo $_SESSION['role']; ?>.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
    </div>

    <div class="card">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Créer une nouvelle recommandation</h2>
        </div>

        <form method="post" action="">
            <div class="form-group">
                <label for="titre" class="form-label">Titre de la recommandation</label>
                <input type="text" id="titre" name="titre" class="form-control" placeholder="Donnez un titre clair à votre recommandation" required>
            </div>

            <div class="form-group">
                <label for="contenu" class="form-label">Contenu détaillé</label>
                <textarea id="contenu" name="contenu" class="form-control" placeholder="Décrivez en détail la recommandation..." required></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Destinataires</label>
                
                <div class="select-all">
                    <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                    <label for="selectAll">Sélectionner tous les commissaires</label>
                </div>
                
                <div class="checkbox-container">
                    <?php while ($comm = $commissaires->fetch_assoc()): ?>
                        <div class="checkbox-item">
                            <input type="checkbox" id="comm_<?= $comm['id'] ?>" name="cibles[]" value="<?= $comm['id'] ?>">
                            <label for="comm_<?= $comm['id'] ?>">
                                <?= htmlspecialchars($comm['prenom'].' '.$comm['nom']) ?>
                                <small><?= htmlspecialchars($comm['nom_commissariat'] ?? 'Pas de commissariat attribué') ?></small>
                            </label>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-paper-plane"></i> Envoyer la recommandation
            </button>
        </form>
    </div>
</div>

</body>
</html>