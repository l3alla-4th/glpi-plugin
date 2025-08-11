<?php
/**
 * Test script for Incident/Demande graph
 * Access via: /glpi/plugins/itstats/ajax/test_graph_incident_demande.php
 */

include_once('../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Test du graphique Incident/Demande</h2>";

try {
    // Test de la fonction principale
    echo "<h3>1. Test de getDetailedTicketStatsWithJoin()</h3>";
    $detailedStats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    echo "<pre>";
    print_r($detailedStats);
    echo "</pre><br>";
    
    // Test des données pour le graphique
    echo "<h3>2. Données pour le graphique 'Tickets ouverts par type'</h3>";
    
    // Extraire les données pour les tickets ouverts par type (Incident/Demande)
    $openTicketsByType = [];
    $totalIncidents = 0;
    $totalDemandes = 0;
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        if (isset($detailedStats['open'][$subtype])) {
            $totalIncidents += $detailedStats['open'][$subtype]['incident_count'];
            $totalDemandes += $detailedStats['open'][$subtype]['demande_count'];
        }
    }
    
    // Créer le tableau pour le graphique Incident/Demande
    if ($totalIncidents > 0) {
        $openTicketsByType[] = [
            'type' => 'Incident',
            'count' => $totalIncidents
        ];
    }
    if ($totalDemandes > 0) {
        $openTicketsByType[] = [
            'type' => 'Demande',
            'count' => $totalDemandes
        ];
    }
    
    echo "<h4>Données pour le graphique:</h4>";
    echo "<pre>";
    print_r($openTicketsByType);
    echo "</pre><br>";
    
    // Afficher le détail par sous-type
    echo "<h4>Détail par sous-type:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Sous-type</th><th>Incidents</th><th>Demandes</th><th>Total</th></tr>";
    
    foreach (['Infra', 'Applicatif'] as $subtype) {
        $data = $detailedStats['open'][$subtype] ?? ['incident_count' => 0, 'demande_count' => 0, 'total' => 0];
        echo "<tr>";
        echo "<td><strong>" . $subtype . "</strong></td>";
        echo "<td>" . $data['incident_count'] . "</td>";
        echo "<td>" . $data['demande_count'] . "</td>";
        echo "<td>" . $data['total'] . "</td>";
        echo "</tr>";
    }
    
    echo "<tr style='background-color: #f8f9fa; font-weight: bold;'>";
    echo "<td><strong>TOTAL</strong></td>";
    echo "<td>" . $totalIncidents . "</td>";
    echo "<td>" . $totalDemandes . "</td>";
    echo "<td>" . ($totalIncidents + $totalDemandes) . "</td>";
    echo "</tr>";
    echo "</table><br>";
    
    // Test de la requête SQL directe pour vérifier
    echo "<h3>3. Vérification SQL directe</h3>";
    global $DB;
    
    $sql_test = "SELECT 
                    t.type as ticket_type,
                    COUNT(t.id) as count
                  FROM glpi_tickets t
                  WHERE t.status IN (1,2,3,4)
                  GROUP BY t.type
                  ORDER BY t.type";
    
    $result = $DB->request($sql_test);
    echo "<h4>Requête SQL - Tickets par type (Status: 1,2,3,4):</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Type de ticket</th><th>Description</th><th>Nombre</th></tr>";
    
    $type_descriptions = [
        1 => 'Incident',
        2 => 'Demande',
        3 => 'Information',
        4 => 'Tâche',
        5 => 'Projet'
    ];
    
    foreach ($result as $row) {
        $type = $row['ticket_type'];
        $description = $type_descriptions[$type] ?? 'Inconnu';
        
        echo "<tr>";
        echo "<td>" . $type . "</td>";
        echo "<td>" . $description . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Test de la requête avec catégories pour voir la répartition
    echo "<h3>4. Répartition par catégorie et type</h3>";
    $sql_detail = "SELECT 
                     CASE 
                         WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                         WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                         WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                         ELSE 'Applicatif'
                     END as subtype,
                     t.type as ticket_type,
                     COUNT(t.id) as count
                   FROM glpi_tickets t
                   LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                   WHERE t.status IN (1,2,3,4)
                   GROUP BY subtype, ticket_type
                   ORDER BY subtype, ticket_type";
    
    $result_detail = $DB->request($sql_detail);
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Sous-type</th><th>Type de ticket</th><th>Description</th><th>Nombre</th></tr>";
    
    foreach ($result_detail as $row) {
        $type = $row['ticket_type'];
        $description = $type_descriptions[$type] ?? 'Inconnu';
        
        echo "<tr>";
        echo "<td>" . $row['subtype'] . "</td>";
        echo "<td>" . $type . "</td>";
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