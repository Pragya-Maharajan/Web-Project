<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_once __DIR__ . '/../../backend/includes/db.php';
$pdo = getConnection();

$departments = $pdo->query("SELECT * FROM departments ORDER BY dept_name")->fetchAll();

$errors = [];

// Get teacher ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch existing teacher data
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

// If teacher not found, redirect
if (!$teacher) {
    header('Location: index.php');
    exit;
}

// Pre-fill variables with existing data
$first_name    = $teacher['first_name'];
$last_name     = $teacher['last_name'];
$email         = $teacher['email'];
$phone         = $teacher['phone'];
$subject       = $teacher['subject'];
$department_id = $teacher['department_id'];
$hire_date     = $teacher['hire_date'];
$status        = $teacher['status'];
$address       = $teacher['address'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name    = trim(htmlspecialchars($_POST['first_name']));
    $last_name     = trim(htmlspecialchars($_POST['last_name']));
    $email         = trim(htmlspecialchars($_POST['email']));
    $phone         = trim(htmlspecialchars($_POST['phone']));
    $subject       = trim(htmlspecialchars($_POST['subject']));
    $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
    $hire_date     = !empty($_POST['hire_date']) ? $_POST['hire_date'] : null;
    $status        = $_POST['status'];
    $address       = trim(htmlspecialchars($_POST['address']));

    // Validation
    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name))  $errors[] = 'Last name is required.';
    if (empty($email))      $errors[] = 'Email is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (empty($subject))    $errors[] = 'Subject is required.';

    // Check duplicate email but ignore current teacher's own email
    $check = $pdo->prepare("SELECT id FROM teachers WHERE email = ? AND id != ?");
    $check->execute([$email, $id]);
    if ($check->fetch()) $errors[] = 'This email is already used by another teacher.';

    // Update if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE teachers
            SET first_name = ?, last_name = ?, email = ?, phone = ?,
                subject = ?, department_id = ?, hire_date = ?, status = ?, address = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $first_name, $last_name, $email, $phone,
            $subject, $department_id, $hire_date, $status, $address,
            $id
        ]);

        header('Location: Location: /teacher_system/frontend/pages/index.php?success=updated');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Teacher</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; color: #333; }
    .navbar { background: #1a73e8; color: white; padding: 16px 32px; display: flex; justify-content: space-between; align-items: center; }
    .navbar h1 { font-size: 20px; font-weight: 600; }
    .navbar a { color: white; text-decoration: none; font-size: 14px; opacity: 0.85; }
    .navbar a:hover { opacity: 1; }
    .container { max-width: 720px; margin: 40px auto; padding: 0 24px; }
    .form-card { background: white; border-radius: 12px; padding: 36px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    .form-card h2 { font-size: 20px; margin-bottom: 28px; color: #1a1a2e; border-bottom: 2px solid #f0f2f5; padding-bottom: 14px; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group.full { grid-column: 1 / -1; }
    label { font-size: 13px; font-weight: 600; color: #555; }
    label .required { color: #d93025; margin-left: 2px; }
    input, select, textarea { padding: 10px 14px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; font-family: inherit; outline: none; transition: border-color 0.2s; width: 100%; }
    input:focus, select:focus, textarea:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
    textarea { resize: vertical; min-height: 90px; }
    .btn { padding: 11px 24px; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
    .btn-primary { background: #1a73e8; color: white; }
    .btn-secondary { background: #eee; color: #333; }
    .btn:hover { opacity: 0.88; }
    .form-actions { display: flex; gap: 12px; margin-top: 28px; padding-top: 20px; border-top: 2px solid #f0f2f5; }
    .error-box { background: #fce8e6; border-left: 4px solid #d93025; padding: 14px 18px; border-radius: 8px; margin-bottom: 24px; }
    .error-box p { font-size: 13px; color: #c62828; margin-bottom: 4px; }
    .error-box p:last-child { margin-bottom: 0; }
    .info-bar { background: #e8f0fe; border-left: 4px solid #1a73e8; padding: 12px 18px; border-radius: 8px; margin-bottom: 24px; font-size: 13px; color: #1a73e8; }
    @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }
  </style>
</head>
<body>

<div class="navbar">
  <h1>📋 Teacher Record System</h1>
  <div style="display:flex; align-items:center; gap:20px;">
    <span style="font-size:14px; opacity:0.85;">
      👤 <?= htmlspecialchars($_SESSION['admin_name']) ?>
    </span>
    <a href="/teacher_system/frontend/pages/index.php">← Back to List</a>
    <a href="/teacher_system/backend/actions/logout.php" style="color:white; font-size:14px; text-decoration:none; background:rgba(255,255,255,0.2); padding:6px 14px; border-radius:6px;">
      Logout
    </a>
  </div>
</div>

<div class="container">
  <div class="form-card">
    <h2>✏️ Edit Teacher</h2>

    <!-- Info bar showing which teacher is being edited -->
    <div class="info-bar">
      Editing: <strong><?= htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) ?></strong>
    </div>

    <!-- Errors -->
    <?php if (!empty($errors)): ?>
      <div class="error-box">
        <?php foreach ($errors as $e): ?>
          <p>❌ <?= $e ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">

      <div class="form-row">
        <div class="form-group">
          <label>First Name <span class="required">*</span></label>
          <input type="text" name="first_name" value="<?= htmlspecialchars($first_name) ?>" placeholder="e.g. Jane">
        </div>
        <div class="form-group">
          <label>Last Name <span class="required">*</span></label>
          <input type="text" name="last_name" value="<?= htmlspecialchars($last_name) ?>" placeholder="e.g. Doe">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Email <span class="required">*</span></label>
          <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="e.g. jane@school.edu">
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="text" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="e.g. 9800000001">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Subject <span class="required">*</span></label>
          <input type="text" name="subject" value="<?= htmlspecialchars($subject) ?>" placeholder="e.g. Algebra">
        </div>
        <div class="form-group">
          <label>Department</label>
          <select name="department_id">
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= $department_id == $d['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($d['dept_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Hire Date</label>
          <input type="date" name="hire_date" value="<?= htmlspecialchars($hire_date) ?>">
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <option value="active"   <?= $status === 'active'   ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="on_leave" <?= $status === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group full">
          <label>Address</label>
          <textarea name="address" placeholder="e.g. Kathmandu, Nepal"><?= htmlspecialchars($address) ?></textarea>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">💾 Update Teacher</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
      </div>

    </form>
  </div>
</div>

</body>
</html>