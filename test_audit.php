<?php
// Simple audit logger test utility
// Visit: http://localhost/p2-local/test_audit.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/AuditLogger.php';

$logger = new AuditLogger();

$userEmail = 'test@example.com';
$userName  = 'Audit Test';
$details   = 'Manual test entry via test_audit.php';

$ok = $logger->log('SYSTEM_TEST', $userEmail, $userName, $details);

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Logger Test</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; padding: 24px; }
        code, pre { background: #f6f8fa; padding: 8px 12px; border-radius: 6px; }
        table { border-collapse: collapse; width: 100%; margin-top: 16px; }
        th, td { border: 1px solid #e5e7eb; padding: 8px; text-align: left; font-size: 14px; }
        th { background: #f9fafb; }
    </style>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />
    </head>
<body>
    <h1>Audit Logger Test</h1>
    <p>Insert status: <strong><?php echo $ok ? 'SUCCESS' : 'FAILED'; ?></strong></p>
    <p><a href="audit_logs.php">Open Audit Logs</a></p>

    <?php
    // --- Diagnostics: direct DB check using mysqli (same defaults as AuditLogger) ---
    $diag = [
        'connection' => 'not attempted',
        'table_exists' => 'unknown',
        'insert_result' => 'not attempted',
        'sql_error' => ''
    ];

    try {
        $db_server = 'localhost';
        $db_user   = 'root';
        $db_pass   = '';
        $db_name   = 'p2';

        $mysqli = @new mysqli($db_server, $db_user, $db_pass, $db_name);
        if ($mysqli && !$mysqli->connect_error) {
            $diag['connection'] = 'ok';
            $mysqli->set_charset('utf8mb4');

            $res = $mysqli->query("SHOW TABLES LIKE 'audit_log'");
            $diag['table_exists'] = ($res && $res->num_rows > 0) ? 'yes' : 'no';

            if ($diag['table_exists'] === 'yes') {
                $stmt = $mysqli->prepare("INSERT INTO audit_log (user_email, user_name, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $ip = '127.0.0.1';
                    $ua = 'test_audit.php';
                    $act = 'SYSTEM_TEST_DIAG';
                    $det = 'diagnostic insert';
                    $stmt->bind_param('ssssss', $userEmail, $userName, $act, $det, $ip, $ua);
                    if ($stmt->execute()) {
                        $diag['insert_result'] = 'ok (row id ' . $stmt->insert_id . ')';
                    } else {
                        $diag['insert_result'] = 'failed';
                        $diag['sql_error'] = $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $diag['insert_result'] = 'failed to prepare';
                    $diag['sql_error'] = $mysqli->error;
                }
            }
        } else {
            $diag['connection'] = 'failed';
            $diag['sql_error'] = $mysqli ? $mysqli->connect_error : 'mysqli init failed';
        }
        if ($mysqli) { $mysqli->close(); }
    } catch (Throwable $e) {
        $diag['sql_error'] = $e->getMessage();
    }

    echo '<h2>Diagnostics</h2>';
    echo '<pre>' . htmlspecialchars(json_encode($diag, JSON_PRETTY_PRINT)) . '</pre>';

    $recent = $logger->getAuditLogs(10, 0);
    if (empty($recent)) {
        echo '<p>No rows returned from audit_log.</p>';
    } else {
        echo '<table><thead><tr><th>ID</th><th>Timestamp</th><th>User</th><th>Email</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>';
        foreach ($recent as $row) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['id']) . '</td>';
            echo '<td>' . htmlspecialchars($row['timestamp']) . '</td>';
            echo '<td>' . htmlspecialchars($row['user_name']) . '</td>';
            echo '<td>' . htmlspecialchars($row['user_email']) . '</td>';
            echo '<td>' . htmlspecialchars($row['action']) . '</td>';
            echo '<td>' . htmlspecialchars(is_string($row['details']) ? $row['details'] : json_encode($row['details'])) . '</td>';
            echo '<td>' . htmlspecialchars($row['ip_address']) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }
    ?>
</body>
</html>


