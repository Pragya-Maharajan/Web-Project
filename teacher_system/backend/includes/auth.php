<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: /teacher_system/frontend/pages/login.php');
    exit;
}
?>

