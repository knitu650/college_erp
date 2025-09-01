<?php $this->setLayout('admin'); ?>

<?php $this->section('content'); ?>
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
            <p class="text-muted">Welcome back, <?= user()->first_name ?>! Here's what's happening at your college.</p>
        </div>
        <div>
            <button class="btn btn-outline-primary" onclick="refreshDashboard()">
                <i class="fas fa-sync-alt me-2"></i>Refresh
            </button>
            <div class="btn-group">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="fas fa-download me-2"></i>Export
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="/admin/dashboard/export?format=pdf">
                        <i class="fas fa-file-pdf me-2"></i>PDF
                    </a></li>
                    <li><a class="dropdown-item" href="/admin/dashboard/export?format=excel">
                        <i class="fas fa-file-excel me-2"></i>Excel
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-primary text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Students</div>
                            <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['total_students']) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-success text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Faculty</div>
                            <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['total_faculty']) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chalkboard-teacher fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-info text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Today's Attendance</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['today_attendance']['percentage'] ?>%</div>
                            <div class="text-xs"><?= $stats['today_attendance']['present'] ?>/<?= $stats['today_attendance']['total'] ?> Present</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-check fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-warning text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Monthly Revenue</div>
                            <div class="h5 mb-0 font-weight-bold"><?= formatIndianCurrency($stats['monthly_revenue']) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Student Enrollment Trends</h6>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary active" onclick="loadEnrollmentChart('12')">12M</button>
                        <button class="btn btn-outline-secondary" onclick="loadEnrollmentChart('6')">6M</button>
                        <button class="btn btn-outline-secondary" onclick="loadEnrollmentChart('3')">3M</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="enrollmentChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Course Popularity</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="courseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Content Row -->
    <div class="row">
        <!-- Recent Activities -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activities</h6>
                    <a href="/admin/activities" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_activities as $activity): ?>
                        <div class="list-group-item">
                            <div class="d-flex align-items-center">
                                <img src="<?= $activity['avatar'] ?: asset('images/default-avatar.png') ?>" 
                                     class="avatar avatar-sm me-3" alt="User">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?= $activity['first_name'] . ' ' . $activity['last_name'] ?></h6>
                                    <p class="mb-1 text-muted"><?= $activity['description'] ?></p>
                                    <small class="text-muted"><?= timeAgo($activity['created_at']) ?></small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Pending Approvals -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Pending Approvals</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <div class="border-left-primary p-3">
                                <div class="text-primary text-uppercase font-weight-bold text-xs mb-1">Admissions</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $pending_approvals['admissions'] ?></div>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border-left-warning p-3">
                                <div class="text-warning text-uppercase font-weight-bold text-xs mb-1">Leave Applications</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $pending_approvals['leave_applications'] ?></div>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border-left-info p-3">
                                <div class="text-info text-uppercase font-weight-bold text-xs mb-1">Fee Waivers</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $pending_approvals['fee_waivers'] ?></div>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border-left-danger p-3">
                                <div class="text-danger text-uppercase font-weight-bold text-xs mb-1">Documents</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $pending_approvals['document_verifications'] ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Alerts -->
    <?php if (!empty($system_alerts)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-left-warning">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-warning">System Alerts</h6>
                </div>
                <div class="card-body">
                    <?php foreach ($system_alerts as $alert): ?>
                    <div class="alert alert-<?= $alert['type'] ?> alert-dismissible fade show" role="alert">
                        <?= $alert['message'] ?>
                        <?php if (isset($alert['action_url'])): ?>
                        <a href="<?= $alert['action_url'] ?>" class="btn btn-sm btn-outline-<?= $alert['type'] ?> ms-2">
                            Take Action
                        </a>
                        <?php endif; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Upcoming Events -->
    <?php if (!empty($upcoming_events)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Upcoming Events</h6>
                    <a href="/admin/events" class="btn btn-sm btn-outline-primary">Manage Events</a>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php foreach ($upcoming_events as $event): ?>
                        <div class="timeline-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?= $event['title'] ?></h6>
                                    <p class="text-muted mb-1"><?= $event['description'] ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?= formatDate($event['event_date']) ?>
                                        <i class="fas fa-clock ms-2 me-1"></i>
                                        <?= formatTime($event['start_time']) ?>
                                    </small>
                                </div>
                                <span class="badge bg-primary"><?= $event['type'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Initialize charts
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
});

function initializeCharts() {
    // Enrollment Chart
    const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
    new Chart(enrollmentCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($charts_data['student_enrollment']['labels']) ?>,
            datasets: [{
                label: 'New Admissions',
                data: <?= json_encode($charts_data['student_enrollment']['data']) ?>,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    
    // Course Popularity Chart
    const courseCtx = document.getElementById('courseChart').getContext('2d');
    new Chart(courseCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($charts_data['course_popularity']['labels']) ?>,
            datasets: [{
                data: <?= json_encode($charts_data['course_popularity']['data']) ?>,
                backgroundColor: [
                    '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7',
                    '#DDA0DD', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E9'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function refreshDashboard() {
    const refreshBtn = event.target.closest('button');
    const originalHtml = refreshBtn.innerHTML;
    
    refreshBtn.disabled = true;
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Refreshing...';
    
    $.get('/admin/dashboard/refresh-stats')
        .done(function(response) {
            if (response.success) {
                location.reload();
            } else {
                App.utils.notify('Failed to refresh dashboard', 'error');
            }
        })
        .fail(function() {
            App.utils.notify('Failed to refresh dashboard', 'error');
        })
        .always(function() {
            refreshBtn.disabled = false;
            refreshBtn.innerHTML = originalHtml;
        });
}

function loadEnrollmentChart(months) {
    $.get('/admin/dashboard/enrollment-chart', { period: months })
        .done(function(response) {
            if (response.success) {
                // Update chart data
                const chart = Chart.getChart('enrollmentChart');
                chart.data.labels = response.data.labels;
                chart.data.datasets[0].data = response.data.data;
                chart.update();
            }
        });
}

// Auto-refresh dashboard every 5 minutes
setInterval(function() {
    $.get('/admin/dashboard/quick-stats')
        .done(function(response) {
            if (response.success) {
                updateQuickStats(response.data);
            }
        });
}, 300000); // 5 minutes

function updateQuickStats(stats) {
    // Update stats cards without full page refresh
    $('.stats-card').each(function() {
        const card = $(this);
        const statType = card.data('stat-type');
        if (stats[statType] !== undefined) {
            card.find('.h5').text(stats[statType].toLocaleString());
        }
    });
}
</script>
<?php $this->endSection(); ?>