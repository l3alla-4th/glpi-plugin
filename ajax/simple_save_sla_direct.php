<?php
// Prevent any output before JSON
ob_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display errors for AJAX

// Set JSON header immediately
header('Content-Type: application/json');

// Configuration de la base de données
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'glpi';

try {
    // Connexion à la base de données
    $mysqli = new mysqli($host, $username, $password, $database);
    
    if ($mysqli->connect_error) {
        throw new Exception("Erreur de connexion: " . $mysqli->connect_error);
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

    // Check if record exists
    $checkQuery = "SELECT COUNT(*) as count FROM glpi_plugin_itstats_sla_delays";
    $checkResult = $mysqli->query($checkQuery);
    $exists = $checkResult->fetch_assoc()['count'] > 0;

    if ($exists) {
        // Update existing record
        $stmt = $mysqli->prepare("UPDATE glpi_plugin_itstats_sla_delays SET incident_delay = ?, assistance_delay = ?, evolution_delay = ?, updated_at = NOW()");
        $stmt->bind_param("iii", $incident, $assistance, $evolution);
    } else {
        // Insert new record
        $stmt = $mysqli->prepare("INSERT INTO glpi_plugin_itstats_sla_delays (incident_delay, assistance_delay, evolution_delay, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        $stmt->bind_param("iii", $incident, $assistance, $evolution);
    }

    $result = $stmt->execute();
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Délais SLA sauvegardés avec succès !']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la sauvegarde : ' . $mysqli->error]);
    }
    
    $mysqli->close();
    
} catch (Exception $e) {
    // Log error and return error response
    error_log("SLA Delays Save Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de la sauvegarde : ' . $e->getMessage()
    ]);
}
?> 