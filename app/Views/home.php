<?php
$pageTitle = 'Teacher subject allocation, simplified';
$activeNav = 'home';
$bodyClass = 'public-page';
require APP_PATH . '/Views/layout/header.php';
?>
<section class="hero">
    <div class="shell hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">Academic operations, beautifully organized</span>
            <h1>The right teacher.<br>The right subject.<br><em>Every week.</em></h1>
            <p>AllocEdu brings teacher preferences, subject coverage, workload limits, and administrator approvals into one clear academic workspace.</p>
            <div class="hero-actions">
                <a class="button button-primary button-large" href="<?= e(url('register')) ?>">Register as a teacher <span aria-hidden="true">→</span></a>
                <a class="button button-secondary button-large" href="<?= e(url('login')) ?>">Sign in to your workspace</a>
            </div>
            <div class="hero-note"><span class="pulse-dot"></span><span>Demo workspace ready · <strong>Admin@123</strong> for administrator access</span></div>
        </div>
        <div class="hero-visual" aria-label="Example weekly allocation plan">
            <div class="planning-card">
                <div class="planning-head"><div><strong>Weekly allocation plan</strong><span><?= e($year['name'] ?? 'Current academic year') ?> · Computer Science</span></div><span class="badge badge-success">Balanced</span></div>
                <div class="planning-body">
                    <?php
                    $demoRows = [
                        ['CS', 'Data Structures', 'CSE-2A · Dr. Demo Teacher', '4 periods', 'success'],
                        ['DB', 'Database Management Systems', 'CSE-2B · Dr. Demo Teacher', '4 periods', 'success'],
                        ['OS', 'Operating Systems', 'CSE-3A · Preference submitted', 'Pending', 'warning'],
                        ['NL', 'Networks Lab', 'CSE-3A · Coverage planning', '3 periods', 'info'],
                    ];
                    foreach ($demoRows as $row): ?>
                    <div class="planning-row"><span class="day-tile"><?= e($row[0]) ?></span><div><strong><?= e($row[1]) ?></strong><small><?= e($row[2]) ?></small></div><span class="badge badge-<?= e($row[4]) ?>"><?= e($row[3]) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="planning-float"><strong><?= e($stats['allocations'] ?? 0) ?></strong>active allocations<br>this academic year</div>
        </div>
    </div>
    <div class="hero-stats"><div class="shell hero-stats-grid">
        <div class="hero-stat"><strong><?= e($stats['teachers'] ?? 0) ?></strong><span>Active teachers</span></div>
        <div class="hero-stat"><strong><?= e($stats['subjects'] ?? 0) ?></strong><span>Active subjects</span></div>
        <div class="hero-stat"><strong><?= e($stats['classes'] ?? 0) ?></strong><span>Classes planned</span></div>
        <div class="hero-stat"><strong><?= e($stats['allocations'] ?? 0) ?></strong><span>Active allocations</span></div>
    </div></div>
</section>
<section class="section">
    <div class="shell">
        <div class="section-head center"><span class="eyebrow">One reliable academic record</span><h2>Less coordination. More clarity.</h2><p>From a teacher’s first preference to the final printable workload report, every decision is validated, traceable, and easy to find.</p></div>
        <div class="grid grid-3">
            <article class="card feature-card"><span class="feature-number">01</span><h3>Preference requests</h3><p>Teachers choose subjects and classes within their own department, explain their preference, and follow every review decision.</p></article>
            <article class="card feature-card"><span class="feature-number">02</span><h3>Conflict-safe approval</h3><p>Transactions recheck duplicate assignments, department matching, weekly workload limits, and class-subject coverage before activation.</p></article>
            <article class="card feature-card"><span class="feature-number">03</span><h3>Actionable reporting</h3><p>See assigned and remaining periods, uncover coverage gaps, filter academic records, export CSV files, and print workload summaries.</p></article>
        </div>
    </div>
</section>
<section class="section" style="background:#edf3ee">
    <div class="shell">
        <div class="section-head"><span class="eyebrow">A simple, accountable workflow</span><h2>From preference to published allocation.</h2><p>Built for real academic coordination without hiding the rules behind complicated administration.</p></div>
        <div class="steps">
            <article class="step"><h3>Teacher submits</h3><p>A teacher selects an eligible subject and class for the current academic year and adds a short reason.</p></article>
            <article class="step"><h3>System validates</h3><p>AllocEdu checks active accounts, department alignment, duplicates, teacher capacity, and required weekly coverage.</p></article>
            <article class="step"><h3>Administrator decides</h3><p>The administrator approves, rejects, or directly assigns work. The teacher receives a notification and full history.</p></article>
        </div>
    </div>
</section>
<section class="section">
    <div class="shell">
        <div class="page-heading"><div class="section-head mb-0"><span class="eyebrow">Academic community</span><h2>Departments at a glance</h2><p>Explore the demo academic structure and its teaching resources.</p></div><a class="button button-secondary no-print" href="<?= e(url('departments')) ?>">View all departments →</a></div>
        <div class="grid grid-4">
            <?php foreach ($departments as $department): ?><article class="card department-card"><span class="department-code"><?= e($department['code']) ?></span><h3><?= e($department['name']) ?></h3><p><?= e($department['description']) ?></p><div class="department-meta"><span><strong><?= e($department['teacher_count']) ?></strong> teachers</span><span><strong><?= e($department['subject_count']) ?></strong> subjects</span></div></article><?php endforeach; ?>
        </div>
        <div class="cta-band mt-3"><div><span class="eyebrow">Ready for your academic workspace?</span><h2>Make every weekly period count.</h2><p>Sign in with the demo administrator or teacher account to explore the complete workflow.</p></div><a class="button button-dark button-large" href="<?= e(url('login')) ?>">Open demo workspace →</a></div>
    </div>
</section>
<?php require APP_PATH . '/Views/layout/footer.php'; ?>
