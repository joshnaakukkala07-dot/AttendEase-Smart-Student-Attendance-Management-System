<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

$success_msg = '';
$error_msg = '';

$teacher_id = $_GET['id'] ?? '';
$teacher = null;

if ($teacher_id) {
    $stmt = $pdo->prepare("SELECT * FROM Teachers WHERE teacher_id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
}

if (!$teacher) {
    header("Location: add_teacher.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_class'])) {
    $class_name = trim($_POST['class_name'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    
    if (empty($class_name) || empty($section) || empty($subject)) {
        $error_msg = "Please fill in all fields.";
    } else {
        try {
            // Check if this exact class/section/subject exists already to prevent duplicates
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Classes WHERE class_name = ? AND section = ? AND subject = ?");
            $stmt->execute([$class_name, $section, $subject]);
            if ($stmt->fetchColumn() > 0) {
                 // Try to just update the teacher if it already exists
                 $stmt = $pdo->prepare("UPDATE Classes SET teacher_id = ? WHERE class_name = ? AND section = ? AND subject = ?");
                 $stmt->execute([$teacher_id, $class_name, $section, $subject]);
                 $success_msg = "Existing class updated to this teacher.";
            } else {
                 // Insert new class assignment
                $stmt = $pdo->prepare("INSERT INTO Classes (class_name, section, subject, teacher_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$class_name, $section, $subject, $teacher_id]);
                $success_msg = "Class successfully assigned to {$teacher['name']}!";
            }
            
        } catch (Exception $e) {
            $error_msg = "Error assigning class: " . $e->getMessage();
        }
    }
}

// Fetch currently assigned classes for this teacher
$stmt = $pdo->prepare("SELECT * FROM Classes WHERE teacher_id = ? ORDER BY class_name ASC, section ASC");
$stmt->execute([$teacher_id]);
$assigned_classes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Classes - Portal Admin</title>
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
                <a href="attendance_history.php" class="nav-item">Attendance History</a>
                <a href="manage_students.php" class="nav-item">Manage Students</a>
                <a href="manage_teachers.php" class="nav-item active">Manage Teachers</a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Assign Classes</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">A</div>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <a href="manage_teachers.php" style="color: var(--text-muted); text-decoration: none; font-weight: 500;">&larr; Back to Teachers</a>
            </div>

            <?php if ($success_msg): ?>
                <div class="success-msg"><?php echo htmlspecialchars($success_msg); ?></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="error-msg"><?php echo htmlspecialchars($error_msg); ?></div>
            <?php endif; ?>

            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <div class="content-card" style="flex: 1; min-width: 300px;">
                    <h2>Assign to: <?php echo htmlspecialchars($teacher['name']); ?></h2>
                    <p style="color: var(--text-muted); margin-bottom: 20px;">Email: <?php echo htmlspecialchars($teacher['email']); ?> <br> Default Subject: <?php echo htmlspecialchars($teacher['subject']); ?></p>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="class_name">Grade / Class Level</label>
                            <input type="text" id="class_name" name="class_name" required placeholder="e.g. 10th Grade">
                        </div>
                        
                        <div class="form-group">
                            <label for="section">Section</label>
                            <input type="text" id="section" name="section" required placeholder="e.g. A">
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">Subject being taught</label>
                            <input type="text" id="subject" name="subject" required value="<?php echo htmlspecialchars($teacher['subject']); ?>">
                        </div>
                        
                        <div style="margin-top: 24px;">
                            <button type="submit" name="assign_class" class="btn">Assign Class</button>
                        </div>
                    </form>
                </div>

                <div class="table-container" style="flex: 1; min-width: 400px; margin-bottom: 0px; height: fit-content;">
                    <div style="padding: 20px; border-bottom: 1px solid var(--border);">
                        <h2 style="font-size: 1.125rem;">Currently Assigned Classes</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Section</th>
                                <th>Subject</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (count($assigned_classes) > 0) {
                                foreach ($assigned_classes as $row) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['class_name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['section']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3' class='text-center'>No classes assigned yet.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
