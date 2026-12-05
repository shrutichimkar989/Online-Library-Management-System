<?php
/**
 * Student Details & Full Borrowing History (Admin View)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$student_id = (int)($_GET['id'] ?? 0);

// Fetch student profile
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('error', 'Student not found.');
    header('Location: manage_students.php');
    exit;
}

$page_title = 'Student Profile: ' . $student['full_name'];

// Fetch all borrowing records for this student
$issues_stmt = $pdo->prepare("
    SELECT bi.*, b.book_code, b.title, b.author, b.category
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    WHERE bi.student_id = ?
    ORDER BY bi.id DESC
");
$issues_stmt->execute([$student_id]);
$all_issues = $issues_stmt->fetchAll();

$active_issues = [];
$returned_issues = [];
$overdue_count = 0;

foreach ($all_issues as $iss) {
    if ($iss['status'] === 'issued') {
        $calc = calculate_overdue($iss['due_date']);
        if ($calc['is_overdue']) {
            $overdue_count++;
        }
        $active_issues[] = $iss;
    } else {
        $returned_issues[] = $iss;
    }
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Student Borrowing Profile: <?php echo e($student['full_name']); ?></span>
  <a href="manage_students.php" class="btn btn-outline btn-sm">&larr; Back to Students List</a>
</div>

<!-- Student Profile Overview Card -->
<div class="card" style="margin-bottom: 25px; border-left: 5px solid var(--primary);">
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
      <h2 style="font-size: 20px; color: var(--primary-dark); margin-bottom: 6px;">
        <?php echo e($student['full_name']); ?>
      </h2>
      <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6;">
        <strong>Student ID:</strong> <code><?php echo e($student['student_id']); ?></code> &bull; 
        <strong>Class:</strong> <?php echo e($student['class_name']); ?> &bull; 
        <strong>Username:</strong> @<?php echo e($student['username']); ?> &bull; 
        <strong>Contact:</strong> <?php echo e($student['phone'] ?: 'None recorded'); ?> &bull; 
        <strong>Joined:</strong> <?php echo date('d M Y', strtotime($student['created_at'])); ?>
      </p>
    </div>
    <div>
      <a href="issue_book.php?student_id=<?php echo $student['id']; ?>" class="btn btn-accent btn-sm">+ Issue Book to Student</a>
    </div>
  </div>
</div>

<!-- Quick Stats for this Student -->
<div class="stats-grid">
  <div class="stat-card stat-accent">
    <div class="stat-number"><?php echo count($active_issues); ?> / <?php echo MAX_BOOKS_PER_STUDENT; ?></div>
    <div class="stat-label">Currently Borrowed</div>
    <div class="stat-sub">Quota: <?php echo MAX_BOOKS_PER_STUDENT; ?> books max</div>
  </div>

  <div class="stat-card <?php echo ($overdue_count > 0) ? 'stat-danger' : 'stat-success'; ?>">
    <div class="stat-number"><?php echo $overdue_count; ?></div>
    <div class="stat-label">Overdue Loans</div>
    <div class="stat-sub"><?php echo ($overdue_count > 0) ? 'Action needed' : 'All loans within due date'; ?></div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo count($all_issues); ?></div>
    <div class="stat-label">Total Lifetime Loans</div>
    <div class="stat-sub">Books borrowed to date</div>
  </div>
</div>

<!-- Active Loans -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Currently Issued Books (<?php echo count($active_issues); ?>)</h3>
  </div>

  <?php if (!empty($active_issues)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Book Code</th>
            <th>Title &amp; Author</th>
            <th>Category</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Status / Overdue</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($active_issues as $iss): 
            $overdue = calculate_overdue($iss['due_date']);
          ?>
            <tr>
              <td><code><?php echo e($iss['book_code']); ?></code></td>
              <td>
                <strong><?php echo e($iss['title']); ?></strong><br>
                <small style="color: var(--text-muted);"><?php echo e($iss['author']); ?></small>
              </td>
              <td><span class="badge badge-category"><?php echo e($iss['category']); ?></span></td>
              <td><?php echo date('d M Y', strtotime($iss['issue_date'])); ?></td>
              <td><strong><?php echo date('d M Y', strtotime($iss['due_date'])); ?></strong></td>
              <td>
                <?php if ($overdue['is_overdue']): ?>
                  <span class="badge badge-overdue">OVERDUE (+<?php echo $overdue['days_overdue']; ?>d)</span>
                  <div style="font-size: 11.5px; color: var(--danger); margin-top: 2px;">
                    Fine: ₹<?php echo number_format($overdue['fine'], 2); ?>
                  </div>
                <?php else: ?>
                  <span class="badge badge-issued">Active Loan</span>
                <?php endif; ?>
              </td>
              <td style="text-align: right;">
                <form method="POST" action="return_book.php" style="display: inline;">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="issue_id" value="<?php echo $iss['id']; ?>">
                  <button type="submit" name="process_return" class="btn btn-primary btn-sm" onclick="return confirm('Confirm return for book: <?php echo addslashes($iss['title']); ?>?');">
                    Process Return
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p style="color: var(--text-muted); padding: 15px 0;">This student currently has no active book loans.</p>
  <?php endif; ?>
</div>

<!-- Returned Books History -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Completed Borrowing History (<?php echo count($returned_issues); ?>)</h3>
  </div>

  <?php if (!empty($returned_issues)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Book Code</th>
            <th>Title</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Fine Amount</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($returned_issues as $ret): ?>
            <tr>
              <td><code><?php echo e($ret['book_code']); ?></code></td>
              <td><?php echo e($ret['title']); ?></td>
              <td><?php echo date('d M Y', strtotime($ret['issue_date'])); ?></td>
              <td><?php echo date('d M Y', strtotime($ret['due_date'])); ?></td>
              <td><?php echo date('d M Y', strtotime($ret['return_date'])); ?></td>
              <td>
                <?php if ($ret['fine_amount'] > 0): ?>
                  <span style="color: var(--danger); font-weight: 600;">₹<?php echo number_format($ret['fine_amount'], 2); ?></span>
                <?php else: ?>
                  <span style="color: var(--text-muted);">₹0.00</span>
                <?php endif; ?>
              </td>
              <td><span class="badge badge-returned">Returned</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p style="color: var(--text-muted); padding: 15px 0;">No returned books history for this student.</p>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
