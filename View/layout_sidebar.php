<?php
// Left menu. Shows the links for the logged-in user's role.

$menus = [
    "Admin" => [
        "admin/dashboard"  => "Dashboard",
        "admin/users"      => "Users",
        "admin/drivers"    => "Drivers",
        "admin/vehicles"   => "Vehicles",
        "admin/routes"     => "Routes",
        "admin/trips"      => "Trips",
        "admin/bookings"   => "Bookings",
        "admin/complaints" => "Complaints",
        "admin/notices"    => "Notices",
        "admin/settings"   => "Settings",
    ],
    "Passenger" => [
        "passengers/dashboard"    => "Dashboard",
        "passengers/search-trips" => "Search trips",
        "passengers/my-bookings"  => "My bookings",
        "passengers/complaints"   => "Complaints",
        "passengers/profile"      => "Profile",
    ],
    "Driver" => [
        "driver/dashboard"    => "Dashboard",
        "driver/my-trips"     => "My trips",
        "driver/vehicle"      => "Vehicle",
        "driver/report-issue" => "Report issue",
        "driver/profile"      => "Profile",
    ],
    "Accounts" => [
        "accounts/dashboard" => "Dashboard",
        "accounts/payments"  => "Payments",
        "accounts/refunds"   => "Refunds",
        "accounts/expenses"  => "Expenses",
        "accounts/fares"     => "Fares",
        "accounts/reports"   => "Reports",
        "accounts/profile"   => "Profile",
    ],
];

$sidebar_user = current_user();
$links = $menus[$sidebar_user["role"]] ?? [];

$current_route = $_GET["url"] ?? "";
if ($current_route === "") {
    $reqPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
    $base = base_path();
    if ($base !== "" && strpos($reqPath, $base) === 0) {
        $reqPath = substr($reqPath, strlen($base));
    }
    $current_route = $reqPath;
}
$current_route = trim($current_route, "/");
if (substr($current_route, -4) === ".php") {
    $current_route = substr($current_route, 0, -4);
}

$active_route = $menu_page ?? $current_route;
$message = take_message();
?>
<aside class="sidebar">

    <div class="brand">
        POTHIK
        <small><?= e($sidebar_user["role"]) ?> panel</small>
    </div>

    <nav>
        <?php foreach ($links as $route => $label): ?>
            <a class="tab <?= $route == $active_route ? "active" : "" ?>" href="<?= url($route) ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="account">
        <span id="user-name"><?= e($sidebar_user["name"]) ?></span>
        <form method="post" action="<?= url('auth/logout') ?>">
            <button id="logout" class="small">Log out</button>
        </form>
    </div>

</aside>

<main>
    <p id="message"><?= e($message) ?></p>
