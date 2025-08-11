<?php
/**
 * Test script for separation between open and closed tickets
 * Access via: /glpi/plugins/itstats/ajax/test_separation_open_closed.php
 */

include_once('../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Test de séparation des tickets ouverts et résolus</h2>";

try {
    // Test de la fonction principale
    echo "<h3>1. Test de getDetailedTicketStatsWithJoin()</h3>";
    $detailedStats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    echo "<pre>";
    print_r($detailedStats);
    echo "</pre><br>";
    
    // Test des données séparées
    echo "<h3>2. Résumé des données</h3>";
    
    echo "<h4>Tickets Ouverts (Status: 1,2,3,4):</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type</th><th>Total</th><th>Incidents</th><th>Demandes</th><th>Taux Incident</th><th>Moy. jours</th></tr>";
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailedStats['open'][$subtype] ?? ['total' => 0, 'incident_count' => 0, 'demande_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
        echo "<tr>";
        echo "<td><strong>" . $subtype . "</strong></td>";
        echo "<td>" . $data['total'] . "</td>";
        echo "<td>" . $data['incident_count'] . "</td>";
        echo "<td>" . $data['demande_count'] . "</td>";
        echo "<td>" . $data['incident_rate'] . "%</td>";
        echo "<td>" . $data['avg_processing_days'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "<h4>Tickets Résolus (Status: 5,6):</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type</th><th>Total</th><th>Incidents</th><th>Demandes</th><th>Taux Incident</th><th>Moy. jours</th></tr>";
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailedStats['closed'][$subtype] ?? ['total' => 0, 'incident_count' => 0, 'demande_count' => 0, 'incident_rate' => 0, 'avg_processing_days' => 0];
        echo "<tr>";
        echo "<td><strong>" . $subtype . "</strong></td>";
        echo "<td>" . $data['total'] . "</td>";
        echo "<td>" . $data['incident_count'] . "</td>";
        echo "<td>" . $data['demande_count'] . "</td>";
        echo "<td>" . $data['incident_rate'] . "%</td>";
        echo "<td>" . $data['avg_processing_days'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Test des requêtes SQL directes pour vérifier la séparation
    echo "<h3>3. Vérification SQL directe</h3>";
    global $DB;
    
    // Tickets ouverts
    $sql_open = "SELECT 
                    CASE 
                        WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                        WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                        WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                        ELSE 'Applicatif'
                    END as subtype,
                    COUNT(t.id) as count,
                    SUM(CASE WHEN t.type = 1 THEN 1 ELSE 0 END) as incident_count,
                    SUM(CASE WHEN t.type = 2 THEN 1 ELSE 0 END) as demande_count
                  FROM glpi_tickets t
                  LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                  WHERE t.status IN (1,2,3,4)
                  GROUP BY subtype
                  ORDER BY subtype";
    
    $result_open = $DB->request($sql_open);
    echo "<h4>Requête SQL - Tickets Ouverts (Status: 1,2,3,4):</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Sous-type</th><th>Total</th><th>Incidents</th><th>Demandes</th></tr>";
    
    foreach ($result_open as $row) {
        echo "<tr>";
        echo "<td>" . $row['subtype'] . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "<td>" . $row['incident_count'] . "</td>";
        echo "<td>" . $row['demande_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Tickets résolus
    $sql_closed = "SELECT 
                     CASE 
                         WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                         WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                         WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                         ELSE 'Applicatif'
                     END as subtype,
                     COUNT(t.id) as count,
                     SUM(CASE WHEN t.type = 1 THEN 1 ELSE 0 END) as incident_count,
                     SUM(CASE WHEN t.type = 2 THEN 1 ELSE 0 END) as demande_count
                   FROM glpi_tickets t
                   LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                   WHERE t.status IN (5,6)
                   GROUP BY subtype
                   ORDER BY subtype";
    
    $result_closed = $DB->request($sql_closed);
    echo "<h4>Requête SQL - Tickets Résolus (Status: 5,6):</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Sous-type</th><th>Total</th><th>Incidents</th><th>Demandes</th></tr>";
    
    foreach ($result_closed as $row) {
        echo "<tr>";
        echo "<td>" . $row['subtype'] . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "<td>" . $row['incident_count'] . "</td>";
        echo "<td>" . $row['demande_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Test des statuts GLPI
    echo "<h3>4. Statuts GLPI utilisés</h3>";
    $sql_status = "SELECT 
                     status,
                     COUNT(*) as count
                   FROM glpi_tickets
                   GROUP BY status
                   ORDER BY status";
    
    $result_status = $DB->request($sql_status);
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Status</th><th>Description</th><th>Nombre</th></tr>";
    
    $status_descriptions = [
        1 => 'Nouveau',
        2 => 'En cours',
        3 => 'En attente',
        4 => 'En attente (fournisseur)',
        5 => 'Résolu',
        6 => 'Fermé'
    ];
    
    foreach ($result_status as $row) {
        $status = $row['status'];
        $description = $status_descriptions[$status] ?? 'Inconnu';
        $color = ($status == 6) ? 'green' : (in_array($status, [1,2,3,4]) ? 'orange' : 'blue');
        
        echo "<tr>";
        echo "<td style='color: $color; font-weight: bold;'>" . $status . "</td>";
        echo "<td>" . $description . "</td>";
        echo "<td>" . $row['count'] . "</td>";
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