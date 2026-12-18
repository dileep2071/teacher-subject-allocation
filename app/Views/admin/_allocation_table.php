<?php $compactTable = $compactTable ?? false; ?>
<?php if ($allocations): ?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Teacher</th><th>Subject & class</th><?php if (!$compactTable): ?><th>Department</th><?php endif; ?><th>Periods</th><th>Status</th><th class="text-right">Action</th></tr></thead><tbody>
<?php foreach ($allocations as $allocation): ?><tr>
    <td><strong><?= e($allocation['reference']) ?></strong><br><small class="text-muted"><?= e($allocation['academic_year']) ?></small></td>
    <td><div class="primary-cell"><strong><?= e($allocation['teacher_name']) ?></strong><small><?= e($allocation['employee_id']) ?></small></div></td>
    <td><div class="primary-cell"><strong><?= e($allocation['subject_name']) ?></strong><small><?= e($allocation['subject_code']) ?> · <?= e($allocation['class_name']) ?></small></div></td>
    <?php if (!$compactTable): ?><td><?= e($allocation['department_name']) ?></td><?php endif; ?>
    <td><strong><?= e($allocation['periods_per_week']) ?></strong> / week<br><small class="text-muted">of <?= e($allocation['required_periods']) ?></small></td>
    <td><span class="badge badge-<?= e(statusClass($allocation['status'])) ?>"><?= e(statusLabel($allocation['status'])) ?></span><br><small class="text-muted"><?= e(formatDate($allocation['created_at'], 'd M Y')) ?></small></td>
    <td><div class="table-actions"><a class="button button-secondary button-small" href="<?= e(url('admin-allocation-details', ['id' => $allocation['id']])) ?>"><?= $allocation['status'] === 'pending' ? 'Review' : 'View' ?></a></div></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><div class="empty-icon">AL</div><h3>No allocation records found</h3><p>Change the filters or create a new validated allocation.</p><a class="button button-primary button-small" href="<?= e(url('admin-allocation-create')) ?>">Create allocation</a></div><?php endif; ?>
