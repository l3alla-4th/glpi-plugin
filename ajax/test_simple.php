<?php
// Simple test endpoint
header('Content-Type: application/json');

echo json_encode([
    'status' => 'success',
    'message' => 'Test endpoint working',
    'parameters' => $_GET
]);
?> 