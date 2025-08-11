<?php
/**
 * Test de mise à jour des délais SLA
 * Access via: /glpi/plugins/itstats/ajax/test_sla_update.php
 */

include_once('../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>🧪 Test de mise à jour des délais SLA</h2>";

try {
    global $DB;
    
    // 1. Afficher les délais actuels
    echo "<h3>1. Délais SLA actuels</h3>";
    $current_delays = PluginItstatsStats::getSLADelays();
    echo "<p><strong>Délais actuels :</strong></p>";
    echo "<ul>";
    echo "<li>Incidents : " . $current_delays['incident'] . " jour(s)</li>";
    echo "<li>Assistance : " . $current_delays['assistance'] . " jour(s)</li>";
    echo "<li>Évolution : " . $current_delays['evolution'] . " jour(s)</li>";
    echo "</ul>";
    
    // 2. Afficher quelques exemples de tickets avec calcul SLA
    echo "<h3>2. Exemples de tickets avec calcul SLA</h3>";
    $tickets_query = "SELECT 
                        t.id,
                        t.name as ticket_name,
                        t.type,
                        t.date as opening_date,
                        t.solvedate as resolution_date,
                        CASE 
                            WHEN t.solvedate IS NOT NULL 
                            THEN DATEDIFF(t.solvedate, t.date)
                            ELSE NULL
                        END as processing_days,
                        CASE 
                            WHEN t.type = 1 AND t.solvedate IS NOT NULL 
                            AND DATEDIFF(t.solvedate, t.date) <= " . $current_delays['incident'] . "
                            THEN '✅ Dans SLA'
                            WHEN t.type = 1 AND t.solvedate IS NOT NULL 
                            AND DATEDIFF(t.solvedate, t.date) > " . $current_delays['incident'] . "
                            THEN '❌ Hors SLA'
                            WHEN t.solvedate IS NULL
                            THEN '⏳ Non résolu'
                            ELSE 'N/A'
                        END as sla_status
                      FROM glpi_tickets t
                      WHERE t.type = 1  -- Incidents seulement
                      ORDER BY t.id DESC
                      LIMIT 10";
    
    $tickets_result = $DB->request($tickets_query);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Ouverture</th><th>Résolution</th><th>Jours</th><th>SLA (" . $current_delays['incident'] . "j)</th></tr>";
    
    foreach ($tickets_result as $row) {
        $opening_date = $row['opening_date'] ? date('d/m/Y', strtotime($row['opening_date'])) : 'N/A';
        $resolution_date = $row['resolution_date'] ? date('d/m/Y', strtotime($row['resolution_date'])) : 'N/A';
        $processing_days = $row['processing_days'] ?? 'N/A';
        
        $sla_color = '';
        if (strpos($row['sla_status'], '✅') !== false) {
            $sla_color = 'color: green;';
        } elseif (strpos($row['sla_status'], '❌') !== false) {
            $sla_color = 'color: red;';
        } elseif (strpos($row['sla_status'], '⏳') !== false) {
            $sla_color = 'color: orange;';
        }
        
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . substr($row['ticket_name'], 0, 30) . "...</td>";
        echo "<td>" . $opening_date . "</td>";
        echo "<td>" . $resolution_date . "</td>";
        echo "<td>" . $processing_days . "</td>";
        echo "<td style='$sla_color'>" . $row['sla_status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 3. Statistiques actuelles
    echo "<h3>3. Statistiques actuelles (format X/Y)</h3>";
    $detailed_stats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    
    echo "<h4>Tickets résolus :</h4>";
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailed_stats['closed'][$subtype];
        $incidents_in_sla = $data['incidents_in_sla'] ?? 0;
        $total_incidents = $data['incident_count'] ?? 0;
        echo "<p><strong>$subtype :</strong> $incidents_in_sla/$total_incidents</p>";
    }
    
    // 4. Instructions pour changer le délai
    echo "<h3>4. Comment changer le délai SLA</h3>";
    echo "<p>Pour changer le délai SLA des incidents, vous pouvez :</p>";
    echo "<ol>";
    echo "<li>Aller dans la page de configuration SLA</li>";
    echo "<li>Modifier le délai des incidents</li>";
    echo "<li>Les tableaux se mettront à jour automatiquement</li>";
    echo "</ol>";
    
    // 5. Test avec un délai différent (simulation)
    echo "<h3>5. Simulation avec délai différent</h3>";
    echo "<p>Si le délai SLA était de 3 jours au lieu de " . $current_delays['incident'] . " jour(s) :</p>";
    
    $simulation_query = "SELECT 
                            COUNT(*) as total_incidents,
                            SUM(CASE 
                                WHEN t.solvedate IS NOT NULL 
                                AND DATEDIFF(t.solvedate, t.date) <= 3
                                THEN 1 ELSE 0 END) as incidents_in_sla_3days
                         FROM glpi_tickets t
                         WHERE t.type = 1 AND t.status IN (5,6)";
    
    $simulation_result = $DB->request($simulation_query);
    $simulation_data = $simulation_result->current();
    
    $total_incidents = $simulation_data['total_incidents'];
    $incidents_in_sla_3days = $simulation_data['incidents_in_sla_3days'];
    
    echo "<p><strong>Résultat avec délai de 3 jours :</strong> $incidents_in_sla_3days/$total_incidents</p>";
    echo "<p><strong>Résultat actuel (" . $current_delays['incident'] . " jour) :</strong> " . 
         ($detailed_stats['closed']['Infra']['incidents_in_sla'] + $detailed_stats['closed']['Applicatif']['incidents_in_sla']) . 
         "/" . ($detailed_stats['closed']['Infra']['incident_count'] + $detailed_stats['closed']['Applicatif']['incident_count']) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 