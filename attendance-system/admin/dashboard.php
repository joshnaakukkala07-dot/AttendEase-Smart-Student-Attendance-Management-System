<?php
require_once '../config/database.php';

// Check if user is logged in and is Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch stats for dashboard
$totalStudents = $pdo->query("SELECT COUNT(*) FROM Students")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM Teachers")->fetchColumn();
$totalClasses = $pdo->query("SELECT COUNT(*) FROM Classes")->fetchColumn();

// Total classes conducted (distinct dates x class combinations)
$totalClassesConductedQuery = $pdo->query("SELECT COUNT(DISTINCT class_id, date) FROM Attendance");
$totalClassesConducted = $totalClassesConductedQuery->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Attendance Portal</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Portal Admin</h2>
                <p>Management System</p>
            </div>
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">Dashboard Overview</a>
                <a href="view_all_records.php" class="nav-item">Student Summary</a>
                <a href="attendance_history.php" class="nav-item">Attendance History</a>
                <a href="manage_students.php" class="nav-item">Manage Students</a>
                <a href="manage_teachers.php" class="nav-item">Manage Teachers</a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Admin Dashboard</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">A</div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Students</h3>
                    <div class="value"><?php echo $totalStudents; ?></div>
                </div>
                <div class="stat-card success">
                    <h3>Total Teachers</h3>
                    <div class="value"><?php echo $totalTeachers; ?></div>
                </div>
                <div class="stat-card warning">
                    <h3>Total Classes</h3>
                    <div class="value"><?php echo $totalClasses; ?></div>
                </div>
                <div class="stat-card danger">
                    <h3>Classes Conducted</h3>
                    <div class="value"><?php echo $totalClassesConducted; ?></div>
                </div>
            </div>
            
            <div class="table-container">
                <div style="padding: 20px; border-bottom: 1px solid var(--border);">
                    <h2 style="font-size: 1.125rem;">Recent Attendance Records Added</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Class (Section)</th>
                            <th>Subject</th>
                            <th>Student Name</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch the 10 most recent attendance entries
                        $stmt = $pdo->query("
                            SELECT a.date, a.status, s.name as student_name, c.class_name, c.section, c.subject
                            FROM Attendance a
                            JOIN Students s ON a.student_id = s.student_id
                            JOIN Classes c ON a.class_id = c.class_id
                            ORDER BY a.date DESC, a.attendance_id DESC
                            LIMIT 10
                        ");
                        $recentRecords = $stmt->fetchAll();
                        
                        if (count($recentRecords) > 0) {
                            foreach ($recentRecords as $row) {
                                $statusClass = $row['status'] == 'Present' ? 'badge-present' : 'badge-absent';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['class_name'] . ' (' . $row['section'] . ')') . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
                                echo "<td><span class='badge {$statusClass}'>" . htmlspecialchars($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No recent attendance records found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
