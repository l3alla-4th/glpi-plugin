<?php
/**
 * Script de diagnostic pour les changements SLA
 * Access via: /glpi/plugins/itstats/ajax/debug_sla_changes.php
 */

include_once('../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>🔍 Diagnostic des changements SLA</h2>";

try {
    global $DB;
    
    // 1. Vérifier le contenu actuel de la table SLA
    echo "<h3>1. Contenu de la table glpi_plugin_itstats_sla_delays</h3>";
    $sla_query = "SELECT * FROM glpi_plugin_itstats_sla_delays";
    $sla_result = $DB->request($sla_query);
    
    if ($sla_result->count() > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Incident Delay</th><th>Assistance Delay</th><th>Evolution Delay</th><th>Created At</th><th>Updated At</th></tr>";
        
        foreach ($sla_result as $row) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['incident_delay'] . " jours</td>";
            echo "<td>" . $row['assistance_delay'] . " jours</td>";
            echo "<td>" . $row['evolution_delay'] . " jours</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td>" . $row['updated_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucune donnée trouvée dans la table SLA</p>";
    }
    
    // 2. Tester la fonction getSLADelays
    echo "<h3>2. Résultat de getSLADelays()</h3>";
    $delays = PluginItstatsStats::getSLADelays();
    echo "<pre>";
    print_r($delays);
    echo "</pre>";
    
    // 3. Vérifier si les données sont cohérentes
    echo "<h3>3. Vérification de cohérence</h3>";
    if ($sla_result->count() > 0) {
        $db_data = $sla_result->current();
        echo "<p><strong>Données de la base :</strong> incident_delay = " . $db_data['incident_delay'] . "</p>";
        echo "<p><strong>Données de getSLADelays() :</strong> incident = " . $delays['incident'] . "</p>";
        
        if ($db_data['incident_delay'] == $delays['incident']) {
            echo "<p style='color: green;'>✅ Les données sont cohérentes</p>";
        } else {
            echo "<p style='color: red;'>❌ Les données ne sont PAS cohérentes !</p>";
        }
    }
    
    // 4. Tester le calcul SLA avec la valeur actuelle
    echo "<h3>4. Test du calcul SLA actuel</h3>";
    $current_sla = $delays['incident'];
    
    $test_query = "SELECT 
                        COUNT(*) as total_incidents,
                        SUM(CASE 
                            WHEN t.solvedate IS NOT NULL 
                            AND DATEDIFF(t.solvedate, t.date) <= $current_sla
                            THEN 1 ELSE 0 END) as incidents_in_sla
                     FROM glpi_tickets t
                     WHERE t.type = 1 AND t.status IN (5,6)";
    
    $test_result = $DB->request($test_query);
    $test_data = $test_result->current();
    
    echo "<p><strong>Calcul direct avec SLA = $current_sla jour(s) :</strong></p>";
    echo "<p>Total incidents résolus : " . $test_data['total_incidents'] . "</p>";
    echo "<p>Incidents dans SLA : " . $test_data['incidents_in_sla'] . "</p>";
    echo "<p><strong>Résultat :</strong> " . $test_data['incidents_in_sla'] . "/" . $test_data['total_incidents'] . "</p>";
    
    // 5. Comparer avec getDetailedTicketStatsWithJoin
    echo "<h3>5. Comparaison avec getDetailedTicketStatsWithJoin()</h3>";
    $detailed_stats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    
    $total_from_function = 0;
    $sla_from_function = 0;
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailed_stats['closed'][$subtype];
        $total_from_function += $data['incident_count'] ?? 0;
        $sla_from_function += $data['incidents_in_sla'] ?? 0;
    }
    
    echo "<p><strong>Résultat de getDetailedTicketStatsWithJoin() :</strong> $sla_from_function/$total_from_function</p>";
    
    if ($test_data['incidents_in_sla'] == $sla_from_function && $test_data['total_incidents'] == $total_from_function) {
        echo "<p style='color: green;'>✅ Les résultats sont identiques</p>";
    } else {
        echo "<p style='color: red;'>❌ Les résultats sont différents !</p>";
        echo "<p>Calcul direct : " . $test_data['incidents_in_sla'] . "/" . $test_data['total_incidents'] . "</p>";
        echo "<p>Fonction : $sla_from_function/$total_from_function</p>";
    }
    
    // 6. Instructions pour forcer la mise à jour
    echo "<h3>6. Instructions pour forcer la mise à jour</h3>";
    echo "<p>Si les changements ne se reflètent pas :</p>";
    echo "<ol>";
    echo "<li>Videz le cache du navigateur (Ctrl+F5)</li>";
    echo "<li>Vérifiez que vous avez bien sauvegardé les changements SLA</li>";
    echo "<li>Rechargez la page des statistiques</li>";
    echo "<li>Si le problème persiste, contactez l'administrateur</li>";
    echo "</ol>";
    
    // 7. Test de mise à jour manuelle
    echo "<h3>7. Test de mise à jour manuelle</h3>";
    echo "<p>Voulez-vous tester avec un délai différent ?</p>";
    echo "<form method='post'>";
    echo "<label>Nouveau délai SLA (jours) : <input type='number' name='new_sla' min='1' max='30' value='$current_sla'></label><br><br>";
    echo "<input type='submit' value='Tester avec ce délai'>";
    echo "</form>";
    
    if (isset($_POST['new_sla'])) {
        $new_sla = (int)$_POST['new_sla'];
        echo "<h4>Test avec délai de $new_sla jour(s) :</h4>";
        
        $new_test_query = "SELECT 
                                COUNT(*) as total_incidents,
                                SUM(CASE 
                                    WHEN t.solvedate IS NOT NULL 
                                    AND DATEDIFF(t.solvedate, t.date) <= $new_sla
                                    THEN 1 ELSE 0 END) as incidents_in_sla
                             FROM glpi_tickets t
                             WHERE t.type = 1 AND t.status IN (5,6)";
        
        $new_test_result = $DB->request($new_test_query);
        $new_test_data = $new_test_result->current();
        
        echo "<p><strong>Résultat avec $new_sla jour(s) :</strong> " . $new_test_data['incidents_in_sla'] . "/" . $new_test_data['total_incidents'] . "</p>";
        echo "<p><strong>Différence :</strong> " . ($new_test_data['incidents_in_sla'] - $test_data['incidents_in_sla']) . " tickets supplémentaires dans SLA</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 