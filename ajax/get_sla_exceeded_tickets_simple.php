<?php
// Simplified AJAX endpoint for SLA exceeded tickets
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Log for debugging
error_log("SLA endpoint called with parameters: " . json_encode($_GET));

// Database connection
$host = 'localhost';
$dbname = 'glpi';
$username = 'root';
$password = '';

try {
    error_log("Connecting to database...");
    $mysqli = new mysqli($host, $username, $password, $dbname);
    
    if ($mysqli->connect_error) {
        throw new Exception("Connection failed: " . $mysqli->connect_error);
    }
    
    error_log("Database connected successfully");
    
    // Récupérer les paramètres
    $technician = $_GET['technician'] ?? '';
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    
    error_log("Parameters: technician=$technician, start_date=$start_date, end_date=$end_date");
    
    if (empty($technician)) {
        http_response_code(400);
        echo json_encode(['error' => 'Technician name is required']);
        exit;
    }
    
    // Construire la requête
    $where = "t.status IN (1,2,3,4)";
    $params = [];
    
    if (!empty($start_date)) {
        $where .= " AND t.date >= ?";
        $params[] = $start_date . ' 00:00:00';
    }
    if (!empty($end_date)) {
        $where .= " AND t.date <= ?";
        $params[] = $end_date . ' 23:59:59';
    }
    
    error_log("Where clause: $where");
    error_log("Parameters count: " . count($params));
    
    // Récupérer les délais SLA depuis la base de données
    $sla_query = "SELECT incident, assistance, evolution FROM glpi_plugin_itstats_sla_delays LIMIT 1";
    $sla_result = $mysqli->query($sla_query);
    
    $incident_sla = 1;
    $assistance_sla = 1;
    $evolution_sla = 1;
    
    if ($sla_result && $sla_result->num_rows > 0) {
        $sla_row = $sla_result->fetch_assoc();
        $incident_sla = $sla_row['incident'] ?? 1;
        $assistance_sla = $sla_row['assistance'] ?? 1;
        $evolution_sla = $sla_row['evolution'] ?? 1;
        error_log("SLA delays: incident=$incident_sla, assistance=$assistance_sla, evolution=$evolution_sla");
    } else {
        error_log("No SLA delays found, using defaults");
    }
    
    // Requête principale
    $query = "
        SELECT 
            t.id,
            t.name as ticket_name,
            t.type,
            t.date,
            t.status,
            CASE 
                WHEN t.type = 1 THEN 'Incident'
                WHEN t.type = 2 THEN 'Demande'
                WHEN t.type = 3 THEN 'Projet'
                WHEN t.type = 4 THEN 'Demande Evolution'
                WHEN t.type = 5 THEN 'Demande Assistance'
                WHEN t.type = 6 THEN 'Non Renseigne'
                ELSE 'Autre'
            END as type_name
        FROM glpi_tickets t
        INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
        LEFT JOIN glpi_users u ON tu.users_id = u.id
        WHERE $where
        AND COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') = ?
        AND (
            (t.type = 1 AND DATEDIFF(NOW(), t.date) > $incident_sla) OR
            (t.type = 5 AND DATEDIFF(NOW(), t.date) > $assistance_sla) OR
            (t.type = 4 AND DATEDIFF(NOW(), t.date) > $evolution_sla)
        )
        ORDER BY t.date ASC
    ";
    
    error_log("Main query: $query");
    
    // Préparer et exécuter la requête
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $mysqli->error);
    }
    
    // Ajouter le technicien aux paramètres
    $params[] = $technician;
    
    error_log("Final parameters: " . json_encode($params));
    
    // Lier les paramètres
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    
    // Exécuter la requête
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'id' => (int)$row['id'],
            'name' => $row['ticket_name'],
            'type' => $row['type_name'],
            'date' => $row['date']
        ];
    }
    
    error_log("Found " . count($data) . " tickets");
    
    $stmt->close();
    $mysqli->close();
    
    echo json_encode($data);
    
} catch (Exception $e) {
    error_log("Error in SLA endpoint: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?> 