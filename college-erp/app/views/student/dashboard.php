<?php $this->setLayout('student'); ?>

<?php $this->section('content'); ?>
<div class="container-fluid">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-primary text-white border-0">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h3 mb-2">Welcome back, <?= $student->getFullName() ?>!</h1>
                            <p class="mb-0">
                                <strong>Student ID:</strong> <?= $student->student_id ?> | 
                                <strong>Course:</strong> <?= $student->course()->name ?? 'N/A' ?> | 
                                <strong>Semester:</strong> <?= $student->semester ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-center">
                            <img src="<?= $student->getAvatarUrl() ?>" 
                                 alt="Student Photo" 
                                 class="rounded-circle border border-white"
                                 style="width: 80px; height: 80px; object-fit: cover;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-success text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Attendance</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['attendance_percentage'] ?>%</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-check fa-2x text-white-50"></i>
                        </div>
                    </div>
                    <div class="progress mt-2" style="height: 4px;">
                        <div class="progress-bar bg-white" 
                             style="width: <?= $stats['attendance_percentage'] ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-info text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Current GPA</div>
                            <div class="h5 mb-0 font-weight-bold"><?= number_format($stats['current_semester_gpa'], 2) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-white-50"></i>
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
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Pending Fees</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['pending_fees'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card bg-gradient-secondary text-white">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Library Books</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['library_books_issued'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Academic Progress -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Academic Progress</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>Semester <?= $stats['academic_progress']['completed_semesters'] ?> of <?= $stats['academic_progress']['total_semesters'] ?> completed</span>
                                <span class="font-weight-bold"><?= $stats['academic_progress']['progress_percentage'] ?>%</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-success" 
                                     style="width: <?= $stats['academic_progress']['progress_percentage'] ?>%"></div>
                            </div>
                            <small class="text-muted mt-1">
                                <?= $stats['academic_progress']['remaining_semesters'] ?> semesters remaining
                            </small>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="h4 text-primary mb-0"><?= number_format($stats['overall_gpa'], 2) ?></div>
                            <small class="text-muted">Overall GPA</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content Row -->
    <div class="row">
        <!-- Today's Schedule -->
        <div class="col-xl-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Today's Schedule</h6>
                    <a href="/student/timetable" class="btn btn-sm btn-outline-primary">View Full Timetable</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($today_timetable)): ?>
                    <div class="timeline">
                        <?php foreach ($today_timetable as $class): ?>
                        <div class="timeline-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?= $class['subject_name'] ?></h6>
                                    <p class="mb-1 text-muted">
                                        <?= $class['faculty_name'] ?: 'TBA' ?>
                                    </p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= formatTime($class['start_time']) ?> - <?= formatTime($class['end_time']) ?>
                                        <?php if ($class['room_number']): ?>
                                        <i class="fas fa-map-marker-alt ms-2 me-1"></i>
                                        <?= $class['room_number'] ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <span class="badge bg-primary"><?= $class['subject_code'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No classes scheduled for today</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Exams -->
        <div class="col-xl-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Upcoming Exams</h6>
                    <a href="/student/exam-schedule" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcoming_exams)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcoming_exams as $exam): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?= $exam['subject_name'] ?></h6>
                                    <p class="mb-1 text-muted"><?= $exam['exam_type'] ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?= formatDate($exam['exam_date']) ?>
                                        <i class="fas fa-clock ms-2 me-1"></i>
                                        <?= formatTime($exam['start_time']) ?>
                                    </small>
                                </div>
                                <span class="badge bg-warning text-dark">
                                    <?= ceil((strtotime($exam['exam_date']) - time()) / 86400) ?> days
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No upcoming exams</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Results and Announcements -->
    <div class="row">
        <!-- Recent Results -->
        <div class="col-xl-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Results</h6>
                    <a href="/student/results" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_results)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Exam</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_results as $result): ?>
                                <tr>
                                    <td><?= $result['subject_name'] ?></td>
                                    <td><?= $result['exam_name'] ?></td>
                                    <td><?= $result['marks'] ?>/<?= $result['max_marks'] ?? 100 ?></td>
                                    <td>
                                        <span class="badge bg-<?= $result['marks'] >= 40 ? 'success' : 'danger' ?>">
                                            <?= getGradeLetter($result['marks']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No results available</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Announcements -->
        <div class="col-xl-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Announcements</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($announcements)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($announcements as $announcement): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?= $announcement['title'] ?></h6>
                                    <p class="mb-1 text-muted"><?= str_limit($announcement['content'], 100) ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?= formatDate($announcement['created_at']) ?>
                                    </small>
                                </div>
                                <span class="badge bg-info"><?= $announcement['type'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No recent announcements</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-2 col-6 mb-3">
                            <a href="/student/attendance" class="text-decoration-none">
                                <div class="quick-action-item p-3 rounded bg-light">
                                    <i class="fas fa-calendar-check fa-2x text-primary mb-2"></i>
                                    <div class="small font-weight-bold">Attendance</div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-2 col-6 mb-3">
                            <a href="/student/results" class="text-decoration-none">
                                <div class="quick-action-item p-3 rounded bg-light">
                                    <i class="fas fa-chart-bar fa-2x text-success mb-2"></i>
                                    <div class="small font-weight-bold">Results</div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-2 col-6 mb-3">
                            <a href="/student/fees" class="text-decoration-none">
                                <div class="quick-action-item p-3 rounded bg-light">
                                    <i class="fas fa-money-bill-wave fa-2x text-warning mb-2"></i>
                                    <div class="small font-weight-bold">Fees</div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-2 col-6 mb-3">
                            <a href="/student/timetable" class="text-decoration-none">
                                <div class="quick-action-item p-3 rounded bg-light">
                                    <i class="fas fa-clock fa-2x text-info mb-2"></i>
                                    <div class="small font-weight-bold">Timetable</div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-2 col-6 mb-3">
                            <a href="/student/library" class="text-decoration-none">
                                <div class="quick-action-item p-3 rounded bg-light">
                                    <i class="fas fa-book fa-2x text-secondary mb-2"></i>
                                    <div class="small font-weight-bold">Library</div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-2 col-6 mb-3">
                            <a href="/student/profile" class="text-decoration-none">
                                <div class="quick-action-item p-3 rounded bg-light">
                                    <i class="fas fa-user fa-2x text-dark mb-2"></i>
                                    <div class="small font-weight-bold">Profile</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.quick-action-item {
    transition: all 0.3s ease;
    cursor: pointer;
}

.quick-action-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    background-color: #fff !important;
}

.timeline {
    position: relative;
    padding-left: 1.5rem;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 0;
    bottom: 0;
    width: 2px;
    background-color: #e9ecef;
}

.timeline-item {
    position: relative;
    margin-bottom: 1.5rem;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -15px;
    top: 5px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background-color: var(--primary-color);
}

.stats-card {
    position: relative;
    overflow: hidden;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.1);
    transform: rotate(45deg);
    transition: all 0.3s ease;
}

.stats-card:hover::before {
    top: -25%;
    right: -25%;
}
</style>

<script>
$(document).ready(function() {
    // Auto-refresh attendance percentage every 5 minutes
    setInterval(function() {
        refreshAttendanceStats();
    }, 300000);
    
    // Load notification count
    updateNotificationCount();
});

function refreshAttendanceStats() {
    $.get('/student/attendance/quick-stats')
        .done(function(response) {
            if (response.success) {
                $('.attendance-percentage').text(response.data.percentage + '%');
                $('.attendance-progress-bar').css('width', response.data.percentage + '%');
            }
        });
}

function updateNotificationCount() {
    $.get('/api/notifications/unread-count')
        .done(function(response) {
            if (response.count > 0) {
                $('.notification-badge').text(response.count).show();
            } else {
                $('.notification-badge').hide();
            }
        });
}
</script>
<?php $this->endSection(); ?>