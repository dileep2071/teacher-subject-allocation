<?php
$pageTitle = 'Teacher dashboard'; $activeNav = 'dashboard';
$usedPeriods = (int) ($stats['periods'] ?? 0); $maxPeriods = (int) $user['max_periods'];
$percentage = $maxPeriods > 0 ? min(100, (int) round($usedPeriods * 100 / $maxPeriods)) : 0;
$firstName = strtok($user['name'], ' ');
if (in_array($firstName, ['Dr.', 'Prof.', 'Mr.', 'Mrs.', 'Ms.'], true)) $firstName .= ' ' . strtok(' ');
require APP_PATH . '/Views/layout/header.php';
?>
<div class="shell page-main">
    <div class="page-heading"><div><span class="eyebrow">Teacher workspace</span><h1>Good to see you, <?= e($firstName) ?>.</h1><p>Your subject allocations and workload for <strong><?= e($year['name'] ?? 'the current academic year') ?></strong>, with every request decision in one place.</p></div><div class="heading-actions"><a class="button button-secondary" href="<?= e(url('workload')) ?>">Print workload</a><a class="button button-primary" href="<?= e(url('request-allocation')) ?>">+ Request allocation</a></div></div>
    <div class="stats-grid">
        <article class="card stat-card"><div class="stat-top">Active subjects <span class="stat-icon">S</span></div><strong class="stat-value"><?= e($stats['subjects'] ?? 0) ?></strong><span class="stat-note">Across <?= e($stats['active'] ?? 0) ?> active allocations</span></article>
        <article class="card stat-card"><div class="stat-top">Assigned periods <span class="stat-icon">P</span></div><strong class="stat-value"><?= e($usedPeriods) ?></strong><span class="stat-note">Of <?= e($maxPeriods) ?> allowed each week</span></article>
        <article class="card stat-card"><div class="stat-top">Available capacity <span class="stat-icon">+</span></div><strong class="stat-value"><?= e(max(0, $maxPeriods - $usedPeriods)) ?></strong><span class="stat-note">Periods remaining this year</span></article>
        <article class="card stat-card"><div class="stat-top">Pending requests <span class="stat-icon">…</span></div><strong class="stat-value"><?= e($stats['pending'] ?? 0) ?></strong><span class="stat-note">Awaiting administrator review</span></article>
    </div>
    <div class="dashboard-grid">
        <div class="stack">
            <section class="card"><div class="card-header"><div><h2>Recent allocations</h2><p>Latest subject ownership and request decisions</p></div><a class="button button-ghost button-small" href="<?= e(url('allocations')) ?>">View all →</a></div><?php $compactTable = true; require APP_PATH . '/Views/teacher/_allocation_table.php'; ?></section>
            <section class="card card-pad"><div class="page-heading mb-2"><div><h2 style="font-size:1.1rem">Weekly workload capacity</h2><p class="text-small mb-0">Active periods for <?= e($year['name'] ?? 'this year') ?></p></div><strong><?= e($percentage) ?>%</strong></div><div class="progress-track" role="progressbar" aria-valuenow="<?= e($percentage) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Weekly workload used"><div class="progress-fill <?= $percentage >= 100 ? 'danger' : ($percentage >= 80 ? 'warning' : '') ?>" style="width:<?= e($percentage) ?>%"></div></div><div class="progress-label"><span><?= e($usedPeriods) ?> periods assigned</span><span><?= e(max(0, $maxPeriods - $usedPeriods)) ?> remaining</span></div><p class="text-small mb-0">New requests also account for relevant pending work. The server rechecks your limit at submission and approval.</p></section>
        </div>
        <aside class="stack">
            <section class="card"><div class="card-header"><h2>Quick actions</h2></div><div class="card-body" style="display:grid;gap:9px"><a class="button button-primary button-block" href="<?= e(url('request-allocation')) ?>">Submit a preference</a><a class="button button-secondary button-block" href="<?= e(url('allocation-requests')) ?>">Track my requests</a><a class="button button-secondary button-block" href="<?= e(url('workload')) ?>">View printable workload</a><a class="button button-ghost button-block" href="<?= e(url('profile')) ?>">Update my profile</a></div></section>
            <section class="card"><div class="card-header"><h2>Notifications</h2><a href="<?= e(url('notifications')) ?>" class="text-small">View all</a></div><div class="card-body"><?php if ($notifications): ?><ul class="notice-list"><?php foreach ($notifications as $notice): ?><li class="<?= $notice['is_read'] ? '' : 'notice-unread' ?>"><strong><?= e($notice['title']) ?></strong><p><?= e($notice['message']) ?></p><time><?= e(formatDate($notice['created_at'], 'd M Y, h:i A')) ?></time></li><?php endforeach; ?></ul><?php else: ?><p class="text-small mb-0">No notifications yet. Allocation decisions will appear here.</p><?php endif; ?></div></section>
            <div class="help-panel"><h3>Need a different subject?</h3><p>Submit a preference rather than arranging a informal swap. The administrator can validate coverage and preserve a clear history.</p></div>
        </aside>
    </div>
</div>
<?php require APP_PATH . '/Views/layout/footer.php'; ?>
