<?php
include ('../../../inc/includes.php');

Session::checkRight("plugin_itstats", READ);

// Use Assets header instead of Tools
Html::header(__('IT Statistics Dashboard', 'itstats'), $_SERVER['PHP_SELF'], "assets", "pluginitstats");

echo "<div class='center'>";
echo "<h1>".__('IT Team Statistics Dashboard', 'itstats')."</h1>";
echo "<p class='center'>".__('Comprehensive analytics for IT support ticket management', 'itstats')."</p>";

// Remove the entire filter form/table, the <th> with 'Date Range Filter', the submit/reset buttons, and all usages of $start_date and $end_date in function calls. Replace those function calls with their default (no filter) versions.

// Include Chart.js with error handling
echo "<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>";
echo "<script>";
echo "
// Check if Chart.js loaded
if (typeof Chart === 'undefined') {
    console.error('Chart.js failed to load from CDN');
    document.addEventListener('DOMContentLoaded', function() {
        const errorMsg = document.createElement('div');
        errorMsg.style.cssText = 'background: #f8d7da; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px; border: 1px solid #f5c6cb;';
        errorMsg.innerHTML = '❌ Chart.js library failed to load. Please check your internet connection.';
        document.body.insertBefore(errorMsg, document.body.firstChild);
    });
}
";
echo "</script>";

// Dashboard-style layout with cards
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; margin: 20px 0;'>";

// Tickets by Status Chart
echo "<div class='card' style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>";
echo "<div class='card-header' style='border-bottom: 1px solid #dee2e6; margin-bottom: 15px; padding-bottom: 10px;'>";
echo "<h3 style='margin: 0; color: #495057;'><i class='fas fa-tasks'></i> ".__('Tickets by Status', 'itstats')."</h3>";
echo "</div>";
echo "<div class='card-body'>";
echo "<canvas id='statusChart' width='400' height='250'></canvas>";
echo "</div>";
echo "</div>";

// Tickets by Technician Chart
echo "<div class='card' style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>";
echo "<div class='card-header' style='border-bottom: 1px solid #dee2e6; margin-bottom: 15px; padding-bottom: 10px;'>";
echo "<h3 style='margin: 0; color: #495057;'><i class='fas fa-users'></i> ".__('Tickets by Technician', 'itstats')."</h3>";
echo "</div>";
echo "<div class='card-body'>";
echo "<canvas id='technicianChart' width='400' height='250'></canvas>";
echo "</div>";
echo "</div>";

echo "</div>"; // End grid row

// Full-width time chart with error handling
echo "<div class='card' style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin: 20px 0;'>";
echo "<div class='card-header' style='border-bottom: 1px solid #dee2e6; margin-bottom: 15px; padding-bottom: 10px;'>";
echo "<h3 style='margin: 0; color: #495057;'><i class='fas fa-chart-line'></i> ".__('Tickets Over Time (Last 30 Days)', 'itstats')."</h3>";
echo "</div>";
echo "<div class='card-body'>";
echo "<div id='timeChartError' style='display: none; background: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; margin-bottom: 10px;'></div>";
echo "<canvas id='timeChart' width='800' height='300'></canvas>";
echo "</div>";
echo "</div>";

// Second row of charts
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; margin: 20px 0;'>";

// Tickets by Category Chart
echo "<div class='card' style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>";
echo "<div class='card-header' style='border-bottom: 1px solid #dee2e6; margin-bottom: 15px; padding-bottom: 10px;'>";
echo "<h3 style='margin: 0; color: #495057;'><i class='fas fa-tags'></i> ".__('Top 10 Categories', 'itstats')."</h3>";
echo "</div>";
echo "<div class='card-body'>";
echo "<canvas id='categoryChart' width='400' height='250'></canvas>";
echo "</div>";
echo "</div>";

// Tickets by Priority Chart
echo "<div class='card' style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>";
echo "<div class='card-header' style='border-bottom: 1px solid #dee2e6; margin-bottom: 15px; padding-bottom: 10px;'>";
echo "<h3 style='margin: 0; color: #495057;'><i class='fas fa-exclamation-triangle'></i> ".__('Tickets by Priority', 'itstats')."</h3>";
echo "</div>";
echo "<div class='card-body'>";
echo "<canvas id='priorityChart' width='400' height='250'></canvas>";
echo "</div>";
echo "</div>";

echo "</div>"; // End grid row

// Get data for charts with error handling
try {
    $statusData = PluginItstatsStats::getTicketsByStatus();
    $technicianData = PluginItstatsStats::getTicketsByTechnician();
    $timeData = PluginItstatsStats::getTicketsOverTime(30);
    $categoryData = PluginItstatsStats::getTicketsByCategory();
    $priorityData = PluginItstatsStats::getTicketsByPriority();
    
    // Debug timeline data
    echo "<!-- Timeline Debug Data: " . json_encode($timeData) . " -->";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;'>";
    echo "<strong>Error loading data:</strong> " . $e->getMessage();
    echo "</div>";
    Html::footer();
    exit;
}

// Summary statistics cards
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;'>";

// Calculate totals
$totalTickets = array_sum(array_column($statusData, 'count'));
$totalTechnicians = count($technicianData);
$totalCategories = count($categoryData);
$avgTicketsPerDay = count($timeData) > 0 ? round(array_sum(array_column($timeData, 'count')) / count($timeData), 1) : 0;

