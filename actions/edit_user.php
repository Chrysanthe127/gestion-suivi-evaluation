<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin_generale") {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID utilisateur manquant.");
}

$user_id = (int)$_GET['id'];

// Infos utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Utilisateur introuvable.");
}

// Commissariat actuel
$commissariat_id = null;
$stmt = $conn->prepare("SELECT id FROM commissariats WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $commissariat_id = $row['id'];
}
$stmt->close();

// Direction actuelle
$direction_id = null;
$stmt = $conn->prepare("SELECT id FROM directions WHERE responsable_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $direction_id = $row['id'];
}
$stmt->close();

// Commissariats
$stmt_comm = $conn->prepare("SELECT id, nom_commissariat FROM commissariats");
$stmt_comm->execute();
$result_comm = $stmt_comm->get_result();
$commissariats = [];
while ($row = $result_comm->fetch_assoc()) {
    $commissariats[] = $row;
}
$stmt_comm->close();

// Directions
$stmt_dir = $conn->prepare("SELECT id, nom_direction FROM directions WHERE responsable_id IS NULL OR responsable_id = ?");
$stmt_dir->bind_param("i", $user_id);
$stmt_dir->execute();
$result_dir = $stmt_dir->get_result();
$directions = [];
while ($row = $result_dir->fetch_assoc()) {
    $directions[] = $row;
}
$stmt_dir->close();
?>

<style>
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    font-weight: 500;
    margin-bottom: 5px;
    color: #374151;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.2s ease;
    background-color: white;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.btn {
    background: #3b82f6;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}

.btn:hover {
    background: #2563eb;
    transform: translateY(-1px);
}

.hidden {
    display: none;
}

.alert {
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
}

.alert-success {
    background-color: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.alert-error {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.loading {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid #ffffff;
    border-top: 2px solid transparent;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<form id="editUserForm" method="post">
    <input type="hidden" name="user_id" value="<?= $user_id ?>">
    
    <div class="form-grid">
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required>
        </div>

        <div class="form-group">
            <label>Prénom *</label>
            <input type="text" name="prenom" value="<?= htmlspecialchars($user['prenom']) ?>" required>
        </div>

        <div class="form-group">
            <label>Téléphone</label>
            <input type="text" name="telephone" value="<?= htmlspecialchars($user['telephone']) ?>">
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>">
        </div>

        <div class="form-group">
            <label>Pays</label>
            <input type="text" name="pays" value="<?= htmlspecialchars($user['pays']) ?>">
        </div>

        <div class="form-group">
            <label>Nom d'utilisateur *</label>
            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>

        <div class="form-group">
            <label>Rôle *</label>
            <select name="role" id="role" required>
                <option value="">-- Choisir --</option>
                <option value="auditeur" <?= $user['role'] === 'auditeur' ? 'selected' : '' ?>>Auditeur</option>
                <option value="commissaire" <?= $user['role'] === 'commissaire' ? 'selected' : '' ?>>Commissaire</option>
                <option value="directeur" <?= $user['role'] === 'directeur' ? 'selected' : '' ?>>Directeur</option>
                <option value="admin_generale" <?= $user['role'] === 'admin_generale' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>

        <div class="form-group <?= !in_array($user['role'], ['auditeur', 'commissaire', 'directeur']) ? 'hidden' : '' ?>" id="commissariat_div">
            <label>Commissariat</label>
            <select name="commissariat_id">
                <option value="">-- Sélectionner --</option>
                <?php foreach ($commissariats as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($c['id'] == $commissariat_id) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nom_commissariat']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group <?= !in_array($user['role'], ['commissaire', 'directeur']) ? 'hidden' : '' ?>" id="direction_div">
            <label>Direction</label>
            <select name="direction_id">
                <option value="">-- Sélectionner --</option>
                <?php foreach ($directions as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($d['id'] == $direction_id) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['nom_direction']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <button type="submit" class="btn" id="submit-btn">
        <i class="fas fa-save"></i> Enregistrer
    </button>
</form>

<script>
function toggleFields() {
    const role = document.getElementById('role').value;
    const commissariat = document.getElementById('commissariat_div');
    const direction = document.getElementById('direction_div');

    if (role === 'auditeur') {
        commissariat.classList.remove('hidden');
        direction.classList.add('hidden');
    } else if (role === 'commissaire' || role === 'directeur') {
        commissariat.classList.remove('hidden');
        direction.classList.remove('hidden');
    } else {
        commissariat.classList.add('hidden');
        direction.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    toggleFields();
    document.getElementById('role').addEventListener('change', toggleFields);
});
</script>