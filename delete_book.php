<?php
/**
 * Safe Book Deletion Handler (Admin)
 * The New English Primary and Secondary School, Hupari
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

require_admin();

$book_id = (int)($_GET['id'] ?? 0);

if ($book_id <= 0) {
    set_flash('error', 'Invalid book selection.');
    header('Location: manage_books.php');
    exit;
}

try {
    // 1. Check if book exists
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        set_flash('error', 'Book not found.');
        header('Location: manage_books.php');
        exit;
    }

    // 2. Check for active (unreturned) issues
    $active_chk = $pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE book_id = ? AND status = 'issued'");
    $active_chk->execute([$book_id]);
    $active_count = $active_chk->fetchColumn();

    if ($active_count > 0) {
        set_flash('error', "Cannot delete '{$book['title']}': {$active_count} copy/copies are currently issued to students. All copies must be returned before deleting.");
        header('Location: manage_books.php');
        exit;
    }

    // 3. Check for historical returned records (to protect student borrowing history & foreign key integrity)
    $history_chk = $pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE book_id = ?");
    $history_chk->execute([$book_id]);
    $history_count = $history_chk->fetchColumn();

    if ($history_count > 0) {
        set_flash('warning', "Cannot completely remove '{$book['title']}' because students have historical borrowing records for this book. To take it out of circulation, edit the book and set its available copies to 0.");
        header('Location: manage_books.php');
        exit;
    }

    // 4. Safe to delete: no issue records ever existed for this book
    $del = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $del->execute([$book_id]);

    set_flash('success', "Book '{$book['title']}' (Code: {$book['book_code']}) deleted successfully from the catalogue.");
} catch (PDOException $e) {
    set_flash('error', 'Database error deleting book: ' . $e->getMessage());
}

header('Location: manage_books.php');
exit;
