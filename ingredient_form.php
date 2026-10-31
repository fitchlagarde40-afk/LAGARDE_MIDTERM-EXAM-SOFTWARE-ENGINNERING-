<?php
require_once 'config.php'; require_login(); $pdo=db();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
$r=['name'=>'','pastry_id'=>'','quantity'=>'0','unit'=>'g'];
if($id){$s=$pdo->prepare('SELECT * FROM ingredients WHERE id=?');$s->execute([$id]);$found=$s->fetch();if(!$found){http_response_code(404);exit('Ingredient not found');}$r=$found;}
$pastries=$pdo->query('SELECT id,name FROM pastries ORDER BY name')->fetchAll(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $r['name']=trim((string)($_POST['name']??'')); $r['pastry_id']=(string)($_POST['pastry_id']??'');$r['quantity']=trim((string)($_POST['quantity']??''));$r['unit']=trim((string)($_POST['unit']??''));
 $validIds=array_map(fn($x)=>(int)$x['id'],$pastries);
 if($r['name']===''||mb_strlen($r['name'])>150||!in_array((int)$r['pastry_id'],$validIds,true)||!is_numeric($r['quantity'])||(float)$r['quantity']<0||(float)$r['quantity']>999999999||$r['unit']===''||mb_strlen($r['unit'])>30) $error='Enter a valid parent pastry, name, quantity and unit.';
 else {
   $pdo->beginTransaction();
   try {
     if($id){$s=$pdo->prepare('UPDATE ingredients SET pastry_id=?,name=?,quantity=?,unit=?,updated_at=UTC_TIMESTAMP(6),updated_by=? WHERE id=?');$s->execute([$r['pastry_id'],$r['name'],$r['quantity'],$r['unit'],user()['id'],$id]);audit($pdo,'ingredient',$id,'UPDATE',$r['name']);}
     else {$s=$pdo->prepare('INSERT INTO ingredients (pastry_id,name,quantity,unit,added_by,updated_by) VALUES (?,?,?,?,?,?)');$s->execute([$r['pastry_id'],$r['name'],$r['quantity'],$r['unit'],user()['id'],user()['id']]);$id=(int)$pdo->lastInsertId();audit($pdo,'ingredient',$id,'INSERT',$r['name']);}
     $pdo->commit();flash('Ingredient saved successfully.');redirect('ingredients.php');
   }catch(Throwable $e){$pdo->rollBack();throw $e;}
 }
}
layout_start($id?'Edit ingredient':'Add ingredient'); ?>
<section class="panel narrow"><?php if($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?><?php if(!$pastries): ?><div class="alert error">You must <a href="pastry_form.php">add a pastry</a> first.</div><?php else: ?><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label>Parent pastry<select name="pastry_id" required><option value="">Select a pastry</option><?php foreach($pastries as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (string)$p['id']===(string)$r['pastry_id']?'selected':'' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select></label><label>Ingredient name<input name="name" value="<?= h($r['name']) ?>" required maxlength="150"></label><div class="two"><label>Quantity<input type="number" step="0.001" min="0" name="quantity" value="<?= h($r['quantity']) ?>" required></label><label>Unit<input name="unit" value="<?= h($r['unit']) ?>" required maxlength="30" placeholder="g, kg, pcs, ml"></label></div><div class="button-row"><button class="button">Save ingredient</button><a href="ingredients.php" class="button secondary">Cancel</a></div></form><?php endif; ?></section>
<?php layout_end(); ?>
