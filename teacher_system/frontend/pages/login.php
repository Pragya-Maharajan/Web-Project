<?php
session_start();

if (isset($_SESSION['admin_id'])) { // If already logged in, go to dashboard
    header('Location:/../../frontend/pages/dashboard.php');
    exit;
}

require_once __DIR__ . '/../../backend/includes/db.php';
$pdo = getConnection();


$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_id']   = $user['id'];
            $_SESSION['admin_name'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Teacher Record System</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f0f2f5;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-wrap {
      width: 100%;
      max-width: 420px;
      padding: 24px;
    }
    .logo {
      text-align: center;
      margin-bottom: 32px;
    }
    .logo h1 { font-size: 24px; color: #1a1a2e; font-weight: 700; }
    .logo p  { font-size: 14px; color: #888; margin-top: 6px; }
    .card {
      background: white;
      border-radius: 14px;
      padding: 36px;
      box-shadow: 0 2px 16px rgba(0,0,0,0.08);
    }
    .card h2 { font-size: 18px; color: #1a1a2e; margin-bottom: 24px; }
    .form-group { margin-bottom: 18px; }
    label { font-size: 13px; font-weight: 600; color: #555; display: block; margin-bottom: 6px; }
    input {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s;
    }
    input:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
    .btn-login {
      width: 100%;
      padding: 12px;
      background: #1a73e8;
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 8px;
    }
    .btn-login:hover { background: #1558b0; }
    .error-box {
      background: #fce8e6;
      border-left: 4px solid #d93025;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 13px;
      color: #c62828;
    }
    .hint {
      text-align: center;
      margin-top: 20px;
      font-size: 12px;
      color: #aaa;
    }
  </style>
</head>
<body>
<div class="login-wrap">
  <div class="logo">
    <h1>📋 Teacher Record System</h1>
    <p>Admin Portal</p>
  </div>
  <div class="card">
    <h2>Sign In</h2>

    <?php if ($error): ?>
      <div class="error-box">❌ <?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter username" autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter password">
      </div>
      <button type="submit" class="btn-login">🔐 Login</button>
    </form>

    <p class="hint">Default: admin / admin@124</p>
  </div>
</div>
</body>
</html>
