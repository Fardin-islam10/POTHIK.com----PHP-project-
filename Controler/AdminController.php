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

        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $name = post("name");
                $email = strtolower(post("email"));
                $password = $_POST["password"] ?? "";
                $role = post("role");

                if ($name == "" || $email == "" || $password == "") {
                    $this->redirectTo("admin/users", "Please fill name, email and password.");
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $this->redirectTo("admin/users", "Please enter a valid email.");
                } elseif ($role != "Accounts" && $role != "Admin") {
                    $this->redirectTo("admin/users", "Staff role must be Accounts or Admin.");
                } elseif (strlen($password) < 6) {
                    $this->redirectTo("admin/users", "Password must be at least 6 characters.");
                } elseif (User::emailExists($email)) {
                    $this->redirectTo("admin/users", "An account with this email already exists.");
                }

                User::createStaff($name, $email, password_hash($password, PASSWORD_DEFAULT), $role);
                $this->redirectTo("admin/users", "$role staff added.");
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
        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $name = post("name");
                $email = strtolower(post("email"));
                $phone = post("phone");
                $license = strtoupper(post("license"));
                $password = $_POST["password"] ?? "";

                if ($name == "" || $email == "" || $phone == "" || $license == "" || $password == "") {
                    $this->redirectTo("admin/drivers", "Please fill all driver fields.");
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $this->redirectTo("admin/drivers", "Please enter a valid email.");
                } elseif (strlen($password) < 6) {
                    $this->redirectTo("admin/drivers", "Password must be at least 6 characters.");
                } elseif (User::emailExists($email)) {
                    $this->redirectTo("admin/drivers", "An account with this email already exists.");
                }

                User::create($name, $email, password_hash($password, PASSWORD_DEFAULT), "Driver", $phone, $license, "Active");
                $this->redirectTo("admin/drivers", "Driver added.");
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
        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $number = strtoupper(post("number"));
                $type = post("type");
                $seats = (int) post("seats");

                if ($number == "") {
                    $this->redirectTo("admin/vehicles", "Please enter the number plate.");
                } elseif (!in_array($type, ["Bus", "Minibus", "Car"])) {
                    $this->redirectTo("admin/vehicles", "Please choose a vehicle type.");
                } elseif ($seats <= 0) {
                    $this->redirectTo("admin/vehicles", "Seats must be a number above 0.");
                } elseif (Vehicle::numberExists($number)) {
                    $this->redirectTo("admin/vehicles", "This number plate is already added.");
                }

                Vehicle::create($number, $type, $seats);
                $this->redirectTo("admin/vehicles", "Vehicle added.");
            }

            $this->redirectTo("admin/vehicles", handle_row_button("vehicles"));
        }

        $this->render("admin_vehicles", [
            "title"    => "Vehicles",
            "vehicles" => Vehicle::all(),
        ]);
    }

    public function routes() {
        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $from = post("from");
                $to = post("to");
                $fare = (float) post("fare");

                if ($from == "" || $to == "") {
                    $this->redirectTo("admin/routes", "Please fill From and To.");
                } elseif (strtolower($from) == strtolower($to)) {
                    $this->redirectTo("admin/routes", "From and To must be different places.");
                } elseif ($fare <= 0) {
                    $this->redirectTo("admin/routes", "Fare must be a number above 0.");
                }

                Route::create($from, $to, $fare);
                $this->redirectTo("admin/routes", "Route added.");
            }

            $this->redirectTo("admin/routes", handle_row_button("routes"));
        }

        $this->render("admin_routes", [
            "title"  => "Routes",
            "routes" => Route::all(),
        ]);
    }

    public function trips() {
        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $route_id = (int) post("route");
                $vehicle_id = (int) post("vehicle");
                $driver_id = (int) post("driver");
                $time = post("time");

                if ($route_id == 0 || $vehicle_id == 0 || $driver_id == 0) {
                    $this->redirectTo("admin/trips", "Please select a route, vehicle and driver.");
                } elseif ($time == "") {
                    $this->redirectTo("admin/trips", "Please select a date and time.");
                }

                Trip::create($route_id, $vehicle_id, $driver_id, str_replace("T", " ", $time));
                $this->redirectTo("admin/trips", "Trip assigned.");
            }

            // Cancelling also cancels the trip's bookings, so it can't use the
            // generic row-button handler (that only changes the trip row).
            if (($_POST["do"] ?? "") == "Cancel") {
                $name = post("name");
                $cancelled = Trip::cancel((int) ($_POST["id"] ?? 0));

                if ($cancelled === false) {
                    $this->redirectTo("admin/trips", "That action is not allowed now.");
                }
                $this->redirectTo(
                    "admin/trips",
                    "$name is now Cancelled." . ($cancelled > 0 ? " $cancelled booking(s) were cancelled too; paid ones are on the Refunds page." : "")
                );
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
        if ($this->isPost()) {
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
        if ($this->isPost()) {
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

        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $noticeTitle = post("title");
                $audience = post("audience");
                $message = post("message");

                if ($noticeTitle == "" || $message == "") {
                    $this->redirectTo("admin/notices", "Please fill title and message.");
                } elseif (!in_array($audience, $audiences)) {
                    $this->redirectTo("admin/notices", "Please choose who the notice is for.");
                }

                Notice::create($noticeTitle, $audience, $message);
                $this->redirectTo("admin/notices", "Notice posted.");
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
        if ($this->isPost()) {
            $company = post("company");
            $phone = post("phone");
            $cancel_hours = (int) post("cancel_hours");
            $max_seats = (int) post("max_seats");
            $cancel_fee = (int) post("cancel_fee");

            if ($company == "" || $phone == "") {
                $this->redirectTo("admin/settings", "Please fill company name and phone.");
            } elseif ($cancel_hours < 0 || $max_seats < 1) {
                $this->redirectTo("admin/settings", "Hours must be 0 or more, seats 1 or more.");
            } elseif ($cancel_fee < 0 || $cancel_fee > 100) {
                $this->redirectTo("admin/settings", "Cancellation fee must be between 0 and 100%.");
            }

            Setting::update($company, $phone, $cancel_hours, $max_seats, $cancel_fee);
            $this->redirectTo("admin/settings", "Settings saved.");
        }

        $this->render("admin_settings", [
            "title"    => "Settings",
            "settings" => Setting::get(),
        ]);
    }
}
