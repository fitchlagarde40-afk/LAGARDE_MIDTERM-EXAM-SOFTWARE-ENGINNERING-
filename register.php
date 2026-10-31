<?php
require_once 'config.php';
if (user()) redirect('index.php');
$errors=[]; $first=''; $last=''; $email=''; $address=''; $age='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $first=trim((string)($_POST['first_name']??'')); $last=trim((string)($_POST['last_name']??''));
    $email=strtolower(trim((string)($_POST['email']??''))); $address=trim((string)($_POST['address']??''));
    $age=trim((string)($_POST['age']??'')); $password=(string)($_POST['password']??'');
    if ($first==='' || mb_strlen($first)>100 || $last==='' || mb_strlen($last)>100) $errors[]='Provide valid first and last names (up to 100 characters).';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) $errors[]='Enter a valid email address.';
    if (mb_strlen($address)>255) $errors[]='Address is too long.';
    if ($age!=='' && (filter_var($age,FILTER_VALIDATE_INT)===false || (int)$age<1 || (int)$age>120)) $errors[]='Age must be between 1 and 120.';
    if (strlen($password)<8) $errors[]='Password must be at least 8 characters.';
    if ($password!==($_POST['confirm_password']??null)) $errors[]='Passwords do not match.';
    if (!$errors) {
        try {
            $stmt=db()->prepare('INSERT INTO users (first_name,last_name,email,address,age,password_hash) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$first,$last,$email,$address?:null,$age!==''?(int)$age:null,password_hash($password,PASSWORD_DEFAULT)]);
            flash('Account created. You can now log in.'); redirect('login.php');
        } catch (PDOException $e) { if ($e->getCode()==='23000') $errors[]='That email is already registered.'; else throw $e; }
    }
}
layout_start('Create your account'); ?>
<section class="panel narrow"><p>Register to manage pastries and ingredients. Changes are tied to your user account.</p>
<?php foreach($errors as $error): ?><div class="alert error"><?= h($error) ?></div><?php endforeach; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><div class="two"><label>First name<input name="first_name" required maxlength="100" value="<?= h($first) ?>"></label><label>Last name<input name="last_name" required maxlength="100" value="<?= h($last) ?>"></label></div><label>Email<input type="email" name="email" required value="<?= h($email) ?>"></label><label>Address (optional)<input name="address" maxlength="255" value="<?= h($address) ?>"></label><label>Age (optional)<input type="number" min="1" max="120" name="age" value="<?= h($age) ?>"></label><div class="two"><label>Password<input type="password" name="password" required minlength="8"></label><label>Confirm password<input type="password" name="confirm_password" required minlength="8"></label></div><button class="button" type="submit">Register</button></form><p>Have an account? <a href="login.php">Log in</a>.</p></section>
<?php layout_end(); ?>
