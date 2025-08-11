<?php
/**
 * Test simple du fix SLA
 * Access via: /glpi/plugins/itstats/ajax/test_sla_simple.php
 */

// Configuration de base de données simple
$host = 'localhost';
$dbname = 'glpi';
$username = 'root';
$password = '';

try {
    // Connexion MySQL simple
    $mysqli = new mysqli($host, $username, $password, $dbname);
    
    if ($mysqli->connect_error) {
        throw new Exception("Erreur de connexion: " . $mysqli->connect_error);
    }
    
    echo "<h2>🧪 Test Simple du Fix SLA</h2>";
    
    // 1. Vérifier les délais SLA actuels
    echo "<h3>1. Délais SLA actuels dans la base</h3>";
    $sla_query = "SELECT * FROM glpi_plugin_itstats_sla_delays LIMIT 1";
    $sla_result = $mysqli->query($sla_query);
    
    if ($sla_result && $sla_result->num_rows > 0) {
        $sla_data = $sla_result->fetch_assoc();
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Incident Delay</th><th>Assistance Delay</th><th>Evolution Delay</th><th>Updated At</th></tr>";
        echo "<tr>";
        echo "<td>" . $sla_data['id'] . "</td>";
        echo "<td>" . $sla_data['incident_delay'] . " jours</td>";
        echo "<td>" . $sla_data['assistance_delay'] . " jours</td>";
        echo "<td>" . $sla_data['evolution_delay'] . " jours</td>";
        echo "<td>" . $sla_data['updated_at'] . "</td>";
        echo "</tr>";
        echo "</table>";
        
        $current_sla = $sla_data['incident_delay'];
    } else {
        echo "<p style='color: orange;'>⚠️ Aucune donnée SLA trouvée. Utilisation de la valeur par défaut (1 jour).</p>";
        $current_sla = 1;
    }
    
    // 2. Test du calcul avec la valeur actuelle
    echo "<h3>2. Calcul actuel avec $current_sla jour(s)</h3>";
    $calc_query = "SELECT 
                        COUNT(*) as total_incidents,
                        SUM(CASE 
                            WHEN t.solvedate IS NOT NULL 
                            AND DATEDIFF(t.solvedate, t.date) <= $current_sla
                            THEN 1 ELSE 0 END) as incidents_in_sla
                     FROM glpi_tickets t
                     WHERE t.type = 1 AND t.status IN (5,6)";
    
    $calc_result = $mysqli->query($calc_query);
    if ($calc_result) {
        $calc_data = $calc_result->fetch_assoc();
        echo "<p><strong>Total incidents résolus:</strong> " . $calc_data['total_incidents'] . "</p>";
        echo "<p><strong>Incidents dans SLA:</strong> " . $calc_data['incidents_in_sla'] . "</p>";
        echo "<p><strong>Résultat (X/Y):</strong> " . $calc_data['incidents_in_sla'] . "/" . $calc_data['total_incidents'] . "</p>";
    }
    
    // 3. Test avec différentes valeurs SLA
    echo "<h3>3. Test avec différentes valeurs SLA</h3>";
    echo "<form method='post'>";
    echo "<label>Test avec délai SLA (jours): <input type='number' name='test_sla' min='1' max='30' value='$current_sla'></label><br><br>";
    echo "<input type='submit' value='Tester'>";
    echo "</form>";
    
    if (isset($_POST['test_sla'])) {
        $test_sla = (int)$_POST['test_sla'];
        echo "<h4>Résultats avec $test_sla jour(s) SLA:</h4>";
        
        $test_query = "SELECT 
                            COUNT(*) as total_incidents,
                            SUM(CASE 
                                WHEN t.solvedate IS NOT NULL 
                                AND DATEDIFF(t.solvedate, t.date) <= $test_sla
                                THEN 1 ELSE 0 END) as incidents_in_sla
                         FROM glpi_tickets t
                         WHERE t.type = 1 AND t.status IN (5,6)";
        
        $test_result = $mysqli->query($test_query);
        if ($test_result) {
            $test_data = $test_result->fetch_assoc();
            echo "<p><strong>Résultat:</strong> " . $test_data['incidents_in_sla'] . "/" . $test_data['total_incidents'] . "</p>";
            
            $difference = $test_data['incidents_in_sla'] - $calc_data['incidents_in_sla'];
            echo "<p><strong>Différence:</strong> $difference tickets supplémentaires dans SLA</p>";
        }
    }
    
    // 4. Mise à jour du délai SLA
    echo "<h3>4. Mise à jour du délai SLA</h3>";
    echo "<form method='post'>";
    echo "<label>Nouveau délai incident (jours): <input type='number' name='new_sla' min='1' max='30' value='$current_sla'></label><br><br>";
    echo "<input type='submit' value='Mettre à jour SLA' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer;'>";
    echo "</form>";
    
    if (isset($_POST['new_sla'])) {
        $new_sla = (int)$_POST['new_sla'];
        
        if ($sla_data) {
            // Mettre à jour l'enregistrement existant
            $update_query = "UPDATE glpi_plugin_itstats_sla_delays SET 
                           incident_delay = $new_sla,
                           updated_at = NOW()
                           WHERE id = " . $sla_data['id'];
        } else {
            // Insérer un nouvel enregistrement
            $update_query = "INSERT INTO glpi_plugin_itstats_sla_delays 
                           (incident_delay, assistance_delay, evolution_delay, created_at, updated_at) 
                           VALUES ($new_sla, 5, 15, NOW(), NOW())";
        }
        
        if ($mysqli->query($update_query)) {
            echo "<p style='color: green;'>✅ Délai SLA mis à jour vers $new_sla jours</p>";
            
            // Afficher le nouveau calcul
            $new_calc_query = "SELECT 
                                    COUNT(*) as total_incidents,
                                    SUM(CASE 
                                        WHEN t.solvedate IS NOT NULL 
                                        AND DATEDIFF(t.solvedate, t.date) <= $new_sla
                                        THEN 1 ELSE 0 END) as incidents_in_sla
                                 FROM glpi_tickets t
                                 WHERE t.type = 1 AND t.status IN (5,6)";
            
            $new_calc_result = $mysqli->query($new_calc_query);
            if ($new_calc_result) {
                $new_calc_data = $new_calc_result->fetch_assoc();
                echo "<p><strong>Nouveau résultat avec $new_sla jours:</strong> " . $new_calc_data['incidents_in_sla'] . "/" . $new_calc_data['total_incidents'] . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Erreur lors de la mise à jour: " . $mysqli->error . "</p>";
        }
    }
    
    // 5. Instructions
    echo "<h3>5. Comment tester le fix</h3>";
    echo "<ol>";
    echo "<li>Utilisez le formulaire ci-dessus pour changer le délai SLA</li>";
    echo "<li>Allez sur la page des statistiques</li>";
    echo "<li>Les valeurs X/Y dans la colonne 'Incident' devraient se mettre à jour</li>";
    echo "</ol>";
    
    echo "<p style='color: blue;'>💡 Le fix devrait maintenant permettre aux changements SLA d'être reflétés immédiatement dans les tableaux de tickets.</p>";
    
    $mysqli->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 