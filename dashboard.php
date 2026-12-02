<?php
/**
 Group Members:
 Gabrielle Flash (2110225)
 Sidonie Mason (2103542)
 Danah Webber (2306184)
 Celine Goover (2102504)
 */

/**
 * Dashboard - Main page after login
 * Shows statistics, recent activity, and quick links
 */

$page_title = "Dashboard";

// Include required files
require_once('config/database.php');
require_once('includes/auth.php');
require_once('includes/functions.php');

// Require login
requireLogin();

// Get statistics from database

// 1. Total Members
$sql = "SELECT COUNT(*) as total FROM members WHERE passing_date IS NULL";
$result = $conn->query($sql);
$total_members = $result->fetch_assoc()['total'];

// 2. Total Active Members (not visitors)
$sql = "SELECT COUNT(*) as total FROM members WHERE status IN ('Member', 'Adherent') AND passing_date IS NULL";
$result = $conn->query($sql);
$active_members = $result->fetch_assoc()['total'];

// 3. Total Ministries
$sql = "SELECT COUNT(*) as total FROM ministries";
$result = $conn->query($sql);
$total_ministries = $result->fetch_assoc()['total'];

// 4. Upcoming Birthdays (next 7 days)
$upcoming_birthdays = getUpcomingBirthdays($conn, 7);
$birthday_count = count($upcoming_birthdays);

// 5. Recent Events (last 30 days)
$sql = "SELECT COUNT(*) as total FROM events WHERE event_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$result = $conn->query($sql);
$recent_events = $result->fetch_assoc()['total'];

// 6. New Members This Month
$sql = "SELECT COUNT(*) as total FROM members 
        WHERE MONTH(date_joined) = MONTH(CURDATE()) 
        AND YEAR(date_joined) = YEAR(CURDATE())";
$result = $conn->query($sql);
$new_members_month = $result->fetch_assoc()['total'];

// 7. Get attendance data for chart (last 6 months)
$attendance_data = [];
$labels = [];

for ($i = 5; $i >= 0; $i--) {
    $date = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    
    $sql = "SELECT SUM(count) as total FROM attendance 
            WHERE DATE_FORMAT(date, '%Y-%m') = ? 
            AND attendance_type = 'Church Service'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    
    $labels[] = $month_name;
    $attendance_data[] = $data['total'] ?? 0;
}

// 8. Get recent members (last 5)
$sql = "SELECT mem_id, first_name, last_name, date_joined, status 
        FROM members 
        ORDER BY date_joined DESC 
        LIMIT 5";
$recent_members = $conn->query($sql);

// 9. Get membership breakdown by status
$sql = "SELECT status, COUNT(*) as count 
        FROM members 
        WHERE passing_date IS NULL 
        GROUP BY status";
$status_result = $conn->query($sql);
$status_data = [];
$status_labels = [];
while ($row = $status_result->fetch_assoc()) {
    $status_labels[] = $row['status'];
    $status_data[] = $row['count'];
}

// Include header
require_once('includes/header.php');
?>

<!-- Page Header -->
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="bi bi-speedometer2"></i> Dashboard
        </h1>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars(getCurrentUsername()); ?>! 
            <small>(Role: <?php echo htmlspecialchars(getCurrentUserRole()); ?>)</small>
        </p>
    </div>
    <div class="col-auto">
        <small class="text-muted">
            <i class="bi bi-calendar3"></i> <?php echo date('l, F j, Y'); ?>
        </small>
    </div>
</div>

