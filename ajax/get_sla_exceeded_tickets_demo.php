<?php
// Demo AJAX endpoint with test data
header('Content-Type: application/json');

// Récupérer les paramètres
$technician = $_GET['technician'] ?? '';

if (empty($technician)) {
    http_response_code(400);
    echo json_encode(['error' => 'Technician name is required']);
    exit;
}

// Données de test
$test_data = [
    [
        'id' => 123,
        'name' => 'Problème réseau urgent',
        'type' => 'Incident',
        'date' => '2024-01-15 10:30:00'
    ],
    [
        'id' => 124,
        'name' => 'Demande accès système',
        'type' => 'Demande Assistance',
        'date' => '2024-01-16 14:20:00'
    ],
    [
        'id' => 125,
        'name' => 'Nouvelle fonctionnalité demandée',
        'type' => 'Demande Evolution',
        'date' => '2024-01-17 09:15:00'
    ],
    [
        'id' => 126,
        'name' => 'Problème d\'impression',
        'type' => 'Incident',
        'date' => '2024-01-18 11:45:00'
    ]
];

echo json_encode($test_data);
?> 