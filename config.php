<?php
if(session_status()===PHP_SESSION_NONE)session_start();
define('DB_HOST','localhost');
define('DB_USER','root');
define('DB_PASS','');
define('DB_NAME','grc-tms');
define('SCHOOL_NAME','Global Reciprocal Colleges');
define('POLICY_MAX_UNITS',21);
define('POLICY_OVERLOAD',27);
define('ACADEMIC_YEAR','2024-2025');
define('CURRENT_SEMESTER','1st Semester');
function db():PDO{static $pdo=null;if($pdo===null){try{$pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}catch(PDOException $e){if(basename($_SERVER['PHP_SELF'])!=='install.php'){header('Location: /grc-tms/install.php');exit;}}}return $pdo;}
function isLoggedIn():bool{return !empty($_SESSION['user_id']);}
function requireLogin():void{if(!isLoggedIn()){header('Location: /grc-tms/login.php');exit;}}
function currentUser():array{return $_SESSION['user']??[];}
function flash(string $type,string $msg):void{$_SESSION['flash']=compact('type','msg');}
function getFlash():?array{if(!empty($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);return $f;}return null;}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verifyCsrf():void{if(($_POST['csrf']??'')!==($_SESSION['csrf']??'')){flash('danger','Invalid request.');header('Location: '.$_SERVER['HTTP_REFERER']);exit;}}
function e(string $s):string{return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function redirect(string $u):void{header("Location: $u");exit;}
function fmtTime(string $t):string{return date('h:i A',strtotime($t));}
