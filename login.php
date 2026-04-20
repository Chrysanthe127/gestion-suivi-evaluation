<?php
session_start();
require_once 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $username_db, $password_hash, $role);
        $stmt->fetch();

        if (password_verify($password, $password_hash)) {
            session_regenerate_id(true); // Sécurité : éviter session fixation
            $_SESSION["user_id"] = $id;
            $_SESSION["username"] = $username_db;
            $_SESSION["role"] = $role;

            switch ($role) {
                case 'admin':
                case 'admin_generale':
                    header("Location: dashboards/dashboard_admin_generale.php");
                    exit();

                case 'commissaire':
                case 'commissaire_generale':
                    // Vérifier le commissariat
                    $stmt_comm = $conn->prepare("SELECT nom_commissariat FROM commissariats WHERE user_id = ?");
                    $stmt_comm->bind_param("i", $id);
                    $stmt_comm->execute();
                    $result_comm = $stmt_comm->get_result();
                    $commissariat = $result_comm->fetch_assoc();
                    $stmt_comm->close();

                    if ($commissariat) {
                        $_SESSION['commissariat'] = $commissariat['nom_commissariat'];

                        // Si le nom du commissariat contient 'générale', rediriger vers dashboard_commissaire_generale.php
                        if (stripos($commissariat['nom_commissariat'], 'générale') !== false) {
                            header("Location: dashboards/dashboard_commissaire_generale.php");
                            exit();
                        }
                    } else {
                        $_SESSION['commissariat'] = 'Commissariat inconnu';
                    }

                    // Rediriger le commissaire normal vers sa page commune
                    header("Location: dashboards/dashboard_commissaire.php");
                    exit();

                case 'directeur':
                    // Récupérer la direction liée au directeur
                    $stmt_dir = $conn->prepare("SELECT nom_direction FROM directions WHERE responsable_id = ?");
                    $stmt_dir->bind_param("i", $id);
                    $stmt_dir->execute();
                    $result_dir = $stmt_dir->get_result();
                    $direction = $result_dir->fetch_assoc();
                    $stmt_dir->close();

                    if ($direction) {
                        $_SESSION['direction'] = $direction['nom_direction'];
                    } else {
                        $_SESSION['direction'] = 'Aucune direction associée';
                    }

                    // Rediriger tous les directeurs vers une seule page d'accueil
                    header("Location: dashboards/dashboard_directeur.php");
                    exit();

                case 'dg':
                    // Exemple : DG reste inchangé ici
                    header("Location: dashboards/dashboard_dg.php");
                    exit();

                case 'auditeur':
                    header("Location: dashboards/dashboard_auditeur.php");
                    exit();

                default:
                    $error = "Rôle inconnu.";
            }
        } else {
            $error = "❌ Mot de passe incorrect.";
        }
    } else {
        $error = "❌ Nom d'utilisateur non trouvé.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - OBR Suivi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #790d55ff;
            --primary-light: #e0e7ff;
            --primary-dark: #3a56d5;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --rounded-sm: 0.125rem;
            --rounded: 0.25rem;
            --rounded-md: 0.375rem;
            --rounded-lg: 0.5rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--gray-100);
            color: var(--gray-700);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
            background-image: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            border-radius: var(--rounded-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .login-header {
            background-color: var(--primary);
            color: white;
            padding: 1.75rem;
            text-align: center;
        }

        .login-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-header h1 i {
            margin-right: 0.75rem;
        }

        .login-body {
            padding: 2rem;
        }

        .error-message {
            background-color: var(--danger);
            color: white;
            padding: 0.75rem;
            border-radius: var(--rounded);
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
        }

        .error-message i {
            margin-right: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--gray-600);
            font-size: 0.875rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            cursor: pointer;
            background: none;
            border: none;
            outline: none;
        }

        .toggle-password:hover {
            color: var(--gray-600);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 2.5rem 0.75rem 2.5rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--rounded);
            font-family: inherit;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .btn {
            width: 100%;
            padding: 0.875rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: var(--rounded);
            font-family: inherit;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn:hover {
            background-color: var(--primary-dark);
        }

        .btn i {
            margin-right: 0.75rem;
        }

        .login-footer {
            text-align: center;
            padding: 1rem;
            font-size: 0.875rem;
            color: var(--gray-500);
            border-top: 1px solid var(--gray-200);
        }

        .login-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                max-width: 100%;
            }
            
            .login-header {
                padding: 1.5rem;
            }
            
            .login-body {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-lock"></i> Connexion OBR Suivi</h1>
        </div>
        
        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form action="login.php" method="post">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" class="form-control" placeholder="Entrez votre nom d'utilisateur" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fas fa-key"></i>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Entrez votre mot de passe" required>
                        <button type="button" class="toggle-password" aria-label="Afficher le mot de passe">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>
        </div>
        
        <div class="login-footer">
           <!--<p>Besoin d'aide ? <a href="contacter_admin.php">Contactez l'administrateur</a></p>-->
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.querySelector('.toggle-password');
            const passwordInput = document.getElementById('password');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Changer l'icône
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        });
    </script>
</body>
</html>