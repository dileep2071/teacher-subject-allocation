<?php $pageTitle = 'Sign in'; $activeNav = 'login'; $mainClass = 'auth-main'; require APP_PATH . '/Views/layout/header.php'; ?>
<div class="shell">
    <div class="card auth-grid">
        <section class="auth-intro"><span class="eyebrow" style="color:#9fe0cd">Secure academic workspace</span><h1>Welcome back to clearer planning.</h1><p>Sign in to manage subject allocations, review teacher requests, or check your own weekly workload.</p><ul class="auth-benefits"><li>Role-specific administrator and teacher dashboards</li><li>Conflict-safe approvals and complete history</li><li>Local sessions with CSRF and rate-limit protection</li><li>Printable reports and same-origin live updates</li></ul><small style="color:#91aaa4">Authorized academic users only · AllocEdu <?= e(APP_VERSION) ?></small></section>
        <section class="auth-form-wrap"><span class="eyebrow">Your account</span><h2>Sign in</h2><p>Use your registered email and password.</p>
            <?php require APP_PATH . '/Views/_errors.php'; ?>
            <form method="post" action="<?= e(url('login')) ?>"><?= csrfField() ?>
                <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="username" placeholder="you@example.com" autofocus></div>
                <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"></div>
                <button class="button button-primary button-block button-large" type="submit">Sign in securely →</button>
            </form>
            <div class="demo-box"><strong>Demo accounts · select to fill</strong><div class="demo-accounts"><button class="demo-account" type="button" data-demo-account data-email="admin@allocedu.local" data-password="Admin@123"><b>Administrator</b> · admin@allocedu.local / Admin@123</button><button class="demo-account" type="button" data-demo-account data-email="teacher@example.com" data-password="Teacher@123"><b>Teacher</b> · teacher@example.com / Teacher@123</button><button class="demo-account" type="button" data-demo-account data-email="faculty@example.com" data-password="Faculty@123"><b>Second teacher</b> · faculty@example.com / Faculty@123</button></div></div>
            <p class="auth-switch">New teacher? <a href="<?= e(url('register')) ?>">Submit a registration</a></p>
        </section>
    </div>
</div>
<?php require APP_PATH . '/Views/layout/footer.php'; ?>
