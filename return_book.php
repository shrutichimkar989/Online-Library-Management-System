<?php
/**
 * Return Book (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Return Book';
$errors = [];

// Handle return form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_id'])) {
    verify_csrf();

    $issue_id = (int)$_POST['issue_id'];
    $return_date = trim($_POST['return_date'] ?? date('Y-m-d'));
    $waive_fine = isset($_POST['waive_fine']);

    // Check if the issue record is currently active
    $chk_stmt = $pdo->prepare("
        SELECT bi.*, b.id AS book_table_id, b.title, b.book_code, b.available_copies, b.total_copies,
               s.full_name AS student_name, s.student_id AS student_roll
        FROM book_issues bi
        JOIN books b ON bi.book_id = b.id
        JOIN students s ON bi.student_id = s.id
        WHERE bi.id = ?
    ");
    $chk_stmt->execute([$issue_id]);
    $issue_record = $chk_stmt->fetch();

    if (!$issue_record) {
        $errors[] = 'Issue record not found.';
    } elseif ($issue_record['status'] === 'returned') {
        $errors[] = 'This loan has already been recorded as returned.';
    } else {
        // Calculate overdue fine
        $overdue_calc = calculate_overdue($issue_record['due_date'], $return_date);
        $fine_amount = ($overdue_calc['is_overdue'] && !$waive_fine) ? $overdue_calc['fine'] : 0.00;

        // Perform return inside transaction
        try {
            $pdo->beginTransaction();

            // 1. Update issue record
            $update_issue = $pdo->prepare("
                UPDATE book_issues 
                SET return_date = ?, status = 'returned', fine_amount = ? 
                WHERE id = ? AND status = 'issued'
            ");
            $update_issue->execute([$return_date, $fine_amount, $issue_id]);

            if ($update_issue->rowCount() === 0) {
                $pdo->rollBack();
                $errors[] = 'Return operation failed: record may have already been returned by another user.';
            } else {
                // 2. Increment available copies safely (ensure available never exceeds total)
                $update_book = $pdo->prepare("
                    UPDATE books 
                    SET available_copies = LEAST(available_copies + 1, total_copies) 
                    WHERE id = ?
                ");
                $update_book->execute([$issue_record['book_table_id']]);

                $pdo->commit();

                $msg = "Book '{$issue_record['title']}' returned successfully by {$issue_record['student_name']}.";
                if ($fine_amount > 0) {
                    $msg .= " Recorded overdue fine: ₹" . number_format($fine_amount, 2) . " (" . $overdue_calc['days_overdue'] . " days overdue).";
                }
                set_flash('success', $msg);
                header('Location: return_book.php');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Database error recording return: ' . $e->getMessage();
        }
    }
}

// Search and filter active issues
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT bi.*, 
           b.book_code, b.title AS book_title, b.author, b.category,
           s.student_id AS student_roll, s.full_name AS student_name, s.class_name
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN students s ON bi.student_id = s.id
    WHERE bi.status = 'issued'
";
$params = [];

if ($search !== '') {
    $sql .= " AND (s.student_id LIKE :search OR s.full_name LIKE :search OR b.book_code LIKE :search OR b.title LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$sql .= " ORDER BY bi.due_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$active_loans = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Circulation Desk: Return Book</span>
  <span style="font-size: 14px; font-weight: normal; color: var(--text-muted);">
    Active Loans: <strong><?php echo count($active_loans); ?></strong> books awaiting return
  </span>
</div>
<p class="section-subtitle">Record book check-ins, verify return conditions, and calculate overdue late fees.</p>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger" style="display: block;">
    <strong>Notice:</strong>
    <ul style="margin-top: 6px; padding-left: 18px; font-size: 13.5px;">
      <?php foreach ($errors as $err): ?>
        <li><?php echo e($err); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Search Bar for Active Loans -->
<div class="search-bar-wrap">
  <form method="GET" action="return_book.php" class="search-form">
    <div class="search-input" style="flex: 3;">
      <input type="text" name="search" class="form-control" placeholder="Search active loans by Student ID, Student Name, Book Code, or Title..." value="<?php echo e($search); ?>">
    </div>
    <button type="submit" class="btn btn-primary">Find Active Loan</button>
    <?php if ($search !== ''): ?>
      <a href="return_book.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<!-- Active Loans List -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Currently Issued Books Pending Return</h3>
  </div>

  <?php if (!empty($active_loans)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Student Details</th>
            <th>Book Details</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Overdue Status</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($active_loans as $loan): 
            $calc = calculate_overdue($loan['due_date']);
          ?>
            <tr style="<?php echo $calc['is_overdue'] ? 'background-color: #fffaf0;' : ''; ?>">
              <td>#<?php echo $loan['id']; ?></td>
              <td>
                <strong><?php echo e($loan['student_name']); ?></strong><br>
                <small style="color: var(--text-muted);">
                  Roll: <code><?php echo e($loan['student_roll']); ?></code> &bull; <?php echo e($loan['class_name']); ?>
                </small>
              </td>
              <td>
                <strong><?php echo e($loan['book_title']); ?></strong><br>
                <small style="color: var(--text-muted);">
                  Code: <code><?php echo e($loan['book_code']); ?></code> &bull; <?php echo e($loan['author']); ?>
                </small>
              </td>
              <td><?php echo date('d M Y', strtotime($loan['issue_date'])); ?></td>
              <td><strong><?php echo date('d M Y', strtotime($loan['due_date'])); ?></strong></td>
              <td>
                <?php if ($calc['is_overdue']): ?>
                  <span class="badge badge-overdue">OVERDUE (+<?php echo $calc['days_overdue']; ?>d)</span>
                  <div style="font-size: 11.5px; color: var(--danger); font-weight: 600; margin-top: 2px;">
                    Late Fine: ₹<?php echo number_format($calc['fine'], 2); ?>
                  </div>
                <?php else: ?>
                  <span class="badge badge-available">Within Due Date</span>
                <?php endif; ?>
              </td>
              <td style="text-align: right;">
                <form method="POST" action="return_book.php" style="display: inline-block;">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="issue_id" value="<?php echo $loan['id']; ?>">
                  <input type="hidden" name="return_date" value="<?php echo date('Y-m-d'); ?>">
                  <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Confirm return of \'<?php echo addslashes($loan['book_title']); ?>\' from <?php echo addslashes($loan['student_name']); ?>?');">
                    Return Book
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 30px; color: var(--text-muted);">
      <p style="font-size: 15px;">No active loans found matching your search.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
