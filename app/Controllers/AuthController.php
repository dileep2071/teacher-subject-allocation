<?php
declare(strict_types=1);

final class AuthController
{
    public function login(): void
    {
        if (Auth::check()) redirect(Auth::isAdmin() ? 'admin-dashboard' : 'dashboard');
        $errors = [];
        $email = '';
        if (isPost()) {
            verifyCsrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $window = (int) ($_SESSION['login_window'] ?? time());
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0);
            if (time() - $window > 900) { $window = time(); $attempts = 0; }
            if ($attempts >= 5) $errors[] = 'Too many login attempts. Please wait 15 minutes and try again.';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') $errors[] = 'Enter a valid email and password.';
            else {
                $result = Auth::attempt($email, $password);
                if ($result['success']) {
                    flash('success', 'Welcome back, ' . $result['user']['name'] . '!');
                    redirect($result['user']['role'] === 'admin' ? 'admin-dashboard' : 'dashboard');
                }
                $_SESSION['login_window'] = $window;
                $_SESSION['login_attempts'] = $attempts + 1;
                $errors[] = $result['message'];
                logActivity('login_failed', 'Failed login for ' . $email);
            }
        }
        render('auth/login', compact('errors', 'email'));
    }

    public function register(): void
    {
        if (Auth::check()) redirect(Auth::isAdmin() ? 'admin-dashboard' : 'dashboard');
        $errors = [];
        $departments = Database::fetchAll('SELECT * FROM departments ORDER BY name');
        $old = ['name' => '', 'employee_id' => '', 'email' => '', 'phone' => '', 'department_id' => '', 'qualification' => '', 'address' => '', 'city' => '', 'state' => '', 'pincode' => ''];
        if (isPost()) {
            verifyCsrf();
            foreach (array_keys($old) as $key) $old[$key] = trim((string) ($_POST[$key] ?? ''));
            $old['email'] = strtolower($old['email']);
            $password = (string) ($_POST['password'] ?? '');
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');
            if (strlen($old['name']) < 2) $errors[] = 'Enter your full name.';
            if (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $old['employee_id'])) $errors[] = 'Employee ID must be 3–30 letters, numbers, or hyphens.';
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
            if (!preg_match('/^[0-9+ -]{10,20}$/', $old['phone'])) $errors[] = 'Enter a valid phone number.';
            if (!$old['department_id'] || !Database::fetchOne('SELECT id FROM departments WHERE id = ?', [$old['department_id']])) $errors[] = 'Select your department.';
            if (strlen($old['qualification']) < 2) $errors[] = 'Enter your highest qualification.';
            if (strlen($old['address']) < 5 || !$old['city'] || !$old['state']) $errors[] = 'Enter your complete address, city, and state.';
            if (!validatePincode($old['pincode'])) $errors[] = 'Enter a valid 6-digit PIN code.';
            if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) $errors[] = 'Password must be at least 8 characters with a letter and a number.';
            if ($password !== $confirmation) $errors[] = 'Password confirmation does not match.';
            if (empty($_POST['terms'])) $errors[] = 'Please accept the demo terms.';
            if (!$errors && Database::fetchOne('SELECT id FROM users WHERE email = ? OR employee_id = ?', [$old['email'], $old['employee_id']])) $errors[] = 'Email or employee ID is already registered.';
            if (!$errors) {
                $userId = Database::insert('INSERT INTO users
                    (employee_id, name, email, phone, password, role, department_id, qualification, max_periods, address, city, state, pincode, status)
                    VALUES (?, ?, ?, ?, ?, "teacher", ?, ?, 16, ?, ?, ?, ?, "pending")',
                    [$old['employee_id'], $old['name'], $old['email'], $old['phone'], password_hash($password, PASSWORD_DEFAULT),
                     $old['department_id'], $old['qualification'], $old['address'], $old['city'], $old['state'], $old['pincode']]);
                notifyAdmins('New teacher registration', $old['name'] . ' (' . $old['employee_id'] . ') is awaiting account approval.');
                logActivity('register', 'Teacher registration pending approval', $userId);
                flash('success', 'Registration submitted. An administrator must approve your account before you can sign in.');
                redirect('login');
            }
        }
        render('auth/register', compact('errors', 'old', 'departments'));
    }

    public function logout(): void
    {
        if (!isPost()) redirect('home');
        verifyCsrf();
        $user = Auth::user();
        if ($user) logActivity('logout', 'User signed out', (int) $user['id']);
        Auth::logout();
        if (session_status() === PHP_SESSION_NONE) session_start();
        flash('success', 'You have been signed out securely.');
        redirect('home');
    }

    public function profile(): void
    {
        $user = Auth::requireLogin();
        $errors = [];
        if (isPost()) {
            verifyCsrf();
            $name = trim((string) ($_POST['name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));
            $city = trim((string) ($_POST['city'] ?? ''));
            $state = trim((string) ($_POST['state'] ?? ''));
            $pincode = trim((string) ($_POST['pincode'] ?? ''));
            if (strlen($name) < 2) $errors[] = 'Please enter your full name.';
            if (!preg_match('/^[0-9+ -]{10,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
            if (strlen($address) < 5 || !$city || !$state) $errors[] = 'Complete your address, city, and state.';
            if (!validatePincode($pincode)) $errors[] = 'Enter a valid 6-digit PIN code.';
            try { $avatar = uploadAvatar($_FILES['avatar'] ?? [], (int) $user['id']); }
            catch (RuntimeException $exception) { $errors[] = $exception->getMessage(); $avatar = null; }
            if (!$errors) {
                if ($avatar) {
                    Database::query('UPDATE users SET name = ?, phone = ?, address = ?, city = ?, state = ?, pincode = ?, avatar = ? WHERE id = ?',
                        [$name, $phone, $address, $city, $state, $pincode, $avatar, $user['id']]);
                    if ($user['avatar'] && is_file(STORAGE_PATH . '/uploads/avatars/' . basename($user['avatar']))) unlink(STORAGE_PATH . '/uploads/avatars/' . basename($user['avatar']));
                } else {
                    Database::query('UPDATE users SET name = ?, phone = ?, address = ?, city = ?, state = ?, pincode = ? WHERE id = ?',
                        [$name, $phone, $address, $city, $state, $pincode, $user['id']]);
                }
                logActivity('profile_update', 'Profile details updated', (int) $user['id']);
                flash('success', 'Your profile has been updated.');
                redirect('profile');
            }
            $user = array_merge($user, compact('name', 'phone', 'address', 'city', 'state', 'pincode'));
        }
        $department = $user['department_id'] ? Database::fetchOne('SELECT name FROM departments WHERE id = ?', [$user['department_id']]) : null;
        render('teacher/profile', ['user' => $user, 'errors' => $errors, 'department' => $department]);
    }

    public function changePassword(): void
    {
        $user = Auth::requireLogin();
        if (!isPost()) redirect('profile');
        verifyCsrf();
        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['new_password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $record = Database::fetchOne('SELECT password FROM users WHERE id = ?', [$user['id']]);
        if (!$record || !password_verify($current, $record['password'])) flash('danger', 'Your current password is incorrect.');
        elseif (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) flash('danger', 'New password must be at least 8 characters with a letter and a number.');
        elseif ($password !== $confirmation) flash('danger', 'The new password confirmation does not match.');
        else {
            Database::query('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            logActivity('password_change', 'Account password changed', (int) $user['id']);
            flash('success', 'Password changed successfully.');
        }
        redirect('profile');
    }

    public function notifications(): void
    {
        $user = Auth::requireLogin();
        if (isPost()) {
            verifyCsrf();
            Database::query('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$user['id']]);
            redirect('notifications');
        }
        $notifications = Database::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100', [$user['id']]);
        render('teacher/notifications', compact('notifications', 'user'));
    }
}
