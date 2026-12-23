<?php
/**
 * POTHIK Front Controller (MVC Entry Point)
 * Routes every request to the right Controller::action().
 */

require_once __DIR__ . "/../models/Database.php";
require_once __DIR__ . "/Helpers.php";
require_once __DIR__ . "/Controller.php";

// Autoload Models and Controllers from flat models/ and controller/ folders.
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . "/../models/$class.php",
        __DIR__ . "/$class.php",
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Determine the requested route.
$route = $_GET["url"] ?? "";
if ($route === "") {
    $reqPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
    $base = base_path();
    if ($base !== "" && strpos($reqPath, $base) === 0) {
        $reqPath = substr($reqPath, strlen($base));
    }
    $route = $reqPath;
}

$route = trim($route, "/");
if ($route === "" || $route === "index.php" || $route === "controller" || $route === "controller/index.php") {
    $route = "auth/login";
}

// Allow legacy ".php" suffixes (e.g. "admin/dashboard.php" -> "admin/dashboard").
if (substr($route, -4) === ".php") {
    $route = substr($route, 0, -4);
}

$routes = [
    // Auth
    "auth/login"             => ["AuthController", "login"],
    "auth/register"          => ["AuthController", "register"],
    "auth/logout"            => ["AuthController", "logout"],

    // Admin
    "admin/dashboard"        => ["AdminController", "dashboard"],
    "admin/users"            => ["AdminController", "users"],
    "admin/drivers"          => ["AdminController", "drivers"],
    "admin/vehicles"         => ["AdminController", "vehicles"],
    "admin/routes"           => ["AdminController", "routes"],
    "admin/trips"            => ["AdminController", "trips"],
    "admin/bookings"         => ["AdminController", "bookings"],
    "admin/complaints"       => ["AdminController", "complaints"],
    "admin/notices"          => ["AdminController", "notices"],
    "admin/settings"         => ["AdminController", "settings"],

    // Accounts
    "accounts/dashboard"     => ["AccountsController", "dashboard"],
    "accounts/payments"      => ["AccountsController", "payments"],
    "accounts/refunds"       => ["AccountsController", "refunds"],
    "accounts/expenses"      => ["AccountsController", "expenses"],
    "accounts/fares"         => ["AccountsController", "fares"],
    "accounts/reports"       => ["AccountsController", "reports"],
    "accounts/profile"       => ["AccountsController", "profile"],

    // Driver
    "driver/dashboard"       => ["DriverController", "dashboard"],
    "driver/my-trips"        => ["DriverController", "myTrips"],
    "driver/trip-details"    => ["DriverController", "tripDetails"],
    "driver/vehicle"         => ["DriverController", "vehicle"],
    "driver/report-issue"    => ["DriverController", "reportIssue"],
    "driver/profile"         => ["DriverController", "profile"],

    // Passengers
    "passengers/dashboard"    => ["PassengerController", "dashboard"],
    "passengers/search-trips" => ["PassengerController", "searchTrips"],
    "passengers/book"         => ["PassengerController", "book"],
    "passengers/my-bookings"  => ["PassengerController", "myBookings"],
    "passengers/payment"      => ["PassengerController", "payment"],
    "passengers/ticket"       => ["PassengerController", "ticket"],
    "passengers/complaints"   => ["PassengerController", "complaints"],
    "passengers/profile"      => ["PassengerController", "profile"],
];

if (!isset($routes[$route])) {
    http_response_code(404);
    echo "404 - Page not found: " . e($route);
    exit;
}

[$controllerName, $method] = $routes[$route];
$controller = new $controllerName();
$controller->$method();
