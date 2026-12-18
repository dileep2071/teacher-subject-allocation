<?php
declare(strict_types=1);

final class AdminController
{
    private AllocationService $service;
    public function __construct() { $this->service = new AllocationService(); }

    public function dashboard(): void
    {
        $user = Auth::requireRole('admin');
        $year = currentAcademicYear();
        $yearId = (int) ($year['id'] ?? 0);
        $stats = $this->stats($yearId);
        $recent = Database::fetchAll($this->listSelect() . ' ORDER BY a.created_at DESC LIMIT 8');
        $pending = $year ? Database::fetchAll($this->listSelect() . ' WHERE a.academic_year_id = ? AND a.status = "pending" ORDER BY a.created_at ASC LIMIT 6', [$yearId]) : [];
        $workload = Database::fetchAll('SELECT u.id, u.name, u.max_periods, d.name AS department_name,
            (SELECT COALESCE(SUM(a.periods_per_week),0) FROM allocations a WHERE a.teacher_id = u.id AND a.academic_year_id = ? AND a.status = "active") AS periods
            FROM users u JOIN departments d ON d.id = u.department_id WHERE u.role = "teacher" AND u.status = "active"
            ORDER BY periods DESC, u.name LIMIT 8', [$yearId]);
        $departments = Database::fetchAll('SELECT d.name, COUNT(a.id) AS allocations, COALESCE(SUM(a.periods_per_week),0) AS periods
            FROM departments d LEFT JOIN subjects s ON s.department_id = d.id
            LEFT JOIN allocations a ON a.subject_id = s.id AND a.academic_year_id = ? AND a.status = "active"
            GROUP BY d.id, d.name ORDER BY d.name', [$yearId]);
        $unreadMessages = (int) (Database::fetchOne('SELECT COUNT(*) AS total FROM contact_messages WHERE status = "new"')['total'] ?? 0);
        render('admin/dashboard', compact('user', 'year', 'stats', 'recent', 'pending', 'workload', 'departments', 'unreadMessages'));
    }

    public function allocations(): void
    {
        $user = Auth::requireRole('admin');
        $years = Database::fetchAll('SELECT * FROM academic_years ORDER BY start_date DESC');
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $yearId = (int) ($_GET['year'] ?? (currentAcademicYear()['id'] ?? 0));
        $departmentId = (int) ($_GET['department'] ?? 0);
        $status = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));
        if (!in_array($status, ['all', 'pending', 'active', 'rejected', 'cancelled'], true)) $status = 'all';
        $where = ['a.academic_year_id = ?'];
        $params = [$yearId];
        if ($departmentId) { $where[] = 's.department_id = ?'; $params[] = $departmentId; }
        if ($status !== 'all') { $where[] = 'a.status = ?'; $params[] = $status; }
        if ($search !== '') {
            $where[] = '(a.reference LIKE ? OR u.name LIKE ? OR u.employee_id LIKE ? OR s.name LIKE ? OR s.code LIKE ? OR c.name LIKE ?)';
            for ($i = 0; $i < 6; $i++) $params[] = '%' . $search . '%';
        }
        $allocations = Database::fetchAll($this->listSelect() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY a.created_at DESC LIMIT 300', $params);
        render('admin/allocations', compact('user', 'allocations', 'years', 'departments', 'yearId', 'departmentId', 'status', 'search'));
    }

    public function createAllocation(): void
    {
        $user = Auth::requireRole('admin');
        $options = $this->formOptions();
        $old = ['academic_year_id' => currentAcademicYear()['id'] ?? '', 'teacher_id' => '', 'subject_id' => '', 'class_id' => '', 'periods_per_week' => 1, 'admin_note' => ''];
        render('admin/allocation_form', ['user' => $user, 'old' => $old, 'errors' => []] + $options);
    }

    public function storeAllocation(): void
    {
        $user = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-allocation-create');
        verifyCsrf();
        $old = ['academic_year_id' => $_POST['academic_year_id'] ?? '', 'teacher_id' => $_POST['teacher_id'] ?? '', 'subject_id' => $_POST['subject_id'] ?? '', 'class_id' => $_POST['class_id'] ?? '', 'periods_per_week' => $_POST['periods_per_week'] ?? 1, 'admin_note' => trim((string) ($_POST['admin_note'] ?? ''))];
        try {
            $id = $this->service->create($old, $user, 'active');
            flash('success', 'Allocation created and activated successfully.');
            redirect('admin-allocation-details', ['id' => $id]);
        } catch (DomainException $exception) {
            $errors = [$exception->getMessage()];
            render('admin/allocation_form', ['user' => $user, 'old' => $old, 'errors' => $errors] + $this->formOptions());
        }
    }

    public function allocationDetails(): void
    {
        $user = Auth::requireRole('admin');
        $allocation = $this->service->find((int) ($_GET['id'] ?? 0));
        if (!$allocation) { http_response_code(404); render('errors/404'); return; }
        $history = allocationHistory((int) $allocation['id']);
        render('admin/allocation_details', compact('user', 'allocation', 'history'));
    }

    public function updateStatus(): void
    {
        $user = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-allocations');
        verifyCsrf();
        $id = (int) ($_POST['allocation_id'] ?? 0);
        try {
            $result = $this->service->review($id, (string) ($_POST['status'] ?? ''), $user, trim((string) ($_POST['admin_note'] ?? '')));
            flash('success', 'Allocation ' . $result['reference'] . ' marked ' . $result['status'] . '. Workload and coverage were revalidated.');
        } catch (DomainException $exception) { flash('danger', $exception->getMessage()); }
        redirect('admin-allocation-details', ['id' => $id]);
    }

    public function messages(): void
    {
        $user = Auth::requireRole('admin');
        $selectedId = (int) ($_GET['id'] ?? 0);
        $messages = Database::fetchAll('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 200');
        $selected = $selectedId ? Database::fetchOne('SELECT * FROM contact_messages WHERE id = ?', [$selectedId]) : null;
        if ($selected && $selected['status'] === 'new') {
            Database::query('UPDATE contact_messages SET status = "read" WHERE id = ?', [$selectedId]);
            $selected['status'] = 'read';
        }
        render('admin/messages', compact('user', 'messages', 'selected'));
    }

    public function updateMessage(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-messages');
        verifyCsrf();
        $id = (int) ($_POST['message_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'read');
        if (!in_array($status, ['new', 'read', 'replied'], true)) flash('danger', 'Invalid message status.');
        else {
            Database::query('UPDATE contact_messages SET status = ? WHERE id = ?', [$status, $id]);
            logActivity('message_update', 'Contact message #' . $id . ' marked ' . $status, (int) $admin['id']);
            flash('success', 'Message status updated.');
        }
        redirect('admin-messages', ['id' => $id]);
    }

    public function reports(): void
    {
        $user = Auth::requireRole('admin');
        $years = Database::fetchAll('SELECT * FROM academic_years ORDER BY start_date DESC');
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $yearId = (int) ($_GET['year'] ?? (currentAcademicYear()['id'] ?? 0));
        $departmentId = (int) ($_GET['department'] ?? 0);
        $year = Database::fetchOne('SELECT * FROM academic_years WHERE id = ?', [$yearId]);
        $deptSql = $departmentId ? ' AND s.department_id = ?' : '';
        $params = $departmentId ? [$yearId, $departmentId] : [$yearId];
        $summary = Database::fetchOne("SELECT COUNT(CASE WHEN a.status = 'active' THEN 1 END) AS active,
            COALESCE(SUM(CASE WHEN a.status = 'active' THEN a.periods_per_week ELSE 0 END),0) AS periods,
            COUNT(DISTINCT CASE WHEN a.status = 'active' THEN a.teacher_id END) AS teachers,
            COUNT(CASE WHEN a.status = 'pending' THEN 1 END) AS pending
            FROM allocations a JOIN subjects s ON s.id = a.subject_id WHERE a.academic_year_id = ?" . $deptSql, $params);
        $workloadParams = [$yearId];
        $workloadDept = '';
        if ($departmentId) { $workloadDept = ' AND u.department_id = ?'; $workloadParams[] = $departmentId; }
        $workload = Database::fetchAll('SELECT u.id, u.name, u.employee_id, u.max_periods, d.name AS department_name,
            COUNT(a.id) AS allocations, COALESCE(SUM(a.periods_per_week),0) AS periods
            FROM users u JOIN departments d ON d.id = u.department_id
            LEFT JOIN allocations a ON a.teacher_id = u.id AND a.academic_year_id = ? AND a.status = "active"
            WHERE u.role = "teacher" AND u.status = "active"' . $workloadDept . '
            GROUP BY u.id, u.name, u.employee_id, u.max_periods, d.name ORDER BY periods DESC, u.name', $workloadParams);
        $coverage = Database::fetchAll('SELECT c.name AS class_name, s.name AS subject_name, s.code AS subject_code,
            s.weekly_periods AS required, COALESCE(SUM(a.periods_per_week),0) AS assigned
            FROM classes c JOIN subjects s ON s.department_id = c.department_id AND s.is_active = 1
            LEFT JOIN allocations a ON a.class_id = c.id AND a.subject_id = s.id AND a.academic_year_id = ? AND a.status = "active"
            WHERE c.is_active = 1' . ($departmentId ? ' AND c.department_id = ?' : '') . '
            GROUP BY c.id, c.name, s.id, s.name, s.code, s.weekly_periods ORDER BY c.name, s.name',
            $departmentId ? [$yearId, $departmentId] : [$yearId]);
        $logs = Database::fetchAll('SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 30');
        render('admin/reports', compact('user', 'years', 'departments', 'yearId', 'departmentId', 'year', 'summary', 'workload', 'coverage', 'logs'));
    }

    public function exportAllocations(): void
    {
        $admin = Auth::requireRole('admin');
        $yearId = (int) ($_GET['year'] ?? (currentAcademicYear()['id'] ?? 0));
        $departmentId = (int) ($_GET['department'] ?? 0);
        $status = (string) ($_GET['status'] ?? 'all');
        if (!in_array($status, ['all', 'pending', 'active', 'rejected', 'cancelled'], true)) $status = 'all';
        $where = ['a.academic_year_id = ?'];
        $params = [$yearId];
        if ($departmentId) { $where[] = 's.department_id = ?'; $params[] = $departmentId; }
        if ($status !== 'all') { $where[] = 'a.status = ?'; $params[] = $status; }
        $rows = Database::fetchAll('SELECT a.reference, y.name AS academic_year, u.employee_id, u.name AS teacher, u.email,
            d.name AS department, s.code AS subject_code, s.name AS subject, c.name AS class, a.periods_per_week,
            a.status, a.created_at, a.reviewed_at FROM allocations a JOIN users u ON u.id = a.teacher_id
            JOIN subjects s ON s.id = a.subject_id JOIN classes c ON c.id = a.class_id JOIN academic_years y ON y.id = a.academic_year_id
            JOIN departments d ON d.id = s.department_id WHERE ' . implode(' AND ', $where) . ' ORDER BY a.created_at DESC', $params);
        logActivity('report_export', 'Allocation CSV exported for year #' . $yearId, (int) $admin['id']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="allocedu-allocations-' . $yearId . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Reference', 'Academic year', 'Employee ID', 'Teacher', 'Email', 'Department', 'Subject code', 'Subject', 'Class', 'Periods/week', 'Status', 'Created at', 'Reviewed at'], ',', '"', '');
        foreach ($rows as $row) {
            $values = array_values($row);
            foreach ($values as $index => $value) if (is_string($value) && preg_match('/^\s*[=+\-@]/', $value)) $values[$index] = "'" . $value;
            fputcsv($output, $values, ',', '"', '');
        }
        fclose($output);
        exit;
    }

    public function settings(): void
    {
        $user = Auth::requireRole('admin');
        if (isPost()) {
            verifyCsrf();
            $values = ['site_name' => trim((string) ($_POST['site_name'] ?? '')), 'institution_name' => trim((string) ($_POST['institution_name'] ?? '')), 'support_email' => strtolower(trim((string) ($_POST['support_email'] ?? ''))), 'support_phone' => trim((string) ($_POST['support_phone'] ?? '')), 'address' => trim((string) ($_POST['address'] ?? '')), 'announcement' => trim((string) ($_POST['announcement'] ?? ''))];
            if (!$values['site_name'] || !$values['institution_name'] || !filter_var($values['support_email'], FILTER_VALIDATE_EMAIL)) flash('danger', 'Enter a site name, institution name, and valid support email.');
            else {
                foreach ($values as $key => $value) Database::query('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
                logActivity('settings_update', 'Application settings updated', (int) $user['id']);
                flash('success', 'Settings saved successfully.');
                redirect('admin-settings');
            }
        }
        $settings = [];
        foreach (Database::fetchAll('SELECT setting_key, setting_value FROM settings') as $row) $settings[$row['setting_key']] = $row['setting_value'];
        render('admin/settings', compact('user', 'settings'));
    }

    public function liveApi(): void
    {
        $admin = Auth::user();
        if (!$admin || $admin['role'] !== 'admin') jsonResponse(['success' => false, 'message' => 'Administrator authentication required'], 401);
        $yearId = (int) (currentAcademicYear()['id'] ?? 0);
        $recent = Database::fetchAll('SELECT a.id, a.reference, a.status, a.periods_per_week, a.created_at, u.name AS teacher_name, s.name AS subject_name, c.name AS class_name
            FROM allocations a JOIN users u ON u.id = a.teacher_id JOIN subjects s ON s.id = a.subject_id JOIN classes c ON c.id = a.class_id ORDER BY a.created_at DESC LIMIT 8');
        jsonResponse(['success' => true, 'stats' => $this->stats($yearId), 'recent' => $recent, 'unread_messages' => (int) (Database::fetchOne('SELECT COUNT(*) AS total FROM contact_messages WHERE status = "new"')['total'] ?? 0), 'server_time' => date('d M Y, h:i:s A')]);
    }

    private function stats(int $yearId): array
    {
        return Database::fetchOne("SELECT (SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active') AS teachers,
            (SELECT COUNT(*) FROM subjects WHERE is_active = 1) AS subjects,
            (SELECT COUNT(*) FROM classes WHERE is_active = 1) AS classes,
            (SELECT COUNT(*) FROM allocations WHERE academic_year_id = ? AND status = 'active') AS active,
            (SELECT COUNT(*) FROM allocations WHERE academic_year_id = ? AND status = 'pending') AS pending,
            (SELECT COALESCE(SUM(periods_per_week),0) FROM allocations WHERE academic_year_id = ? AND status = 'active') AS periods", [$yearId, $yearId, $yearId]) ?? [];
    }

    private function formOptions(): array
    {
        return [
            'years' => Database::fetchAll('SELECT * FROM academic_years WHERE end_date >= CURDATE() ORDER BY start_date DESC'),
            'teachers' => Database::fetchAll('SELECT u.*, d.name AS department_name, (SELECT COALESCE(SUM(a.periods_per_week),0) FROM allocations a WHERE a.teacher_id = u.id AND a.academic_year_id = (SELECT id FROM academic_years WHERE is_current = 1 ORDER BY id DESC LIMIT 1) AND a.status = "active") AS workload FROM users u JOIN departments d ON d.id = u.department_id WHERE u.role = "teacher" AND u.status = "active" ORDER BY d.name, u.name'),
            'subjects' => Database::fetchAll('SELECT s.*, d.name AS department_name FROM subjects s JOIN departments d ON d.id = s.department_id WHERE s.is_active = 1 ORDER BY d.name, s.name'),
            'classes' => Database::fetchAll('SELECT c.*, d.name AS department_name FROM classes c JOIN departments d ON d.id = c.department_id WHERE c.is_active = 1 ORDER BY d.name, c.year_level, c.name'),
        ];
    }

    private function listSelect(): string
    {
        return 'SELECT a.*, u.name AS teacher_name, u.employee_id, u.email AS teacher_email, s.name AS subject_name,
            s.code AS subject_code, s.subject_type, s.weekly_periods AS required_periods, c.name AS class_name, c.program,
            c.year_level, y.name AS academic_year, d.name AS department_name, d.id AS department_id
            FROM allocations a JOIN users u ON u.id = a.teacher_id JOIN subjects s ON s.id = a.subject_id
            JOIN classes c ON c.id = a.class_id JOIN academic_years y ON y.id = a.academic_year_id JOIN departments d ON d.id = s.department_id';
    }
}
