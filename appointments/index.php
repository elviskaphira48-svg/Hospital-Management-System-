<?php
require __DIR__.'/../config/config.php';auth();
$r=role();$mydoc=$r==='doctor'?my_doctor_id():0;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['action']??'')==='status'){
  $st=$_POST['status']??'';$aid=(int)$_POST['id'];
  if(in_array($st,['Scheduled','Completed','Cancelled','No-show'])){
   if($r==='doctor')q('UPDATE appointments SET status=? WHERE id=? AND doctor_id=?','sii',$st,$aid,$mydoc);
   else{
    if($st==='Scheduled'){ // re-check clash before reopening
     $a=one(q('SELECT doctor_id,appt_date,appt_time FROM appointments WHERE id=?','i',$aid));
     if($a&&one(q("SELECT id FROM appointments WHERE doctor_id=? AND appt_date=? AND appt_time=? AND status='Scheduled' AND id<>?",'issi',$a['doctor_id'],$a['appt_date'],$a['appt_time'],$aid))){flash('Cannot reopen: the doctor has another appointment at that time.',false);header('Location: index.php');exit;}
    }
    q('UPDATE appointments SET status=? WHERE id=?','si',$st,$aid);
   }
   flash('Status updated.');
  }
 }elseif(in_array($r,['admin','receptionist'])){
  $pid=(int)$_POST['patient_id'];$did=(int)$_POST['doctor_id'];$d=$_POST['appt_date']??'';$t=$_POST['appt_time']??'';
  $err='';
  if(!one(q('SELECT id FROM patients WHERE id=?','i',$pid)))$err='Choose a patient.';
  elseif(!one(q('SELECT d.id FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.id=? AND u.active=1','i',$did)))$err='Choose an active doctor.';
  elseif(!strtotime("$d $t")||strtotime("$d $t")<time())$err='Choose a date and time in the future.';
  elseif(one(q("SELECT id FROM appointments WHERE doctor_id=? AND appt_date=? AND appt_time=? AND status='Scheduled'",'iss',$did,$d,$t)))$err='That doctor is already booked at this date and time. Choose another time.';
  if($err)flash($err,false);
  else{q('INSERT INTO appointments(patient_id,doctor_id,appt_date,appt_time,reason,created_by) VALUES(?,?,?,?,?,?)','iisssi',$pid,$did,$d,$t,trim($_POST['reason']),$_SESSION['u']['id']);flash('Appointment booked.');}
 }
 header('Location: index.php');exit;
}
$sql='SELECT a.*,CONCAT(p.first_name," ",p.last_name) pn,u.full_name dn FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id';
$list=$r==='doctor'?rows(q("$sql WHERE a.doctor_id=? ORDER BY appt_date DESC,appt_time DESC LIMIT 200",'i',$mydoc)):rows(q("$sql ORDER BY appt_date DESC,appt_time DESC LIMIT 200"));
header_html('Appointments');
?>
<div class="scroll"><table><tr><th>Date</th><th>Time</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th></tr>
<?php foreach($list as $a){
 echo '<tr><td>'.e($a['appt_date']).'</td><td>'.e(substr($a['appt_time'],0,5)).'</td><td>'.e($a['pn']).'</td><td>'.e($a['dn']).'</td><td>'.e($a['reason']).'</td><td><form method="post" class="inline">'.csrf().'<input type="hidden" name="action" value="status"><input type="hidden" name="id" value="'.$a['id'].'"><select name="status" onchange="this.form.submit()">';
 foreach(['Scheduled','Completed','Cancelled','No-show'] as $s)echo '<option'.($s==$a['status']?' selected':'').'>'.$s.'</option>';
 echo '</select></form></td></tr>';}
if(!$list)echo '<tr><td colspan="6">No appointments yet.</td></tr>';?></table></div>
<?php if(in_array($r,['admin','receptionist'])):
$pts=rows(q('SELECT id,first_name,last_name,phone FROM patients ORDER BY last_name'));
$docs=rows(q('SELECT d.id,u.full_name,d.specialisation FROM doctors d JOIN users u ON u.id=d.user_id WHERE u.active=1 ORDER BY u.full_name'));?>
<h2>Book appointment</h2>
<form method="post" class="card" data-validate><?=csrf()?><input type="hidden" name="action" value="book">
<label>Patient<select name="patient_id" required><option value="">Choose patient</option><?php foreach($pts as $p)echo '<option value="'.$p['id'].'">'.e($p['last_name'].', '.$p['first_name'].' ('.$p['phone'].')').'</option>';?></select></label>
<label>Doctor<select name="doctor_id" required><option value="">Choose doctor</option><?php foreach($docs as $d)echo '<option value="'.$d['id'].'">'.e($d['full_name'].' - '.$d['specialisation']).'</option>';?></select></label>
<label>Date<input type="date" name="appt_date" min="<?=date('Y-m-d')?>" required></label>
<label>Time<input type="time" name="appt_time" required></label>
<label>Reason<input name="reason"></label><button>Book appointment</button></form>
<?php endif; footer_html();
