<?php
declare(strict_types=1);

final class ResourceController
{
    public function teachers(): void
    {
        $user = Auth::requireRole('admin');
        $yearId = (int) (currentAcademicYear()['id'] ?? 0);
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');
        $departmentId = (int) ($_GET['department'] ?? 0);
        if (!in_array($status, ['all', 'pending', 'active', 'blocked'], true)) $status = 'all';
        $where = ['u.role = "teacher"'];
        $params = [$yearId];
        if ($status !== 'all') { $where[] = 'u.status = ?'; $params[] = $status; }
        if ($departmentId) { $where[] = 'u.department_id = ?'; $params[] = $departmentId; }
        if ($search !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.employee_id LIKE ?)'; for ($i = 0; $i < 3; $i++) $params[] = '%' . $search . '%'; }
        $teachers = Database::fetchAll('SELECT u.*, d.name AS department_name,
            (SELECT COALESCE(SUM(a.periods_per_week),0) FROM allocations a WHERE a.teacher_id = u.id AND a.academic_year_id = ? AND a.status = "active") AS workload,
            (SELECT COUNT(*) FROM allocations a WHERE a.teacher_id = u.id) AS allocation_count
            FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE ' . implode(' AND ', $where) . ' ORDER BY u.created_at DESC LIMIT 300', $params);
        render('admin/teachers', compact('user', 'teachers', 'departments', 'search', 'status', 'departmentId'));
    }

    public function teacherDetails(): void
    {
        $user = Auth::requireRole('admin');
        $teacher = Database::fetchOne('SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.id = ? AND u.role = "teacher"', [(int) ($_GET['id'] ?? 0)]);
        if (!$teacher) { http_response_code(404); render('errors/404'); return; }
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $allocations = Database::fetchAll('SELECT a.*, s.name AS subject_name, s.code AS subject_code, c.name AS class_name, y.name AS academic_year
            FROM allocations a JOIN subjects s ON s.id = a.subject_id JOIN classes c ON c.id = a.class_id JOIN academic_years y ON y.id = a.academic_year_id
            WHERE a.teacher_id = ? ORDER BY a.created_at DESC LIMIT 100', [$teacher['id']]);
        render('admin/teacher_details', compact('user', 'teacher', 'departments', 'allocations'));
    }

    public function saveTeacher(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-teachers');
        verifyCsrf();
        $id = (int) ($_POST['teacher_id'] ?? 0);
        $data = [
            'employee_id' => strtoupper(trim((string) ($_POST['employee_id'] ?? ''))),
            'name' => trim((string) ($_POST['name'] ?? '')), 'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone' => trim((string) ($_POST['phone'] ?? '')), 'department_id' => (int) ($_POST['department_id'] ?? 0),
            'qualification' => trim((string) ($_POST['qualification'] ?? '')), 'max_periods' => (int) ($_POST['max_periods'] ?? 16),
            'status' => (string) ($_POST['status'] ?? 'active'), 'address' => trim((string) ($_POST['address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')), 'state' => trim((string) ($_POST['state'] ?? '')), 'pincode' => trim((string) ($_POST['pincode'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $error = $this->validateTeacher($data, $password, $id === 0);
        $existing = $id ? Database::fetchOne('SELECT * FROM users WHERE id = ? AND role = "teacher"', [$id]) : null;
        if ($id && !$existing) $error = 'Teacher account not found.';
        if (!$error && Database::fetchOne('SELECT id FROM users WHERE (email = ? OR employee_id = ?) AND id <> ?', [$data['email'], $data['employee_id'], $id])) $error = 'Email or employee ID already exists.';
        if (!$error && !Database::fetchOne('SELECT id FROM departments WHERE id = ?', [$data['department_id']])) $error = 'Select a valid department.';
        if (!$error && $existing) $error = $this->validateTeacherChange($existing, $data);
        if ($error) { flash('danger', $error); redirect($id ? 'admin-teacher-details' : 'admin-teachers', $id ? ['id' => $id] : []); }
        try {
            if ($id) {
                $sql = 'UPDATE users SET employee_id = ?, name = ?, email = ?, phone = ?, department_id = ?, qualification = ?, max_periods = ?, status = ?, address = ?, city = ?, state = ?, pincode = ?';
                $params = array_values($data);
                if ($password !== '') { $sql .= ', password = ?'; $params[] = password_hash($password, PASSWORD_DEFAULT); }
                $sql .= ' WHERE id = ?'; $params[] = $id;
                Database::query($sql, $params);
                $action = 'updated';
            } else {
                Database::insert('INSERT INTO users (employee_id, name, email, phone, password, role, department_id, qualification, max_periods, status, address, city, state, pincode)
                    VALUES (?, ?, ?, ?, ?, "teacher", ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$data['employee_id'], $data['name'], $data['email'], $data['phone'], password_hash($password, PASSWORD_DEFAULT), $data['department_id'], $data['qualification'], $data['max_periods'], $data['status'], $data['address'], $data['city'], $data['state'], $data['pincode']]);
                $id = (int) Database::connection()->lastInsertId();
                $action = 'created';
            }
            logActivity('teacher_save', 'Teacher ' . $data['email'] . ' ' . $action, (int) $admin['id']);
            flash('success', 'Teacher account ' . $action . ' successfully.');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') flash('danger', 'Email or employee ID already exists.'); else throw $exception;
        }
        redirect('admin-teacher-details', ['id' => $id]);
    }

    public function toggleTeacher(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-teachers');
        verifyCsrf();
        $id = (int) ($_POST['teacher_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        $teacher = Database::fetchOne('SELECT * FROM users WHERE id = ? AND role = "teacher"', [$id]);
        if (!$teacher || !in_array($status, ['active', 'blocked'], true)) { flash('danger', 'Invalid teacher account or status.'); redirect('admin-teachers'); }
        if ($status === 'blocked' && $this->hasOpenAllocations($id)) { flash('danger', 'Review or cancel this teacher’s pending/active allocations before blocking the account.'); redirect('admin-teacher-details', ['id' => $id]); }
        Database::query('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
        notifyUser($id, 'Account status updated', 'Your AllocEdu account is now ' . $status . '.', $status === 'active' ? 'success' : 'warning');
        logActivity('teacher_status', 'Teacher ' . $teacher['email'] . ' marked ' . $status, (int) $admin['id']);
        flash('success', 'Teacher account ' . $status . ' successfully.');
        redirect('admin-teacher-details', ['id' => $id]);
    }

    public function subjects(): void
    {
        $user = Auth::requireRole('admin');
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $subjects = Database::fetchAll('SELECT s.*, d.name AS department_name FROM subjects s JOIN departments d ON d.id = s.department_id ORDER BY d.name, s.name');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editing = $editId ? Database::fetchOne('SELECT * FROM subjects WHERE id = ?', [$editId]) : null;
        render('admin/subjects', compact('user', 'subjects', 'departments', 'editing'));
    }

    public function saveSubject(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-subjects');
        verifyCsrf();
        $id = (int) ($_POST['subject_id'] ?? 0);
        $data = ['department_id' => (int) ($_POST['department_id'] ?? 0), 'name' => trim((string) ($_POST['name'] ?? '')), 'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))), 'subject_type' => (string) ($_POST['subject_type'] ?? 'theory'), 'weekly_periods' => (int) ($_POST['weekly_periods'] ?? 4), 'credits' => (float) ($_POST['credits'] ?? 0), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $error = '';
        if (!$data['department_id'] || strlen($data['name']) < 2 || !preg_match('/^[A-Z0-9&-]{2,30}$/', $data['code']) || !in_array($data['subject_type'], ['theory', 'lab'], true) || $data['weekly_periods'] < 1 || $data['weekly_periods'] > 40 || $data['credits'] < 0 || $data['credits'] > 30) $error = 'Enter valid department, name, code, type, weekly periods, and credits.';
        $existing = $id ? Database::fetchOne('SELECT * FROM subjects WHERE id = ?', [$id]) : null;
        if ($id && !$existing) $error = 'Subject not found.';
        if (!$error && $existing && $this->resourceHasOpenAllocations('subject_id', $id) && ((int) $existing['department_id'] !== $data['department_id'] || !(int) $data['is_active'] || $data['weekly_periods'] < $this->maximumCoverage('subject_id', $id))) $error = 'Cancel open allocations before changing department, deactivating, or reducing required periods.';
        if (!$error && Database::fetchOne('SELECT id FROM subjects WHERE code = ? AND id <> ?', [$data['code'], $id])) $error = 'Subject code already exists.';
        if ($error) { flash('danger', $error); redirect('admin-subjects'); }
        try {
            if ($id) Database::query('UPDATE subjects SET department_id = ?, name = ?, code = ?, subject_type = ?, weekly_periods = ?, credits = ?, is_active = ? WHERE id = ?', [...array_values($data), $id]);
            else Database::insert('INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)', array_values($data));
            logActivity('subject_save', 'Subject ' . $data['code'] . ' saved', (int) $admin['id']);
            flash('success', 'Subject saved successfully.');
        } catch (PDOException $exception) { if ($exception->getCode() === '23000') flash('danger', 'Subject code already exists.'); else throw $exception; }
        redirect('admin-subjects');
    }

    public function classes(): void
    {
        $user = Auth::requireRole('admin');
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $classes = Database::fetchAll('SELECT c.*, d.name AS department_name FROM classes c JOIN departments d ON d.id = c.department_id ORDER BY d.name, c.year_level, c.name');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editing = $editId ? Database::fetchOne('SELECT * FROM classes WHERE id = ?', [$editId]) : null;
        render('admin/classes', compact('user', 'classes', 'departments', 'editing'));
    }

    public function saveClass(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-classes');
        verifyCsrf();
        $id = (int) ($_POST['class_id'] ?? 0);
        $data = ['department_id' => (int) ($_POST['department_id'] ?? 0), 'name' => strtoupper(trim((string) ($_POST['name'] ?? ''))), 'program' => trim((string) ($_POST['program'] ?? '')), 'year_level' => (int) ($_POST['year_level'] ?? 1), 'section' => strtoupper(trim((string) ($_POST['section'] ?? 'A'))), 'strength' => (int) ($_POST['strength'] ?? 0), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $error = '';
        if (!$data['department_id'] || strlen($data['name']) < 2 || strlen($data['program']) < 2 || $data['year_level'] < 1 || $data['year_level'] > 6 || !$data['section'] || strlen($data['section']) > 10 || $data['strength'] < 0 || $data['strength'] > 2000) $error = 'Enter valid department, class name, program, year, section, and strength.';
        $existing = $id ? Database::fetchOne('SELECT * FROM classes WHERE id = ?', [$id]) : null;
        if ($id && !$existing) $error = 'Class not found.';
        if (!$error && $existing && $this->resourceHasOpenAllocations('class_id', $id) && ((int) $existing['department_id'] !== $data['department_id'] || !(int) $data['is_active'])) $error = 'Cancel open allocations before changing department or deactivating this class.';
        if (!$error && Database::fetchOne('SELECT id FROM classes WHERE department_id = ? AND name = ? AND id <> ?', [$data['department_id'], $data['name'], $id])) $error = 'Class name already exists in that department.';
        if ($error) { flash('danger', $error); redirect('admin-classes'); }
        try {
            if ($id) Database::query('UPDATE classes SET department_id = ?, name = ?, program = ?, year_level = ?, section = ?, strength = ?, is_active = ? WHERE id = ?', [...array_values($data), $id]);
            else Database::insert('INSERT INTO classes (department_id, name, program, year_level, section, strength, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)', array_values($data));
            logActivity('class_save', 'Class ' . $data['name'] . ' saved', (int) $admin['id']);
            flash('success', 'Class saved successfully.');
        } catch (PDOException $exception) { if ($exception->getCode() === '23000') flash('danger', 'Class name already exists in that department.'); else throw $exception; }
        redirect('admin-classes');
    }

    public function departments(): void
    {
        $user = Auth::requireRole('admin');
        $departments = Database::fetchAll('SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role = "teacher") AS teachers, (SELECT COUNT(*) FROM subjects s WHERE s.department_id = d.id) AS subjects, (SELECT COUNT(*) FROM classes c WHERE c.department_id = d.id) AS classes FROM departments d ORDER BY d.name');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editing = $editId ? Database::fetchOne('SELECT * FROM departments WHERE id = ?', [$editId]) : null;
        render('admin/departments', compact('user', 'departments', 'editing'));
    }

    public function saveDepartment(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-departments');
        verifyCsrf();
        $id = (int) ($_POST['department_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($id && !Database::fetchOne('SELECT id FROM departments WHERE id = ?', [$id])) { flash('danger', 'Department not found.'); redirect('admin-departments'); }
        if (strlen($name) < 2 || !preg_match('/^[A-Z0-9&-]{2,20}$/', $code)) { flash('danger', 'Enter a valid department name and code.'); redirect('admin-departments'); }
        if (Database::fetchOne('SELECT id FROM departments WHERE (name = ? OR code = ?) AND id <> ?', [$name, $code, $id])) { flash('danger', 'Department name or code already exists.'); redirect('admin-departments'); }
        try {
            if ($id) Database::query('UPDATE departments SET name = ?, code = ?, description = ? WHERE id = ?', [$name, $code, $description, $id]);
            else Database::insert('INSERT INTO departments (name, code, description) VALUES (?, ?, ?)', [$name, $code, $description]);
            logActivity('department_save', 'Department ' . $code . ' saved', (int) $admin['id']);
            flash('success', 'Department saved successfully.');
        } catch (PDOException $exception) { if ($exception->getCode() === '23000') flash('danger', 'Department name or code already exists.'); else throw $exception; }
        redirect('admin-departments');
    }

    public function academicYears(): void
    {
        $user = Auth::requireRole('admin');
        $years = Database::fetchAll('SELECT y.*, (SELECT COUNT(*) FROM allocations a WHERE a.academic_year_id = y.id) AS allocation_count FROM academic_years y ORDER BY y.start_date DESC');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editing = $editId ? Database::fetchOne('SELECT * FROM academic_years WHERE id = ?', [$editId]) : null;
        render('admin/academic_years', compact('user', 'years', 'editing'));
    }

    public function saveAcademicYear(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-academic-years');
        verifyCsrf();
        $id = (int) ($_POST['academic_year_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $start = (string) ($_POST['start_date'] ?? '');
        $end = (string) ($_POST['end_date'] ?? '');
        $current = isset($_POST['is_current']) ? 1 : 0;
        if ($id && !Database::fetchOne('SELECT id FROM academic_years WHERE id = ?', [$id])) { flash('danger', 'Academic year not found.'); redirect('admin-academic-years'); }
        $validName = preg_match('/^[0-9]{4}-[0-9]{4}$/', $name) && (int) substr($name, 5) === (int) substr($name, 0, 4) + 1;
        if (!$validName || !$this->validDate($start) || !$this->validDate($end) || $start >= $end) { flash('danger', 'Enter a consecutive academic year name and valid date range.'); redirect('admin-academic-years'); }
        if (Database::fetchOne('SELECT id FROM academic_years WHERE name = ? AND id <> ?', [$name, $id])) { flash('danger', 'Academic year already exists.'); redirect('admin-academic-years'); }
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            if ($id) Database::query('UPDATE academic_years SET name = ?, start_date = ?, end_date = ? WHERE id = ?', [$name, $start, $end, $id]);
            else { Database::insert('INSERT INTO academic_years (name, start_date, end_date, is_current) VALUES (?, ?, ?, 0)', [$name, $start, $end]); $id = (int) $pdo->lastInsertId(); }
            if ($current) { Database::query('UPDATE academic_years SET is_current = 0'); Database::query('UPDATE academic_years SET is_current = 1 WHERE id = ?', [$id]); }
            $pdo->commit();
            logActivity('academic_year_save', 'Academic year ' . $name . ' saved', (int) $admin['id']);
            flash('success', 'Academic year saved successfully.');
        } catch (Throwable $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $exception; }
        redirect('admin-academic-years');
    }

    public function setCurrentYear(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-academic-years');
        verifyCsrf();
        $id = (int) ($_POST['academic_year_id'] ?? 0);
        if (!Database::fetchOne('SELECT id FROM academic_years WHERE id = ?', [$id])) { flash('danger', 'Academic year not found.'); redirect('admin-academic-years'); }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        Database::query('UPDATE academic_years SET is_current = 0');
        Database::query('UPDATE academic_years SET is_current = 1 WHERE id = ?', [$id]);
        $pdo->commit();
        logActivity('academic_year_current', 'Current academic year changed to #' . $id, (int) $admin['id']);
        flash('success', 'Current academic year updated.');
        redirect('admin-academic-years');
    }

    private function validateTeacher(array $data, string $password, bool $requiredPassword): ?string
    {
        if (!preg_match('/^[A-Z0-9-]{3,30}$/', $data['employee_id']) || strlen($data['name']) < 2 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+ -]{10,20}$/', $data['phone'])) return 'Enter a valid employee ID, name, email, and phone.';
        if (!$data['department_id'] || strlen($data['qualification']) < 2 || $data['max_periods'] < 1 || $data['max_periods'] > 40 || !in_array($data['status'], ['pending', 'active', 'blocked'], true)) return 'Enter valid department, qualification, workload limit, and status.';
        if (strlen($data['address']) < 5 || !$data['city'] || !$data['state'] || !validatePincode($data['pincode'])) return 'Enter a complete address and valid 6-digit PIN code.';
        if (($requiredPassword || $password !== '') && (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))) return 'Password must be at least 8 characters with a letter and a number.';
        return null;
    }

    private function validateTeacherChange(array $existing, array $data): ?string
    {
        if ($this->hasOpenAllocations((int) $existing['id']) && ((int) $existing['department_id'] !== $data['department_id'] || $data['status'] !== 'active')) return 'Review or cancel open allocations before changing department or making this teacher inactive.';
        $maximum = Database::fetchOne('SELECT COALESCE(MAX(year_total),0) AS total FROM (SELECT academic_year_id, SUM(periods_per_week) AS year_total FROM allocations WHERE teacher_id = ? AND status IN ("pending", "active") GROUP BY academic_year_id) workload', [$existing['id']]);
        if ($data['max_periods'] < (int) ($maximum['total'] ?? 0)) return 'Workload limit cannot be below an existing open yearly assignment of ' . ($maximum['total'] ?? 0) . ' periods.';
        return null;
    }

    private function hasOpenAllocations(int $teacherId): bool
    {
        return (bool) Database::fetchOne('SELECT id FROM allocations WHERE teacher_id = ? AND status IN ("pending", "active") LIMIT 1', [$teacherId]);
    }

    private function resourceHasOpenAllocations(string $column, int $id): bool
    {
        if (!in_array($column, ['subject_id', 'class_id'], true)) return false;
        return (bool) Database::fetchOne('SELECT id FROM allocations WHERE ' . $column . ' = ? AND status IN ("pending", "active") LIMIT 1', [$id]);
    }

    private function maximumCoverage(string $column, int $id): int
    {
        if ($column !== 'subject_id') return 0;
        $row = Database::fetchOne('SELECT COALESCE(MAX(total),0) AS total FROM (SELECT class_id, academic_year_id, SUM(periods_per_week) AS total FROM allocations WHERE subject_id = ? AND status IN ("pending", "active") GROUP BY class_id, academic_year_id) coverage', [$id]);
        return (int) ($row['total'] ?? 0);
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }
}
