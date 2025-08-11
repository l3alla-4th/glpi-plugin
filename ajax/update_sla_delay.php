<?php
/**
 * Script pour mettre à jour les délais SLA
 * Access via: /glpi/plugins/itstats/ajax/update_sla_delay.php
 */

include_once('../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>⚙️ Mise à jour des délais SLA</h2>";

try {
    global $DB;
    
    // Afficher les délais actuels
    echo "<h3>Délais SLA actuels</h3>";
    $current_delays = PluginItstatsStats::getSLADelays();
    echo "<p><strong>Délais actuels :</strong></p>";
    echo "<ul>";
    echo "<li>Incidents : " . $current_delays['incident'] . " jour(s)</li>";
    echo "<li>Assistance : " . $current_delays['assistance'] . " jour(s)</li>";
    echo "<li>Évolution : " . $current_delays['evolution'] . " jour(s)</li>";
    echo "</ul>";
    
    // Formulaire de mise à jour
    echo "<h3>Modifier les délais SLA</h3>";
    echo "<form method='post' style='border: 1px solid #ccc; padding: 20px; margin: 20px 0;'>";
    echo "<p><label>Délai pour les incidents (jours) : <input type='number' name='incident_delay' min='1' max='30' value='" . $current_delays['incident'] . "' required></label></p>";
    echo "<p><label>Délai pour l'assistance (jours) : <input type='number' name='assistance_delay' min='1' max='30' value='" . $current_delays['assistance'] . "' required></label></p>";
    echo "<p><label>Délai pour l'évolution (jours) : <input type='number' name='evolution_delay' min='1' max='30' value='" . $current_delays['evolution'] . "' required></label></p>";
    echo "<p><input type='submit' value='Mettre à jour les délais SLA' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer;'></p>";
    echo "</form>";
    
    // Traitement de la mise à jour
    if ($_POST) {
        $incident_delay = (int)$_POST['incident_delay'];
        $assistance_delay = (int)$_POST['assistance_delay'];
        $evolution_delay = (int)$_POST['evolution_delay'];
        
        // Validation
        if ($incident_delay < 1 || $assistance_delay < 1 || $evolution_delay < 1) {
            echo "<p style='color: red;'>❌ Les délais doivent être au moins 1 jour.</p>";
        } else {
            // Mettre à jour via la fonction saveSLADelays
            $result = PluginItstatsStats::saveSLADelays($incident_delay, $assistance_delay, $evolution_delay);
            
            if ($result['success']) {
                echo "<p style='color: green;'>✅ " . $result['message'] . "</p>";
                
                // Afficher les nouveaux délais
                echo "<h3>Nouveaux délais SLA</h3>";
                $new_delays = PluginItstatsStats::getSLADelays();
                echo "<ul>";
                echo "<li>Incidents : " . $new_delays['incident'] . " jour(s)</li>";
                echo "<li>Assistance : " . $new_delays['assistance'] . " jour(s)</li>";
                echo "<li>Évolution : " . $new_delays['evolution'] . " jour(s)</li>";
                echo "</ul>";
                
                // Tester l'impact sur les statistiques
                echo "<h3>Impact sur les statistiques</h3>";
                $detailed_stats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
                
                echo "<h4>Nouvelles statistiques (format X/Y) :</h4>";
                foreach (['Infra', 'Applicatif'] as $subtype) {
                    $data = $detailed_stats['closed'][$subtype];
                    $incidents_in_sla = $data['incidents_in_sla'] ?? 0;
                    $total_incidents = $data['incident_count'] ?? 0;
                    echo "<p><strong>$subtype :</strong> $incidents_in_sla/$total_incidents</p>";
                }
                
                echo "<p style='color: blue;'>💡 Les tableaux des statistiques se sont automatiquement mis à jour avec les nouveaux délais SLA.</p>";
                
            } else {
                echo "<p style='color: red;'>❌ " . $result['message'] . "</p>";
            }
        }
    }
    
    // Instructions
    echo "<h3>Instructions</h3>";
    echo "<ol>";
    echo "<li>Modifiez les délais ci-dessus selon vos besoins</li>";
    echo "<li>Cliquez sur 'Mettre à jour les délais SLA'</li>";
    echo "<li>Les tableaux des statistiques se mettront à jour automatiquement</li>";
    echo "<li>Allez voir les statistiques pour vérifier les changements</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 