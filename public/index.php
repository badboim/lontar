<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require __DIR__ . '/../app/config/db.php'; // creates $pdo
require __DIR__ . '/../app/core/Helpers.php';
require __DIR__ . '/../app/core/Auth.php';

$route  = $_GET['r'] ?? 'dashboard';
$method = $_SERVER['REQUEST_METHOD'];

switch ($route) {

  /* ===============================
     AUTH
  =============================== */
  case 'auth/login':
    require __DIR__ . '/../app/controllers/AuthController.php';
    if ($method === 'POST') {
      auth_login($pdo);
    } else {
      auth_login_form();
    }
    break;

  case 'auth/logout':
    require __DIR__ . '/../app/controllers/AuthController.php';
    auth_logout();
    break;

  /* ===============================
     DASHBOARD
  =============================== */
  case 'dashboard':
    requireLogin();
    require __DIR__ . '/../app/controllers/DashboardController.php';
    dashboard_index($pdo);
    break;

  case 'notifications/get':
    requireLogin();
    require __DIR__ . '/../app/controllers/NotificationController.php';
    notifications_get($pdo);
    break;

  case 'notifications/ops':
    requireLogin();
    requireRole([1]);
    require __DIR__ . '/../app/controllers/NotificationController.php';
    notifications_operator_summary($pdo);
    break;


  /* ===============================
     DOCUMENTS
  =============================== */
  case 'documents/create':
    requireLogin();
    requireRole([1]); // Kepala TU only
    require __DIR__ . '/../app/controllers/DocumentController.php';
    documents_create_form($pdo);
    break;

  case 'documents/store':
    requireLogin();
    requireRole([1]); // Kepala TU only
    require __DIR__ . '/../app/controllers/DocumentController.php';
    if ($method === 'POST') {
      documents_store($pdo);
    } else {
      http_response_code(405);
      echo 'Method Not Allowed';
    }
    break;

  case 'documents/list':
    requireLogin();
    require __DIR__ . '/../app/controllers/DocumentController.php';
    documents_list($pdo);
    break;

  /* ===============================
     DISPOSITIONS
  =============================== */
  case 'dispositions/view':
    requireLogin();
    requireRole([1,2, 3, 4]);
    require __DIR__ . '/../app/controllers/DispositionController.php';
    dispositions_view($pdo, (int)($_GET['doc_id'] ?? 0));
    break;


  case 'dispositions/form':
    requireLogin();
    requireRole([2, 3]); // Dekan or Management
    require __DIR__ . '/../app/controllers/DispositionController.php';
    dispositions_form($pdo, (int)($_GET['doc_id'] ?? 0));
    break;

  case 'dispositions/store':
    requireLogin();
    requireRole([2, 3]); // Dekan or Management
    require __DIR__ . '/../app/controllers/DispositionController.php';
    dispositions_store($pdo);
    break;


  /* ===============================
     MANAGEMENT
  =============================== */
  case 'management/approve':
    requireLogin();
    requireRole(3); // Management only
    require __DIR__ . '/../app/controllers/ManagementController.php';
    echo "ManagementController required<br>";
    var_dump(function_exists('management_approve'));
    management_approve($pdo);
    break;


  case 'management/reject':
    requireLogin();
    requireRole(3); // Management only
    require __DIR__ . '/../app/controllers/ManagementController.php';
    management_reject($pdo);
    break;

  /* ===============================
     OPERATOR
  =============================== */
  case 'operator/update_status':
    requireLogin();
    requireRole([4]);
    require __DIR__ . '/../app/controllers/OperatorController.php';
    operator_update_status($pdo);
    break;

  case 'operator/generate_amprahan':
    requireLogin();
    requireRole([4]);
    require __DIR__ . '/../app/controllers/OperatorController.php';
    operator_generate_amprahan($pdo);
    break;

  case 'operator/upload_amprahan':
    requireLogin();
    requireRole([4]);
    require __DIR__ . '/../app/controllers/OperatorController.php';
    operator_upload_amprahan($pdo);
    break;

  case 'operator/cancel_amprahan':
    requireLogin();
    requireRole([4]);
    require __DIR__ . '/../app/controllers/OperatorController.php';
    operator_cancel_amprahan($pdo);
    break;

  case 'operator/refresh_amprahan':
    requireLogin();
    requireRole([4]);
    require __DIR__ . '/../app/controllers/OperatorController.php';
    operator_refresh_amprahan($pdo);
    break;


  /* ===============================
     DEFAULT
  =============================== */
  default:
    http_response_code(404);
    echo 'Not Found';
}
