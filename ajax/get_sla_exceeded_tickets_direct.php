<?php
// AJAX endpoint with direct database connection
header('Content-Type: application/json');

// Configuration de la base de données (utiliser les mêmes paramètres que GLPI)
$host = 'localhost';
$dbname = 'glpi';
$username = 'root';
$password = '';

// Récupérer les paramètres
$technician = $_GET['technician'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

if (empty($technician)) {
    http_response_code(400);
    echo json_encode(['error' => 'Technician name is required']);
    exit;
}

try {
    // Connexion à la base de données
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les délais SLA depuis la base de données
    $sla_query = "SELECT incident, assistance, evolution FROM glpi_plugin_itstats_sla_delays LIMIT 1";
    $sla_stmt = $pdo->prepare($sla_query);
    $sla_stmt->execute();
    $sla_row = $sla_stmt->fetch(PDO::FETCH_ASSOC);
    
    $incident_sla = $sla_row['incident'] ?? 1;
    $assistance_sla = $sla_row['assistance'] ?? 1;
    $evolution_sla = $sla_row['evolution'] ?? 1;
    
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
        LIMIT 10
    ";
    
    // Ajouter le technicien aux paramètres
    $params[] = $technician;
    
    // Exécuter la requête
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $data = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $data[] = [
            'id' => (int)$row['id'],
            'name' => $row['ticket_name'],
            'type' => $row['type_name'],
            'date' => $row['date']
        ];
    }
    
    echo json_encode($data);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?> 