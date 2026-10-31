<?php
require_once 'config.php';require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
verify_csrf();$entity=(string)($_POST['entity']??'');$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
if(!in_array($entity,['pastry','ingredient'],true)||!$id||$id<1){http_response_code(400);exit('Invalid request');}
$pdo=db();$pdo->beginTransaction();
try {
 if($entity==='ingredient'){
   $s=$pdo->prepare('SELECT name FROM ingredients WHERE id=? FOR UPDATE');$s->execute([$id]);$r=$s->fetch();
   if(!$r){$pdo->rollBack();http_response_code(404);exit('Not found');}
   audit($pdo,'ingredient',(int)$id,'DELETE',$r['name']);$s=$pdo->prepare('DELETE FROM ingredients WHERE id=?');$s->execute([$id]);$back='ingredients.php';
 }else{
   $s=$pdo->prepare('SELECT name FROM pastries WHERE id=? FOR UPDATE');$s->execute([$id]);$r=$s->fetch();
   if(!$r){$pdo->rollBack();http_response_code(404);exit('Not found');}
   $s=$pdo->prepare('SELECT id,name FROM ingredients WHERE pastry_id=? FOR UPDATE');$s->execute([$id]);
   foreach($s->fetchAll() as $child) audit($pdo,'ingredient',(int)$child['id'],'DELETE',$child['name'].' (parent pastry deleted)');
   audit($pdo,'pastry',(int)$id,'DELETE',$r['name']);$s=$pdo->prepare('DELETE FROM pastries WHERE id=?');$s->execute([$id]);$back='pastries.php';
 }
 $pdo->commit();flash('Record deleted. The action remains in the activity log.');redirect($back);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