<!-- Alert Notifications -->
<?php if ($birthday_count > 0): ?>
<div class="alert alert-info alert-dismissible fade show" role="alert">
    <i class="bi bi-cake2"></i> <strong>Reminder:</strong> 
    <?php echo $birthday_count; ?> member<?php echo $birthday_count > 1 ? 's have' : ' has'; ?> 
    <?php echo $birthday_count > 1 ? 'birthdays' : 'a birthday'; ?> coming up in the next 7 days!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <!-- Total Members -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card stat-primary">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="stat-label">Total Members</div>
                        <div class="stat-number"><?php echo number_format($total_members); ?></div>
                        <a href="modules/members/member_list.php" class="small text-decoration-none">
                            View all <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people" style="font-size: 2.5rem; color: #4a5568; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Active Members -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card stat-success">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="stat-label">Active Members</div>
                        <div class="stat-number"><?php echo number_format($active_members); ?></div>
                        <small class="text-muted">
                            <?php 
                            $percentage = $total_members > 0 ? round(($active_members / $total_members) * 100, 1) : 0;
                            echo $percentage . '% of total';
                            ?>
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-person-check" style="font-size: 2.5rem; color: #48bb78; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Total Ministries -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card stat-info">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="stat-label">Ministries</div>
                        <div class="stat-number"><?php echo number_format($total_ministries); ?></div>
                        <a href="modules/ministries/ministry_list.php" class="small text-decoration-none">
                            View all <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-diagram-3" style="font-size: 2.5rem; color: #4299e1; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Birthdays -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card stat-warning">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="stat-label">Birthdays (7 Days)</div>
                        <div class="stat-number"><?php echo number_format($birthday_count); ?></div>
                        <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk'])): ?>
                        <a href="reports/birthday_list.php" class="small text-decoration-none">
                            View list <i class="bi bi-arrow-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-cake2" style="font-size: 2.5rem; color: #ed8936; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <!-- Attendance Trend Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up"></i> Church Service Attendance Trend</span>
                <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk'])): ?>
                <a href="reports/monthly_attendance.php" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-file-earmark-bar-graph"></i> Full Report
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <canvas id="attendanceChart" height="80"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Membership Breakdown Chart -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pie-chart"></i> Membership Status
            </div>
            <div class="card-body">
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Information Cards Row -->
<div class="row mb-4">
    <!-- Quick Stats -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-info-circle"></i> Quick Stats
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-3">
                    <li class="mb-3 pb-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-calendar-plus text-success"></i>
                                New members this month
                            </span>
                            <strong class="badge bg-success"><?php echo $new_members_month; ?></strong>
                        </div>
                    </li>
                    <li class="mb-3 pb-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-calendar-event text-info"></i>
                                Events (last 30 days)
                            </span>
                            <strong class="badge bg-info"><?php echo $recent_events; ?></strong>
                        </div>
                    </li>
                    <li class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-cake2 text-warning"></i>
                                Upcoming birthdays
                            </span>
                            <strong class="badge bg-warning"><?php echo $birthday_count; ?></strong>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Birthdays List -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-cake2"></i> Upcoming Birthdays
            </div>
            <div class="card-body">
                <?php if ($birthday_count > 0): ?>
                <ul class="list-unstyled">
                    <?php foreach ($upcoming_birthdays as $birthday): ?>
                    <li class="mb-3 pb-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <i class="bi bi-person-circle"></i>
                                <strong><?php echo htmlspecialchars($birthday['first_name'] . ' ' . $birthday['last_name']); ?></strong>
                                <br>
                                <small class="text-muted">
                                    <?php echo formatDate($birthday['dob'], 'F j'); ?>
                                </small>
                            </div>
                            <span class="badge bg-warning text-dark">
                                <?php 
                                $today = new DateTime();
                                $bday = new DateTime($birthday['dob']);
                                $bday->setDate($today->format('Y'), $bday->format('m'), $bday->format('d'));
                                $diff = $today->diff($bday)->days;
                                echo $diff == 0 ? 'Today!' : ($diff == 1 ? 'Tomorrow' : $diff . ' days');
                                ?>
                            </span>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted text-center mb-0">
                    <i class="bi bi-info-circle"></i><br>
                    No birthdays in the next 7 days
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-lightning"></i> Quick Actions
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <!-- Add Member -->
                    <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk'])): ?>
                    <a href="modules/members/member_add.php" class="btn btn-primary">
                        <i class="bi bi-person-plus"></i> Add New Member
                    </a>
                    <?php endif; ?>
                    
                    <!-- Record Attendance -->
                    <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk', 'Ministry Leader'])): ?>
                    <a href="modules/attendance/church_service.php" class="btn btn-success">
                        <i class="bi bi-calendar-check"></i> Record Attendance
                    </a>
                    <?php endif; ?>
                    
                    <!-- Add Event -->
                    <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk'])): ?>
                    <a href="modules/events/event_add.php" class="btn btn-info">
                        <i class="bi bi-calendar-plus"></i> Add Event
                    </a>
                    <?php endif; ?>
                    
                    <!-- View Reports -->
                    <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk'])): ?>
                    <a href="reports/index.php" class="btn btn-secondary">
                        <i class="bi bi-file-earmark-bar-graph"></i> View Reports
                    </a>
                    <?php endif; ?>
                    
                    <!-- View All Members -->
                    <a href="modules/members/member_list.php" class="btn btn-outline-primary">
                        <i class="bi bi-people"></i> View All Members
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Members Table -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history"></i> Recent Members</span>
                <a href="modules/members/member_list.php" class="btn btn-sm btn-primary">
                    <i class="bi bi-list"></i> View All Members
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Date Joined</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_members->num_rows > 0): ?>
                                <?php while ($member = $recent_members->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($member['mem_id']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></strong>
                                    </td>
                                    <td>
                                        <?php
                                        $badge_class = [
                                            'Member' => 'bg-success',
                                            'Adherent' => 'bg-info',
                                            'Visitor' => 'bg-warning text-dark'
                                        ];
                                        $class = $badge_class[$member['status']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $class; ?>">
                                            <?php echo htmlspecialchars($member['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($member['date_joined']); ?></td>
                                    <td>
                                        <a href="modules/members/member_view.php?id=<?php echo $member['mem_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary"
                                           title="View Details">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        <?php if (hasAnyRole(['Administrator', 'Pastor', 'Clerk'])): ?>
                                        <a href="modules/members/member_edit.php?id=<?php echo $member['mem_id']; ?>" 
                                           class="btn btn-sm btn-outline-secondary"
                                           title="Edit Member">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                        <p class="mb-0 mt-2">No members found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Scripts -->
<script>
// Attendance Line Chart
const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
const attendanceChart = new Chart(attendanceCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($labels); ?>,
        datasets: [{
            label: 'Total Attendance',
            data: <?php echo json_encode($attendance_data); ?>,
            borderColor: '#4a5568',
            backgroundColor: 'rgba(74, 85, 104, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#4a5568',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            },
            tooltip: {
                mode: 'index',
                intersect: false,
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                titleFont: {
                    size: 14
                },
                bodyFont: {
                    size: 13
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                    font: {
                        size: 12
                    }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                }
            },
            x: {
                ticks: {
                    font: {
                        size: 12
                    }
                },
                grid: {
                    display: false
                }
            }
        },
        interaction: {
            mode: 'nearest',
            axis: 'x',
            intersect: false
        }
    }
});

// Status Pie Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($status_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($status_data); ?>,
            backgroundColor: [
                '#48bb78',  // Green for Members
                '#4299e1',  // Blue for Adherents
                '#ed8936'   // Orange for Visitors
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 15,
                    font: {
                        size: 12
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                titleFont: {
                    size: 14
                },
                bodyFont: {
                    size: 13
                },
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        let value = context.parsed || 0;
                        let total = context.dataset.data.reduce((a, b) => a + b, 0);
                        let percentage = ((value / total) * 100).toFixed(1);
                        return label + ': ' + value + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
</script>

<?php require_once('includes/footer.php'); ?>