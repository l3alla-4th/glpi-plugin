<?php
// Test script to check includes path
echo "Testing includes path...\n";

// Try different paths
$paths = [
    '../../../../inc/includes.php',
    '../../../inc/includes.php',
    '../../inc/includes.php',
    '../inc/includes.php'
];

foreach ($paths as $path) {
    echo "Testing path: $path\n";
    if (file_exists($path)) {
        echo "✅ Path exists: $path\n";
        try {
            include_once($path);
            echo "✅ Include successful: $path\n";
            break;
        } catch (Exception $e) {
            echo "❌ Include failed: " . $e->getMessage() . "\n";
        }
    } else {
        echo "❌ Path does not exist: $path\n";
    }
}

echo "Current directory: " . __DIR__ . "\n";
echo "Script completed.\n";
?> 