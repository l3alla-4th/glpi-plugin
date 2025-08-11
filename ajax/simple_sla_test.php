<?php
/**
 * Simple SLA test script
 * Access via: /glpi/plugins/itstats/ajax/simple_sla_test.php
 */

// Simple database connection
$host = 'localhost';
$dbname = 'glpi';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔍 Simple SLA Test</h2>";
    
    // 1. Check current SLA delays
    echo "<h3>1. Current SLA Delays from Database</h3>";
    $sla_query = "SELECT * FROM glpi_plugin_itstats_sla_delays";
    $sla_stmt = $pdo->query($sla_query);
    $sla_data = $sla_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sla_data) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Incident Delay</th><th>Assistance Delay</th><th>Evolution Delay</th><th>Updated At</th></tr>";
        echo "<tr>";
        echo "<td>" . $sla_data['id'] . "</td>";
        echo "<td>" . $sla_data['incident_delay'] . " days</td>";
        echo "<td>" . $sla_data['assistance_delay'] . " days</td>";
        echo "<td>" . $sla_data['evolution_delay'] . " days</td>";
        echo "<td>" . $sla_data['updated_at'] . "</td>";
        echo "</tr>";
        echo "</table>";
        
        $current_sla = $sla_data['incident_delay'];
    } else {
        echo "<p style='color: orange;'>⚠️ No SLA data found in database</p>";
        $current_sla = 1; // Default value
    }
    
    // 2. Test SLA calculation with current value
    echo "<h3>2. SLA Calculation Test (Current: $current_sla days)</h3>";
    $test_query = "SELECT 
                        COUNT(*) as total_incidents,
                        SUM(CASE 
                            WHEN t.solvedate IS NOT NULL 
                            AND DATEDIFF(t.solvedate, t.date) <= $current_sla
                            THEN 1 ELSE 0 END) as incidents_in_sla
                     FROM glpi_tickets t
                     WHERE t.type = 1 AND t.status IN (5,6)";
    
    $test_stmt = $pdo->query($test_query);
    $test_data = $test_stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Total resolved incidents:</strong> " . $test_data['total_incidents'] . "</p>";
    echo "<p><strong>Incidents within SLA:</strong> " . $test_data['incidents_in_sla'] . "</p>";
    echo "<p><strong>Result (X/Y):</strong> " . $test_data['incidents_in_sla'] . "/" . $test_data['total_incidents'] . "</p>";
    
    // 3. Test with different SLA values
    echo "<h3>3. Test with Different SLA Values</h3>";
    echo "<form method='post'>";
    echo "<label>Test with SLA delay (days): <input type='number' name='test_sla' min='1' max='30' value='$current_sla'></label><br><br>";
    echo "<input type='submit' value='Test'>";
    echo "</form>";
    
    if (isset($_POST['test_sla'])) {
        $test_sla = (int)$_POST['test_sla'];
        echo "<h4>Results with $test_sla days SLA:</h4>";
        
        $new_test_query = "SELECT 
                                COUNT(*) as total_incidents,
                                SUM(CASE 
                                    WHEN t.solvedate IS NOT NULL 
                                    AND DATEDIFF(t.solvedate, t.date) <= $test_sla
                                    THEN 1 ELSE 0 END) as incidents_in_sla
                             FROM glpi_tickets t
                             WHERE t.type = 1 AND t.status IN (5,6)";
        
        $new_test_stmt = $pdo->query($new_test_query);
        $new_test_data = $new_test_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Result:</strong> " . $new_test_data['incidents_in_sla'] . "/" . $new_test_data['total_incidents'] . "</p>";
        
        $difference = $new_test_data['incidents_in_sla'] - $test_data['incidents_in_sla'];
        echo "<p><strong>Difference:</strong> $difference additional tickets in SLA</p>";
    }
    
    // 4. Update SLA delay
    echo "<h3>4. Update SLA Delay</h3>";
    echo "<form method='post'>";
    echo "<label>New incident delay (days): <input type='number' name='new_sla' min='1' max='30' value='$current_sla'></label><br><br>";
    echo "<input type='submit' value='Update SLA' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer;'>";
    echo "</form>";
    
    if (isset($_POST['new_sla'])) {
        $new_sla = (int)$_POST['new_sla'];
        
        if ($sla_data) {
            // Update existing record
            $update_query = "UPDATE glpi_plugin_itstats_sla_delays SET 
                           incident_delay = $new_sla,
                           updated_at = NOW()
                           WHERE id = " . $sla_data['id'];
        } else {
            // Insert new record
            $update_query = "INSERT INTO glpi_plugin_itstats_sla_delays 
                           (incident_delay, assistance_delay, evolution_delay, created_at, updated_at) 
                           VALUES ($new_sla, 5, 15, NOW(), NOW())";
        }
        
        $pdo->exec($update_query);
        echo "<p style='color: green;'>✅ SLA delay updated to $new_sla days</p>";
        
        // Show new calculation
        $new_calc_query = "SELECT 
                                COUNT(*) as total_incidents,
                                SUM(CASE 
                                    WHEN t.solvedate IS NOT NULL 
                                    AND DATEDIFF(t.solvedate, t.date) <= $new_sla
                                    THEN 1 ELSE 0 END) as incidents_in_sla
                             FROM glpi_tickets t
                             WHERE t.type = 1 AND t.status IN (5,6)";
        
        $new_calc_stmt = $pdo->query($new_calc_query);
        $new_calc_data = $new_calc_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p><strong>New result with $new_sla days:</strong> " . $new_calc_data['incidents_in_sla'] . "/" . $new_calc_data['total_incidents'] . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Back to statistics</a>";
?> 