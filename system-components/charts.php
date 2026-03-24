<?php
/**
 * UI Components - Charts
 */
$pageTitle = "Charts";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">Charts</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Charts</a></li>
            </ul>
        </div>

        <!-- Line Chart -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Line Chart (Chart.js)</h4>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="lineChart"></canvas>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>var ctx = document.getElementById('lineChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Patients',
            data: [65, 59, 80, 81, 56, 55],
            borderColor: '#1572e8',
            tension: 0.4,
            fill: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});</code></pre>
            </div>
        </div>

        <!-- Bar Chart -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bar Chart</h4>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="barChart"></canvas>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Cardiology', 'Neurology', 'Pediatrics', 'Surgery', 'Oncology'],
        datasets: [{
            label: 'Appointments',
            data: [120, 85, 95, 60, 45],
            backgroundColor: ['#1572e8', '#6861ce', '#31ce36', '#ffad46', '#f25961']
        }]
    }
});</code></pre>
            </div>
        </div>

        <!-- Doughnut & Pie Charts -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Doughnut Chart</h4>
                    </div>
                    <div class="card-body">
                        <div style="height: 250px;">
                            <canvas id="doughnutChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Pie Chart</h4>
                    </div>
                    <div class="card-body">
                        <div style="height: 250px;">
                            <canvas id="pieChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Doughnut Chart
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Male', 'Female', 'Other'],
        datasets: [{
            data: [55, 40, 5],
            backgroundColor: ['#1572e8', '#f25961', '#31ce36']
        }]
    }
});

// Pie Chart
new Chart(ctx, {
    type: 'pie',
    data: {
        labels: ['OPD', 'IPD', 'Emergency'],
        datasets: [{
            data: [300, 150, 50],
            backgroundColor: ['#1572e8', '#6861ce', '#ffad46']
        }]
    }
});</code></pre>
            </div>
        </div>

        <!-- Mixed Chart -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Mixed Chart (Line + Bar)</h4>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="mixedChart"></canvas>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [
            {
                type: 'line',
                label: 'Average',
                data: [65, 70, 75, 80, 85, 90],
                borderColor: '#f25961',
                fill: false
            },
            {
                type: 'bar',
                label: 'Patients',
                data: [50, 60, 70, 80, 90, 100],
                backgroundColor: '#1572e8'
            }
        ]
    }
});</code></pre>
            </div>
        </div>

        <!-- Circle Progress -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Circle Progress (Chart Circle)</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div class="chart-circle" data-value="0.75">
                            <span class="chart-circle-text">75%</span>
                        </div>
                        <p class="mt-2">Occupancy</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="chart-circle chart-circle-success" data-value="0.90">
                            <span class="chart-circle-text">90%</span>
                        </div>
                        <p class="mt-2">Performance</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="chart-circle chart-circle-warning" data-value="0.45">
                            <span class="chart-circle-text">45%</span>
                        </div>
                        <p class="mt-2">Tasks</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="chart-circle chart-circle-danger" data-value="0.25">
                            <span class="chart-circle-text">25%</span>
                        </div>
                        <p class="mt-2">Issues</p>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="chart-circle" data-value="0.75"&gt;
    &lt;span class="chart-circle-text"&gt;75%&lt;/span&gt;
&lt;/div&gt;

// Color variations
chart-circle            // Primary (blue)
chart-circle-success    // Green
chart-circle-warning    // Yellow
chart-circle-danger     // Red</code></pre>
            </div>
        </div>

        <!-- Sparklines -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Sparklines (Inline Mini Charts)</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <p class="mb-1">Line Sparkline</p>
                        <span class="sparkline-line">5,10,5,20,18,17,29,10,18</span>
                    </div>
                    <div class="col-md-4 mb-4">
                        <p class="mb-1">Bar Sparkline</p>
                        <span class="sparkline-bar">5,10,5,20,18,17,29,10,18</span>
                    </div>
                    <div class="col-md-4 mb-4">
                        <p class="mb-1">Tristate Sparkline</p>
                        <span class="sparkline-tristate">1,1,-1,1,-1,-1,1,-1</span>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>// Line Sparkline
