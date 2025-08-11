<?php
// Script to check the structure of the SLA delays table using GLPI
include_once('../../../../../inc/includes.php');

// Vérifier les permissions
Session::checkLoginUser();

header('Content-Type: application/json');

try {
    global $DB;
    
    // Check if table exists
    $table_check = "SHOW TABLES LIKE 'glpi_plugin_itstats_sla_delays'";
    $table_result = $DB->request($table_check);
    
    if (count($table_result) == 0) {
        echo json_encode(['error' => 'Table glpi_plugin_itstats_sla_delays does not exist']);
        exit;
    }
    
    // Get table structure
    $structure_query = "DESCRIBE glpi_plugin_itstats_sla_delays";
    $structure_result = $DB->request($structure_query);
    
    $columns = [];
    foreach ($structure_result as $row) {
        $columns[] = $row;
    }
    
    // Get sample data
    $data_query = "SELECT * FROM glpi_plugin_itstats_sla_delays LIMIT 5";
    $data_result = $DB->request($data_query);
    
    $sample_data = [];
    foreach ($data_result as $row) {
        $sample_data[] = $row;
    }
    
    $response = [
        'table_exists' => true,
        'columns' => $columns,
        'sample_data' => $sample_data
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?> 