<?php
// Debug script specifically for the timeline chart
include('../../../inc/includes.php');

echo "<h1>📈 Timeline Chart Debug</h1>";

global $DB;

// Step 1: Test the timeline data query
echo "<h2>Step 1: Testing Timeline Data Query</h2>";

try {
    $start_date = date('Y-m-d', strtotime("-30 days"));
    $end_date = date('Y-m-d');
    
    echo "<p><strong>Date range:</strong> $start_date to $end_date</p>";
    
    $query = "
        SELECT 
            DATE(date) as ticket_date,
            COUNT(id) as count
        FROM glpi_tickets
        WHERE date BETWEEN ? AND ?
        GROUP BY DATE(date)
        ORDER BY ticket_date ASC
    ";
    
    echo "<h3>SQL Query:</h3>";
    echo "<div style='background: #f8f9fa; padding: 10px; font-family: monospace;'>";
    echo htmlspecialchars($query);
    echo "</div>";
    
    $result = $DB->request($query, [$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $data = [];
    
    echo "<h3>Raw Data Results:</h3>";
    
    if (count($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Date</th><th>Count</th><th>Day of Week</th></tr>";
        
        foreach ($result as $row) {
            $data[] = [
                'date' => $row['ticket_date'],
                'count' => (int)$row['count']
            ];
            
            $day_of_week = date('l', strtotime($row['ticket_date']));
            echo "<tr>";
            echo "<td>" . $row['ticket_date'] . "</td>";
            echo "<td>" . $row['count'] . "</td>";
            echo "<td>" . $day_of_week . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<p><strong>Total data points:</strong> " . count($data) . "</p>";
        
    } else {
        echo "<p style='color: red;'><strong>❌ No data found!</strong></p>";
        
        // Check if there are any tickets at all
        $total_query = "SELECT COUNT(*) as total FROM glpi_tickets";
        $total_result = $DB->request($total_query);
        $total_row = $total_result->current();
        
        echo "<p>Total tickets in database: " . $total_row['total'] . "</p>";
        
        if ($total_row['total'] > 0) {
            // Check date range of tickets
            $date_range_query = "SELECT MIN(date) as min_date, MAX(date) as max_date FROM glpi_tickets WHERE date IS NOT NULL";
            $date_range_result = $DB->request($date_range_query);
            $date_range_row = $date_range_result->current();
            
            echo "<p>Ticket date range: " . $date_range_row['min_date'] . " to " . $date_range_row['max_date'] . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Step 2: Test JavaScript data format
echo "<h2>Step 2: JavaScript Data Format Test</h2>";

if (!empty($data)) {
    echo "<h3>JSON Data for Chart.js:</h3>";
    
    $labels = array_column($data, 'date');
    $counts = array_column($data, 'count');
    
    echo "<p><strong>Labels (dates):</strong></p>";
    echo "<div style='background: #f8f9fa; padding: 10px; font-family: monospace;'>";
    echo htmlspecialchars(json_encode($labels));
    echo "</div>";
    
    echo "<p><strong>Data (counts):</strong></p>";
    echo "<div style='background: #f8f9fa; padding: 10px; font-family: monospace;'>";
    echo htmlspecialchars(json_encode($counts));
    echo "</div>";
    
    // Test chart rendering
    echo "<h3>Test Chart Rendering:</h3>";
    echo "<canvas id='testChart' width='800' height='300' style='border: 1px solid #ccc;'></canvas>";
    
    echo "<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>";
    echo "<script>";
    echo "
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Testing timeline chart...');
        
        const labels = " . json_encode($labels) . ";
        const data = " . json_encode($counts) . ";
        
        console.log('Labels:', labels);
        console.log('Data:', data);
        
        const ctx = document.getElementById('testChart');
        if (ctx) {
            try {
                new Chart(ctx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Tickets Created',
                            data: data,
                            borderColor: '#007bff',
                            backgroundColor: 'rgba(0, 123, 255, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
                console.log('✅ Chart created successfully!');
            } catch (error) {
                console.error('❌ Chart creation failed:', error);
                document.getElementById('testChart').style.border = '2px solid red';
                document.getElementById('testChart').insertAdjacentHTML('afterend', '<p style=\"color: red;\">Chart creation failed: ' + error.message + '</p>');
            }
        } else {
            console.error('❌ Canvas element not found');
        }
    });
    ";
    echo "</script>";
    
} else {
    echo "<p style='color: orange;'>No data available for chart testing.</p>";
}

// Step 3: Check for common issues
echo "<h2>Step 3: Common Issues Check</h2>";

echo "<h3>Date Format Issues:</h3>";
try {
    $sample_query = "SELECT date, DATE(date) as formatted_date FROM glpi_tickets WHERE date IS NOT NULL LIMIT 5";
    $sample_result = $DB->request($sample_query);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Original Date</th><th>Formatted Date</th><th>Valid?</th></tr>";
    
    foreach ($sample_result as $row) {
        $is_valid = strtotime($row['date']) !== false ? '✅' : '❌';
        echo "<tr>";
        echo "<td>" . $row['date'] . "</td>";
        echo "<td>" . $row['formatted_date'] . "</td>";
        echo "<td>" . $is_valid . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error checking date formats: " . $e->getMessage() . "</p>";
}

echo "<h3>Chart.js Library Check:</h3>";
echo "<script>";
echo "
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart !== 'undefined') {
        console.log('✅ Chart.js loaded successfully. Version:', Chart.version);
        document.write('<p style=\"color: green;\">✅ Chart.js is loaded (Version: ' + Chart.version + ')</p>');
    } else {
        console.error('❌ Chart.js not loaded');
        document.write('<p style=\"color: red;\">❌ Chart.js is not loaded</p>');
    }
});
";
echo "</script>";

// Step 4: Generate sample data if needed
echo "<h2>Step 4: Generate Sample Data</h2>";

if (empty($data)) {
    echo "<form method='post' action='" . $_SERVER['PHP_SELF'] . "'>";
    echo "<p>No timeline data found. Would you like to create sample data for testing?</p>";
    echo "<input type='submit' name='create_sample_data' value='Create Sample Timeline Data' class='submit'>";
    echo "</form>";
    
    if (isset($_POST['create_sample_data'])) {
        echo "<h3>Creating Sample Data...</h3>";
        
        try {
            // Create tickets for the last 10 days
            for ($i = 9; $i >= 0; $i--) {
                $ticket_date = date('Y-m-d H:i:s', strtotime("-$i days"));
                $tickets_per_day = rand(1, 5);
                
                for ($j = 0; $j < $tickets_per_day; $j++) {
                    $ticket = new Ticket();
                    $ticket_data = [
                        'name' => "Sample Ticket - Day $i, Ticket $j",
                        'content' => "This is sample data for timeline testing",
                        'status' => rand(1, 6),
                        'priority' => rand(1, 5),
                        'date' => $ticket_date,
                        'type' => 1
                    ];
                    
                    $ticket_id = $ticket->add($ticket_data);
                    if ($ticket_id) {
                        echo "Created ticket #$ticket_id for $ticket_date<br>";
                    }
                }
            }
            
            echo "<p style='color: green;'><strong>✅ Sample data created! Refresh the page to see the timeline chart.</strong></p>";
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Error creating sample data: " . $e->getMessage() . "</p>";
        }
    }
}

echo "<h2>🎯 Summary & Recommendations</h2>";
echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>Timeline Chart Troubleshooting:</strong></p>";
echo "<ul>";
echo "<li><strong>If no data:</strong> No tickets in the last 30 days - create sample data or check date range</li>";
echo "<li><strong>If data exists but chart doesn't show:</strong> JavaScript error - check browser console</li>";
echo "<li><strong>If Chart.js not loaded:</strong> CDN issue - check internet connection</li>";
echo "<li><strong>If dates are invalid:</strong> Database date format issue - check date column</li>";
echo "</ul>";
echo "</div>";
?>