$('.sparkline-line').sparkline([5,10,5,20,18,17,29,10,18], {
    type: 'line',
    width: '100',
    height: '30',
    lineColor: '#1572e8',
    fillColor: 'rgba(21, 114, 232, 0.2)'
});

// Bar Sparkline
$('.sparkline-bar').sparkline([5,10,5,20,18,17,29,10,18], {
    type: 'bar',
    width: '100',
    height: '30',
    barColor: '#31ce36'
});</code></pre>
            </div>
        </div>

        <!-- Dynamic Data Loading -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Dynamic Chart Updates</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Create chart reference
var myChart = new Chart(ctx, {
    type: 'line',
    data: { labels: [], datasets: [{ data: [] }] }
});

// Update data dynamically
function updateChart(newLabels, newData) {
    myChart.data.labels = newLabels;
    myChart.data.datasets[0].data = newData;
    myChart.update();
}

// AJAX data loading
$.ajax({
    url: 'api/chart-data.php',
    success: function(response) {
        updateChart(response.labels, response.data);
    }
});

// Add single data point
function addDataPoint(label, value) {
    myChart.data.labels.push(label);
    myChart.data.datasets[0].data.push(value);
    myChart.update();
}

// Remove first data point
function removeFirstPoint() {
    myChart.data.labels.shift();
    myChart.data.datasets[0].data.shift();
    myChart.update();
}</code></pre>
            </div>
        </div>

    </div>
</div>

<script>
$(document).ready(function() {
    // Line Chart
    var lineCtx = document.getElementById('lineChart').getContext('2d');
    new Chart(lineCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'],
            datasets: [{
                label: 'Patients',
                data: [65, 59, 80, 81, 56, 55, 72, 85],
                borderColor: '#1572e8',
                backgroundColor: 'rgba(21, 114, 232, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Appointments',
                data: [45, 49, 60, 71, 46, 45, 62, 75],
                borderColor: '#31ce36',
                backgroundColor: 'rgba(49, 206, 54, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Bar Chart
    var barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: ['Cardiology', 'Neurology', 'Pediatrics', 'Surgery', 'Oncology', 'Emergency'],
            datasets: [{
                label: 'Appointments This Month',
                data: [120, 85, 95, 60, 45, 150],
                backgroundColor: [
                    '#1572e8', '#6861ce', '#31ce36', '#ffad46', '#f25961', '#48abf7'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Doughnut Chart
    var doughnutCtx = document.getElementById('doughnutChart').getContext('2d');
    new Chart(doughnutCtx, {
        type: 'doughnut',
        data: {
            labels: ['Male', 'Female', 'Other'],
            datasets: [{
                data: [55, 40, 5],
                backgroundColor: ['#1572e8', '#f25961', '#31ce36']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Pie Chart
    var pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: ['OPD', 'IPD', 'Emergency', 'Lab'],
            datasets: [{
                data: [300, 150, 50, 100],
                backgroundColor: ['#1572e8', '#6861ce', '#ffad46', '#31ce36']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Mixed Chart
    var mixedCtx = document.getElementById('mixedChart').getContext('2d');
    new Chart(mixedCtx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [
                {
                    type: 'line',
                    label: 'Average',
                    data: [65, 70, 75, 80, 85, 90],
                    borderColor: '#f25961',
                    backgroundColor: 'transparent',
                    tension: 0.4
                },
                {
                    type: 'bar',
                    label: 'Actual',
                    data: [50, 60, 70, 80, 90, 100],
                    backgroundColor: '#1572e8'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Sparklines
    $('.sparkline-line').sparkline('html', {
        type: 'line',
        width: '150',
        height: '40',
        lineColor: '#1572e8',
        fillColor: 'rgba(21, 114, 232, 0.2)'
    });

    $('.sparkline-bar').sparkline('html', {
        type: 'bar',
        width: '150',
        height: '40',
        barColor: '#31ce36'
    });

    $('.sparkline-tristate').sparkline('html', {
        type: 'tristate',
        width: '150',
        height: '40',
        posBarColor: '#31ce36',
        negBarColor: '#f25961'
    });
});
</script>

