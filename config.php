<?php
/**
 * Configuration Settings
 * The New English Primary and Secondary School, Hupari
 * Online Library Management System (SY IT Academic Project)
 */

// Prevent multiple inclusions
if (!defined('APP_INIT')) {
    define('APP_INIT', true);

    // Database Credentials for XAMPP default
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'school_library');
    define('DB_PORT', '3306');

    // School Information
    define('SCHOOL_NAME', 'The New English Primary and Secondary School, Hupari');
    define('SCHOOL_SHORT_NAME', 'TNEPSS Hupari');
    define('SCHOOL_LOCATION', 'Hupari, Taluka Hatkanangle, Dist. Kolhapur, Maharashtra - 416115');
    define('SCHOOL_EMAIL', 'library@newenglishschool.edu.in');
    define('SCHOOL_PHONE', '+91 230 2450000');
    define('LIBRARY_HOURS', 'Monday to Saturday: 8:30 AM to 5:00 PM (Closed on Sundays & Public Holidays)');

    // Library Operational Rules
    define('MAX_BOOKS_PER_STUDENT', 3);     // Maximum active books allowed per student
    define('DEFAULT_LOAN_DAYS', 14);        // Standard borrowing period (14 days)
    define('FINE_PER_DAY', 2.00);           // Proposed school overdue fine rule: Rs. 2/day

    // Application details
    define('APP_TITLE', 'Online Library Management System');
    define('APP_CREDITS', 'Developed by SY IT Students');

    // Start Session securely if not already started
    if (session_status() === PHP_SESSION_NONE) {
        if (PHP_SAPI === 'cli') {
            $cli_tmp = sys_get_temp_dir();
            if (is_writable($cli_tmp)) {
                @session_save_path($cli_tmp);
            }
        }
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        @session_start();
    }
}
