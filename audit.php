<?php
require_once 'config.php';require_login();
$rows=db()->query('SELECT a.*, CONCAT(u.first_name," ",u.last_name) actor, u.email actor_email FROM audit_logs a JOIN users u ON u.id=a.performed_by ORDER BY a.id DESC LIMIT 500')->fetchAll();
layout_start('Activity log · Insert, update, delete'); ?>
<p class="lead">Permanent history of the latest 500 operations, including deleted entries and the logged-in user responsible.</p>
<section class="panel table-wrap"><table><thead><tr><th>Log ID</th><th>Entity</th><th>Record ID</th><th>Record name</th><th>Action</th><th>Performed by</th><th>Exact system timestamp</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= h($r['id']) ?></td><td><?= h(ucfirst($r['entity_type'])) ?></td><td><?= h($r['record_id']) ?></td><td><?= h($r['record_label']) ?></td><td><span class="chip"><?= h($r['operation']) ?></span></td><td><?= h($r['actor']) ?><br><small><?= h($r['actor_email']) ?></small></td><td class="nowrap"><?= h(time_display($r['performed_at'])) ?></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="7">No activity recorded yet.</td></tr><?php endif; ?></tbody></table></section>
<?php layout_end(); ?>
