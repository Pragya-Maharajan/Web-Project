<?php
require_once 'includes/db.php';

$pdo = getConnection();

if ($pdo) {
    echo "✅ Database connected successfully!";
} else {
    echo "❌ Connection failed.";
}
?>
