<?php
require_once 'config.php'; require_once 'functions.php';
requireLogin();
$sem=$_GET['semester']??CURRENT_SEMESTER;
$yr =$_GET['year']    ??ACADEMIC_YEAR;
$data=getReportData($sem,$yr);
$fn='GRC_LoadReport_'.str_replace([' ','/'],['_',''],"$sem\_$yr").'_'.date('Ymd').'.csv';
header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"$fn\"");
header('Pragma: no-cache');
$out=fopen('php://output','w');
fprintf($out,chr(0xEF).chr(0xBB).chr(0xBF));
fputcsv($out,['GRC Teacher Load Assignment Report']);
fputcsv($out,['School:','Global Reciprocal Colleges','Semester:',$sem,'AY:',$yr]);
fputcsv($out,['Generated:',date('Y-m-d H:i:s')]);
fputcsv($out,[]);
fputcsv($out,['Employee ID','Teacher Name','Department','Position',
    'Subject Code','Subject Name','Section','Units','Days',
    'Time Start','Time End','Room','Assignment Method','Rationale','Total Units','Overloaded']);
foreach($data as $t){
    foreach($t['subjects'] as $i=>$s){
        $m=$s['is_manual_override']?'Manual Override':($s['rationale']==='expertise_match'?'Expertise Match':'Availability Only');
        fputcsv($out,[
            $i===0?$t['employee_id']:'', $i===0?$t['full_name']:'',
            $i===0?$t['department']:'',  $i===0?$t['position']:'',
            $s['subject_code'],$s['subject_name'],$s['section'],$s['units'],
            $s['days'],date('h:i A',strtotime($s['time_start'])),
            date('h:i A',strtotime($s['time_end'])),$s['room'],$m,
            $s['is_manual_override']?($s['override_reason']??''):($s['rationale_detail']??''),
            $i===0?$t['total_units']:'', $i===0?($t['total_units']>POLICY_MAX_UNITS?'YES':'No'):'',
        ]);
    }
    fputcsv($out,[]);
}
fputcsv($out,['--- End of Report ---']);
fclose($out);exit;
