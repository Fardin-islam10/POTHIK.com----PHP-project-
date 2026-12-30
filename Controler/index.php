<?php
require_once __DIR__ . "/../Model/db.php";
require_once __DIR__ . "/../Model/User.php";
require_once __DIR__ . "/../Model/Vehicle.php";
require_once __DIR__ . "/../Model/Route.php";
require_once __DIR__ . "/../Model/Trip.php";
require_once __DIR__ . "/../Model/Booking.php";
require_once __DIR__ . "/../Model/Payment.php";
require_once __DIR__ . "/../Model/Expense.php";
require_once __DIR__ . "/../Model/Complaint.php";
require_once __DIR__ . "/../Model/Notice.php";
require_once __DIR__ . "/../Model/Setting.php";
require_once __DIR__ . "/Helpers.php";
require_once __DIR__ . "/Controller.php";
require_once __DIR__ . "/AuthController.php";
require_once __DIR__ . "/AdminController.php";
require_once __DIR__ . "/AccountsController.php";
require_once __DIR__ . "/DriverController.php";
require_once __DIR__ . "/PassengerController.php";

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

    case "accounts/dashboard":
        $controller = new AccountsController();
        $controller->dashboard();
        break;
    case "accounts/payments":
        $controller = new AccountsController();
        $controller->payments();
        break;
    case "accounts/refunds":
        $controller = new AccountsController();
        $controller->refunds();
        break;
    case "accounts/expenses":
        $controller = new AccountsController();
        $controller->expenses();
        break;
    case "accounts/fares":
        $controller = new AccountsController();
        $controller->fares();
        break;
    case "accounts/reports":
        $controller = new AccountsController();
        $controller->reports();
        break;
    case "accounts/profile":
        $controller = new AccountsController();
        $controller->profile();
        break;

    case "driver/dashboard":
        $controller = new DriverController();
        $controller->dashboard();
        break;
    case "driver/my-trips":
        $controller = new DriverController();
        $controller->myTrips();
        break;
    case "driver/trip-details":
        $controller = new DriverController();
        $controller->tripDetails();
        break;
    case "driver/vehicle":
        $controller = new DriverController();
        $controller->vehicle();
        break;
    case "driver/report-issue":
        $controller = new DriverController();
        $controller->reportIssue();
        break;
    case "driver/profile":
        $controller = new DriverController();
        $controller->profile();
        break;

    case "passengers/dashboard":
        $controller = new PassengerController();
        $controller->dashboard();
        break;
    case "passengers/search-trips":
        $controller = new PassengerController();
        $controller->searchTrips();
        break;
    case "passengers/book":
        $controller = new PassengerController();
        $controller->book();
        break;
    case "passengers/my-bookings":
        $controller = new PassengerController();
        $controller->myBookings();
        break;
    case "passengers/payment":
        $controller = new PassengerController();
        $controller->payment();
        break;
    case "passengers/ticket":
        $controller = new PassengerController();
        $controller->ticket();
        break;
    case "passengers/complaints":
        $controller = new PassengerController();
        $controller->complaints();
        break;
    case "passengers/profile":
        $controller = new PassengerController();
        $controller->profile();
        break;

    default:
        http_response_code(404);
        echo "404 - Page not found";
}
