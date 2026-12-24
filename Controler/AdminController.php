<?php
class AdminController extends Controller {
    public function __construct() {
        $this->requireRole("Admin");
    }

    public function dashboard() {
        $total_users = User::count();
        $drivers     = User::count("role = 'Driver'");
        $passengers  = User::count("role = 'Passenger'");

        $trips_today   = Trip::count("DATE(departure) = CURDATE()");
        $trips_running = Trip::count("status = 'InProgress'");

        $revenue       = Payment::revenueTotal();
        $paid_payments = Payment::countByStatus("Paid");

        $open_complaints = Complaint::countOpen();

        $vehicles_total  = Vehicle::count();
        $vehicles_active = Vehicle::count("status = 'Active'");
        $vehicles_repair = Vehicle::count("status = 'Maintenance'");

        $bookings_total = Booking::count("status <> 'Cancelled'");
        $bookings_paid  = Booking::countPaid();

        $meters = [
            ["Vehicles on the road", $vehicles_active, $vehicles_total],
            ["In maintenance",       $vehicles_repair, $vehicles_total],
            ["Bookings paid",        $bookings_paid,   $bookings_total],
        ];

        $today_trips = Trip::todayAdmin();

        $pending_drivers  = User::count("role = 'Driver' AND status = 'Pending'");
        $pending_bookings = Booking::count("status = 'Pending'");

        $attention = [];
        if ($pending_drivers > 0) {
            $attention[] = ["$pending_drivers driver(s) waiting for approval", url("admin/drivers?status=Pending")];
        }
        if ($open_complaints > 0) {
            $attention[] = ["$open_complaints complaint(s) need a reply", url("admin/complaints?status=Open")];
        }
        if ($pending_bookings > 0) {
            $attention[] = ["$pending_bookings booking(s) waiting to be confirmed", url("admin/bookings?status=Pending")];
        }
        if ($vehicles_repair > 0) {
            $attention[] = ["$vehicles_repair vehicle(s) in maintenance", url("admin/vehicles")];
        }

        $this->render("admin_dashboard", [
            "title"           => "Dashboard",
            "greeting"        => greeting(),
            "me"              => $this->user(),
            "total_users"     => $total_users,
            "drivers"         => $drivers,
            "passengers"      => $passengers,
            "trips_today"     => $trips_today,
            "trips_running"   => $trips_running,
            "revenue"         => $revenue,
            "paid_payments"   => $paid_payments,
            "open_complaints" => $open_complaints,
            "meters"          => $meters,
            "today_trips"     => $today_trips,
            "attention"       => $attention,
        ]);
    }

    public function users() {
        $me = $this->user();

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $name = trim($_POST["name"] ?? "");
                $email = strtolower(trim($_POST["email"] ?? ""));
                $password = $_POST["password"] ?? "";
                $role = trim($_POST["role"] ?? "");

                $errors = [];
                if ($name == "" || $email == "" || $password == "") {
                    $errors[] = "Please fill name, email and password.";
                } elseif (name_error($name) !== "") {
                    $errors[] = name_error($name);
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Please enter a valid email.";
                } elseif ($role != "Accounts" && $role != "Admin") {
                    $errors[] = "Staff role must be Accounts or Admin.";
                } elseif (password_error($password) !== "") {
                    $errors[] = password_error($password);
                } elseif (User::emailExists($email)) {
                    $errors[] = "An account with this email already exists.";
                }

                if (empty($errors)) {
                    $user = new User($name, $email, null, $role, null);
                    User::create($user, password_hash($password, PASSWORD_DEFAULT), "Active");
                    $this->redirectTo("admin/users", "$role staff added.");
                }

                $this->redirectTo("admin/users", implode(" ", $errors));
            }

            if ((int) ($_POST["id"] ?? 0) == $me["id"]) {
                $this->redirectTo("admin/users", "You can't change your own account here.");
            }

