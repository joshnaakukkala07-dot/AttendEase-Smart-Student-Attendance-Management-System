<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'view';
$student_id = $_GET['id'] ?? '';

// Delete Student
if ($action === 'delete' && $student_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM Students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $success_msg = "Student deleted successfully.";
        $action = 'view';
    } catch (Exception $e) {
        $error_msg = "Error deleting student: " . $e->getMessage();
        $action = 'view';
    }
}

// Add Student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    $name = trim($_POST['name'] ?? '');
    $roll_number = trim($_POST['roll_number'] ?? '');
    $class = trim($_POST['class'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($name) || empty($roll_number) || empty($class) || empty($section) || empty($email) || empty($password)) {
        $error_msg = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Students WHERE email = ? OR roll_number = ?");
            $stmt->execute([$email, $roll_number]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Student with this Email or Roll Number already exists.");
            }
            
            $stmt = $pdo->prepare("INSERT INTO Students (name, roll_number, class, section, email, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $roll_number, $class, $section, $email, $password]);
            
            $success_msg = "Student added successfully!";
        } catch (Exception $e) {
            $error_msg = "Error: " . $e->getMessage();
        }
    }
}

// Edit Student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_student'])) {
    $id = $_POST['student_id'];
    $name = trim($_POST['name'] ?? '');
    $roll_number = trim($_POST['roll_number'] ?? '');
    $class = trim($_POST['class'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? ''); // Optional
    
    if (empty($name) || empty($roll_number) || empty($class) || empty($section) || empty($email)) {
        $error_msg = "All fields except password are required.";
        $action = 'edit';
        $student_id = $id;
    } else {
        try {
            if (!empty($password)) {
                $stmt = $pdo->prepare("UPDATE Students SET name = ?, roll_number = ?, class = ?, section = ?, email = ?, password = ? WHERE student_id = ?");
                $stmt->execute([$name, $roll_number, $class, $section, $email, $password, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE Students SET name = ?, roll_number = ?, class = ?, section = ?, email = ? WHERE student_id = ?");
                $stmt->execute([$name, $roll_number, $class, $section, $email, $id]);
            }
            $success_msg = "Student updated successfully!";
            $action = 'view';
        } catch (Exception $e) {
            $error_msg = "Error: " . $e->getMessage();
            $action = 'edit';
            $student_id = $id;
        }
    }
}

$edit_student = null;
if ($action === 'edit' && $student_id) {
    $stmt = $pdo->prepare("SELECT * FROM Students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $edit_student = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Portal Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script>
        function confirmDelete() {
            return confirm("Are you sure you want to delete this student? All of their attendance history will be permanently erased.");
        }
    </script>
</head>
<body>
    <div class="dashboard-layout">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Portal Admin</h2>
                <p>Management System</p>
            </div>
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">Dashboard Overview</a>
                <a href="view_all_records.php" class="nav-item">Student Summary</a>
                <a href="attendance_history.php" class="nav-item">Attendance History</a>
                <a href="manage_students.php" class="nav-item active">Manage Students</a>
                <a href="manage_teachers.php" class="nav-item">Manage Teachers</a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Manage Students</h1>
                <div class="user-profile">
                    <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div class="avatar">A</div>
                </div>
            </div>

            <?php if ($success_msg): ?>
                <div class="success-msg"><?php echo htmlspecialchars($success_msg); ?></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="error-msg"><?php echo htmlspecialchars($error_msg); ?></div>
            <?php endif; ?>

            <?php if ($action === 'edit' && $edit_student): ?>
            <!-- Edit Form -->
            <div class="content-card" style="max-width: 600px;">
                <h2>Edit Student: <?php echo htmlspecialchars($edit_student['name']); ?></h2>
                <form method="POST" action="manage_students.php">
                    <input type="hidden" name="student_id" value="<?php echo $edit_student['student_id']; ?>">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_student['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Roll Number</label>
                        <input type="text" name="roll_number" required value="<?php echo htmlspecialchars($edit_student['roll_number']); ?>">
                    </div>
                    <div style="display: flex; gap: 15px;">
                        <div class="form-group" style="flex: 1;">
                            <label>Class</label>
                            <input type="text" name="class" required value="<?php echo htmlspecialchars($edit_student['class']); ?>">
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label>Section</label>
                            <input type="text" name="section" required value="<?php echo htmlspecialchars($edit_student['section']); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($edit_student['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Reset Password (leave blank to keep current)</label>
                        <input type="text" name="password" placeholder="New password...">
                    </div>
                    <div style="margin-top: 24px; display: flex; gap: 10px;">
                        <button type="submit" name="edit_student" class="btn">Save Changes</button>
                        <a href="manage_students.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <!-- Add Form & List -->
            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <div class="content-card" style="flex: 1; min-width: 300px; height: fit-content;">
                    <h2>Register New Student</h2>
                    <form method="POST" action="manage_students.php">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required placeholder="e.g. John Doe">
                        </div>
                        <div class="form-group">
                            <label>Roll Number</label>
                            <input type="text" name="roll_number" required placeholder="e.g. 10A05">
                        </div>
                        <div style="display: flex; gap: 15px;">
                            <div class="form-group" style="flex: 1;">
                                <label>Class Level</label>
                                <input type="text" name="class" required placeholder="e.g. 10th Grade">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>Section</label>
                                <input type="text" name="section" required placeholder="e.g. A">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required placeholder="e.g. student@school.com">
                        </div>
                        <div class="form-group">
                            <label>Initial Password</label>
                            <input type="text" name="password" required placeholder="Assign an initial password">
                        </div>
                        <div style="margin-top: 24px;">
                            <button type="submit" name="add_student" class="btn">Register Student</button>
                        </div>
                    </form>
                </div>

                <div class="table-container" style="flex: 2; min-width: 500px; margin-bottom: 0px;">
                    <div style="padding: 20px; border-bottom: 1px solid var(--border);">
                        <h2 style="font-size: 1.125rem;">Current Students Directory</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Roll No.</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT student_id, roll_number, name, class, section FROM Students ORDER BY class ASC, section ASC, roll_number ASC");
                            $students = $stmt->fetchAll();
                            
                            if (count($students) > 0) {
                                foreach ($students as $s) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($s['roll_number']) . "</td>";
                                    echo "<td>" . htmlspecialchars($s['name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($s['class'] . ' (' . $s['section'] . ')') . "</td>";
                                    echo "<td>
                                        <div style='display: flex; gap: 5px; flex-wrap: wrap;'>
                                            <a href='manage_students.php?action=edit&id=" . $s['student_id'] . "' class='badge' style='background: #FEF3C7; color: #92400E; text-decoration: none;'>Edit</a>
                                            <a href='manage_students.php?action=delete&id=" . $s['student_id'] . "' onclick='return confirmDelete()' class='badge badge-absent' style='text-decoration: none;'>Delete</a>
                                        </div>
                                    </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center'>No students found.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
