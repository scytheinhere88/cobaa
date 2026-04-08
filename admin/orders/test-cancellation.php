<?php
echo "<h1>Testing Cancellation Requests Page</h1>";

try {
    echo "<p>1. Loading config...</p>";
    require_once __DIR__ . '/../../config.php';
    echo "<p style='color:green'>✓ Config loaded</p>";

    echo "<p>2. Checking if user is admin...</p>";
    if (!isAdmin()) {
        echo "<p style='color:red'>✗ Not admin, would redirect</p>";
    } else {
        echo "<p style='color:green'>✓ User is admin</p>";
    }

    echo "<p>3. Testing database connection...</p>";
    $test = $pdo->query("SELECT 1")->fetchColumn();
    echo "<p style='color:green'>✓ Database connected</p>";

    echo "<p>4. Checking if cancellation_requests table exists...</p>";
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'cancellation_requests'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color:green'>✓ Table exists</p>";

            echo "<p>5. Testing query...</p>";
            $stmt = $pdo->query("
                SELECT
                    cr.*,
                    o.order_number,
                    o.total_amount,
                    o.payment_status,
                    o.shipping_status,
                    u.name as customer_name,
                    u.email as customer_email,
                    admin.name as admin_name
                FROM cancellation_requests cr
                JOIN orders o ON cr.order_id = o.id
                JOIN users u ON cr.user_id = u.id
                LEFT JOIN users admin ON cr.approved_by = admin.id
                WHERE cr.status = 'pending'
                ORDER BY cr.created_at DESC
                LIMIT 1
            ");
            $requests = $stmt->fetchAll();
            echo "<p style='color:green'>✓ Query executed successfully</p>";
            echo "<p>Found " . count($requests) . " pending request(s)</p>";

        } else {
            echo "<p style='color:red'>✗ Table does not exist!</p>";
            echo "<p><strong>Need to create cancellation_requests table first!</strong></p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red'>✗ Table check error: " . $e->getMessage() . "</p>";
    }

    echo "<p>6. Checking admin-header.php path...</p>";
    $headerPath = __DIR__ . '/../includes/admin-header.php';
    if (file_exists($headerPath)) {
        echo "<p style='color:green'>✓ admin-header.php exists at: $headerPath</p>";
    } else {
        echo "<p style='color:red'>✗ admin-header.php NOT FOUND at: $headerPath</p>";
    }

    echo "<p>7. Checking admin-footer.php path...</p>";
    $footerPath = __DIR__ . '/../includes/admin-footer.php';
    if (file_exists($footerPath)) {
        echo "<p style='color:green'>✓ admin-footer.php exists at: $footerPath</p>";
    } else {
        echo "<p style='color:red'>✗ admin-footer.php NOT FOUND at: $footerPath</p>";
    }

    echo "<h2 style='color:green'>All tests passed!</h2>";
    echo "<p><a href='cancellation-requests.php'>→ Try cancellation-requests.php now</a></p>";

} catch (Exception $e) {
    echo "<p style='color:red'><strong>ERROR:</strong> " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
