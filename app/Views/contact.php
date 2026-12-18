<?php $pageTitle = 'Contact academic support'; $activeNav = 'contact'; require APP_PATH . '/Views/layout/header.php'; ?>
<div class="shell page-main">
    <div class="page-heading"><div><span class="eyebrow">Academic support</span><h1>Let’s resolve the scheduling question.</h1><p>Send a message to the local academic coordinator. Messages are stored in the administrator’s AllocEdu workspace.</p></div></div>
    <div class="profile-layout">
        <section class="card"><div class="card-header"><div><h2>Send a message</h2><p>All fields marked required help the coordinator route your query.</p></div></div><div class="card-body">
            <?php require APP_PATH . '/Views/_errors.php'; ?>
            <form method="post" action="<?= e(url('contact')) ?>"><?= csrfField() ?>
                <div class="field-row"><div class="field"><label for="name">Your name *</label><input id="name" name="name" value="<?= e($old['name']) ?>" required maxlength="100" autocomplete="name"></div><div class="field"><label for="email">Email address *</label><input id="email" type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150" autocomplete="email"></div></div>
                <div class="field-row"><div class="field"><label for="phone">Phone <span class="optional">(optional)</span></label><input id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="20" autocomplete="tel"></div><div class="field"><label for="subject">Subject *</label><input id="subject" name="subject" value="<?= e($old['subject']) ?>" required maxlength="150" placeholder="e.g. Allocation approval query"></div></div>
                <div class="field"><label for="message">How can we help? *</label><textarea id="message" name="message" required minlength="10" maxlength="5000" placeholder="Include the allocation reference or academic year, if relevant."><?= e($old['message']) ?></textarea></div>
                <div class="form-actions"><button class="button button-primary" type="submit">Send message →</button><span class="text-small text-muted">No external email service is used in this demo.</span></div>
            </form>
        </div></section>
        <aside class="stack"><div class="help-panel"><span class="eyebrow" style="color:#9fe0cd">Coordinator details</span><h3><?= e(setting('institution_name', 'Demo Institute of Technology')) ?></h3><p><?= e(setting('address', 'Tirupati, Andhra Pradesh, India')) ?></p><ul><li><strong>Email</strong><br><?= e(setting('support_email', 'support@allocedu.local')) ?></li><li><strong>Phone</strong><br><?= e(setting('support_phone', '+91 90000 00000')) ?></li><li><strong>Support hours</strong><br>Monday–Friday, 09:00–16:00</li></ul></div><div class="card card-pad"><h3>Before you write</h3><p class="text-small">For sign-in problems, include your registered email. For an allocation question, include its AL reference. Never send your password.</p></div></aside>
    </div>
</div>
<?php require APP_PATH . '/Views/layout/footer.php'; ?>
