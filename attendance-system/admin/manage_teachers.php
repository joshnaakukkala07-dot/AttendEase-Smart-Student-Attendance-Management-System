<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'view';
$teacher_id = $_GET['id'] ?? '';

// Delete Teacher
if ($action === 'delete' && $teacher_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM Teachers WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        $success_msg = "Teacher deleted successfully.";
        $action = 'view';
    } catch (Exception $e) {
        $error_msg = "Error deleting teacher: " . $e->getMessage();
        $action = 'view';
    }
}

// Add Teacher
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_teacher'])) {
    $name = trim($_POST['name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($name) || empty($subject) || empty($email) || empty($password)) {
        $error_msg = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Teachers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Email already exists.");
            }
            
            $stmt = $pdo->prepare("INSERT INTO Teachers (name, subject, email, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $subject, $email, $password]);
            
            $success_msg = "Teacher added successfully!";
        } catch (Exception $e) {
            $error_msg = "Error: " . $e->getMessage();
        }
    }
}

// Edit Teacher
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_teacher'])) {
    $id = $_POST['teacher_id'];
    $name = trim($_POST['name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? ''); // Optional update
    
    if (empty($name) || empty($subject) || empty($email)) {
        $error_msg = "Name, subject, and email are required.";
        $action = 'edit';
        $teacher_id = $id;
    } else {
        try {
            if (!empty($password)) {
                $stmt = $pdo->prepare("UPDATE Teachers SET name = ?, subject = ?, email = ?, password = ? WHERE teacher_id = ?");
                $stmt->execute([$name, $subject, $email, $password, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE Teachers SET name = ?, subject = ?, email = ? WHERE teacher_id = ?");
                $stmt->execute([$name, $subject, $email, $id]);
            }
            $success_msg = "Teacher updated successfully!";
            $action = 'view';
        } catch (Exception $e) {
            $error_msg = "Error: " . $e->getMessage();
            $action = 'edit';
            $teacher_id = $id;
        }
    }
}

$edit_teacher = null;
if ($action === 'edit' && $teacher_id) {
    $stmt = $pdo->prepare("SELECT * FROM Teachers WHERE teacher_id = ?");
    $stmt->execute([$teacher_id]);
    $edit_teacher = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers - Portal Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script>
        function confirmDelete() {
            return confirm("Are you sure you want to delete this teacher? This will remove their assigned classes and set associated attendance records to NULL for teacher reference if applicable.");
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
                <a href="manage_students.php" class="nav-item">Manage Students</a>
                <a href="manage_teachers.php" class="nav-item active">Manage Teachers</a>
            </div>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Manage Teachers</h1>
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

            <?php if ($action === 'edit' && $edit_teacher): ?>
            <!-- Edit Form -->
            <div class="content-card" style="max-width: 600px;">
                <h2>Edit Teacher: <?php echo htmlspecialchars($edit_teacher['name']); ?></h2>
                <form method="POST" action="manage_teachers.php">
                    <input type="hidden" name="teacher_id" value="<?php echo $edit_teacher['teacher_id']; ?>">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_teacher['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Primary Subject</label>
                        <input type="text" name="subject" required value="<?php echo htmlspecialchars($edit_teacher['subject']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($edit_teacher['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Reset Password (leave blank to keep current)</label>
                        <input type="text" name="password" placeholder="New password...">
                    </div>
                    <div style="margin-top: 24px; display: flex; gap: 10px;">
                        <button type="submit" name="edit_teacher" class="btn">Save Changes</button>
                        <a href="manage_teachers.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <!-- Add Form & List -->
            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <div class="content-card" style="flex: 1; min-width: 300px; height: fit-content;">
                    <h2>Add New Teacher</h2>
                    <form method="POST" action="manage_teachers.php">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required placeholder="e.g. Michael Scott">
                        </div>
                        <div class="form-group">
                            <label>Primary Subject Focus</label>
                            <input type="text" name="subject" required placeholder="e.g. Business Studies">
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required placeholder="e.g. michael@school.com">
                        </div>
                        <div class="form-group">
                            <label>Initial Password</label>
                            <input type="text" name="password" required placeholder="Assign an initial password">
                        </div>
                        <div style="margin-top: 24px;">
                            <button type="submit" name="add_teacher" class="btn">Register Teacher</button>
                        </div>
                    </form>
                </div>

                <div class="table-container" style="flex: 2; min-width: 500px; margin-bottom: 0px;">
                    <div style="padding: 20px; border-bottom: 1px solid var(--border);">
                        <h2 style="font-size: 1.125rem;">Current Teachers Directory</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Subject</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT teacher_id, name, subject, email FROM Teachers ORDER BY name ASC");
                            $teachers = $stmt->fetchAll();
                            
                            if (count($teachers) > 0) {
                                foreach ($teachers as $t) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($t['name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($t['subject']) . "</td>";
                                    echo "<td>" . htmlspecialchars($t['email']) . "</td>";
                                    echo "<td>
                                        <div style='display: flex; gap: 5px; flex-wrap: wrap;'>
                                            <a href='assign_class.php?id=" . $t['teacher_id'] . "' class='badge badge-system' style='text-decoration: none;'>Assign Class</a>
                                            <a href='manage_teachers.php?action=edit&id=" . $t['teacher_id'] . "' class='badge' style='background: #FEF3C7; color: #92400E; text-decoration: none;'>Edit</a>
                                            <a href='manage_teachers.php?action=delete&id=" . $t['teacher_id'] . "' onclick='return confirmDelete()' class='badge badge-absent' style='text-decoration: none;'>Delete</a>
                                        </div>
                                    </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center'>No teachers found.</td></tr>";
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
