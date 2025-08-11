<?php
// Test data generator for GLPI IT Statistics Plugin
// Run this script to create sample tickets for testing

include('../../../inc/includes.php');

// Check if user has admin rights
if (!Session::haveRight("config", UPDATE)) {
    die("You need admin rights to run this script");
}

echo "<h2>Creating Test Data for IT Statistics Plugin</h2>\n";

// Sample data arrays
$categories = [
    'Hardware Issues',
    'Software Problems', 
    'Network Connectivity',
    'Email Issues',
    'Printer Problems',
    'Account Access',
    'System Performance'
];

$priorities = [1, 2, 3, 4, 5]; // Very Low to Very High
$statuses = [1, 2, 3, 4, 5, 6]; // New, Assigned, Planned, Waiting, Solved, Closed

// Get some users to assign as technicians
$users = [];
$user_iterator = $DB->request([
    'SELECT' => ['id', 'name'],
    'FROM' => 'glpi_users',
    'WHERE' => ['is_active' => 1],
    'LIMIT' => 5
]);

foreach ($user_iterator as $user) {
    $users[] = $user['id'];
}

if (empty($users)) {
    die("No active users found. Please create some users first.");
}

// Create categories if they don't exist
$category_ids = [];
foreach ($categories as $cat_name) {
    $category = new ITILCategory();
    $existing = $category->find(['name' => $cat_name]);
    
    if (empty($existing)) {
        $cat_id = $category->add([
            'name' => $cat_name,
            'comment' => 'Test category for statistics'
        ]);
        echo "Created category: $cat_name (ID: $cat_id)<br>\n";
    } else {
        $cat_id = array_keys($existing)[0];
        echo "Using existing category: $cat_name (ID: $cat_id)<br>\n";
    }
    $category_ids[] = $cat_id;
}

// Create 50 test tickets
echo "<br>Creating test tickets...<br>\n";

for ($i = 1; $i <= 50; $i++) {
    $ticket = new Ticket();
    
    // Random date within last 30 days
    $random_days = rand(0, 30);
    $ticket_date = date('Y-m-d H:i:s', strtotime("-$random_days days"));
    
    // Random solve date (if status is solved/closed)
    $status = $statuses[array_rand($statuses)];
    $solve_date = null;
    if ($status >= 5) { // Solved or Closed
        $solve_hours = rand(1, 72); // 1-72 hours to solve
        $solve_date = date('Y-m-d H:i:s', strtotime($ticket_date . " +$solve_hours hours"));
    }
    
    $ticket_data = [
        'name' => "Test Ticket #$i - " . $categories[array_rand($categories)],
        'content' => "This is a test ticket created for testing the IT Statistics plugin. Ticket number $i.",
        'status' => $status,
        'priority' => $priorities[array_rand($priorities)],
        'itilcategories_id' => $category_ids[array_rand($category_ids)],
        'users_id_assign' => $users[array_rand($users)],
        'date' => $ticket_date,
        'solvedate' => $solve_date,
        'type' => 1, // Incident
        'impact' => rand(1, 5),
        'urgency' => rand(1, 5)
    ];
    
    $ticket_id = $ticket->add($ticket_data);
    
    if ($ticket_id) {
        echo "Created ticket #$i (ID: $ticket_id) - Status: $status<br>\n";
    } else {
        echo "Failed to create ticket #$i<br>\n";
    }
    
    // Add some variety - don't create all at once
    if ($i % 10 == 0) {
        echo "<br>Created $i tickets so far...<br>\n";
        flush();
    }
}

echo "<br><strong>Test data creation completed!</strong><br>\n";
echo "Created 50 test tickets with various statuses, priorities, and categories.<br>\n";
echo "You can now test the IT Statistics plugin.<br>\n";
?>