            $this->redirectTo("admin/users", handle_row_button("users"));
        }

        $roles = ["Passenger", "Accounts", "Admin"];
        $role = $_GET["role"] ?? "";
        if (!in_array($role, $roles)) {
            $role = "";
        }

        $this->render("admin_users", [
            "title" => "Users",
            "me"    => $me,
            "roles" => $roles,
            "role"  => $role,
            "users" => User::nonDrivers($role),
        ]);
    }

    public function drivers() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $name = trim($_POST["name"] ?? "");
                $email = strtolower(trim($_POST["email"] ?? ""));
                $phone = trim($_POST["phone"] ?? "");
                $license = strtoupper(trim($_POST["license"] ?? ""));
                $password = $_POST["password"] ?? "";

                $errors = [];
                if ($name == "" || $email == "" || $phone == "" || $license == "" || $password == "") {
                    $errors[] = "Please fill all driver fields.";
                } elseif (name_error($name) !== "") {
                    $errors[] = name_error($name);
                } elseif (phone_error($phone) !== "") {
                    $errors[] = phone_error($phone);
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Please enter a valid email.";
                } elseif (password_error($password) !== "") {
                    $errors[] = password_error($password);
                } elseif (User::emailExists($email)) {
                    $errors[] = "An account with this email already exists.";
                }

                if (empty($errors)) {
                    $user = new User($name, $email, $phone, "Driver", $license);
                    User::create($user, password_hash($password, PASSWORD_DEFAULT), "Active");
                    $this->redirectTo("admin/drivers", "Driver added.");
                }

                $this->redirectTo("admin/drivers", implode(" ", $errors));
            }

            $this->redirectTo("admin/drivers", handle_row_button("users"));
        }

        $statuses = ["Pending", "Active", "Blocked"];
        $status = $_GET["status"] ?? "";
        if (!in_array($status, $statuses)) {
            $status = "";
        }

        $this->render("admin_drivers", [
            "title"    => "Drivers",
            "statuses" => $statuses,
            "status"   => $status,
            "drivers"  => User::drivers($status),
        ]);
    }

    public function vehicles() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $number = strtoupper(trim($_POST["number"] ?? ""));
                $type = trim($_POST["type"] ?? "");
                $seats = (int) ($_POST["seats"] ?? 0);

                $errors = [];
                if ($number == "") {
                    $errors[] = "Please enter the number plate.";
                } elseif (!in_array($type, ["Bus", "Minibus", "Car"], true)) {
                    $errors[] = "Please choose a vehicle type.";
                } elseif ($seats <= 0) {
                    $errors[] = "Seats must be a number above 0.";
                } elseif (Vehicle::numberExists($number)) {
                    $errors[] = "This number plate is already added.";
                }

                if (empty($errors)) {
                    $vehicle = new Vehicle($number, $type, $seats);
                    Vehicle::create($vehicle);
                    $this->redirectTo("admin/vehicles", "Vehicle added.");
                }

                $this->redirectTo("admin/vehicles", implode(" ", $errors));
            }

            $this->redirectTo("admin/vehicles", handle_row_button("vehicles"));
        }

        $this->render("admin_vehicles", [
            "title"    => "Vehicles",
            "vehicles" => Vehicle::all(),
        ]);
    }

    public function routes() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $from = trim($_POST["from"] ?? "");
                $to = trim($_POST["to"] ?? "");
                $fare = (float) trim($_POST["fare"] ?? "");

                $errors = [];
                if ($from == "" || $to == "") {
                    $errors[] = "Please fill From and To.";
                } elseif (strtolower($from) == strtolower($to)) {
                    $errors[] = "From and To must be different places.";
                } elseif ($fare <= 0) {
                    $errors[] = "Fare must be a number above 0.";
                }

                if (empty($errors)) {
                    $route = new Route($from, $to, $fare);
                    Route::create($route);
                    $this->redirectTo("admin/routes", "Route added.");
                }

                $this->redirectTo("admin/routes", implode(" ", $errors));
            }

            $this->redirectTo("admin/routes", handle_row_button("routes"));
        }

        $this->render("admin_routes", [
            "title"  => "Routes",
            "routes" => Route::all(),
        ]);
    }

    public function trips() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $route_id = (int) ($_POST["route"] ?? 0);
                $vehicle_id = (int) ($_POST["vehicle"] ?? 0);
                $driver_id = (int) ($_POST["driver"] ?? 0);
                $time = trim($_POST["time"] ?? "");

                $errors = [];
                if ($route_id == 0 || $vehicle_id == 0 || $driver_id == 0) {
                    $errors[] = "Please select a route, vehicle and driver.";
                } elseif ($time == "") {
                    $errors[] = "Please select a date and time.";
                }

                if (empty($errors)) {
                    $trip = new Trip($route_id, $vehicle_id, $driver_id, str_replace("T", " ", $time));
                    Trip::create($trip);
                    $this->redirectTo("admin/trips", "Trip assigned.");
                }

                $this->redirectTo("admin/trips", implode(" ", $errors));
            }

            if (trim($_POST["do"] ?? "") == "Cancel") {
                $name = trim($_POST["name"] ?? "");
                $cancelled = Trip::cancel((int) ($_POST["id"] ?? 0));

                if ($cancelled === false) {
                    $this->redirectTo("admin/trips", "That action is not allowed now.");
                }
                $done = "$name is now Cancelled.";
                if ($cancelled > 0) {
                    $done = $done . " $cancelled booking(s) were cancelled too; paid ones are on the Refunds page.";
                }
                $this->redirectTo("admin/trips", $done);
            }

            $this->redirectTo("admin/trips", handle_row_button("trips"));
        }

        $statuses = ["Scheduled", "InProgress", "Completed", "Cancelled"];
        $status = $_GET["status"] ?? "";
        if (!in_array($status, $statuses)) {
            $status = "";
        }

        $this->render("admin_trips", [
            "title"    => "Trips",
            "statuses" => $statuses,
            "status"   => $status,
            "trips"    => Trip::adminList($status),
            "routes"   => Route::options(),
            "vehicles" => Vehicle::active(),
            "drivers"  => User::activeDrivers(),
        ]);
    }

    public function bookings() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $this->redirectTo("admin/bookings", handle_row_button("bookings"));
        }

        $statuses = ["Pending", "Confirmed", "Cancelled"];
        $status = $_GET["status"] ?? "";
        if (!in_array($status, $statuses)) {
            $status = "";
        }

        $this->render("admin_bookings", [
            "title"    => "Bookings",
            "statuses" => $statuses,
            "status"   => $status,
            "bookings" => Booking::adminList($status),
        ]);
    }

    public function complaints() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $this->redirectTo("admin/complaints", handle_row_button("complaints"));
        }

        $statuses = ["Open", "Resolved"];
        $status = $_GET["status"] ?? "";
        if (!in_array($status, $statuses)) {
            $status = "";
        }

        $this->render("admin_complaints", [
            "title"      => "Complaints",
            "statuses"   => $statuses,
            "status"     => $status,
            "complaints" => Complaint::adminList($status),
        ]);
    }

    public function notices() {
        $audiences = ["Everyone", "Passengers", "Drivers", "Accounts"];

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $noticeTitle = trim($_POST["title"] ?? "");
                $audience = trim($_POST["audience"] ?? "");
                $message = trim($_POST["message"] ?? "");

                $errors = [];
                if ($noticeTitle == "" || $message == "") {
                    $errors[] = "Please fill title and message.";
                } elseif (!in_array($audience, $audiences)) {
                    $errors[] = "Please choose who the notice is for.";
                }

                if (empty($errors)) {
                    $notice = new Notice($noticeTitle, $audience, $message);
                    Notice::create($notice);
                    $this->redirectTo("admin/notices", "Notice posted.");
                }

                $this->redirectTo("admin/notices", implode(" ", $errors));
            }

            $this->redirectTo("admin/notices", handle_row_button("notices"));
        }

        $this->render("admin_notices", [
            "title"     => "Notices",
            "audiences" => $audiences,
            "notices"   => Notice::all(),
        ]);
    }

    public function settings() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $company = trim($_POST["company"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            $cancel_hours = (int) ($_POST["cancel_hours"] ?? 0);
            $max_seats = (int) ($_POST["max_seats"] ?? 0);
            $cancel_fee = (int) ($_POST["cancel_fee"] ?? 0);

            $errors = [];
            if ($company == "" || $phone == "") {
                $errors[] = "Please fill company name and phone.";
            } elseif ($cancel_hours < 0 || $max_seats < 1) {
                $errors[] = "Hours must be 0 or more, seats 1 or more.";
            } elseif ($cancel_fee < 0 || $cancel_fee > 100) {
                $errors[] = "Cancellation fee must be between 0 and 100%.";
            }

            if (empty($errors)) {
                $setting = new Setting($company, $phone, $cancel_hours, $max_seats, $cancel_fee);
                Setting::update($setting);
                $this->redirectTo("admin/settings", "Settings saved.");
            }

            $this->redirectTo("admin/settings", implode(" ", $errors));
        }

        $this->render("admin_settings", [
            "title"    => "Settings",
            "settings" => Setting::get(),
        ]);
    }
}
