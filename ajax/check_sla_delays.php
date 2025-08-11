<?php
/**
 * Script pour vérifier les délais SLA configurés
 * Access via: /glpi/plugins/itstats/ajax/check_sla_delays.php
 */

include_once('../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>🔍 Vérification des délais SLA</h2>";

try {
    // 1. Vérifier la table SLA
    echo "<h3>1. Contenu de la table glpi_plugin_itstats_sla_delays</h3>";
    global $DB;
    
    $query = "SELECT * FROM glpi_plugin_itstats_sla_delays";
    $result = $DB->request($query);
    
    if ($result->count() > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Incident Delay</th><th>Assistance Delay</th><th>Evolution Delay</th><th>Created At</th><th>Updated At</th></tr>";
        
        foreach ($result as $row) {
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
        echo "<p style='color: orange;'>⚠️ Aucune donnée trouvée dans la table SLA. Utilisation des valeurs par défaut.</p>";
    }
    
    // 2. Tester la fonction getSLADelays
    echo "<h3>2. Résultat de getSLADelays()</h3>";
    $delays = PluginItstatsStats::getSLADelays();
    echo "<pre>";
    print_r($delays);
    echo "</pre>";
    
    // 3. Explication du calcul SLA
    echo "<h3>3. Explication du calcul SLA</h3>";
    echo "<p><strong>Délai SLA utilisé pour les incidents :</strong> " . $delays['incident'] . " jour(s)</p>";
    echo "<p><strong>Formule de calcul :</strong></p>";
    echo "<ul>";
    echo "<li>Un ticket incident est considéré 'dans SLA' si : <code>DATEDIFF(solvedate, date) <= " . $delays['incident'] . "</code></li>";
    echo "<li>Où <code>solvedate</code> = date de résolution</li>";
    echo "<li>Où <code>date</code> = date d'ouverture</li>";
    echo "</ul>";
    
    // 4. Exemple de calcul
    echo "<h3>4. Exemple de calcul</h3>";
    echo "<p>Si un incident est ouvert le 1er janvier et résolu le 3 janvier :</p>";
    echo "<ul>";
    echo "<li>Délai de traitement = 3 - 1 = 2 jours</li>";
    echo "<li>Délai SLA configuré = " . $delays['incident'] . " jour(s)</li>";
    if (2 <= $delays['incident']) {
        echo "<li><strong style='color: green;'>✅ Dans SLA</strong> (2 ≤ " . $delays['incident'] . ")</li>";
    } else {
        echo "<li><strong style='color: red;'>❌ Hors SLA</strong> (2 > " . $delays['incident'] . ")</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<br><a href='../front/stats.php'>← Retour aux statistiques</a>";
?> 