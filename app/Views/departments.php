<?php $pageTitle = 'Academic departments'; $activeNav = 'departments'; require APP_PATH . '/Views/layout/header.php'; ?>
<div class="shell page-main">
    <div class="page-heading"><div><span class="eyebrow">Academic structure</span><h1>Departments & teaching resources</h1><p>Department boundaries keep teacher expertise, subject ownership, and class assignments aligned.</p></div><a class="button button-primary" href="<?= e(url('register')) ?>">Register in a department</a></div>
    <div class="grid grid-2">
        <?php foreach ($departments as $department): ?><article class="card department-card"><div class="profile-header"><span class="department-code"><?= e($department['code']) ?></span><div><h2><?= e($department['name']) ?></h2><p><?= e($department['description']) ?></p></div></div><div class="department-meta mt-2"><span><strong><?= e($department['teacher_count']) ?></strong> teachers</span><span><strong><?= e($department['subject_count']) ?></strong> subjects</span><span><strong><?= e($department['class_count']) ?></strong> classes</span></div></article><?php endforeach; ?>
    </div>
    <div class="alert alert-info mt-3"><span><strong>Allocation rule:</strong> a teacher can request only active subjects and classes in their own department. Administrators can maintain these academic relationships from the management workspace.</span></div>
</div>
<?php require APP_PATH . '/Views/layout/footer.php'; ?>
