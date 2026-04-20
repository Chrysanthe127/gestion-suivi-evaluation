<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Vérifier si le fichier historique existe avant de l'inclure
$historique_file = '../includes/historique.php';
if (file_exists($historique_file)) {
    require_once $historique_file;
} else {
    // Fonction de fallback si le fichier n'existe pas
    function log_action($action, $user_id, $table_affectee = null, $id_entite = null, $anciennes_valeurs = null, $nouvelles_valeurs = null, $statut = 'succès', $details_erreur = null) {
        error_log("Fallback log: $action by user $user_id - $statut");
        return true;
    }
}

require_login();

// Vérifier que seul l'admin général peut accéder à cette page
if ($_SESSION['role'] !== 'admin_generale') {
    // Utilisation sécurisée de log_action avec vérification d'existence
    if (function_exists('log_action')) {
        log_action('TENTATIVE_EXPORT_NON_AUTORISE', $_SESSION['user_id'], 'export_history', null, null, null, 'échec', 'Tentative d\'export non autorisée de l\'historique');
    }
    header('Location: ../dashboards/dashboard_admin_generale.php?error=Accès+non+autorisé');
    exit();
}

// Enregistrer la tentative d'export - CORRECTION ICI: le 6ème paramètre doit être un array ou null
if (function_exists('log_action')) {
    log_action('EXPORT_HISTORIQUE', $_SESSION['user_id'], 'export_history', null, null, null, 'succès', 'Tentative d\'export de l\'historique');
}

// Récupérer les paramètres de filtrage depuis l'URL
$filter_user = isset($_GET['filter_user']) ? intval($_GET['filter_user']) : null;
$filter_action = isset($_GET['filter_action']) ? sanitize($_GET['filter_action']) : '';
$filter_table = isset($_GET['filter_table']) ? sanitize($_GET['filter_table']) : '';
$filter_date_start = isset($_GET['date_start']) ? sanitize($_GET['date_start']) : '';
$filter_date_end = isset($_GET['date_end']) ? sanitize($_GET['date_end']) : '';
$filter_status = isset($_GET['filter_status']) ? sanitize($_GET['filter_status']) : '';
$format = isset($_GET['format']) ? sanitize($_GET['format']) : 'excel';

// Construire la requête SQL avec filtres
$sql = "SELECT h.*, u.username, u.nom, u.prenom, u.role
        FROM historique h 
        LEFT JOIN users u ON h.user_id = u.id 
        WHERE 1=1";

$params = [];
$types = '';

// Appliquer les filtres
if ($filter_user) {
    $sql .= " AND h.user_id = ?";
    $params[] = $filter_user;
    $types .= 'i';
}

if (!empty($filter_action)) {
    $sql .= " AND h.action = ?";
    $params[] = $filter_action;
    $types .= 's';
}

if (!empty($filter_table)) {
    $sql .= " AND h.table_affectee = ?";
    $params[] = $filter_table;
    $types .= 's';
}

if (!empty($filter_date_start)) {
    $sql .= " AND DATE(h.date_action) >= ?";
    $params[] = $filter_date_start;
    $types .= 's';
}

if (!empty($filter_date_end)) {
    $sql .= " AND DATE(h.date_action) <= ?";
    $params[] = $filter_date_end;
    $types .= 's';
}

