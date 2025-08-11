<?php
// Script to check the structure of the SLA delays table
header('Content-Type: application/json');

$host = 'localhost';
$dbname = 'glpi';
$username = 'root';
$password = '';

try {
    $mysqli = new mysqli($host, $username, $password, $dbname);
    
    if ($mysqli->connect_error) {
        throw new Exception("Connection failed: " . $mysqli->connect_error);
    }
    
    $mysqli->set_charset("utf8");
    
    // Check if table exists
    $table_check = "SHOW TABLES LIKE 'glpi_plugin_itstats_sla_delays'";
    $table_result = $mysqli->query($table_check);
    
    if ($table_result->num_rows == 0) {
        echo json_encode(['error' => 'Table glpi_plugin_itstats_sla_delays does not exist']);
        exit;
    }
    
    // Get table structure
    $structure_query = "DESCRIBE glpi_plugin_itstats_sla_delays";
    $structure_result = $mysqli->query($structure_query);
    
    $columns = [];
    while ($row = $structure_result->fetch_assoc()) {
        $columns[] = $row;
    }
    
    // Get sample data
    $data_query = "SELECT * FROM glpi_plugin_itstats_sla_delays LIMIT 5";
    $data_result = $mysqli->query($data_query);
    
    $sample_data = [];
    while ($row = $data_result->fetch_assoc()) {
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