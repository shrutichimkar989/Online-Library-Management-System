<?php
/**
 * Student Registration Page
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Redirect if already logged in
if (is_student()) {
    header('Location: student_dashboard.php');
    exit;
}

$page_title = 'Student Registration';
$errors = [];
$full_name = '';
$student_id = '';
$class_name = '';
$username = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name  = trim($_POST['full_name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $class_name = trim($_POST['class_name'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Field validations
    if ($full_name === '') {
        $errors[] = 'Please enter your full student name.';
    }
    if ($student_id === '') {
        $errors[] = 'Please enter your Student ID or Roll Number.';
    }
    if ($class_name === '') {
        $errors[] = 'Please select or enter your class/standard.';
    }
    if ($username === '') {
        $errors[] = 'Please choose a username for login.';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Password and confirmation password do not match.';
    }

    // Check for duplicate Student ID or Username
    if (empty($errors)) {
        try {
            $check_stmt = $pdo->prepare("SELECT student_id, username FROM students WHERE student_id = ? OR username = ?");
            $check_stmt->execute([$student_id, $username]);
            $existing = $check_stmt->fetchAll();

            foreach ($existing as $row) {
                if (strcasecmp($row['student_id'], $student_id) === 0) {
                    $errors[] = 'This Student ID is already registered in the library system.';
                }
                if (strcasecmp($row['username'], $username) === 0) {
                    $errors[] = 'This username is already taken. Please choose another username.';
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error checking existing records: ' . $e->getMessage();
        }
    }

    // Insert if no errors
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $pdo->prepare("INSERT INTO students (student_id, full_name, class_name, username, password, phone) VALUES (?, ?, ?, ?, ?, ?)");
            $insert_stmt->execute([$student_id, $full_name, $class_name, $username, $hashed_password, $phone]);

            set_flash('success', 'Registration successful! You may now log in with your credentials.');
            header('Location: student_login.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="auth-container" style="max-width: 520px;">
  <div class="auth-header">
    <h2>Student Library Registration</h2>
    <p>Create an account to track your borrowed books and due dates</p>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="display: block;">
      <strong>Please correct the following errors:</strong>
      <ul style="margin-top: 6px; padding-left: 18px; font-size: 13.5px;">
        <?php foreach ($errors as $err): ?>
          <li><?php echo e($err); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="student_register.php">
    <?php echo csrf_field(); ?>

    <div class="form-group">
      <label for="full_name">Full Student Name <span class="required">*</span></label>
      <input type="text" id="full_name" name="full_name" class="form-control" placeholder="e.g. Aniket Sanjay Patil" value="<?php echo e($full_name); ?>" required>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="student_id">Student ID / Roll No <span class="required">*</span></label>
          <input type="text" id="student_id" name="student_id" class="form-control" placeholder="e.g. STU-1004" value="<?php echo e($student_id); ?>" required>
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="class_name">Class / Standard <span class="required">*</span></label>
          <select id="class_name" name="class_name" class="form-control" required>
            <option value="">-- Select Class --</option>
            <option value="Class 5th A" <?php echo ($class_name === 'Class 5th A') ? 'selected' : ''; ?>>Class 5th A</option>
            <option value="Class 5th B" <?php echo ($class_name === 'Class 5th B') ? 'selected' : ''; ?>>Class 5th B</option>
            <option value="Class 6th A" <?php echo ($class_name === 'Class 6th A') ? 'selected' : ''; ?>>Class 6th A</option>
            <option value="Class 6th B" <?php echo ($class_name === 'Class 6th B') ? 'selected' : ''; ?>>Class 6th B</option>
            <option value="Class 7th A" <?php echo ($class_name === 'Class 7th A') ? 'selected' : ''; ?>>Class 7th A</option>
            <option value="Class 7th B" <?php echo ($class_name === 'Class 7th B') ? 'selected' : ''; ?>>Class 7th B</option>
            <option value="Class 8th A" <?php echo ($class_name === 'Class 8th A') ? 'selected' : ''; ?>>Class 8th A</option>
            <option value="Class 8th B" <?php echo ($class_name === 'Class 8th B') ? 'selected' : ''; ?>>Class 8th B</option>
            <option value="Class 8th C" <?php echo ($class_name === 'Class 8th C') ? 'selected' : ''; ?>>Class 8th C</option>
            <option value="Class 9th A" <?php echo ($class_name === 'Class 9th A') ? 'selected' : ''; ?>>Class 9th A</option>
            <option value="Class 9th B" <?php echo ($class_name === 'Class 9th B') ? 'selected' : ''; ?>>Class 9th B</option>
            <option value="Class 10th A" <?php echo ($class_name === 'Class 10th A') ? 'selected' : ''; ?>>Class 10th A</option>
            <option value="Class 10th B" <?php echo ($class_name === 'Class 10th B') ? 'selected' : ''; ?>>Class 10th B</option>
          </select>
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="username">Username for Login <span class="required">*</span></label>
          <input type="text" id="username" name="username" class="form-control" placeholder="Choose a username" value="<?php echo e($username); ?>" required>
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="phone">Contact Number (Optional)</label>
          <input type="tel" id="phone" name="phone" class="form-control" placeholder="Parents / Student Mobile" value="<?php echo e($phone); ?>">
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="password">Password <span class="required">*</span></label>
          <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="confirm_password">Confirm Password <span class="required">*</span></label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type password" required>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Register Account</button>
  </form>

  <div class="auth-footer">
    Already registered? <a href="student_login.php"><strong>Student Login Here</strong></a>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
