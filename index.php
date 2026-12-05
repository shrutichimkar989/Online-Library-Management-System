<?php
/**
 * Homepage - Online Library Management System
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Determine which school building image to display
$building_img = 'images/school_building.svg';
if (file_exists(__DIR__ . '/images/school_building.jpg')) {
    $building_img = 'images/school_building.jpg';
} elseif (file_exists(__DIR__ . '/images/school_building.png')) {
    $building_img = 'images/school_building.png';
}

$page_title = 'Welcome to Our School Library';


// Fetch live statistics from database
try {
    $total_books_stmt = $pdo->query("SELECT COUNT(*) AS total_titles, COALESCE(SUM(total_copies), 0) AS total_copies, COUNT(DISTINCT category) AS total_categories FROM books");
    $stats = $total_books_stmt->fetch();

    $active_issues_stmt = $pdo->query("SELECT COUNT(*) AS active_loans FROM book_issues WHERE status = 'issued'");
    $active_loans = $active_issues_stmt->fetchColumn();

    // Fetch 6 featured / popular books across different categories
    $featured_stmt = $pdo->query("SELECT * FROM books ORDER BY id ASC LIMIT 6");
    $featured_books = $featured_stmt->fetchAll();
} catch (PDOException $e) {
    $stats = ['total_titles' => 0, 'total_copies' => 0, 'total_categories' => 0];
    $active_loans = 0;
    $featured_books = [];
}

include __DIR__ . '/header.php';
?>

<!-- Hero Banner Section -->
<section class="hero-section">
  <div class="hero-content">
    <span class="school-tag">Knowledge &bull; Discipline &bull; Excellence</span>
    <h2>Welcome to Our School Library</h2>
    <p>
      At <strong><?php echo SCHOOL_NAME; ?></strong>, our school library is the vibrant intellectual hub of our campus. 
      We provide a peaceful and enriching environment where primary and secondary students can explore Marathi, Hindi, and English literature, delve into science and mathematics, discover history, and cultivate lifelong reading habits.
    </p>
    <div class="hero-actions">
      <a href="books.php" class="btn btn-accent">Explore Book Catalogue</a>
      <?php if (!is_logged_in()): ?>
        <a href="student_login.php" class="btn btn-outline" style="color: #ffffff; border-color: rgba(255,255,255,0.4);">Student Portal</a>
        <a href="admin_login.php" class="btn btn-outline" style="color: #ffffff; border-color: rgba(255,255,255,0.4);">Librarian Login</a>
      <?php elseif (is_admin()): ?>
        <a href="admin_dashboard.php" class="btn btn-outline" style="color: #ffffff; border-color: rgba(255,255,255,0.4);">Go to Admin Dashboard</a>
      <?php else: ?>
        <a href="student_dashboard.php" class="btn btn-outline" style="color: #ffffff; border-color: rgba(255,255,255,0.4);">My Borrowed Books</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="hero-image-wrap">
    <img src="<?php echo e($building_img); ?>" alt="The New English School Building, Hupari" class="hero-building-img">
    <div class="building-caption">The New English Primary and Secondary School Campus, Hupari</div>
  </div>
</section>

<!-- Library Live Statistics -->
<div class="stats-grid">
  <div class="stat-card stat-accent">
    <div class="stat-number"><?php echo number_format($stats['total_titles']); ?></div>
    <div class="stat-label">Book Titles</div>
    <div class="stat-sub">Across curriculum &amp; stories</div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo number_format($stats['total_copies']); ?></div>
    <div class="stat-label">Total Copies</div>
    <div class="stat-sub">Physical shelf inventory</div>
  </div>

  <div class="stat-card stat-success">
    <div class="stat-number"><?php echo number_format($stats['total_categories']); ?></div>
    <div class="stat-label">Subject Categories</div>
    <div class="stat-sub">Languages, STEM, History, etc.</div>
  </div>

  <div class="stat-card">
    <div class="stat-number"><?php echo number_format($active_loans); ?></div>
    <div class="stat-label">Books on Loan</div>
    <div class="stat-sub">Currently read by students</div>
  </div>
</div>

<!-- Featured Books Showcase -->
<div class="section-title">
  <span>Featured Books in Our Collection</span>
  <a href="books.php" class="btn btn-outline btn-sm">View Complete Catalogue &rarr;</a>
</div>
<p class="section-subtitle">A curated preview of popular reference volumes, regional classics, and student storybooks.</p>

<div class="book-grid">
  <?php if (!empty($featured_books)): ?>
    <?php foreach ($featured_books as $book): ?>
      <div class="book-card">
        <div class="book-cover">
          <span class="book-code-badge"><?php echo e($book['book_code']); ?></span>
          <img src="images/default_cover.svg" alt="<?php echo e($book['title']); ?>">
        </div>
        <span class="badge badge-category" style="width: fit-content; margin-bottom: 6px;"><?php echo e($book['category']); ?></span>
        <h3 class="book-title" title="<?php echo e($book['title']); ?>"><?php echo e($book['title']); ?></h3>
        <p class="book-author">By <?php echo e($book['author']); ?></p>
        <p class="form-hint" style="font-size: 12px; margin-bottom: 10px;">
          <?php echo e(mb_strimwidth($book['description'] ?? '', 0, 80, '...')); ?>
        </p>

        <div class="book-meta">
          <?php if ($book['available_copies'] > 0): ?>
            <span class="badge badge-available">Available (<?php echo e($book['available_copies']); ?>)</span>
          <?php else: ?>
            <span class="badge badge-unavailable">Currently Unavailable</span>
          <?php endif; ?>
          <a href="books.php?search=<?php echo urlencode($book['book_code']); ?>" class="btn btn-outline btn-sm">Details</a>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="card" style="grid-column: 1 / -1; text-align: center; color: var(--text-muted);">
      <p>No books available in the catalogue yet. Please import the database records.</p>
    </div>
  <?php endif; ?>
</div>

<!-- Library Facilities & Student Rules -->
<div class="section-title">Library Facilities &amp; Rules</div>
<div class="features-grid">
  <div class="feature-box">
    <h3>📖 Reading Room</h3>
    <p>Quiet and well-ventilated study environment accommodating up to 60 students simultaneously with dedicated study tables and reference desks.</p>
  </div>

  <div class="feature-box">
    <h3>💻 Digital Catalogue</h3>
    <p>Search books by title, author, or curriculum subject directly from any device. Check live availability before visiting the circulation counter.</p>
  </div>

  <div class="feature-box">
    <h3>📋 Borrowing Rules</h3>
    <p>Registered students may borrow up to <strong><?php echo MAX_BOOKS_PER_STUDENT; ?> books</strong> for a duration of <strong><?php echo DEFAULT_LOAN_DAYS; ?> days</strong>. Renewals are permitted if the book is not reserved.</p>
  </div>

  <div class="feature-box">
    <h3>🏷️ Care of Books &amp; Fines</h3>
    <p>Students must handle all library volumes with dignity and care. Books returned after the due date incur a proposed reminder fine of ₹<?php echo number_format(FINE_PER_DAY, 2); ?> per day.</p>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
