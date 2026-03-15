<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Get student details
$stmt = $pdo->prepare("SELECT * FROM Students WHERE student_id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

// Calculate total classes conducted for this student's class and section
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT a.date, a.class_id) 
    FROM Attendance a 
    JOIN Classes c ON a.class_id = c.class_id
    WHERE c.class_name = ? AND c.section = ?
");
$stmt->execute([$student['class'], $student['section']]);
$totalClasses = $stmt->fetchColumn();

// Calculate classes attended
$stmt = $pdo->prepare("SELECT COUNT(*) FROM Attendance WHERE student_id = ? AND status = 'Present'");
$stmt->execute([$student_id]);
$attendedClasses = $stmt->fetchColumn();

// Calculate classes missed
$stmt = $pdo->prepare("SELECT COUNT(*) FROM Attendance WHERE student_id = ? AND status = 'Absent'");
$stmt->execute([$student_id]);
$missedClasses = $stmt->fetchColumn();

// Calculate percentage
$attendancePercentage = ($totalClasses > 0) ? round(($attendedClasses / $totalClasses) * 100, 1) : 0;

$percClass = "";
if ($attendancePercentage >= 75) $percClass = "success";
elseif ($attendancePercentage >= 50 && $attendancePercentage < 75) $percClass = "warning";
else $percClass = "danger";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Attendance Portal</title>
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .percentage-circle {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(var(--primary-color) <?php echo $attendancePercentage; ?>%, #E5E7EB 0);
            margin: 0 auto 20px auto;
            position: relative;
        }
        .percentage-circle::after {
            content: "";
            position: absolute;
            width: 120px;
            height: 120px;
            background-color: var(--card-bg);
            border-radius: 50%;
        }
        .percentage-value {
            position: relative;
            z-index: 10;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-main);
        }
        
        /* Overrides for dynamic color */
        .primary-circle { background: conic-gradient(var(--primary-color) <?php echo $attendancePercentage; ?>%, #E5E7EB 0); }
        .success-circle { background: conic-gradient(var(--success) <?php echo $attendancePercentage; ?>%, #E5E7EB 0); }
        .warning-circle { background: conic-gradient(var(--warning) <?php echo $attendancePercentage; ?>%, #E5E7EB 0); }
        .danger-circle { background: conic-gradient(var(--danger) <?php echo $attendancePercentage; ?>%, #E5E7EB 0); }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Portal Student</h2>
                <p>Management System</p>
            </div>
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">
                    Dashboard Overview
                </a>
                <a href="view_attendance.php" class="nav-item">
                    Attendance History
                </a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Student Dashboard</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">S</div>
                </div>
            </div>

            <div style="display: flex; gap: 30px; flex-wrap: wrap; margin-bottom: 30px;">
                <div class="content-card" style="flex: 1; min-width: 300px; margin-bottom: 0;">
                    <h2>My Profile</h2>
                    <table style="border: none;">
                        <tr style="border: none;"><td style="border: none; padding: 10px 0;"><strong>Name:</strong></td><td style="border: none; padding: 10px 0;"><?php echo htmlspecialchars($student['name']); ?></td></tr>
                        <tr style="border: none;"><td style="border: none; padding: 10px 0;"><strong>Roll Number:</strong></td><td style="border: none; padding: 10px 0;"><?php echo htmlspecialchars($student['roll_number']); ?></td></tr>
                        <tr style="border: none;"><td style="border: none; padding: 10px 0;"><strong>Class:</strong></td><td style="border: none; padding: 10px 0;"><?php echo htmlspecialchars($student['class'] . ' (' . $student['section'] . ')'); ?></td></tr>
                        <tr style="border: none;"><td style="border: none; padding: 10px 0;"><strong>Email:</strong></td><td style="border: none; padding: 10px 0;"><?php echo htmlspecialchars($student['email']); ?></td></tr>
                    </table>
                </div>

                <div class="content-card text-center" style="flex: 1; min-width: 300px; margin-bottom: 0;">
                    <h2>Overall Attendance</h2>
                    <div class="percentage-circle <?php echo $percClass; ?>-circle">
                        <div class="percentage-value"><?php echo $attendancePercentage; ?>%</div>
                    </div>
                    <?php if ($attendancePercentage >= 75): ?>
                        <p style="color: var(--success); font-weight: 500;">Good standing!</p>
                    <?php else: ?>
                        <p style="color: var(--danger); font-weight: 500;">Warning: Low Attendance</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Classes Conducted</h3>
                    <div class="value"><?php echo $totalClasses; ?></div>
                </div>
                <div class="stat-card success">
                    <h3>Classes Attended</h3>
                    <div class="value"><?php echo $attendedClasses; ?></div>
                </div>
                <div class="stat-card danger">
                    <h3>Classes Missed</h3>
                    <div class="value"><?php echo $missedClasses; ?></div>
                </div>
            </div>
            
            <div class="table-container">
                <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                    <h2 style="font-size: 1.125rem;">Recent Attendance</h2>
                    <a href="view_attendance.php" style="font-size: 0.875rem; color: var(--primary-color); text-decoration: none; font-weight: 500;">View All History &rarr;</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT a.date, a.status, c.subject 
                            FROM Attendance a
                            JOIN Classes c ON a.class_id = c.class_id
                            WHERE a.student_id = ?
                            ORDER BY a.date DESC
                            LIMIT 5
                        ");
                        $stmt->execute([$student_id]);
                        $records = $stmt->fetchAll();
                        
                        if (count($records) > 0) {
                            foreach ($records as $row) {
                                $statusClass = $row['status'] == 'Present' ? 'badge-present' : 'badge-absent';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td><span class='badge {$statusClass}'>" . htmlspecialchars($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' class='text-center'>No attendance records yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
