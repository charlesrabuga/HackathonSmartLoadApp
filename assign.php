<?php
require_once 'config.php'; require_once 'functions.php';
$pageTitle='Auto-Assignment'; $page='assign';

$sem=$_GET['semester']??CURRENT_SEMESTER;
$yr =$_GET['year']    ??ACADEMIC_YEAR;
$result=null;

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    if(($_POST['action']??'')==='assign'){
        $sem=trim($_POST['semester']);
        $yr =trim($_POST['year']);
        $uid=(int)(currentUser()['id']??1);
        $result=runAutoAssign($sem,$yr,$uid);
        flash('success',
            "Assignment complete — ".count($result['assigned'])." expertise matches, ".
            count($result['partial'])." availability matches, ".
            count($result['unassigned'])." unassigned.");
    }
}

$stats   = getStats($sem,$yr);
$unassigned = $stats['schedules']-$stats['assigned'];
$SEMS = ['1st Semester','2nd Semester','Summer'];
require_once 'includes/header.php';
?>

<!-- Semester selector -->
<div class="sec-hd">
  <div class="sec-hd-l">
    <h2>Auto-Assignment</h2>
    <p>One click to generate the complete teacher schedule</p>
  </div>
  <div class="sec-hd-r">
    <form method="GET" class="flex gap-2">
      <select name="semester" onchange="this.form.submit()" style="width:auto">
        <?php foreach($SEMS as $s) echo "<option".($s===$sem?' selected':'').">$s</option>"; ?>
      </select>
    </form>
    <?php if($stats['assigned']>0): ?>
    <a href="report.php?semester=<?= urlencode($sem) ?>&year=<?= urlencode($yr) ?>" class="btn btn-secondary">📄 View Report</a>
    <?php endif; ?>
  </div>
</div>

<!-- Pre-flight check -->
<?php if($stats['teachers']==0): ?>
<div class="alert alert-danger">⚠ No teachers found. <a href="import.php#teachers">Import a teacher CSV first →</a></div>
<?php endif; ?>
<?php if($stats['schedules']==0): ?>
<div class="alert alert-warning">⚠ No schedules found for <?= e($sem) ?>. <a href="import.php#subjects">Import subjects & schedules →</a></div>
<?php endif; ?>

<!-- Hero assign block -->
<div class="assign-hero mb-3">
  <h2>Generate Complete Schedule</h2>
  <p>The algorithm matches each subject section to the best available teacher — expertise first, then availability, then load balance. No conflicts, no double-booking.</p>

  <form method="POST">
    <input type="hidden" name="csrf"     value="<?= csrf() ?>">
    <input type="hidden" name="action"   value="assign">
    <input type="hidden" name="semester" value="<?= e($sem) ?>">
    <input type="hidden" name="year"     value="<?= e($yr) ?>">
    <button type="button" class="btn-assign"
      onclick="startAssign(this)"
      <?= ($stats['teachers']==0||$stats['schedules']==0)?'disabled':'' ?>>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
      Auto-Assign <?= $stats['schedules'] ?> Section<?= $stats['schedules']!=1?'s':'' ?>
    </button>
    <?php if($stats['assigned']>0): ?>
    <p style="margin-top:14px;font-size:12px;color:var(--amber)">⚠ Re-running will clear current non-override assignments and reassign.</p>
    <?php endif; ?>
  </form>

  <div class="assign-rules">
    <div class="assign-rule"><span class="n">1</span>Expertise match</div>
    <div class="assign-rule"><span class="n">2</span>Availability check</div>
    <div class="assign-rule"><span class="n">3</span>Load balance</div>
    <div class="assign-rule"><span class="n">4</span>Conflict detection</div>
  </div>
</div>

<!-- Stats row -->
<div class="stats mb-3">
  <div class="stat blue"><div class="stat-lbl">Sections</div><div class="stat-val"><?= $stats['schedules'] ?></div><div class="stat-meta">To assign</div></div>
  <div class="stat red"><div class="stat-lbl">Teachers</div><div class="stat-val"><?= $stats['teachers'] ?></div><div class="stat-meta">Available</div></div>
  <div class="stat <?= $stats['assigned']>0?'green':'' ?>"><div class="stat-lbl">Assigned</div><div class="stat-val"><?= $stats['assigned'] ?></div><div class="stat-meta">Has a teacher</div></div>
  <div class="stat <?= $unassigned>0?'amber':'' ?>"><div class="stat-lbl">Unassigned</div><div class="stat-val"><?= $unassigned ?></div><div class="stat-meta">Needs override</div></div>
  <div class="stat <?= $stats['overloaded']>0?'amber':'' ?>"><div class="stat-lbl">Overloaded</div><div class="stat-val"><?= $stats['overloaded'] ?></div><div class="stat-meta">> <?= POLICY_MAX_UNITS ?>u policy</div></div>
</div>

