<?php
require_once __DIR__ . '/../../backend/includes/auth.php';
require_once __DIR__ . '/../../backend/includes/db.php';
$pdo = getConnection();

// Fetch all teachers with department
$stmt = $pdo->query("
    SELECT t.*, d.dept_name
    FROM teachers t
    LEFT JOIN departments d ON t.department_id = d.id
    ORDER BY t.first_name ASC
");
$teachers = $stmt->fetchAll();

// Stats
$total    = count($teachers);
$active   = count(array_filter($teachers, fn($t) => $t['status'] === 'active'));
$onLeave  = count(array_filter($teachers, fn($t) => $t['status'] === 'on_leave'));
$inactive = count(array_filter($teachers, fn($t) => $t['status'] === 'inactive'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Teacher Records — Export</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f0f2f5;
      color: #333;
    }

    /* TOOLBAR — only visible on screen, hidden when printing */
    .toolbar {
      background: #1a73e8;
      color: white;
      padding: 14px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .toolbar h1 { font-size: 18px; font-weight: 600; }
    .toolbar-btns { display: flex; gap: 12px; }
    .btn {
      padding: 8px 18px;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn-white  { background: white; color: #1a73e8; }
    .btn-outline { background: transparent; color: white; border: 1px solid rgba(255,255,255,0.5); }
    .btn:hover  { opacity: 0.88; }

    /* PAGE WRAPPER */
    .page {
      max-width: 900px;
      margin: 32px auto;
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 16px rgba(0,0,0,0.08);
      overflow: hidden;
    }

    /* HEADER */
    .report-header {
      background: #1a73e8;
      color: white;
      padding: 32px 40px;
    }
    .report-header h2 { font-size: 24px; font-weight: 700; }
    .report-header p  { font-size: 13px; opacity: 0.85; margin-top: 6px; }
    .report-header .meta {
      display: flex;
      gap: 32px;
      margin-top: 20px;
    }
    .report-header .meta-item .val {
      font-size: 26px;
      font-weight: 700;
      line-height: 1;
    }
    .report-header .meta-item .lbl {
      font-size: 12px;
      opacity: 0.8;
      margin-top: 3px;
    }

    /* TABLE */
    .table-wrap { padding: 32px 40px; }
    .table-wrap h3 {
      font-size: 15px;
      font-weight: 600;
      color: #1a1a2e;
      margin-bottom: 16px;
    }

    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    thead tr { background: #1a73e8; color: white; }
    thead th { padding: 10px 12px; text-align: left; font-weight: 500; }
    tbody tr { border-bottom: 1px solid #f0f0f0; }
    tbody tr:nth-child(even) { background: #f8f9ff; }
    tbody tr:hover { background: #eef2ff; }
    tbody td { padding: 10px 12px; }

    /* BADGES */
    .badge {
      padding: 3px 8px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }
    .badge-active   { background: #e6f4ea; color: #1e7e34; }
    .badge-inactive { background: #fce8e6; color: #c62828; }
    .badge-on_leave { background: #fff3e0; color: #e65100; }

    /* FOOTER */
    .report-footer {
      padding: 20px 40px;
      border-top: 1px solid #f0f0f0;
      display: flex;
      justify-content: space-between;
      font-size: 12px;
      color: #aaa;
    }

    /* ===================== */
    /* PRINT STYLES          */
    /* ===================== */
    @media print {
      body { background: white; }

      .toolbar { display: none !important; }

      .page {
        margin: 0;
        border-radius: 0;
        box-shadow: none;
        max-width: 100%;
      }

      .report-header {
        background: #1a73e8 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      thead tr {
        background: #1a73e8 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      tbody tr:nth-child(even) {
        background: #f8f9ff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      .badge {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      /* Avoid page breaks inside rows */
      tr { page-break-inside: avoid; }
    }
  </style>
</head>
<body>

<!-- TOOLBAR -->
<div class="toolbar">
  <h1>📄 Export Teacher Records</h1>
  <div class="toolbar-btns">
    <a href="/teacher_system/frontend/pages/index.php" class="btn btn-outline">← Back to List</a>
    <button onclick="window.print()" class="btn btn-white">🖨️ Print / Save as PDF</button>
  </div>
</div>

<!-- REPORT PAGE -->
<div class="page">

  <!-- REPORT HEADER -->
  <div class="report-header">
    <h2>📋 Teacher Records Report</h2>
    <p>Generated on: <?= date('F d, Y — h:i A') ?></p>
    <div class="meta">
      <div class="meta-item">
        <div class="val"><?= $total ?></div>
        <div class="lbl">Total Teachers</div>
      </div>
      <div class="meta-item">
        <div class="val"><?= $active ?></div>
        <div class="lbl">Active</div>
      </div>
      <div class="meta-item">
        <div class="val"><?= $onLeave ?></div>
        <div class="lbl">On Leave</div>
      </div>
      <div class="meta-item">
        <div class="val"><?= $inactive ?></div>
        <div class="lbl">Inactive</div>
      </div>
    </div>
  </div>

  <!-- TABLE -->
  <div class="table-wrap">
    <h3>All Teachers</h3>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Full Name</th>
          <th>Subject</th>
          <th>Department</th>
          <th>Phone</th>
          <th>Hire Date</th>
          <th>Status</th>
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
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- FOOTER -->
  <div class="report-footer">
    <span>Teacher Record System — Admin Report</span>
    <span>Total: <?= $total ?> teachers</span>
  </div>

</div>

</body>
</html>