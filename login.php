<?php
require_once 'config.php'; if(user()) redirect('index.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
  verify_csrf(); $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??'');
  $stmt=db()->prepare('SELECT * FROM users WHERE email=?'); $stmt->execute([$email]); $found=$stmt->fetch();
  if($found && password_verify($password,$found['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user']=['id'=>(int)$found['id'],'first_name'=>$found['first_name'],'last_name'=>$found['last_name']];
    flash('Welcome back, '.$found['first_name'].'!'); redirect('index.php');
  }
  $error='Incorrect email or password.';
}
layout_start('Log in'); ?>
<section class="panel narrow"><p>Sign in to access the inventory dashboard.</p><?php if($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label>Email<input type="email" name="email" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="button">Log in</button></form><p>New here? <a href="register.php">Create an account</a>.</p></section>
<?php layout_end(); ?>
