<?php $pageTitle = 'My allocation requests'; $activeNav = 'requests'; require APP_PATH . '/Views/layout/header.php'; ?>
<div class="shell page-main">
    <div class="page-heading"><div><span class="eyebrow">Preference tracker</span><h1>My allocation requests</h1><p>Follow submitted preferences and cancel a request while it is still pending.</p></div><a class="button button-primary" href="<?= e(url('request-allocation')) ?>">+ New request</a></div>
    <div class="alert alert-info"><span>Pending requests are visible to administrators. Cancelling preserves the record and its history; it does not delete the academic audit trail.</span></div>
    <section class="card mt-2"><div class="card-header"><h2>Submitted by me</h2><span class="badge badge-neutral"><?= count($requests) ?> total</span></div><?php $allocations = $requests; require APP_PATH . '/Views/teacher/_allocation_table.php'; ?></section>
</div>
<?php require APP_PATH . '/Views/layout/footer.php'; ?>
