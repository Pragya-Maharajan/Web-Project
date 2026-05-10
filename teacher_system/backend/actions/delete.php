<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$pdo = getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    header('Location: /teacher_system/frontend/pages/index.php');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
$stmt->execute([$id]);

header('Location: /teacher_system/frontend/pages/index.php?success=deleted');
exit;
?>