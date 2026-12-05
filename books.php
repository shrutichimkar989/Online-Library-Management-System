<?php
/**
 * Public Books Catalogue
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$page_title = 'Books Catalogue';

// Get search and category filter inputs
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$availability = trim($_GET['availability'] ?? '');

// Fetch distinct categories for the dropdown filter
$cat_stmt = $pdo->query("SELECT DISTINCT category FROM books ORDER BY category ASC");
$all_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

// Build parameterized SQL query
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

if ($availability === 'available') {
    $sql .= " AND available_copies > 0";
} elseif ($availability === 'unavailable') {
    $sql .= " AND available_copies = 0";
}

$sql .= " ORDER BY title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>School Library Book Catalogue</span>
  <span style="font-size: 14px; font-weight: normal; color: var(--text-muted);">
    Total Found: <strong><?php echo count($books); ?></strong> books
  </span>
</div>
<p class="section-subtitle">Browse through school curriculum textbooks, reference guides, language classics, and reading literature.</p>

<!-- Search and Filtering Form -->
<div class="search-bar-wrap">
  <form method="GET" action="books.php" class="search-form">
    <div class="search-input">
      <input type="text" name="search" class="form-control" placeholder="Search by title, author, book code, or publisher..." value="<?php echo e($search); ?>">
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

    <div class="search-select">
      <select name="availability" class="form-control">
        <option value="">-- All Availability --</option>
        <option value="available" <?php echo ($availability === 'available') ? 'selected' : ''; ?>>Available Only</option>
        <option value="unavailable" <?php echo ($availability === 'unavailable') ? 'selected' : ''; ?>>Currently Unavailable</option>
      </select>
    </div>

    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== '' || $category !== '' || $availability !== ''): ?>
      <a href="books.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<!-- Books Grid Display -->
<div class="book-grid">
  <?php if (!empty($books)): ?>
    <?php foreach ($books as $b): ?>
      <div class="book-card" id="book-<?php echo e($b['id']); ?>">
        <div class="book-cover">
          <span class="book-code-badge"><?php echo e($b['book_code']); ?></span>
          <img src="images/default_cover.svg" alt="<?php echo e($b['title']); ?>">
        </div>

        <span class="badge badge-category" style="width: fit-content; margin-bottom: 6px;"><?php echo e($b['category']); ?></span>
        
        <h3 class="book-title" title="<?php echo e($b['title']); ?>"><?php echo e($b['title']); ?></h3>
        <p class="book-author">By <strong><?php echo e($b['author']); ?></strong></p>
        
        <?php if (!empty($b['publisher'])): ?>
          <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 6px;">
            Publisher: <?php echo e($b['publisher']); ?>
          </p>
        <?php endif; ?>

        <p class="form-hint" style="font-size: 12px; margin-bottom: 12px; line-height: 1.4;">
          <?php echo e(mb_strimwidth($b['description'] ?? 'Curriculum textbook / reference volume for school students.', 0, 95, '...')); ?>
        </p>

        <div class="book-meta">
          <?php if ($b['available_copies'] > 0): ?>
            <span class="badge badge-available">Available (<?php echo e($b['available_copies']); ?>/<?php echo e($b['total_copies']); ?>)</span>
          <?php else: ?>
            <span class="badge badge-unavailable">Currently Unavailable</span>
          <?php endif; ?>

          <?php if (is_admin()): ?>
            <a href="edit_book.php?id=<?php echo e($b['id']); ?>" class="btn btn-outline btn-sm">Edit</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 40px 20px;">
      <h3 style="color: var(--primary); margin-bottom: 8px;">No matching books found</h3>
      <p style="color: var(--text-muted); margin-bottom: 15px;">We couldn't find any books matching your search criteria.</p>
      <a href="books.php" class="btn btn-primary btn-sm">Reset Search Filters</a>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
