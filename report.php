<?php
require_once 'config.php'; require_once 'functions.php';
$pageTitle='Load Assignment Report'; $page='report';
$sem=$_GET['semester']??CURRENT_SEMESTER;
$yr =$_GET['year']    ??ACADEMIC_YEAR;
$SEMS=['1st Semester','2nd Semester','Summer'];
$data=getReportData($sem,$yr);
$totalSections=array_sum(array_column($data,'subjects')==[]?[]:array_map(fn($d)=>count($d['subjects']),$data));
$overloads=array_filter($data,fn($d)=>$d['total_units']>POLICY_MAX_UNITS);
$manuals=0; foreach($data as $d) foreach($d['subjects'] as $s) if($s['is_manual_override']) $manuals++;
$gen=date('F d, Y h:i A');
require_once 'includes/header.php';
?>

<div class="sec-hd no-print">
  <div class="sec-hd-l">
    <h2>Load Assignment Report</h2>
    <p><?= e($sem) ?> · Academic Year <?= e($yr) ?></p>
  </div>
  <div class="sec-hd-r">
    <form method="GET" class="flex gap-2">
      <select name="semester" onchange="this.form.submit()" style="width:auto">
        <?php foreach($SEMS as $s) echo "<option".($s===$sem?' selected':'').">$s</option>"; ?>
      </select>
    </form>
    <a href="export.php?semester=<?= urlencode($sem) ?>&year=<?= urlencode($yr) ?>" class="btn btn-secondary">↓ CSV</a>
    <button onclick="printReport()" class="btn btn-primary">🖨 Print / PDF</button>
  </div>
</div>

<?php if(empty($data)): ?>
<div class="card">
  <div class="empty"><div class="ei">📄</div><h3>No assignments yet</h3>
    <p>Run <a href="assign.php">Auto-Assignment</a> first to generate the report.</p>
  </div>
</div>
<?php else: ?>

