<?php
// Debug endpoint to identify the issue
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Force JSON content type
header('Content-Type: application/json; charset=utf-8');

// Prevent any output before JSON
ob_clean();

// Simple response
$response = [
    'status' => 'success',
    'message' => 'Debug endpoint working',
    'timestamp' => date('Y-m-d H:i:s'),
    'parameters' => $_GET
];

echo json_encode($response);
exit;
?> 