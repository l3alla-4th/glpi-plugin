<?php
// Simple test script for technician data
$host = 'localhost';
$dbname = 'glpi';
$username = 'root';
$password = '';

try {
    $mysqli = new mysqli($host, $username, $password, $dbname);
    
    if ($mysqli->connect_error) {
        throw new Exception("Connection failed: " . $mysqli->connect_error);
    }
    
    echo "<h2>🔍 Test: Technician Data - Direct Database</h2>";
    
    echo "<h3>1. Ticket Types in Database</h3>";
    
    $typeQuery = "
        SELECT 
            t.type,
            COUNT(*) as count,
            GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as examples
        FROM glpi_tickets t
        WHERE t.status IN (1,2,3,4)
        GROUP BY t.type
        ORDER BY t.type
    ";
    
    $typeResult = $mysqli->query($typeQuery);
    
    if (!$typeResult) {
        throw new Exception("Query failed: " . $mysqli->error);
    }
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type ID</th><th>Count</th><th>Examples</th></tr>";
    
    while ($row = $typeResult->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['type'] . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "<td>" . substr($row['examples'], 0, 100) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>2. Sample Tickets with Types</h3>";
    
    $sampleQuery = "
        SELECT 
            t.id,
            t.name,
            t.type,
            t.status,
            COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician
        FROM glpi_tickets t
        INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
        LEFT JOIN glpi_users u ON tu.users_id = u.id
        WHERE t.status IN (1,2,3,4)
        ORDER BY t.type, t.id
        LIMIT 20
    ";
    
    $sampleResult = $mysqli->query($sampleQuery);
    
    if (!$sampleResult) {
        throw new Exception("Sample query failed: " . $mysqli->error);
    }
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Ticket ID</th><th>Name</th><th>Type</th><th>Status</th><th>Technician</th></tr>";
    
    while ($row = $sampleResult->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . substr($row['name'], 0, 30) . "...</td>";
        echo "<td>" . $row['type'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . htmlspecialchars($row['technician']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>3. Test Detailed Query</h3>";
    
    $detailedQuery = "
        SELECT 
            COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
            COUNT(DISTINCT t.id) as total_tickets,
            SUM(CASE WHEN t.type = 1 THEN 1 ELSE 0 END) as incident_count,
            SUM(CASE WHEN t.type = 2 THEN 1 ELSE 0 END) as demande_count,
            SUM(CASE WHEN t.type = 3 THEN 1 ELSE 0 END) as projet_count,
            SUM(CASE WHEN t.type = 4 THEN 1 ELSE 0 END) as evolution_count,
            SUM(CASE WHEN t.type = 5 THEN 1 ELSE 0 END) as assistance_count,
            SUM(CASE WHEN t.type = 6 THEN 1 ELSE 0 END) as non_renseigne_count
        FROM glpi_tickets t
        INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
        LEFT JOIN glpi_users u ON tu.users_id = u.id
        WHERE t.status IN (1,2,3,4)
        GROUP BY tu.users_id, u.firstname, u.realname, u.name
        HAVING total_tickets > 0
        ORDER BY total_tickets DESC
        LIMIT 10
    ";
    
    $detailedResult = $mysqli->query($detailedQuery);
    
    if (!$detailedResult) {
        throw new Exception("Detailed query failed: " . $mysqli->error);
    }
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Technician</th><th>Total</th><th>Incidents</th><th>Demandes</th><th>Projets</th><th>Evolution</th><th>Assistance</th><th>Non Renseigne</th></tr>";
    
    while ($row = $detailedResult->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['technician_name']) . "</td>";
        echo "<td>" . $row['total_tickets'] . "</td>";
        echo "<td>" . $row['incident_count'] . "</td>";
        echo "<td>" . $row['demande_count'] . "</td>";
        echo "<td>" . $row['projet_count'] . "</td>";
        echo "<td>" . $row['evolution_count'] . "</td>";
        echo "<td>" . $row['assistance_count'] . "</td>";
        echo "<td>" . $row['non_renseigne_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    $mysqli->close();
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 