<?php
/**
 * Test Simple Save - Vérifier le problème AJAX
 */

// Prevent any output before JSON
ob_start();

// Set JSON header immediately
header('Content-Type: application/json');

try {
    // Check if includes.php exists
    $includes_path = '../../../inc/includes.php';
    if (!file_exists($includes_path)) {
        throw new Exception('GLPI includes.php not found');
    }
    
    include ($includes_path);
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de configuration : ' . $e->getMessage()
    ]);
    exit;
}

// Check if user is logged in
if (!Session::getLoginUserID()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Get POST data
$incident = isset($_POST['incident']) ? (int)$_POST['incident'] : 0;
$assistance = isset($_POST['assistance']) ? (int)$_POST['assistance'] : 0;
$evolution = isset($_POST['evolution']) ? (int)$_POST['evolution'] : 0;

// Validate inputs
if ($incident < 1 || $assistance < 1 || $evolution < 1) {
    echo json_encode(['success' => false, 'message' => 'Les délais doivent être au moins 1 jour.']);
    exit;
}

// Clear any output buffer
ob_end_clean();

// Test simple - sauvegarde directe en base
try {
    global $DB;
    
    // Check if table exists
    $table_name = 'glpi_plugin_itstats_sla_delays';
    $check_table = "SHOW TABLES LIKE '$table_name'";
    $table_result = $DB->query($check_table);
    
    if (!$table_result || $DB->numrows($table_result) == 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Table SLA delays n\'existe pas'
        ]);
        exit;
    }
    
    // Check if record exists
    $check_query = "SELECT COUNT(*) as count FROM $table_name";
    $check_result = $DB->query($check_query);
    $exists = $DB->fetchAssoc($check_result)['count'] > 0;
    
    if ($exists) {
        // Update existing record
        $query = "UPDATE $table_name SET 
                 incident_delay = " . (int)$incident . ",
                 assistance_delay = " . (int)$assistance . ",
                 evolution_delay = " . (int)$evolution . ",
                 updated_at = NOW()";
    } else {
        // Insert new record
        $query = "INSERT INTO $table_name 
                 (incident_delay, assistance_delay, evolution_delay, created_at, updated_at) 
                 VALUES (" . (int)$incident . ", " . (int)$assistance . ", " . (int)$evolution . ", NOW(), NOW())";
    }
    
    $result = $DB->query($query);
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Délais SLA sauvegardés avec succès ! (Test simple)'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Erreur lors de la sauvegarde en base'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de la sauvegarde : ' . $e->getMessage()
    ]);
}
?> 