<?php if($result): ?>
<!-- Algorithm result detail -->
<div class="card mb-3">
  <div class="card-hd">
    <div class="card-title">Assignment Results</div>
    <div class="flex gap-2">
      <span class="bdg bdg-green"><?= count($result['assigned']) ?> Expertise Match</span>
      <span class="bdg bdg-blue"><?= count($result['partial'])   ?> Availability</span>
      <?php if($result['unassigned']): ?><span class="bdg bdg-danger"><?= count($result['unassigned']) ?> Unassigned</span><?php endif; ?>
    </div>
  </div>
  <?php if($result['unassigned']): ?>
  <div style="padding:12px 18px;background:var(--danger-bg);border-bottom:1px solid var(--danger-bdr);font-size:12.5px;color:var(--danger)">
    ⚠ <?= count($result['unassigned']) ?> section(s) could not be assigned — no teacher has matching availability and remaining load capacity.
    You can manually override these below in the schedule view.
  </div>
  <?php endif; ?>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>Code</th><th>Subject</th><th>Section</th><th>Schedule</th><th>Assigned Teacher</th><th>Method</th><th>Load After</th></tr></thead>
      <tbody>
      <?php foreach(array_merge($result['assigned'],$result['partial']) as $r): ?>
      <tr>
        <td class="mono text-red"><?= e($r['subject_code']) ?></td>
        <td style="font-weight:500"><?= e($r['subject_name']) ?></td>
        <td><span class="bdg bdg-gray"><?= e($r['section']) ?></span></td>
        <td class="text-muted text-sm"><?= e($r['days']) ?> · <?= fmtTime($r['time_start']) ?>–<?= fmtTime($r['time_end']) ?></td>
        <td style="font-weight:500"><?= e($r['_teacher']['full_name']) ?></td>
        <td><?= $r['_rationale']==='expertise_match'
              ? '<span class="bdg bdg-green">Expertise</span>'
              : '<span class="bdg bdg-blue">Availability</span>' ?></td>
        <td class="text-sm text-muted"><?= $r['_load'] ?>u / <?= $r['_teacher']['max_units'] ?>u</td>
      </tr>
      <?php endforeach; ?>
      <?php foreach($result['unassigned'] as $r): ?>
      <tr style="background:var(--danger-bg)">
        <td class="mono text-red"><?= e($r['subject_code']) ?></td>
        <td style="font-weight:500"><?= e($r['subject_name']) ?></td>
        <td><span class="bdg bdg-gray"><?= e($r['section']) ?></span></td>
        <td class="text-sm"><?= e($r['days']) ?> · <?= fmtTime($r['time_start']) ?>–<?= fmtTime($r['time_end']) ?></td>
        <td colspan="3"><span class="bdg bdg-danger">Unassigned</span> — no available teacher found</td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-ft flex jcsb aic">
    <span style="font-size:12.5px;color:var(--g500)"><?= $result['total'] ?> sections processed · <?= ACADEMIC_YEAR ?></span>
    <div class="flex gap-2">
      <a href="report.php" class="btn btn-primary btn-sm">📄 View Full Report →</a>
      <a href="export.php?semester=<?= urlencode($sem) ?>&year=<?= urlencode($yr) ?>" class="btn btn-secondary btn-sm">↓ Export CSV</a>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Current assignments table -->
<?php
$schedules=db()->prepare("
    SELECT sc.*,sub.subject_code,sub.subject_name,sub.units,sub.subject_area,
           a.id AS aid,t.full_name AS tname,a.rationale,a.is_manual_override
    FROM schedules sc
    JOIN subjects sub ON sc.subject_id=sub.id
    LEFT JOIN assignments a ON a.schedule_id=sc.id AND a.status='active'
    LEFT JOIN teachers t ON a.teacher_id=t.id
    WHERE sc.semester=? AND sc.academic_year=?
    ORDER BY sub.subject_code,sc.section");
$schedules->execute([$sem,$yr]);
$all=$schedules->fetchAll();
if($all):
?>
<div class="card">
  <div class="card-hd">
    <div>
      <div class="card-title">Current Schedule — <?= e($sem) ?> <?= e($yr) ?></div>
      <div class="card-sub"><?= count(array_filter($all,fn($s)=>$s['aid'])) ?> of <?= count($all) ?> sections assigned</div>
    </div>
    <input type="text" id="q" placeholder="Search…" style="width:200px;font-size:12.5px">
  </div>
  <div class="tbl-wrap">
    <table id="main-table">
      <thead><tr><th>Code</th><th>Subject</th><th>Section</th><th>Days</th><th>Time</th><th>Room</th><th>Units</th><th>Assigned Teacher</th><th>Method</th></tr></thead>
      <tbody>
      <?php foreach($all as $sc): ?>
      <tr>
        <td class="mono text-red"><?= e($sc['subject_code']) ?></td>
        <td style="font-weight:500"><?= e($sc['subject_name']) ?></td>
        <td><span class="bdg bdg-gray"><?= e($sc['section']) ?></span></td>
        <td><span class="bdg bdg-blue"><?= e($sc['days']) ?></span></td>
        <td class="text-sm text-muted"><?= fmtTime($sc['time_start']) ?>–<?= fmtTime($sc['time_end']) ?></td>
        <td class="text-sm"><?= e($sc['room']) ?></td>
        <td style="text-align:center"><span class="bdg bdg-blue"><?= $sc['units'] ?></span></td>
        <td style="font-weight:<?= $sc['tname']?'500':'400' ?>">
          <?= $sc['tname'] ? e($sc['tname']) : '<span class="bdg bdg-danger">Unassigned</span>' ?>
        </td>
        <td>
          <?php if(!$sc['aid']) echo '<span class="bdg bdg-gray">—</span>';
          elseif($sc['is_manual_override']) echo '<span class="bdg bdg-amber">Override</span>';
          elseif($sc['rationale']==='expertise_match') echo '<span class="bdg bdg-green">Expertise</span>';
          else echo '<span class="bdg bdg-blue">Availability</span>'; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
