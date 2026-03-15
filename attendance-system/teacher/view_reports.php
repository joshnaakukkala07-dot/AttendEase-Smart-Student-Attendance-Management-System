<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$filter_date = $_GET['date'] ?? '';
$filter_class = $_GET['class_id'] ?? '';

// Fetch teacher's classes for the dropdown
$stmt = $pdo->prepare("SELECT * FROM Classes WHERE teacher_id = ? ORDER BY class_name ASC, section ASC");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Build query
$sql = "
    SELECT a.date, a.status, s.name as student_name, s.roll_number, c.class_name, c.section, c.subject
    FROM Attendance a
    JOIN Students s ON a.student_id = s.student_id
    JOIN Classes c ON a.class_id = c.class_id
    WHERE c.teacher_id = :teacher_id
";
$params = ['teacher_id' => $teacher_id];

if (!empty($filter_date)) {
    $sql .= " AND a.date = :date";
    $params['date'] = $filter_date;
}

if (!empty($filter_class)) {
    $sql .= " AND a.class_id = :class_id";
    $params['class_id'] = $filter_class;
}

$sql .= " ORDER BY a.date DESC, c.class_name ASC, s.roll_number ASC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Reports - Portal Teacher</title>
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
                <a href="dashboard.php" class="nav-item">
                    Dashboard Overview
                </a>
                <a href="mark_attendance.php" class="nav-item">
                    Mark Attendance
                </a>
                <a href="view_reports.php" class="nav-item active">
                    View Reports
                </a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Class Attendance Reports</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">T</div>
                </div>
            </div>

            <div class="filters-bar">
                <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; width: 100%;">
                    <div style="flex: 1;">
                        <label for="date" style="font-size: 0.75rem; margin-bottom: 5px;">Filter by Date:</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>
                    <div style="flex: 2;">
                        <label for="class_id" style="font-size: 0.75rem; margin-bottom: 5px;">Filter by Class:</label>
                        <select id="class_id" name="class_id">
                            <option value="">All My Classes</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo $c['class_id']; ?>" <?php echo ($filter_class == $c['class_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['class_name'] . ' (' . $c['section'] . ') - ' . $c['subject']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn" style="padding: 10px 20px;">View Report</button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Class (Section)</th>
                            <th>Subject</th>
                            <th>Student Name</th>
                            <th>Roll no.</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (count($reports) > 0) {
                            foreach ($reports as $row) {
                                $statusClass = $row['status'] == 'Present' ? 'badge-present' : 'badge-absent';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['class_name'] . ' (' . $row['section'] . ')') . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['roll_number']) . "</td>";
                                echo "<td><span class='badge {$statusClass}'>" . htmlspecialchars($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No records found matching your filters.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
