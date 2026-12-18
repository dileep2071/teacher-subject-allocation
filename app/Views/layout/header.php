<?php
$user = $user ?? Auth::user();
$pageTitle = $pageTitle ?? 'Academic allocation, organized';
$activeNav = $activeNav ?? '';
$unreadCount = 0;
if ($user) {
    $unreadCount = (int) (Database::fetchOne('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']])['total'] ?? 0);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="AllocEdu — teacher subject allocation, workload planning, approvals and academic reports.">
    <meta name="theme-color" content="#123b3a">
    <title><?= e($pageTitle) ?> · <?= e(setting('site_name', APP_NAME)) ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="utility-bar">
    <div class="shell utility-inner">
        <span><?= e(setting('institution_name', 'Demo Institute of Technology')) ?></span>
        <span class="utility-right"><span class="pulse-dot"></span> Academic planning portal <span class="utility-divider">•</span> <?= e(setting('support_email', 'support@allocedu.local')) ?></span>
    </div>
</div>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="<?= e(url($user ? ($user['role'] === 'admin' ? 'admin-dashboard' : 'dashboard') : 'home')) ?>" aria-label="AllocEdu home">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="44" height="44">
            <span><strong>Alloc<span>Edu</span></strong><small>Teacher allocation suite</small></span>
        </a>
        <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="primary-nav"><span></span><span></span><span></span><span class="sr-only">Toggle navigation</span></button>
        <nav class="primary-nav" id="primary-nav" data-primary-nav aria-label="Primary navigation">
            <?php if (!$user): ?>
                <a class="<?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>">Home</a>
                <a class="<?= $activeNav === 'about' ? 'active' : '' ?>" href="<?= e(url('about')) ?>">About</a>
                <a class="<?= $activeNav === 'departments' ? 'active' : '' ?>" href="<?= e(url('departments')) ?>">Departments</a>
                <a class="<?= $activeNav === 'contact' ? 'active' : '' ?>" href="<?= e(url('contact')) ?>">Contact</a>
            <?php elseif ($user['role'] === 'admin'): ?>
                <a class="<?= $activeNav === 'admin-dashboard' ? 'active' : '' ?>" href="<?= e(url('admin-dashboard')) ?>">Dashboard</a>
                <a class="<?= $activeNav === 'admin-allocations' ? 'active' : '' ?>" href="<?= e(url('admin-allocations')) ?>">Allocations</a>
                <a class="<?= $activeNav === 'admin-teachers' ? 'active' : '' ?>" href="<?= e(url('admin-teachers')) ?>">Teachers</a>
                <a class="<?= $activeNav === 'admin-subjects' ? 'active' : '' ?>" href="<?= e(url('admin-subjects')) ?>">Subjects</a>
                <a class="<?= $activeNav === 'admin-classes' ? 'active' : '' ?>" href="<?= e(url('admin-classes')) ?>">Classes</a>
                <a class="<?= $activeNav === 'admin-reports' ? 'active' : '' ?>" href="<?= e(url('admin-reports')) ?>">Reports</a>
                <details class="nav-more">
                    <summary>Manage <span aria-hidden="true">▾</span></summary>
                    <div class="nav-dropdown">
                        <a href="<?= e(url('admin-departments')) ?>">Departments</a>
                        <a href="<?= e(url('admin-academic-years')) ?>">Academic years</a>
                        <a href="<?= e(url('admin-messages')) ?>">Messages</a>
                        <a href="<?= e(url('admin-settings')) ?>">Settings</a>
                    </div>
                </details>
            <?php else: ?>
                <a class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('dashboard')) ?>">Dashboard</a>
                <a class="<?= $activeNav === 'allocations' ? 'active' : '' ?>" href="<?= e(url('allocations')) ?>">My allocations</a>
                <a class="<?= $activeNav === 'request' ? 'active' : '' ?>" href="<?= e(url('request-allocation')) ?>">Request allocation</a>
                <a class="<?= $activeNav === 'workload' ? 'active' : '' ?>" href="<?= e(url('workload')) ?>">Workload</a>
                <a class="<?= $activeNav === 'requests' ? 'active' : '' ?>" href="<?= e(url('allocation-requests')) ?>">My requests</a>
            <?php endif; ?>
        </nav>
        <div class="header-actions">
            <?php if ($user): ?>
                <a class="notification-link" href="<?= e(url('notifications')) ?>" aria-label="Notifications<?= $unreadCount ? ', ' . $unreadCount . ' unread' : '' ?>">
                    <span aria-hidden="true">♢</span><?php if ($unreadCount): ?><b><?= $unreadCount > 99 ? '99+' : $unreadCount ?></b><?php endif; ?>
                </a>
                <details class="profile-menu">
                    <summary><span class="avatar avatar-small"><?php if ($user['avatar']): ?><img src="<?= e(avatarUrl($user['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($user['name'])) ?><?php endif; ?></span><span class="profile-summary"><strong><?= e($user['name']) ?></strong><small><?= e(ucfirst($user['role'])) ?></small></span><span aria-hidden="true">▾</span></summary>
                    <div class="nav-dropdown profile-dropdown">
                        <div class="dropdown-user"><strong><?= e($user['name']) ?></strong><span><?= e($user['email']) ?></span></div>
                        <a href="<?= e(url('profile')) ?>">My profile</a>
                        <a href="<?= e(url('notifications')) ?>">Notifications</a>
                        <form method="post" action="<?= e(url('logout')) ?>"><?= csrfField() ?><button class="link-button danger-text" type="submit">Sign out</button></form>
                    </div>
                </details>
            <?php else: ?>
                <a class="button button-ghost button-small login-link" href="<?= e(url('login')) ?>">Sign in</a>
                <a class="button button-primary button-small register-link" href="<?= e(url('register')) ?>">Teacher registration</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php foreach (flashes() as $flash): ?>
    <div class="shell flash-wrap"><div class="alert alert-<?= e(statusClass($flash['type'])) ?>" role="status" data-dismissible><span><?= e($flash['message']) ?></span><button type="button" data-dismiss aria-label="Dismiss notification">×</button></div></div>
<?php endforeach; ?>
<main id="main-content" class="<?= e($mainClass ?? '') ?>">
