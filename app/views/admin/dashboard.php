<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0">Admin Dashboard</h1>
        <p class="text-muted">Welcome back, <?= htmlspecialchars($auth->user()['name']) ?>!</p>
    </div>
    <div>
        <span class="badge bg-success">
            <i class="fas fa-circle me-1"></i>System Online
        </span>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Total Students</div>
                        <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['total_students']) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-user-graduate fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card success">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Total Faculty</div>
                        <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['total_faculty']) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chalkboard-teacher fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card warning">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Pending Fees</div>
                        <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['pending_fees']) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card info">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-uppercase mb-1">Active Courses</div>
                        <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['total_courses']) ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-book fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-xl-8 col-lg-7">
        <div class="card">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold">Monthly Admissions Overview</h6>
            </div>
            <div class="card-body">
                <canvas id="admissionsChart" width="100%" height="40"></canvas>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5">
        <div class="card">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/admin/students/create" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>Add New Student
                    </a>
                    <a href="/admin/faculty/create" class="btn btn-success">
                        <i class="fas fa-user-tie me-2"></i>Add New Faculty
                    </a>
                    <a href="/admin/courses/create" class="btn btn-info">
                        <i class="fas fa-book me-2"></i>Add New Course
                    </a>
                    <a href="/admin/announcements/create" class="btn btn-warning">
                        <i class="fas fa-bullhorn me-2"></i>Send Announcement
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities and Pending Approvals -->
<div class="row">
    <div class="col-xl-8 col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold">Recent Activities</h6>
                <a href="/admin/activities" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (!empty($recent_activities)): ?>
                    <div class="timeline">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker bg-primary"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1"><?= htmlspecialchars($activity['title']) ?></h6>
                                    <p class="text-muted mb-1"><?= htmlspecialchars($activity['description']) ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= timeAgo($activity['timestamp']) ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p>No recent activities</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5">
        <div class="card">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold">Pending Approvals</h6>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-user-graduate text-primary me-2"></i>
                            Student Admissions
                        </div>
                        <span class="badge bg-primary rounded-pill"><?= $pending_approvals['student_admissions'] ?></span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-calendar-times text-warning me-2"></i>
                            Leave Applications
                        </div>
                        <span class="badge bg-warning rounded-pill"><?= $pending_approvals['leave_applications'] ?></span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-undo text-danger me-2"></i>
                            Fee Refunds
                        </div>
                        <span class="badge bg-danger rounded-pill"><?= $pending_approvals['fee_refunds'] ?></span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-user-tie text-success me-2"></i>
                            Faculty Applications
                        </div>
                        <span class="badge bg-success rounded-pill"><?= $pending_approvals['faculty_applications'] ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold">System Status</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <div class="p-3">
                            <i class="fas fa-server fa-2x text-success mb-2"></i>
                            <div class="small font-weight-bold">Server</div>
                            <div class="text-success small">Online</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3">
                            <i class="fas fa-database fa-2x text-success mb-2"></i>
                            <div class="small font-weight-bold">Database</div>
                            <div class="text-success small">Connected</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Charts
document.addEventListener('DOMContentLoaded', function() {
    // Admissions Chart
    const ctx = document.getElementById('admissionsChart').getContext('2d');
    
    fetch('/admin/dashboard/chart-data?type=admissions')
        .then(response => response.json())
        .then(data => {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(item => item.month),
                    datasets: [{
                        label: 'Monthly Admissions',
                        data: data.map(item => item.count),
                        borderColor: 'rgb(37, 99, 235)',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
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
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        })
        .catch(error => console.error('Error loading chart data:', error));
});
</script>