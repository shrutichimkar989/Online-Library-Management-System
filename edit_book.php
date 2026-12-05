<?php
/**
 * Edit Book Details (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Edit Book';
$book_id = (int)($_GET['id'] ?? 0);
$errors = [];

// Fetch book record
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if (!$book) {
    set_flash('error', 'Book not found.');
    header('Location: manage_books.php');
    exit;
}

$categories_list = [
    'English',
    'Marathi',
    'Hindi',
    'Mathematics',
    'Science',
    'History',
    'Geography',
    'Computer Studies',
    'Storybooks',
    'General Knowledge',
    'Biography'
];

$currently_issued = $book['total_copies'] - $book['available_copies'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $book_code    = trim($_POST['book_code'] ?? '');
    $title        = trim($_POST['title'] ?? '');
    $author       = trim($_POST['author'] ?? '');
    $category     = trim($_POST['category'] ?? '');
    $publisher    = trim($_POST['publisher'] ?? '');
    $total_copies = (int)($_POST['total_copies'] ?? 0);
    $description  = trim($_POST['description'] ?? '');

    // Validations
    if ($book_code === '') {
        $errors[] = 'Book Code / Shelf ID is required.';
    }
    if ($title === '') {
        $errors[] = 'Book Title is required.';
    }
    if ($author === '') {
        $errors[] = 'Author is required.';
    }
    if ($category === '') {
        $errors[] = 'Category is required.';
    }
    if ($total_copies < 1) {
        $errors[] = 'Total copies must be at least 1.';
    }

    // Check unique book code against other books
    if (empty($errors) && $book_code !== $book['book_code']) {
        $chk = $pdo->prepare("SELECT id FROM books WHERE book_code = ? AND id != ?");
        $chk->execute([$book_code, $book_id]);
        if ($chk->fetch()) {
            $errors[] = 'Another book already uses this Book Code.';
        }
    }

    // Critical inventory consistency check
    if ($total_copies < $currently_issued) {
        $errors[] = "Cannot reduce total copies to {$total_copies} because {$currently_issued} copies are currently issued to students. The minimum total copies allowed right now is {$currently_issued}.";
    }

    if (empty($errors)) {
        try {
            // Recalculate available copies accurately
            $new_available = $total_copies - $currently_issued;

            $update_stmt = $pdo->prepare("
                UPDATE books 
                SET book_code = ?, title = ?, author = ?, category = ?, publisher = ?, 
                    total_copies = ?, available_copies = ?, description = ?
                WHERE id = ?
            ");
            $update_stmt->execute([
                $book_code,
                $title,
                $author,
                $category,
                $publisher ?: null,
                $total_copies,
                $new_available,
                $description ?: null,
                $book_id
            ]);

            set_flash('success', "Book details for '{$title}' updated successfully.");
            header('Location: manage_books.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Update failed: ' . $e->getMessage();
        }
    }
} else {
    $book_code    = $book['book_code'];
    $title        = $book['title'];
    $author       = $book['author'];
    $category     = $book['category'];
    $publisher    = $book['publisher'] ?? '';
    $total_copies = $book['total_copies'];
    $description  = $book['description'] ?? '';
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Edit Book: <?php echo e($book['title']); ?></span>
  <a href="manage_books.php" class="btn btn-outline btn-sm">&larr; Back to Inventory</a>
</div>

<div class="card" style="max-width: 750px; margin: 0 auto;">
  <!-- Inventory Status Banner -->
  <div style="background-color: var(--accent-subtle); border-left: 4px solid var(--accent); padding: 12px 16px; border-radius: 4px; margin-bottom: 20px; font-size: 13.5px;">
    <strong>Current Inventory Status:</strong> 
    Total: <strong><?php echo $book['total_copies']; ?></strong> &bull; 
    Available: <strong style="color: var(--success);"><?php echo $book['available_copies']; ?></strong> &bull; 
    Currently Issued Out: <strong style="color: var(--danger);"><?php echo $currently_issued; ?></strong>
  </div>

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

  <form method="POST" action="edit_book.php?id=<?php echo $book_id; ?>">
    <?php echo csrf_field(); ?>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="book_code">Unique Book Code / Shelf ID <span class="required">*</span></label>
          <input type="text" id="book_code" name="book_code" class="form-control" value="<?php echo e($book_code); ?>" required>
        </div>
      </div>

      <div class="form-col">
        <div class="form-group">
          <label for="category">Subject Category <span class="required">*</span></label>
          <select id="category" name="category" class="form-control" required>
            <option value="">-- Select Category --</option>
            <?php foreach ($categories_list as $cat): ?>
              <option value="<?php echo e($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                <?php echo e($cat); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label for="title">Book Title <span class="required">*</span></label>
      <input type="text" id="title" name="title" class="form-control" value="<?php echo e($title); ?>" required>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="author">Author / Editor <span class="required">*</span></label>
          <input type="text" id="author" name="author" class="form-control" value="<?php echo e($author); ?>" required>
        </div>
      </div>

      <div class="form-col">
        <div class="form-group">
          <label for="publisher">Publisher</label>
          <input type="text" id="publisher" name="publisher" class="form-control" value="<?php echo e($publisher); ?>">
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="total_copies">Total Number of Physical Copies <span class="required">*</span></label>
          <input type="number" id="total_copies" name="total_copies" class="form-control" min="<?php echo max(1, $currently_issued); ?>" max="500" value="<?php echo e($total_copies); ?>" required>
          <div class="form-hint">
            Minimum allowed: <?php echo max(1, $currently_issued); ?> (at least equal to <?php echo $currently_issued; ?> currently issued copy/copies).
          </div>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label for="description">Book Description / Notes</label>
      <textarea id="description" name="description" class="form-control" rows="3"><?php echo e($description); ?></textarea>
    </div>

    <div style="display: flex; gap: 10px; margin-top: 20px;">
      <button type="submit" class="btn btn-primary">Update Book</button>
      <a href="manage_books.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
