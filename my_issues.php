<?php
/**
 * Student My Borrowed Books & Full History
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_student();

$page_title = 'My Borrowed Books';
$user = get_logged_user();
$student_db_id = $user['id'];

// Filter by status tab: 'all', 'issued', 'returned'
$filter_status = trim($_GET['status'] ?? 'all');

$sql = "
    SELECT bi.*, b.book_code, b.title, b.author, b.category, b.publisher 
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    WHERE bi.student_id = :student_id
";
$params = [':student_id' => $student_db_id];

if ($filter_status === 'issued') {
    $sql .= " AND bi.status = 'issued'";
} elseif ($filter_status === 'returned') {
    $sql .= " AND bi.status = 'returned'";
}

$sql .= " ORDER BY bi.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>My Library Borrowing History</span>
  <a href="student_dashboard.php" class="btn btn-outline btn-sm">&larr; Back to Dashboard</a>
</div>
<p class="section-subtitle">
  Review all book transactions, due dates, return confirmations, and library records.
</p>

<!-- Filter Tabs -->
<div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
  <a href="my_issues.php?status=all" class="btn <?php echo ($filter_status === 'all') ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
    All Records
  </a>
  <a href="my_issues.php?status=issued" class="btn <?php echo ($filter_status === 'issued') ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
    Currently Active Loans
  </a>
  <a href="my_issues.php?status=returned" class="btn <?php echo ($filter_status === 'returned') ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
    Returned Books
  </a>
</div>

<div class="card">
  <?php if (!empty($records)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Book Code</th>
            <th>Title &amp; Author</th>
            <th>Category</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Status / Late Note</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $index => $row): 
            $is_active = ($row['status'] === 'issued');
            $overdue_calc = calculate_overdue($row['due_date'], $row['return_date']);
          ?>
            <tr>
              <td><?php echo $index + 1; ?></td>
              <td><code><?php echo e($row['book_code']); ?></code></td>
              <td>
                <strong><?php echo e($row['title']); ?></strong><br>
                <small style="color: var(--text-muted);"><?php echo e($row['author']); ?></small>
              </td>
              <td><span class="badge badge-category"><?php echo e($row['category']); ?></span></td>
              <td><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
              <td><strong><?php echo date('d M Y', strtotime($row['due_date'])); ?></strong></td>
              <td>
                <?php echo !empty($row['return_date']) ? date('d M Y', strtotime($row['return_date'])) : '<span style="color: var(--text-muted);">&mdash;</span>'; ?>
              </td>
              <td>
                <?php if ($is_active): ?>
                  <?php if ($overdue_calc['is_overdue']): ?>
                    <span class="badge badge-overdue">
                      OVERDUE (+<?php echo $overdue_calc['days_overdue']; ?>d)
                    </span>
                    <div style="font-size: 11px; color: var(--danger); margin-top: 2px;">
                      Proposed fine: ₹<?php echo number_format($overdue_calc['fine'], 2); ?>
                    </div>
                  <?php else: ?>
                    <span class="badge badge-issued">Currently Issued</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge badge-returned">Returned</span>
                  <?php if ($row['fine_amount'] > 0): ?>
                    <div style="font-size: 11px; color: var(--text-muted);">
                      Paid Fine: ₹<?php echo number_format($row['fine_amount'], 2); ?>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 30px; color: var(--text-muted);">
      <p>No borrowing records found for the selected view.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
