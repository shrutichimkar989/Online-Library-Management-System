<?php
/**
 * Database Connection using PHP Data Objects (PDO)
 * Central database file for the school library system
 */

require_once __DIR__ . '/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // If the database has not been imported or MySQL is stopped, display a clean, friendly setup guide
    $error_msg = $e->getMessage();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Setup Required - <?php echo SCHOOL_SHORT_NAME; ?></title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #1e293b; margin: 0; padding: 40px 20px; }
            .setup-card { max-width: 650px; margin: 0 auto; background: #ffffff; border-radius: 8px; border: 1px solid #cbd5e1; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); padding: 30px; }
            h2 { color: #1e3a8a; margin-top: 0; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; }
            .badge { display: inline-block; background: #fee2e2; color: #b91c1c; padding: 4px 10px; border-radius: 4px; font-weight: 600; font-size: 13px; }
            .instructions { background: #f8fafc; border-left: 4px solid #0284c7; padding: 15px; margin: 20px 0; border-radius: 0 4px 4px 0; }
            ol { padding-left: 20px; line-height: 1.8; }
            code { background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-size: 14px; color: #0f172a; font-family: Consolas, monospace; }
            .btn { display: inline-block; background: #1e3a8a; color: #ffffff; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: 600; margin-top: 10px; }
            .btn:hover { background: #1d4ed8; }
        </style>
    </head>
    <body>
        <div class="setup-card">
            <span class="badge">Database Connection Error</span>
            <h2>School Library Database Setup</h2>
            <p>The system could not connect to the MySQL database <code><?php echo htmlspecialchars(DB_NAME); ?></code>.</p>
            
            <div class="instructions">
                <strong>Quick Steps to Fix (using XAMPP):</strong>
                <ol>
                    <li>Open the <strong>XAMPP Control Panel</strong>.</li>
                    <li>Ensure both <strong>Apache</strong> and <strong>MySQL</strong> modules are started (showing green).</li>
                    <li>Open your browser and navigate to: <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>
                    <li>Click on the <strong>Import</strong> tab at the top.</li>
                    <li>Select the file <code>database.sql</code> from this project folder.</li>
                    <li>Click <strong>Import / Go</strong> at the bottom. This creates the database and populates the sample data.</li>
                    <li>Once imported, click the button below to refresh this page.</li>
                </ol>
            </div>
            
            <p><small style="color: #64748b;">Technical error details: <?php echo htmlspecialchars($error_msg); ?></small></p>
            <a href="" class="btn">Retry Database Connection</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
