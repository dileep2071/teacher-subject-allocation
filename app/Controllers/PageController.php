<?php
declare(strict_types=1);

final class PageController
{
    public function home(): void
    {
        $year = currentAcademicYear();
        $stats = Database::fetchOne(
            "SELECT (SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active') AS teachers,
                    (SELECT COUNT(*) FROM subjects WHERE is_active = 1) AS subjects,
                    (SELECT COUNT(*) FROM classes WHERE is_active = 1) AS classes,
                    (SELECT COUNT(*) FROM allocations WHERE status = 'active' AND academic_year_id = ?) AS allocations",
            [$year['id'] ?? 0]
        );
        $departments = Database::fetchAll('SELECT d.*, COUNT(DISTINCT s.id) AS subject_count, COUNT(DISTINCT u.id) AS teacher_count
            FROM departments d LEFT JOIN subjects s ON s.department_id = d.id AND s.is_active = 1
            LEFT JOIN users u ON u.department_id = d.id AND u.role = "teacher" AND u.status = "active"
            GROUP BY d.id ORDER BY d.name LIMIT 4');
        render('home', compact('stats', 'departments', 'year'));
    }

    public function about(): void { render('about'); }

    public function departments(): void
    {
        $departments = Database::fetchAll('SELECT d.*, COUNT(DISTINCT s.id) AS subject_count,
            COUNT(DISTINCT c.id) AS class_count, COUNT(DISTINCT u.id) AS teacher_count
            FROM departments d LEFT JOIN subjects s ON s.department_id = d.id
            LEFT JOIN classes c ON c.department_id = d.id LEFT JOIN users u ON u.department_id = d.id AND u.role = "teacher"
            GROUP BY d.id ORDER BY d.name');
        render('departments', compact('departments'));
    }

    public function contact(): void
    {
        $errors = [];
        $old = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
        if (isPost()) {
            verifyCsrf();
            foreach (array_keys($old) as $key) $old[$key] = trim((string) ($_POST[$key] ?? ''));
            if (strlen($old['name']) < 2) $errors[] = 'Please enter your name.';
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
            if (strlen($old['subject']) < 3) $errors[] = 'Please enter a subject.';
            if (strlen($old['message']) < 10) $errors[] = 'Your message must be at least 10 characters.';
            if (!$errors) {
                Database::insert('INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)', array_values($old));
                logActivity('contact', 'Contact message received from ' . $old['email']);
                flash('success', 'Thank you. Your message has been sent to the academic coordinator.');
                redirect('contact');
            }
        }
        render('contact', compact('errors', 'old'));
    }
}
