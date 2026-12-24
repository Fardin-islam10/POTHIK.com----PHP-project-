<?php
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
$active_route = $menu_page ?? $current_route;
$message = take_message();
?>
<aside class="sidebar">

    <div class="brand">
        POTHIK
        <small><?php echo e($sidebar_user["role"]); ?> panel</small>
    </div>

    <nav>
        <?php foreach ($links as $route => $label): ?>
            <a class="tab <?php if ($route == $active_route) echo "active"; ?>" href="<?php echo url($route); ?>"><?php echo $label; ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="account">
        <span id="user-name"><?php echo e($sidebar_user["name"]); ?></span>
        <form method="post" action="<?php echo url('auth/logout'); ?>">
            <button id="logout" class="small">Log out</button>
        </form>
    </div>

</aside>

<main>
    <p id="message"><?php echo e($message); ?></p>
