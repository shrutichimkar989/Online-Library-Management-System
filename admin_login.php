<?php
/**
 * Administrator / Librarian Login Page
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Redirect if already logged in as admin
if (is_admin()) {
    header('Location: admin_dashboard.php');
    exit;
}

$page_title = 'Librarian / Admin Login';
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both administrator username and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id']   = $admin['id'];
                $_SESSION['role']      = 'admin';
                $_SESSION['username']  = $admin['username'];
                $_SESSION['full_name'] = $admin['full_name'];

                set_flash('success', 'Logged in successfully as Administrator.');
                header('Location: admin_dashboard.php');
                exit;
            } else {
                $error = 'Invalid Password.';
            }
        } catch (PDOException $e) {
            $error = 'Login database error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="auth-container">
  <div class="auth-header">
    <h2>Librarian / Admin Login</h2>
    <p>Administrative portal for circulation and book inventory</p>
  </div>

  <!-- Test Credentials Helper Box -->
  <div class="demo-credentials-box" style="background-color: #fef3c7; border-color: #f59e0b; color: #92400e;">
    <strong>Default Administrator Test Account:</strong><br>
    Username: <code>admin</code> &bull; Password: <code>admin123</code>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger" style="display: block;">
      <?php echo e($error); ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="admin_login.php">
    <?php echo csrf_field(); ?>

    <div class="form-group">
      <label for="username">Admin Username</label>
      <input type="text" id="username" name="username" class="form-control" placeholder="Enter admin username" value="<?php echo e($username); ?>" required autofocus>
    </div>

    <div class="form-group">
      <label for="password">Admin Password</label>
      <input type="password" id="password" name="password" class="form-control" placeholder="Enter admin password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Enter Admin Panel</button>
  </form>

  <div class="auth-footer">
    <a href="student_login.php" style="font-size: 13px;">&larr; Switch to Student Login</a>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
