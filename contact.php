<?php
/**
 * Contact Us & Library Inquiries
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$page_title = 'Contact & Library Timings';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $sender_name = trim($_POST['sender_name'] ?? '');
    $sender_role = trim($_POST['sender_role'] ?? '');
    $subject     = trim($_POST['subject'] ?? '');
    $message     = trim($_POST['message'] ?? '');

    if ($sender_name && $message) {
        $success_msg = 'Thank you, ' . e($sender_name) . '! Your library inquiry has been submitted. The school librarian will assist you shortly.';
    }
}

include __DIR__ . '/header.php';
?>

<div class="section-title">
  <span>Contact School Library</span>
</div>
<p class="section-subtitle">Reach out for book inquiries, library membership cards, or study hall reservations.</p>

<?php if ($success_msg !== ''): ?>
  <div class="alert alert-success" style="display: block;">
    <?php echo $success_msg; ?>
  </div>
<?php endif; ?>

<div class="features-grid">
  <!-- Contact Info Card -->
  <div class="card" style="margin-bottom: 0;">
    <h3 style="color: var(--primary); font-size: 18px; margin-bottom: 15px;">School Campus Details</h3>
    <p><strong>School Name:</strong><br><?php echo SCHOOL_NAME; ?></p>
    <p style="margin-top: 10px;"><strong>Location / Postal Address:</strong><br><?php echo SCHOOL_LOCATION; ?></p>
    <p style="margin-top: 10px;"><strong>Official Email:</strong><br><a href="mailto:<?php echo SCHOOL_EMAIL; ?>"><?php echo SCHOOL_EMAIL; ?></a></p>
    <p style="margin-top: 10px;"><strong>Phone Desk:</strong><br><?php echo SCHOOL_PHONE; ?></p>
    
    <hr style="border: none; border-top: 1px solid var(--border-light); margin: 18px 0;">

    <h4 style="color: var(--primary-dark); font-size: 15px; margin-bottom: 8px;">Library Working Hours</h4>
    <p style="font-size: 13.5px; color: var(--text-muted); line-height: 1.6;">
      <strong>Monday – Friday:</strong> 8:30 AM to 5:00 PM<br>
      <strong>Saturday:</strong> 8:30 AM to 1:30 PM (Half Day)<br>
      <strong>Sunday &amp; Public Holidays:</strong> Closed
    </p>
  </div>

  <!-- Inquiry Message Form -->
  <div class="card" style="margin-bottom: 0;">
    <h3 style="color: var(--primary); font-size: 18px; margin-bottom: 15px;">Send a Library Inquiry</h3>
    
    <form method="POST" action="contact.php">
      <?php echo csrf_field(); ?>

      <div class="form-group">
        <label for="sender_name">Your Name <span class="required">*</span></label>
        <input type="text" id="sender_name" name="sender_name" class="form-control" placeholder="e.g. Student Name / Parent Name / Teacher" required>
      </div>

      <div class="form-row">
        <div class="form-col">
          <div class="form-group">
            <label for="sender_role">I am a</label>
            <select id="sender_role" name="sender_role" class="form-control">
              <option value="Student">Student (Primary / Secondary)</option>
              <option value="Parent">Parent / Guardian</option>
              <option value="Teacher">Teacher / Staff</option>
              <option value="Alumni">Alumni / Visitor</option>
            </select>
          </div>
        </div>

        <div class="form-col">
          <div class="form-group">
            <label for="subject">Topic / Subject</label>
            <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g. Book Reservation, New Card">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="message">Your Message / Query <span class="required">*</span></label>
        <textarea id="message" name="message" class="form-control" rows="4" placeholder="Type your query regarding book availability or reading room access..." required></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Submit Inquiry</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
