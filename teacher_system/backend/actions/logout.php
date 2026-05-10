<?php
session_start();
session_destroy();
header('Location: /teacher_system/frontend/pages/login.php?logged_out=1');
exit;
?>