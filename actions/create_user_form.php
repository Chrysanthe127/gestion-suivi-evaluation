<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';

// Seul l'admin général peut accéder à cette page
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Si c'est une requête GET, afficher le formulaire
if ($_SERVER["REQUEST_METHOD"] == "GET") {
    // Récupérer la liste des commissariats et directions
    $stmt_commissariats = $conn->prepare("SELECT id, nom_commissariat FROM commissariats");
    $stmt_commissariats->execute();
    $result_commissariats = $stmt_commissariats->get_result();
    
    $stmt_directions = $conn->prepare("SELECT id, nom_direction FROM directions WHERE responsable_id IS NULL");
    $stmt_directions->execute();
    $result_directions = $stmt_directions->get_result();
    ?>
    
    <form method="post" action="create_user_form.php" class="register-form" id="createUserForm">
        <div class="form-grid">
            <div class="form-group">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" id="nom" name="nom" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" id="prenom" name="prenom" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="telephone" class="form-label">Téléphone</label>
                <input type="text" id="telephone" name="telephone" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="pays" class="form-label">Pays</label>
                <input type="text" id="pays" name="pays" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="username" class="form-label">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="role" class="form-label">Rôle</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="">-- Sélectionner --</option>
                    <option value="auditeur">Auditeur</option>
                    <option value="commissaire">Commissaire</option>
                    <option value="commissaire_general">Commissaire Général</option>
                    <option value="directeur">Directeur</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="form-group" id="commissariat_div">
                <label for="commissariat_id" class="form-label">Commissariat</label>
                <select id="commissariat_id" name="commissariat_id" class="form-control">
                    <option value="">-- Sélectionner --</option>
                    <?php while ($row = $result_commissariats->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nom_commissariat']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group" id="direction_div">
                <label for="direction_id" class="form-label">Direction</label>
                <select id="direction_id" name="direction_id" class="form-control">
                    <option value="">-- Sélectionner --</option>
                    <?php while ($row = $result_directions->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nom_direction']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group full-width">
            <button type="submit" class="btn">
                <i class="fas fa-save"></i> Créer le compte
            </button>
        </div>
    </form>

    <script>
    // Gestion dynamique des champs en fonction du rôle sélectionné
    document.addEventListener('DOMContentLoaded', function() {
        const roleSelect = document.getElementById('role');
        const commissariatDiv = document.getElementById('commissariat_div');
        const directionDiv = document.getElementById('direction_div');
        const commissariatSelect = document.getElementById('commissariat_id');
        const directionSelect = document.getElementById('direction_id');

        if (roleSelect && commissariatDiv && directionDiv) {
            roleSelect.addEventListener('change', function() {
                const role = this.value;
                
                // Masquer tous les champs par défaut
                commissariatDiv.style.display = 'none';
                directionDiv.style.display = 'none';
                commissariatSelect.removeAttribute('required');
                directionSelect.removeAttribute('required');
                
                // Afficher les champs appropriés en fonction du rôle
                if (role === 'commissaire' || role === 'auditeur') {
                    commissariatDiv.style.display = 'block';
                    commissariatSelect.setAttribute('required', 'required');
                }
                
                if (role === 'directeur') {
                    commissariatDiv.style.display = 'block';
                    directionDiv.style.display = 'block';
                    commissariatSelect.setAttribute('required', 'required');
                    directionSelect.setAttribute('required', 'required');
                }
                
                if (role === 'commissaire_general' || role === 'admin') {
                    // Pas de champs spécifiques requis pour ces rôles
                }
            });
            
            // Déclencher l'événement change au chargement de la page
            roleSelect.dispatchEvent(new Event('change'));
        }
    });
    </script>
    <?php
    exit();
}

// Si c'est une requête POST, traiter le formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    $nom = trim($_POST["nom"]);
    $prenom = trim($_POST["prenom"]);
    $telephone = trim($_POST["telephone"]);
    $email = trim($_POST["email"]);
    $pays = trim($_POST["pays"]);
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $role = $_POST["role"];

    $commissariat_id = !empty($_POST["commissariat_id"]) ? $_POST["commissariat_id"] : NULL;
    $direction_id = !empty($_POST["direction_id"]) ? $_POST["direction_id"] : NULL;

    // Validation des champs obligatoires
    if (empty($nom) || empty($prenom) || empty($username) || empty($password) || empty($role)) {
        $response['message'] = "Tous les champs obligatoires doivent être remplis";
        echo json_encode($response);
        exit();
    }

    // Validation spécifique pour les directeurs
    if ($role === 'directeur' && (empty($commissariat_id) || empty($direction_id))) {
        $response['message'] = "Pour le rôle directeur, vous devez sélectionner un commissariat ET une direction";
        echo json_encode($response);
        exit();
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $response['message'] = "Ce nom d'utilisateur existe déjà";
        echo json_encode($response);
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $conn->begin_transaction();

    try {
        $insert = $conn->prepare("INSERT INTO users (nom, prenom, telephone, pays, username, email, password, motdepasse_clair, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->bind_param("sssssssss", $nom, $prenom, $telephone, $pays, $username, $email, $hashed_password, $password, $role);
        $insert->execute();
        $user_id = $insert->insert_id;

        if ($role === 'directeur') {
            if ($direction_id) {
                $update_direction = $conn->prepare("UPDATE directions SET responsable_id = ? WHERE id = ?");
                $update_direction->bind_param("ii", $user_id, $direction_id);
                $update_direction->execute();
                $update_direction->close();
            }
            if ($commissariat_id) {
                $check_table = $conn->query("SHOW TABLES LIKE 'commissariat_directeur'");
                if ($check_table->num_rows == 0) {
                    $conn->query("CREATE TABLE commissariat_directeur (id INT AUTO_INCREMENT PRIMARY KEY, commissariat_id INT NOT NULL, directeur_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
                }
                $insert_commissariat_directeur = $conn->prepare("INSERT INTO commissariat_directeur (commissariat_id, directeur_id) VALUES (?, ?)");
                $insert_commissariat_directeur->bind_param("ii", $commissariat_id, $user_id);
                $insert_commissariat_directeur->execute();
                $insert_commissariat_directeur->close();
            }
        }

        if ($role === 'commissaire') {
            if ($commissariat_id) {
                $update_commissaire = $conn->prepare("UPDATE commissariats SET user_id = ? WHERE id = ?");
                $update_commissaire->bind_param("ii", $user_id, $commissariat_id);
                $update_commissaire->execute();
                $update_commissaire->close();
            }
            if ($direction_id) {
                $update_direction = $conn->prepare("UPDATE directions SET responsable_id = ? WHERE id = ?");
                $update_direction->bind_param("ii", $user_id, $direction_id);
                $update_direction->execute();
                $update_direction->close();
            }
        }

        if ($role === 'auditeur') {
            if ($commissariat_id) {
                $conn->query("CREATE TABLE IF NOT EXISTS auditeur_commissariat (id INT AUTO_INCREMENT PRIMARY KEY, auditeur_id INT NOT NULL, commissariat_id INT NOT NULL)");
                $insert_link = $conn->prepare("INSERT INTO auditeur_commissariat (auditeur_id, commissariat_id) VALUES (?, ?)");
                $insert_link->bind_param("ii", $user_id, $commissariat_id);
                $insert_link->execute();
                $insert_link->close();
            }
        }

        $conn->commit();
        $_SESSION['success'] = "Utilisateur créé avec succès";
        $response['success'] = true;
        $response['message'] = "Utilisateur créé avec succès";
        echo json_encode($response);
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $response['message'] = "Erreur lors de la création : " . $e->getMessage();
        echo json_encode($response);
        exit();
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}
?>