<?php
require_once __DIR__ . "/../Model/db.php";
require_once __DIR__ . "/../Model/User.php";
require_once __DIR__ . "/../Model/Vehicle.php";
require_once __DIR__ . "/../Model/Route.php";
require_once __DIR__ . "/../Model/Trip.php";
require_once __DIR__ . "/../Model/Booking.php";
require_once __DIR__ . "/../Model/Payment.php";
require_once __DIR__ . "/../Model/Complaint.php";
require_once __DIR__ . "/../Model/Notice.php";
require_once __DIR__ . "/../Model/Setting.php";
require_once __DIR__ . "/Helpers.php";
require_once __DIR__ . "/Controller.php";
require_once __DIR__ . "/AuthController.php";
require_once __DIR__ . "/AdminController.php";

$page = "auth/login";

if (isset($_GET["url"])) {
    $page = $_GET["url"];
}

switch ($page) {
    case "auth/login":
        $controller = new AuthController();
        $controller->login();
        break;
    case "auth/register":
        $controller = new AuthController();
        $controller->register();
        break;
    case "auth/logout":
        $controller = new AuthController();
        $controller->logout();
        break;
    case "auth/check-email":
        $controller = new AuthController();
        $controller->checkEmail();
        break;

    case "admin/dashboard":
        $controller = new AdminController();
        $controller->dashboard();
        break;
    case "admin/users":
        $controller = new AdminController();
        $controller->users();
        break;
    case "admin/drivers":
        $controller = new AdminController();
        $controller->drivers();
        break;
    case "admin/vehicles":
        $controller = new AdminController();
        $controller->vehicles();
        break;
    case "admin/routes":
        $controller = new AdminController();
        $controller->routes();
        break;
    case "admin/trips":
        $controller = new AdminController();
        $controller->trips();
        break;
    case "admin/bookings":
        $controller = new AdminController();
        $controller->bookings();
        break;
    case "admin/complaints":
        $controller = new AdminController();
        $controller->complaints();
        break;
    case "admin/notices":
        $controller = new AdminController();
        $controller->notices();
        break;
    case "admin/settings":
        $controller = new AdminController();
        $controller->settings();
        break;

    default:
        http_response_code(404);
        echo "404 - Page not found";
}
