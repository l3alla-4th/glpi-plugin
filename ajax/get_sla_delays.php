<?php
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

// Check if user is logged in and has rights
if (!Session::getLoginUserID()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

// Clear any output buffer
ob_end_clean();

// Get SLA delays from database
try {
    $delays = PluginItstatsStats::getSLADelays();
    echo json_encode(['success' => true, 'data' => $delays]);
} catch (Exception $e) {
    error_log("SLA Delays Get Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement : ' . $e->getMessage()
    ]);
}
?> 