<?php
require_once 'config.php'; require_login(); $pdo=db();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
$r=['name'=>'','category'=>'','price'=>'0.00','description'=>''];
if($id) { $s=$pdo->prepare('SELECT * FROM pastries WHERE id=?'); $s->execute([$id]); $found=$s->fetch(); if(!$found){http_response_code(404);exit('Pastry not found');} $r=$found; }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $r['name']=trim((string)($_POST['name']??'')); $r['category']=trim((string)($_POST['category']??'')); $r['description']=trim((string)($_POST['description']??'')); $r['price']=trim((string)($_POST['price']??''));
 if($r['name']==='' || mb_strlen($r['name'])>150 || $r['category']==='' || mb_strlen($r['category'])>100 || mb_strlen($r['description'])>5000 || !is_numeric($r['price']) || (float)$r['price']<0 || (float)$r['price']>99999999) $error='Enter a valid name, category, description and non-negative price.';
 else {
   $pdo->beginTransaction();
   try {
     if($id) { $s=$pdo->prepare('UPDATE pastries SET name=?,category=?,price=?,description=?,updated_at=UTC_TIMESTAMP(6),updated_by=? WHERE id=?'); $s->execute([$r['name'],$r['category'],$r['price'],$r['description'],user()['id'],$id]); audit($pdo,'pastry',$id,'UPDATE',$r['name']); }
     else { $s=$pdo->prepare('INSERT INTO pastries (name,category,price,description,added_by,updated_by) VALUES (?,?,?,?,?,?)'); $s->execute([$r['name'],$r['category'],$r['price'],$r['description'],user()['id'],user()['id']]); $id=(int)$pdo->lastInsertId(); audit($pdo,'pastry',$id,'INSERT',$r['name']); }
     $pdo->commit(); flash('Pastry saved successfully.'); redirect('pastries.php');
   } catch(Throwable $e){$pdo->rollBack();throw $e;}
 }
}
layout_start($id?'Edit pastry':'Add pastry'); ?>
<section class="panel narrow"><?php if($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label>Pastry name<input name="name" value="<?= h($r['name']) ?>" required maxlength="150"></label><label>Category<input name="category" value="<?= h($r['category']) ?>" required maxlength="100" placeholder="e.g. Bread, Cake"></label><label>Price (PHP)<input type="number" name="price" min="0" max="99999999" step="0.01" value="<?= h($r['price']) ?>" required></label><label>Description<textarea name="description" rows="4" maxlength="5000"><?= h($r['description']) ?></textarea></label><div class="button-row"><button class="button">Save pastry</button><a href="pastries.php" class="button secondary">Cancel</a></div></form></section>
<?php layout_end(); ?>
