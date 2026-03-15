<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_class = $_GET['class_id'] ?? '';

// Fetch all classes for dropdown
$classesStmt = $pdo->query("SELECT class_id, class_name, section, subject FROM Classes ORDER BY class_name ASC, section ASC");
$classesList = $classesStmt->fetchAll();

// Build query depending on filters
$sql = "
    SELECT a.date, a.status, s.name as student_name, s.roll_number, c.class_name, c.section, c.subject
    FROM Attendance a
    JOIN Students s ON a.student_id = s.student_id
    JOIN Classes c ON a.class_id = c.class_id
    WHERE a.date = :filter_date
";
$params = ['filter_date' => $filter_date];

if (!empty($filter_class)) {
    $sql .= " AND a.class_id = :filter_class";
    $params['filter_class'] = $filter_class;
}

$sql .= " ORDER BY c.class_name ASC, c.section ASC, s.roll_number ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - Portal Admin</title>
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
                <a href="view_all_records.php" class="nav-item">Student Summary</a>
                <a href="attendance_history.php" class="nav-item active">Attendance History</a>
                <a href="manage_students.php" class="nav-item">Manage Students</a>
                <a href="manage_teachers.php" class="nav-item">Manage Teachers</a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Attendance History</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">A</div>
                </div>
            </div>

            <div class="filters-bar">
                <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; width: 100%;">
                    <div style="flex: 1;">
                        <label for="date" style="font-size: 0.75rem; margin-bottom: 5px;">Filter by Date:</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>
                    <div style="flex: 2;">
                        <label for="class_id" style="font-size: 0.75rem; margin-bottom: 5px;">Filter by Class/Subject:</label>
                        <select id="class_id" name="class_id">
                            <option value="">All Classes & Subjects</option>
                            <?php foreach ($classesList as $c): ?>
                                <option value="<?php echo $c['class_id']; ?>" <?php echo ($filter_class == $c['class_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['class_name'] . ' (' . $c['section'] . ') - ' . $c['subject']); ?>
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
                            <th>Roll no.</th>
                            <th>Student</th>
                            <th>Class (Section)</th>
                            <th>Subject</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (count($history) > 0) {
                            foreach ($history as $row) {
                                $statusClass = $row['status'] == 'Present' ? 'badge-present' : 'badge-absent';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['roll_number']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['class_name'] . ' (' . $row['section'] . ')') . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td><span class='badge {$statusClass}'>" . htmlspecialchars($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No attendance records found for this date/class combination.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
