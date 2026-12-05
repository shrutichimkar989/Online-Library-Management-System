<?php
/**
 * Student Dashboard
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_student();

$page_title = 'Student Dashboard';
$user = get_logged_user();
$student_db_id = $user['id'];

// Fetch student profile details from DB
$student_stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$student_stmt->execute([$student_db_id]);
$student_info = $student_stmt->fetch();

// Fetch currently issued books
$active_issues_stmt = $pdo->prepare("
    SELECT bi.*, b.book_code, b.title, b.author, b.category, b.publisher 
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    WHERE bi.student_id = ? AND bi.status = 'issued'
    ORDER BY bi.due_date ASC
");
$active_issues_stmt->execute([$student_db_id]);
$active_issues = $active_issues_stmt->fetchAll();

// Calculate stats
$total_active = count($active_issues);
$overdue_count = 0;
$total_estimated_fine = 0.00;

foreach ($active_issues as $issue) {
    $calc = calculate_overdue($issue['due_date']);
    if ($calc['is_overdue']) {
        $overdue_count++;
        $total_estimated_fine += $calc['fine'];
    }
}

// Fetch total historical loans count
$total_borrowed_stmt = $pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE student_id = ?");
$total_borrowed_stmt->execute([$student_db_id]);
$total_borrowed_count = $total_borrowed_stmt->fetchColumn();

// Fetch recent returned history (last 5)
$history_stmt = $pdo->prepare("
    SELECT bi.*, b.book_code, b.title, b.author, b.category 
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    WHERE bi.student_id = ? AND bi.status = 'returned'
    ORDER BY bi.return_date DESC
    LIMIT 5
");
$history_stmt->execute([$student_db_id]);
$history_records = $history_stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="card" style="border-left: 5px solid var(--accent); margin-bottom: 25px;">
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
      <h2 style="font-size: 22px; color: var(--primary-dark); margin-bottom: 4px;">
        Welcome, <?php echo e($student_info['full_name']); ?>!
      </h2>
      <p style="color: var(--text-muted); font-size: 14px;">
        <strong>Student ID:</strong> <?php echo e($student_info['student_id']); ?> &bull; 
        <strong>Class:</strong> <?php echo e($student_info['class_name']); ?> &bull; 
        <strong>Username:</strong> @<?php echo e($student_info['username']); ?>
      </p>
    </div>
    <div class="btn-group">
      <a href="books.php" class="btn btn-primary btn-sm">Search Books</a>
      <a href="change_password.php" class="btn btn-outline btn-sm">Change Password</a>
    </div>
  </div>
</div>

<!-- Student Statistics Cards -->
<div class="stats-grid">
  <div class="stat-card stat-accent">
    <div class="stat-number"><?php echo $total_active; ?> / <?php echo MAX_BOOKS_PER_STUDENT; ?></div>
    <div class="stat-label">Currently Borrowed</div>
    <div class="stat-sub">Quota allowed: <?php echo MAX_BOOKS_PER_STUDENT; ?> books</div>
  </div>

  <div class="stat-card <?php echo ($overdue_count > 0) ? 'stat-danger' : 'stat-success'; ?>">
    <div class="stat-number"><?php echo $overdue_count; ?></div>
    <div class="stat-label">Overdue Books</div>
    <div class="stat-sub">
      <?php if ($overdue_count > 0): ?>
        Please return at counter
      <?php else: ?>
        All loans in good standing
      <?php endif; ?>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo $total_borrowed_count; ?></div>
    <div class="stat-label">Total Books Read</div>
    <div class="stat-sub">Lifetime borrowing history</div>
  </div>

  <div class="stat-card">
    <div class="stat-number">
      <?php echo ($overdue_count > 0) ? '₹' . number_format($total_estimated_fine, 2) : '₹0.00'; ?>
    </div>
    <div class="stat-label">Proposed Fine</div>
    <div class="stat-sub">Late fee (₹<?php echo number_format(FINE_PER_DAY, 2); ?>/day)</div>
  </div>
</div>

<!-- Currently Issued Books Section -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Currently Issued Books (<?php echo $total_active; ?>)</h3>
    <a href="books.php" class="btn btn-outline btn-sm">Browse More Books</a>
  </div>

  <?php if (!empty($active_issues)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Book Code</th>
            <th>Book Title &amp; Author</th>
            <th>Category</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Status / Days Left</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($active_issues as $item): 
            $overdue_calc = calculate_overdue($item['due_date']);
            $today = new DateTime();
            $due = new DateTime($item['due_date']);
            $diff = $today->diff($due);
            $days_left = (int)$diff->format("%r%a");
          ?>
            <tr>
              <td><code><?php echo e($item['book_code']); ?></code></td>
              <td>
                <strong><?php echo e($item['title']); ?></strong><br>
                <small style="color: var(--text-muted);"><?php echo e($item['author']); ?></small>
              </td>
              <td><span class="badge badge-category"><?php echo e($item['category']); ?></span></td>
              <td><?php echo date('d M Y', strtotime($item['issue_date'])); ?></td>
              <td><strong><?php echo date('d M Y', strtotime($item['due_date'])); ?></strong></td>
              <td>
                <?php if ($overdue_calc['is_overdue']): ?>
                  <span class="badge badge-overdue">
                    OVERDUE by <?php echo $overdue_calc['days_overdue']; ?> day(s)
                  </span>
                  <div style="font-size: 11.5px; color: var(--danger); margin-top: 2px;">
                    Proposed fine: ₹<?php echo number_format($overdue_calc['fine'], 2); ?>
                  </div>
                <?php else: ?>
                  <span class="badge badge-available">
                    <?php echo ($days_left == 0) ? 'Due Today' : $days_left . ' day(s) left'; ?>
                  </span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 25px 15px; color: var(--text-muted);">
      <p style="font-size: 15px; margin-bottom: 8px;">You currently have no books issued.</p>
      <p style="font-size: 13.5px;">Visit the school library counter to borrow your favorite books!</p>
    </div>
  <?php endif; ?>
</div>

<!-- Recent Borrowing History Preview -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Recent Borrowing History</h3>
    <a href="my_issues.php" class="btn btn-outline btn-sm">View Full History &rarr;</a>
  </div>

  <?php if (!empty($history_records)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Book Code</th>
            <th>Book Title</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Returned On</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($history_records as $rec): ?>
            <tr>
              <td><code><?php echo e($rec['book_code']); ?></code></td>
              <td><?php echo e($rec['title']); ?></td>
              <td><?php echo date('d M Y', strtotime($rec['issue_date'])); ?></td>
              <td><?php echo date('d M Y', strtotime($rec['due_date'])); ?></td>
              <td><?php echo date('d M Y', strtotime($rec['return_date'])); ?></td>
              <td><span class="badge badge-returned">Returned</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p style="color: var(--text-muted); font-size: 13.5px;">No previous return records yet.</p>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
