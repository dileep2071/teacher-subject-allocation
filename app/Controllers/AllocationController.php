<?php
declare(strict_types=1);

final class AllocationController
{
    private AllocationService $service;
    public function __construct() { $this->service = new AllocationService(); }

    public function dashboard(): void
    {
        $user = Auth::requireRole('teacher');
        $year = currentAcademicYear();
        $yearId = (int) ($year['id'] ?? 0);
        $stats = Database::fetchOne("SELECT COUNT(CASE WHEN status = 'active' THEN 1 END) AS active,
            COALESCE(SUM(CASE WHEN status = 'active' THEN periods_per_week ELSE 0 END),0) AS periods,
            COUNT(DISTINCT CASE WHEN status = 'active' THEN subject_id END) AS subjects,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending
            FROM allocations WHERE teacher_id = ? AND academic_year_id = ?", [$user['id'], $yearId]);
        $allocations = $year ? $this->teacherAllocations((int) $user['id'], (int) $year['id'], 5) : [];
        $notifications = Database::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 5', [$user['id']]);
        render('teacher/dashboard', compact('user', 'year', 'stats', 'allocations', 'notifications'));
    }

    public function index(): void
    {
        $user = Auth::requireRole('teacher');
        $years = Database::fetchAll('SELECT * FROM academic_years ORDER BY start_date DESC');
        $yearId = (int) ($_GET['year'] ?? (currentAcademicYear()['id'] ?? 0));
        $status = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));
        if (!in_array($status, ['all', 'pending', 'active', 'rejected', 'cancelled'], true)) $status = 'all';
        $where = ['a.teacher_id = ?', 'a.academic_year_id = ?'];
        $params = [$user['id'], $yearId];
        if ($status !== 'all') { $where[] = 'a.status = ?'; $params[] = $status; }
        if ($search !== '') { $where[] = '(a.reference LIKE ? OR s.name LIKE ? OR s.code LIKE ? OR c.name LIKE ?)'; for ($i = 0; $i < 4; $i++) $params[] = '%' . $search . '%'; }
        $allocations = Database::fetchAll($this->listSelect() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY a.created_at DESC LIMIT 200', $params);
        render('teacher/allocations', compact('user', 'allocations', 'years', 'yearId', 'status', 'search'));
    }

    public function requestForm(): void
    {
        $user = Auth::requireRole('teacher');
        $year = currentAcademicYear();
        [$subjects, $classes] = $this->teacherOptions($user);
        $old = ['academic_year_id' => $year['id'] ?? '', 'subject_id' => '', 'class_id' => '', 'periods_per_week' => 1, 'request_reason' => ''];
        render('teacher/request_allocation', ['user' => $user, 'year' => $year, 'subjects' => $subjects, 'classes' => $classes, 'old' => $old, 'errors' => []]);
    }

    public function storeRequest(): void
    {
        $user = Auth::requireRole('teacher');
        if (!isPost()) redirect('request-allocation');
        verifyCsrf();
        $old = ['academic_year_id' => $_POST['academic_year_id'] ?? '', 'subject_id' => $_POST['subject_id'] ?? '', 'class_id' => $_POST['class_id'] ?? '', 'periods_per_week' => $_POST['periods_per_week'] ?? 1, 'request_reason' => trim((string) ($_POST['request_reason'] ?? ''))];
        $year = currentAcademicYear();
        [$subjects, $classes] = $this->teacherOptions($user);
        try {
            $input = array_merge($old, ['teacher_id' => $user['id']]);
            $id = $this->service->create($input, $user, 'pending');
            flash('success', 'Allocation preference submitted for administrator review.');
            redirect('allocation-details', ['id' => $id]);
        } catch (DomainException $exception) {
            $errors = [$exception->getMessage()];
            render('teacher/request_allocation', compact('user', 'year', 'subjects', 'classes', 'old', 'errors'));
        }
    }

    public function requests(): void
    {
        $user = Auth::requireRole('teacher');
        $requests = Database::fetchAll($this->listSelect() . ' WHERE a.created_by = ? ORDER BY a.created_at DESC LIMIT 200', [$user['id']]);
        render('teacher/requests', compact('user', 'requests'));
    }

