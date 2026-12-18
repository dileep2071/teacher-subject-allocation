<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) return null;
        $user = Database::fetchOne(
            'SELECT id, employee_id, name, email, phone, role, department_id, qualification, max_periods,
                    address, city, state, pincode, avatar, status, created_at
             FROM users WHERE id = ? LIMIT 1',
            [(int) $_SESSION['user_id']]
        );
        if (!$user || $user['status'] !== 'active') {
            self::logout();
            return null;
        }
        return $user;
    }

    public static function check(): bool { return self::user() !== null; }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === 'admin';
    }

    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            flash('warning', 'Please sign in to continue.');
            redirect('login');
        }
        return $user;
    }

    public static function requireRole(string $role): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== $role) {
            http_response_code(403);
            $pageTitle = 'Access denied';
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
        return $user;
    }

    public static function attempt(string $email, string $password): array
    {
        $user = Database::fetchOne('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'The email or password is incorrect.'];
        }
        if ($user['status'] === 'pending') {
            return ['success' => false, 'message' => 'Your teacher account is awaiting administrator approval.'];
        }
        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'This account is blocked. Contact the administrator.'];
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];
        unset($_SESSION['login_attempts'], $_SESSION['login_window']);
        logActivity('login', 'User signed in', (int) $user['id']);
        return ['success' => true, 'user' => $user];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
    }
}
