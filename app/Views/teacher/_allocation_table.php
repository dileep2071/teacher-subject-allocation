<?php $compactTable = $compactTable ?? false; ?>
<?php if ($allocations): ?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Subject & class</th><?php if (!$compactTable): ?><th>Academic year</th><?php endif; ?><th>Periods</th><th>Status</th><?php if (!$compactTable): ?><th>Submitted</th><?php endif; ?><th class="text-right">Action</th></tr></thead><tbody>
<?php foreach ($allocations as $allocation): ?><tr>
    <td><strong><?= e($allocation['reference']) ?></strong></td>
    <td><div class="primary-cell"><strong><?= e($allocation['subject_name']) ?></strong><small><?= e($allocation['subject_code']) ?> · <?= e($allocation['class_name']) ?> · <?= e($allocation['department_name']) ?></small></div></td>
    <?php if (!$compactTable): ?><td><?= e($allocation['academic_year']) ?></td><?php endif; ?>
    <td><strong><?= e($allocation['periods_per_week']) ?></strong> / week<br><small class="text-muted">of <?= e($allocation['required_periods']) ?> required</small></td>
    <td><span class="badge badge-<?= e(statusClass($allocation['status'])) ?>"><?= e(statusLabel($allocation['status'])) ?></span></td>
    <?php if (!$compactTable): ?><td><?= e(formatDate($allocation['created_at'], 'd M Y')) ?><br><small class="text-muted"><?= e(formatDate($allocation['created_at'], 'h:i A')) ?></small></td><?php endif; ?>
    <td><div class="table-actions"><a class="button button-secondary button-small" href="<?= e(url('allocation-details', ['id' => $allocation['id']])) ?>">View</a></div></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><div class="empty-icon">AL</div><h3>No allocations found</h3><p>Try another academic year or filter, or submit a new subject preference for administrator review.</p><a class="button button-primary button-small" href="<?= e(url('request-allocation')) ?>">Request an allocation</a></div><?php endif; ?>
