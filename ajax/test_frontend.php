<?php
/**
 * Test script for frontend data
 * Access via: /glpi/plugins/itstats/ajax/test_frontend.php
 */

include_once('../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Test des données frontend</h2>";

try {
    // Test de la fonction principale
    echo "<h3>1. Test de getDetailedTicketStatsWithJoin()</h3>";
    $detailedStats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    echo "<pre>";
    print_r($detailedStats);
    echo "</pre><br>";
    
    // Test des données pour les graphiques
    echo "<h3>2. Données pour les graphiques</h3>";
    
    // Extraire les données pour les tickets ouverts
    $openTicketsByType = [];
    foreach (['Infra', 'Applicatif'] as $subtype) {
        if (isset($detailedStats['open'][$subtype])) {
            $openTicketsByType[] = [
                'type' => $subtype,
                'count' => $detailedStats['open'][$subtype]['total']
            ];
        }
    }
    
    echo "<h4>Données pour le graphique 'Tickets ouverts par type':</h4>";
    echo "<pre>";
    print_r($openTicketsByType);
    echo "</pre><br>";
    
    // Test des données pour les tableaux
    echo "<h3>3. Données pour les tableaux</h3>";
    
    echo "<h4>Tableau Tickets Ouverts:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type</th><th>Total</th><th>Incidents</th><th>Taux Incident</th><th>Moy. jours</th></tr>";
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailedStats['open'][$subtype] ?? ['total' => 0, 'incident_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
        echo "<tr>";
        echo "<td>" . $subtype . "</td>";
        echo "<td>" . $data['total'] . "</td>";
        echo "<td>" . $data['incident_count'] . "</td>";
        echo "<td>" . $data['incident_rate'] . "%</td>";
        echo "<td>" . $data['avg_processing_days'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "<h4>Tableau Tickets Résolus:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type</th><th>Total</th><th>Incidents</th><th>Taux Incident</th><th>Moy. jours</th></tr>";
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailedStats['closed'][$subtype] ?? ['total' => 0, 'incident_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
        echo "<tr>";
        echo "<td>" . $subtype . "</td>";
        echo "<td>" . $data['total'] . "</td>";
        echo "<td>" . $data['incident_count'] . "</td>";
        echo "<td>" . $data['incident_rate'] . "%</td>";
        echo "<td>" . $data['avg_processing_days'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Test de la requête SQL directe
    echo "<h3>4. Test de la requête SQL directe</h3>";
    global $DB;
    
    $sql_test = "SELECT 
                    CASE 
                        WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                        WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                        WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                        ELSE 'Applicatif'
                    END as subtype,
                    COUNT(t.id) as count,
                    SUM(CASE WHEN t.type = 1 THEN 1 ELSE 0 END) as incident_count
                  FROM glpi_tickets t
                  LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                  WHERE t.status IN (1,2,3,4)
                  GROUP BY subtype
                  ORDER BY subtype";
    
    $result = $DB->request($sql_test);
    echo "<h4>Résultat de la requête SQL:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Sous-type</th><th>Total</th><th>Incidents</th></tr>";
    
    foreach ($result as $row) {
        echo "<tr>";
        echo "<td>" . $row['subtype'] . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "<td>" . $row['incident_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage();
    echo "<br><br>Détails de l'erreur :<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<br><br><a href='../front/stats.php'>Retour aux statistiques</a>";
?> 