if (!empty($filter_status)) {
    $sql .= " AND h.statut = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$sql .= " ORDER BY h.date_action DESC";

try {
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Si aucun résultat trouvé
    if (empty($history)) {
        header('Location: history_logs.php?error=Aucune+donnée+à+exporter');
        exit();
    }
    
} catch (Exception $e) {
    error_log("Erreur lors de la récupération de l'historique pour export: " . $e->getMessage());
    header('Location: history_logs.php?error=Erreur+lors+de+la+récupération+des+données');
    exit();
}

// Préparer les données pour l'export
$export_data = [];
foreach ($history as $log) {
    $export_data[] = [
        'ID' => $log['id'],
        'Date et Heure' => $log['date_action'],
        'Utilisateur' => $log['nom'] . ' ' . $log['prenom'] . ' (' . $log['username'] . ')',
        'Rôle' => $log['role'],
        'Action' => $log['action'],
        'Table concernée' => $log['table_affectee'],
        'ID Entité' => $log['id_entite'] ?? 'N/A',
        'Anciennes valeurs' => $log['anciennes_valeurs'] ? substr(strip_tags($log['anciennes_valeurs']), 0, 200) : '',
        'Nouvelles valeurs' => $log['nouvelles_valeurs'] ? substr(strip_tags($log['nouvelles_valeurs']), 0, 200) : '',
        'Statut' => $log['statut'],
        'Détails erreur' => $log['details_erreur'] ?? '',
        'Adresse IP' => $log['ip_address'],
        'User Agent' => $log['user_agent'] ?? ''
    ];
}

// Exporter selon le format demandé
switch ($format) {
    case 'csv':
        exportCSV($export_data);
        break;
    case 'json':
        exportJSON($export_data);
        break;
    case 'pdf':
        exportPDF($export_data);
        break;
    case 'excel':
    default:
        exportExcel($export_data);
        break;
}

// Fonction d'export Excel
function exportExcel($data) {
    $filename = 'historique_activites_' . date('Y-m-d_H-i-s') . '.xlsx';
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    // Créer un fichier temporaire
    $temp_file = tempnam(sys_get_temp_dir(), 'history_export');
    $handle = fopen($temp_file, 'w');
    
    // Entêtes
    $headers = array_keys($data[0]);
    fputcsv($handle, $headers, "\t");
    
    // Données
    foreach ($data as $row) {
        fputcsv($handle, $row, "\t");
    }
    
    fclose($handle);
    
    readfile($temp_file);
    unlink($temp_file);
    exit();
}

// Fonction d'export CSV
function exportCSV($data) {
    $filename = 'historique_activites_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Entêtes
    fputcsv($output, array_keys($data[0]));
    
    // Données
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// Fonction d'export JSON
function exportJSON($data) {
    $filename = 'historique_activites_' . date('Y-m-d_H-i-s') . '.json';
    
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

// Fonction d'export PDF (basique)
function exportPDF($data) {
    $filename = 'historique_activites_' . date('Y-m-d_H-i-s') . '.pdf';
    
    // Générer un PDF simple avec HTML
    $html = generatePDFHTML($data);
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Utiliser mPDF si disponible, sinon générer un HTML simple
    if (class_exists('Mpdf\Mpdf')) {
        exportPDFWithMPDF($html, $filename);
    } else {
        // Fallback: générer un HTML simple
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="' . str_replace('.pdf', '.html', $filename) . '"');
        echo $html;
    }
    exit();
}

// Générer le HTML pour le PDF
function generatePDFHTML($data) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Historique des Activités</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #2c3e50; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .header { text-align: center; margin-bottom: 30px; }
            .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Historique des Activités</h1>
            <p>Export généré le ' . date('d/m/Y à H:i:s') . '</p>
            <p>Nombre d\'enregistrements : ' . count($data) . '</p>
        </div>
        <table>
            <thead>
                <tr>';
    
    // Entêtes
    if (!empty($data)) {
        foreach (array_keys($data[0]) as $header) {
            $html .= '<th>' . htmlspecialchars($header) . '</th>';
        }
    }
    
    $html .= '</tr>
            </thead>
            <tbody>';
    
    // Données
    foreach ($data as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>' . htmlspecialchars($cell) . '</td>';
        }
        $html .= '</tr>';
    }
    
    $html .= '</tbody>
        </table>
        <div class="footer">
            <p>Export généré par le système OBR - ' . date('Y') . '</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

// Export PDF avec mPDF (si disponible)
function exportPDFWithMPDF($html, $filename) {
    try {
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'orientation' => 'L'
        ]);
        
        $mpdf->SetTitle('Historique des Activités');
        $mpdf->SetAuthor('Système OBR');
        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, 'D');
    } catch (Exception $e) {
        error_log("Erreur génération PDF: " . $e->getMessage());
        // Fallback vers HTML
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="' . str_replace('.pdf', '.html', $filename) . '"');
        echo $html;
    }
}

// Fermer la connexion
$conn->close();