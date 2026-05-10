<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_once __DIR__ . '/../../backend/includes/db.php';
$pdo = getConnection();

// --- Fetch stats ---
$totalTeachers  = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalDepts     = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$activeTeachers = $pdo->query("SELECT COUNT(*) FROM teachers WHERE status = 'active'")->fetchColumn();
$onLeave        = $pdo->query("SELECT COUNT(*) FROM teachers WHERE status = 'on_leave'")->fetchColumn();
$inactive       = $pdo->query("SELECT COUNT(*) FROM teachers WHERE status = 'inactive'")->fetchColumn();

// --- Teachers per department ---
$deptData = $pdo->query("
    SELECT d.dept_name, COUNT(t.id) as total
    FROM departments d
    LEFT JOIN teachers t ON t.department_id = d.id
    GROUP BY d.id, d.dept_name
    ORDER BY total DESC
")->fetchAll();

// --- Teachers per status ---
$statusData = [
    'Active'   => (int)$activeTeachers,
    'On Leave' => (int)$onLeave,
    'Inactive' => (int)$inactive,
];

// --- Recently added teachers ---
$recent = $pdo->query("
    SELECT t.first_name, t.last_name, t.subject, t.status, t.created_at, d.dept_name
    FROM teachers t
    LEFT JOIN departments d ON t.department_id = d.id
    ORDER BY t.created_at DESC
    LIMIT 5
")->fetchAll();

// Prepare chart data for JS
$deptLabels = json_encode(array_column($deptData, 'dept_name'));
$deptCounts = json_encode(array_column($deptData, 'total'));
$statusLabels = json_encode(array_keys($statusData));
$statusCounts = json_encode(array_values($statusData));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Teacher Record System</title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; color: #333; }

    /* NAVBAR */
    .navbar {
      background: #1a73e8;
      color: white;
      padding: 16px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .navbar h1 { font-size: 20px; font-weight: 600; }
    .navbar-right { display: flex; align-items: center; gap: 20px; }
    .navbar a { color: white; text-decoration: none; font-size: 14px; opacity: 0.85; }
    .navbar a:hover { opacity: 1; }
    .logout-btn {
      background: rgba(255,255,255,0.2);
      padding: 6px 14px;
      border-radius: 6px;
    }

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

    /* MAIN CONTENT */
    .main { flex: 1; padding: 32px; overflow-x: hidden; }
    .page-title { font-size: 22px; font-weight: 700; color: #1a1a2e; margin-bottom: 24px; }

    /* STAT CARDS */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      margin-bottom: 28px;
    }
    .stat-card {
      background: white;
      border-radius: 12px;
      padding: 22px 24px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.07);
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .stat-icon {
      width: 52px;
      height: 52px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      flex-shrink: 0;
    }
    .stat-info .number { font-size: 28px; font-weight: 700; line-height: 1; }
    .stat-info .label  { font-size: 13px; color: #888; margin-top: 4px; }

    /* CHARTS GRID */
    .charts-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
      margin-bottom: 28px;
    }
    .chart-card {
      background: white;
      border-radius: 12px;
      padding: 24px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.07);
    }
    .chart-card h3 {
      font-size: 15px;
      font-weight: 600;
      color: #1a1a2e;
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 1px solid #f0f0f0;
    }
    .chart-wrap { position: relative; height: 260px; }

    /* RECENT TABLE */
    .recent-card {
      background: white;
      border-radius: 12px;
      padding: 24px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.07);
    }
    .recent-card h3 {
      font-size: 15px;
      font-weight: 600;
      color: #1a1a2e;
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 1px solid #f0f0f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .recent-card h3 a {
      font-size: 13px;
      color: #1a73e8;
      text-decoration: none;
      font-weight: 500;
    }
    table { width: 100%; border-collapse: collapse; }
    thead th {
      background: #f8f9fa;
      padding: 10px 14px;
      text-align: left;
      font-size: 12px;
      font-weight: 600;
      color: #888;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
    tbody tr { border-bottom: 1px solid #f5f5f5; }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: #fafafa; }
    tbody td { padding: 12px 14px; font-size: 14px; }

    /* BADGES */
    .badge {
      padding: 3px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }
    .badge-active   { background: #e6f4ea; color: #1e7e34; }
    .badge-inactive { background: #fce8e6; color: #c62828; }
    .badge-on_leave { background: #fff3e0; color: #e65100; }

    @media (max-width: 900px) {
      .stats-grid  { grid-template-columns: 1fr 1fr; }
      .charts-grid { grid-template-columns: 1fr; }
      .sidebar     { display: none; }
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
  <h1>📋 Teacher Record System</h1>
  <div class="navbar-right">
    <span style="font-size:14px; opacity:0.85;">👤 <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
    <a href="/teacher_system/backend/actions/logout.php" class="logout-btn">Logout</a>
  </div>
</div>

<div class="layout">

  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-label">Menu</div>
    <a href="/teacher_system/frontend/pages/dashboard.php" class="sidebar-item active">📊 Dashboard</a>
    <a href="/teacher_system/frontend/pages/index.php"     class="sidebar-item">👨‍🏫 Teachers</a>
    <a href="/teacher_system/frontend/pages/add.php"       class="sidebar-item">➕ Add Teacher</a>
    <div class="sidebar-label">Account</div>
    <a href="/teacher_system/backend/actions/logout.php"   class="sidebar-item">🚪 Logout</a>
  </div>

  <!-- MAIN -->
  <div class="main">
    <div class="page-title">📊 Dashboard</div>

    <!-- STAT CARDS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:#e8f0fe">👨‍🏫</div>
        <div class="stat-info">
          <div class="number" style="color:#1a73e8"><?= $totalTeachers ?></div>
          <div class="label">Total Teachers</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#e6f4ea">✅</div>
        <div class="stat-info">
          <div class="number" style="color:#34a853"><?= $activeTeachers ?></div>
          <div class="label">Active</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fff3e0">🏖️</div>
        <div class="stat-info">
          <div class="number" style="color:#e65100"><?= $onLeave ?></div>
          <div class="label">On Leave</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#f0f0f0">🏢</div>
        <div class="stat-info">
          <div class="number" style="color:#555"><?= $totalDepts ?></div>
          <div class="label">Departments</div>
        </div>
      </div>
    </div>

    <!-- CHARTS -->
    <div class="charts-grid">

      <!-- Bar Chart — Teachers per Department -->
      <div class="chart-card">
        <h3>👨‍🏫 Teachers per Department</h3>
        <div class="chart-wrap">
          <canvas id="deptChart"></canvas>
        </div>
      </div>

      <!-- Doughnut Chart — Teacher Status -->
      <div class="chart-card">
        <h3>📋 Teachers by Status</h3>
        <div class="chart-wrap">
          <canvas id="statusChart"></canvas>
        </div>
      </div>

    </div>

    <!-- RECENT TEACHERS -->
    <div class="recent-card">
      <h3>
        🕐 Recently Added Teachers
        <a href="/teacher_system/frontend/pages/index.php">View All →</a>
      </h3>
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Subject</th>
            <th>Department</th>
            <th>Status</th>
            <th>Added On</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $r): ?>
          <tr>
            <td><strong><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong></td>
            <td><?= htmlspecialchars($r['subject']) ?></td>
            <td><?= htmlspecialchars($r['dept_name'] ?? 'N/A') ?></td>
            <td>
              <span class="badge badge-<?= $r['status'] ?>">
                <?= ucfirst(str_replace('_', ' ', $r['status'])) ?>
              </span>
            </td>
            <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script>
  // Bar Chart — Teachers per Department
  new Chart(document.getElementById('deptChart'), {
    type: 'bar',
    data: {
      labels: <?= $deptLabels ?>,
      datasets: [{
        label: 'Teachers',
        data: <?= $deptCounts ?>,
        backgroundColor: [
          '#4285f4','#34a853','#fbbc04','#ea4335',
          '#ab47bc','#00acc1','#ff7043','#8d6e63'
        ],
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 },
          grid: { color: '#f0f0f0' }
        },
        x: { grid: { display: false } }
      }
    }
  });

  // Doughnut Chart — Teacher Status
  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
      labels: <?= $statusLabels ?>,
      datasets: [{
        data: <?= $statusCounts ?>,
        backgroundColor: ['#34a853', '#ff7043', '#ea4335'],
        borderWidth: 0,
        hoverOffset: 8,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { padding: 20, font: { size: 13 } }
        }
      },
      cutout: '65%',
    }
  });
</script>

</body>
</html>