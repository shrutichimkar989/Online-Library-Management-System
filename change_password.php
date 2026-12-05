<?php
/**
 * Change Password Page (for Students & Admins)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (!is_logged_in()) {
    set_flash('error', 'Please log in to change your password.');
    header('Location: student_login.php');
    exit;
}

$page_title = 'Change Password';
$user = get_logged_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($current_password === '' || $new_password === '' || $confirm_password === '') {
        $error = 'All password fields are required.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirm password do not match.';
    } else {
        try {
            $table = ($user['role'] === 'admin') ? 'admins' : 'students';
            $stmt = $pdo->prepare("SELECT password FROM {$table} WHERE id = ?");
            $stmt->execute([$user['id']]);
            $current_hash = $stmt->fetchColumn();

            if ($current_hash && password_verify($current_password, $current_hash)) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $pdo->prepare("UPDATE {$table} SET password = ? WHERE id = ?");
                $update_stmt->execute([$new_hash, $user['id']]);

                set_flash('success', 'Your password has been updated successfully!');
                $redirect = ($user['role'] === 'admin') ? 'admin_dashboard.php' : 'student_dashboard.php';
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = 'Incorrect current password. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="auth-container" style="max-width: 460px;">
  <div class="auth-header">
    <h2>Change Account Password</h2>
    <p>Logged in as: <strong><?php echo e($user['full_name']); ?></strong> (<?php echo ucfirst($user['role']); ?>)</p>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger" style="display: block;">
      <?php echo e($error); ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="change_password.php">
    <?php echo csrf_field(); ?>

    <div class="form-group">
      <label for="current_password">Current Password <span class="required">*</span></label>
      <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Enter current password" required autofocus>
    </div>

    <div class="form-group">
      <label for="new_password">New Password <span class="required">*</span></label>
      <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Min. 6 characters" required>
    </div>

    <div class="form-group">
      <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
      <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type new password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Update Password</button>
  </form>

  <div class="auth-footer">
    <?php if ($user['role'] === 'admin'): ?>
      <a href="admin_dashboard.php">&larr; Back to Admin Dashboard</a>
    <?php else: ?>
      <a href="student_dashboard.php">&larr; Back to Student Dashboard</a>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
