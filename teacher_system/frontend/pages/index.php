<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_once __DIR__ . '/../../backend/includes/db.php';
$pdo = getConnection();

// Fetch all teachers with their department name
$stmt = $pdo->query("
    SELECT t.*, d.dept_name
    FROM teachers t
    LEFT JOIN departments d ON t.department_id = d.id
    ORDER BY t.created_at DESC
");
$teachers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Record System</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f0f2f5;
      color: #333;
    }

    /* --- TOP NAV --- */
    .navbar {
      background: #1a73e8;
      color: white;
      padding: 16px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .navbar h1 { font-size: 20px; font-weight: 600; }
    .navbar span { font-size: 14px; opacity: 0.85; }

    /* --- MAIN CONTAINER --- */
    .container { padding: 32px; max-width: 1200px; margin: 0 auto; }

    /* --- TOP BAR --- */
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
    }
    .top-bar h2 { font-size: 22px; color: #1a1a2e; }

    /* SIDEBAR + LAYOUT */
    .layout { display: flex; min-height: calc(100vh - 56px); }
    .sidebar {
      width: 220px;
      background: white;
      box-shadow: 1px 0 4px rgba(0,0,0,0.06);
      padding: 24px 0;
      flex-shrink: 0;
    }
    .sidebar-item {
      display: block;
      padding: 12px 24px;
      font-size: 14px;
      color: #555;
      text-decoration: none;
      border-left: 3px solid transparent;
      transition: all 0.2s;
    }
    .sidebar-item:hover { background: #f0f2f5; color: #1a73e8; }
    .sidebar-item.active {
      background: #e8f0fe;
      color: #1a73e8;
      border-left-color: #1a73e8;
      font-weight: 600;
    }
    .sidebar-label {
      font-size: 11px;
      font-weight: 700;
      color: #aaa;
      text-transform: uppercase;
      padding: 16px 24px 8px;
      letter-spacing: 0.5px;
    }

    /* --- BUTTONS --- */
    .btn {
      padding: 9px 18px;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      font-weight: 500;
    }
    .btn-primary  { background: #1a73e8; color: white; }
    .btn-warning  { background: #f9ab00; color: white; }
    .btn-danger   { background: #d93025; color: white; }
    .btn:hover    { opacity: 0.88; }

    /* --- STATS CARDS --- */
    .stats {
      display: flex;
      gap: 20px;
      margin-bottom: 28px;
    }
    .card {
      background: white;
      border-radius: 10px;
      padding: 20px 28px;
      flex: 1;
      box-shadow: 0 1px 4px rgba(0,0,0,0.08);
    }
    .card .number { font-size: 32px; font-weight: 700; color: #1a73e8; }
    .card .label  { font-size: 13px; color: #666; margin-top: 4px; }

    /* --- SEARCH BAR --- */
    .search-bar {
      margin-bottom: 16px;
    }
    .search-bar input {
      width: 100%;
      padding: 10px 16px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
    }
    .search-bar input:focus { border-color: #1a73e8; }

    /* --- TABLE --- */
    .table-wrap {
      background: white;
      border-radius: 10px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.08);
      overflow: hidden;
    }
    table { width: 100%; border-collapse: collapse; }
    thead { background: #1a73e8; color: white; }
    thead th { padding: 14px 16px; text-align: left; font-size: 13px; font-weight: 500; }
    tbody tr { border-bottom: 1px solid #f0f0f0; transition: background 0.15s; }
    tbody tr:hover { background: #f7f9ff; }
    tbody td { padding: 13px 16px; font-size: 14px; }

    /* --- STATUS BADGES --- */
    .badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    .badge-active   { background: #e6f4ea; color: #1e7e34; }
    .badge-inactive { background: #fce8e6; color: #c62828; }
    .badge-on_leave { background: #fff3e0; color: #e65100; }

    /* --- FLASH MESSAGES --- */
    .alert {
      padding: 12px 18px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
    }
    .alert-success { background: #e6f4ea; color: #1e7e34; border-left: 4px solid #34a853; }
    .alert-error   { background: #fce8e6; color: #c62828; border-left: 4px solid #d93025; }

    /* --- DELETE MODAL --- */
    .modal-overlay {
      display: none;
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.45);
      z-index: 999;
      align-items: center;
      justify-content: center;
    }
    .modal-overlay.active { display: flex; }
    .modal {
      background: white;
      border-radius: 12px;
      padding: 32px;
      max-width: 420px;
      width: 90%;
      text-align: center;
    }
    .modal h3 { font-size: 18px; margin-bottom: 10px; color: #1a1a2e; }
    .modal p  { font-size: 14px; color: #666; margin-bottom: 24px; }
    .modal-buttons { display: flex; gap: 12px; justify-content: center; }

    /* --- EMPTY STATE --- */
    .empty {
      text-align: center;
      padding: 48px;
      color: #999;
      font-size: 15px;
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
  <h1>📋 Teacher Record System</h1>
  <div style="display:flex; align-items:center; gap:20px;">
    <span style="font-size:14px; opacity:0.85;">
      👤 <?= htmlspecialchars($_SESSION['admin_name']) ?>
    </span>
    <a href="/teacher_system/backend/actions/logout.php" style="color:white; font-size:14px; text-decoration:none; background:rgba(255,255,255,0.2); padding:6px 14px; border-radius:6px;">
      Logout </a>
  </div>
</div>

  <!-- FLASH MESSAGES -->
  <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
      <?php
        $msg = $_GET['success'];
        if ($msg === 'added')   echo '✅ Teacher added successfully!';
        if ($msg === 'updated') echo '✅ Teacher updated successfully!';
        if ($msg === 'deleted') echo '✅ Teacher deleted successfully!';
      ?>
    </div>
  <?php endif; ?>

  <!-- TOP BAR -->
  <div class="top-bar">
  <h2>All Teachers</h2>
  <div style="display:flex; gap:10px;">
    <a href="/teacher_system/frontend/pages/export_pdf.php" class="btn" style="background:#34a853; color:white;">📄 Export PDF </a>
    <a href="/teacher_system/frontend/pages/add.php" class="btn btn-primary">+ Add New Teacher</a>
  </div>
</div> 

<div class="layout" style="display:flex; min-height:calc(100vh - 56px);">

  <!-- SIDEBAR -->
  <div style="width:220px; background:white; box-shadow:1px 0 4px rgba(0,0,0,0.06); padding:24px 0; flex-shrink:0;">
    <div style="font-size:11px; font-weight:700; color:#aaa; text-transform:uppercase; padding:16px 24px 8px; letter-spacing:0.5px;">Menu</div>
    <a href="/teacher_system/frontend/pages/dashboard.php" style="display:block; padding:12px 24px; font-size:14px; color:#555; text-decoration:none;">📊 Dashboard</a>
    <a href="/teacher_system/frontend/pages/index.php"     style="display:block; padding:12px 24px; font-size:14px; color:#1a73e8; background:#e8f0fe; border-left:3px solid #1a73e8; font-weight:600; text-decoration:none;">👨‍🏫 Teachers</a>
    <a href="/teacher_system/frontend/pages/add.php"       style="display:block; padding:12px 24px; font-size:14px; color:#555; text-decoration:none;">➕ Add Teacher</a>
    <div class="sidebar-label">Account</div>
    <a href="/teacher_system/backend/actions/logout.php"   style="display:block; padding:12px 24px; font-size:14px; color:#555; text-decoration:none;">🚪 Logout</a>
  </div>

  <!-- MAIN CONTENT -->
  <div style="flex:1; padding:32px; overflow-x:hidden;">
  
  <!-- STATS CARDS -->
  <div class="stats">
    <?php
      $total    = count($teachers);
      $active   = count(array_filter($teachers, fn($t) => $t['status'] === 'active'));
      $onLeave  = count(array_filter($teachers, fn($t) => $t['status'] === 'on_leave'));
      $inactive = count(array_filter($teachers, fn($t) => $t['status'] === 'inactive'));
    ?>
    <div class="card">
      <div class="number"><?= $total ?></div>
      <div class="label">Total Teachers</div>
    </div>
    <div class="card">
      <div class="number" style="color:#34a853"><?= $active ?></div>
      <div class="label">Active</div>
    </div>
    <div class="card">
      <div class="number" style="color:#e65100"><?= $onLeave ?></div>
      <div class="label">On Leave</div>
    </div>
    <div class="card">
      <div class="number" style="color:#d93025"><?= $inactive ?></div>
      <div class="label">Inactive</div>
    </div>
  </div>

  <!-- SEARCH -->
  <div class="search-bar">
    <input type="text" id="searchInput" placeholder="🔍 Search by name, subject or department...">
  </div>

  <!-- TABLE -->
  <div class="table-wrap">
    <?php if (empty($teachers)): ?>
      <div class="empty">No teachers found. <a href="add.php">Add one now →</a></div>
    <?php else: ?>
    <table id="teacherTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Subject</th>
          <th>Department</th>
          <th>Phone</th>
          <th>Hire Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($teachers as $i => $t): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></strong></td>
          <td><?= htmlspecialchars($t['subject']) ?></td>
          <td><?= htmlspecialchars($t['dept_name'] ?? 'N/A') ?></td>
          <td><?= htmlspecialchars($t['phone'] ?? '—') ?></td>
          <td><?= $t['hire_date'] ? date('M d, Y', strtotime($t['hire_date'])) : '—' ?></td>
          <td>
            <span class="badge badge-<?= $t['status'] ?>">
              <?= ucfirst(str_replace('_', ' ', $t['status'])) ?>
            </span>
          </td>
          <td>
            <a href="/teacher_system/frontend/pages/edit.php?id=<?= $t['id'] ?>" class="btn btn-warning">✏️ Edit</a>
            <button class="btn btn-danger"
              onclick="confirmDelete(<?= $t['id'] ?>, '<?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>')"> 🗑️ Delete </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>

<!-- DELETE CONFIRMATION MODAL -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <h3>Delete Teacher</h3>
    <p id="modalText">Are you sure you want to delete this teacher?</p>
    <div class="modal-buttons">
      <a id="confirmDeleteBtn" href="#" class="btn btn-danger">Yes, Delete</a>
      <button onclick="closeModal()" class="btn" style="background:#eee;color:#333">Cancel</button>
    </div>
  </div>
</div>
</div>
</div>

<script>
  // Live search
  document.getElementById('searchInput').addEventListener('keyup', function() {
    const val = this.value.toLowerCase();
    document.querySelectorAll('#teacherTable tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
    });
  });

  // Delete modal
  function confirmDelete(id, name) {
    document.getElementById('modalText').textContent ='Are you sure you want to delete "' + name + '"? This cannot be undone.';
    document.getElementById('confirmDeleteBtn').href ='/teacher_system/backend/actions/delete.php?id=' + id;
    document.getElementById('deleteModal').classList.add('active');
  }

  function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
  }
</script>

</body>
</html>
