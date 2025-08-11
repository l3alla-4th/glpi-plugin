<?php
// Prevent any output before JSON
ob_start();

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
    
    // Clear any output buffer
    ob_end_clean();

    // Get SLA delays from database
    $query = "SELECT * FROM glpi_plugin_itstats_sla_delays LIMIT 1";
    $result = $mysqli->query($query);
    
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $delays = [
            'incident' => (int)$data['incident_delay'],
            'assistance' => (int)$data['assistance_delay'],
            'evolution' => (int)$data['evolution_delay']
        ];
        echo json_encode(['success' => true, 'data' => $delays]);
    } else {
        // Return default values if no data exists
        $delays = [
            'incident' => 1,
            'assistance' => 5,
            'evolution' => 15
        ];
        echo json_encode(['success' => true, 'data' => $delays]);
    }
    
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("SLA Delays Get Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement : ' . $e->getMessage()
    ]);
}
?> 