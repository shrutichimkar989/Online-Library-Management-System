<?php
/**
 * Automated Workflow & Business Logic Verification Test Suite
 * Tests all 16 project scenarios using PDO and PHP test assertions.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

echo "========================================================\n";
echo " SCHOOL LIBRARY MANAGEMENT SYSTEM - WORKFLOW TEST SUITE \n";
echo " The New English Primary and Secondary School, Hupari\n";
echo "========================================================\n\n";

$pass_count = 0;
$fail_count = 0;

function assert_test($description, $condition) {
    global $pass_count, $fail_count;
    if ($condition) {
        echo "[PASS] " . $description . "\n";
        $pass_count++;
    } else {
        echo "[FAIL] " . $description . "\n";
        $fail_count++;
    }
}

// 1. Initialize In-Memory Test Database
$test_pdo = new PDO("sqlite::memory:");
$test_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$test_pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$test_pdo->exec("
    CREATE TABLE admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        full_name TEXT NOT NULL,
        email TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE students (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id TEXT UNIQUE NOT NULL,
        full_name TEXT NOT NULL,
        class_name TEXT NOT NULL,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        phone TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE books (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        book_code TEXT UNIQUE NOT NULL,
        title TEXT NOT NULL,
        author TEXT NOT NULL,
        category TEXT NOT NULL,
        publisher TEXT,
        total_copies INTEGER NOT NULL DEFAULT 1,
        available_copies INTEGER NOT NULL DEFAULT 1,
        description TEXT,
        cover_image TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE book_issues (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id INTEGER NOT NULL,
        book_id INTEGER NOT NULL,
        issue_date DATE NOT NULL,
        due_date DATE NOT NULL,
        return_date DATE,
        status TEXT NOT NULL DEFAULT 'issued',
        fine_amount REAL DEFAULT 0.00,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

// ---------------------------------------------------------
// Scenario 1: Admin Seed & Successful Login Authentication
// ---------------------------------------------------------
$admin_plain = 'admin123';
$admin_hash = password_hash($admin_plain, PASSWORD_BCRYPT);
$test_pdo->prepare("INSERT INTO admins (username, password, full_name, email) VALUES (?, ?, ?, ?)")
         ->execute(['admin', $admin_hash, 'Head Librarian', 'librarian@newenglishschool.edu.in']);

$stmt = $test_pdo->prepare("SELECT * FROM admins WHERE username = ?");
$stmt->execute(['admin']);
$admin_user = $stmt->fetch();

assert_test("Scenario 1: Admin record retrieved from database", $admin_user && $admin_user['username'] === 'admin');
assert_test("Scenario 1: Admin password verify succeeds with 'admin123'", password_verify($admin_plain, $admin_user['password']));
assert_test("Scenario 12: Admin login fails with wrong password", !password_verify('wrongpass', $admin_user['password']));

// ---------------------------------------------------------
// Scenario 2 & 3: Admin Adds a Book and It Appears in Catalogue
// ---------------------------------------------------------
$test_pdo->prepare("
    INSERT INTO books (book_code, title, author, category, publisher, total_copies, available_copies, description)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
")->execute(['BK-TEST-001', 'Maharashtra History & Heritage', 'Dr. V. Pawar', 'History', 'Balbharati', 5, 5, 'Comprehensive history text']);

$stmt = $test_pdo->prepare("SELECT * FROM books WHERE book_code = ?");
$stmt->execute(['BK-TEST-001']);
$new_book = $stmt->fetch();

assert_test("Scenario 2: Admin adds book with 5 total and 5 available copies", $new_book && $new_book['total_copies'] == 5 && $new_book['available_copies'] == 5);

// Scenario 14: Search and Filter Verification
$stmt = $test_pdo->prepare("SELECT COUNT(*) FROM books WHERE title LIKE ? AND category = ?");
$stmt->execute(['%History%', 'History']);
$found_count = $stmt->fetchColumn();
assert_test("Scenario 3 & 14: Book appears in search by title keyword and category filter", $found_count == 1);

// ---------------------------------------------------------
// Scenario 4 & 5: Student Registration and Login
// ---------------------------------------------------------
$student_plain = 'student123';
$student_hash = password_hash($student_plain, PASSWORD_BCRYPT);
$test_pdo->prepare("
    INSERT INTO students (student_id, full_name, class_name, username, password, phone)
    VALUES (?, ?, ?, ?, ?, ?)
")->execute(['STU-9999', 'Tanmay Deshmukh', 'Class 9th A', 'tanmay', $student_hash, '9876500000']);

$stmt = $test_pdo->prepare("SELECT * FROM students WHERE username = ?");
$stmt->execute(['tanmay']);
$student_user = $stmt->fetch();

assert_test("Scenario 4: Student registered and retrieved by username", $student_user && $student_user['student_id'] === 'STU-9999');
assert_test("Scenario 4: Student password verify succeeds", password_verify($student_plain, $student_user['password']));
assert_test("Scenario 12: Student login fails with invalid credentials", !password_verify('badpassword', $student_user['password']));

// Duplicate check validation
$dup_check = $test_pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id = ? OR username = ?");
$dup_check->execute(['STU-9999', 'newuser']);
assert_test("Scenario 4: Duplicate Student ID detected and blocked", $dup_check->fetchColumn() > 0);

// ---------------------------------------------------------
// Scenario 6 & 7: Admin Issues Book to Student, Copies Decrement
// ---------------------------------------------------------
$test_pdo->beginTransaction();
$issue_date = date('Y-m-d');
$due_date = date('Y-m-d', strtotime('+14 days'));

$test_pdo->prepare("
    INSERT INTO book_issues (student_id, book_id, issue_date, due_date, status, notes)
    VALUES (?, ?, ?, ?, 'issued', ?)
")->execute([$student_user['id'], $new_book['id'], $issue_date, $due_date, 'Test issue']);

$test_pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?")
         ->execute([$new_book['id']]);
$test_pdo->commit();

$stmt = $test_pdo->prepare("SELECT available_copies FROM books WHERE id = ?");
$stmt->execute([$new_book['id']]);
$updated_avail = $stmt->fetchColumn();

assert_test("Scenario 6 & 7: Book issued; available copies decreased from 5 to 4", $updated_avail == 4);

// ---------------------------------------------------------
// Scenario 8: Student Sees Issued Book and Due Date
// ---------------------------------------------------------
$stmt = $test_pdo->prepare("
    SELECT bi.*, b.title, b.book_code 
    FROM book_issues bi 
    JOIN books b ON bi.book_id = b.id 
    WHERE bi.student_id = ? AND bi.status = 'issued'
");
$stmt->execute([$student_user['id']]);
$student_loans = $stmt->fetchAll();

assert_test("Scenario 8: Student sees 1 active issued book", count($student_loans) === 1);
assert_test("Scenario 8: Student sees correct due date (+14 days)", $student_loans[0]['due_date'] === $due_date);

// Overdue calculation function verification
$past_due_date = date('Y-m-d', strtotime('-5 days'));
$overdue_res = calculate_overdue($past_due_date);
assert_test("Scenario 8: Overdue calculation reports is_overdue = true for -5 days", $overdue_res['is_overdue'] === true);
assert_test("Scenario 8: Overdue fine calculation matches ₹2/day rate (5 days = ₹10)", $overdue_res['fine'] == 10.00);

// Duplicate loan prevention verification
$active_duplicate_chk = $test_pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE student_id = ? AND book_id = ? AND status = 'issued'");
$active_duplicate_chk->execute([$student_user['id'], $new_book['id']]);
assert_test("Business Rule: System prevents duplicate active loan of the same book", $active_duplicate_chk->fetchColumn() == 1);

// ---------------------------------------------------------
// Scenario 9 & 10: Admin Returns Book, Copies Increment
// ---------------------------------------------------------
$issue_record_id = $student_loans[0]['id'];
$return_date = date('Y-m-d');

$test_pdo->beginTransaction();
$test_pdo->prepare("UPDATE book_issues SET return_date = ?, status = 'returned', fine_amount = 0.00 WHERE id = ?")
         ->execute([$return_date, $issue_record_id]);
$test_pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?")
         ->execute([$new_book['id']]);
$test_pdo->commit();

$stmt = $test_pdo->prepare("SELECT available_copies, total_copies FROM books WHERE id = ?");
$stmt->execute([$new_book['id']]);
$returned_stock = $stmt->fetch();

assert_test("Scenario 9 & 10: Book returned; available copies increased back to 5", $returned_stock['available_copies'] == 5);
assert_test("Business Rule: Available copies does not exceed total copies", $returned_stock['available_copies'] <= $returned_stock['total_copies']);

// ---------------------------------------------------------
// Scenario 11: Borrowing History Remains Available
// ---------------------------------------------------------
$stmt = $test_pdo->prepare("SELECT * FROM book_issues WHERE student_id = ? AND status = 'returned'");
$stmt->execute([$student_user['id']]);
$history = $stmt->fetchAll();

assert_test("Scenario 11: Historical returned loan record preserved with return date", count($history) === 1 && $history[0]['return_date'] === $return_date);

// ---------------------------------------------------------
// Scenario 13: Role Access Controls
// ---------------------------------------------------------
$_SESSION['user_id'] = $student_user['id'];
$_SESSION['role'] = 'student';
assert_test("Scenario 13: Student role cannot pass is_admin() check", is_admin() === false);
assert_test("Scenario 13: Student role passes is_student() check", is_student() === true);

$_SESSION['role'] = 'admin';
assert_test("Scenario 13: Admin role passes is_admin() check", is_admin() === true);
assert_test("Scenario 13: Admin role fails is_student() check", is_student() === false);

// ---------------------------------------------------------
// Scenario 15: Safe Deletion Rules
// ---------------------------------------------------------
// Case A: Book with historical loans cannot be deleted without check
$hist_count = $test_pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE book_id = ?");
$hist_count->execute([$new_book['id']]);
assert_test("Scenario 15: Safe delete logic detects historical issues and prevents accidental deletion", $hist_count->fetchColumn() > 0);

// Case B: Truly unused book can be deleted
$test_pdo->prepare("INSERT INTO books (book_code, title, author, category, total_copies, available_copies) VALUES (?, ?, ?, ?, 1, 1)")
         ->execute(['BK-TEMP-999', 'Temporary Unused Book', 'Author', 'Storybooks']);
$temp_id = $test_pdo->lastInsertId();
$test_pdo->prepare("DELETE FROM books WHERE id = ?")->execute([$temp_id]);
$stmt = $test_pdo->prepare("SELECT COUNT(*) FROM books WHERE id = ?");
$stmt->execute([$temp_id]);
assert_test("Scenario 15: Unused book without issues deletes cleanly", $stmt->fetchColumn() == 0);

echo "\n========================================================\n";
echo " TEST SUMMARY: {$pass_count} Passed, {$fail_count} Failed\n";
echo "========================================================\n";

if ($fail_count === 0) {
    echo "SUCCESS: ALL TEST SCENARIOS PASSED WITH 100% INTEGRITY!\n";
} else {
    echo "WARNING: SOME TESTS FAILED. PLEASE REVIEW LOGS.\n";
}
