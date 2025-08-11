<?php
// Prevent any output before JSON
ob_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display errors for AJAX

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

// Check if user is logged in and has rights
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

// Save to database using the stats class
try {
    $result = PluginItstatsStats::saveSLADelays($incident, $assistance, $evolution);
    echo json_encode($result);
} catch (Exception $e) {
    // Log error and return error response
    error_log("SLA Delays Save Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de la sauvegarde : ' . $e->getMessage()
    ]);
}
?> 