<?php
require_once 'config.php'; require_login();
$pastries=(int)db()->query('SELECT COUNT(*) FROM pastries')->fetchColumn();
$ingredients=(int)db()->query('SELECT COUNT(*) FROM ingredients WHERE deleted_at IS NULL')->fetchColumn();
$events=db()->query('SELECT a.*, CONCAT(u.first_name," ",u.last_name) actor FROM audit_logs a JOIN users u ON u.id=a.performed_by ORDER BY a.id DESC LIMIT 8')->fetchAll();
layout_start('Dashboard'); ?>
<p class="lead">Welcome, <?= h(user()['first_name']) ?>. Manage your pastry catalogue and see exactly who changed each record.</p><div class="stats"><a class="stat" href="pastries.php"><strong><?= $pastries ?></strong><span>Pastries (Parent)</span></a><a class="stat" href="ingredients.php"><strong><?= $ingredients ?></strong><span>Ingredients (Child)</span></a><a class="stat" href="audit.php"><strong>View</strong><span>Audit History</span></a></div>
<section class="panel"><h2>Recent activity</h2><div class="table-wrap"><table><thead><tr><th>Action</th><th>Record</th><th>Performed by</th><th>Exact timestamp</th></tr></thead><tbody><?php foreach($events as $event): ?><tr><td><span class="chip"><?= h($event['operation']) ?></span></td><td><?= h($event['entity_type'].' #'.$event['record_id'].' · '.$event['record_label']) ?></td><td><?= h($event['actor']) ?></td><td class="nowrap"><?= h(time_display($event['performed_at'])) ?></td></tr><?php endforeach; ?><?php if(!$events): ?><tr><td colspan="4">No changes yet. Add a pastry to get started.</td></tr><?php endif; ?></tbody></table></div></section>
<?php layout_end(); ?>
