<?php
/**
 * Manage Books Inventory (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Manage Books Inventory';

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

// Fetch distinct categories for filter
$cat_stmt = $pdo->query("SELECT DISTINCT category FROM books ORDER BY category ASC");
$all_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

// Build query
$sql = "SELECT * FROM books WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (title LIKE :search OR author LIKE :search OR book_code LIKE :search OR publisher LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($category !== '') {
    $sql .= " AND category = :category";
    $params[':category'] = $category;
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Manage School Library Books</span>
  <a href="add_book.php" class="btn btn-primary btn-sm">+ Add New Book</a>
</div>
<p class="section-subtitle">Add, update, search, and manage book copies across school curriculum and literature shelves.</p>

<!-- Search and Filter Bar -->
<div class="search-bar-wrap">
  <form method="GET" action="manage_books.php" class="search-form">
    <div class="search-input">
      <input type="text" name="search" class="form-control" placeholder="Search by Book Code, Title, Author, or Publisher..." value="<?php echo e($search); ?>">
    </div>

    <div class="search-select">
      <select name="category" class="form-control">
        <option value="">-- All Categories --</option>
        <?php foreach ($all_categories as $cat): ?>
          <option value="<?php echo e($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
            <?php echo e($cat); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($search !== '' || $category !== ''): ?>
      <a href="manage_books.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="card">
  <?php if (!empty($books)): ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Book Code</th>
            <th>Title &amp; Author</th>
            <th>Category</th>
            <th>Publisher</th>
            <th style="text-align: center;">Total</th>
            <th style="text-align: center;">Available</th>
            <th style="text-align: center;">Issued</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($books as $b): 
            $issued_copies = $b['total_copies'] - $b['available_copies'];
          ?>
            <tr>
              <td><code><?php echo e($b['book_code']); ?></code></td>
              <td>
                <strong><?php echo e($b['title']); ?></strong><br>
                <small style="color: var(--text-muted);"><?php echo e($b['author']); ?></small>
              </td>
              <td><span class="badge badge-category"><?php echo e($b['category']); ?></span></td>
              <td><?php echo e($b['publisher'] ?? '—'); ?></td>
              <td style="text-align: center;"><strong><?php echo $b['total_copies']; ?></strong></td>
              <td style="text-align: center; color: var(--success); font-weight: 700;"><?php echo $b['available_copies']; ?></td>
              <td style="text-align: center; color: var(--accent); font-weight: 700;"><?php echo $issued_copies; ?></td>
              <td>
                <?php if ($b['available_copies'] > 0): ?>
                  <span class="badge badge-available">Available</span>
                <?php else: ?>
                  <span class="badge badge-unavailable">Unavailable</span>
                <?php endif; ?>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <a href="edit_book.php?id=<?php echo $b['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                <a href="delete_book.php?id=<?php echo $b['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this book? This action cannot be undone if no active issues exist.');">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 30px; color: var(--text-muted);">
      <p>No books found matching your criteria.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