// Summary cards
$summaryCards = [
    ['title' => 'Total Tickets', 'value' => $totalTickets, 'icon' => 'fas fa-ticket-alt', 'color' => '#007bff'],
    ['title' => 'Active Technicians', 'value' => $totalTechnicians, 'icon' => 'fas fa-user-cog', 'color' => '#28a745'],
    ['title' => 'Categories', 'value' => $totalCategories, 'icon' => 'fas fa-folder', 'color' => '#ffc107'],
    ['title' => 'Avg/Day', 'value' => $avgTicketsPerDay, 'icon' => 'fas fa-calendar-day', 'color' => '#17a2b8']
];

foreach ($summaryCards as $card) {
    echo "<div style='background: white; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center;'>";
    echo "<div style='color: {$card['color']}; font-size: 2em; margin-bottom: 10px;'><i class='{$card['icon']}'></i></div>";
    echo "<div style='font-size: 2em; font-weight: bold; color: #495057;'>{$card['value']}</div>";
    echo "<div style='color: #6c757d; font-size: 0.9em;'>{$card['title']}</div>";
    echo "</div>";
}

echo "</div>"; // End summary cards

// JavaScript for charts with enhanced error handling
echo "<script>";
echo "
document.addEventListener('DOMContentLoaded', function() {
    console.log('Initializing charts...');
    
    // Check Chart.js availability
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not available');
        return;
    }
    
    // Chart.js default configuration
    Chart.defaults.font.family = 'system-ui, -apple-system, sans-serif';
    Chart.defaults.color = '#495057';
    
    // Timeline data with validation
    const timeData = " . json_encode($timeData) . ";
    console.log('Timeline data:', timeData);
    
    // Validate timeline data
    if (!Array.isArray(timeData) || timeData.length === 0) {
        console.warn('No timeline data available');
        const errorDiv = document.getElementById('timeChartError');
        if (errorDiv) {
            errorDiv.style.display = 'block';
            errorDiv.innerHTML = '⚠️ No timeline data available for the selected period. Try expanding the date range or create some tickets.';
        }
    } else {
        console.log('Timeline data is valid, creating chart...');
        
        // Process timeline data
        const timeLabels = timeData.map(item => item.date);
        const timeCounts = timeData.map(item => parseInt(item.count) || 0);
        
        console.log('Timeline labels:', timeLabels);
        console.log('Timeline counts:', timeCounts);
        
        // Time Chart with error handling
        const timeCtx = document.getElementById('timeChart');
        if (timeCtx) {
            try {
                new Chart(timeCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: timeLabels,
                        datasets: [{
                            label: 'Tickets Created',
                            data: timeCounts,
                            borderColor: '#007bff',
                            backgroundColor: 'rgba(0, 123, 255, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#007bff',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: '#e9ecef'
                                },
                                ticks: {
                                    stepSize: 1
                                }
                            },
                            x: {
                                grid: {
                                    color: '#e9ecef'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        interaction: {
                            mode: 'nearest',
                            axis: 'x',
                            intersect: false
                        }
                    }
                });
                console.log('✅ Timeline chart created successfully');
            } catch (error) {
                console.error('❌ Timeline chart creation failed:', error);
                const errorDiv = document.getElementById('timeChartError');
                if (errorDiv) {
                    errorDiv.style.display = 'block';
                    errorDiv.innerHTML = '❌ Chart creation failed: ' + error.message;
                }
            }
        } else {
            console.error('Timeline chart canvas not found');
        }
    }
    
    try {
        // Status Chart
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            new Chart(statusCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: " . json_encode(array_column($statusData, 'status')) . ",
                    datasets: [{
                        data: " . json_encode(array_column($statusData, 'count')) . ",
                        backgroundColor: [
                            '#007bff', '#28a745', '#ffc107', '#fd7e14', '#dc3545', '#6c757d'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });
        }

        // Technician Chart
        const techCtx = document.getElementById('technicianChart');
        if (techCtx) {
            new Chart(techCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: " . json_encode(array_column($technicianData, 'technician')) . ",
                    datasets: [{
                        label: 'Total Tickets',
                        data: " . json_encode(array_column($technicianData, 'total_tickets')) . ",
                        backgroundColor: '#007bff',
                        borderRadius: 4
                    }, {
                        label: 'Solved Tickets',
                        data: " . json_encode(array_column($technicianData, 'solved_tickets')) . ",
                        backgroundColor: '#28a745',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#e9ecef'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });
        }

        // Category Chart
        const catCtx = document.getElementById('categoryChart');
        if (catCtx) {
            new Chart(catCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: " . json_encode(array_column($categoryData, 'category')) . ",
                    datasets: [{
                        data: " . json_encode(array_column($categoryData, 'count')) . ",
                        backgroundColor: '#ffc107',
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {
                                color: '#e9ecef'
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }

        // Priority Chart
        const priorityCtx = document.getElementById('priorityChart');
        if (priorityCtx) {
            new Chart(priorityCtx.getContext('2d'), {
                type: 'pie',
                data: {
                    labels: " . json_encode(array_column($priorityData, 'priority')) . ",
                    datasets: [{
                        data: " . json_encode(array_column($priorityData, 'count')) . ",
                        backgroundColor: [
                            '#28a745', '#ffc107', '#fd7e14', '#dc3545', '#6f42c1'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error creating charts:', error);
    }
});
";
echo "</script>";

echo "</div>";

Html::footer();
?>
