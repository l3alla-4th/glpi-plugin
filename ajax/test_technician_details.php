<?php
// Test script for technician detailed stats
include_once('../../../../inc/includes.php');

echo "<h2>🔍 Test: Technician Detailed Stats</h2>";

try {
    // Test the new function
    $detailedStats = PluginItstatsStats::getTechnicianDetailedStats();
    
    echo "<h3>1. Detailed Technician Statistics</h3>";
    
    if (empty($detailedStats)) {
        echo "❌ No technician data found<br>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Technician</th><th>Total</th><th>Incidents</th><th>Demandes</th><th>Projets</th><th>Evolution</th><th>Assistance</th><th>Non Renseigne</th></tr>";
        
        foreach ($detailedStats as $tech) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($tech['technician']) . "</td>";
            echo "<td>" . $tech['total_tickets'] . "</td>";
            echo "<td>" . $tech['incident_count'] . "</td>";
            echo "<td>" . $tech['demande_count'] . "</td>";
            echo "<td>" . $tech['projet_count'] . "</td>";
            echo "<td>" . $tech['evolution_count'] . "</td>";
            echo "<td>" . $tech['assistance_count'] . "</td>";
            echo "<td>" . $tech['non_renseigne_count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>2. Raw Data Structure</h3>";
    echo "<pre>";
    print_r($detailedStats);
    echo "</pre>";
    
    echo "<h3>3. Ticket Types in Database</h3>";
    
    global $DB;
    
    // Check what ticket types exist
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
    
    $typeResult = $DB->request($typeQuery);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type ID</th><th>Count</th><th>Examples</th></tr>";
    
    foreach ($typeResult as $row) {
        echo "<tr>";
        echo "<td>" . $row['type'] . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "<td>" . substr($row['examples'], 0, 100) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>4. Sample Tickets with Types</h3>";
    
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
    
    $sampleResult = $DB->request($sampleQuery);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Ticket ID</th><th>Name</th><th>Type</th><th>Status</th><th>Technician</th></tr>";
    
    foreach ($sampleResult as $row) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . substr($row['name'], 0, 30) . "...</td>";
        echo "<td>" . $row['type'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . htmlspecialchars($row['technician']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 