    public function show(): void
    {
        $user = Auth::requireRole('teacher');
        $allocation = $this->service->find((int) ($_GET['id'] ?? 0));
        if (!$allocation) { http_response_code(404); render('errors/404'); return; }
        if ((int) $allocation['teacher_id'] !== (int) $user['id']) { http_response_code(403); render('errors/403'); return; }
        $history = allocationHistory((int) $allocation['id']);
        render('teacher/allocation_details', compact('user', 'allocation', 'history'));
    }

    public function cancelRequest(): void
    {
        $user = Auth::requireRole('teacher');
        if (!isPost()) redirect('requests');
        verifyCsrf();
        $id = (int) ($_POST['allocation_id'] ?? 0);
        try {
            $reference = $this->service->cancelOwnRequest($id, $user);
            flash('success', 'Request ' . $reference . ' was cancelled.');
        } catch (DomainException $exception) { flash('danger', $exception->getMessage()); }
        redirect('allocation-details', ['id' => $id]);
    }

    public function workload(): void
    {
        $user = Auth::requireRole('teacher');
        $years = Database::fetchAll('SELECT * FROM academic_years ORDER BY start_date DESC');
        $yearId = (int) ($_GET['year'] ?? (currentAcademicYear()['id'] ?? 0));
        $year = Database::fetchOne('SELECT * FROM academic_years WHERE id = ?', [$yearId]);
        $allocations = Database::fetchAll($this->listSelect() . ' WHERE a.teacher_id = ? AND a.academic_year_id = ? AND a.status = "active" ORDER BY s.name, c.name', [$user['id'], $yearId]);
        $periods = array_sum(array_map(static fn($row) => (int) $row['periods_per_week'], $allocations));
        render('teacher/workload', compact('user', 'years', 'yearId', 'year', 'allocations', 'periods'));
    }

    public function statusApi(): void
    {
        $user = Auth::user();
        if (!$user) jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
        $allocation = $this->service->find((int) ($_GET['id'] ?? 0));
        if (!$allocation || ($user['role'] !== 'admin' && (int) $allocation['teacher_id'] !== (int) $user['id'])) jsonResponse(['success' => false, 'message' => 'Allocation not found'], 404);
        $history = array_map(static fn(array $row): array => ['status' => $row['status'], 'label' => statusLabel($row['status']), 'note' => $row['note'], 'date' => formatDate($row['created_at'], 'd M Y, h:i A')], allocationHistory((int) $allocation['id']));
        jsonResponse(['success' => true, 'allocation' => ['reference' => $allocation['reference'], 'status' => $allocation['status'], 'status_label' => statusLabel($allocation['status']), 'status_class' => statusClass($allocation['status']), 'updated_at' => formatDate($allocation['updated_at'], 'd M Y, h:i A')], 'history' => $history]);
    }

    private function teacherOptions(array $user): array
    {
        $departmentId = (int) ($user['department_id'] ?? 0);
        $subjects = Database::fetchAll('SELECT * FROM subjects WHERE department_id = ? AND is_active = 1 ORDER BY name', [$departmentId]);
        $classes = Database::fetchAll('SELECT * FROM classes WHERE department_id = ? AND is_active = 1 ORDER BY year_level, name', [$departmentId]);
        return [$subjects, $classes];
    }

    private function teacherAllocations(int $teacherId, int $yearId, int $limit): array
    {
        return Database::fetchAll($this->listSelect() . ' WHERE a.teacher_id = ? AND a.academic_year_id = ? ORDER BY a.created_at DESC LIMIT ' . max(1, $limit), [$teacherId, $yearId]);
    }

    private function listSelect(): string
    {
        return 'SELECT a.*, u.name AS teacher_name, u.employee_id, s.name AS subject_name, s.code AS subject_code,
                s.subject_type, s.weekly_periods AS required_periods, c.name AS class_name, c.program, c.year_level,
                y.name AS academic_year, d.name AS department_name
                FROM allocations a JOIN users u ON u.id = a.teacher_id JOIN subjects s ON s.id = a.subject_id
                JOIN classes c ON c.id = a.class_id JOIN academic_years y ON y.id = a.academic_year_id
                JOIN departments d ON d.id = s.department_id';
    }
}
