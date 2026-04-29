<?php
require_once dirname(__DIR__).'/config.php';
requireLogin();
$u = currentUser();
$flash = getFlash();
// Detect workflow state for sidebar steps
$hasTeachers = false; $hasSubjects = false; $hasAssigned = false;
try {
    $hasTeachers = (int)db()->query("SELECT COUNT(*) FROM teachers WHERE status='active'")->fetchColumn() > 0;
    $hasSubjects = (int)db()->query("SELECT COUNT(*) FROM schedules WHERE semester='".CURRENT_SEMESTER."' AND academic_year='".ACADEMIC_YEAR."'")->fetchColumn() > 0;
    $hasAssigned = (int)db()->query("SELECT COUNT(*) FROM assignments a JOIN schedules sc ON a.schedule_id=sc.id WHERE a.status='active' AND sc.semester='".CURRENT_SEMESTER."' AND sc.academic_year='".ACADEMIC_YEAR."'")->fetchColumn() > 0;
} catch(Exception $e){}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle??'GRC TL-MS') ?> — GRC</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/grc-tms/assets/css/style.css">
</head>
<body>
<div class="app">

<aside class="sidebar">
  <div class="sb-logo">
    <div class="sb-badge">GRC</div>
    <div class="sb-school">Global Reciprocal Colleges</div>
    <div class="sb-sys">Teacher Load Management</div>
  </div>

  <nav class="sb-nav">
    <a href="/grc-tms/index.php" class="sb-link <?= ($page==='dashboard')?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Dashboard
    </a>

    <span class="sb-lbl" style="margin-top:10px">Workflow</span>

    <div class="sb-step <?= $hasTeachers?'done':($page==='import'?'active':'') ?>" style="cursor:pointer" onclick="location.href='/grc-tms/import.php#teachers'">
      <div class="step-num"><?= $hasTeachers ? '✓' : '1' ?></div>
      <span style="font-size:12.5px;color:var(--<?= $hasTeachers?'green':($page==='import'?'g900':'g400') ?>)">Import Teachers</span>
    </div>
    <div style="width:2px;height:10px;background:var(--<?= $hasTeachers?'green':'g200' ?>);margin-left:17px"></div>

    <div class="sb-step <?= $hasSubjects?'done':($page==='import'?'active':'') ?>" style="cursor:pointer" onclick="location.href='/grc-tms/import.php#subjects'">
      <div class="step-num"><?= $hasSubjects ? '✓' : '2' ?></div>
      <span style="font-size:12.5px;color:var(--<?= $hasSubjects?'green':($page==='import'?'g900':'g400') ?>)">Import Subjects</span>
    </div>
    <div style="width:2px;height:10px;background:var(--<?= $hasSubjects?'green':'g200' ?>);margin-left:17px"></div>

    <div class="sb-step <?= $hasAssigned?'done':($page==='assign'?'active':'') ?>" style="cursor:pointer" onclick="location.href='/grc-tms/assign.php'">
      <div class="step-num"><?= $hasAssigned ? '✓' : '3' ?></div>
      <span style="font-size:12.5px;color:var(--<?= $hasAssigned?'green':($page==='assign'?'g900':'g400') ?>)">Auto-Assign</span>
    </div>
    <div style="width:2px;height:10px;background:var(--<?= $hasAssigned?'green':'g200' ?>);margin-left:17px"></div>

    <div class="sb-step <?= $page==='report'?'active':'' ?>" style="cursor:pointer" onclick="location.href='/grc-tms/report.php'">
      <div class="step-num" style="<?= $page==='report'?'background:var(--red);color:#fff;border-color:var(--red)':'' ?>">4</div>
      <span style="font-size:12.5px;color:var(--<?= $page==='report'?'g900':'g400' ?>)">View Report</span>
    </div>

    <span class="sb-lbl" style="margin-top:14px">Data</span>
    <a href="/grc-tms/teachers.php" class="sb-link <?= ($page==='teachers')?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 014-4h6m4-2l2 2 4-4"/></svg>
      Teachers
    </a>
    <a href="/grc-tms/subjects.php" class="sb-link <?= ($page==='subjects')?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
      Subjects & Schedules
    </a>
  </nav>

  <div class="sb-footer">
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($u['full_name']??'A',0,1)) ?></div>
      <div>
        <div style="font-size:12px;font-weight:500;color:var(--g900)"><?= e($u['full_name']??'') ?></div>
        <div style="font-size:10.5px;color:var(--g400)"><?= ucfirst($u['role']??'') ?></div>
      </div>
      <a href="/grc-tms/logout.php" class="btn btn-ghost btn-sm ms-auto" title="Logout">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      </a>
    </div>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div class="breadcrumb">GRC TL-MS / <span><?= e($pageTitle??'') ?></span></div>
    </div>
    <div class="flex aic gap-2">
      <span class="topbar-sem"><?= CURRENT_SEMESTER ?> · <?= ACADEMIC_YEAR ?></span>
    </div>
  </header>
  <main class="body">
<?php if($flash): ?>
<div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?><button class="alert-close">×</button></div>
<?php endif; ?>
