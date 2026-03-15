<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$filter_subject = $_GET['subject'] ?? '';

// Fetch distinct subjects for this student to populate filter dropdown
$stmt = $pdo->prepare("
    SELECT c.subject, c.class_id
    FROM Classes c
    JOIN Students s ON c.class_name = s.class AND c.section = s.section
    WHERE s.student_id = ?
");
$stmt->execute([$student_id]);
$subjects = $stmt->fetchAll();

// Build query for full history
$sql = "
    SELECT a.date, a.status, c.subject, t.name as teacher_name
    FROM Attendance a
    JOIN Classes c ON a.class_id = c.class_id
    LEFT JOIN Teachers t ON c.teacher_id = t.teacher_id
    WHERE a.student_id = :student_id
";
$params = ['student_id' => $student_id];

if (!empty($filter_subject)) {
    $sql .= " AND c.subject = :subject";
    $params['subject'] = $filter_subject;
}

$sql .= " ORDER BY a.date DESC, c.subject ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - Portal Student</title>
    <link rel="stylesheet" href="../css/styles.css">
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
                <a href="dashboard.php" class="nav-item">
                    Dashboard Overview
                </a>
                <a href="view_attendance.php" class="nav-item active">
                    Attendance History
                </a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Full Attendance History</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">S</div>
                </div>
            </div>

            <div class="filters-bar">
                <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; width: 100%;">
                    <div style="flex: 1;">
                        <label for="subject" style="font-size: 0.75rem; margin-bottom: 5px;">Filter by Subject:</label>
                        <select id="subject" name="subject">
                            <option value="">All Subjects</option>
                            <?php foreach ($subjects as $sub): ?>
                                <option value="<?php echo htmlspecialchars($sub['subject']); ?>" <?php echo ($filter_subject == $sub['subject']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sub['subject']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn" style="padding: 10px 20px;">Filter Records</button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Teacher</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (count($history) > 0) {
                            foreach ($history as $row) {
                                $statusClass = $row['status'] == 'Present' ? 'badge-present' : 'badge-absent';
                                echo "<tr>";
                                echo "<td>" . date('M d, Y', strtotime($row['date'])) . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['teacher_name']) . "</td>";
                                echo "<td><span class='badge {$statusClass}'>" . htmlspecialchars($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center'>No attendance records found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
