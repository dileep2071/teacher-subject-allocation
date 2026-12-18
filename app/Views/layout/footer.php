<?php $footerWorkloadRoute = ($user['role'] ?? '') === 'admin' ? 'admin-reports' : 'workload'; ?>
</main>
<footer class="site-footer">
    <div class="shell footer-grid">
        <div class="footer-brand">
            <a class="brand brand-footer" href="<?= e(url('home')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40"><span><strong>Alloc<span>Edu</span></strong><small>Teacher allocation suite</small></span></a>
            <p>Clear subject ownership, balanced workloads, and confident academic planning — all in one local, secure workspace.</p>
        </div>
        <div><h3>Explore</h3><a href="<?= e(url('about')) ?>">About the system</a><a href="<?= e(url('departments')) ?>">Departments</a><a href="<?= e(url('contact')) ?>">Contact coordinator</a></div>
        <div><h3>Access</h3><a href="<?= e(url('login')) ?>">Sign in</a><a href="<?= e(url('register')) ?>">Teacher registration</a><a href="<?= e(url($footerWorkloadRoute)) ?>"><?= ($user['role'] ?? '') === 'admin' ? 'Workload reports' : 'Workload summary' ?></a></div>
        <div><h3>Academic support</h3><span><?= e(setting('support_email', 'support@allocedu.local')) ?></span><span><?= e(setting('support_phone', '+91 90000 00000')) ?></span><span><?= e(setting('address', 'Tirupati, Andhra Pradesh, India')) ?></span></div>
    </div>
    <div class="shell footer-bottom"><span>© <?= date('Y') ?> <?= e(setting('institution_name', 'Demo Institute of Technology')) ?>. Demonstration project.</span><span>AllocEdu v<?= e(APP_VERSION) ?> · PHP + MySQL</span></div>
</footer>
<div class="toast-region" data-toast-region aria-live="polite" aria-atomic="true"></div>
</body>
</html>
