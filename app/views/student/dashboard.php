<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0">Student Dashboard</h1>
        <p class="text-muted">Welcome back, <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>!</p>
    </div>
    <div>
        <span class="badge bg-success fs-6">
            <?= htmlspecialchars($student['roll_number']) ?>
        </span>
    </div>
</div>

<!-- Quick Stats -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card info-card">
            <div class="card-body text-center">
                <i class="fas fa-calendar-check fa-2x mb-3"></i>
                <h4 class="mb-1"><?= number_format($attendance_percentage, 1) ?>%</h4>
                <p class="mb-0">Attendance</p>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card fee-card">
            <div class="card-body text-center">
                <i class="fas fa-money-bill-wave fa-2x mb-3"></i>
                <h4 class="mb-1">₹<?= number_format($fee_status['pending_fees']) ?></h4>
                <p class="mb-0">Pending Fees</p>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card result-card">
            <div class="card-body text-center">
                <i class="fas fa-chart-line fa-2x mb-3"></i>
                <h4 class="mb-1"><?= count($recent_results) ?></h4>
                <p class="mb-0">Recent Results</p>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card attendance-card">
            <div class="card-body text-center">
                <i class="fas fa-clipboard-list fa-2x mb-3"></i>
                <h4 class="mb-1"><?= count($upcoming_exams) ?></h4>
                <p class="mb-0">Upcoming Exams</p>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row">
    <!-- Recent Results -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Recent Exam Results</h6>
                <a href="/student/results" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (!empty($recent_results)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Exam</th>
                                    <th>Subject</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_results as $result): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($result['exam_name']) ?></td>
                                        <td><?= htmlspecialchars($result['subject_name']) ?></td>
                                        <td><?= $result['marks_obtained'] ?>/<?= $result['total_marks'] ?></td>
                                        <td>
                                            <span class="badge bg-<?= getGradeColor($result['grade']) ?>">
                                                <?= htmlspecialchars($result['grade']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-chart-line fa-3x mb-3"></i>
                        <p>No exam results available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upcoming Exams -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Upcoming Exams</h6>
                <a href="/student/exams" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (!empty($upcoming_exams)): ?>
                    <?php foreach ($upcoming_exams as $exam): ?>
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($exam['name']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($exam['subject_name']) ?></small>
                            </div>
                            <div class="text-end">
                                <div class="small font-weight-bold"><?= date('M d', strtotime($exam['start_date'])) ?></div>
                                <small class="text-muted"><?= $exam['total_marks'] ?> marks</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                        <p>No upcoming exams</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Notifications and Fee Status -->
<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Recent Notifications</h6>
                <a href="/student/notifications" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (!empty($notifications)): ?>
                    <?php foreach (array_slice($notifications, 0, 5) as $notification): ?>
                        <div class="d-flex align-items-start border-bottom py-3">
                            <div class="me-3">
                                <i class="fas fa-bell text-primary"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?= htmlspecialchars($notification['title']) ?></h6>
                                <p class="text-muted mb-1"><?= htmlspecialchars(substr($notification['message'], 0, 100)) ?>...</p>
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?= timeAgo($notification['created_at']) ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-bell-slash fa-3x mb-3"></i>
                        <p>No notifications</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Fee Summary</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-12 mb-3">
                        <div class="border-bottom pb-2">
                            <div class="h4 text-primary">₹<?= number_format($fee_status['total_fees']) ?></div>
                            <small class="text-muted">Total Fees</small>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-6 text-center">
                        <div class="text-success">
                            <div class="h6">₹<?= number_format($fee_status['paid_fees']) ?></div>
                            <small>Paid</small>
                        </div>
                    </div>
                    <div class="col-6 text-center">
                        <div class="text-danger">
                            <div class="h6">₹<?= number_format($fee_status['pending_fees']) ?></div>
                            <small>Pending</small>
                        </div>
                    </div>
                </div>
                
                <?php if ($fee_status['pending_fees'] > 0): ?>
                    <div class="mt-3">
                        <a href="/student/fees" class="btn btn-primary w-100">
                            <i class="fas fa-credit-card me-2"></i>Pay Now
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0">Quick Links</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/student/timetable" class="btn btn-outline-primary">
                        <i class="fas fa-clock me-2"></i>View Timetable
                    </a>
                    <a href="/student/library" class="btn btn-outline-success">
                        <i class="fas fa-book me-2"></i>Library Books
                    </a>
                    <a href="/student/documents" class="btn btn-outline-info">
                        <i class="fas fa-file-alt me-2"></i>My Documents
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Helper function to get grade color
function getGradeColor($grade) {
    switch (strtoupper($grade)) {
        case 'A+':
        case 'A':
            return 'success';
        case 'B+':
        case 'B':
            return 'primary';
        case 'C+':
        case 'C':
            return 'warning';
        case 'D':
        case 'F':
            return 'danger';
        default:
            return 'secondary';
    }
}
?>