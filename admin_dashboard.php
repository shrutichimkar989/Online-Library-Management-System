<?php
/**
 * Administrator Dashboard
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Librarian Dashboard';
$admin = get_logged_user();

// Fetch live database statistics
try {
    // 1. Total Titles, Total Copies, Available Copies
    $book_stats = $pdo->query("
        SELECT 
            COUNT(*) AS total_titles, 
            COALESCE(SUM(total_copies), 0) AS total_copies, 
            COALESCE(SUM(available_copies), 0) AS available_copies 
        FROM books
    ")->fetch();

    // 2. Currently Issued Books
    $issued_count = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status = 'issued'")->fetchColumn();

    // 3. Overdue Loans
    $overdue_count = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status = 'issued' AND due_date < CURDATE()")->fetchColumn();

    // 4. Registered Students
    $students_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

    // 5. Recent 8 issue & return transactions with student and book details
    $recent_stmt = $pdo->query("
        SELECT 
            bi.*, 
            b.book_code, b.title AS book_title, 
            s.student_id AS student_roll, s.full_name AS student_name, s.class_name
        FROM book_issues bi
        JOIN books b ON bi.book_id = b.id
        JOIN students s ON bi.student_id = s.id
        ORDER BY bi.id DESC
        LIMIT 8
    ");
    $recent_transactions = $recent_stmt->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . e($e->getMessage()));
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <div>
    <span>Librarian Administration Panel</span>
    <div style="font-size: 13.5px; font-weight: normal; color: var(--text-muted); margin-top: 3px;">
      Welcome, <strong><?php echo e($admin['full_name']); ?></strong> &bull; School Central Library Control
    </div>
  </div>
  <div class="btn-group">
    <a href="issue_book.php" class="btn btn-accent btn-sm">+ Issue Book</a>
    <a href="return_book.php" class="btn btn-outline btn-sm">&larr; Return Book</a>
    <a href="add_book.php" class="btn btn-primary btn-sm">+ Add New Book</a>
  </div>
</div>

<!-- Dynamic Statistics Grid from Database -->
<div class="stats-grid">
  <div class="stat-card stat-accent">
    <div class="stat-number"><?php echo number_format($book_stats['total_titles']); ?></div>
    <div class="stat-label">Book Titles</div>
    <div class="stat-sub">Distinct catalogue entries</div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo number_format($book_stats['total_copies']); ?></div>
    <div class="stat-label">Total Copies</div>
    <div class="stat-sub">All physical inventory</div>
  </div>

  <div class="stat-card stat-success">
    <div class="stat-number"><?php echo number_format($book_stats['available_copies']); ?></div>
    <div class="stat-label">Available Copies</div>
    <div class="stat-sub">Ready to be issued</div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo number_format($issued_count); ?></div>
    <div class="stat-label">Currently Issued</div>
    <div class="stat-sub">Active student loans</div>
  </div>

  <div class="stat-card <?php echo ($overdue_count > 0) ? 'stat-danger' : ''; ?>">
    <div class="stat-number"><?php echo number_format($overdue_count); ?></div>
    <div class="stat-label">Overdue Loans</div>
    <div class="stat-sub">
      <?php if ($overdue_count > 0): ?>
        <a href="issue_records.php?filter=overdue" style="color: var(--danger); font-weight: 600;">View Overdue List</a>
      <?php else: ?>
        Zero overdue books
      <?php endif; ?>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo number_format($students_count); ?></div>
    <div class="stat-label">Registered Students</div>
    <div class="stat-sub"><a href="manage_students.php">Manage student cards</a></div>
  </div>
</div>

<!-- Quick Workflow Actions -->
<div class="features-grid" style="margin-bottom: 25px;">
  <div class="feature-box" style="border-left-color: var(--primary);">
    <h3>📚 Book Inventory</h3>
    <p>Add new titles, update stock levels, manage authors, and maintain catalogue data.</p>
    <div style="margin-top: 10px;">
      <a href="manage_books.php" class="btn btn-outline btn-sm">Manage Inventory</a>
      <a href="add_book.php" class="btn btn-primary btn-sm">+ Add Book</a>
    </div>
  </div>

  <div class="feature-box" style="border-left-color: var(--accent);">
    <h3>🔄 Circulation Desk</h3>
    <p>Issue books to registered students and record returned volumes with automatic copy increments.</p>
    <div style="margin-top: 10px;">
      <a href="issue_book.php" class="btn btn-accent btn-sm">Issue Book</a>
      <a href="return_book.php" class="btn btn-outline btn-sm">Return Book</a>
    </div>
  </div>

  <div class="feature-box" style="border-left-color: var(--success);">
    <h3>👨‍🎓 Student Management</h3>
    <p>View registered student accounts, active loan quotas, and individual borrowing histories.</p>
    <div style="margin-top: 10px;">
      <a href="manage_students.php" class="btn btn-outline btn-sm">View Students List</a>
    </div>
  </div>

  <div class="feature-box" style="border-left-color: var(--danger);">
    <h3>📋 Master Issue Log</h3>
    <p>Search all circulation records by Student ID or Book Title, and track overdue loan fines.</p>
    <div style="margin-top: 10px;">
      <a href="issue_records.php" class="btn btn-outline btn-sm">Open Records Log</a>
    </div>
  </div>
</div>

<!-- Recent Circulation Activity -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Recent Circulation Activity</h3>
    <a href="issue_records.php" class="btn btn-outline btn-sm">View All Records &rarr;</a>
  </div>

  <?php if (!empty($recent_transactions)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Book</th>
            <th>Student</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent_transactions as $trans): 
            $is_overdue = false;
            $overdue_calc = calculate_overdue($trans['due_date'], $trans['return_date']);
          ?>
            <tr>
              <td>#<?php echo $trans['id']; ?></td>
              <td>
                <code><?php echo e($trans['book_code']); ?></code> &bull; <strong><?php echo e($trans['book_title']); ?></strong>
              </td>
              <td>
                <strong><?php echo e($trans['student_name']); ?></strong><br>
                <small style="color: var(--text-muted);"><?php echo e($trans['student_roll']); ?> (<?php echo e($trans['class_name']); ?>)</small>
              </td>
              <td><?php echo date('d M Y', strtotime($trans['issue_date'])); ?></td>
              <td><?php echo date('d M Y', strtotime($trans['due_date'])); ?></td>
              <td>
                <?php if ($trans['status'] === 'issued'): ?>
                  <?php if ($overdue_calc['is_overdue']): ?>
                    <span class="badge badge-overdue">OVERDUE (+<?php echo $overdue_calc['days_overdue']; ?>d)</span>
                  <?php else: ?>
                    <span class="badge badge-issued">Active Loan</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge badge-returned">Returned</span>
                  <div style="font-size: 11px; color: var(--text-muted);"><?php echo date('d M Y', strtotime($trans['return_date'])); ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($trans['status'] === 'issued'): ?>
                  <a href="return_book.php?search=<?php echo urlencode($trans['student_roll']); ?>" class="btn btn-primary btn-sm">Return</a>
                <?php else: ?>
                  <span style="color: var(--text-muted); font-size: 12.5px;">Completed</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p style="color: var(--text-muted); font-size: 14px;">No circulation activity recorded yet.</p>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
