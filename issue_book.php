<?php
/**
 * Issue Book to Student (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Issue Book';
$errors = [];

$preselected_student = (int)($_GET['student_id'] ?? 0);
$preselected_book    = (int)($_GET['book_id'] ?? 0);

$issue_date = date('Y-m-d');
$due_date   = date('Y-m-d', strtotime('+' . DEFAULT_LOAN_DAYS . ' days'));
$notes      = '';

// Fetch all registered students
$students_stmt = $pdo->query("
    SELECT s.id, s.student_id, s.full_name, s.class_name,
           COUNT(CASE WHEN bi.status = 'issued' THEN 1 END) AS active_loans
    FROM students s
    LEFT JOIN book_issues bi ON s.id = bi.student_id
    GROUP BY s.id
    ORDER BY s.full_name ASC
");
$all_students = $students_stmt->fetchAll();

// Fetch all books (with availability info)
$books_stmt = $pdo->query("SELECT id, book_code, title, author, category, available_copies, total_copies FROM books ORDER BY title ASC");
$all_books = $books_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $student_id = (int)($_POST['student_id'] ?? 0);
    $book_id    = (int)($_POST['book_id'] ?? 0);
    $issue_date = trim($_POST['issue_date'] ?? date('Y-m-d'));
    $due_date   = trim($_POST['due_date'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');

    // Basic Validations
    if ($student_id <= 0) {
        $errors[] = 'Please select a registered student.';
    }
    if ($book_id <= 0) {
        $errors[] = 'Please select a book from the catalogue.';
    }
    if (empty($issue_date) || empty($due_date)) {
        $errors[] = 'Both issue date and due date are required.';
    } elseif (strtotime($due_date) < strtotime($issue_date)) {
        $errors[] = 'Due date cannot be earlier than the issue date.';
    }

    // Advanced Business Rule Checks
    if (empty($errors)) {
        // 1. Check Student active loan quota
        $quota_stmt = $pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE student_id = ? AND status = 'issued'");
        $quota_stmt->execute([$student_id]);
        $active_loans = $quota_stmt->fetchColumn();

        if ($active_loans >= MAX_BOOKS_PER_STUDENT) {
            $errors[] = "This student has already reached the maximum borrowing limit of " . MAX_BOOKS_PER_STUDENT . " books. Please return an existing book first.";
        }

        // 2. Check if student already holds an active copy of this exact same book
        $dup_stmt = $pdo->prepare("SELECT id FROM book_issues WHERE student_id = ? AND book_id = ? AND status = 'issued'");
        $dup_stmt->execute([$student_id, $book_id]);
        if ($dup_stmt->fetch()) {
            $errors[] = 'This student already has an active, unreturned copy of this exact book.';
        }

        // 3. Check book available copies
        $book_chk = $pdo->prepare("SELECT title, book_code, available_copies FROM books WHERE id = ?");
        $book_chk->execute([$book_id]);
        $book_data = $book_chk->fetch();

        if (!$book_data) {
            $errors[] = 'Selected book does not exist in inventory.';
        } elseif ($book_data['available_copies'] <= 0) {
            $errors[] = "Cannot issue '{$book_data['title']}': No copies are currently available on shelf.";
        }
    }

    // Process Issue inside a Database Transaction
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Insert into book_issues
            $insert_stmt = $pdo->prepare("
                INSERT INTO book_issues (student_id, book_id, issue_date, due_date, status, notes) 
                VALUES (?, ?, ?, ?, 'issued', ?)
            ");
            $insert_stmt->execute([$student_id, $book_id, $issue_date, $due_date, $notes ?: null]);

            // Decrement available copies safely
            $update_stmt = $pdo->prepare("
                UPDATE books 
                SET available_copies = available_copies - 1 
                WHERE id = ? AND available_copies > 0
            ");
            $update_stmt->execute([$book_id]);

            if ($update_stmt->rowCount() === 0) {
                // If another transaction claimed the last copy concurrently
                $pdo->rollBack();
                $errors[] = 'Failed to issue book: copies were updated by another session. Please try again.';
            } else {
                $pdo->commit();

                // Get student name for flash notification
                $stu_name_stmt = $pdo->prepare("SELECT full_name FROM students WHERE id = ?");
                $stu_name_stmt->execute([$student_id]);
                $stu_name = $stu_name_stmt->fetchColumn();

                set_flash('success', "Book '{$book_data['title']}' issued successfully to {$stu_name}. Due on " . date('d M Y', strtotime($due_date)) . ".");
                header('Location: issue_records.php');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Database transaction error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Circulation Desk: Issue Book</span>
  <a href="issue_records.php" class="btn btn-outline btn-sm">View Circulation Records</a>
</div>
<p class="section-subtitle">Record a new book loan for an enrolled student with automated due date tracking.</p>

<div class="card" style="max-width: 720px; margin: 0 auto;">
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

  <form method="POST" action="issue_book.php">
    <?php echo csrf_field(); ?>

    <div class="form-group">
      <label for="student_id">Select Registered Student <span class="required">*</span></label>
      <select id="student_id" name="student_id" class="form-control" required>
        <option value="">-- Choose Student --</option>
        <?php foreach ($all_students as $s): 
          $is_max = ($s['active_loans'] >= MAX_BOOKS_PER_STUDENT);
        ?>
          <option value="<?php echo $s['id']; ?>" <?php echo ($preselected_student == $s['id']) ? 'selected' : ''; ?> <?php echo $is_max ? 'style="color: #94a3b8;"' : ''; ?>>
            <?php echo e($s['full_name']); ?> (<?php echo e($s['student_id']); ?> - <?php echo e($s['class_name']); ?>) &bull; <?php echo $s['active_loans']; ?>/<?php echo MAX_BOOKS_PER_STUDENT; ?> issued
            <?php echo $is_max ? ' [LIMIT REACHED]' : ''; ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="form-hint">Maximum limit is <?php echo MAX_BOOKS_PER_STUDENT; ?> books per student.</div>
    </div>

    <div class="form-group">
      <label for="book_id">Select Book from Catalogue <span class="required">*</span></label>
      <select id="book_id" name="book_id" class="form-control" required>
        <option value="">-- Choose Book --</option>
        <?php foreach ($all_books as $bk): 
          $is_avail = ($bk['available_copies'] > 0);
        ?>
          <option value="<?php echo $bk['id']; ?>" <?php echo ($preselected_book == $bk['id']) ? 'selected' : ''; ?> <?php echo !$is_avail ? 'disabled style="color: #94a3b8;"' : ''; ?>>
            [<?php echo e($bk['book_code']); ?>] <?php echo e($bk['title']); ?> &bull; <?php echo e($bk['author']); ?> 
            (Available: <?php echo $bk['available_copies']; ?>/<?php echo $bk['total_copies']; ?>)
            <?php echo !$is_avail ? ' - [OUT OF STOCK]' : ''; ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="issue_date">Issue Date <span class="required">*</span></label>
          <input type="date" id="issue_date" name="issue_date" class="form-control" value="<?php echo e($issue_date); ?>" required>
        </div>
      </div>

      <div class="form-col">
        <div class="form-group">
          <label for="due_date">Due Date <span class="required">*</span></label>
          <input type="date" id="due_date" name="due_date" class="form-control" value="<?php echo e($due_date); ?>" required>
          <div class="form-hint">Standard loan: <?php echo DEFAULT_LOAN_DAYS; ?> days from today.</div>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label for="notes">Circulation Notes / Remarks (Optional)</label>
      <input type="text" id="notes" name="notes" class="form-control" placeholder="e.g. Science project reference, good condition" value="<?php echo e($notes); ?>">
    </div>

    <div style="display: flex; gap: 10px; margin-top: 20px;">
      <button type="submit" class="btn btn-primary">Confirm Book Issue</button>
      <a href="admin_dashboard.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
