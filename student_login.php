<?php
/**
 * Student Login Page
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Redirect if already logged in as student
if (is_student()) {
    header('Location: student_dashboard.php');
    exit;
}

$page_title = 'Student Login';
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both your username and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $student = $stmt->fetch();

            if ($student && password_verify($password, $student['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id']    = $student['id'];
                $_SESSION['role']       = 'student';
                $_SESSION['username']   = $student['username'];
                $_SESSION['full_name']  = $student['full_name'];
                $_SESSION['student_id'] = $student['student_id'];
                $_SESSION['class_name'] = $student['class_name'];

                set_flash('success', 'Welcome back, ' . $student['full_name'] . '!');
                header('Location: student_dashboard.php');
                exit;
            } else {
                $error = 'Invalid ';
            }
        } catch (PDOException $e) {
            $error = 'Login error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="auth-container">
  <div class="auth-header">
    <h2>Student Portal Login</h2>
    <p>Sign in to view your issued books and due dates</p>
  </div>

  <!-- Demo Test Account Helper -->
  <div class="demo-credentials-box">
    <strong>Sample Student Test Accounts:</strong><br>
    Username: <code>aarav</code> &bull; Password: <code>student123</code><br>
    Username: <code>sakshi</code> &bull; Password: <code>student123</code>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger" style="display: block;">
      <?php echo e($error); ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="student_login.php">
    <?php echo csrf_field(); ?>

    <div class="form-group">
      <label for="username">Student Username</label>
      <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" value="<?php echo e($username); ?>" required autofocus>
    </div>

    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Sign In to Dashboard</button>
  </form>

  <div class="auth-footer">
    New student? <a href="student_register.php"><strong>Register Here</strong></a>
    <br><br>
    <a href="admin_login.php" style="font-size: 12.5px; color: var(--text-muted);">&larr; Switch to Librarian / Admin Login</a>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
