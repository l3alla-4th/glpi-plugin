<?php
/**
 * Test script for subtypes JOIN functionality
 * Access via: /glpi/plugins/itstats/ajax/test_subtypes_join.php
 */

include_once('../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

echo "<h2>Test de la jointure avec les catégories</h2>";

try {
    // 1. Tester la fonction getTicketsBySubtypes
    echo "<h3>1. Test de getTicketsBySubtypes()</h3>";
    $subtypes_data = PluginItstatsStats::getTicketsBySubtypes();
    echo "<pre>";
    print_r($subtypes_data);
    echo "</pre><br>";
    
    // 2. Tester la fonction getDetailedTicketStatsWithJoin
    echo "<h3>2. Test de getDetailedTicketStatsWithJoin()</h3>";
    $detailed_stats = PluginItstatsStats::getDetailedTicketStatsWithJoin();
    echo "<pre>";
    print_r($detailed_stats);
    echo "</pre><br>";
    
    // 3. Afficher les catégories existantes
    echo "<h3>3. Catégories existantes dans GLPI</h3>";
    global $DB;
    $categories_query = "SELECT id, name FROM glpi_itilcategories ORDER BY name";
    $categories_result = $DB->request($categories_query);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nom de la catégorie</th><th>Classification</th></tr>";
    
    foreach ($categories_result as $row) {
        $category_name = $row['name'];
        $classification = 'Applicatif'; // Par défaut
        
        if (in_array($category_name, ['infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC'])) {
            $classification = '<strong style="color: green;">Infra</strong>';
        } elseif (in_array($category_name, ['autorisation', 'SAPSD'])) {
            $classification = '<strong style="color: blue;">Applicatif</strong>';
        } else {
            $classification = '<span style="color: gray;">Applicatif (défaut)</span>';
        }
        
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $category_name . "</td>";
        echo "<td>" . $classification . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // 4. Afficher quelques exemples de tickets avec leurs catégories
    echo "<h3>4. Exemples de tickets avec leurs catégories</h3>";
    $tickets_query = "SELECT 
                        t.id,
                        t.name as ticket_name,
                        t.status,
                        t.type as ticket_type,
                        c.name as category_name,
                        CASE 
                            WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                            WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                            WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                            ELSE 'Applicatif'
                        END as subtype
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      ORDER BY t.id DESC
                      LIMIT 10";
    
    $tickets_result = $DB->request($tickets_query);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Ticket ID</th><th>Nom</th><th>Status</th><th>Type</th><th>Catégorie</th><th>Sous-type</th></tr>";
    
    foreach ($tickets_result as $row) {
        $status_color = $row['status'] == 6 ? 'green' : 'orange';
        $type_text = $row['ticket_type'] == 1 ? 'Incident' : 'Demande';
        $subtype_color = $row['subtype'] == 'Infra' ? 'green' : 'blue';
        
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . substr($row['ticket_name'], 0, 30) . "...</td>";
        echo "<td style='color: $status_color;'>" . $row['status'] . "</td>";
        echo "<td>" . $type_text . "</td>";
        echo "<td>" . ($row['category_name'] ?? 'Aucune') . "</td>";
        echo "<td style='color: $subtype_color; font-weight: bold;'>" . $row['subtype'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // 5. Statistiques par catégorie
    echo "<h3>5. Statistiques par catégorie</h3>";
    $stats_query = "SELECT 
                        c.name as category_name,
                        COUNT(t.id) as total_tickets,
                        SUM(CASE WHEN t.type = 1 THEN 1 ELSE 0 END) as incidents,
                        SUM(CASE WHEN t.type = 2 THEN 1 ELSE 0 END) as demandes,
                        SUM(CASE WHEN t.status = 6 THEN 1 ELSE 0 END) as closed,
                        SUM(CASE WHEN t.status IN (1,2,3,4) THEN 1 ELSE 0 END) as open
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      GROUP BY c.name
                      ORDER BY total_tickets DESC";
    
    $stats_result = $DB->request($stats_query);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Catégorie</th><th>Total</th><th>Incidents</th><th>Demandes</th><th>Ouverts</th><th>Fermés</th></tr>";
    
    foreach ($stats_result as $row) {
        $category_name = $row['category_name'] ?? 'Aucune catégorie';
        echo "<tr>";
        echo "<td>" . $category_name . "</td>";
        echo "<td>" . $row['total_tickets'] . "</td>";
        echo "<td>" . $row['incidents'] . "</td>";
        echo "<td>" . $row['demandes'] . "</td>";
        echo "<td style='color: orange;'>" . $row['open'] . "</td>";
        echo "<td style='color: green;'>" . $row['closed'] . "</td>";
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