<?php
/**
 * Add New Book (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$page_title = 'Add New Book';
$errors = [];

$book_code   = '';
$title       = '';
$author      = '';
$category    = '';
$publisher   = '';
$total_copies = 1;
$description = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $book_code    = trim($_POST['book_code'] ?? '');
    $title        = trim($_POST['title'] ?? '');
    $author       = trim($_POST['author'] ?? '');
    $category     = trim($_POST['category'] ?? '');
    $publisher    = trim($_POST['publisher'] ?? '');
    $total_copies = (int)($_POST['total_copies'] ?? 1);
    $description  = trim($_POST['description'] ?? '');

    // Validations
    if ($book_code === '') {
        $errors[] = 'Book Code / Unique ID is required (e.g. BK-ENG-005).';
    }
    if ($title === '') {
        $errors[] = 'Book Title is required.';
    }
    if ($author === '') {
        $errors[] = 'Author name is required.';
    }
    if ($category === '') {
        $errors[] = 'Please select or enter a Category.';
    }
    if ($total_copies < 1) {
        $errors[] = 'Total copies must be at least 1.';
    }

    // Check duplicate Book Code
    if (empty($errors)) {
        try {
            $check_stmt = $pdo->prepare("SELECT id FROM books WHERE book_code = ? LIMIT 1");
            $check_stmt->execute([$book_code]);
            if ($check_stmt->fetch()) {
                $errors[] = 'A book with this Book Code already exists. Book codes must be unique.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Error checking book code: ' . $e->getMessage();
        }
    }

    // Insert new book
    if (empty($errors)) {
        try {
            $available_copies = $total_copies;
            $insert_stmt = $pdo->prepare("
                INSERT INTO books (book_code, title, author, category, publisher, total_copies, available_copies, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert_stmt->execute([
                $book_code,
                $title,
                $author,
                $category,
                $publisher ?: null,
                $total_copies,
                $available_copies,
                $description ?: null
            ]);

            set_flash('success', "Book '{$title}' (Code: {$book_code}) added successfully with {$total_copies} copies.");
            header('Location: manage_books.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database insertion failed: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Add New Book to Library Catalogue</span>
  <a href="manage_books.php" class="btn btn-outline btn-sm">&larr; Back to Inventory</a>
</div>
<p class="section-subtitle">Register new curriculum textbooks, reference guides, or literature copies.</p>

<div class="card" style="max-width: 750px; margin: 0 auto;">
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

  <form method="POST" action="add_book.php">
    <?php echo csrf_field(); ?>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="book_code">Unique Book Code / Shelf ID <span class="required">*</span></label>
          <input type="text" id="book_code" name="book_code" class="form-control" placeholder="e.g. BK-ENG-005, BK-MAR-010" value="<?php echo e($book_code); ?>" required autofocus>
          <div class="form-hint">Must be unique across all library items.</div>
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
      <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Science and Technology Part 1" value="<?php echo e($title); ?>" required>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="author">Author / Editor <span class="required">*</span></label>
          <input type="text" id="author" name="author" class="form-control" placeholder="e.g. Dr. A.P.J. Abdul Kalam, Sane Guruji" value="<?php echo e($author); ?>" required>
        </div>
      </div>

      <div class="form-col">
        <div class="form-group">
          <label for="publisher">Publisher</label>
          <input type="text" id="publisher" name="publisher" class="form-control" placeholder="e.g. Balbharati, Oxford University Press" value="<?php echo e($publisher); ?>">
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="total_copies">Total Number of Physical Copies <span class="required">*</span></label>
          <input type="number" id="total_copies" name="total_copies" class="form-control" min="1" max="500" value="<?php echo e($total_copies); ?>" required>
          <div class="form-hint">Available copies will be initialized to this number.</div>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label for="description">Book Description / Curriculum Notes</label>
      <textarea id="description" name="description" class="form-control" rows="3" placeholder="Brief outline of book content, target standard, and shelf location..."><?php echo e($description); ?></textarea>
    </div>

    <div style="display: flex; gap: 10px; margin-top: 20px;">
      <button type="submit" class="btn btn-primary">Save Book to Catalogue</button>
      <a href="manage_books.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
