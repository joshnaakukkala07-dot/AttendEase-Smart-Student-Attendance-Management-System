<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

$selected_class_id = $_GET['class_id'] ?? ($_POST['class_id'] ?? '');
$attendance_date = $_GET['date'] ?? ($_POST['date'] ?? date('Y-m-d'));

// Process attendance submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_attendance'])) {
    if (empty($_POST['class_id']) || empty($_POST['date']) || empty($_POST['attendance'])) {
        $error_msg = "Please ensure a class is selected and attendance is marked.";
    } else {
        $class_id = $_POST['class_id'];
        $date = $_POST['date'];
        $attendance_data = $_POST['attendance']; // Array of student_id => 'Present'/'Absent'
        
        try {
            // Check if class belongs to this teacher
            $stmt = $pdo->prepare("SELECT * FROM Classes WHERE class_id = ? AND teacher_id = ?");
            $stmt->execute([$class_id, $teacher_id]);
            if (!$stmt->fetch()) {
                throw new Exception("Unauthorized class access.");
            }

            $pdo->beginTransaction();
            
            // Delete existing attendance for this class and date to allow updates
            $stmt = $pdo->prepare("DELETE FROM Attendance WHERE class_id = ? AND date = ?");
            $stmt->execute([$class_id, $date]);
            
            $insertStmt = $pdo->prepare("INSERT INTO Attendance (student_id, class_id, date, status) VALUES (?, ?, ?, ?)");
            foreach ($attendance_data as $student_id => $status) {
                // Ensure status is valid
                $status = ($status == 'Present') ? 'Present' : 'Absent';
                $insertStmt->execute([$student_id, $class_id, $date, $status]);
            }
            
            $pdo->commit();
            $success_msg = "Attendance marked successfully for " . htmlspecialchars($date) . ".";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Failed to mark attendance. " . $e->getMessage();
        }
    }
}

// Fetch teacher's classes for the dropdown
$stmt = $pdo->prepare("SELECT * FROM Classes WHERE teacher_id = ? ORDER BY class_name ASC, section ASC");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Fetch students and any existing attendance if a class is selected
$students = [];
$existing_attendance = [];

if ($selected_class_id) {
    // Get class info to filter students
    $stmt = $pdo->prepare("SELECT * FROM Classes WHERE class_id = ? AND teacher_id = ?");
    $stmt->execute([$selected_class_id, $teacher_id]);
    $class_info = $stmt->fetch();
    
    if ($class_info) {
        // Fetch students in this class/section
        $stmt = $pdo->prepare("SELECT * FROM Students WHERE class = ? AND section = ? ORDER BY roll_number ASC");
        $stmt->execute([$class_info['class_name'], $class_info['section']]);
        $students = $stmt->fetchAll();
        
        // Fetch existing attendance for this date
        $stmt = $pdo->prepare("SELECT student_id, status FROM Attendance WHERE class_id = ? AND date = ?");
        $stmt->execute([$selected_class_id, $attendance_date]);
        while ($row = $stmt->fetch()) {
            $existing_attendance[$row['student_id']] = $row['status'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Portal Teacher</title>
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
                <a href="mark_attendance.php" class="nav-item active">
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
                <h1>Mark Attendance</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">T</div>
                </div>
            </div>

            <?php if ($success_msg): ?>
                <div class="success-msg"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="error-msg"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="filters-bar">
                <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; width: 100%;">
                    <div style="flex: 1;">
                        <label for="date" style="font-size: 0.75rem; margin-bottom: 5px;">Date:</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($attendance_date); ?>" required>
                    </div>
                    <div style="flex: 2;">
                        <label for="class_id" style="font-size: 0.75rem; margin-bottom: 5px;">Select Class:</label>
                        <select id="class_id" name="class_id" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo $c['class_id']; ?>" <?php echo ($selected_class_id == $c['class_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['class_name'] . ' (' . $c['section'] . ') - ' . $c['subject']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn" style="padding: 10px 20px;">Load Students</button>
                    </div>
                </form>
            </div>

            <?php if ($selected_class_id && $class_info): ?>
            <div class="content-card">
                <h2>Student List for <?php echo htmlspecialchars($class_info['class_name'] . ' (' . $class_info['section'] . ') - ' . date('M d, Y', strtotime($attendance_date))); ?></h2>
                
                <form method="POST" action="">
                    <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($selected_class_id); ?>">
                    <input type="hidden" name="date" value="<?php echo htmlspecialchars($attendance_date); ?>">
                    
                    <div class="table-container" style="box-shadow: none; border: 1px solid var(--border);">
                        <table>
                            <thead>
                                <tr>
                                    <th>Roll Number</th>
                                    <th>Student Name</th>
                                    <th>Attendance Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($students) > 0): ?>
                                    <?php foreach ($students as $student): ?>
                                        <?php 
                                        $s_id = $student['student_id'];
                                        // Default to present if no existing record
                                        $status = isset($existing_attendance[$s_id]) ? $existing_attendance[$s_id] : 'Present'; 
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td>
                                                <div class="radio-group">
                                                    <label class="radio-label">
                                                        <input type="radio" name="attendance[<?php echo $s_id; ?>]" value="Present" <?php echo $status == 'Present' ? 'checked' : ''; ?>> Present
                                                    </label>
                                                    <label class="radio-label" style="color: var(--danger);">
                                                        <input type="radio" name="attendance[<?php echo $s_id; ?>]" value="Absent" <?php echo $status == 'Absent' ? 'checked' : ''; ?>> Absent
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center">No students found in this class.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (count($students) > 0): ?>
                    <div style="margin-top: 20px; text-align: right;">
                        <button type="submit" name="submit_attendance" class="btn" style="width: auto; padding: 12px 30px;">Save Attendance</button>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