<div class="card" id="printable">

  <!-- Report header -->
  <div class="rpt-hd">
    <div class="flex aic gap-3">
      <div class="rpt-badge">GRC</div>
      <div><div class="rpt-school">Global Reciprocal Colleges</div>
           <div class="rpt-addr">Teacher Load Management System</div></div>
    </div>
    <div class="rpt-ttl" style="text-align:right">
      <h1>Load Assignment Report</h1>
      <p><?= e($sem) ?> · Academic Year <?= e($yr) ?></p>
      <p style="font-size:11px;color:var(--g300);margin-top:3px">Generated: <?= $gen ?></p>
    </div>
  </div>

  <!-- Summary strip -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);border-bottom:1px solid var(--g200)">
    <div style="text-align:center;padding:14px"><div style="font-size:26px;font-weight:700;font-family:var(--serif);color:var(--red)"><?= count($data) ?></div><div style="font-size:10px;color:var(--g400);text-transform:uppercase;letter-spacing:.4px">Teachers</div></div>
    <div style="text-align:center;padding:14px;border-left:1px solid var(--g200)"><div style="font-size:26px;font-weight:700;font-family:var(--serif);color:var(--blue)"><?= $totalSections ?></div><div style="font-size:10px;color:var(--g400);text-transform:uppercase;letter-spacing:.4px">Sections</div></div>
    <div style="text-align:center;padding:14px;border-left:1px solid var(--g200)"><div style="font-size:26px;font-weight:700;font-family:var(--serif);color:<?= count($overloads)>0?'var(--danger)':'var(--green)' ?>"><?= count($overloads) ?></div><div style="font-size:10px;color:var(--g400);text-transform:uppercase;letter-spacing:.4px">Overloaded</div></div>
    <div style="text-align:center;padding:14px;border-left:1px solid var(--g200)"><div style="font-size:26px;font-weight:700;font-family:var(--serif);color:var(--amber)"><?= $manuals ?></div><div style="font-size:10px;color:var(--g400);text-transform:uppercase;letter-spacing:.4px">Overrides</div></div>
  </div>

  <!-- Policy banner -->
  <div style="padding:9px 20px;background:var(--red-lt);border-bottom:1px solid var(--red-bdr);font-size:11.5px;color:var(--red)">
    Policy: Max load = <strong><?= POLICY_MAX_UNITS ?> units/semester</strong> · Overload threshold: <strong><?= POLICY_OVERLOAD ?> units</strong>
  </div>

  <!-- Per-teacher blocks -->
  <div style="padding:18px 20px">
  <?php foreach($data as $t):
    $over = $t['total_units']>POLICY_MAX_UNITS;
    $pct  = $t['max_units']>0 ? round($t['total_units']/$t['max_units']*100) : 0;
  ?>
  <div class="t-block" style="<?= $over?'border-color:var(--danger)':'' ?>">
    <div class="t-block-hd">
      <div>
        <div class="t-name">
          <?= e($t['full_name']) ?>
          <?php if($over): ?><span class="overload-tag">⚠ Overload +<?= $t['total_units']-POLICY_MAX_UNITS ?>u</span><?php endif; ?>
        </div>
        <div class="t-meta"><?= e($t['employee_id']) ?> · <?= e($t['department']) ?> · <?= e($t['position']) ?></div>
      </div>
      <div style="text-align:right">
        <div class="t-units" style="color:<?= $over?'var(--danger)':'var(--green)' ?>"><?= $t['total_units'] ?> / <?= $t['max_units'] ?>u</div>
        <div style="font-size:11px;color:var(--g400)"><?= count($t['subjects']) ?> section(s)</div>
        <div class="lb-track" style="width:100px;margin:5px 0 0 auto"><div class="lb-fill <?= $over?'over':($pct>=80?'warn':'') ?>" data-pct="<?= $pct ?>"></div></div>
      </div>
    </div>
    <table class="t-tbl">
      <thead><tr>
        <th>Code</th><th>Subject Name</th><th>Section</th>
        <th>Days</th><th>Time</th><th>Room</th>
        <th>Units</th><th>Method</th><th>Rationale Detail</th>
      </tr></thead>
      <tbody>
      <?php foreach($t['subjects'] as $s): ?>
      <tr>
        <td class="mono" style="color:var(--red)"><?= e($s['subject_code']) ?></td>
        <td style="font-weight:500"><?= e($s['subject_name']) ?></td>
        <td><span class="bdg bdg-gray"><?= e($s['section']) ?></span></td>
        <td><span class="bdg bdg-blue"><?= e($s['days']) ?></span></td>
        <td class="text-sm text-muted"><?= fmtTime($s['time_start']) ?>–<?= fmtTime($s['time_end']) ?></td>
        <td class="text-sm"><?= e($s['room']) ?></td>
        <td style="text-align:center;font-weight:600"><?= $s['units'] ?></td>
        <td>
          <?php if($s['is_manual_override']) echo '<span class="bdg bdg-amber">Override</span>';
          elseif($s['rationale']==='expertise_match') echo '<span class="bdg bdg-green">Expertise</span>';
          else echo '<span class="bdg bdg-blue">Availability</span>'; ?>
        </td>
        <td class="text-sm text-muted"><?= e($s['is_manual_override'] ? ($s['override_reason']??'—') : ($s['rationale_detail']??'—')) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr class="total-row">
        <td colspan="6" style="text-align:right;font-size:11.5px;color:var(--g500)">Total Load:</td>
        <td style="color:<?= $over?'var(--danger)':'inherit' ?>"><?= $t['total_units'] ?>u</td>
        <td colspan="2"></td>
      </tr></tfoot>
    </table>
  </div>
  <?php endforeach; ?>

  <!-- Signature block -->
  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:40px;margin-top:36px;padding-top:18px;border-top:1px solid var(--g200)">
    <?php foreach(['Prepared by','Reviewed by','Approved by'] as $role): ?>
    <div style="text-align:center">
      <div style="height:36px;border-bottom:1px solid var(--g400);margin-bottom:5px"></div>
      <div style="font-size:11.5px;font-weight:600"><?= $role ?></div>
      <div style="font-size:10.5px;color:var(--g500)">Program Chair / Registrar</div>
    </div>
    <?php endforeach; ?>
  </div>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
