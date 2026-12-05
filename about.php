<?php
/**
 * About Library Page
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$page_title = 'About Our School Library';
include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>About Our School Library</span>
</div>
<p class="section-subtitle">Dedicated to nurturing inquisitive minds, knowledge acquisition, and literary appreciation at Hupari.</p>

<div class="card">
  <h2 style="color: var(--primary); margin-bottom: 12px; font-size: 20px;">Library Mission &amp; Overview</h2>
  <p>
    The Central Library of <strong><?php echo SCHOOL_NAME; ?></strong> is an integral educational resource serving both primary and secondary pupils, teachers, and staff members in Hupari and surrounding rural areas of Kolhapur District, Maharashtra.
  </p>
  <p style="margin-top: 10px;">
    Our primary aim is to cultivate active reading habits among young learners from early childhood through high school matriculation. The library provides open access to syllabus-aligned study guides, rich vernacular Marathi literature, Hindi literary masterworks, English language primers, and interactive science encyclopedias.
  </p>
</div>

<div class="features-grid">
  <div class="feature-box">
    <h3>🎯 Our Objectives</h3>
    <ul style="padding-left: 20px; line-height: 1.8; color: var(--text-muted); font-size: 13.5px;">
      <li>Support the Maharashtra State Board curriculum across classes 1st to 10th.</li>
      <li>Encourage mother-tongue reading through classic and modern Marathi literature.</li>
      <li>Develop English vocabulary, grammar fluency, and comprehension.</li>
      <li>Introduce digital literacy through an online searchable catalogue system.</li>
    </ul>
  </div>

  <div class="feature-box">
    <h3>🕒 Operating Hours &amp; Access</h3>
    <p><strong>Working Days:</strong> Monday through Saturday</p>
    <p><strong>Circulation Hours:</strong> 8:30 AM – 5:00 PM</p>
    <p><strong>Reading Hall:</strong> Open during school hours and recess periods</p>
    <p><strong>Holidays:</strong> Sundays and recognized State/National public holidays</p>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Library Rules &amp; Regulations for Students</h3>
  </div>
  <ol style="padding-left: 22px; line-height: 2; font-size: 14px;">
    <li><strong>Library Membership:</strong> Every enrolled student of The New English Primary and Secondary School receives a unique Student ID to access borrowing privileges.</li>
    <li><strong>Borrowing Quota:</strong> Each student may have a maximum of <strong><?php echo MAX_BOOKS_PER_STUDENT; ?> books</strong> issued under their name simultaneously.</li>
    <li><strong>Loan Period:</strong> Books are issued for a standard duration of <strong><?php echo DEFAULT_LOAN_DAYS; ?> calendar days</strong>. Students may renew their loan if no other student has requested the volume.</li>
    <li><strong>Care of Property:</strong> Students must inspect books upon collection. Any damage, pen marks, torn pages, or dog-eared leaves must be brought to the librarian's attention immediately.</li>
    <li><strong>Overdue Policy:</strong> Books must be returned promptly on or before the designated due date. A proposed late reminder fee of <strong>₹<?php echo number_format(FINE_PER_DAY, 2); ?> per day</strong> is recorded for overdue loans.</li>
    <li><strong>Discipline in Reading Hall:</strong> Absolute silence and polite decorum must be maintained within the library and reading rooms at all times.</li>
  </ol>
</div>

<div class="card" style="background-color: var(--accent-subtle); border-color: #bae6fd;">
  <div class="card-header" style="border-color: #bae6fd;">
    <h3 class="card-title" style="color: var(--primary);">Academic Development Project Note</h3>
  </div>
  <p style="font-size: 14px; line-height: 1.7;">
    This <strong>Online Library Management System</strong> is an authentic practical application conceived, designed, and developed by <strong>Second Year Information Technology (SY IT)</strong> students. 
    It leverages standard, accessible web technologies (HTML5, CSS3, native PHP, and MySQL) hosted locally via Apache XAMPP to streamline circulation records, automate book search, and promote transparency for students and school administrators.
  </p>
</div>

<?php include __DIR__ . '/footer.php'; ?>
