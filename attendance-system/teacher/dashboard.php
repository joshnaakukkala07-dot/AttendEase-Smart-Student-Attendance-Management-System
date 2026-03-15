<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get counts
$stmt = $pdo->prepare("SELECT COUNT(*) FROM Classes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$totalClasses = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT date, class_id) 
    FROM Attendance 
    WHERE class_id IN (SELECT class_id FROM Classes WHERE teacher_id = ?)
");
$stmt->execute([$teacher_id]);
$totalConducted = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Attendance Portal</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Portal Teacher</h2>
                <p>Management System</p>
            </div>
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">
                    Dashboard Overview
                </a>
                <a href="mark_attendance.php" class="nav-item">
                    Mark Attendance
                </a>
                <a href="view_reports.php" class="nav-item">
                    View Reports
                </a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Teacher Dashboard</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">T</div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Assigned Classes</h3>
                    <div class="value"><?php echo $totalClasses; ?></div>
                </div>
                <div class="stat-card success">
                    <h3>Total Sessions Conducted</h3>
                    <div class="value"><?php echo $totalConducted; ?></div>
                </div>
            </div>
            
            <div class="table-container">
                <div style="padding: 20px; border-bottom: 1px solid var(--border);">
                    <h2 style="font-size: 1.125rem;">My Assigned Classes</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Section</th>
                            <th>Subject</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->prepare("SELECT * FROM Classes WHERE teacher_id = ? ORDER BY class_name ASC, section ASC");
                        $stmt->execute([$teacher_id]);
                        $classes = $stmt->fetchAll();
                        
                        if (count($classes) > 0) {
                            foreach ($classes as $row) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['class_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['section']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td><a href='mark_attendance.php?class_id={$row['class_id']}' class='btn' style='padding: 6px 12px; font-size: 0.85rem; width: auto;'>Take Attendance</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center'>No classes assigned yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
