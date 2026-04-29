<?php
require_once 'config.php'; require_once 'functions.php';
$pageTitle='Dashboard'; $page='dashboard';
require_once 'includes/header.php';
$sem=CURRENT_SEMESTER; $yr=ACADEMIC_YEAR;
$stats=getStats($sem,$yr);
$unassigned=$stats['schedules']-$stats['assigned'];

// Workflow state
$step = 1;
if($stats['teachers']>0) $step=2;
if($stats['schedules']>0) $step=3;
if($stats['assigned']>0) $step=4;

// Recent assignments
$recent=db()->prepare("SELECT t.full_name,sub.subject_name,sc.section,sc.days,sub.units,a.rationale
    FROM assignments a JOIN teachers t ON a.teacher_id=t.id
    JOIN schedules sc ON a.schedule_id=sc.id JOIN subjects sub ON sc.subject_id=sub.id
    WHERE a.status='active' AND sc.semester=? AND sc.academic_year=?
    ORDER BY a.created_at DESC LIMIT 6");
$recent->execute([$sem,$yr]);$recs=$recent->fetchAll();
?>

<div class="sec-hd">
  <div class="sec-hd-l">
    <h2>Dashboard</h2>
    <p>Overview for <?= e($sem) ?> · <?= e($yr) ?></p>
  </div>
  <div class="sec-hd-r">
    <a href="assign.php" class="btn btn-primary">▶ Auto-Assign Now</a>
  </div>
</div>

<!-- Workflow progress -->
<div class="card mb-3">
  <div class="card-bd">
    <div class="steps-row">
      <div class="step-item <?= $step>=2?'done':($step==1?'active':'') ?>">
        <div class="step-circle"><?= $step>=2?'✓':'1' ?></div>
        <span class="step-label">Import Teachers</span>
        <div class="step-line"></div>
      </div>
      <div class="step-item <?= $step>=3?'done':($step==2?'active':'') ?>">
        <div class="step-circle"><?= $step>=3?'✓':'2' ?></div>
        <span class="step-label">Import Subjects</span>
        <div class="step-line"></div>
      </div>
      <div class="step-item <?= $step>=4?'done':($step==3?'active':'') ?>">
        <div class="step-circle"><?= $step>=4?'✓':'3' ?></div>
        <span class="step-label">Auto-Assign</span>
        <div class="step-line"></div>
      </div>
      <div class="step-item <?= $step>=4?'done':'' ?>">
        <div class="step-circle"><?= $step>=4?'✓':'4' ?></div>
        <span class="step-label">View Report</span>
      </div>
    </div>
    <?php
    $nextMsg = '';
    if($step==1) $nextMsg = '→ <a href="import.php#teachers">Start by importing your teacher roster CSV</a>';
    elseif($step==2) $nextMsg = '→ <a href="import.php#subjects">Now import your subjects & schedules CSV</a>';
    elseif($step==3) $nextMsg = '→ <a href="assign.php">Ready! Click Auto-Assign to generate the schedule</a>';
    else $nextMsg = '→ <a href="report.php">View and export the complete Load Assignment Report</a>';
    ?>
    <p style="font-size:12.5px;color:var(--g500);margin-top:14px;padding-top:12px;border-top:1px solid var(--g100)"><?= $nextMsg ?></p>
  </div>
</div>

<!-- Stats -->
<div class="stats">
  <div class="stat red"><div class="stat-lbl">Active Teachers</div><div class="stat-val"><?= $stats['teachers'] ?></div><div class="stat-meta">In the roster</div></div>
  <div class="stat blue"><div class="stat-lbl">Subjects</div><div class="stat-val"><?= $stats['subjects'] ?></div><div class="stat-meta">In catalog</div></div>
  <div class="stat"><div class="stat-lbl">Sections</div><div class="stat-val"><?= $stats['schedules'] ?></div><div class="stat-meta">For <?= e($sem) ?></div></div>
  <div class="stat <?= $stats['assigned']>0?'green':'' ?>"><div class="stat-lbl">Assigned</div><div class="stat-val"><?= $stats['assigned'] ?></div><div class="stat-meta"><?= $unassigned ?> unassigned</div></div>
  <div class="stat <?= $stats['overloaded']>0?'amber':'' ?>"><div class="stat-lbl">Overloaded</div><div class="stat-val"><?= $stats['overloaded'] ?></div><div class="stat-meta">> <?= POLICY_MAX_UNITS ?> units</div></div>
</div>

<div class="grid-2">
  <!-- Recent -->
  <div class="card">
    <div class="card-hd"><div class="card-title">Recent Assignments</div><a href="report.php" class="btn btn-secondary btn-sm">Full Report</a></div>
    <?php if(empty($recs)): ?>
    <div class="empty"><div class="ei">📋</div><h3>No assignments yet</h3><p>Run auto-assign to generate the schedule.</p></div>
    <?php else: ?>
    <div class="tbl-wrap"><table>
      <thead><tr><th>Teacher</th><th>Subject</th><th>Section</th><th>Units</th><th>Match</th></tr></thead>
      <tbody>
      <?php foreach($recs as $r): ?>
      <tr>
        <td style="font-weight:500"><?= e($r['full_name']) ?></td>
        <td><?= e($r['subject_name']) ?></td>
        <td><span class="bdg bdg-gray"><?= e($r['section']) ?></span></td>
        <td><span class="bdg bdg-blue"><?= $r['units'] ?>u</span></td>
        <td><?php if($r['rationale']==='expertise_match'): ?><span class="bdg bdg-green">Expertise</span>
            <?php elseif($r['rationale']==='manual_override'): ?><span class="bdg bdg-amber">Override</span>
            <?php else: ?><span class="bdg bdg-gray">Avail.</span><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <!-- Quick actions -->
  <div style="display:flex;flex-direction:column;gap:14px">
    <?php
    $qa=[
      ['import.php#teachers','📥','Import Teachers CSV','Upload your faculty roster'],
      ['import.php#subjects','📦','Import Subjects & Schedules','Upload the subject catalog with schedule slots'],
      ['assign.php','⚡','Run Auto-Assignment','One click — schedule generated in seconds'],
      ['report.php','📄','Load Assignment Report','View, print, or export to CSV'],
    ];
    foreach($qa as [$url,$icon,$title,$desc]):
    ?>
    <a href="<?= $url ?>" class="card flex aic gap-2" style="padding:16px 18px">
      <span style="font-size:22px;flex-shrink:0"><?= $icon ?></span>
      <div>
        <div style="font-size:13.5px;font-weight:600;color:var(--g900)"><?= $title ?></div>
        <div style="font-size:12px;color:var(--g400);margin-top:2px"><?= $desc ?></div>
      </div>
      <svg style="margin-left:auto;flex-shrink:0;color:var(--g300)" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
