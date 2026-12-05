<?php
/**
 * Master Issue Records & Tracking (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Circulation Records & Overdue Tracking';

$filter = trim($_GET['filter'] ?? 'all');
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT bi.*, 
           b.book_code, b.title AS book_title, b.author, b.category,
           s.student_id AS student_roll, s.full_name AS student_name, s.class_name
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN students s ON bi.student_id = s.id
    WHERE 1=1
";
$params = [];

if ($filter === 'issued') {
    $sql .= " AND bi.status = 'issued'";
} elseif ($filter === 'returned') {
    $sql .= " AND bi.status = 'returned'";
} elseif ($filter === 'overdue') {
    $sql .= " AND bi.status = 'issued' AND bi.due_date < CURDATE()";
}

if ($search !== '') {
    $sql .= " AND (s.student_id LIKE :search OR s.full_name LIKE :search OR b.book_code LIKE :search OR b.title LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$sql .= " ORDER BY bi.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Calculate totals for currently filtered set
$total_fines = 0.00;
foreach ($records as $r) {
    $total_fines += (float)$r['fine_amount'];
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Master Circulation Records</span>
  <span style="font-size: 14px; font-weight: normal; color: var(--text-muted);">
    Records: <strong><?php echo count($records); ?></strong> transactions
  </span>
</div>
<p class="section-subtitle">Comprehensive history of all book loans, active circulation, return dates, and late fees.</p>

<!-- Filter Tabs -->
<div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
  <a href="issue_records.php?filter=all<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
     class="btn <?php echo ($filter === 'all') ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
    All Transactions
  </a>
  <a href="issue_records.php?filter=issued<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
     class="btn <?php echo ($filter === 'issued') ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
    Active Loans
  </a>
  <a href="issue_records.php?filter=overdue<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
     class="btn <?php echo ($filter === 'overdue') ? 'btn-danger' : 'btn-outline'; ?> btn-sm">
    Overdue Loans
  </a>
  <a href="issue_records.php?filter=returned<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
     class="btn <?php echo ($filter === 'returned') ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
    Returned Books
  </a>
</div>

<!-- Search Bar -->
<div class="search-bar-wrap">
  <form method="GET" action="issue_records.php" class="search-form">
    <input type="hidden" name="filter" value="<?php echo e($filter); ?>">
    <div class="search-input" style="flex: 3;">
      <input type="text" name="search" class="form-control" placeholder="Search by Student ID, Student Name, Book Code, or Book Title..." value="<?php echo e($search); ?>">
    </div>
    <button type="submit" class="btn btn-primary">Search Records</button>
    <?php if ($search !== '' || $filter !== 'all'): ?>
      <a href="issue_records.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
  </form>
</div>

<!-- Records Table -->
<div class="card">
  <?php if (!empty($records)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Student Details</th>
            <th>Book Details</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Status / Overdue</th>
            <th>Fine</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $row): 
            $is_issued = ($row['status'] === 'issued');
            $overdue_calc = calculate_overdue($row['due_date'], $row['return_date']);
          ?>
            <tr style="<?php echo ($is_issued && $overdue_calc['is_overdue']) ? 'background-color: #fffaf0;' : ''; ?>">
              <td>#<?php echo $row['id']; ?></td>
              <td>
                <strong><?php echo e($row['student_name']); ?></strong><br>
                <small style="color: var(--text-muted);">
                  ID: <code><?php echo e($row['student_roll']); ?></code> &bull; <?php echo e($row['class_name']); ?>
                </small>
              </td>
              <td>
                <strong><?php echo e($row['book_title']); ?></strong><br>
                <small style="color: var(--text-muted);">
                  <code><?php echo e($row['book_code']); ?></code> &bull; <?php echo e($row['category']); ?>
                </small>
              </td>
              <td><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
              <td><strong><?php echo date('d M Y', strtotime($row['due_date'])); ?></strong></td>
              <td>
                <?php echo !empty($row['return_date']) ? date('d M Y', strtotime($row['return_date'])) : '<span style="color: var(--text-muted);">&mdash;</span>'; ?>
              </td>
              <td>
                <?php if ($is_issued): ?>
                  <?php if ($overdue_calc['is_overdue']): ?>
                    <span class="badge badge-overdue">OVERDUE (+<?php echo $overdue_calc['days_overdue']; ?>d)</span>
                  <?php else: ?>
                    <span class="badge badge-issued">Active Loan</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge badge-returned">Returned</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($row['fine_amount'] > 0): ?>
                  <span style="color: var(--danger); font-weight: 700;">₹<?php echo number_format($row['fine_amount'], 2); ?></span>
                <?php elseif ($is_issued && $overdue_calc['is_overdue']): ?>
                  <span style="color: var(--danger); font-size: 12px;">₹<?php echo number_format($overdue_calc['fine'], 2); ?> (Est.)</span>
                <?php else: ?>
                  <span style="color: var(--text-muted);">₹0.00</span>
                <?php endif; ?>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <?php if ($is_issued): ?>
                  <form method="POST" action="return_book.php" style="display: inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="issue_id" value="<?php echo $row['id']; ?>">
                    <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Confirm return for \'<?php echo addslashes($row['book_title']); ?>\'?');">
                      Return
                    </button>
                  </form>
                <?php else: ?>
                  <span style="color: var(--text-muted); font-size: 12.5px;">Archived</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 35px; color: var(--text-muted);">
      <p style="font-size: 15px;">No circulation records found for this query.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
