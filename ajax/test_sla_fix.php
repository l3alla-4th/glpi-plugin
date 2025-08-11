<?php
/**
 * Test script to verify SLA fix
 * Access via: /glpi/plugins/itstats/ajax/test_sla_fix.php
 */

include_once('../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>🧪 Test SLA Fix</h2>";

try {
    global $DB;
    
    // 1. Get current SLA delays
    echo "<h3>1. Current SLA Delays</h3>";
    $delays = PluginItstatsStats::getSLADelays();
    echo "<p><strong>Current incident delay:</strong> " . $delays['incident'] . " days</p>";
    
    // 2. Test the calculation
    echo "<h3>2. Current Calculation Test</h3>";
    $detailed_stats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    
    echo "<h4>Closed tickets (X/Y format):</h4>";
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailed_stats['closed'][$subtype];
        $incidents_in_sla = $data['incidents_in_sla'] ?? 0;
        $total_incidents = $data['incident_count'] ?? 0;
        echo "<p><strong>$subtype:</strong> $incidents_in_sla/$total_incidents</p>";
    }
    
    // 3. Test with different SLA value
    echo "<h3>3. Test with Different SLA Value</h3>";
    echo "<form method='post'>";
    echo "<label>Test with SLA delay (days): <input type='number' name='test_sla' min='1' max='30' value='" . $delays['incident'] . "'></label><br><br>";
    echo "<input type='submit' value='Test'>";
    echo "</form>";
    
    if (isset($_POST['test_sla'])) {
        $test_sla = (int)$_POST['test_sla'];
        echo "<h4>Simulation with $test_sla days SLA:</h4>";
        
        // Direct SQL calculation
        $test_query = "SELECT 
                            COUNT(*) as total_incidents,
                            SUM(CASE 
                                WHEN t.solvedate IS NOT NULL 
                                AND DATEDIFF(t.solvedate, t.date) <= $test_sla
                                THEN 1 ELSE 0 END) as incidents_in_sla
                         FROM glpi_tickets t
                         WHERE t.type = 1 AND t.status IN (5,6)";
        
        $test_result = $DB->request($test_query);
        $test_data = $test_result->current();
        
        echo "<p><strong>Direct calculation:</strong> " . $test_data['incidents_in_sla'] . "/" . $test_data['total_incidents'] . "</p>";
        
        // Compare with current
        $current_total = 0;
        $current_sla = 0;
        foreach (['Infra', 'Applicatif'] as $subtype) {
            $data = $detailed_stats['closed'][$subtype];
            $current_total += $data['incident_count'] ?? 0;
            $current_sla += $data['incidents_in_sla'] ?? 0;
        }
        
        echo "<p><strong>Current function result:</strong> $current_sla/$current_total</p>";
        
        if ($test_data['incidents_in_sla'] == $current_sla && $test_data['total_incidents'] == $current_total) {
            echo "<p style='color: green;'>✅ Results match! The fix is working.</p>";
        } else {
            echo "<p style='color: red;'>❌ Results don't match. There might still be an issue.</p>";
        }
    }
    
    // 4. Instructions
    echo "<h3>4. How to Test the Fix</h3>";
    echo "<ol>";
    echo "<li>Go to the SLA configuration page</li>";
    echo "<li>Change the incident delay to a different value</li>";
    echo "<li>Save the changes</li>";
    echo "<li>Go back to the statistics page</li>";
    echo "<li>The X/Y values in the 'Incident' column should update automatically</li>";
    echo "</ol>";
    
    echo "<p style='color: blue;'>💡 The fix should now allow SLA changes to be reflected immediately in the ticket tables.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Back to statistics</a>";
?> 