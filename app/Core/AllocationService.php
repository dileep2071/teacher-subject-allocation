<?php
declare(strict_types=1);

final class AllocationService
{
    public function create(array $input, array $actor, string $status): int
    {
        if (!in_array($status, ['pending', 'active'], true)) throw new DomainException('Invalid allocation status.');
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $data = $this->inputData($input);
            $workloadStatuses = $status === 'pending' ? ['active', 'pending'] : ['active'];
            $this->assertValid($data, $workloadStatuses, null, $status === 'pending');
            $reference = $this->uniqueReference();
            $isActive = $status === 'active';
            $allocationId = Database::insert(
                'INSERT INTO allocations
                (reference, academic_year_id, teacher_id, subject_id, class_id, periods_per_week, status,
                 request_reason, admin_note, created_by, reviewed_by, reviewed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $reference, $data['academic_year_id'], $data['teacher_id'], $data['subject_id'], $data['class_id'],
                    $data['periods_per_week'], $status, $data['request_reason'], $data['admin_note'], $actor['id'],
                    $isActive ? $actor['id'] : null, $isActive ? date('Y-m-d H:i:s') : null,
                ]
            );
            $note = $isActive ? 'Allocation assigned directly by administrator' : 'Allocation preference submitted by teacher';
            Database::insert('INSERT INTO allocation_history (allocation_id, status, note, changed_by) VALUES (?, ?, ?, ?)',
                [$allocationId, $status, $note, $actor['id']]);
            notifyUser((int) $data['teacher_id'], 'Allocation ' . $reference,
                $isActive ? 'A new subject allocation is active for you.' : 'Your allocation preference is pending administrator review.',
                $isActive ? 'success' : 'info');
            if (!$isActive) notifyAdmins('New allocation request ' . $reference, 'A teacher preference is awaiting review.');
            $pdo->commit();
            logActivity('allocation_create', 'Allocation ' . $reference . ' created as ' . $status, (int) $actor['id']);
            return $allocationId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function review(int $allocationId, string $newStatus, array $admin, string $note): array
    {
        if (!in_array($newStatus, ['active', 'rejected', 'cancelled'], true)) throw new DomainException('Invalid review action.');
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $allocation = Database::fetchOne('SELECT * FROM allocations WHERE id = ? FOR UPDATE', [$allocationId]);
            if (!$allocation) throw new DomainException('Allocation not found.');
            $oldStatus = $allocation['status'];
            if (in_array($newStatus, ['active', 'rejected'], true) && $oldStatus !== 'pending') {
                throw new DomainException('Only pending requests can be approved or rejected.');
            }
            if ($newStatus === 'cancelled' && $oldStatus !== 'active') {
                throw new DomainException('Only active allocations can be cancelled.');
            }
            if ($newStatus === 'active') {
                $this->assertValid([
                    'academic_year_id' => $allocation['academic_year_id'], 'teacher_id' => $allocation['teacher_id'],
                    'subject_id' => $allocation['subject_id'], 'class_id' => $allocation['class_id'],
                    'periods_per_week' => $allocation['periods_per_week'], 'request_reason' => $allocation['request_reason'],
                    'admin_note' => $note,
                ], ['active'], $allocationId, false);
            }
            Database::query('UPDATE allocations SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?',
                [$newStatus, $note !== '' ? $note : null, $admin['id'], date('Y-m-d H:i:s'), $allocationId]);
            $historyNote = $note !== '' ? $note : 'Status changed from ' . statusLabel($oldStatus) . ' to ' . statusLabel($newStatus);
            Database::insert('INSERT INTO allocation_history (allocation_id, status, note, changed_by) VALUES (?, ?, ?, ?)',
                [$allocationId, $newStatus, $historyNote, $admin['id']]);
            notifyUser((int) $allocation['teacher_id'], 'Allocation ' . $allocation['reference'] . ' updated',
                'Status: ' . statusLabel($newStatus) . ($note !== '' ? '. Note: ' . $note : '.'),
                $newStatus === 'active' ? 'success' : 'warning');
            $pdo->commit();
            logActivity('allocation_review', 'Allocation ' . $allocation['reference'] . ' changed to ' . $newStatus, (int) $admin['id']);
            return ['reference' => $allocation['reference'], 'status' => $newStatus];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function cancelOwnRequest(int $allocationId, array $teacher): string
    {
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $allocation = Database::fetchOne('SELECT * FROM allocations WHERE id = ? AND teacher_id = ? FOR UPDATE', [$allocationId, $teacher['id']]);
            if (!$allocation) throw new DomainException('Allocation request not found.');
            if ($allocation['status'] !== 'pending') throw new DomainException('Only your pending requests can be cancelled.');
            Database::query('UPDATE allocations SET status = "cancelled" WHERE id = ?', [$allocationId]);
            Database::insert('INSERT INTO allocation_history (allocation_id, status, note, changed_by) VALUES (?, "cancelled", ?, ?)',
                [$allocationId, 'Request cancelled by teacher before administrator review', $teacher['id']]);
            $pdo->commit();
            logActivity('allocation_request_cancel', 'Request ' . $allocation['reference'] . ' cancelled', (int) $teacher['id']);
            return $allocation['reference'];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function find(int $id): ?array
    {
        if ($id < 1) return null;
        return Database::fetchOne(
            'SELECT a.*, u.name AS teacher_name, u.email AS teacher_email, u.phone AS teacher_phone,
                    u.employee_id, u.max_periods, u.qualification,
                    s.name AS subject_name, s.code AS subject_code, s.subject_type, s.weekly_periods AS required_periods, s.credits,
                    c.name AS class_name, c.program, c.year_level, c.section, c.strength,
                    y.name AS academic_year, y.start_date AS year_start, y.end_date AS year_end,
                    sd.name AS subject_department, cd.name AS class_department, td.name AS teacher_department,
                    creator.name AS created_by_name, reviewer.name AS reviewed_by_name
             FROM allocations a
             JOIN users u ON u.id = a.teacher_id
             JOIN subjects s ON s.id = a.subject_id
             JOIN classes c ON c.id = a.class_id
             JOIN academic_years y ON y.id = a.academic_year_id
             JOIN departments sd ON sd.id = s.department_id
             JOIN departments cd ON cd.id = c.department_id
             JOIN departments td ON td.id = u.department_id
             LEFT JOIN users creator ON creator.id = a.created_by
             LEFT JOIN users reviewer ON reviewer.id = a.reviewed_by
             WHERE a.id = ? LIMIT 1',
            [$id]
        );
    }

    private function inputData(array $input): array
    {
        $data = [];
        foreach (['academic_year_id', 'teacher_id', 'subject_id', 'class_id'] as $key) {
            $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) throw new DomainException('Select a valid academic year, teacher, subject, and class.');
            $data[$key] = $value;
        }
        $periods = filter_var($input['periods_per_week'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 40]]);
        if ($periods === false) throw new DomainException('Weekly periods must be between 1 and 40.');
        $data['periods_per_week'] = $periods;
        $data['request_reason'] = trim((string) ($input['request_reason'] ?? ''));
        $data['admin_note'] = trim((string) ($input['admin_note'] ?? ''));
        return $data;
    }

    private function assertValid(array $data, array $workloadStatuses, ?int $excludeId, bool $teacherRequest): void
    {
        $year = Database::fetchOne('SELECT * FROM academic_years WHERE id = ? FOR UPDATE', [$data['academic_year_id']]);
        if (!$year) throw new DomainException('Academic year not found.');
        if ($teacherRequest && !(int) $year['is_current']) throw new DomainException('Teachers can submit requests only for the current academic year.');
        if ($year['end_date'] < date('Y-m-d')) throw new DomainException('A completed academic year cannot receive new allocations.');

        $teacher = Database::fetchOne("SELECT * FROM users WHERE id = ? AND role = 'teacher' FOR UPDATE", [$data['teacher_id']]);
        $subject = Database::fetchOne('SELECT * FROM subjects WHERE id = ? FOR UPDATE', [$data['subject_id']]);
        $class = Database::fetchOne('SELECT * FROM classes WHERE id = ? FOR UPDATE', [$data['class_id']]);
        if (!$teacher || $teacher['status'] !== 'active') throw new DomainException('Select an active teacher account.');
        if (!$subject || !(int) $subject['is_active']) throw new DomainException('Select an active subject.');
        if (!$class || !(int) $class['is_active']) throw new DomainException('Select an active class.');
        if ((int) $teacher['max_periods'] < 1) throw new DomainException('The teacher has no weekly workload allowance.');
        if ((int) $teacher['department_id'] !== (int) $subject['department_id'] || (int) $subject['department_id'] !== (int) $class['department_id']) {
            throw new DomainException('Teacher, subject, and class must belong to the same department.');
        }
        if ($data['periods_per_week'] > (int) $subject['weekly_periods']) {
            throw new DomainException('Periods exceed the subject requirement of ' . $subject['weekly_periods'] . ' per week.');
        }
        if ($teacherRequest && strlen($data['request_reason']) < 10) {
            throw new DomainException('Explain the allocation preference in at least 10 characters.');
        }

        $duplicate = Database::fetchOne(
            'SELECT id, reference FROM allocations WHERE academic_year_id = ? AND teacher_id = ? AND subject_id = ? AND class_id = ?
             AND status IN ("pending", "active")' . ($excludeId ? ' AND id <> ' . (int) $excludeId : '') . ' LIMIT 1',
            [$data['academic_year_id'], $data['teacher_id'], $data['subject_id'], $data['class_id']]
        );
        if ($duplicate) throw new DomainException('This teacher already has a pending/active allocation for that class and subject (' . $duplicate['reference'] . ').');

        [$workloadSql, $workloadParams] = $this->periodSumSql(
            'teacher_id = ? AND academic_year_id = ?', [$data['teacher_id'], $data['academic_year_id']], $workloadStatuses, $excludeId
        );
        $used = (int) (Database::fetchOne('SELECT COALESCE(SUM(periods_per_week),0) AS total FROM allocations WHERE ' . $workloadSql, $workloadParams)['total'] ?? 0);
        if ($used + $data['periods_per_week'] > (int) $teacher['max_periods']) {
            throw new DomainException('Workload limit exceeded. Teacher has ' . $used . ' of ' . $teacher['max_periods'] . ' periods assigned; only ' . max(0, (int) $teacher['max_periods'] - $used) . ' remain.');
        }

        [$coverageSql, $coverageParams] = $this->periodSumSql(
            'class_id = ? AND subject_id = ? AND academic_year_id = ?',
            [$data['class_id'], $data['subject_id'], $data['academic_year_id']], $workloadStatuses, $excludeId
        );
        $covered = (int) (Database::fetchOne('SELECT COALESCE(SUM(periods_per_week),0) AS total FROM allocations WHERE ' . $coverageSql, $coverageParams)['total'] ?? 0);
        if ($covered + $data['periods_per_week'] > (int) $subject['weekly_periods']) {
            throw new DomainException('Subject coverage exceeded. ' . $covered . ' of ' . $subject['weekly_periods'] . ' weekly periods are already assigned for this class.');
        }
    }

    private function periodSumSql(string $where, array $params, array $statuses, ?int $excludeId): array
    {
        $allowed = array_values(array_intersect(['active', 'pending'], $statuses));
        if (!$allowed) throw new DomainException('Invalid workload status filter.');
        $where .= ' AND status IN (' . implode(',', array_fill(0, count($allowed), '?')) . ')';
        $params = array_merge($params, $allowed);
        if ($excludeId) {
            $where .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        return [$where, $params];
    }

    private function uniqueReference(): string
    {
        do { $reference = generateAllocationRef(); }
        while (Database::fetchOne('SELECT id FROM allocations WHERE reference = ?', [$reference]));
        return $reference;
    }
}
