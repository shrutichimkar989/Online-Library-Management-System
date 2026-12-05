<?php
/**
 * Manage Registered Students (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Registered Students';

$search = trim($_GET['search'] ?? '');
$class_filter = trim($_GET['class_name'] ?? '');

// Fetch distinct classes for filter
$classes_stmt = $pdo->query("SELECT DISTINCT class_name FROM students ORDER BY class_name ASC");
$all_classes = $classes_stmt->fetchAll(PDO::FETCH_COLUMN);

// Query students with count of active loans
$sql = "
    SELECT s.*, 
           COUNT(CASE WHEN bi.status = 'issued' THEN 1 END) AS active_loans,
           COUNT(bi.id) AS total_loans
    FROM students s
    LEFT JOIN book_issues bi ON s.id = bi.student_id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (s.full_name LIKE :search OR s.student_id LIKE :search OR s.username LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($class_filter !== '') {
    $sql .= " AND s.class_name = :class_name";
    $params[':class_name'] = $class_filter;
}

$sql .= " GROUP BY s.id ORDER BY s.class_name ASC, s.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Registered Students</span>
  <span style="font-size: 14px; font-weight: normal; color: var(--text-muted);">
    Total: <strong><?php echo count($students); ?></strong> student accounts
  </span>
</div>
<p class="section-subtitle">Review enrolled students, monitor their borrowing limits, and inspect individual reading histories.</p>

<!-- Search & Class Filter -->
<div class="search-bar-wrap">
  <form method="GET" action="manage_students.php" class="search-form">
    <div class="search-input">
      <input type="text" name="search" class="form-control" placeholder="Search by Student Name, Roll ID, or Username..." value="<?php echo e($search); ?>">
    </div>

    <div class="search-select">
      <select name="class_name" class="form-control">
        <option value="">-- All Classes --</option>
        <?php foreach ($all_classes as $cls): ?>
          <option value="<?php echo e($cls); ?>" <?php echo ($class_filter === $cls) ? 'selected' : ''; ?>>
            <?php echo e($cls); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($search !== '' || $class_filter !== ''): ?>
      <a href="manage_students.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="card">
  <?php if (!empty($students)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Student ID</th>
            <th>Full Name</th>
            <th>Class / Std</th>
            <th>Username</th>
            <th>Phone</th>
            <th style="text-align: center;">Active Loans</th>
            <th style="text-align: center;">Total Borrowed</th>
            <th>Registered On</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $stu): ?>
            <tr>
              <td><code><?php echo e($stu['student_id']); ?></code></td>
              <td><strong><?php echo e($stu['full_name']); ?></strong></td>
              <td><span class="badge badge-category"><?php echo e($stu['class_name']); ?></span></td>
              <td>@<?php echo e($stu['username']); ?></td>
              <td><?php echo e($stu['phone'] ?: '—'); ?></td>
              <td style="text-align: center;">
                <?php if ($stu['active_loans'] > 0): ?>
                  <span class="badge badge-issued"><?php echo $stu['active_loans']; ?> / <?php echo MAX_BOOKS_PER_STUDENT; ?></span>
                <?php else: ?>
                  <span style="color: var(--text-muted); font-size: 12.5px;">0 books</span>
                <?php endif; ?>
              </td>
              <td style="text-align: center; font-weight: 600;"><?php echo $stu['total_loans']; ?></td>
              <td><?php echo date('d M Y', strtotime($stu['created_at'])); ?></td>
              <td style="text-align: right; white-space: nowrap;">
                <a href="student_details.php?id=<?php echo $stu['id']; ?>" class="btn btn-outline btn-sm">View History</a>
                <a href="issue_book.php?student_id=<?php echo $stu['id']; ?>" class="btn btn-accent btn-sm">+ Issue</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 30px; color: var(--text-muted);">
      <p>No registered students found.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
