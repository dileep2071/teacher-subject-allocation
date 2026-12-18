<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/helpers.php';
require_once APP_PATH . '/Core/Auth.php';
require_once APP_PATH . '/Core/AllocationService.php';
require_once APP_PATH . '/Controllers/PageController.php';
require_once APP_PATH . '/Controllers/AuthController.php';
require_once APP_PATH . '/Controllers/AllocationController.php';
require_once APP_PATH . '/Controllers/AdminController.php';
require_once APP_PATH . '/Controllers/ResourceController.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

$route = (string) ($_GET['r'] ?? 'home');
$pages = new PageController();
$auth = new AuthController();
$allocations = new AllocationController();
$admin = new AdminController();
$resources = new ResourceController();

try {
    switch ($route) {
        case 'home': $pages->home(); break;
        case 'about': $pages->about(); break;
        case 'departments': $pages->departments(); break;
        case 'contact': $pages->contact(); break;

        case 'login': $auth->login(); break;
        case 'register': $auth->register(); break;
        case 'logout': $auth->logout(); break;
        case 'profile': $auth->profile(); break;
        case 'change-password': $auth->changePassword(); break;
        case 'notifications': $auth->notifications(); break;

        case 'dashboard': $allocations->dashboard(); break;
        case 'allocations': $allocations->index(); break;
        case 'request-allocation': $allocations->requestForm(); break;
        case 'store-allocation-request': $allocations->storeRequest(); break;
        case 'allocation-requests': $allocations->requests(); break;
        case 'allocation-details': $allocations->show(); break;
        case 'cancel-allocation-request': $allocations->cancelRequest(); break;
        case 'workload': $allocations->workload(); break;
        case 'allocation-status-api': $allocations->statusApi(); break;

        case 'admin-dashboard': $admin->dashboard(); break;
        case 'admin-allocations': $admin->allocations(); break;
        case 'admin-allocation-create': $admin->createAllocation(); break;
        case 'admin-allocation-store': $admin->storeAllocation(); break;
        case 'admin-allocation-details': $admin->allocationDetails(); break;
        case 'admin-allocation-update': $admin->updateStatus(); break;
        case 'admin-messages': $admin->messages(); break;
        case 'admin-message-update': $admin->updateMessage(); break;
        case 'admin-reports': $admin->reports(); break;
        case 'admin-export': $admin->exportAllocations(); break;
        case 'admin-settings': $admin->settings(); break;
        case 'admin-live-api': $admin->liveApi(); break;

        case 'admin-teachers': $resources->teachers(); break;
        case 'admin-teacher-details': $resources->teacherDetails(); break;
        case 'admin-teacher-save': $resources->saveTeacher(); break;
        case 'admin-teacher-toggle': $resources->toggleTeacher(); break;
        case 'admin-subjects': $resources->subjects(); break;
        case 'admin-subject-save': $resources->saveSubject(); break;
        case 'admin-classes': $resources->classes(); break;
        case 'admin-class-save': $resources->saveClass(); break;
        case 'admin-departments': $resources->departments(); break;
        case 'admin-department-save': $resources->saveDepartment(); break;
        case 'admin-academic-years': $resources->academicYears(); break;
        case 'admin-academic-year-save': $resources->saveAcademicYear(); break;
        case 'admin-academic-year-current': $resources->setCurrentYear(); break;

        default:
            http_response_code(404);
            render('errors/404');
            break;
    }
} catch (Throwable $exception) {
    error_log($exception->getMessage() . "\n" . $exception->getTraceAsString());
    http_response_code(500);
    $errorMessage = APP_DEBUG
        ? $exception->getMessage()
        : 'A temporary application error occurred. Please check the server logs or contact the administrator.';
    require APP_PATH . '/Views/errors/500.php';
}
