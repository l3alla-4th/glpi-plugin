<?php
// Test script to check database connection options
header('Content-Type: application/json');

$extensions = [
    'mysqli' => extension_loaded('mysqli'),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'mysql' => extension_loaded('mysql')
];

$response = [
    'extensions' => $extensions,
    'php_version' => PHP_VERSION,
    'available_methods' => []
];

// Test different connection methods
if ($extensions['mysqli']) {
    $response['available_methods'][] = 'mysqli';
}

if ($extensions['pdo_mysql']) {
    $response['available_methods'][] = 'pdo_mysql';
}

if ($extensions['mysql']) {
    $response['available_methods'][] = 'mysql (deprecated)';
}

echo json_encode($response, JSON_PRETTY_PRINT);
?> 