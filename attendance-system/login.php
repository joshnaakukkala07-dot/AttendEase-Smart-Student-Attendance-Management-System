<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'Admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['role'] == 'Teacher') {
        header("Location: teacher/dashboard.php");
    } elseif ($_SESSION['role'] == 'Student') {
        header("Location: student/dashboard.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'] ?? '';
    // Use the same input field for email OR roll number
    $identifier = trim($_POST['identifier'] ?? ''); 
    $password = trim($_POST['password'] ?? '');
    
    if (empty($role) || empty($identifier) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        if ($role == 'Admin') {
            $stmt = $pdo->prepare("SELECT * FROM Admin WHERE email = ? AND password = ?");
            $stmt->execute([$identifier, $password]);
            $user = $stmt->fetch();
            
            if ($user) {
                $_SESSION['user_id'] = $user['admin_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = 'Admin';
                header("Location: admin/dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password for Admin.";
            }
        } elseif ($role == 'Teacher') {
            $stmt = $pdo->prepare("SELECT * FROM Teachers WHERE email = ? AND password = ?");
            $stmt->execute([$identifier, $password]);
            $user = $stmt->fetch();
            
            if ($user) {
                $_SESSION['user_id'] = $user['teacher_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = 'Teacher';
                header("Location: teacher/dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password for Teacher.";
            }
        } elseif ($role == 'Student') {
            $stmt = $pdo->prepare("SELECT * FROM Students WHERE (email = ? OR roll_number = ?) AND password = ?");
            $stmt->execute([$identifier, $identifier, $password]);
            $user = $stmt->fetch();
            
            if ($user) {
                $_SESSION['user_id'] = $user['student_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = 'Student';
                header("Location: student/dashboard.php");
                exit();
            } else {
                $error = "Invalid credentials for Student.";
            }
        } else {
            $error = "Invalid role selected.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Attendance Portal</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .demo-credentials {
            margin-top: 24px;
            padding: 15px;
            background: #F9FAFB;
            border-radius: 8px;
            border: 1px dashed var(--border);
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .demo-credentials p { margin-bottom: 5px; }
        .demo-credentials strong { color: var(--text-main); }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Portal Login</h2>
            
            <?php if ($error): ?>
                <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>I am a:</label>
                    <div class="radio-group" style="margin-top: 10px;">
                        <label class="radio-label">
                            <input type="radio" name="role" value="Student" checked required> Student
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="role" value="Teacher" required> Teacher
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="role" value="Admin" required> Admin
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="identifier">Email or Roll Number</label>
                    <input type="text" id="identifier" name="identifier" required placeholder="Enter email or roll number">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter password">
                </div>

                <button type="submit" class="btn">Login</button>
            </form>
            
            <div class="demo-credentials text-center">
                <p><strong>Demo Credentials</strong></p>
                <p>Admin: admin@school.com / admin123</p>
                <p>Teacher: john@school.com / teacher123</p>
                <p>Student: 10A01 / student123</p>
            </div>
        </div>
    </div>
</body>
</html>
