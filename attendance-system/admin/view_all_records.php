<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

$query = "
    SELECT 
        s.student_id, 
        s.name as student_name, 
        s.roll_number, 
        s.class, 
        s.section,
        (
            SELECT COUNT(DISTINCT a_sub.date, a_sub.class_id) 
            FROM Attendance a_sub 
            JOIN Classes c_sub ON a_sub.class_id = c_sub.class_id
            WHERE c_sub.class_name = s.class AND c_sub.section = s.section
        ) as total_conducted,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as classes_attended,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as classes_missed
    FROM Students s
    LEFT JOIN Attendance a ON s.student_id = a.student_id
    GROUP BY s.student_id, s.name, s.roll_number, s.class, s.section
    ORDER BY s.class ASC, s.section ASC, s.roll_number ASC
";
$stmt = $pdo->query($query);
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Records - Attendance Portal</title>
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
                <a href="dashboard.php" class="nav-item">Dashboard Overview</a>
                <a href="view_all_records.php" class="nav-item active">Student Summary</a>
                <a href="attendance_history.php" class="nav-item">Attendance History</a>
                <a href="manage_students.php" class="nav-item">Manage Students</a>
                <a href="manage_teachers.php" class="nav-item">Manage Teachers</a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>All Student Records</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">A</div>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Roll No.</th>
                            <th>Name</th>
                            <th>Class (Sec)</th>
                            <th>Total Classes (All Subjects)</th>
                            <th>Attended</th>
                            <th>Missed</th>
                            <th>Overall %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (count($students) > 0) {
                            foreach ($students as $row) {
                                $total = $row['total_conducted'] ?? 0;
                                $attended = $row['classes_attended'] ?? 0;
                                $percentage = ($total > 0) ? round(($attended / $total) * 100, 1) : 0;
                                
                                $percClass = "";
                                if ($percentage >= 75) $percClass = "badge-system";
                                elseif ($percentage >= 50 && $percentage < 75) $percClass = "badge-absent" ; // Let's use absent red style for low
                                else $percClass = "badge-absent";

                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['roll_number']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['class'] . ' (' . $row['section'] . ')') . "</td>";
                                echo "<td>{$total}</td>";
                                echo "<td>{$attended}</td>";
                                echo "<td>" . ($row['classes_missed'] ?? 0) . "</td>";
                                echo "<td><span class='badge {$percClass}'>{$percentage}%</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center'>No student records found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
